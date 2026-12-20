<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * M6-C07 (CHAPTERS_SPEC §4.4, David 2026-12-05 O5): the parent's choice of how chapter 3 »Starost«
 * ends — `calm` (»Mirna starost«, default, no death) or `goodbye` (»Slovo«, only when the parent
 * picks it and only once the expert review allowed it — admin switch `chapter_3.goodbye`).
 * `chapter_ending_set_at` = when the parent last changed it (audit, never shown to the child).
 * `age_before_skip_months` = chapter 3's time skip (§4.1): the age the dog had at the purchase,
 * before it jumped to the senior stage — the ages of the days before the purchase stay as they were.
 * `previous_chapter_started_at` / `previous_age_resumed_from_months` = the anchor of the chapter
 * before the current one (chapter 2's purchase + its starting age), so the days of chapter 2 keep
 * their ages after chapter 3 overwrote `chapter_started_at` / `age_resumed_from_months` (QA #1865).
 *
 * Existing rows get `calm` — nothing changes for them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->string('chapter_ending', 16)->default('calm');
            $table->timestamp('chapter_ending_set_at')->nullable();
            $table->unsignedSmallInteger('age_before_skip_months')->nullable();
            $table->timestamp('previous_chapter_started_at')->nullable();
            $table->unsignedSmallInteger('previous_age_resumed_from_months')->nullable();
        });
        DB::statement("ALTER TABLE pets ADD CONSTRAINT pets_chapter_ending_check CHECK (chapter_ending IN ('calm', 'goodbye'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE pets DROP CONSTRAINT IF EXISTS pets_chapter_ending_check');
        Schema::table('pets', function (Blueprint $table) {
            $table->dropColumn(['chapter_ending', 'chapter_ending_set_at', 'age_before_skip_months', 'previous_chapter_started_at', 'previous_age_resumed_from_months']);
        });
    }
};
