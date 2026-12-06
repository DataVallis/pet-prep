<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Support\Auth\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Admin second factor (ROADMAP M0-16, David 2026-12-06). Every superadmin must set up
 * an authenticator app (TOTP) before using /admin; each new session asks for a code
 * (or a one-time recovery code) after the password. The ONLY writer of the
 * `users.two_factor_*` columns. Lost phone + no recovery code → server console:
 * `php artisan admin:two-factor-reset <email>`.
 */
class TwoFactorService
{
    public const RECOVERY_CODES = 8;

    public const SESSION_PASSED = 'admin_2fa_passed';

    public const SESSION_SETUP_SECRET = 'admin_2fa_setup_secret';

    public function enabled(User $user): bool
    {
        return $user->two_factor_confirmed_at !== null && filled($user->two_factor_secret);
    }

    public function passed(Request $request, User $user): bool
    {
        return $request->hasSession() && $request->session()->get(self::SESSION_PASSED) === $user->getKey();
    }

    public function markPassed(Request $request, User $user): void
    {
        $request->session()->put(self::SESSION_PASSED, $user->getKey());
    }

    /** The pending secret of this session's setup (made once, kept until confirmed). */
    public function setupSecret(Request $request): string
    {
        $secret = $request->session()->get(self::SESSION_SETUP_SECRET);
        if (! is_string($secret) || $secret === '') {
            $secret = Totp::newSecret();
            $request->session()->put(self::SESSION_SETUP_SECRET, $secret);
        }

        return $secret;
    }

    /**
     * Confirm the setup with a code from the app. Returns the recovery codes (shown
     * once) or null for a wrong code.
     *
     * @return list<string>|null
     */
    public function confirm(Request $request, User $user, string $code): ?array
    {
        $secret = $this->setupSecret($request);
        $step = Totp::verify($secret, $code, time());
        if ($step === null) {
            return null;
        }

        $codes = $this->newRecoveryCodes();
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => array_map(fn (string $c) => Hash::make($c), $codes),
            'two_factor_confirmed_at' => now(),
            'two_factor_last_step' => $step,
        ])->save();

        $request->session()->forget(self::SESSION_SETUP_SECRET);
        $this->markPassed($request, $user);
        Log::info('Admin 2FA enabled', ['user_id' => $user->getKey()]);

        return $codes;
    }

    /** A code from the app (never the same step twice) or an unused recovery code. */
    public function verify(User $user, string $input): bool
    {
        $input = trim($input);

        return DB::transaction(function () use ($user, $input): bool {
            /** @var User $locked */
            $locked = User::whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            if (! $this->enabled($locked)) {
                return false;
            }

            $step = Totp::verify((string) $locked->two_factor_secret, $input, time(), $locked->two_factor_last_step);
            if ($step !== null) {
                $locked->forceFill(['two_factor_last_step' => $step])->save();

                return true;
            }

            $normalised = strtolower(str_replace(' ', '', $input));
            $hashes = $locked->two_factor_recovery_codes ?? [];
            foreach ($hashes as $index => $hash) {
                if (is_string($hash) && Hash::check($normalised, $hash)) {
                    unset($hashes[$index]);
                    $locked->forceFill(['two_factor_recovery_codes' => array_values($hashes)])->save();
                    Log::warning('Admin 2FA recovery code used', ['user_id' => $locked->getKey(), 'left' => count($hashes)]);

                    return true;
                }
            }

            return false;
        });
    }

    /**
     * Rate-limiter keys of the 2FA pages: [5-minute window, daily window]
     * (TwoFactorController). The console reset clears both.
     *
     * @return array{0: string, 1: string}
     */
    public static function throttleKeys(User $user): array
    {
        return ['admin-2fa:'.$user->getKey(), 'admin-2fa-daily:'.$user->getKey()];
    }

    public function reset(User $user): void
    {
        foreach (self::throttleKeys($user) as $key) {
            RateLimiter::clear($key);
        }
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();
        Log::warning('Admin 2FA reset', ['user_id' => $user->getKey()]);
    }

    /** @return list<string> e.g. "k3f9x-2mq7p" */
    private function newRecoveryCodes(): array
    {
        $codes = [];
        for ($i = 0; $i < self::RECOVERY_CODES; $i++) {
            $codes[] = strtolower(Str::random(5).'-'.Str::random(5));
        }

        return $codes;
    }
}
