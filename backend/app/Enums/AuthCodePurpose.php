<?php

namespace App\Enums;

/**
 * What a one-time e-mail code is for (M2-10b). Mirrored in the CHECK constraint
 * `auth_codes_purpose_check`; the value is also the `outbound_emails.kind` of its e-mail.
 */
enum AuthCodePurpose: string
{
    case EmailVerification = 'email_verification';
    case PasswordReset = 'password_reset';

    public function ttlMinutes(): int
    {
        return (int) config('auth.codes.ttl_minutes.'.$this->value, 30);
    }

    /** The purpose of an outbound e-mail kind, null for every other e-mail (shop …). */
    public static function ofEmailKind(?string $kind): ?self
    {
        return $kind === null ? null : self::tryFrom($kind);
    }
}
