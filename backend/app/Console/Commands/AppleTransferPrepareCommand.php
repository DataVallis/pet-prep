<?php

namespace App\Console\Commands;

use App\Enums\SocialProvider;
use App\Models\UserSocialAccount;
use App\Services\Auth\AppleMigrationException;
use App\Services\Auth\AppleUserMigrationService;
use Illuminate\Console\Command;

/**
 * IOS_APP_TRANSFER.md A4 — BEFORE the App Store transfer, with the OLD team's Sign in with
 * Apple key configured (APPLE_TEAM_ID / APPLE_KEY_ID / APPLE_SIGN_IN_PRIVATE_KEY): store, for
 * every linked Apple identity, the `transfer_sub` Apple issues for the recipient team.
 * Idempotent — rows that already have one for that team are skipped (--refresh fetches again).
 * Prints counts only, never an identifier.
 */
class AppleTransferPrepareCommand extends Command
{
    protected $signature = 'apple:transfer-prepare
        {--target-team= : Team ID of the recipient Apple developer team (10 characters)}
        {--dry-run : Only count the Apple identities, call nothing, write nothing}
        {--refresh : Fetch again for rows that already have a transfer_sub for this team}';

    protected $description = 'iOS app transfer (A4): fetch and store Sign in with Apple transfer identifiers for the recipient team';

    public function handle(AppleUserMigrationService $apple): int
    {
        $target = strtoupper(trim((string) $this->option('target-team')));
        if (preg_match('/^[A-Z0-9]{10}$/', $target) !== 1) {
            $this->error('Give the recipient team: --target-team=XXXXXXXXXX (10 letters / digits, developer.apple.com → Membership).');

            return self::FAILURE;
        }
        if ($target === strtoupper($apple->teamId())) {
            $this->error('The target team is the team this server signs for. Run this with the OLD team configured and the NEW team as target.');

            return self::FAILURE;
        }

        $base = UserSocialAccount::where('provider', SocialProvider::Apple->value)->whereNull('migrated_at');
        $total = (clone $base)->count();
        $pending = (clone $base)->when(! $this->option('refresh'), fn ($q) => $q->where(fn ($q) => $q
            ->whereNull('transfer_sub')->orWhere('transfer_team_id', '!=', $target)));
        $todo = (clone $pending)->count();

        $this->info("Apple identities: {$total}; to fetch for team {$target}: {$todo}.");
        if ($total === 0) {
            $this->info('No parent uses Sign in with Apple — nothing to prepare; the transfer can go ahead.');

            return self::SUCCESS;
        }
        if ($this->option('dry-run') || $todo === 0) {
            return self::SUCCESS;
        }
        if (! $apple->isConfigured()) {
            $this->error('The Sign in with Apple key is not configured (APPLE_SIGN_IN_PRIVATE_KEY / APPLE_TEAM_ID / APPLE_KEY_ID).');

            return self::FAILURE;
        }

        $done = 0;
        $failed = [];
        foreach ($pending->orderBy('id')->lazyById(100) as $account) {
            /** @var UserSocialAccount $account */
            try {
                $transferSub = $apple->transferSubFor($account->subject, $target);
            } catch (AppleMigrationException $e) {
                $failed[$e->getMessage()] = ($failed[$e->getMessage()] ?? 0) + 1;
                if ($e->fatal) {
                    $this->error("Apple refused ({$e->getMessage()}, HTTP {$e->status}) — check the OLD team's key, Key ID, Team ID and APPLE_CLIENT_ID. Stopped.");

                    return self::FAILURE;
                }

                continue;
            }
            $account->forceFill([
                'transfer_sub' => $transferSub,
                'transfer_team_id' => $target,
                'transfer_sub_fetched_at' => now(),
            ])->save();
            $done++;
        }

        $this->info("Stored: {$done}.");
        foreach ($failed as $reason => $count) {
            $this->warn("Failed ({$reason}): {$count} — run the command again.");
        }
        $missing = UserSocialAccount::where('provider', SocialProvider::Apple->value)->whereNull('migrated_at')
            ->where(fn ($q) => $q->whereNull('transfer_sub')->orWhere('transfer_team_id', '!=', $target))->count();
        $missing === 0
            ? $this->info('All Apple identities are ready for the transfer.')
            : $this->warn("Still without a transfer identifier: {$missing}. Do not start the transfer yet.");

        return $failed === [] ? self::SUCCESS : self::FAILURE;
    }
}
