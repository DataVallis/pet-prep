<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * M6-C08a (CHAPTERS_SPEC §4a, David 2026-12-26): the closing screen »Vajina zgodba« — the path the
 * parent chose for a pet whose chapter is over.
 *
 *  - `story_path` real_pet | keep_practising | enough | finished, `story_path_at` = when;
 *  - `story_opened_at` = the screen opened by itself once (after the last chapter);
 *  - »finished« is final: the pet is in the memories and can never be active again
 *    (`pets_story_finished_check`), so no code path or admin edit brings it back.
 *
 * Nullable columns, no default: no table rewrite; every existing row satisfies the checks.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE pets ADD COLUMN story_path varchar(20) NULL, ADD COLUMN story_path_at timestamp(0) NULL, ADD COLUMN story_opened_at timestamp(0) NULL');
        DB::statement("ALTER TABLE pets ADD CONSTRAINT pets_story_path_check CHECK (story_path IS NOT NULL AND story_path IN ('real_pet', 'keep_practising', 'enough', 'finished') AND story_path_at IS NOT NULL OR story_path IS NULL AND story_path_at IS NULL)");
        DB::statement("ALTER TABLE pets ADD CONSTRAINT pets_story_finished_check CHECK (story_path IS DISTINCT FROM 'finished' OR NOT is_active)");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE pets DROP CONSTRAINT IF EXISTS pets_story_finished_check, DROP CONSTRAINT IF EXISTS pets_story_path_check');
        DB::statement('ALTER TABLE pets DROP COLUMN IF EXISTS story_path, DROP COLUMN IF EXISTS story_path_at, DROP COLUMN IF EXISTS story_opened_at');
    }
};
