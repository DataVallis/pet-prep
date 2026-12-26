<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * M6-C07b (CHAPTERS_SPEC §4.2): in chapter 3 »Starost« the older dog goes to the vet every 14 days
 * (three visits), so a pet can have several check-ups per chapter: `visit` (1-based) joins the
 * unique key. Existing rows (chapter 2, one visit) get visit 1 — nothing changes for them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pet_vet_checkups', function (Blueprint $table) {
            $table->unsignedSmallInteger('visit')->default(1);
        });
        Schema::table('pet_vet_checkups', function (Blueprint $table) {
            $table->dropUnique(['pet_id', 'chapter']);
            $table->unique(['pet_id', 'chapter', 'visit']);
        });
        DB::statement('ALTER TABLE pet_vet_checkups ADD CONSTRAINT pet_vet_checkups_visit_check CHECK (visit BETWEEN 1 AND 3)');
    }

    public function down(): void
    {
        // Only the first visit of each chapter fits the old key; never delete a child's visits silently.
        if (DB::table('pet_vet_checkups')->where('visit', '>', 1)->exists()) {
            throw new RuntimeException('pet_vet_checkups holds later visits (chapter 3) — rolling back would lose them; remove them deliberately first.');
        }
        DB::statement('ALTER TABLE pet_vet_checkups DROP CONSTRAINT IF EXISTS pet_vet_checkups_visit_check');
        Schema::table('pet_vet_checkups', function (Blueprint $table) {
            $table->dropUnique(['pet_id', 'chapter', 'visit']);
            $table->unique(['pet_id', 'chapter']);
            $table->dropColumn('visit');
        });
    }
};
