<?php

namespace App\Services\Auth;

use App\Enums\AuthCodePurpose;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Forgotten password of a parent account (M2-10b, 2026-12-06).
 *
 *  1. `POST /api/password/forgot {email}` — always the same 202, whether or not the address has an
 *     account (no enumeration). Only a PARENT account WITH a password (not a superadmin — they reset
 *     on the server, not a Google / Apple-only account, not a child) gets a 6-digit code (30 min).
 *  2. `POST /api/password/reset {email, code, password, password_confirmation}` — a right code sets
 *     the new password, signs the account out everywhere (all its tokens), clears the sign-in
 *     lockout and marks the e-mail verified (the code proved the mailbox). Wrong / expired / unknown
 *     all answer the same 422 `code_invalid`; 5 wrong tries kill the code.
 */
class PasswordResetService
{
    public function __construct(
        private readonly AuthCodeService $codes,
        private readonly AuthEmailComposer $emails,
        private readonly PasswordLoginGuard $loginGuard,
    ) {}

    /** Queues a code when the address belongs to an account that may reset; silent otherwise. */
    public function request(string $email, string $locale): void
    {
        $user = $this->resettable($email);
        if ($user === null) {
            return;
        }
        if ($this->codes->sendWaitSeconds($user, AuthCodePurpose::PasswordReset) > 0) {
            // Same answer to the caller; the limit just stops mail bombing of one mailbox.
            Log::info('Password reset code not sent: send limit', ['user_id' => $user->id]);

            return;
        }
        DB::transaction(function () use ($user, $locale): void {
            $code = $this->codes->issue($user, AuthCodePurpose::PasswordReset, (string) $user->email);
            $this->emails->queue($user, AuthCodePurpose::PasswordReset, $code, (string) $user->email, $locale);
        });
    }

    /** true = password changed; false = the code is wrong, used, expired or the account can't reset. */
    public function reset(string $email, string $code, string $password): bool
    {
        $user = $this->resettable($email);
        if ($user === null) {
            return false;
        }
        if ($this->codes->consume($user, AuthCodePurpose::PasswordReset, $code, (string) $user->email) !== AuthCodeService::RESULT_OK) {
            return false;
        }

        DB::transaction(function () use ($user, $password): void {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $locked->forceFill([
                'password' => $password, // hashed by the model cast
                'remember_token' => null,
                'email_verified_at' => $locked->email_verified_at ?? now(),
            ])->save();
            // Signed out everywhere: the app signs in again with the new password.
            $locked->tokens()->delete();
            $this->codes->revoke($locked, AuthCodePurpose::EmailVerification);
        });
        $this->loginGuard->clear((string) $user->email);
        Log::info('Password reset', ['user_id' => $user->id]);

        return true;
    }

    private function resettable(string $email): ?User
    {
        $user = User::findByEmail($email);
        if ($user === null || ! $user->isParent() || $user->isSuperadmin() || ! $user->hasPassword()) {
            return null;
        }

        return $user;
    }
}
