<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * M6-T02 (TRIAL_SPEC §5, O1 — David 2026-12-07): the parent picks the look of a
 * mutt / domestic cat in the picker. `pet_looks.offered_order` = position in the
 * picker (1 = first); null = not offered (still used for random picks).
 *
 * Additive. Backfill: the first 8 free-pool looks of each free breed
 * (pool_index 1..8) are offered in pool order — the admin changes it on
 * /admin → Skupni videzi. Shared paid-breed looks (colour_key set) are never offered.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("SET LOCAL lock_timeout = '5s'");

        Schema::table('pet_looks', function (Blueprint $table) {
            $table->unsignedSmallInteger('offered_order')->nullable()->after('colour_key');
        });

        DB::table('pet_looks')
            ->whereNull('colour_key')
            ->where('pool_index', '<=', 8)
            ->update(['offered_order' => DB::raw('pool_index')]);
    }

    public function down(): void
    {
        Schema::table('pet_looks', function (Blueprint $table) {
            $table->dropColumn('offered_order');
        });
    }
};
