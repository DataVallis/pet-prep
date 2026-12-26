<?php

use App\Enums\RealPetMode;
use App\Jobs\SendRealPetPush;
use App\Models\Family;
use App\Models\PurchaseEvent;
use App\Models\RealPet;
use App\Models\RealPetReminder;
use App\Models\RealPetSubscription;
use App\Models\RealPetTask;
use App\Models\User;
use App\Services\AccountExportService;
use App\Services\AppSettingsService;
use App\Services\FamilyService;
use App\Services\RealPet\RealPetAccess;
use App\Services\RealPet\RealPetPushService;
use App\Services\RealPet\RealPetService;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;

/*
|--------------------------------------------------------------------------
| M6-P05 »Moj pravi ljubljenček« subscription (PHASE2_SPEC §6 P7).
|--------------------------------------------------------------------------
| Gate `subscription_required` off (default) → free preview. On → only a running store
| subscription may write; lapsed / never subscribed = read-only, deleting a pet always allowed.
*/

const RPS_SECRET = 'rc-real-pet-secret';

beforeEach(function () {
    $this->withoutMiddleware([ThrottleRequests::class]);
    Carbon::setTestNow(Carbon::parse('2026-12-14 09:00:00', 'UTC'));
    config([
        'services.revenuecat.webhook_secret' => RPS_SECRET,
        'services.revenuecat.accept_sandbox' => false,
        'services.revenuecat.real_pet_products' => ['petprep_real_pet_monthly', 'petprep_real_pet_calls_monthly'],
    ]);
});

/** @return array{0: User, 1: User, 2: Family, 3: RealPet} */
function rpsFamily(bool $paywall = true): array
{
    $parent = User::factory()->parent()->create(['timezone' => 'Europe/Ljubljana']);
    $family = app(FamilyService::class)->ensureFamilyFor($parent);
    $child = User::factory()->pinOnlyChild()->create(['parent_id' => $parent->id]);
    app(FamilyService::class)->ensureFamilyFor($child);
    app(AppSettingsService::class)->updateRealPet(User::factory()->parent()->create(), RealPetMode::TestFamilies, [$parent->id], $paywall);
    Cache::flush();
    $pet = app(RealPetService::class)->create($family->fresh(), ['species' => 'dog', 'name' => 'Max']);

    return [$parent, $child, $family->fresh(), $pet];
}

function rpsAs(User $user): void
{
    app('auth')->forgetGuards();
    actingAsRole($user);
}

/** One RevenueCat event for the real-pet product; returns the stored outcome. */
function rpsEvent(User $parent, string $type, ?string $expires, array $extra = []): string
{
    app('auth')->forgetGuards();
    $id = (string) Str::uuid();
    postJson('/api/webhooks/revenuecat', ['event' => $extra + [
        'id' => $id, 'type' => $type,
        'app_user_id' => (string) $parent->id, 'original_app_user_id' => null, 'aliases' => [],
        'product_id' => 'petprep_real_pet_monthly', 'store' => 'APP_STORE', 'environment' => 'PRODUCTION',
        'transaction_id' => 'tx-'.$id, 'original_transaction_id' => 'otx-1',
        'purchased_at_ms' => Carbon::now()->getTimestampMs(),
        'expiration_at_ms' => $expires === null ? null : Carbon::parse($expires, 'UTC')->getTimestampMs(),
        'event_timestamp_ms' => Carbon::now()->getTimestampMs(),
    ]], ['Authorization' => 'Bearer '.RPS_SECRET])->assertOk();

    return PurchaseEvent::where('event_id', $id)->firstOrFail()->outcome->value;
}

function rpsTask(RealPet $pet): RealPetTask
{
    return RealPetTask::where('real_pet_id', $pet->id)->orderBy('id')->firstOrFail();
}

describe('gate off (default)', function () {
    it('is a free preview: access preview, products listed, writes allowed', function () {
        [$parent, , , $pet] = rpsFamily(paywall: false);
        rpsAs($parent);

        getJson('/api/parent/real-pets')->assertOk()
            ->assertJson(['enabled' => true, 'access' => 'preview', 'subscription' => null, 'products' => ['petprep_real_pet_monthly', 'petprep_real_pet_calls_monthly']]);
        postJson("/api/parent/real-pets/{$pet->id}/entries", ['type' => 'walk', 'minutes' => 20])->assertCreated();
        expect(app(AppSettingsService::class)->storedRealPet(fresh: true)['subscription_required'])->toBeFalse();
    });

    it('saving the switch without the flag keeps the stored gate', function () {
        [$parent] = rpsFamily();
        app(AppSettingsService::class)->updateRealPet(User::factory()->parent()->create(), RealPetMode::Everyone, []);
        expect(app(AppSettingsService::class)->storedRealPet(fresh: true)['subscription_required'])->toBeTrue();
    });
});

describe('gate on', function () {
    it('never subscribed → read-only: reads work, writes 403 real_pet_subscription_required, the child cannot tick, deleting works', function () {
        [$parent, $child, , $pet] = rpsFamily();
        rpsAs($parent);

        getJson('/api/parent/real-pets')->assertOk()->assertJson(['access' => 'subscription_required', 'subscription' => null]);
        getJson("/api/parent/real-pets/{$pet->id}")->assertOk();
        postJson('/api/parent/real-pets', ['species' => 'cat', 'name' => 'Mici'])
            ->assertForbidden()->assertJson(['reason' => 'real_pet_subscription_required', 'access' => 'subscription_required']);
        patchJson("/api/parent/real-pets/{$pet->id}", ['name' => 'Rex'])->assertForbidden();
        postJson("/api/parent/real-pets/{$pet->id}/tasks/".rpsTask($pet)->id.'/check')->assertForbidden();

        rpsAs($child);
        getJson('/api/child/real-pets')->assertOk()->assertJson(['enabled' => true, 'can_tick' => false]);
        postJson("/api/child/real-pets/{$pet->id}/tasks/".rpsTask($pet)->id.'/check')
            ->assertForbidden()->assertJson(['reason' => 'real_pet_subscription_required']);

        rpsAs($parent);
        deleteJson("/api/parent/real-pets/{$pet->id}")->assertSuccessful();
        expect(RealPet::count())->toBe(0);
    });

    it('a purchase opens it until the expiry; renewal extends; cancellation keeps it to the end; expiration makes it read-only', function () {
        [$parent, $child, $family, $pet] = rpsFamily();

        expect(rpsEvent($parent, 'INITIAL_PURCHASE', '2027-01-14 09:00:00'))->toBe('granted');
        rpsAs($parent);
        getJson('/api/parent/real-pets')->assertOk()
            ->assertJsonPath('access', 'subscribed')
            ->assertJsonPath('subscription.product_id', 'petprep_real_pet_monthly')
            ->assertJsonPath('subscription.will_renew', true)
            ->assertJsonPath('subscription.active', true);
        postJson("/api/parent/real-pets/{$pet->id}/entries", ['type' => 'walk', 'minutes' => 20])->assertCreated();
        rpsAs($child);
        postJson("/api/child/real-pets/{$pet->id}/tasks/".rpsTask($pet)->id.'/check')->assertOk();

        Carbon::setTestNow(Carbon::parse('2027-01-14 09:00:00', 'UTC'));
        expect(rpsEvent($parent, 'RENEWAL', '2027-02-14 09:00:00'))->toBe('granted');
        Carbon::setTestNow(Carbon::parse('2027-01-20 09:00:00', 'UTC'));
        expect(rpsEvent($parent, 'CANCELLATION', '2027-02-14 09:00:00', ['cancel_reason' => 'UNSUBSCRIBE']))->toBe('recorded');
        rpsAs($parent);
        getJson('/api/parent/real-pets')->assertJsonPath('access', 'subscribed')->assertJsonPath('subscription.will_renew', false);

        Carbon::setTestNow(Carbon::parse('2027-02-14 09:00:01', 'UTC'));
        expect(rpsEvent($parent, 'EXPIRATION', '2027-02-14 09:00:00'))->toBe('revoked');
        rpsAs($parent);
        getJson('/api/parent/real-pets')->assertJsonPath('access', 'lapsed')->assertJsonPath('subscription.active', false);
        getJson("/api/parent/real-pets/{$pet->id}")->assertOk()->assertJsonPath('pet.walks.recent.0.minutes', 20); // data kept
        postJson("/api/parent/real-pets/{$pet->id}/entries", ['type' => 'walk', 'minutes' => 5])->assertForbidden();
        expect(RealPetSubscription::where('family_id', $family->id)->count())->toBe(1);
    });

    it('M6-A05: a Google Play purchase (id:base_plan) opens it; a look-alike product does not', function () {
        [$parent] = rpsFamily();

        expect(rpsEvent($parent, 'INITIAL_PURCHASE', '2027-01-14 09:00:00', ['product_id' => 'petprep_real_pet_monthlyx:monthly', 'store' => 'PLAY_STORE']))->toBe('unknown_product');
        expect(rpsEvent($parent, 'INITIAL_PURCHASE', '2027-01-14 09:00:00', ['product_id' => 'petprep_real_pet_monthly:monthly', 'store' => 'PLAY_STORE']))->toBe('granted');
        rpsAs($parent);
        getJson('/api/parent/real-pets')->assertOk()
            ->assertJsonPath('access', 'subscribed')
            ->assertJsonPath('subscription.product_id', 'petprep_real_pet_monthly:monthly');

        // the calls tier in its Google form goes to the subscription service (same transaction → ends it), not challenge refunds
        expect(rpsEvent($parent, 'EXPIRATION', '2027-01-14 09:00:00', ['product_id' => 'petprep_real_pet_calls_monthly:monthly', 'store' => 'PLAY_STORE']))->toBe('revoked');
        expect(RealPetAccess::baseProduct('petprep_real_pet_calls_monthly:monthly'))->toBe('petprep_real_pet_calls_monthly');
    });

    it('M6-A05: the default products are the two monthly store subscriptions', function () {
        expect(data_get(require base_path('config/services.php'), 'revenuecat.real_pet_products'))
            ->toBe(['petprep_real_pet_monthly', 'petprep_real_pet_calls_monthly']);
    });

    it('lapses at the expiry even without an EXPIRATION event', function () {
        [$parent] = rpsFamily();
        rpsEvent($parent, 'INITIAL_PURCHASE', '2026-12-20 09:00:00');
        Carbon::setTestNow(Carbon::parse('2026-12-20 09:00:01', 'UTC'));
        rpsAs($parent);
        getJson('/api/parent/real-pets')->assertJsonPath('access', 'lapsed');
    });

    it('a refund (CUSTOMER_SUPPORT cancellation) ends access now', function () {
        [$parent] = rpsFamily();
        rpsEvent($parent, 'INITIAL_PURCHASE', '2027-01-14 09:00:00');
        expect(rpsEvent($parent, 'CANCELLATION', '2027-01-14 09:00:00', ['cancel_reason' => 'CUSTOMER_SUPPORT']))->toBe('revoked');
        Carbon::setTestNow(Carbon::parse('2026-12-14 09:00:01', 'UTC'));
        rpsAs($parent);
        getJson('/api/parent/real-pets')->assertJsonPath('access', 'lapsed');
    });

    it('a REFUND event ends access now; REFUND_REVERSED gives it back', function () {
        [$parent] = rpsFamily();
        rpsEvent($parent, 'INITIAL_PURCHASE', '2027-01-14 09:00:00');
        expect(rpsEvent($parent, 'REFUND', '2027-01-14 09:00:00'))->toBe('revoked');
        Carbon::setTestNow(Carbon::parse('2026-12-14 09:00:01', 'UTC'));
        rpsAs($parent);
        getJson('/api/parent/real-pets')->assertJsonPath('access', 'lapsed');

        expect(rpsEvent($parent, 'REFUND_REVERSED', '2027-01-14 09:00:00'))->toBe('granted');
        rpsAs($parent);
        getJson('/api/parent/real-pets')->assertJsonPath('access', 'subscribed');
    });

    it('PRODUCT_CHANGE is recorded only — the next renewal carries the new product', function () {
        [$parent, , $family] = rpsFamily();
        rpsEvent($parent, 'INITIAL_PURCHASE', '2027-01-14 09:00:00');
        expect(rpsEvent($parent, 'PRODUCT_CHANGE', '2027-01-14 09:00:00', ['new_product_id' => 'petprep_real_pet_calls_monthly']))->toBe('recorded');
        expect(RealPetSubscription::where('family_id', $family->id)->first())
            ->product_id->toBe('petprep_real_pet_monthly')
            ->expires_at->toDateTimeString()->toBe('2027-01-14 09:00:00');
    });

    it('an EXPIRATION of a replaced plan or another subscription never locks a paying family', function () {
        [$parent, , $family] = rpsFamily();
        rpsEvent($parent, 'INITIAL_PURCHASE', '2027-12-14 09:00:00', ['product_id' => 'petprep_real_pet_calls_monthly']);
        Carbon::setTestNow(Carbon::parse('2026-12-14 10:00:00', 'UTC'));
        // the replaced monthly plan ends (earlier expiry), then another parent's subscription (other transaction)
        expect(rpsEvent($parent, 'EXPIRATION', '2026-12-14 09:30:00'))->toBe('recorded');
        expect(rpsEvent($parent, 'EXPIRATION', '2027-12-14 09:00:00', ['original_transaction_id' => 'otx-other']))->toBe('recorded');
        rpsAs($parent);
        getJson('/api/parent/real-pets')->assertJsonPath('access', 'subscribed');
        expect(RealPetSubscription::where('family_id', $family->id)->first()->isActive())->toBeTrue();
    });

    it('a repeated event id changes nothing the second time', function () {
        [$parent] = rpsFamily();
        $body = ['event' => [
            'id' => 'evt-dup', 'type' => 'INITIAL_PURCHASE', 'app_user_id' => (string) $parent->id, 'aliases' => [],
            'product_id' => 'petprep_real_pet_monthly', 'store' => 'APP_STORE', 'environment' => 'PRODUCTION',
            'expiration_at_ms' => Carbon::parse('2027-01-14 09:00:00', 'UTC')->getTimestampMs(),
            'event_timestamp_ms' => Carbon::now()->getTimestampMs(),
        ]];
        app('auth')->forgetGuards();
        postJson('/api/webhooks/revenuecat', $body, ['Authorization' => 'Bearer '.RPS_SECRET])->assertOk();
        postJson('/api/webhooks/revenuecat', $body, ['Authorization' => 'Bearer '.RPS_SECRET])->assertOk();
        expect(PurchaseEvent::where('event_id', 'evt-dup')->count())->toBe(1)->and(RealPetSubscription::count())->toBe(1);
    });

    it('subscribed → the child may tick; lapsed → no push reminders', function () {
        [$parent, $child, $family, $pet] = rpsFamily();
        rpsEvent($parent, 'INITIAL_PURCHASE', '2027-01-14 09:00:00');
        rpsAs($child);
        getJson('/api/child/real-pets')->assertJsonPath('can_tick', true);

        config(['push.enabled' => true]);
        RealPetReminder::create(['real_pet_id' => $pet->id, 'kind' => 'vaccination', 'next_due_on' => '2027-01-20']);
        Carbon::setTestNow(Carbon::parse('2027-01-20 09:00:00', 'UTC'));
        Queue::fake([SendRealPetPush::class]);
        expect(app(RealPetPushService::class)->processDue()['health'])->toBe(0);
        Queue::assertNothingPushed();
    });

    it('an older event never undoes a newer one; an expiration without a subscription creates nothing', function () {
        [$parent, , $family] = rpsFamily();
        expect(rpsEvent($parent, 'EXPIRATION', '2026-12-13 09:00:00'))->toBe('recorded');
        expect(RealPetSubscription::count())->toBe(0);

        rpsEvent($parent, 'INITIAL_PURCHASE', '2027-01-14 09:00:00');
        $old = Carbon::now()->subHour()->getTimestampMs();
        expect(rpsEvent($parent, 'EXPIRATION', '2026-12-14 08:00:00', ['event_timestamp_ms' => $old]))->toBe('recorded');
        expect(RealPetSubscription::where('family_id', $family->id)->first()->isActive())->toBeTrue();
    });

    it('sandbox events change nothing unless sandbox is accepted', function () {
        [$parent] = rpsFamily();
        expect(rpsEvent($parent, 'INITIAL_PURCHASE', '2027-01-14 09:00:00', ['environment' => 'SANDBOX']))->toBe('sandbox_ignored');
        expect(RealPetSubscription::count())->toBe(0);
    });

    it('TRANSFER moves the subscription to the receiving family', function () {
        [$from, , $fromFamily] = rpsFamily();
        [$to, , $toFamily] = rpsFamily();
        app(AppSettingsService::class)->updateRealPet(User::factory()->parent()->create(), RealPetMode::TestFamilies, [$from->id, $to->id], true);
        Cache::flush();
        rpsEvent($from, 'INITIAL_PURCHASE', '2027-01-14 09:00:00');

        app('auth')->forgetGuards();
        postJson('/api/webhooks/revenuecat', ['event' => [
            'id' => (string) Str::uuid(), 'type' => 'TRANSFER', 'environment' => 'PRODUCTION',
            'transferred_from' => [(string) $from->id], 'transferred_to' => [(string) $to->id],
            'event_timestamp_ms' => Carbon::now()->getTimestampMs(),
        ]], ['Authorization' => 'Bearer '.RPS_SECRET])->assertOk();

        expect(RealPetSubscription::where('family_id', $toFamily->id)->exists())->toBeTrue()
            ->and(RealPetSubscription::where('family_id', $fromFamily->id)->exists())->toBeFalse();
    });

    it('the export carries the subscription; it goes with the family', function () {
        [$parent, , $family] = rpsFamily();
        rpsEvent($parent, 'INITIAL_PURCHASE', '2027-01-14 09:00:00');
        $export = app(AccountExportService::class)->exportFor($parent);
        expect($export['real_pet_subscription']['product_id'] ?? null)->toBe('petprep_real_pet_monthly');

        rpsAs($parent);
        postJson('/api/parent/account/delete', ['password' => 'password', 'confirm' => true])->assertOk();
        expect(RealPetSubscription::where('family_id', $family->id)->count())->toBe(0);
    });
});
