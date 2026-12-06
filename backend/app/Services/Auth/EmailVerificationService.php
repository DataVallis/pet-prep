<?php

namespace App\Services\Auth;

use App\Enums\AuthCodePurpose;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * E-mail verification of a parent account (M2-10b, 2026-12-06).
 *
 * A new e-mail + password account gets a 6-digit code by e-mail right after sign-up; the parent
 * types it into the app (`POST /api/parent/email/verify`). Verification never blocks the app — it
 * proves the address before PetPrep relies on it (forgotten password, future account e-mails).
 * Accounts from before M2-10b count as verified (migration), Google / Apple accounts are verified
 * by their provider.
 */
class EmailVerificationService
{
    public const SENT = 'sent';

    public const ALREADY_VERIFIED = 'already_verified';

    public const NO_EMAIL = 'no_email';

    public const TOO_SOON = 'too_soon';

    public function __construct(
        private readonly AuthCodeService $codes,
        private readonly AuthEmailComposer $emails,
    ) {}

    public static function isVerified(User $user): bool
    {
        return $user->email !== null && $user->email !== '' && $user->email_verified_at !== null;
    }

    /**
     * @return array{status: self::SENT|self::ALREADY_VERIFIED|self::NO_EMAIL|self::TOO_SOON, retry_after: int}
     */
    public function send(User $user, string $locale): array
    {
        if ($user->email === null || $user->email === '') {
            return ['status' => self::NO_EMAIL, 'retry_after' => 0];
        }
        if (self::isVerified($user)) {
            return ['status' => self::ALREADY_VERIFIED, 'retry_after' => 0];
        }
        $wait = $this->codes->sendWaitSeconds($user, AuthCodePurpose::EmailVerification);
        if ($wait > 0) {
            return ['status' => self::TOO_SOON, 'retry_after' => $wait];
        }
        DB::transaction(function () use ($user, $locale): void {
            $code = $this->codes->issue($user, AuthCodePurpose::EmailVerification, (string) $user->email);
            $this->emails->queue($user, AuthCodePurpose::EmailVerification, $code, (string) $user->email, $locale);
        });

        return ['status' => self::SENT, 'retry_after' => (int) config('auth.codes.resend_seconds', 60)];
    }

    /**
     * @return AuthCodeService::RESULT_*|self::ALREADY_VERIFIED|self::NO_EMAIL
     */
    public function verify(User $user, string $code): string
    {
        if ($user->email === null || $user->email === '') {
            return self::NO_EMAIL;
        }
        if (self::isVerified($user)) {
            return self::ALREADY_VERIFIED;
        }
        $result = $this->codes->consume($user, AuthCodePurpose::EmailVerification, $code, (string) $user->email);
        if ($result === AuthCodeService::RESULT_OK) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $result;
    }
}
