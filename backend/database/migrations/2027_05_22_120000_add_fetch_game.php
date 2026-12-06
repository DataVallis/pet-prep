<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fetch game (M5-R12, David 2026-12-06): the dog learns to fetch from the
 * ball game and, once it can, a ball round covers part of the daily walk.
 *
 *  - pets.fetch_progress (0–100): how well the dog fetches; 100 = learned.
 *    Existing dogs start at 0 like a new puppy (nothing is backfilled).
 *  - pet_play_events.fetch_learned / fetch_steps: what one finished ball
 *    round did (a learning round of the day / steps added to the walk).
 *  - pet_daily_steps.fetch_steps: the part of `manual_steps` the fetch game
 *    added on that child's day — the walk illness looks at steps without it.
 *
 * Additive columns with defaults only; down() drops them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->unsignedSmallInteger('fetch_progress')->default(0);
        });
        Schema::table('pet_play_events', function (Blueprint $table) {
            $table->boolean('fetch_learned')->default(false);
            $table->unsignedInteger('fetch_steps')->default(0);
        });
        Schema::table('pet_daily_steps', function (Blueprint $table) {
            $table->unsignedInteger('fetch_steps')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('pet_daily_steps', function (Blueprint $table) {
            $table->dropColumn('fetch_steps');
        });
        Schema::table('pet_play_events', function (Blueprint $table) {
            $table->dropColumn(['fetch_learned', 'fetch_steps']);
        });
        Schema::table('pets', function (Blueprint $table) {
            $table->dropColumn('fetch_progress');
        });
    }
};
