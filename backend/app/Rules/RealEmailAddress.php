<?php

namespace App\Rules;

use App\Support\EmailDomain;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Refuses an e-mail address that cannot belong to a real person (M6-S15): a reserved or placeholder
 * domain (example.com, *.test, localhost …), a throw-away mailbox, or a domain that receives no mail.
 * Runs after the `email` rule (put `bail` first) and answers with the same message, so a form shows
 * its usual »enter a valid e-mail«. For the public forms; sign-in and registration do not use it.
 */
class RealEmailAddress implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $at = is_string($value) ? strrpos($value, '@') : false;
        $domain = $at === false ? '' : substr($value, $at + 1);
        $check = app(EmailDomain::class);

        if (! str_contains($domain, '.')
            || $check->isReserved($domain)
            || $check->isDisposable($domain)
            || (config('email_signups.check_dns') && ! $check->acceptsMail($domain))) {
            $fail('validation.email')->translate();
        }
    }
}
