<?php

namespace App\Services\RealPet;

use App\Exceptions\RealPetException;
use App\Models\Family;
use App\Models\RealPetCall;
use App\Models\RealPetCallGrant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Call minutes of the phone receptionist (M6-A05, PHASE2_SPEC §7 A8). Counted in seconds.
 *
 *  - Every paid period of the calls subscription gives its minutes once (`included`); what is left
 *    ends with that period. The period is the store's, not the calendar month: a purchase on the
 *    31st must not give two months of calls for one payment.
 *  - A bought pack (`bought`) never expires and stays usable without a subscription.
 *  - A call uses the included minutes first. One call at a time per family. Its minutes are taken
 *    when it begins and the unused part goes back to the same purchase when it ends, so a refund or
 *    a move of the store account during the call changes nothing about who pays for it.
 *  - A refund takes back what is left of that purchase, wherever it is now; one that arrives before
 *    its purchase blocks it.
 *
 * start() / finish() are for the phone provider's webhook (M6-A04, not built yet); whether the
 * family may call at all (switches) is decided there.
 */
class CallMinutesService
{
    /** After the longest possible call plus this, a call whose end was never reported blocks no new one. */
    private const LOST_CALL_GRACE_SECONDS = 300;

    /**
     * A store event of a real-pet subscription (family row locked by the caller).
     *
     * @param  array<string, mixed>  $event
     * @param  int|null  $buyerId  the parent the event is about
     */
    public function subscriptionEvent(Family $family, ?int $buyerId, array $event, string $type, string $productId, ?string $environment): void
    {
        $transactionId = self::str($event['transaction_id'] ?? null);
        $expires = is_numeric($event['expiration_at_ms'] ?? null) ? Carbon::createFromTimestampMs((int) $event['expiration_at_ms']) : null;

        $minutes = self::minutesOf('call_subscriptions', RealPetAccess::baseProduct($productId));
        if (RealPetSubscriptionService::isRefund($event, $type)) {
            if (! $this->revoke($family, RealPetCallGrant::INCLUDED, $transactionId, $productId) && $transactionId !== null && $minutes > 0) {
                $this->grant($family, $buyerId, RealPetCallGrant::INCLUDED, $minutes, $productId, $transactionId, $event, $environment, $expires ?? now(), revoked: true);
            }

            return;
        }
        if ($type === 'REFUND_REVERSED' && $transactionId !== null) {
            RealPetCallGrant::where('transaction_id', $transactionId)->update(['revoked_at' => null, 'updated_at' => now()]);

            return;
        }
        // The store gave more time for the same payment: the minutes last longer, there are no new ones.
        if ($type === 'SUBSCRIPTION_EXTENDED' && $transactionId !== null && $expires !== null) {
            RealPetCallGrant::where('transaction_id', $transactionId)
                ->where('kind', RealPetCallGrant::INCLUDED)->where('expires_at', '<', $expires)->update(['expires_at' => $expires, 'updated_at' => now()]);

            return;
        }

        // Only a paid period: not a free trial, and never without the transaction that proves it.
        if ($minutes === 0 || ! in_array($type, ['INITIAL_PURCHASE', 'RENEWAL'], true) || $transactionId === null || $expires === null
            || strtoupper((string) ($event['period_type'] ?? '')) === 'TRIAL') {
            return;
        }
        $this->grant($family, $buyerId, RealPetCallGrant::INCLUDED, $minutes, $productId, $transactionId, $event, $environment, $expires);
    }

    /**
     * A purchase of a minutes pack (family row locked by the caller).
     *
     * @param  array<string, mixed>  $event
     * @return bool false = this transaction already gave its minutes (also when refunded since)
     */
    public function packBought(Family $family, ?int $buyerId, array $event, string $productId, ?string $environment): bool
    {
        $transactionId = self::str($event['transaction_id'] ?? null) ?? 'event:'.$event['id'];

        return $this->grant($family, $buyerId, RealPetCallGrant::BOUGHT, self::minutesOf('call_packs', $productId), $productId, $transactionId, $event, $environment, null);
    }

    /**
     * @param  array<string, mixed>  $event
     * @return bool something was taken back, or its purchase is still to come and now gives nothing
     */
    public function packRefunded(Family $family, ?int $buyerId, array $event, string $productId, ?string $environment): bool
    {
        $transactionId = self::str($event['transaction_id'] ?? null);

        return $this->revoke($family, RealPetCallGrant::BOUGHT, $transactionId, $productId)
            || ($transactionId !== null && $this->grant($family, $buyerId, RealPetCallGrant::BOUGHT, self::minutesOf('call_packs', $productId), $productId, $transactionId, $event, $environment, null, revoked: true));
    }

    /**
     * TRANSFER of a store account: what these parents bought goes along (refunded and used up too, so
     * a later store event finds it), the included minutes only with their subscription.
     *
     * @param  list<int>  $buyerIds
     */
    public function transfer(Family $from, Family $to, array $buyerIds, bool $withSubscription): int
    {
        return RealPetCallGrant::where('family_id', $from->id)->whereIn('user_id', $buyerIds)
            ->when(! $withSubscription, fn ($q) => $q->where('kind', RealPetCallGrant::BOUGHT))
            ->update(['family_id' => $to->id, 'updated_at' => now()]);
    }

    /**
     * What the family can still use.
     *
     * @return array{included_seconds: int, included_until: string|null, bought_seconds: int}
     */
    public function balance(Family $family): array
    {
        $grants = RealPetCallGrant::where('family_id', $family->id)->usableAt(now())->get();
        $included = $grants->where('kind', RealPetCallGrant::INCLUDED);

        return [
            'included_seconds' => (int) $included->sum(fn (RealPetCallGrant $g): int => $g->left()),
            'included_until' => $included->last()?->expires_at?->toIso8601String(),
            'bought_seconds' => (int) $grants->where('kind', RealPetCallGrant::BOUGHT)->sum(fn (RealPetCallGrant $g): int => $g->left()),
        ];
    }

    /**
     * A call begins; the phone provider must end it after `max_seconds`. The same `$externalId`
     * again answers with the same call while it runs.
     *
     * @throws RealPetException no_call_minutes / call_running / call_ended
     */
    public function start(Family $family, string $externalId): RealPetCall
    {
        return DB::transaction(function () use ($family, $externalId): RealPetCall {
            Family::whereKey($family->id)->lockForUpdate()->first();
            $same = RealPetCall::where('external_id', $externalId)->first();
            if ($same !== null) {
                if ($same->family_id !== $family->id || $same->ended_at !== null) {
                    throw new RealPetException('call_ended', 'This call is over.');
                }

                return $same;
            }
            foreach (RealPetCall::where('family_id', $family->id)->whereNull('ended_at')->get() as $open) {
                if ($open->started_at->copy()->addSeconds($open->max_seconds + self::LOST_CALL_GRACE_SECONDS)->isFuture()) {
                    throw new RealPetException('call_running', 'The family is already on a call.');
                }
                // Its end was never reported: give the minutes back; if it still comes, it counts then.
                $this->giveBack($open->reserved, $open->max_seconds);
                $open->forceFill(['reserved' => []])->save();
            }
            $reserved = $this->take($family->id, (int) config('assistant.max_call_seconds'), now());
            $max = array_sum(array_column($reserved, 'seconds'));
            if ($max === 0) {
                throw new RealPetException('no_call_minutes', 'All call minutes are used.');
            }

            return RealPetCall::create(['family_id' => $family->id, 'external_id' => $externalId, 'max_seconds' => $max, 'reserved' => $reserved, 'started_at' => now()]);
        });
    }

    /** The call ended after `$seconds`. Charged once, never more than `max_seconds`; null = unknown call. */
    public function finish(string $externalId, int $seconds): ?RealPetCall
    {
        $call = RealPetCall::where('external_id', $externalId)->first();
        if ($call === null) {
            return null;
        }

        return DB::transaction(function () use ($call, $seconds): RealPetCall {
            Family::whereKey($call->family_id)->lockForUpdate()->first();
            $call = RealPetCall::findOrFail($call->id);
            if ($call->ended_at !== null) {
                return $call;
            }
            // More than allowed is our phone provider's fault, not the family's.
            $due = min(max(0, $seconds), $call->max_seconds);
            if ($call->reserved === []) {
                $charged = (int) array_sum(array_column($this->take($call->family_id, $due, $call->started_at), 'seconds'));
            } else {
                $this->giveBack($call->reserved, $call->max_seconds - $due);
                $charged = $due;
            }
            if ($charged < $seconds) {
                Log::warning('Call minutes: a call was longer than the balance', ['call_id' => $call->id, 'seconds' => $seconds, 'charged' => $charged]);
            }
            $call->forceFill(['seconds' => max(0, $seconds), 'charged_seconds' => $charged, 'ended_at' => now()])->save();

            return $call;
        });
    }

    /**
     * Take up to `$seconds` from the family's minutes valid at `$at`.
     *
     * @return list<array{grant_id: int, seconds: int}>
     */
    private function take(int $familyId, int $seconds, Carbon $at): array
    {
        $taken = [];
        foreach (RealPetCallGrant::where('family_id', $familyId)->usableAt($at)->lockForUpdate()->get() as $grant) {
            $part = min($grant->left(), $seconds);
            if ($part <= 0) {
                break;
            }
            $grant->forceFill(['used_seconds' => $grant->used_seconds + $part])->save();
            $taken[] = ['grant_id' => $grant->id, 'seconds' => $part];
            $seconds -= $part;
        }

        return $taken;
    }

    /**
     * The unused seconds of a call go back where they came from, the last taken first.
     *
     * @param  list<array{grant_id: int, seconds: int}>  $reserved
     */
    private function giveBack(array $reserved, int $seconds): void
    {
        foreach (array_reverse($reserved) as $part) {
            $back = min($part['seconds'], $seconds);
            if ($back > 0) {
                RealPetCallGrant::whereKey($part['grant_id'])->decrement('used_seconds', $back);
                $seconds -= $back;
            }
        }
    }

    /**
     * Data export (GDPR art. 15 / 20).
     *
     * @return array{grants: list<array<string, mixed>>, calls: list<array<string, mixed>>}
     */
    public function exportFor(Family $family): array
    {
        return [
            'grants' => RealPetCallGrant::where('family_id', $family->id)->orderBy('id')->get()->map(fn (RealPetCallGrant $g): array => [
                'kind' => $g->kind, 'product_id' => $g->product_id, 'store' => $g->store, 'transaction_id' => $g->transaction_id,
                'seconds' => $g->seconds, 'used_seconds' => $g->used_seconds, 'granted_at' => $g->created_at?->toIso8601String(),
                'expires_at' => $g->expires_at?->toIso8601String(), 'revoked_at' => $g->revoked_at?->toIso8601String(),
            ])->values()->all(),
            'calls' => RealPetCall::where('family_id', $family->id)->orderBy('id')->get()->map(fn (RealPetCall $c): array => [
                'started_at' => $c->started_at->toIso8601String(), 'ended_at' => $c->ended_at?->toIso8601String(),
                'seconds' => $c->seconds, 'charged_seconds' => $c->charged_seconds,
            ])->values()->all(),
        ];
    }

    public static function isPack(?string $productId): bool
    {
        return $productId !== null && self::minutesOf('call_packs', $productId) > 0;
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function grant(Family $family, ?int $buyerId, string $kind, int $minutes, string $productId, string $transactionId, array $event, ?string $environment, ?Carbon $expires, bool $revoked = false): bool
    {
        if (RealPetCallGrant::where('transaction_id', $transactionId)->exists()) {
            return false;
        }
        RealPetCallGrant::create([
            'family_id' => $family->id, 'user_id' => $buyerId, 'kind' => $kind, 'product_id' => $productId, 'store' => self::str($event['store'] ?? null),
            'environment' => $environment, 'transaction_id' => $transactionId, 'seconds' => $minutes * 60, 'expires_at' => $expires,
            'revoked_at' => $revoked ? now() : null,
        ]);

        return true;
    }

    /** By transaction in whichever family it is now; without one, the family's newest purchase of the product. */
    private function revoke(Family $family, string $kind, ?string $transactionId, string $productId): bool
    {
        $grants = RealPetCallGrant::where('kind', $kind)->whereNull('revoked_at');
        $grant = $transactionId !== null
            ? $grants->where('transaction_id', $transactionId)->first()
            : $grants->where('family_id', $family->id)->where('product_id', $productId)->orderByDesc('id')->first();
        $grant?->forceFill(['revoked_at' => now()])->save();

        return $grant !== null;
    }

    private static function minutesOf(string $list, string $productId): int
    {
        return max(0, (int) (((array) config('services.revenuecat.'.$list))[$productId] ?? 0));
    }

    private static function str(mixed $v): ?string
    {
        return is_string($v) && $v !== '' ? $v : null;
    }
}
