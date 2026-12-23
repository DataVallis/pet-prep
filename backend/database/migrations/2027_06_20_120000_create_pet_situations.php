<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * M6-N02 (PRODUCT_SPEC §14.2): surprise situations with a decision — one row per situation shown
 * to one child (key of config/situations.php, option order, the picked option). Expand only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pet_situations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('situation_key', 40);
            // Shown position → index in the config's `options`.
            $table->json('option_order');
            $table->timestamp('shown_at');
            $table->timestamp('answered_at')->nullable();
            // Index in the config's `options` (0 = right).
            $table->unsignedSmallInteger('choice')->nullable();
            $table->boolean('correct')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'pet_id', 'answered_at']);
        });
        // At most one open situation per child and pet.
        DB::statement('CREATE UNIQUE INDEX pet_situations_open_unique ON pet_situations (pet_id, user_id) WHERE answered_at IS NULL');
        DB::statement('ALTER TABLE pet_situations ADD CONSTRAINT pet_situations_answer_check CHECK ((answered_at IS NULL) = (choice IS NULL) AND (answered_at IS NULL) = (correct IS NULL))');
    }

    public function down(): void
    {
        Schema::dropIfExists('pet_situations');
    }
};
