<?php

use App\Enums\ChallengeStatus;
use App\Enums\PetPlan;
use App\Enums\PushType;
use App\Jobs\SendPushNotification;
use App\Models\Pet;
use App\Models\PushNotification;
use App\Models\User;
use App\Services\ChallengeService;
use App\Services\ChildPinLoginService;
use App\Services\ChildProfileService;
use App\Services\Media\MediaEntitlementService;
use App\Services\NotificationService;
use App\Services\PetPlanPayload;
use App\Services\Push\ExpoPushClient;
use App\Services\TrialReminderService;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

/*
|--------------------------------------------------------------------------
| M6-T01 — 7-day trial instead of the free mutt (TRIAL_SPEC, David 2026-12-07)
|--------------------------------------------------------------------------
| A parent build that declares `trial_v1` starts every new pet as a challenge:
| any breed + colour, puppies / kittens only (T14 / O8), one trial per family
| (T5), 7 days from birth with the full media set (T4), then the existing payment
| lock (the pet sleeps until the purchase). Parent-only reminders: the day before
| the end, +7 d, +30 d (T9). Old builds keep M3-13 byte for byte.
*/

const SDT_SECRET = 'sdt-webhook-secret';
const SDT_PUPPY = ['plan' => 'challenge', 'breed' => 'border_collie', 'origin' => 'adopted', 'age_stage' => 'puppy', 'features' => ['trial_v1']];

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-07 10:00:00', 'UTC'));
    seedBreedConfigs();
    seedLifeStageData();
    config([
        'services.revenuecat.webhook_secret' => SDT_SECRET,
        'services.revenuecat.accept_sandbox' => true,
        'services.revenuecat.challenge_products' => ['petprep_challenge_12w'],
        'payments.enforced' => true,
        'payments.trial_enabled' => true,
        'payments.trial_days' => 7,
        'push.enabled' => true,
    ]);
    Queue::fake([SendPushNotification::class]);
    $this->withoutMiddleware([ThrottleRequests::class]);
});

afterEach(fn () => Carbon::setTestNow());

/** @param array<string, mixed> $body */
function sdtPin(User $parent, array $body): TestResponse
{
    $child = app(ChildProfileService::class)->createChild($parent, 'Kid'.random_int(100, 999), null);
    app('auth')->forgetGuards();
    actingAsRole($parent);

    return postJson('/api/parent/generate-pin', array_merge(['child_id' => $child->id], $body));
}

function sdtLogin(string $pin): Pet
{
    app('auth')->forgetGuards();
    test()->withHeaders(['Authorization' => '']);

    return Pet::findOrFail(postJson('/api/child/pin-login', ['pin' => $pin, 'device_name' => 'Tablet'])
        ->assertSuccessful()->json('pet.id'));
}

function sdtBorn(Pet $pet): Pet
{
    $child = User::findOrFail($pet->user_id);
    app('auth')->forgetGuards();
    actingAsRole($child);
    postJson('/api/child/contract', ['signature_format' => 'svg_path', 'signature' => 'M10 10 L20 20'])->assertSuccessful();

    return $pet->fresh();
}

/** @param array<string, mixed> $overrides */
function sdtPurchase(User $parent, array $overrides = []): TestResponse
{
    app('auth')->forgetGuards();

    return test()->withHeaders(['Authorization' => 'Bearer '.SDT_SECRET])->postJson('/api/webhooks/revenuecat', [
        'api_version' => '1.0',
        'event' => [
            'id' => (string) Str::uuid(),
            'type' => 'NON_RENEWING_PURCHASE',
            'app_user_id' => (string) $parent->id,
            'product_id' => 'petprep_challenge_12w',
            'store' => 'APP_STORE',
            'environment' => 'PRODUCTION',
            'transaction_id' => 'tx-'.Str::random(8),
            'purchased_at_ms' => now()->getTimestampMs(),
            'expiration_at_ms' => null,
            ...$overrides,
        ],
    ]);
}

/** @return list<PushNotification> */
function sdtPushes(Pet $pet, PushType $type): array
{
    return PushNotification::where('pet_id', $pet->id)->where('type', $type->value)->orderBy('id')->get()->all();
}

function sdtTrialPet(): array
{
    $parent = User::factory()->parent()->create(['timezone' => 'Europe/Ljubljana']);
    $pin = sdtPin($parent, SDT_PUPPY)->assertOk()->assertJsonPath('trial_available', true)->json('pin');

    return [$parent, sdtBorn(sdtLogin($pin))];
}

describe('the trial pet', function () {
    it('plays 7 days from birth with the full media set, then sleeps until the purchase', function () {
        [$parent, $pet] = sdtTrialPet();

        expect($pet->trial_granted)->toBeTrue()
            ->and($pet->plan)->toBe(PetPlan::Challenge)
            ->and($pet->isPaymentLocked())->toBeFalse()
            ->and($pet->challengeStatus())->toBe(ChallengeStatus::Trial)
            ->and($pet->trial_ends_at->toIso8601String())->toBe($pet->born_at->copy()->addDays(7)->utc()->toIso8601String())
            ->and($pet->inRunningTrial())->toBeTrue()
            ->and(app(MediaEntitlementService::class)->tierFor($pet))->toBe(MediaEntitlementService::TIER_FULL)
            ->and(PetPlanPayload::for($pet)->status)->toBe('trial')
            ->and(PetPlanPayload::for($pet)->toArray())->not->toHaveKey('trial_ended');

        $family = $parent->fresh()->family;
        expect($family->trial_claimed_at)->not->toBeNull()
            ->and($family->trial_pet_id)->toBe($pet->id);

        // Day 7: the existing payment lock, from the trial end (not the tick).
        $end = $pet->trial_ends_at->copy();
        Carbon::setTestNow($end->copy()->addMinutes(3));
        expect(app(ChallengeService::class)->processTrials()['locked'])->toBe(1);
        $pet = $pet->fresh();
        expect($pet->isPaymentLocked())->toBeTrue()
            ->and($pet->payment_locked_at->toIso8601String())->toBe($end->toIso8601String())
            ->and($pet->inRunningTrial())->toBeFalse()
            ->and(app(MediaEntitlementService::class)->tierFor($pet))->toBe(MediaEntitlementService::TIER_BASIC)
            // M6-T03: the parent app shows the end-of-trial card (report + certificate preview).
            ->and(PetPlanPayload::for($pet)->toArray()['trial_ended'] ?? null)->toBeTrue();

        $lockPush = sdtPushes($pet, PushType::PaymentRequired);
        expect($lockPush)->toHaveCount(1)->and($lockPush[0]->metric)->toBe('trial_ended')
            // TRIAL_SPEC §7 / T9 (QA #1810 M2): the child never hears about billing.
            ->and(collect($lockPush[0]->recipients)->pluck('audience')->unique()->all())->toBe([PushNotification::AUDIENCE_PARENT]);

        // The purchase wakes it up and it simply continues.
        sdtPurchase($parent)->assertOk();
        $pet = $pet->fresh();
        expect($pet->challengeStatus())->toBe(ChallengeStatus::Paid)
            ->and($pet->isPaymentLocked())->toBeFalse()
            ->and(app(MediaEntitlementService::class)->tierFor($pet))->toBe(MediaEntitlementService::TIER_FULL)
            ->and(PetPlanPayload::for($pet)->toArray())->not->toHaveKey('trial_ended');
    });

    it('is not locked when bought during the trial', function () {
        [$parent, $pet] = sdtTrialPet();
        Carbon::setTestNow(now()->addDays(3));
        sdtPurchase($parent)->assertOk();

        Carbon::setTestNow(now()->addDays(5));
        expect(app(ChallengeService::class)->processTrials()['locked'])->toBe(0)
            ->and($pet->fresh()->challengeStatus())->toBe(ChallengeStatus::Paid);
    });

    it('is one per family: the second new pet waits for the purchase at birth', function () {
        [$parent] = sdtTrialPet();

        $res = sdtPin($parent, SDT_PUPPY)->assertOk()->assertJsonPath('trial_available', false);
        $second = sdtBorn(sdtLogin($res->json('pin')));

        expect($second->trial_granted)->toBeFalse()
            ->and($second->isPaymentLocked())->toBeTrue()
            ->and($second->challengeStatus())->toBe(ChallengeStatus::PaymentRequired)
            ->and(sdtPushes($second, PushType::PaymentRequired)[0]->metric ?? null)->toBe('no_trial');
    });

    it('allows any breed, the mutt included, but only puppies and no free plan', function () {
        $parent = User::factory()->parent()->create();
        sdtPin($parent, ['age_stage' => 'young'] + SDT_PUPPY)->assertStatus(422)->assertJsonPath('reason', 'age_stage_unavailable');
        sdtPin($parent, ['plan' => 'free', 'breed' => 'mutt'] + SDT_PUPPY)->assertStatus(422)->assertJsonPath('reason', 'free_plan_unavailable');

        $pet = sdtBorn(sdtLogin(sdtPin($parent, ['breed' => 'mutt'] + SDT_PUPPY)->assertOk()->assertJsonPath('plan', 'challenge')->json('pin')));
        expect($pet->plan)->toBe(PetPlan::Challenge)
            ->and($pet->breed_type->value)->toBe('mutt')
            ->and($pet->trial_granted)->toBeTrue()
            ->and($pet->challengeStatus())->toBe(ChallengeStatus::Trial);
    });

    it('defaults a trial build without a chosen plan to the challenge', function () {
        $parent = User::factory()->parent()->create();
        $body = SDT_PUPPY;
        unset($body['plan']);
        sdtPin($parent, ['breed' => 'mutt'] + $body)->assertOk()->assertJsonPath('plan', 'challenge');
    });

    it('offers the mutt with the challenge in the catalogue to a trial build', function () {
        $parent = User::factory()->parent()->create();
        app('auth')->forgetGuards();
        actingAsRole($parent);
        $breeds = collect(getJson('/api/breeds?'.http_build_query(['features' => ['trial_v1']]))->assertOk()->json('breeds'))->keyBy('breed');

        expect($breeds['mutt']['challenge_allowed'])->toBeTrue();
    });

    it('is not granted when the trial is switched off', function () {
        config(['payments.trial_enabled' => false]);
        $parent = User::factory()->parent()->create();
        $pet = sdtBorn(sdtLogin(sdtPin($parent, SDT_PUPPY)->assertOk()->assertJsonPath('trial_available', false)->json('pin')));

        expect($pet->trial_granted)->toBeFalse()
            ->and($pet->isPaymentLocked())->toBeTrue();
    });
});

describe('old builds (no trial_v1)', function () {
    it('keep M3-13: no trial, locked at birth, no trial_available', function () {
        $parent = User::factory()->parent()->create();
        $body = SDT_PUPPY;
        $body['features'] = [];
        $res = sdtPin($parent, $body)->assertOk()->assertJsonPath('trial_available', null);
        $pet = sdtBorn(sdtLogin($res->json('pin')));

        expect($pet->trial_granted)->toBeFalse()
            ->and($pet->isPaymentLocked())->toBeTrue()
            ->and($parent->fresh()->family->trial_claimed_at)->toBeNull();
    });
});

describe('parent reminders', function () {
    it('sends the day-before, +7 d and +30 d reminders once each, to parents only', function () {
        [, $pet] = sdtTrialPet();
        $end = $pet->trial_ends_at->copy();
        $svc = app(TrialReminderService::class);

        Carbon::setTestNow($end->copy()->subDays(2));
        expect($svc->processDue()['sent'])->toBe(0);

        Carbon::setTestNow($end->copy()->subHours(20));
        expect($svc->processDue()['sent'])->toBe(1)
            ->and($svc->processDue()['sent'])->toBe(0);
        $ending = sdtPushes($pet, PushType::TrialEnding);
        expect($ending)->toHaveCount(1)
            ->and(collect($ending[0]->recipients)->pluck('audience')->unique()->all())->toBe([PushNotification::AUDIENCE_PARENT]);

        Carbon::setTestNow($end->copy()->addMinutes(3));
        app(ChallengeService::class)->processTrials();

        Carbon::setTestNow($end->copy()->addDays(7)->addHour());
        expect($svc->processDue()['sent'])->toBe(1);
        Carbon::setTestNow($end->copy()->addDays(30)->addHour());
        expect($svc->processDue()['sent'])->toBe(1);
        Carbon::setTestNow($end->copy()->addDays(60));
        expect($svc->processDue()['pets'])->toBe(0);

        $followUps = sdtPushes($pet, PushType::TrialFollowUp);
        expect($followUps)->toHaveCount(2)
            ->and(collect($followUps)->pluck('metric')->all())->toBe(['7', '30'])
            ->and(collect($followUps)->flatMap(fn ($p) => collect($p->recipients)->pluck('audience'))->unique()->values()->all())
            ->toBe([PushNotification::AUDIENCE_PARENT]);
    });

    it('skips a reminder whose window passed (scheduler outage) and stops after a purchase', function () {
        [$parent, $pet] = sdtTrialPet();
        $end = $pet->trial_ends_at->copy();
        $svc = app(TrialReminderService::class);

        // Missed the day-before window entirely: marked, not sent late.
        Carbon::setTestNow($end->copy()->addHours(2));
        expect($svc->processDue()['sent'])->toBe(0)
            ->and($pet->fresh()->trial_reminders_sent)->toBe(TrialReminderService::STEP_ENDING);

        sdtPurchase($parent)->assertOk();
        Carbon::setTestNow($end->copy()->addDays(7)->addHour());
        expect($svc->processDue()['pets'])->toBe(0)
            ->and(sdtPushes($pet, PushType::TrialFollowUp))->toBeEmpty();
    });
});

describe('QA #1810', function () {
    it('re-locks a refunded trial-build mutt instead of making it free (M1)', function () {
        $parent = User::factory()->parent()->create(['timezone' => 'Europe/Ljubljana']);
        $pet = sdtBorn(sdtLogin(sdtPin($parent, ['breed' => 'mutt'] + SDT_PUPPY)->assertOk()->json('pin')));
        expect($pet->trial_build)->toBeTrue();

        // Bought and refunded during the trial: back in the trial, still a challenge.
        sdtPurchase($parent, ['transaction_id' => 'tx-m1'])->assertOk();
        sdtPurchase($parent, ['type' => 'CANCELLATION', 'transaction_id' => 'tx-m1'])->assertOk();
        $pet = $pet->fresh();
        expect($pet->plan)->toBe(PetPlan::Challenge)
            ->and($pet->challengeStatus())->toBe(ChallengeStatus::Trial);

        // After the trial: bought, then refunded → locked with the neutral copy (m1).
        Carbon::setTestNow($pet->trial_ends_at->copy()->addMinutes(3));
        app(ChallengeService::class)->processTrials();
        sdtPurchase($parent, ['transaction_id' => 'tx-m1b'])->assertOk();
        Carbon::setTestNow(now()->addDays(2));
        sdtPurchase($parent, ['type' => 'CANCELLATION', 'transaction_id' => 'tx-m1b'])->assertOk();
        $pet = $pet->fresh();
        expect($pet->plan)->toBe(PetPlan::Challenge)
            ->and($pet->isPaymentLocked())->toBeTrue()
            ->and(collect(sdtPushes($pet, PushType::PaymentRequired))->pluck('metric')->all())->toBe(['trial_ended', 'no_trial']);
    });

    it('uses up the trial when bought before birth: born paid, no trial (DECISIONS M6-T01 (4))', function () {
        $parent = User::factory()->parent()->create(['timezone' => 'Europe/Ljubljana']);
        $pet = sdtLogin(sdtPin($parent, SDT_PUPPY)->assertOk()->json('pin'));
        sdtPurchase($parent)->assertOk();
        $pet = sdtBorn($pet);

        expect($pet->challengeStatus())->toBe(ChallengeStatus::Paid)
            ->and($parent->fresh()->family->trial_claimed_at)->not->toBeNull();
    });

    it('stops an unborn claimed trial when the switch goes off (m4)', function () {
        $parent = User::factory()->parent()->create();
        $pet = sdtLogin(sdtPin($parent, SDT_PUPPY)->assertOk()->json('pin'));
        expect($pet->trial_granted)->toBeTrue();

        config(['payments.trial_enabled' => false]);
        $pet = sdtBorn($pet);
        expect($pet->isPaymentLocked())->toBeTrue();
    });

    it('does not send »ends tomorrow« once the trial is over (m8)', function () {
        [, $pet] = sdtTrialPet();
        Carbon::setTestNow($pet->trial_ends_at->copy()->subHours(2));
        app(TrialReminderService::class)->processDue();
        $push = sdtPushes($pet, PushType::TrialEnding)[0];

        // Held over quiet hours / an outage until after the end.
        $push->forceFill(['status' => PushNotification::STATUS_QUEUED, 'send_after' => null])->save();
        Carbon::setTestNow($pet->trial_ends_at->copy()->addMinute());
        app(NotificationService::class)->deliver($push->id, app(ExpoPushClient::class));
        expect($push->fresh()->status)->toBe(PushNotification::STATUS_SUPPRESSED);
    });
});

describe('new pet after game over (QA #1810 M3)', function () {
    /** @return array{0: User, 1: User} an old-build family whose free mutt went to the shelter */
    function sdtGameOverFamily(): array
    {
        $parent = User::factory()->parent()->create(['timezone' => 'Europe/Ljubljana']);
        $child = app(ChildProfileService::class)->createChild($parent, 'Maja', null);
        $pin = app(ChildPinLoginService::class)->generatePin($parent, $child->id, null)['pin'];
        app(ChildPinLoginService::class)->login($pin, 'Maja iPhone', '198.51.100.7');
        Pet::whereKey($child->fresh()->currentPet()->id)->update(['is_game_over' => true, 'is_active' => false]);

        return [$parent, $child->fresh()];
    }

    function sdtRestart(User $parent, User $child, array $body): TestResponse
    {
        app('auth')->forgetGuards();
        actingAsRole($parent);

        return postJson("/api/parent/children/{$child->id}/new-pet", $body);
    }

    it('gives the family its unclaimed trial and keeps the trial rules', function () {
        [$parent, $child] = sdtGameOverFamily();

        sdtRestart($parent, $child, ['plan' => 'free', 'breed' => 'mutt'] + SDT_PUPPY)->assertStatus(422)->assertJsonPath('reason', 'free_plan_unavailable');
        sdtRestart($parent, $child, ['age_stage' => 'adult'] + SDT_PUPPY)->assertStatus(422)->assertJsonPath('reason', 'age_stage_unavailable');

        $id = sdtRestart($parent, $child, ['breed' => 'mutt'] + SDT_PUPPY)->assertCreated()->json('pet.id');
        $pet = Pet::findOrFail($id);
        expect($pet->plan)->toBe(PetPlan::Challenge)
            ->and($pet->trial_granted)->toBeTrue()
            ->and($pet->trial_build)->toBeTrue()
            ->and($parent->fresh()->family->trial_pet_id)->toBe($pet->id);
    });
});
