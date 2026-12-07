<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Investor statistics (David 2026-12-07): a family the superadmin marks as
 * internal / test is left out of every investor number. Families with a
 * superadmin member count as internal without the flag (Family::scopeCounted).
 * Additive column with a default — existing rows become "not internal".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('families', function (Blueprint $table) {
            $table->boolean('is_internal')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('families', function (Blueprint $table) {
            $table->dropColumn('is_internal');
        });
    }
};
