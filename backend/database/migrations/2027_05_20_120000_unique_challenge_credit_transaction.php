<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * AUDIT-2026-11-25 §2 (security fixes 2026-12-05): one unrevoked challenge credit
 * per store transaction — the same rule wish credits have had since QA #417 m3.
 * The webhook skips a resend of the same transaction under a new event id first
 * (RevenueCatWebhookService); this index is the last line against a race.
 *
 * Existing data: if production already holds a duplicate, the migration stops
 * with the ids (deploy keeps the old release, the pre-migration backup exists) —
 * a duplicate is a double credit that needs a human look, never a silent fix.
 */
return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('challenge_credits')
            ->select('transaction_id', DB::raw('count(*) as n'))
            ->whereNotNull('transaction_id')
            ->whereNull('revoked_at')
            ->groupBy('transaction_id')
            ->havingRaw('count(*) > 1')
            ->get();

        if ($duplicates->isNotEmpty()) {
            $ids = DB::table('challenge_credits')
                ->whereIn('transaction_id', $duplicates->pluck('transaction_id'))
                ->whereNull('revoked_at')
                ->pluck('id')
                ->implode(', ');

            throw new RuntimeException("challenge_credits: unrevoked credits share a transaction_id (credit ids {$ids}) — resolve by hand before this migration.");
        }

        DB::statement('CREATE UNIQUE INDEX challenge_credits_one_per_transaction ON challenge_credits (transaction_id) WHERE transaction_id IS NOT NULL AND revoked_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS challenge_credits_one_per_transaction');
    }
};
