<?php

namespace App\Services\RealPet;

use App\Models\Family;
use App\Models\RealPetSubscription;
use App\Services\AppSettingsService;

/**
 * Who may use »Moj pravi ljubljenček« beyond the admin switch (PHASE2_SPEC §6 P7, M6-P05).
 *
 *  - `preview` — the admin's `subscription_required` is off (default): every family with the
 *    switch on may read and write (free preview, as before M6-P05).
 *  - `subscribed` — the gate is on and the family's store subscription runs (`expires_at` > now).
 *  - `lapsed` — the gate is on and the subscription ran out: the data stays, READ-ONLY (Claude's
 *    default 2026-12-20 — David decides before the sale what happens to data after a lapse).
 *  - `subscription_required` — the gate is on and the family never subscribed: read-only (empty).
 *
 * Deleting a real pet, export and account deletion are never gated.
 */
class RealPetAccess
{
    public const PREVIEW = 'preview';

    public const SUBSCRIBED = 'subscribed';

    public const LAPSED = 'lapsed';

    public const REQUIRED = 'subscription_required';

    public function __construct(private readonly AppSettingsService $settings) {}

    /** @return 'preview'|'subscribed'|'lapsed'|'subscription_required' */
    public function state(Family $family): string
    {
        if (! $this->settings->storedRealPet()['subscription_required']) {
            return self::PREVIEW;
        }
        $subscription = RealPetSubscription::where('family_id', $family->id)->first();

        return match (true) {
            $subscription === null => self::REQUIRED,
            $subscription->isActive() => self::SUBSCRIBED,
            default => self::LAPSED,
        };
    }

    public function canWrite(Family $family): bool
    {
        return in_array($this->state($family), [self::PREVIEW, self::SUBSCRIBED], true);
    }

    /**
     * The family's subscription for the app (null = none on record).
     *
     * @return array{product_id: string, store: string|null, expires_at: string|null, will_renew: bool, active: bool}|null
     */
    public function subscriptionPayload(Family $family): ?array
    {
        $full = $this->exportPayload($family);

        return $full === null ? null : array_intersect_key($full, array_flip(['product_id', 'store', 'expires_at', 'will_renew', 'active']));
    }

    /**
     * Everything stored about the family's subscription (GDPR export).
     *
     * @return array{product_id: string, store: string|null, environment: string|null, original_transaction_id: string|null, expires_at: string|null, will_renew: bool, active: bool, last_event_at: string|null, last_event_type: string|null}|null
     */
    public function exportPayload(Family $family): ?array
    {
        $subscription = RealPetSubscription::where('family_id', $family->id)->first();

        return $subscription === null ? null : [
            'product_id' => $subscription->product_id,
            'store' => $subscription->store,
            'environment' => $subscription->environment,
            'original_transaction_id' => $subscription->original_transaction_id,
            'expires_at' => $subscription->expires_at?->toIso8601String(),
            'will_renew' => $subscription->will_renew,
            'active' => $subscription->isActive(),
            'last_event_at' => $subscription->last_event_at?->toIso8601String(),
            'last_event_type' => $subscription->last_event_type,
        ];
    }

    /** @return list<string> the store subscription products (services.revenuecat.real_pet_products) */
    public static function products(): array
    {
        return array_values(array_filter((array) config('services.revenuecat.real_pet_products', []), 'is_string'));
    }

    /**
     * M6-A05: Google Play subscriptions reach RevenueCat as `<subscription_id>:<base_plan_id>`
     * (e.g. `petprep_real_pet_monthly:monthly`), so the part before `:` counts too.
     */
    public static function isProduct(?string $productId): bool
    {
        if ($productId === null || $productId === '') {
            return false;
        }

        return in_array($productId, self::products(), true)
            || in_array(self::baseProduct($productId), self::products(), true);
    }

    /** The store product id without Google's `:base_plan` suffix (`petprep_real_pet_monthly:monthly` → `petprep_real_pet_monthly`). */
    public static function baseProduct(string $productId): string
    {
        return explode(':', $productId, 2)[0];
    }
}
