<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * M6-C07e (CHAPTERS_SPEC §6): the chapters 2 + 3 bundle is ONE store purchase (one event, one
 * transaction) that gives TWO chapter credits — one per chapter. The one-per-event and
 * one-per-transaction keys become one per (event / transaction, chapter). Existing rows are one per
 * event and transaction already, so they fit the new keys; nothing changes for them.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE chapter_credits DROP CONSTRAINT IF EXISTS chapter_credits_purchase_event_id_unique');
        DB::statement('CREATE UNIQUE INDEX chapter_credits_event_chapter_unique ON chapter_credits (purchase_event_id, chapter)');
        DB::statement('DROP INDEX IF EXISTS chapter_credits_one_per_transaction');
        DB::statement('CREATE UNIQUE INDEX chapter_credits_one_per_transaction ON chapter_credits (transaction_id, chapter) WHERE transaction_id IS NOT NULL AND revoked_at IS NULL');
    }

    public function down(): void
    {
        // Bundle purchases hold two credits per event / transaction — the old keys cannot hold them.
        if (DB::table('chapter_credits')->select('purchase_event_id')->groupBy('purchase_event_id')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('chapter_credits holds bundle purchases (two credits per purchase) — the old unique keys cannot be restored.');
        }
        DB::statement('DROP INDEX IF EXISTS chapter_credits_one_per_transaction');
        DB::statement('CREATE UNIQUE INDEX chapter_credits_one_per_transaction ON chapter_credits (transaction_id) WHERE transaction_id IS NOT NULL AND revoked_at IS NULL');
        DB::statement('DROP INDEX IF EXISTS chapter_credits_event_chapter_unique');
        DB::statement('ALTER TABLE chapter_credits ADD CONSTRAINT chapter_credits_purchase_event_id_unique UNIQUE (purchase_event_id)');
    }
};
