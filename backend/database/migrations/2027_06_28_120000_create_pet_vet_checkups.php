<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * M6-C05 (CHAPTERS_SPEC §3.4): the vet check-up of chapter 2 »Najstnik« — one per pet and chapter,
 * done by a child (packing, the right time, calming the dog at the vet and at home). Expand only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pet_vet_checkups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pet_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('chapter');
            $table->foreignId('child_user_id')->nullable()->constrained('users')->nullOnDelete();
            // Fixed keys only (VetCheckupService::BAG / STEPS) — never free text.
            $table->json('packed');
            $table->json('answers');
            $table->unsignedSmallInteger('points');
            $table->unsignedSmallInteger('stars');
            $table->timestamp('completed_at');
            $table->timestamps();
            $table->unique(['pet_id', 'chapter']);
        });
        DB::statement('ALTER TABLE pet_vet_checkups ADD CONSTRAINT pet_vet_checkups_stars_check CHECK (stars BETWEEN 1 AND 3)');
    }

    public function down(): void
    {
        Schema::dropIfExists('pet_vet_checkups');
    }
};
