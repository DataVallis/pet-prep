<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * David 2026-12-08 (Bafo's bowls clip, item_media 89): Kling 3.0 Pro kept adding a collar to one
 * dog whatever the prompt said. `item_media.video_profile` = the video profile a clip row uses
 * instead of the default once its check found gear on the animal
 * (media.item_media.gear_fallback_video_profile); null = the default state video profile.
 *
 * Additive, nullable — no backfill (ItemMediaService::regenerate() reads the last failure reason).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("SET LOCAL lock_timeout = '5s'");

        Schema::table('item_media', function (Blueprint $table) {
            $table->string('video_profile', 64)->nullable()->after('profile');
        });
    }

    public function down(): void
    {
        Schema::table('item_media', function (Blueprint $table) {
            $table->dropColumn('video_profile');
        });
    }
};
