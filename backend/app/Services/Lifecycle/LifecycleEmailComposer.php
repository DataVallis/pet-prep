<?php

namespace App\Services\Lifecycle;

use App\Enums\LifecycleEmailKind;
use App\Models\DevicePushToken;
use App\Models\OutboundEmail;
use App\Models\Pet;
use App\Models\User;
use App\Services\Auth\AuthEmailComposer;
use App\Support\ClockText;
use App\Support\CompanyLine;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\URL;

/**
 * Text and HTML of the parents' service e-mails (M6-S20), lang/<l>/lifecycle_mail.php in all 15
 * languages. Data minimisation: the pet's name and numbers only, never the child's name. No prices.
 */
class LifecycleEmailComposer
{
    public const VARIANT_CERTIFICATE = 'certificate';

    public const VARIANT_REPORT = 'report';

    public const VARIANT_GAME_OVER = 'game_over';

    /**
     * The parent's language: their latest app device, else their latest e-mail from us, else English.
     */
    public static function localeOf(User $user): string
    {
        $locale = DevicePushToken::where('user_id', $user->id)->whereNotNull('locale')
            ->orderByDesc('last_seen_at')->orderByDesc('id')->value('locale')
            ?? OutboundEmail::where('user_id', $user->id)->orderByDesc('id')->value('locale');

        return in_array($locale, AuthEmailComposer::LOCALES, true) ? (string) $locale : 'en';
    }

    /** Signed link (never expires) that switches the reminders off; the same URL takes the one-click POST (RFC 8058). */
    public static function optOutUrl(int $userId, string $locale): string
    {
        return rtrim((string) config('app.url'), '/')
            .URL::signedRoute('emails.reminders', ['user' => $userId, 'lang' => $locale], absolute: false);
    }

    /**
     * @param  array{variant?: string, ends_at?: CarbonInterface, days?: array{0: int, 1: int}|null}  $data
     * @return array{subject: string, html: string, text: string}
     */
    public function compose(User $user, Pet $pet, LifecycleEmailKind $kind, string $locale, array $data = []): array
    {
        $block = $kind === LifecycleEmailKind::ChallengeFinished ? ($data['variant'] ?? self::VARIANT_REPORT) : $kind->value;
        $t = fn (string $key, array $replace = []): string => (string) trans('lifecycle_mail.'.$key, $replace, $locale);

        $name = trim((string) preg_replace('/\s+/u', ' ', (string) $pet->name));
        $facts = [];
        if (isset($data['ends_at'])) {
            $facts[] = ['label' => $t('ends_label'), 'value' => self::dateTime($data['ends_at'], $pet->effectiveTimezone(), $locale)];
        }
        if (isset($data['days'])) {
            $facts[] = ['label' => $t('days_label'), 'value' => $data['days'][0].' / '.$data['days'][1]];
        }

        $subject = $t($block.'.subject');
        $vars = [
            'locale' => $locale,
            'subject' => $name !== '' ? $name.': '.$subject : mb_strtoupper(mb_substr($subject, 0, 1)).mb_substr($subject, 1),
            'hello' => (string) trans('auth_mail.hello', ['name' => (string) $user->name], $locale),
            'first' => $t($block.'.first'),
            'facts' => $facts,
            'second' => $t($block.'.second'),
            'signoff' => (string) trans('auth_mail.signoff', [], $locale),
            'footer' => (string) trans('auth_mail.footer', [], $locale),
            'optOutUrl' => self::optOutUrl($user->id, $locale),
            'optOut' => $t('opt_out'),
            'company' => CompanyLine::for($locale),
            'logoUrl' => (string) config('shop.branding.logo_url'),
        ];

        $text = implode("\n", [
            $vars['hello'], '', $vars['first'], '',
            ...array_map(fn (array $f): string => $f['label'].': '.$f['value'], $facts), ...($facts !== [] ? [''] : []),
            $vars['second'], '', $vars['signoff'], '',
            $vars['footer'], $vars['optOut'].': '.$vars['optOutUrl'], $vars['company'],
        ]);

        return ['subject' => $vars['subject'], 'html' => view('emails.lifecycle.message', $vars)->render(), 'text' => $text];
    }

    /** »December 31, 2026, 10:15 AM« / »31. december 2026, 10:15« on the pet's clock. */
    private static function dateTime(CarbonInterface $at, string $timezone, string $locale): string
    {
        $local = $at->copy()->setTimezone($timezone);

        return $local->locale($locale)->isoFormat('LL').', '.ClockText::at($local, $timezone, $locale === 'en', $locale);
    }
}
