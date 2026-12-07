<?php

namespace App\Console\Commands;

use App\Enums\SocialProvider;
use App\Models\User;
use App\Models\UserSocialAccount;
use App\Services\Auth\AppleMigrationException;
use App\Services\Auth\AppleUserMigrationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * IOS_APP_TRANSFER.md C3 — AFTER the transfer was accepted, with the NEW team's Sign in with
 * Apple key configured: exchange every stored `transfer_sub` for the new team's `sub` and
 * switch the link to it (old value kept in `legacy_subject`). Must run within 60 days of the
 * transfer. Parents who sign in earlier are switched by the `transfer_sub` claim of their
 * token (UserSocialAccount::findForIdentity). Idempotent. Prints counts only.
 */
class AppleTransferCompleteCommand extends Command
{
    protected $signature = 'apple:transfer-complete
        {--dry-run : Only count, call nothing, write nothing}';

    protected $description = 'iOS app transfer (C3): exchange stored Sign in with Apple transfer identifiers for the new team\'s user ids';

    public function handle(AppleUserMigrationService $apple): int
    {
        $team = strtoupper($apple->teamId());
        $pending = UserSocialAccount::where('provider', SocialProvider::Apple->value)
            ->whereNull('migrated_at')->whereNotNull('transfer_sub');
        $todo = (clone $pending)->count();
        $wrongTeam = (clone $pending)->where('transfer_team_id', '!=', $team)->count();
        $without = UserSocialAccount::where('provider', SocialProvider::Apple->value)
            ->whereNull('migrated_at')->whereNull('transfer_sub')->count();

        $this->info("To migrate: {$todo}; Apple identities without a transfer identifier: {$without}.");
        if ($todo === 0) {
            return self::SUCCESS;
        }
        if ($wrongTeam > 0) {
            $this->error("This server signs for team {$team}, but {$wrongTeam} transfer identifiers were issued for another team. Set the NEW team's APPLE_TEAM_ID / APPLE_KEY_ID / APPLE_SIGN_IN_PRIVATE_KEY first (or prepare again for this team).");

            return self::FAILURE;
        }
        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }
        if (! $apple->isConfigured()) {
            $this->error('The Sign in with Apple key is not configured (APPLE_SIGN_IN_PRIVATE_KEY / APPLE_TEAM_ID / APPLE_KEY_ID).');

            return self::FAILURE;
        }

        $done = 0;
        $conflicts = 0;
        $failed = [];
        foreach ($pending->orderBy('id')->lazyById(100) as $account) {
            /** @var UserSocialAccount $account */
            try {
                $identity = $apple->exchange((string) $account->transfer_sub);
            } catch (AppleMigrationException $e) {
                $failed[$e->getMessage()] = ($failed[$e->getMessage()] ?? 0) + 1;
                if ($e->fatal) {
                    $this->error("Apple refused ({$e->getMessage()}, HTTP {$e->status}) — check the NEW team's key, Key ID, Team ID and that the transfer was accepted. Stopped.");

                    return self::FAILURE;
                }

                continue;
            }

            $outcome = DB::transaction(function () use ($account, $identity): string {
                $row = UserSocialAccount::whereKey($account->id)->lockForUpdate()->first();
                if ($row === null || $row->migrated_at !== null) {
                    return 'skipped'; // deleted meanwhile, or switched by a sign-in
                }
                $taken = UserSocialAccount::where('provider', SocialProvider::Apple->value)
                    ->where('subject', $identity['sub'])->whereKeyNot($row->id)->exists();
                if ($taken) {
                    return 'conflict'; // the parent created a second account after the transfer
                }
                $row->adoptSubject($identity['sub']);
                if ($row->migrated_at === null) {
                    $row->forceFill(['migrated_at' => now()])->save(); // same sub on both teams
                }
                if ($identity['email'] !== null && $identity['email'] !== $row->email) {
                    // The old team's Hide My Email relay stops forwarding after the transfer: when the
                    // account e-mail was that relay, move it to the new team's relay (if free).
                    $user = User::whereKey($row->user_id)->lockForUpdate()->first();
                    if ($user !== null && $row->email !== null && $user->email !== null
                        && mb_strtolower($user->email) === mb_strtolower($row->email)
                        && str_ends_with(mb_strtolower($row->email), '@privaterelay.appleid.com')
                        && User::findByEmail($identity['email']) === null) {
                        $user->forceFill(['email' => $identity['email']])->save();
                    }
                    $row->forceFill(['email' => $identity['email']])->save();
                }

                return 'done';
            });
            $outcome === 'done' ? $done++ : ($outcome === 'conflict' ? $conflicts++ : null);
        }

        $this->info("Migrated: {$done}.");
        if ($conflicts > 0) {
            $this->warn("Skipped {$conflicts}: the parent already has a second account with the new Apple id (signed up again after the transfer). Merge by hand if they ask.");
        }
        foreach ($failed as $reason => $count) {
            $this->warn("Failed ({$reason}): {$count} — run the command again (within 60 days of the transfer).");
        }

        return $failed === [] ? self::SUCCESS : self::FAILURE;
    }
}
