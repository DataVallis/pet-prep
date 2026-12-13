<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * M6-C03 (CHAPTERS_SPEC §2a, David 2026-12-05 O1): the child's wish for the next chapter.
 *
 * Expand only — new nullable / defaulted columns on `pets`, nothing rewritten:
 *  - `chapter_wish_at` / `chapter_wish_child_id`: the open wish (one per pet; cleared when the
 *    parent declines or the next chapter starts);
 *  - `chapter_reminder_next_at`: when the child's card may show again (null = 7 days after
 *    the chapter's end); `chapter_reminder_declines`: the parent's »Ne zdaj« count (3 → off);
 *  - `chapter_reminders_off`: the parent's switch »Opomniki za nova poglavja« (default on).
 * Push type `chapter_wish` is added to the constraint (rollback deletes those rows).
 */
return new class extends Migration
{
    private const TYPE = 'chapter_wish';

    public function up(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->timestamp('chapter_wish_at')->nullable();
            $table->foreignId('chapter_wish_child_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('chapter_reminder_next_at')->nullable();
            $table->unsignedSmallInteger('chapter_reminder_declines')->default(0);
            $table->boolean('chapter_reminders_off')->default(false);
        });

        $types = $this->allowedPushTypes();
        if (! in_array(self::TYPE, $types, true)) {
            $this->replacePushTypes([...$types, self::TYPE]);
        }
    }

    public function down(): void
    {
        DB::table('push_notifications')->where('type', self::TYPE)->delete();
        $this->replacePushTypes(array_values(array_filter($this->allowedPushTypes(), fn (string $t) => $t !== self::TYPE)));

        Schema::table('pets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('chapter_wish_child_id');
            $table->dropColumn(['chapter_wish_at', 'chapter_reminder_next_at', 'chapter_reminder_declines', 'chapter_reminders_off']);
        });
    }

    /** @return list<string> */
    private function allowedPushTypes(): array
    {
        $row = DB::selectOne("SELECT pg_get_constraintdef(oid) AS def FROM pg_constraint WHERE conname = 'push_notifications_type_check'");
        if ($row === null) {
            throw new RuntimeException('Constraint push_notifications_type_check not found.');
        }
        preg_match_all("/'((?:[^']|'')*)'/", (string) $row->def, $matches);

        return array_values(array_unique(array_map(fn (string $v) => str_replace("''", "'", $v), $matches[1])));
    }

    /** @param  list<string>  $values */
    private function replacePushTypes(array $values): void
    {
        $list = implode(', ', array_map(fn (string $v) => "'".str_replace("'", "''", $v)."'", $values));
        DB::statement('ALTER TABLE push_notifications DROP CONSTRAINT IF EXISTS push_notifications_type_check');
        DB::statement("ALTER TABLE push_notifications ADD CONSTRAINT push_notifications_type_check CHECK (type IN ({$list}))");
    }
};
