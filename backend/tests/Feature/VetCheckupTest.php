<?php

use App\Enums\ActivityType;
use App\Models\ActivityLog;
use App\Models\Pet;
use App\Models\PetHoliday;
use App\Models\PetVetCheckup;
use App\Models\User;
use App\Services\AccountExportService;
use App\Services\ChapterService;
use App\Services\VetCheckupService;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

/*
| M6-C05 (CHAPTERS_SPEC §3.4): the vet check-up of chapter 2 »Najstnik«. A Labrador in chapter 2
| since 2027-01-10 10:00 UTC: the check-up opens 2027-01-31 10:00, chapter 2 ends 2027-03-07 10:00.
*/

const VC_RIGHT = ['waiting' => 'sit_close', 'scale' => 'treat_lure', 'ears_teeth' => 'calm_voice', 'vaccine' => 'stroke_treat', 'home' => 'rest_water'];

beforeEach(function () {
    seedLifeStageData();
    $this->withoutMiddleware([ThrottleRequests::class]);
});

function vcAt(string $utc): void
{
    Carbon::setTestNow(Carbon::parse($utc, 'UTC'));
}

/** @return array{0: User, 1: User, 2: Pet} */
function vcFamily(int $chapter = 2): array
{
    vcAt('2026-10-05 08:00:00');
    $parent = User::factory()->parent()->create(['timezone' => 'Europe/Ljubljana']);
    $child = User::factory()->child()->create(['parent_id' => $parent->id]);
    $pet = disableHygieneEvents(Pet::factory()->labradorRetriever()->create(['user_id' => $child->id, 'arrival_age_months' => 2]));
    if ($chapter === 2) {
        DB::table('pets')->where('id', $pet->id)->update(['chapter' => 2, 'chapter_started_at' => '2027-01-10 10:00:00']);
    }

    return [$parent, $child, $pet->fresh()];
}

function vcAs(User $user): void
{
    app('auth')->forgetGuards();
    actingAsRole($user);
}

function vcVisit(array $answers = VC_RIGHT, array $packed = ['leash', 'booklet', 'treat'])
{
    return postJson('/api/child/pet/vet-checkup', ['packed' => $packed, 'answers' => $answers]);
}

it('has no check-up outside chapter 2', function () {
    [, $child] = vcFamily(1);
    vcAt('2027-02-01 10:00:00');
    vcAs($child);
    getJson('/api/child/pet/vet-checkup')->assertOk()->assertJsonPath('checkup', null);
    vcVisit()->assertStatus(422)->assertJsonPath('reason', 'not_due');
});

it('opens on day 22 of chapter 2 and gives three stars for a calm, well-prepared visit', function () {
    [$parent, $child, $pet] = vcFamily();
    vcAt('2027-01-31 09:59:00');
    vcAs($child);
    getJson('/api/child/pet/vet-checkup')->assertOk()->assertJsonPath('checkup.status', 'upcoming')
        ->assertJsonPath('checkup.bag', VetCheckupService::BAG)
        ->assertJsonCount(5, 'checkup.steps');
    vcVisit()->assertStatus(422)->assertJsonPath('reason', 'not_due');

    vcAt('2027-01-31 10:00:00');
    vcVisit()->assertOk()->assertJsonPath('points', 6)->assertJsonPath('checkup.status', 'done')->assertJsonPath('checkup.stars', 3);
    vcVisit()->assertStatus(422)->assertJsonPath('reason', 'already_done');

    expect(PetVetCheckup::where('pet_id', $pet->id)->first())
        ->chapter->toBe(2)->child_user_id->toBe($child->id)->stars->toBe(3)
        ->and(app(ChapterService::class)->summary($pet->fresh())['vet_checkup'])->toMatchArray(['status' => 'done', 'stars' => 3]);
});

it('scores the first answers: a wrong bag and two wrong steps give one star less', function () {
    expect(VetCheckupService::points(['treat', 'booklet', 'leash'], VC_RIGHT))->toBe(6)
        ->and(VetCheckupService::points(['leash', 'booklet', 'treat', 'ball'], VC_RIGHT))->toBe(5)
        ->and(VetCheckupService::stars(5))->toBe(2)
        ->and(VetCheckupService::stars(4))->toBe(2)
        ->and(VetCheckupService::stars(3))->toBe(1)
        ->and(VetCheckupService::points([], ['waiting' => 'let_run'] + VC_RIGHT))->toBe(4);

    [, $child] = vcFamily();
    vcAt('2027-02-02 10:00:00');
    vcAs($child);
    vcVisit(['scale' => 'push_on', 'home' => 'long_run'] + VC_RIGHT, ['leash'])->assertOk()->assertJsonPath('points', 3)->assertJsonPath('checkup.stars', 1);
});

it('is never right after a meal: refused for an hour after the last feeding', function () {
    [, $child, $pet] = vcFamily();
    vcAt('2027-02-01 17:20:00');
    ActivityLog::create(['pet_id' => $pet->id, 'actor_user_id' => $child->id, 'activity_type' => ActivityType::FedPet, 'value' => 1]);
    vcAt('2027-02-01 17:50:00');
    vcAs($child);
    getJson('/api/child/pet/vet-checkup')->assertJsonPath('checkup.just_ate_until', '2027-02-01T18:20:00+00:00');
    vcVisit()->assertStatus(422)->assertJsonPath('reason', 'just_ate')->assertJsonPath('wait_until', '2027-02-01T18:20:00+00:00');
    expect(PetVetCheckup::count())->toBe(0);

    vcAt('2027-02-01 18:20:00');
    getJson('/api/child/pet/vet-checkup')->assertJsonPath('checkup.just_ate_until', null);
    vcVisit()->assertOk();
});

it('waits while the pet is away and is missed when chapter 2 ends without it', function () {
    [, $child, $pet] = vcFamily();
    vcAt('2027-02-03 10:00:00');
    DB::table('pets')->where('id', $pet->id)->update(['is_hard_stopped' => true]);
    vcAs($child);
    vcVisit()->assertStatus(422)->assertJsonPath('reason', 'pet_away');

    vcAt('2027-03-08 10:00:00');
    expect(app(VetCheckupService::class)->status($pet->fresh()))->toBe('missed');
});

it('accepts only the fixed keys', function () {
    [, $child] = vcFamily();
    vcAt('2027-02-01 10:00:00');
    vcAs($child);
    vcVisit(['waiting' => 'my own answer'] + VC_RIGHT)->assertStatus(422);
    vcVisit(VC_RIGHT, ['leash', 'sandwich'])->assertStatus(422);
    vcVisit(array_diff_key(VC_RIGHT, ['home' => 1]))->assertStatus(422);
    expect(PetVetCheckup::count())->toBe(0);
});

it('is in the GDPR export', function () {
    [$parent, $child, $pet] = vcFamily();
    vcAt('2027-02-01 10:00:00');
    app(VetCheckupService::class)->complete($pet, $child, ['leash', 'booklet', 'treat'], VC_RIGHT);
    $export = app(AccountExportService::class)->exportFor($parent->fresh());
    $row = $export['pets'][0]['vet_checkups'][0] ?? null;
    expect($row)->toMatchArray(['chapter' => 2, 'child_id' => $child->id, 'stars' => 3, 'points' => 6]);
});

it('rates the chapter-2 holiday on the parent chapter card (M6-C04)', function () {
    [, $child, $pet] = vcFamily();
    $summary = fn () => app(ChapterService::class)->summary($pet->fresh())['holiday'];
    expect($summary())->toMatchArray(['status' => 'none', 'starts_on' => null]);

    // A holiday before chapter 2 does not count.
    PetHoliday::create(['pet_id' => $pet->id, 'starts_on' => '2027-01-02', 'ends_on' => '2027-01-03', 'status' => 'finished']);
    expect($summary()['status'])->toBe('none');

    $holiday = PetHoliday::create(['pet_id' => $pet->id, 'starts_on' => '2027-02-08', 'ends_on' => '2027-02-10']);
    expect($summary())->toMatchArray(['status' => 'planned', 'starts_on' => '2027-02-08']);
    $holiday->update(['status' => 'finished']);
    expect($summary()['status'])->toBe('not_prepared');
    $holiday->update(['prepared_at' => now(), 'prepared_by' => $child->id, 'sitter' => 'grandparents']);
    expect($summary()['status'])->toBe('prepared');

    [, , $first] = vcFamily(1);
    expect(app(ChapterService::class)->summary($first)['holiday'])->toBeNull();
});

/*
| M6-C07b (CHAPTERS_SPEC §4.2): in chapter 3 »Starost« the older dog goes to a regular check every
| 14 days — visits open on days 1, 15 and 29 (2027-03-20, 04-03, 04-17 10:00 UTC); the chapter ends
| 2027-05-01 10:00. Senior steps, no vaccination.
*/

const VC_SENIOR_RIGHT = ['waiting' => 'sit_close', 'senior_scale' => 'lift_gently', 'joints' => 'calm_voice', 'ears_teeth' => 'calm_voice', 'senior_home' => 'soft_bed'];

function vcSeniorFamily(): array
{
    [$parent, $child, $pet] = vcFamily(1);
    DB::table('pets')->where('id', $pet->id)->update(['chapter' => 3, 'chapter_started_at' => '2027-03-20 10:00:00']);

    return [$parent, $child, $pet->fresh()];
}

it('takes the older dog to the vet every 14 days in chapter 3, with senior steps', function () {
    [, $child, $pet] = vcSeniorFamily();
    vcAt('2027-03-20 10:00:00');
    vcAs($child);
    getJson('/api/child/pet/vet-checkup')->assertOk()
        ->assertJsonPath('checkup.status', 'due')
        ->assertJsonPath('checkup.chapter', 3)
        ->assertJsonPath('checkup.visit', 1)
        ->assertJsonPath('checkup.visits_total', 3)
        ->assertJsonPath('checkup.steps.1.key', 'senior_scale')
        ->assertJsonPath('checkup.steps.4.right', 'soft_bed');
    // An app that answers the chapter-2 steps (vaccination) is refused.
    vcVisit()->assertStatus(422)->assertJsonPath('reason', 'wrong_steps');
    vcVisit(VC_SENIOR_RIGHT)->assertOk()->assertJsonPath('points', 6)
        ->assertJsonPath('checkup.status', 'upcoming')
        ->assertJsonPath('checkup.visit', 2)
        ->assertJsonPath('checkup.opens_at', '2027-04-03T10:00:00+00:00')
        ->assertJsonPath('checkup.stars', 3);
    vcVisit(VC_SENIOR_RIGHT)->assertStatus(422)->assertJsonPath('reason', 'already_done');

    // Visit 2 is skipped; visit 3 opens on day 29.
    vcAt('2027-04-17 10:00:00');
    getJson('/api/child/pet/vet-checkup')->assertOk()->assertJsonPath('checkup.status', 'due')->assertJsonPath('checkup.visit', 3);
    vcVisit(['senior_scale' => 'jump_up', 'senior_home' => 'long_run'] + VC_SENIOR_RIGHT)->assertOk()
        ->assertJsonPath('points', 4)->assertJsonPath('checkup.status', 'done')->assertJsonPath('checkup.stars', 2);

    expect(app(ChapterService::class)->summary($pet->fresh())['vet_checkup'])
        ->toMatchArray(['status' => 'done', 'stars' => 2, 'visits_done' => 2, 'visits_total' => 3])
        ->and(PetVetCheckup::where('pet_id', $pet->id)->orderBy('visit')->pluck('visit')->all())->toBe([1, 3]);
});

it('misses the open senior visit when chapter 3 ends without it', function () {
    [, $child, $pet] = vcSeniorFamily();
    vcAt('2027-05-01 10:00:00');
    vcAs($child);
    getJson('/api/child/pet/vet-checkup')->assertOk()->assertJsonPath('checkup.status', 'missed');
    vcVisit(VC_SENIOR_RIGHT)->assertStatus(422)->assertJsonPath('reason', 'not_due');
    expect(app(ChapterService::class)->summary($pet->fresh())['vet_checkup'])->toMatchArray(['status' => 'missed', 'visits_done' => 0]);
});
