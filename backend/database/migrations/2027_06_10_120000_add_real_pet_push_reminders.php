<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M6-P04 »Moj pravi ljubljenček« push reminders (PHASE2_SPEC §6 P9): the parents' morning push
 * on the day a health reminder is due and a gentle evening push before the streak breaks.
 * Expand only: three new columns on `real_pets`, nothing existing changes.
 *
 *  - `reminders_enabled` — the parent's switch per real pet (default on).
 *  - `health_push_on` / `streak_push_on` — the family day the push was decided for (once per day).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('real_pets', function (Blueprint $table) {
            $table->boolean('reminders_enabled')->default(true);
            $table->date('health_push_on')->nullable();
            $table->date('streak_push_on')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('real_pets', function (Blueprint $table) {
            $table->dropColumn(['reminders_enabled', 'health_push_on', 'streak_push_on']);
        });
    }
};
