<?php

use App\Enums\FamilyRole;
use App\Enums\RealPetMode;
use App\Exceptions\RealPetException;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\PurchaseEvent;
use App\Models\RealPetCall;
use App\Models\RealPetCallGrant;
use App\Models\User;
use App\Services\AccountExportService;
use App\Services\AppSettingsService;
use App\Services\FamilyService;
use App\Services\RealPet\CallMinutesService;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

/*
|--------------------------------------------------------------------------
| M6-A05 call minutes of the phone receptionist (PHASE2_SPEC §7 A8).
|--------------------------------------------------------------------------
*/

const RCM_CALLS = 'petprep_real_pet_calls_monthly';
const RCM_PACK = 'petprep_real_pet_minutes_10';

beforeEach(function () {
    $this->withoutMiddleware([ThrottleRequests::class]);
    Carbon::setTestNow(Carbon::parse('2027-01-31 09:00:00', 'UTC'));
    config(['services.revenuecat.webhook_secret' => 'rcm', 'services.revenuecat.accept_sandbox' => false]);
});

/** @return array{0: User, 1: Family} */
function rcmFamily(): array
{
    $parent = User::factory()->parent()->create(['timezone' => 'Europe/Ljubljana']);

    return [$parent, app(FamilyService::class)->ensureFamilyFor($parent)];
}

/** One store event; returns its stored outcome. */
function rcmEvent(User $parent, string $type, string $product, string $transaction, ?string $expires = null, array $extra = []): string
{
    app('auth')->forgetGuards();
    $id = (string) Str::uuid();
    postJson('/api/webhooks/revenuecat', ['event' => $extra + [
        'id' => $id, 'type' => $type, 'app_user_id' => (string) $parent->id, 'original_app_user_id' => null, 'aliases' => [],
        'product_id' => $product, 'store' => 'APP_STORE', 'environment' => 'PRODUCTION', 'period_type' => 'NORMAL',
        'transaction_id' => $transaction, 'original_transaction_id' => 'otx', 'purchased_at_ms' => now()->getTimestampMs(),
        'expiration_at_ms' => $expires === null ? null : Carbon::parse($expires, 'UTC')->getTimestampMs(),
        'event_timestamp_ms' => now()->getTimestampMs(),
    ]], ['Authorization' => 'Bearer rcm'])->assertOk();

    return PurchaseEvent::where('event_id', $id)->firstOrFail()->outcome->value;
}

/** @return array{0: int, 1: int} included, bought seconds left */
function rcmLeft(Family $family): array
{
    $balance = app(CallMinutesService::class)->balance($family);

    return [$balance['included_seconds'], $balance['bought_seconds']];
}

function rcmCall(Family $family, string $id, int $seconds): RealPetCall
{
    app(CallMinutesService::class)->start($family, $id);
    Carbon::setTestNow(now()->addSeconds($seconds));

    return app(CallMinutesService::class)->finish($id, $seconds) ?? throw new RuntimeException('unknown call');
}

describe('subscription', function () {
    it('gives 10 minutes per paid period, not per calendar month, and once per transaction', function () {
        [$parent, $family] = rcmFamily();
        expect(rcmEvent($parent, 'INITIAL_PURCHASE', RCM_CALLS.':monthly', 't1', '2027-02-28 09:00:00'))->toBe('granted')
            ->and(rcmLeft($family))->toBe([600, 0]);
        rcmEvent($parent, 'INITIAL_PURCHASE', RCM_CALLS.':monthly', 't1', '2027-02-28 09:00:00');
        expect(rcmLeft($family))->toBe([600, 0]);

        rcmCall($family, 'c1', 200);
        Carbon::setTestNow(Carbon::parse('2027-02-01 12:00:00', 'UTC'));
        expect(rcmLeft($family))->toBe([400, 0]);

        // The next period starts fresh; the 400 seconds end with the old one.
        Carbon::setTestNow(Carbon::parse('2027-02-28 09:00:01', 'UTC'));
        expect(rcmLeft($family))->toBe([0, 0]);
        rcmEvent($parent, 'RENEWAL', RCM_CALLS.':monthly', 't2', '2027-03-28 09:00:00');
        expect(rcmLeft($family))->toBe([600, 0]);
    });

    it('gives nothing for the cheaper plan, a trial, a sandbox purchase or a cancelled renewal', function () {
        [$parent, $family] = rcmFamily();
        rcmEvent($parent, 'INITIAL_PURCHASE', 'petprep_real_pet_monthly', 't1', '2027-02-28 09:00:00');
        rcmEvent($parent, 'INITIAL_PURCHASE', RCM_CALLS, 't2', '2027-02-28 09:00:00', ['period_type' => 'TRIAL']);
        rcmEvent($parent, 'INITIAL_PURCHASE', RCM_CALLS, 't3', '2027-02-28 09:00:00', ['environment' => 'SANDBOX']);
        rcmEvent($parent, 'UNCANCELLATION', RCM_CALLS, 't4', '2027-02-28 09:00:00');
        rcmEvent($parent, 'PRODUCT_CHANGE', RCM_CALLS, 't5', '2027-02-28 09:00:00');
        expect(RealPetCallGrant::count())->toBe(0);
    });

    it('keeps the minutes to the end after a cancellation, longer after an extension, and takes them back on a refund', function () {
        [$parent, $family] = rcmFamily();
        rcmEvent($parent, 'INITIAL_PURCHASE', RCM_CALLS, 't1', '2027-02-28 09:00:00');
        rcmEvent($parent, 'CANCELLATION', RCM_CALLS, 't1', '2027-02-28 09:00:00', ['cancel_reason' => 'UNSUBSCRIBE']);
        rcmEvent($parent, 'SUBSCRIPTION_EXTENDED', RCM_CALLS, 't1', '2027-03-05 09:00:00');
        expect(rcmLeft($family))->toBe([600, 0])
            ->and(app(CallMinutesService::class)->balance($family)['included_until'])->toStartWith('2027-03-05');

        rcmEvent($parent, 'CANCELLATION', RCM_CALLS, 't1', '2027-02-28 09:00:00', ['cancel_reason' => 'CUSTOMER_SUPPORT']);
        expect(rcmLeft($family))->toBe([0, 0]);
        rcmEvent($parent, 'INITIAL_PURCHASE', RCM_CALLS, 't1', '2027-02-28 09:00:00');
        expect(rcmLeft($family))->toBe([0, 0]);
        rcmEvent($parent, 'REFUND_REVERSED', RCM_CALLS, 't1', '2027-02-28 09:00:00');
        expect(rcmLeft($family))->toBe([600, 0]);
    });
});

describe('packs', function () {
    it('never expire, work without a subscription, count once and go back on a refund', function () {
        [$parent, $family] = rcmFamily();
        expect(rcmEvent($parent, 'NON_RENEWING_PURCHASE', RCM_PACK, 'p1'))->toBe('granted')
            ->and(rcmEvent($parent, 'NON_RENEWING_PURCHASE', RCM_PACK, 'p1'))->toBe('recorded')
            ->and(rcmEvent($parent, 'NON_RENEWING_PURCHASE', RCM_PACK, 'p2'))->toBe('granted');
        Carbon::setTestNow(now()->addYears(3));
        expect(rcmLeft($family))->toBe([0, 1200]);

        rcmCall($family, 'c1', 100);
        expect(rcmEvent($parent, 'CANCELLATION', RCM_PACK, 'p1', null, ['cancel_reason' => 'CUSTOMER_SUPPORT']))->toBe('revoked')
            ->and(rcmLeft($family))->toBe([0, 600])
            ->and(rcmEvent($parent, 'NON_RENEWING_PURCHASE', RCM_PACK, 'p1'))->toBe('recorded')
            ->and(rcmEvent($parent, 'CANCELLATION', RCM_PACK, 'p1', null, ['cancel_reason' => 'CUSTOMER_SUPPORT']))->toBe('ignored')
            ->and(rcmLeft($family))->toBe([0, 600]);
    });
});

describe('calls', function () {
    it('use the included minutes first, then the bought ones, and are charged once', function () {
        [$parent, $family] = rcmFamily();
        rcmEvent($parent, 'NON_RENEWING_PURCHASE', RCM_PACK, 'p1');
        rcmEvent($parent, 'INITIAL_PURCHASE', RCM_CALLS, 't1', '2027-02-28 09:00:00');

        rcmCall($family, 'c1', 500);
        expect(rcmLeft($family))->toBe([100, 600]);
        expect(rcmCall($family, 'c2', 160)->charged_seconds)->toBe(160)
            ->and(rcmLeft($family))->toBe([0, 540]);
        app(CallMinutesService::class)->finish('c2', 160);
        expect(rcmLeft($family))->toBe([0, 540])
            ->and(app(CallMinutesService::class)->finish('unknown', 10))->toBeNull();
    });

    it('may last as long as the balance, never charge more, and one runs at a time', function () {
        [$parent, $family] = rcmFamily();
        $calls = app(CallMinutesService::class);
        expect(fn () => $calls->start($family, 'c0'))->toThrow(RealPetException::class, 'All call minutes are used.');

        rcmEvent($parent, 'NON_RENEWING_PURCHASE', RCM_PACK, 'p1');
        rcmCall($family, 'c1', 550);
        expect($calls->start($family, 'c2')->max_seconds)->toBe(50)
            ->and($calls->start($family, 'c2')->max_seconds)->toBe(50)
            ->and(fn () => $calls->start($family, 'c3'))->toThrow(RealPetException::class, 'The family is already on a call.');
        expect($calls->finish('c2', 80)?->charged_seconds)->toBe(50)->and(rcmLeft($family))->toBe([0, 0]);
    });

    it('a call that was never ended does not block the next one, and still counts when its end comes late', function () {
        [$parent, $family] = rcmFamily();
        $calls = app(CallMinutesService::class);
        rcmEvent($parent, 'NON_RENEWING_PURCHASE', RCM_PACK, 'p1');
        $calls->start($family, 'lost');
        Carbon::setTestNow(now()->addSeconds(901));
        rcmCall($family, 'c1', 60);
        $calls->finish('lost', 120);
        expect(rcmLeft($family))->toBe([0, 420]);
    });

    it('charge the period in which they began', function () {
        [$parent, $family] = rcmFamily();
        Carbon::setTestNow(Carbon::parse('2027-02-28 08:59:00', 'UTC'));
        rcmEvent($parent, 'INITIAL_PURCHASE', RCM_CALLS, 't1', '2027-02-28 09:00:00');
        expect(rcmCall($family, 'c1', 300)->charged_seconds)->toBe(300);
    });
});

it('takes a refund that arrives before its purchase, and a store dispute won later gives the minutes', function () {
    [$parent, $family] = rcmFamily();
    $refund = ['cancel_reason' => 'CUSTOMER_SUPPORT'];
    expect(rcmEvent($parent, 'CANCELLATION', RCM_PACK, 'p1', null, $refund))->toBe('revoked')
        ->and(rcmEvent($parent, 'NON_RENEWING_PURCHASE', RCM_PACK, 'p1'))->toBe('recorded');
    rcmEvent($parent, 'CANCELLATION', RCM_CALLS, 't1', '2027-02-28 09:00:00', $refund);
    rcmEvent($parent, 'INITIAL_PURCHASE', RCM_CALLS, 't1', '2027-02-28 09:00:00');
    expect(rcmLeft($family))->toBe([0, 0]);
    rcmEvent($parent, 'REFUND_REVERSED', RCM_CALLS, 't1', '2027-02-28 09:00:00');
    expect(rcmLeft($family))->toBe([600, 0]);
});

it('a move or a refund during a call does not change who pays for it', function () {
    [$from, $fromFamily] = rcmFamily();
    [$to, $toFamily] = rcmFamily();
    $calls = app(CallMinutesService::class);
    rcmEvent($from, 'NON_RENEWING_PURCHASE', RCM_PACK, 'p1');
    $calls->start($fromFamily, 'c1');
    rcmEvent($from, 'TRANSFER', RCM_PACK, 'x', null, ['transferred_from' => [(string) $from->id], 'transferred_to' => [(string) $to->id]]);
    expect(rcmLeft($toFamily))->toBe([0, 0]);
    expect($calls->finish('c1', 500)?->charged_seconds)->toBe(500)->and(rcmLeft($toFamily))->toBe([0, 100]);
    // The refund still finds it in the new family.
    rcmEvent($from, 'CANCELLATION', RCM_PACK, 'p1', null, ['cancel_reason' => 'CUSTOMER_SUPPORT']);
    expect(rcmLeft($toFamily))->toBe([0, 0]);

    rcmEvent($from, 'NON_RENEWING_PURCHASE', RCM_PACK, 'p2');
    rcmEvent($from, 'INITIAL_PURCHASE', RCM_CALLS, 't1', '2027-02-28 09:00:00');
    $calls->start($fromFamily, 'c2');
    rcmEvent($from, 'CANCELLATION', RCM_CALLS, 't1', '2027-02-28 09:00:00', ['cancel_reason' => 'CUSTOMER_SUPPORT']);
    $calls->finish('c2', 500);
    expect(rcmLeft($fromFamily))->toBe([0, 600])
        ->and(fn () => $calls->start($fromFamily, 'c2'))->toThrow(RealPetException::class, 'This call is over.');
});

it('a parent whose store account moves does not take the other parent\'s minutes along', function () {
    [$anna, $family] = rcmFamily();
    [$to, $toFamily] = rcmFamily();
    $ben = User::factory()->parent()->create();
    FamilyMember::updateOrCreate(['user_id' => $ben->id], ['family_id' => $family->id, 'role' => FamilyRole::Parent]);
    rcmEvent($anna, 'NON_RENEWING_PURCHASE', RCM_PACK, 'p1');
    rcmEvent($ben, 'NON_RENEWING_PURCHASE', RCM_PACK, 'p2');
    expect(rcmLeft($family))->toBe([0, 1200]);
    rcmEvent($ben, 'TRANSFER', RCM_PACK, 'x', null, ['transferred_from' => [(string) $ben->id], 'transferred_to' => [(string) $to->id]]);
    expect(rcmLeft($family))->toBe([0, 600])->and(rcmLeft($toFamily))->toBe([0, 600]);
});

it('moves with the store account: bought minutes always, included ones with their subscription', function () {
    [$from, $fromFamily] = rcmFamily();
    [$to, $toFamily] = rcmFamily();
    $transfer = fn () => rcmEvent($from, 'TRANSFER', RCM_CALLS, 'x', null, ['transferred_from' => [(string) $from->id], 'transferred_to' => [(string) $to->id]]);

    rcmEvent($to, 'INITIAL_PURCHASE', RCM_CALLS, 't0', '2027-02-28 09:00:00');
    rcmEvent($from, 'INITIAL_PURCHASE', RCM_CALLS, 't1', '2027-02-28 09:00:00');
    rcmEvent($from, 'NON_RENEWING_PURCHASE', RCM_PACK, 'p1');
    $transfer();
    expect(rcmLeft($fromFamily))->toBe([600, 0])->and(rcmLeft($toFamily))->toBe([600, 600]);

    rcmEvent($to, 'CANCELLATION', RCM_CALLS, 't0', '2027-02-28 09:00:00', ['cancel_reason' => 'CUSTOMER_SUPPORT']);
    $transfer();
    expect(rcmLeft($fromFamily))->toBe([0, 0])->and(rcmLeft($toFamily))->toBe([600, 600]);
});

it('shows the balance to the parent, exports it and deletes it with the family', function () {
    [$parent, $family] = rcmFamily();
    rcmEvent($parent, 'NON_RENEWING_PURCHASE', RCM_PACK, 'p1');
    rcmCall($family, 'c1', 60);
    actingAsRole($parent);
    getJson('/api/parent/real-pets')->assertOk()->assertJson(['enabled' => false, 'calls' => null]);
    app(AppSettingsService::class)->updateRealPet(User::factory()->parent()->create(), RealPetMode::Everyone, []);
    getJson('/api/parent/real-pets')->assertOk()
        ->assertJson(['calls' => ['included_seconds' => 0, 'included_until' => null, 'bought_seconds' => 540]]);

    $export = app(AccountExportService::class)->exportFor($parent)['real_pet_calls'];
    expect($export['grants'][0]['used_seconds'])->toBe(60)->and($export['calls'][0]['charged_seconds'])->toBe(60);

    postJson('/api/parent/account/delete', ['password' => 'password', 'confirm' => true])->assertOk();
    expect(RealPetCallGrant::count())->toBe(0)->and(RealPetCall::count())->toBe(0);
});
