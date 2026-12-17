<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * German breed facts (M6-L02, David 2026-12-17). A translation, not content:
 * outside BreedFact::CONTENT_FIELDS / content_hash, so adding or changing it never
 * re-opens a verified or approved fact. Null → the API falls back to English.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('breed_facts', function (Blueprint $table) {
            $table->string('title_de', 120)->nullable()->after('title_sl');
            $table->string('why_de', 140)->nullable()->after('why_sl');
        });
    }

    public function down(): void
    {
        Schema::table('breed_facts', function (Blueprint $table) {
            $table->dropColumn(['title_de', 'why_de']);
        });
    }
};
