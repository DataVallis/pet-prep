<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * M6-W06 »Ovratnica« (David 2026-12-06, decision card »Kot druge stvari, 5,99 €«; SHOP_SPEC S7).
 *
 * The collar is one more durable »Želje« item, built like the bed / bowls / toys: three designs
 * per species (config/shop_designs.php), a catalogue picture per design, and per owned design +
 * look + life stage ONE key image (the pet wearing it) and ONE loop clip that replaces the IDLE
 * scene. It is NOT a new look of every state (the old S7 idea, ≈ 12 $ per look and stage).
 *
 *  - shop_items: row `collar` (durable, dog_collar / cat_collar, store product
 *    `petprep_wish_collar`, covers itself). Sort 7 = after treats and the bundle, so every
 *    existing catalogue position stays where it was.
 *  - item_media.item_key CHECK: + 'collar'.
 *
 * Additive. down() removes the row (only while nothing references it) and restores the check.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('shop_items')->insertOrIgnore([
            'key' => 'collar', 'kind' => 'durable', 'pack_size' => null, 'dog_variant' => 'dog_collar', 'cat_variant' => 'cat_collar',
            'product_id' => 'petprep_wish_collar', 'covers' => json_encode(['collar']), 'sort' => 7, 'created_at' => $now, 'updated_at' => $now,
        ]);

        DB::statement('ALTER TABLE item_media DROP CONSTRAINT IF EXISTS item_media_item_key_check');
        DB::statement("ALTER TABLE item_media ADD CONSTRAINT item_media_item_key_check CHECK (item_key IN ('bed', 'bowls', 'toy_1', 'toy_2', 'treats', 'collar'))");
    }

    public function down(): void
    {
        DB::table('item_media')->where('item_key', 'collar')->delete();
        DB::statement('ALTER TABLE item_media DROP CONSTRAINT IF EXISTS item_media_item_key_check');
        DB::statement("ALTER TABLE item_media ADD CONSTRAINT item_media_item_key_check CHECK (item_key IN ('bed', 'bowls', 'toy_1', 'toy_2', 'treats'))");
        DB::table('shop_items')->where('key', 'collar')->delete();
    }
};
