<?php

namespace App\Services\Auth;

use App\Enums\AuthCodePurpose;
use App\Models\AuthCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * One-time 6-digit e-mail codes (M2-10b): e-mail verification and the forgotten password.
 *
 *  - Only HMAC-SHA256(purpose | user id | code, APP_KEY) is stored; one row per user and purpose,
 *    a new code replaces the old one (the old e-mail is then cancelled by the sender).
 *  - A code is bound to the address it was sent to.
 *  - At most `auth.codes.max_attempts` wrong tries per code, then it is dead (a new code is needed).
 *  - Sending is limited per account and purpose: one per `resend_seconds`, `max_sends_per_hour`.
 *
 * The code itself leaves this service only towards AuthEmailComposer (encrypted e-mail row).
 */
class AuthCodeService
{
    public const RESULT_OK = 'ok';

    public const RESULT_WRONG = 'wrong';

    public const RESULT_EXPIRED = 'expired';

    /** Seconds until another code may be sent; 0 = now. */
    public function sendWaitSeconds(User $user, AuthCodePurpose $purpose): int
    {
        $cooldown = $this->limiterKey($user, $purpose, 'cooldown');
        if (RateLimiter::tooManyAttempts($cooldown, 1)) {
            return max(1, RateLimiter::availableIn($cooldown));
        }
        $hour = $this->limiterKey($user, $purpose, 'hour');
        if (RateLimiter::tooManyAttempts($hour, (int) config('auth.codes.max_sends_per_hour', 5))) {
            return max(1, RateLimiter::availableIn($hour));
        }

        return 0;
    }

    /** A new code for the address (replaces any earlier one) — counts towards the send limits. */
    public function issue(User $user, AuthCodePurpose $purpose, string $email): string
    {
        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        AuthCode::updateOrCreate(
            ['user_id' => $user->id, 'purpose' => $purpose->value],
            [
                'email' => mb_strtolower($email),
                'code_hash' => self::hash($user->id, $purpose, $code),
                'attempts' => 0,
                'expires_at' => now()->addMinutes($purpose->ttlMinutes()),
                'consumed_at' => null,
            ],
        );
        RateLimiter::hit($this->limiterKey($user, $purpose, 'cooldown'), (int) config('auth.codes.resend_seconds', 60));
        RateLimiter::hit($this->limiterKey($user, $purpose, 'hour'), 3600);

        return $code;
    }

    /**
     * Checks (and on success consumes) the user's code. Wrong → one try used; no live code →
     * expired. Runs in its own transaction with the row locked, so two parallel tries can't both pass.
     *
     * @return self::RESULT_*
     */
    public function consume(User $user, AuthCodePurpose $purpose, string $code, string $email): string
    {
        return DB::transaction(function () use ($user, $purpose, $code, $email): string {
            $row = AuthCode::where('user_id', $user->id)->where('purpose', $purpose->value)->lockForUpdate()->first();
            if ($row === null || ! $row->isLive() || $row->email !== mb_strtolower($email)) {
                return self::RESULT_EXPIRED;
            }
            $code = preg_replace('/\D/', '', $code) ?? '';
            if (! hash_equals($row->code_hash, self::hash($user->id, $purpose, $code))) {
                $row->increment('attempts');

                return $row->fresh()?->isLive() ? self::RESULT_WRONG : self::RESULT_EXPIRED;
            }
            $row->forceFill(['consumed_at' => now()])->save();

            return self::RESULT_OK;
        });
    }

    /** Is this (still) the user's live code? The sender drops e-mails whose code was replaced or ran out. */
    public function isLiveCode(int $userId, AuthCodePurpose $purpose, string $code): bool
    {
        $row = AuthCode::where('user_id', $userId)->where('purpose', $purpose->value)->first();

        return $row !== null && $row->isLive() && hash_equals($row->code_hash, self::hash($userId, $purpose, $code));
    }

    /** Kills any open code of the purpose (e.g. a password reset ends a pending verification code). */
    public function revoke(User $user, AuthCodePurpose $purpose): void
    {
        AuthCode::where('user_id', $user->id)->where('purpose', $purpose->value)->whereNull('consumed_at')
            ->update(['consumed_at' => now(), 'updated_at' => now()]);
    }

    public static function hash(int $userId, AuthCodePurpose $purpose, string $code): string
    {
        return hash_hmac('sha256', $purpose->value.'|'.$userId.'|'.$code, (string) config('app.key'));
    }

    private function limiterKey(User $user, AuthCodePurpose $purpose, string $window): string
    {
        return 'auth-code:'.$purpose->value.':'.$user->id.':'.$window;
    }
}
