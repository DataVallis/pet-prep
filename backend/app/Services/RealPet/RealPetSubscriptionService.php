<?php

namespace App\Services\RealPet;

use App\Enums\PurchaseEventOutcome;
use App\Models\Family;
use App\Models\RealPetSubscription;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * M6-P05: the family's »Moj pravi ljubljenček« store subscription from RevenueCat webhook events
 * (called by RevenueCatWebhookService inside its transaction, family row locked). One row per
 * family = the latest state:
 *
 *  - INITIAL_PURCHASE, RENEWAL, PRODUCT_CHANGE, UNCANCELLATION, SUBSCRIPTION_EXTENDED,
 *    NON_RENEWING_PURCHASE → access until `expiration_at_ms` (granted);
 *  - CANCELLATION → no renewal; access stays until the expiry — except a refund
 *    (`cancel_reason` CUSTOMER_SUPPORT), which ends it now (revoked);
 *  - EXPIRATION → ends at `expiration_at_ms` (or now) (revoked);
 *  - BILLING_ISSUE and anything else → recorded only (RevenueCat's grace period arrives as a
 *    later event with a new expiry).
 *
 * Out of order: an event older than the one that last changed the row (`event_timestamp_ms`)
 * changes nothing. Data of the real pets is never touched here — only access (RealPetAccess).
 */
class RealPetSubscriptionService
{
    private const EXTENDING = ['INITIAL_PURCHASE', 'RENEWAL', 'PRODUCT_CHANGE', 'UNCANCELLATION', 'SUBSCRIPTION_EXTENDED', 'NON_RENEWING_PURCHASE'];

    /**
     * @param  array<string, mixed>  $event
     */
    public function apply(Family $family, array $event, string $type, string $productId, ?string $environment): PurchaseEventOutcome
    {
        $eventAt = self::ms($event['event_timestamp_ms'] ?? null) ?? now();
        $expires = self::ms($event['expiration_at_ms'] ?? null);
        $row = RealPetSubscription::where('family_id', $family->id)->first();
        if ($row !== null && $row->last_event_at !== null && $eventAt->lessThan($row->last_event_at)) {
            Log::info('RealPetSubscription: older event ignored', ['family_id' => $family->id, 'type' => $type]);

            return PurchaseEventOutcome::Recorded;
        }

        $fields = ['last_event_at' => $eventAt, 'last_event_type' => $type];
        $outcome = PurchaseEventOutcome::Recorded;
        if (in_array($type, self::EXTENDING, true)) {
            $fields += [
                'product_id' => $productId,
                'store' => self::str($event['store'] ?? null),
                'environment' => $environment,
                'original_transaction_id' => self::str($event['original_transaction_id'] ?? null) ?? $row?->original_transaction_id,
                'expires_at' => $expires,
                'will_renew' => $type !== 'NON_RENEWING_PURCHASE',
            ];
            $outcome = PurchaseEventOutcome::Granted;
        } elseif ($type === 'CANCELLATION') {
            $fields['will_renew'] = false;
            if (strtoupper((string) ($event['cancel_reason'] ?? '')) === 'CUSTOMER_SUPPORT') {
                // A refund: access ends now (never later than the store said).
                $fields['expires_at'] = $expires !== null && $expires->lessThan(now()) ? $expires : now();
                $outcome = PurchaseEventOutcome::Revoked;
            }
        } elseif ($type === 'EXPIRATION') {
            $fields['will_renew'] = false;
            $fields['expires_at'] = $expires !== null && $expires->lessThan(now()) ? $expires : now();
            $outcome = PurchaseEventOutcome::Revoked;
        }

        if ($row === null) {
            if ($outcome !== PurchaseEventOutcome::Granted) {
                return PurchaseEventOutcome::Recorded; // nothing to end — never create a row from it
            }
            RealPetSubscription::create(['family_id' => $family->id] + $fields);
        } else {
            $row->forceFill($fields)->save();
        }

        return $outcome;
    }

    /**
     * TRANSFER: the subscription row of a sender family moves to the receiver, unless the receiver
     * already has an active one (then the sender's stays). Returns rows moved.
     */
    public function transfer(Family $from, Family $to): int
    {
        $row = RealPetSubscription::where('family_id', $from->id)->first();
        if ($row === null) {
            return 0;
        }
        $existing = RealPetSubscription::where('family_id', $to->id)->first();
        if ($existing !== null && $existing->isActive()) {
            return 0;
        }
        $existing?->delete();
        $row->forceFill(['family_id' => $to->id])->save();

        return 1;
    }

    private static function ms(mixed $ms): ?Carbon
    {
        return is_numeric($ms) ? Carbon::createFromTimestampMs((int) $ms) : null;
    }

    private static function str(mixed $v): ?string
    {
        return is_string($v) && $v !== '' ? $v : null;
    }
}
