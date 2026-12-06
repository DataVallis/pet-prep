<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Auth\TwoFactorService;
use Illuminate\Console\Command;

/**
 * M0-16: lost phone and no recovery code → reset the admin's second factor from the
 * server console; the next /admin visit asks to set it up again.
 */
class ResetAdminTwoFactorCommand extends Command
{
    protected $signature = 'admin:two-factor-reset {email}';

    protected $description = 'Remove the admin second factor of a superadmin (and unlock its wrong-code limits; they set it up again at the next sign-in)';

    public function handle(TwoFactorService $twoFactor): int
    {
        $email = User::normalizeEmail((string) $this->argument('email'));
        $user = User::whereRaw('lower(email) = ?', [$email])->where('is_superadmin', true)->first();
        if ($user === null) {
            $this->error("No superadmin {$email}.");

            return self::FAILURE;
        }
        $twoFactor->reset($user);
        $this->info("2FA removed for {$email}. They set it up again at the next /admin sign-in.");

        return self::SUCCESS;
    }
}
