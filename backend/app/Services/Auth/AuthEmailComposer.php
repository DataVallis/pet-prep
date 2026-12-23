<?php

namespace App\Services\Auth;

use App\Enums\AuthCodePurpose;
use App\Models\OutboundEmail;
use App\Models\User;
use App\Support\CompanyLine;
use App\Support\RequestLocale;

/**
 * Queues the account e-mail with a one-time code (M2-10b) in `outbound_emails` (sent by
 * `emails:send`). The stored HTML / text hold CODE_TOKEN; the code itself is only in the row's
 * `secret` (encrypted cast) and is put in by OutboundEmailSender right before sending, then wiped.
 * Pure DB work — never sends anything itself.
 */
class AuthEmailComposer
{
    /** Stands in for the code in the stored HTML / text. */
    public const CODE_TOKEN = '[[petprep-auth-code]]';

    /** Languages with e-mail texts (lang/<l>/auth_mail.php) — all 15 website languages. */
    public const LOCALES = ['en', 'sl', 'cs', 'da', 'de', 'es', 'fi', 'fr', 'hr', 'it', 'nb', 'nl', 'pl', 'pt', 'sv'];

    /** The e-mail language from the request's Accept-Language (any of LOCALES), else English. */
    public static function localeFrom(?string $acceptLanguage): string
    {
        return RequestLocale::fromHeader($acceptLanguage, self::LOCALES) ?? 'en';
    }

    public function queue(User $user, AuthCodePurpose $purpose, string $code, string $email, string $locale): OutboundEmail
    {
        $locale = in_array($locale, self::LOCALES, true) ? $locale : 'en';
        $mail = $this->compose($user, $purpose, $locale);

        return OutboundEmail::create([
            'kind' => $purpose->value,
            'user_id' => $user->id,
            'to_address' => $email,
            'to_name' => $user->name,
            'subject' => $mail['subject'],
            'html' => $mail['html'],
            'text' => $mail['text'],
            'secret' => $code,
            'locale' => $locale,
            'status' => OutboundEmail::STATUS_PENDING,
            'next_attempt_at' => now(),
        ]);
    }

    /**
     * @return array{subject: string, html: string, text: string}
     */
    public function compose(User $user, AuthCodePurpose $purpose, string $locale): array
    {
        $t = fn (string $key, array $replace = []): string => (string) trans('auth_mail.'.$key, $replace, $locale);
        $reset = $purpose === AuthCodePurpose::PasswordReset;
        $minutes = $purpose->ttlMinutes();
        $vars = [
            'locale' => $locale,
            'subject' => $t($reset ? 'reset_subject' : 'verify_subject'),
            'preheader' => $t($reset ? 'reset_preheader' : 'verify_preheader'),
            'hello' => $t('hello', ['name' => (string) $user->name]),
            'intro' => $t($reset ? 'reset_intro' : 'verify_intro'),
            'codeLabel' => $t('code_label'),
            'code' => self::CODE_TOKEN,
            'valid' => $minutes % 60 === 0 && $minutes >= 120
                ? $t('valid_hours', ['hours' => intdiv($minutes, 60)])
                : $t('valid_minutes', ['minutes' => $minutes]),
            'ignore' => $t($reset ? 'reset_ignore' : 'verify_ignore'),
            'neverShare' => $t('never_share'),
            'signoff' => $t('signoff'),
            'footer' => $t('footer'),
            'company' => CompanyLine::for($locale),
            'logoUrl' => (string) config('shop.branding.logo_url'),
        ];

        $text = implode("\n", [
            $vars['hello'], '', $vars['intro'], '',
            $vars['codeLabel'].': '.self::CODE_TOKEN, $vars['valid'], '',
            $vars['ignore'], $vars['neverShare'], '', $vars['signoff'], '', $vars['footer'], $vars['company'],
        ]);

        return ['subject' => $vars['subject'], 'html' => view('emails.auth.code', $vars)->render(), 'text' => $text];
    }
}
