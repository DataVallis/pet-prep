<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M5-12: test Care Score of a pet in an internal / test family (TestScoreService) — the
 * score never shows or ends below it. Null = the real score. Expand only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->unsignedSmallInteger('test_score_floor')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->dropColumn('test_score_floor');
        });
    }
};
