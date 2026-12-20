<?php

use App\Enums\CareRefusal;
use App\Enums\CertificateOutcome;
use App\Enums\CertificateReason;
use App\Enums\ChapterEnding;
use App\Enums\ChaptersMode;
use App\Enums\LifeStage;
use App\Enums\PetPhaseClip;
use App\Enums\PetPlan;
use App\Enums\PetPose;
use App\Enums\PushType;
use App\Enums\TrainingCommand;
use App\Filament\Pages\FeatureSwitches;
use App\Jobs\RegeneratePetStageMedia;
use App\Models\AppSettingChange;
use App\Models\ChallengeCertificate;
use App\Models\ChapterCredit;
use App\Models\DevicePushToken;
use App\Models\Pet;
use App\Models\PetDailyRoutine;
use App\Models\PetTrainingSession;
use App\Models\PetTrainingSkill;
use App\Models\PushNotification;
use App\Models\User;
use App\Services\AppSettingsService;
use App\Services\CertificatePdfRenderer;
use App\Services\ChallengeCertificateService;
use App\Services\ChallengeService;
use App\Services\ChapterService;
use App\Services\ChapterWishService;
use App\Services\LifeStageService;
use App\Services\NotificationService;
use App\Services\PetBirthdayService;
use App\Services\Push\ExpoPushClient;
use App\Services\Push\PushCopy;
use App\Services\TrainingPayload;
use App\Services\TrainingService;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

/*
|--------------------------------------------------------------------------
| Chapters (CHAPTERS_SPEC, David 2026-12-05 O1–O7): chapter 2 »Najstnik».
|--------------------------------------------------------------------------
| A Labrador puppy (arrival 2 months) born 2026-10-05 08:00 UTC (Ljubljana). Chapter 1 ends
| 84 days later: 2026-12-28 08:00 UTC, the dog is 14 months old then (O1: it stops there).
*/

const CHAP_BORN = '2026-10-05 08:00:00';
const CHAP_END1 = '2026-12-28 08:00:00';
const CHAP_RC_SECRET = 'rc-chapters-secret';

beforeEach(function () {
    Queue::fake();
    Storage::fake('certificates');
    seedLifeStageData();
    config([
        'services.revenuecat.webhook_secret' => CHAP_RC_SECRET,
        'services.revenuecat.accept_sandbox' => true,
        'services.revenuecat.chapter_products' => ['petprep_chapter_2' => 2],
    ]);
    $this->withoutMiddleware([ThrottleRequests::class]);
});

function chapAt(string $utc): void
{
    Carbon::setTestNow(Carbon::parse($utc, 'UTC'));
}

/**
 * @return array{0: User, 1: User, 2: Pet}
 */
function chapFamily(array $attributes = []): array
{
    chapAt(CHAP_BORN);
    $parent = User::factory()->parent()->create(['timezone' => 'Europe/Ljubljana']);
    $child = User::factory()->child()->create(['parent_id' => $parent->id, 'name' => 'Maja']);
    $pet = disableHygieneEvents(Pet::factory()->labradorRetriever()->create(['user_id' => $child->id, 'arrival_age_months' => 2] + $attributes));
    DB::table('pets')->where('id', $pet->id)->update(['routines_closed_through' => '2027-06-30', 'routines_next_close_at' => null]);

    return [$parent, $child, $pet->fresh()];
}

/** $done done feed routines (two a day from $from), by $child. */
function chapPlant(Pet $pet, User $child, int $done, string $from): void
{
    $day = Carbon::parse($from, 'UTC');
    foreach (array_chunk(array_fill(0, $done, 'done'), 2) as $pair) {
        foreach ($pair as $slot => $status) {
            $opens = $day->copy()->setTime(7 + 4 * $slot, 0);
            PetDailyRoutine::create([
                'pet_id' => $pet->id, 'local_date' => $day->toDateString(), 'routine_type' => 'feed', 'slot' => $slot,
                'opens_at' => $opens, 'due_at' => $opens->copy()->addHours(2), 'status' => $status,
                'done_at' => $opens->copy()->addMinutes(30), 'actor_user_id' => $child->id,
            ]);
        }
        $day->addDay();
    }
}

function chapAge(Pet $pet, string $utc): ?int
{
    return app(LifeStageService::class)->ageMonthsAt($pet->fresh(), Carbon::parse($utc, 'UTC'));
}

function chapSwitch(string $mode = 'everyone'): void
{
    DB::table('app_settings')->updateOrInsert(['key' => AppSettingsService::CHAPTERS_KEY], ['value' => json_encode(['mode' => $mode, 'test_parent_ids' => []]), 'created_at' => now(), 'updated_at' => now()]);
    Cache::flush();
}

function chapBuy(User $parent, string $tx = 'tx-ch2', string $product = 'petprep_chapter_2'): void
{
    app('auth')->forgetGuards();
    postJson('/api/webhooks/revenuecat', ['event' => [
        'id' => (string) Str::uuid(), 'type' => 'NON_RENEWING_PURCHASE',
        'app_user_id' => (string) $parent->id, 'original_app_user_id' => null, 'aliases' => [],
        'product_id' => $product, 'store' => 'APP_STORE', 'environment' => 'PRODUCTION',
        'transaction_id' => $tx, 'purchased_at_ms' => Carbon::now()->getTimestampMs(),
        'expiration_at_ms' => null, 'event_timestamp_ms' => Carbon::now()->getTimestampMs(),
    ]], ['Authorization' => 'Bearer '.CHAP_RC_SECRET])->assertOk();
}

/** Chapter 1 done with a certificate (86 %) and chapter 2 available. */
function chapFinishChapterOne(): array
{
    [$parent, $child, $pet] = chapFamily();
    chapPlant($pet, $child, 86, '2026-10-06');
    chapAt(CHAP_END1);
    app(ChallengeCertificateService::class)->processCompletions();

    return [$parent, $child, $pet->fresh()];
}

describe('O1 — ageing stops at the end of a chapter', function () {
    it('freezes a challenge puppy at 14 months and never changes stage after it', function () {
        [, , $pet] = chapFamily();
        expect($pet->plan)->toBe(PetPlan::Challenge)
            ->and(chapAge($pet, '2026-12-28 07:00:00'))->toBe(13)
            ->and(chapAge($pet, '2026-12-28 09:00:00'))->toBe(14)
            ->and(chapAge($pet, '2027-03-01 09:00:00'))->toBe(14)
            ->and(chapAge($pet, '2028-01-01 09:00:00'))->toBe(14);

        chapAt('2027-03-01 09:00:00');
        $next = app(LifeStageService::class)->nextTransition($pet->fresh(), now());
        expect($next)->toBeNull();
    });

    it('keeps the age a pet had at the chapters deploy (age_frozen_at)', function () {
        [, , $pet] = chapFamily();
        DB::table('pets')->where('id', $pet->id)->update(['age_frozen_at' => '2027-02-01 09:00:00']);

        expect(chapAge($pet, '2027-02-01 09:00:00'))->toBe(19)
            ->and(chapAge($pet, '2027-06-01 09:00:00'))->toBe(19);
    });

    it('the deploy step freezes only challenge pets whose 12 weeks are over, at their age that day', function () {
        [, , $done] = chapFamily();
        [, , $running] = chapFamily(['born_at' => Carbon::parse('2027-01-01 08:00:00', 'UTC')]);

        chapAt('2027-02-01 09:00:00');
        expect(ChapterService::freezeFinishedChapterOne(now()))->toBe(1)
            ->and($done->fresh()->age_frozen_at?->utc()->toDateTimeString())->toBe('2027-02-01 09:00:00')
            ->and($running->fresh()->age_frozen_at)->toBeNull()
            // 2 + 17 weeks: the age it had that day, never back to 14.
            ->and(chapAge($done, '2027-02-01 09:00:00'))->toBe(19)
            ->and(chapAge($done, '2027-05-01 09:00:00'))->toBe(19)
            // Twice: nothing more.
            ->and(ChapterService::freezeFinishedChapterOne(now()))->toBe(0);
    });

    it('the deploy step freezes every finished pet, also past the first page', function () {
        $pets = collect(range(1, 205))->map(fn () => chapFamily()[2]);
        chapAt('2027-02-01 09:00:00');
        expect(ChapterService::freezeFinishedChapterOne(now()))->toBe(205)
            ->and(Pet::whereIn('id', $pets->pluck('id'))->whereNull('age_frozen_at')->count())->toBe(0);
    });

    it('never freezes a free pet', function () {
        [, $child] = chapFamily();
        $pet = disableHygieneEvents(Pet::factory()->mutt()->freePlan()->create(['user_id' => User::factory()->child()->create()->id, 'arrival_age_months' => 2, 'born_at' => Carbon::parse(CHAP_BORN, 'UTC')]));
        expect($pet->fresh()->plan)->toBe(PetPlan::Free);

        expect(chapAge($pet, '2027-03-01 09:00:00'))->toBeGreaterThan(14);
    });

    it('drops a first birthday that falls after the freeze', function () {
        [, , $pet] = chapFamily(['arrival_age_months' => 1]);
        // 1 month + 11 weeks = 12 months, inside chapter 1: the birthday stays.
        expect(app(PetBirthdayService::class)->birthdayAt($pet->fresh(), now()))->not->toBeNull();

        DB::table('pets')->where('id', $pet->id)->update(['age_frozen_at' => '2026-11-01 00:00:00']);
        expect(app(PetBirthdayService::class)->birthdayAt($pet->fresh(), now()))->toBeNull();
    });
});

describe('offer', function () {
    it('is unavailable while the switch is off, then available once chapter 1 is over for every child', function () {
        [$parent, $child, $pet] = chapFamily();
        chapPlant($pet, $child, 86, '2026-10-06');
        $chapters = app(ChapterService::class);

        chapAt('2026-12-01 10:00:00');
        expect($chapters->offerStatus($pet->fresh()))->toBe('unavailable');
        chapSwitch();
        expect($chapters->offerStatus($pet->fresh()))->toBe('not_finished');

        chapAt(CHAP_END1);
        // Chapter over on the clock, but the child's certificate row is not written yet.
        expect($chapters->offerStatus($pet->fresh()))->toBe('not_finished');
        app(ChallengeCertificateService::class)->processCompletions();
        expect($chapters->offerStatus($pet->fresh()))->toBe('available');

        actingAsRole($parent);
        getJson("/api/parent/pets/{$pet->id}/chapters")->assertOk()
            ->assertJsonPath('chapter', 1)
            ->assertJsonPath('weeks_total', 12)
            ->assertJsonPath('ended', true)
            ->assertJsonPath('age_frozen', false)
            ->assertJsonPath('next.chapter', 2)
            ->assertJsonPath('next.status', 'available')
            ->assertJsonPath('next.product_id', 'petprep_chapter_2')
            ->assertJsonPath('next.weeks_total', 8);
    });

    it('offers the test families only in test mode', function () {
        [$parent, , $pet] = chapFinishChapterOne();
        app(AppSettingsService::class)->updateChapters(User::factory()->parent()->create(), ChaptersMode::TestFamilies, [$parent->id]);
        Cache::flush();
        expect(app(ChapterService::class)->offerStatus($pet->fresh()))->toBe('available');

        $other = User::factory()->parent()->create();
        app(AppSettingsService::class)->updateChapters(User::factory()->parent()->create(), ChaptersMode::TestFamilies, [$other->id]);
        Cache::flush();
        expect(app(ChapterService::class)->offerStatus($pet->fresh()))->toBe('unavailable');
    });

    it('is not offered for a dog that did not arrive as a puppy, a game over or another family', function () {
        chapSwitch();
        [$parent, , $pet] = chapFinishChapterOne();
        DB::table('pets')->where('id', $pet->id)->update(['arrival_age_months' => 36]);
        expect(app(ChapterService::class)->offerStatus($pet->fresh()))->toBe('not_puppy');

        DB::table('pets')->where('id', $pet->id)->update(['arrival_age_months' => 2, 'is_game_over' => true]);
        expect(app(ChapterService::class)->offerStatus($pet->fresh()))->toBe('game_over');

        actingAsRole(User::factory()->parent()->create());
        getJson("/api/parent/pets/{$pet->id}/chapters")->assertNotFound();
    });
});

describe('purchase and start', function () {
    it('credits the purchase, starts chapter 2 and lets the dog grow on from 14 months', function () {
        chapSwitch();
        [$parent, $child, $pet] = chapFinishChapterOne();
        chapAt('2027-01-10 10:00:00');
        chapBuy($parent);
        expect(ChapterCredit::where('family_id', $pet->family_id)->whereNull('assigned_at')->count())->toBe(1);

        actingAsRole($parent);
        postJson("/api/parent/pets/{$pet->id}/chapters/start", ['product_id' => 'petprep_chapter_2'], ['Idempotency-Key' => 'tx-ch2'])
            ->assertOk()
            ->assertJsonPath('status', 'started')
            ->assertJsonPath('chapter.chapter', 2)
            ->assertJsonPath('chapter.weeks_total', 8)
            // M6-C07: chapter 3 has its own switch (off here).
            ->assertJsonPath('chapter.next.chapter', 3)
            ->assertJsonPath('chapter.next.status', 'unavailable');

        $pet = $pet->fresh();
        expect($pet->chapter)->toBe(2)
            ->and($pet->age_resumed_from_months)->toBe(14)
            ->and($pet->virtualAgeInMonths())->toBe(0)
            ->and(chapAge($pet, '2027-01-17 10:00:01'))->toBe(15)
            ->and(chapAge($pet, '2027-03-07 10:00:01'))->toBe(22)
            // Chapter 2 over (8 weeks): frozen at 22.
            ->and(chapAge($pet, '2027-06-01 10:00:00'))->toBe(22)
            // Before the chapter the old age stays.
            ->and(chapAge($pet, '2026-12-01 10:00:00'))->toBe(10);

        // The same purchase again: already started, no second credit used.
        postJson("/api/parent/pets/{$pet->id}/chapters/start", ['product_id' => 'petprep_chapter_2'], ['Idempotency-Key' => 'tx-ch2'])
            ->assertOk()->assertJsonPath('status', 'already_started');
    });

    it('answers 409 no_credit before the webhook and 422 for an unknown product or a pet that is not finished', function () {
        chapSwitch();
        [$parent, , $pet] = chapFinishChapterOne();
        actingAsRole($parent);
        postJson("/api/parent/pets/{$pet->id}/chapters/start", ['product_id' => 'petprep_chapter_2'])
            ->assertStatus(409)->assertJsonPath('reason', 'no_credit');
        postJson("/api/parent/pets/{$pet->id}/chapters/start", ['product_id' => 'petprep_challenge_12w'])
            ->assertStatus(422)->assertJsonPath('reason', 'unknown_product');

        [$parent2, , $young] = chapFamily();
        chapAt('2026-11-01 10:00:00');
        chapBuy($parent2, 'tx-young');
        actingAsRole($parent2);
        postJson("/api/parent/pets/{$young->id}/chapters/start", ['product_id' => 'petprep_chapter_2'])
            ->assertStatus(422)->assertJsonPath('reason', 'not_available');
        expect(ChapterCredit::where('transaction_id', 'tx-young')->value('assigned_at'))->toBeNull();
    });

    it('a second tap with a new key after the start answers already_started', function () {
        chapSwitch();
        [$parent, , $pet] = chapFinishChapterOne();
        chapAt('2027-01-10 10:00:00');
        chapBuy($parent);
        app(ChapterService::class)->start($pet->fresh(), $parent, 'petprep_chapter_2', 'tx-ch2');
        expect(app(ChapterService::class)->start($pet->fresh(), $parent, 'petprep_chapter_2', 'other-key')['status'])->toBe('already_started')
            ->and(ChapterCredit::whereNotNull('pet_id')->count())->toBe(1);
    });

    it('a family that already paid can still start after the switch went off', function () {
        chapSwitch();
        [$parent, , $pet] = chapFinishChapterOne();
        chapAt('2027-01-10 10:00:00');
        chapBuy($parent);
        chapSwitch('off');
        expect(app(ChapterService::class)->start($pet->fresh(), $parent, 'petprep_chapter_2', 'tx-ch2')['status'])->toBe('started');
    });

    it('a refund of the chapter-1 purchase during chapter 2 changes nothing', function () {
        chapSwitch();
        [$parent, , $pet] = chapFinishChapterOne();
        DB::table('pets')->where('id', $pet->id)->update(['challenge_paid_source' => 'purchase']);
        chapAt('2027-01-10 10:00:00');
        chapBuy($parent);
        app(ChapterService::class)->start($pet->fresh(), $parent, 'petprep_chapter_2', 'tx-ch2');

        $locked = $pet->fresh();
        expect(app(ChallengeService::class)->markRefunded($locked, now()))->toBeFalse()
            ->and($locked->deletionLosesPurchase())->toBeFalse()
            ->and($pet->fresh()->plan)->toBe(PetPlan::Challenge);
    });

    it('a refund ends the started chapter: the dog stops growing and no certificate comes', function () {
        chapSwitch();
        [$parent, $child, $pet] = chapFinishChapterOne();
        chapAt('2027-01-10 10:00:00');
        chapBuy($parent);
        app(ChapterService::class)->start($pet->fresh(), $parent, 'petprep_chapter_2', 'tx-ch2');

        chapAt('2027-01-20 10:00:00');
        app('auth')->forgetGuards();
        postJson('/api/webhooks/revenuecat', ['event' => [
            'id' => (string) Str::uuid(), 'type' => 'CANCELLATION', 'app_user_id' => (string) $parent->id, 'aliases' => [],
            'product_id' => 'petprep_chapter_2', 'store' => 'APP_STORE', 'environment' => 'PRODUCTION', 'transaction_id' => 'tx-ch2',
            'purchased_at_ms' => Carbon::now()->getTimestampMs(), 'expiration_at_ms' => null, 'event_timestamp_ms' => Carbon::now()->getTimestampMs(),
        ]], ['Authorization' => 'Bearer '.CHAP_RC_SECRET])->assertOk();

        $pet = $pet->fresh();
        expect($pet->chapter_revoked_at)->not->toBeNull()
            ->and(chapAge($pet, '2027-01-20 10:00:00'))->toBe(15)
            ->and(chapAge($pet, '2027-04-01 10:00:00'))->toBe(15);

        chapPlant($pet, $child, 100, '2027-01-11');
        chapAt('2027-03-08 10:00:00');
        app(ChallengeCertificateService::class)->processCompletions();
        expect(ChallengeCertificate::where('pet_id', $pet->id)->where('chapter', 2)->count())->toBe(0);
    });
});

describe('chapter 2 certificate', function () {
    it('ends 56 days after the purchase; without the teen commands it is a report (O4)', function () {
        chapSwitch();
        [$parent, $child, $pet] = chapFinishChapterOne();
        chapAt('2027-01-10 10:00:00');
        chapBuy($parent);
        app(ChapterService::class)->start($pet->fresh(), $parent, 'petprep_chapter_2', null);
        chapPlant($pet, $child, 100, '2027-01-11');

        app(ChallengeCertificateService::class)->processCompletions(Carbon::parse('2027-03-07 09:59:00', 'UTC'));
        expect(ChallengeCertificate::where('pet_id', $pet->id)->where('chapter', 2)->count())->toBe(0);

        chapAt('2027-03-07 10:00:00');
        app(ChallengeCertificateService::class)->processCompletions();
        $row = ChallengeCertificate::where('pet_id', $pet->id)->where('chapter', 2)->first();
        expect($row)->not->toBeNull()
            ->and($row->outcome)->toBe(CertificateOutcome::Report)
            ->and($row->reason)->toBe(CertificateReason::Milestone)
            ->and($row->care_score)->toBe(100)
            ->and($row->started_at->utc()->toDateTimeString())->toBe('2027-01-10 10:00:00')
            // Chapter 1's certificate stays.
            ->and(ChallengeCertificate::where('pet_id', $pet->id)->where('chapter', 1)->value('outcome'))->toBe(CertificateOutcome::Certificate);
    });

    it('M6-C06: the child and parent payloads name the chapter of the row', function () {
        chapSwitch();
        [$parent, $child, $pet] = chapFinishChapterOne();
        $service = app(ChallengeCertificateService::class);
        expect($service->childPayload($pet->fresh(), $child, 'Europe/Ljubljana')?->toArray()['chapter'])->toBe(1);

        chapAt('2027-01-10 10:00:00');
        chapBuy($parent);
        app(ChapterService::class)->start($pet->fresh(), $parent, 'petprep_chapter_2', null);
        chapPlant($pet, $child, 100, '2027-01-11');
        // While chapter 2 runs the child sees no row (only the current chapter's).
        expect($service->childPayload($pet->fresh(), $child, 'Europe/Ljubljana'))->toBeNull();

        chapAt('2027-03-07 10:00:00');
        $service->processCompletions();
        $row = ChallengeCertificate::where('pet_id', $pet->id)->where('chapter', 2)->firstOrFail();
        expect($service->childPayload($pet->fresh(), $child, 'Europe/Ljubljana')?->toArray())
            ->toMatchArray(['outcome' => 'report', 'chapter' => 2])
            ->and($service->payload($row, 'Europe/Ljubljana')->toArray())->toMatchArray(['reason' => 'milestone', 'chapter' => 2]);
    });

    it('renders a chapter-2 certificate with its own title', function () {
        $pdf = app(CertificatePdfRenderer::class)->render([
            'locale' => 'sl', 'child_name' => 'Maja', 'pet_name' => 'Luna', 'breed_label' => 'Labradorec',
            'care_score' => 90, 'number' => 'PP-2027-000001', 'completed_local_date' => '2027-03-07', 'species' => 'dog', 'chapter' => 2,
        ]);
        expect(CertificatePdfRenderer::pageCount($pdf))->toBe(1);
    });
});

describe('M6-C02 teen commands and stubbornness', function () {
    function chapStartChapterTwo(): array
    {
        chapSwitch();
        [$parent, $child, $pet] = chapFinishChapterOne();
        DB::table('pets')->where('id', $pet->id)->update(['training_enabled' => true]);
        chapAt('2027-01-10 10:00:00');
        chapBuy($parent);
        app(ChapterService::class)->start($pet->fresh(), $parent, 'petprep_chapter_2', 'tx-ch2');

        return [$parent, $child, $pet->fresh()];
    }

    it('lists the teen commands only for a pet in chapter 2', function () {
        [, , $pet] = chapFamily(['training_enabled' => true]);
        $commands = fn (Pet $p) => array_column(TrainingPayload::summaryFor($p)->toArray()['commands'], 'command');
        expect($commands($pet))->toBe(['sit', 'come', 'place', 'potty'])
            ->and(TrainingCommand::forPet($pet))->toHaveCount(4);

        [, , $two] = chapStartChapterTwo();
        expect($commands($two))->toBe(['sit', 'come', 'place', 'potty', 'heel', 'leave', 'wait']);
    });

    it('refuses a teen command for a chapter-1 pet', function () {
        [, $child, $pet] = chapFamily(['training_enabled' => true]);
        chapAt('2026-10-10 10:00:00');
        $result = app(TrainingService::class)->start($pet->fresh(), $child, TrainingCommand::Heel, now());
        expect($result['refusal'])->toBe(CareRefusal::TrainingNotAvailable)
            ->and($result['session'])->toBeNull();
    });

    it('entitles the teen school clips only from chapter 2', function () {
        [, , $pet] = chapFamily(['training_enabled' => true]);
        $teen = fn (Pet $p) => collect(PetPhaseClip::cases())->filter(fn (PetPhaseClip $c) => $c->command()?->isTeen() === true);
        expect($teen($pet)->count())->toBe(9)
            ->and(PetPhaseClip::commandPose(TrainingCommand::Wait))->toBe(PetPose::Door);
    });

    it('a teenager is stubborn unless the school was practised on 4 of the last 7 days', function () {
        [, $child, $pet] = chapStartChapterTwo();
        $service = app(TrainingService::class);
        $first = chapFamily(['training_enabled' => true])[2];
        expect($service->teenStubborn($first, '2027-01-12'))->toBeFalse() // chapter 1: never
            ->and($service->teenStubborn($pet, '2027-01-12'))->toBeTrue();

        foreach (['2027-01-08', '2027-01-09', '2027-01-11', '2027-01-12'] as $day) {
            PetTrainingSession::create([
                'public_id' => (string) Str::uuid(), 'pet_id' => $pet->id, 'user_id' => $child->id, 'command' => 'sit',
                'local_date' => $day, 'started_at' => $day.' 10:00:00', 'ends_at' => $day.' 10:01:00', 'expires_at' => $day.' 10:02:00',
                'duration_ms' => 60000, 'schedule' => [], 'status' => PetTrainingSession::STATUS_COMPLETED, 'progress_before' => 100,
            ]);
        }
        // 01-06 … 01-12: four practice days → consistent; 01-09 … 01-15: three → stubborn again.
        expect($service->teenStubborn($pet, '2027-01-12'))->toBeFalse()
            ->and($service->teenStubborn($pet, '2027-01-15'))->toBeTrue();
    });

    it('stubbornness lowers the obey chance of a trained dog (90 % → about 81 % per cue)', function () {
        $obeys = function (float $odds): float {
            $n = 0;
            $total = 0;
            $rng = new Randomizer(new Xoshiro256StarStar(str_repeat('a', 32)));
            for ($i = 0; $i < 400; $i++) {
                foreach (app(TrainingService::class)->schedule(100, $rng, stubbornOdds: $odds)['trials'] as $t) {
                    $n += $t['obeys'] ? 1 : 0;
                    $total++;
                }
            }

            return $n / $total;
        };
        // Every session keeps at least one »ignores« cue, so the base rate is below 90 %.
        $base = $obeys(1.0);
        $teen = $obeys(TrainingService::TEEN_STUBBORN_ODDS);
        expect($teen)->toBeLessThan($base - 0.04)->toBeGreaterThan($base - 0.15);
    });

    it('the chapter-2 milestone needs all three teen commands learned', function () {
        [, , $pet] = chapStartChapterTwo();
        $chapters = app(ChapterService::class);
        expect($chapters->milestoneMet($pet))->toBeFalse();
        foreach (TrainingCommand::teen() as $command) {
            PetTrainingSkill::create(['pet_id' => $pet->id, 'command' => $command->value, 'progress' => 100, 'sessions_completed' => 5, 'learned_at' => now()]);
        }
        expect($chapters->milestoneMet($pet))->toBeTrue();
    });
});

/*
| M6-C03 (CHAPTERS_SPEC §2a): the child's wish for the next chapter. Chapter 1 ends 2026-12-28
| 08:00 UTC → the child's card first shows 7 days later (2027-01-04 08:00 UTC). 2027-01-09 is a
| Saturday (no school window), 10:00 UTC = 11:00 Ljubljana (not quiet).
*/
const CHAP_WISH_DUE = '2027-01-04 08:00:00';
const CHAP_WISH_DAY = '2027-01-09 10:00:00';

/** @return Collection<int, PushNotification> */
function chapWishPushes(Pet $pet)
{
    return PushNotification::where('pet_id', $pet->id)->where('type', PushType::ChapterWish->value)->get();
}

function chapChildCard(User $child): array
{
    app('auth')->forgetGuards();
    actingAsRole($child);

    return getJson('/api/child/pet/chapter-wish')->assertOk()->json();
}

describe('M6-C03 — the child\'s wish for the next chapter', function () {
    beforeEach(function () {
        Http::preventStrayRequests();
        config(['push.enabled' => true]);
    });

    it('shows the card 7 days after the chapter ends, never while the switch is off, and never a price', function () {
        [, $child] = chapFinishChapterOne();

        chapAt(CHAP_WISH_DAY);
        expect(chapChildCard($child)['status'])->toBe('none'); // switch off

        chapSwitch();
        chapAt('2027-01-04 07:59:00');
        expect(chapChildCard($child)['status'])->toBe('none');
        chapAt(CHAP_WISH_DUE);
        $card = chapChildCard($child);
        expect($card)->toBe(['status' => 'ask', 'chapter' => 2, 'weeks_total' => 8]);
    });

    it('sends ONE parent push and shows the open wish to the parent; a repeat sends nothing more', function () {
        chapSwitch();
        [$parent, $child, $pet] = chapFinishChapterOne();
        chapAt(CHAP_WISH_DAY);

        actingAsRole($child);
        postJson('/api/child/pet/chapter-wish')->assertOk()
            ->assertJsonPath('result', 'sent')->assertJsonPath('status', 'wished');
        app('auth')->forgetGuards();
        actingAsRole($child);
        postJson('/api/child/pet/chapter-wish')->assertOk()->assertJsonPath('result', 'already_sent');

        $push = chapWishPushes($pet)->sole();
        expect(collect($push->recipients)->pluck('user_id')->all())->toBe([$parent->id])
            ->and(collect($push->recipients)->pluck('audience')->unique()->all())->toBe([PushNotification::AUDIENCE_PARENT]);
        expect(PushCopy::body(PushType::ChapterWish, null, PushNotification::AUDIENCE_PARENT, 'sl'))
            ->toBe('Vaš otrok si želi naslednje poglavje »Najstnik«. Več o njem najdete v aplikaciji.')
            ->and(PushCopy::body(PushType::ChapterWish, null, PushNotification::AUDIENCE_PARENT, 'en'))
            ->toBe('Your child would like the next chapter, “Teenager”. You can read about it in the app.');

        app('auth')->forgetGuards();
        actingAsRole($parent);
        getJson("/api/parent/pets/{$pet->id}/chapters")->assertOk()
            ->assertJsonPath('wish.wished_at', Carbon::parse(CHAP_WISH_DAY, 'UTC')->toIso8601String())
            ->assertJsonPath('reminders_enabled', true);
        expect($pet->fresh()->chapter_wish_child_id)->toBe($child->id);
    });

    it('the child\'s »Ne zdaj« hides the card for 30 days', function () {
        chapSwitch();
        [, $child] = chapFinishChapterOne();
        chapAt(CHAP_WISH_DAY);

        actingAsRole($child);
        postJson('/api/child/pet/chapter-wish/dismiss')->assertOk()->assertJsonPath('status', 'none');

        chapAt('2027-02-08 09:59:00');
        expect(chapChildCard($child)['status'])->toBe('none');
        chapAt('2027-02-08 10:00:00');
        expect(chapChildCard($child)['status'])->toBe('ask');
    });

    it('refuses a wish while the card is not showing', function () {
        chapSwitch();
        [, $child] = chapFinishChapterOne();
        chapAt('2027-01-02 10:00:00');

        actingAsRole($child);
        postJson('/api/child/pet/chapter-wish')->assertStatus(422)->assertJsonPath('reason', 'not_available');
    });

    it('the parent\'s »Ne zdaj« clears the wish for 30 days; the third one turns reminders off; on again resets', function () {
        chapSwitch();
        [$parent, $child, $pet] = chapFinishChapterOne();
        $wishes = app(ChapterWishService::class);
        $at = Carbon::parse(CHAP_WISH_DAY, 'UTC');

        foreach ([1, 2, 3] as $round) {
            chapAt($at->toDateTimeString());
            expect($wishes->send($pet->fresh(), $child))->toBe('sent');
            app('auth')->forgetGuards();
            actingAsRole($parent);
            $body = postJson("/api/parent/pets/{$pet->id}/chapters/wish/decline")->assertOk()->json();
            expect($body['wish'])->toBeNull()
                ->and($body['reminders_enabled'])->toBe($round < 3);
            $at = $at->copy()->addDays(ChapterWishService::REPEAT_DAYS);
        }

        chapAt($at->addDays(60)->toDateTimeString());
        expect(chapChildCard($child)['status'])->toBe('none');

        app('auth')->forgetGuards();
        actingAsRole($parent);
        putJson("/api/parent/pets/{$pet->id}/chapters/reminders", ['enabled' => true])->assertOk()
            ->assertJsonPath('reminders_enabled', true);
        expect($pet->fresh()->chapter_reminder_declines)->toBe(0)
            ->and(chapChildCard($child)['status'])->toBe('ask');

        app('auth')->forgetGuards();
        actingAsRole($parent);
        putJson("/api/parent/pets/{$pet->id}/chapters/reminders", ['enabled' => false])->assertOk()
            ->assertJsonPath('reminders_enabled', false);
        expect(chapChildCard($child)['status'])->toBe('none');
    });

    it('suppresses the push at delivery when the parent already said »Ne zdaj«', function () {
        chapSwitch();
        [$parent, $child, $pet] = chapFinishChapterOne();
        chapAt(CHAP_WISH_DAY);
        app(ChapterWishService::class)->send($pet, $child);
        $push = chapWishPushes($pet)->sole();
        DevicePushToken::create(['user_id' => $parent->id, 'expo_push_token' => 'ExponentPushToken['.Str::random(22).']', 'platform' => 'ios', 'app_version' => '1.0.0', 'locale' => 'sl', 'last_seen_at' => now()]);
        PushNotification::whereKey($push->id)->update(['status' => PushNotification::STATUS_QUEUED]);

        app(ChapterWishService::class)->decline($pet->fresh());
        app(NotificationService::class)->deliver($push->id, app(ExpoPushClient::class));

        expect($push->fresh()->status)->toBe(PushNotification::STATUS_SUPPRESSED)
            ->and($push->fresh()->suppressed_reason)->toBe('already_decided');
    });

    it('starting chapter 2 clears the wish; another family\'s parent gets 404', function () {
        chapSwitch();
        [$parent, $child, $pet] = chapFinishChapterOne();
        chapAt(CHAP_WISH_DAY);
        app(ChapterWishService::class)->send($pet, $child);
        chapBuy($parent);

        actingAsRole($parent);
        postJson("/api/parent/pets/{$pet->id}/chapters/start", ['product_id' => 'petprep_chapter_2'], ['Idempotency-Key' => 'tx-ch2'])
            ->assertOk()->assertJsonPath('chapter.wish', null);
        expect($pet->fresh()->chapter_wish_at)->toBeNull()
            ->and(chapChildCard($child))->toBe(['status' => 'none', 'chapter' => 3, 'weeks_total' => 6]);

        app('auth')->forgetGuards();
        actingAsRole(User::factory()->parent()->create());
        postJson("/api/parent/pets/{$pet->id}/chapters/wish/decline")->assertNotFound();
        putJson("/api/parent/pets/{$pet->id}/chapters/reminders", ['enabled' => false])->assertNotFound();
    });
});

/*
| M6-C07 (CHAPTERS_SPEC §4): chapter 3 »Starost«. Chapter 2 runs 2027-01-10 10:00 → 2027-03-07
| 10:00 UTC (age 14 → 22). Chapter 3 is bought 2027-03-20 10:00 UTC and runs 42 days → 2027-05-01
| 10:00 UTC; the dog jumps to the first month of the breed's senior stage (§4.1).
*/
const CHAP3_START = '2027-03-20 10:00:00';
const CHAP3_END = '2027-05-01 10:00:00';

function chapThreeSwitch(string $mode = 'everyone', bool $goodbye = false): void
{
    DB::table('app_settings')->updateOrInsert(['key' => AppSettingsService::CHAPTER_THREE_KEY], ['value' => json_encode(['mode' => $mode, 'test_parent_ids' => [], 'goodbye' => $goodbye]), 'created_at' => now(), 'updated_at' => now()]);
    Cache::flush();
}

/** Chapters 1 and 2 done with certificates; chapter 3 not bought yet. */
function chapFinishChapterTwo(): array
{
    config(['services.revenuecat.chapter_products' => ['petprep_chapter_2' => 2, 'petprep_chapter_3' => 3]]);
    chapSwitch();
    [$parent, $child, $pet] = chapFinishChapterOne();
    chapAt('2027-01-10 10:00:00');
    chapBuy($parent);
    app(ChapterService::class)->start($pet->fresh(), $parent, 'petprep_chapter_2', 'tx-ch2');
    chapPlant($pet, $child, 100, '2027-01-11');
    foreach (TrainingCommand::teen() as $command) {
        PetTrainingSkill::create(['pet_id' => $pet->id, 'command' => $command->value, 'progress' => 100, 'sessions_completed' => 5, 'learned_at' => now()]);
    }
    chapAt('2027-03-07 10:00:00');
    app(ChallengeCertificateService::class)->processCompletions();
    expect(ChallengeCertificate::where('pet_id', $pet->id)->where('chapter', 2)->value('outcome'))->toBe(CertificateOutcome::Certificate);
    // The decay tick keeps the stage current; here it is written by hand.
    DB::table('pets')->where('id', $pet->id)->update(['life_stage' => 'young']);

    return [$parent, $child, $pet->fresh()];
}

/** Chapter 3 started at CHAP3_START. */
function chapStartChapterThree(bool $goodbye = false): array
{
    [$parent, $child, $pet] = chapFinishChapterTwo();
    chapThreeSwitch(goodbye: $goodbye);
    chapAt(CHAP3_START);
    chapBuy($parent, 'tx-ch3', 'petprep_chapter_3');
    app(ChapterService::class)->start($pet->fresh(), $parent, 'petprep_chapter_3', 'tx-ch3');

    return [$parent, $child, $pet->fresh()];
}

describe('M6-C07 — chapter 3 »Starost«', function () {
    it('is offered after chapter 2 only behind its own switch', function () {
        [$parent, , $pet] = chapFinishChapterTwo();
        $chapters = app(ChapterService::class);
        chapAt('2027-03-10 10:00:00');
        expect($chapters->offerStatus($pet->fresh()))->toBe('unavailable');

        chapThreeSwitch('test_families');
        app(AppSettingsService::class)->updateChapterThree(User::factory()->parent()->create(), ChaptersMode::TestFamilies, [$parent->id], false);
        Cache::flush();
        expect($chapters->offerStatus($pet->fresh()))->toBe('available');

        actingAsRole($parent);
        getJson("/api/parent/pets/{$pet->id}/chapters")->assertOk()
            ->assertJsonPath('chapter', 2)
            ->assertJsonPath('ended', true)
            ->assertJsonPath('next.chapter', 3)
            ->assertJsonPath('next.status', 'available')
            ->assertJsonPath('next.product_id', 'petprep_chapter_3')
            ->assertJsonPath('next.weeks_total', 6)
            ->assertJsonPath('ending.choice', 'calm')
            ->assertJsonPath('ending.goodbye_available', false)
            ->assertJsonPath('ending.goodbye_until', null)
            ->assertJsonPath('ending.changeable', true);
    });

    it('starts with a time skip to the senior stage and queues its media at the purchase', function () {
        [$parent, , $pet] = chapFinishChapterTwo();
        chapThreeSwitch();
        $senior = app(ChapterService::class)->seniorStartMonths($pet);
        expect($senior)->toBeGreaterThan(22);

        chapAt(CHAP3_START);
        chapBuy($parent, 'tx-ch3', 'petprep_chapter_3');
        actingAsRole($parent);
        postJson("/api/parent/pets/{$pet->id}/chapters/start", ['product_id' => 'petprep_chapter_3'], ['Idempotency-Key' => 'tx-ch3'])
            ->assertOk()
            ->assertJsonPath('status', 'started')
            ->assertJsonPath('chapter.chapter', 3)
            ->assertJsonPath('chapter.weeks_total', 6)
            ->assertJsonPath('chapter.next', null)
            ->assertJsonPath('chapter.ending.goodbye_until', '2027-04-24T10:00:00+00:00');

        $pet = $pet->fresh();
        expect($pet->chapter)->toBe(3)
            ->and($pet->age_resumed_from_months)->toBe($senior)
            ->and($pet->life_stage)->toBe(LifeStage::Senior)
            // The purchase day already counts with the senior age (rules use local midnight).
            ->and(app(LifeStageService::class)->ageMonthsOn($pet, '2027-03-20'))->toBe($senior)
            ->and(chapAge($pet, '2027-03-27 10:00:01'))->toBe($senior + 1)
            // Over after 6 weeks: frozen.
            ->and(chapAge($pet, '2027-09-01 10:00:00'))->toBe($senior + 6)
            // Before the purchase day the chapter-2 age stays.
            ->and(chapAge($pet, '2027-03-19 10:00:00'))->toBe(22)
            // QA #1865: chapter-2 days keep their ages (14 at its purchase + local weeks since).
            ->and(chapAge($pet, '2027-01-24 10:00:01'))->toBe(16)
            ->and(chapAge($pet, '2027-01-10 12:00:00'))->toBe(14)
            // Chapter-1 days too (frozen at 14 after 2026-12-28).
            ->and(chapAge($pet, '2027-01-05 10:00:00'))->toBe(14)
            ->and(chapAge($pet, '2026-12-01 10:00:00'))->toBe(10);
        Queue::assertPushed(RegeneratePetStageMedia::class, fn ($job) => $job->petId === $pet->id);
    });

    it('is the last chapter: no chapter 4, no wish card', function () {
        [, $child, $pet] = chapStartChapterThree();
        expect(app(ChapterService::class)->offerStatus($pet))->toBe('last_chapter')
            ->and(app(ChapterService::class)->summary($pet)['next'])->toBeNull();
        chapAt('2027-06-01 10:00:00');
        expect(chapChildCard($child))->toBe(['status' => 'none', 'chapter' => null, 'weeks_total' => null]);
    });

    it('ends after 42 days with a certificate on Care Score alone and renders its own PDF', function () {
        [, $child, $pet] = chapStartChapterThree();
        chapPlant($pet, $child, 84, '2027-03-21');
        app(ChallengeCertificateService::class)->processCompletions(Carbon::parse('2027-05-01 09:59:00', 'UTC'));
        expect(ChallengeCertificate::where('pet_id', $pet->id)->where('chapter', 3)->count())->toBe(0);

        chapAt(CHAP3_END);
        app(ChallengeCertificateService::class)->processCompletions();
        $row = ChallengeCertificate::where('pet_id', $pet->id)->where('chapter', 3)->first();
        expect($row?->outcome)->toBe(CertificateOutcome::Certificate)
            ->and($row?->started_at->utc()->toDateTimeString())->toBe(CHAP3_START);

        foreach (['sl', 'en', 'de'] as $locale) {
            $pdf = app(CertificatePdfRenderer::class)->render([
                'locale' => $locale, 'child_name' => 'Maja', 'pet_name' => 'Luna', 'breed_label' => 'Labradorec',
                'care_score' => 90, 'number' => 'PP-2027-000002', 'completed_local_date' => '2027-05-01', 'species' => 'dog', 'chapter' => 3,
            ]);
            expect(CertificatePdfRenderer::pageCount($pdf))->toBe(1);
        }
    });

    it('lets the parent choose the ending: »Slovo« only once the review opened it and until week 5', function () {
        [$parent, , $pet] = chapFamily();
        actingAsRole($parent);
        putJson("/api/parent/pets/{$pet->id}/chapters/ending", ['ending' => 'calm'])
            ->assertStatus(422)->assertJsonPath('reason', 'not_available');
        putJson("/api/parent/pets/{$pet->id}/chapters/ending", ['ending' => 'sad'])->assertStatus(422);

        [$parent, , $pet] = chapStartChapterThree();
        app('auth')->forgetGuards();
        actingAsRole($parent);
        putJson("/api/parent/pets/{$pet->id}/chapters/ending", ['ending' => 'goodbye'])
            ->assertStatus(422)->assertJsonPath('reason', 'goodbye_unavailable');

        chapThreeSwitch(goodbye: true);
        putJson("/api/parent/pets/{$pet->id}/chapters/ending", ['ending' => 'goodbye'])
            ->assertOk()->assertJsonPath('ending.choice', 'goodbye')->assertJsonPath('ending.goodbye_available', true);
        expect($pet->fresh()->chapter_ending)->toBe(ChapterEnding::Goodbye);

        // Back to »Mirna starost« at any time until the end; »Slovo« again only until day 35.
        chapAt('2027-04-25 10:00:00');
        putJson("/api/parent/pets/{$pet->id}/chapters/ending", ['ending' => 'calm'])->assertOk()->assertJsonPath('ending.choice', 'calm');
        putJson("/api/parent/pets/{$pet->id}/chapters/ending", ['ending' => 'goodbye'])
            ->assertStatus(422)->assertJsonPath('reason', 'goodbye_too_late');

        chapAt('2027-05-02 10:00:00');
        putJson("/api/parent/pets/{$pet->id}/chapters/ending", ['ending' => 'calm'])
            ->assertStatus(422)->assertJsonPath('reason', 'chapter_over');

        app('auth')->forgetGuards();
        actingAsRole(User::factory()->parent()->create());
        putJson("/api/parent/pets/{$pet->id}/chapters/ending", ['ending' => 'calm'])->assertNotFound();
    });

    it('the »Slovo« flag reaches only families chapter 3 is open for', function () {
        [$parent, , $pet] = chapFinishChapterTwo();
        $tester = User::factory()->parent()->create();
        app(AppSettingsService::class)->updateChapterThree($tester, ChaptersMode::TestFamilies, [$tester->id], true);
        Cache::flush();
        chapAt('2027-03-10 10:00:00');
        expect(app(ChapterService::class)->summary($pet->fresh())['ending'])->toBeNull();
        actingAsRole($parent);
        putJson("/api/parent/pets/{$pet->id}/chapters/ending", ['ending' => 'goodbye'])
            ->assertStatus(422)->assertJsonPath('reason', 'not_available');

        app(AppSettingsService::class)->updateChapterThree($tester, ChaptersMode::TestFamilies, [$tester->id, $parent->id], true);
        Cache::flush();
        expect(app(ChapterService::class)->summary($pet->fresh())['ending']['goodbye_available'])->toBeTrue();
    });

    it('names chapter 3 in the parent\'s wish push', function () {
        expect(PushCopy::body(PushType::ChapterWish, '3', PushNotification::AUDIENCE_PARENT, 'sl'))->toContain('»Starost«')
            ->and(PushCopy::body(PushType::ChapterWish, '2', PushNotification::AUDIENCE_PARENT, 'sl'))->toContain('»Najstnik«')
            ->and(PushCopy::body(PushType::ChapterWish, null, PushNotification::AUDIENCE_PARENT, 'en'))->toContain('Teenager');
    });

    it('the admin saves the chapter-3 switch with »Slovo« and audits it', function () {
        $admin = User::factory()->create(['role' => 'parent', 'is_superadmin' => true]);
        $tester = User::factory()->parent()->create();
        $this->actingAs($admin);

        Livewire\Livewire::test(FeatureSwitches::class)
            ->assertFormSet(['chapter_three_mode' => 'off', 'chapter_three_goodbye' => false])
            ->fillForm(['chapter_three_mode' => 'test_families', 'chapter_three_test_parent_ids' => [(string) $tester->id], 'chapter_three_goodbye' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        expect(app(AppSettingsService::class)->storedChapterThree(fresh: true))
            ->toBe(['mode' => ChaptersMode::TestFamilies, 'test_parent_ids' => [$tester->id], 'goodbye' => true])
            ->and(AppSettingChange::where('key', AppSettingsService::CHAPTER_THREE_KEY)->count())->toBe(1);
        $this->get('/admin/feature-switches')->assertOk()->assertSee('Chapter 3');
    });
});
