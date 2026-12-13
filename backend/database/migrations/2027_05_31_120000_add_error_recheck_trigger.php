<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * M5-T18b (QA PR #1749 M1): `media:still-check --include-errors` re-checks stills whose AI check
 * failed during the vision-model outage (~2026-12-02, `ai_status = error`, $0). Its claim needs its
 * own trigger `error_recheck` (one row per file + generation — never paid twice), so the trigger
 * CHECK of both check tables gains that value. Constraint only, no row is rewritten; rollback
 * refuses while such rows exist.
 */
return new class extends Migration
{
    private const TABLES = ['pet_media_quality_checks', 'item_media_quality_checks'];

    private const VALUE = 'error_recheck';

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            $values = $this->allowed($table);
            if (! in_array(self::VALUE, $values, true)) {
                $this->replace($table, [...$values, self::VALUE]);
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if (DB::table($table)->where('trigger', self::VALUE)->exists()) {
                throw new RuntimeException("{$table} holds `error_recheck` rows — delete them first.");
            }
        }
        foreach (self::TABLES as $table) {
            $this->replace($table, array_values(array_filter($this->allowed($table), fn (string $v) => $v !== self::VALUE)));
        }
    }

    /** @return list<string> */
    private function allowed(string $table): array
    {
        $row = DB::selectOne('SELECT pg_get_constraintdef(oid) AS def FROM pg_constraint WHERE conname = ?', ["{$table}_trigger_check"]);
        if ($row === null) {
            throw new RuntimeException("Constraint {$table}_trigger_check not found.");
        }
        preg_match_all("/'((?:[^']|'')*)'/", (string) $row->def, $matches);

        return array_values(array_unique(array_map(fn (string $v) => str_replace("''", "'", $v), $matches[1])));
    }

    /** @param  list<string>  $values */
    private function replace(string $table, array $values): void
    {
        $list = implode(', ', array_map(fn (string $v) => "'".str_replace("'", "''", $v)."'", $values));
        DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$table}_trigger_check");
        DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_trigger_check CHECK (trigger IN ({$list}))");
    }
};
