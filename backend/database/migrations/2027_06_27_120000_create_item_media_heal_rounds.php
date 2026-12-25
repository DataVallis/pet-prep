<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Later automatic rounds of given-up »Želje« content (David 2026-12-24, ItemMediaHealer): one row
 * per started round. `key_image_id` = the key image row of the item content (its clips share the
 * rounds), `source_path` = the animal picture it is made from (a new picture / stage counts from
 * zero), `estimated_cost_usd` = the round's worst case, summed for the daily cap.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_media_heal_rounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('key_image_id')->nullable()->constrained('item_media')->nullOnDelete();
            $table->string('kind', 20);
            $table->string('source_path')->nullable();
            $table->decimal('estimated_cost_usd', 10, 4);
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_media_heal_rounds');
    }
};
