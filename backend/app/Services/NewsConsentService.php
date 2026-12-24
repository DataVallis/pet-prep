<?php

namespace App\Services;

use App\Models\KlaviyoProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * A parent's consent to PetPrep news by e-mail, given in the app (M6-S19, David 2026-12-24): the
 * optional, unticked box at sign-up and the switch in the parent settings. It lives on the account,
 * so it follows a changed e-mail and goes with a deleted account. The Klaviyo sync reads it; an
 * unsubscribe in Klaviyo clears it.
 */
class NewsConsentService
{
    /** Wording shown next to the box / switch; a new text gets a new version. */
    public const VERSION = 'app-2026-12';

    /** @return array<string, mixed> columns of a NEW parent (not consented → nothing stored) */
    public static function columns(bool $consented): array
    {
        return $consented ? ['news_consent_at' => now(), 'news_consent_version' => self::VERSION] : [];
    }

    public function set(User $parent, bool $consented): void
    {
        if (! $parent->isParent() || $consented === ($parent->news_consent_at !== null)) {
            return;
        }
        DB::transaction(function () use ($parent, $consented) {
            if (! $consented) {
                $parent->forceFill(['news_consent_at' => null, 'news_consent_version' => null])->save();
                if (filled($parent->email)) {
                    // Withdrawn = no news at all, also from an older sign-up on the website.
                    KlaviyoProfile::exclude($parent->email);
                    $parent->refresh();
                }

                return;
            }
            $parent->forceFill([...self::columns(true), 'klaviyo_opted_out_at' => null])->save();
            if (filled($parent->email)) {
                // Offered to the list again, also when this address was on it before an unsubscribe.
                DB::update("UPDATE klaviyo_profiles SET payload_hash = '', lists = lists - 'newsletter' WHERE email = ? AND payload_hash IS NOT NULL", [User::normalizeEmail($parent->email)]);
            }
        });
    }
}
