<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * David 2026-12-25: chapter 3 »Starost« always ends in »Mirna starost« — no illness, no goodbye.
 * The parent's ending choice (M6-C07a, `pets.chapter_ending` + `chapter_ending_set_at`) is gone.
 * Every row holds `calm`: »Slovo« was never selectable (its admin flag stayed off), so nothing is lost.
 * The time-skip columns of the same earlier migration stay.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE pets DROP CONSTRAINT IF EXISTS pets_chapter_ending_check');
        Schema::table('pets', function (Blueprint $table) {
            $table->dropColumn(['chapter_ending', 'chapter_ending_set_at']);
        });
    }

    public function down(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->string('chapter_ending', 16)->default('calm');
            $table->timestamp('chapter_ending_set_at')->nullable();
        });
        DB::statement("ALTER TABLE pets ADD CONSTRAINT pets_chapter_ending_check CHECK (chapter_ending IN ('calm', 'goodbye'))");
    }
};
