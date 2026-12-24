<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Clip quality check, mode `serious` (David 2026-12-24): what the automatic regeneration
 * started by this check is estimated to cost and when it started — the daily cap of
 * automatic regenerations (MediaQualityService::seriousRetryRefusal) sums it. Null = no regeneration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pet_media_quality_checks', function (Blueprint $table) {
            $table->decimal('retry_cost_usd', 10, 4)->nullable()->after('reason');
            $table->timestamp('retried_at')->nullable()->index()->after('retry_cost_usd');
        });
    }

    public function down(): void
    {
        Schema::table('pet_media_quality_checks', function (Blueprint $table) {
            $table->dropColumn(['retry_cost_usd', 'retried_at']);
        });
    }
};
