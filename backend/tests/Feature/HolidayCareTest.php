<?php

use App\Enums\AppFeature;
use App\Enums\FeatureMode;
use App\Enums\HolidayStatus;
use App\Models\Pet;
use App\Models\PetHoliday;
use App\Models\PetStatusPeriod;
use App\Models\User;
use App\Services\AccountExportService;
use App\Services\AppSettingsService;
use App\Services\HardStopService;
use App\Services\HolidayCareService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Testing\TestResponse;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

/* M6-N03 (PRODUCT_SPEC §14.3): a holiday with a pet-sitter. Family zone Europe/Ljubljana. */

const HC_BAG = ['food', 'bowls', 'leash', 'bed', 'toy', 'vet_number'];

function hcAt(string $local): void
{
    Carbon::setTestNow(Carbon::parse($local, 'Europe/Ljubljana')->utc());
}

function hcSwitch(FeatureMode $mode): void
{
    app(AppSettingsService::class)->updateAppFeatures(User::factory()->parent()->create(), [AppFeature::HolidayCare->value => $mode], []);
    Cache::flush();
}

/** @return array{0: User, 1: User, 2: Pet} now = 2026-12-07 08:00, switch on */
function hcFamily(array $pet = []): array
{
    seedBreedConfigs();
    hcAt('2026-12-07 08:00');
    $parent = User::factory()->parent()->create(['timezone' => 'Europe/Ljubljana']);
    $child = User::factory()->child()->create(['parent_id' => $parent->id]);
    $model = disableHygieneEvents(Pet::factory()->mutt()->create(['user_id' => $child->id, ...$pet]));
    hcSwitch(FeatureMode::Everyone);

    return [$parent, $child, $model];
}

function hcAs(User $user): void
{
    app('auth')->forgetGuards();
    actingAsRole($user);
}

function hcPlan(User $parent, Pet $pet, string $from, string $to): TestResponse
{
    hcAs($parent);

    return postJson("/api/parent/pets/{$pet->id}/holiday", ['starts_on' => $from, 'ends_on' => $to]);
}

function hcTick(): void
{
    app(HolidayCareService::class)->processDue();
}

it('is planned, prepared, runs as a hard stop from midnight and ends by itself', function () {
    [$parent, $child, $pet] = hcFamily();
    hcPlan($parent, $pet, '2026-12-10', '2026-12-12')->assertOk()
        ->assertJsonPath('holiday.status', 'planned')->assertJsonPath('holiday.days', 3)
        ->assertJsonPath('holiday.prepared', false)->assertJsonPath('days_left', 11);

    hcAs($child);
    getJson('/api/child/pet/holiday')->assertOk()->assertJsonPath('holiday.status', 'planned')->assertJsonPath('holiday.bag', HC_BAG);
    postJson('/api/child/pet/holiday/prepare', ['sitter' => 'neighbour', 'packed' => ['food']])->assertStatus(422)->assertJsonPath('reason', 'bag_incomplete');
    postJson('/api/child/pet/holiday/prepare', ['sitter' => 'my aunt Ana', 'packed' => HC_BAG])->assertStatus(422);
    postJson('/api/child/pet/holiday/prepare', ['sitter' => 'grandparents', 'packed' => HC_BAG])->assertOk()
        ->assertJsonPath('holiday.prepared', true)->assertJsonPath('holiday.sitter', 'grandparents');

    hcAt('2026-12-09 23:59');
    hcTick();
    expect($pet->fresh()->is_hard_stopped)->toBeFalse();

    hcAt('2026-12-10 00:00');
    hcTick();
    expect($pet->fresh()->is_hard_stopped)->toBeTrue()
        ->and(PetStatusPeriod::where('pet_id', $pet->id)->where('kind', 'hard_stop')->whereNull('ended_at')->exists())->toBeTrue();
    getJson('/api/child/pet/holiday')->assertOk()->assertJsonPath('holiday.status', 'active');
    postJson('/api/child/pet/holiday/prepare', ['sitter' => 'friend', 'packed' => HC_BAG])->assertStatus(422)->assertJsonPath('reason', 'no_holiday');

    hcAt('2026-12-12 23:59');
    hcTick();
    expect($pet->fresh()->is_hard_stopped)->toBeTrue();

    hcAt('2026-12-13 00:00');
    hcTick();
    expect($pet->fresh()->is_hard_stopped)->toBeFalse()
        ->and(PetHoliday::sole()->status)->toBe(HolidayStatus::Finished)
        ->and(PetHoliday::sole()->ends_on)->toBe('2026-12-12');
    getJson('/api/child/pet/holiday')->assertJsonPath('holiday.status', 'finished');
    hcAt('2026-12-14 00:01');
    getJson('/api/child/pet/holiday')->assertJsonPath('holiday', null);

    $export = app(AccountExportService::class)->exportFor($parent);
    expect($export['pets'][0]['holidays'][0])->toMatchArray(['sitter' => 'grandparents', 'packed' => HC_BAG, 'prepared_by_child_id' => $child->id]);
});

it('the whole tick starts it before the decay', function () {
    [$parent, , $pet] = hcFamily();
    hcPlan($parent, $pet, '2026-12-08', '2026-12-08')->assertOk();
    hcAt('2026-12-08 00:00');
    $this->artisan('pets:process-decay')->assertSuccessful();
    $hunger = $pet->fresh()->hunger_level;
    hcAt('2026-12-08 18:00');
    $this->artisan('pets:process-decay')->assertSuccessful();
    expect($pet->fresh()->is_hard_stopped)->toBeTrue()->and($pet->fresh()->hunger_level)->toBe($hunger);
});

it('a dog is healthy the morning after a holiday, in the whole tick', function () {
    [$parent, , $pet] = hcFamily();
    hcPlan($parent, $pet, '2026-12-08', '2026-12-10')->assertOk();
    foreach (['2026-12-08 00:00', '2026-12-09 00:00', '2026-12-10 00:00', '2026-12-10 23:59', '2026-12-11 00:00', '2026-12-11 00:01', '2026-12-11 07:01', '2026-12-11 08:00'] as $at) {
        hcAt($at);
        $this->artisan('pets:process-decay')->assertSuccessful();
        expect($pet->fresh()->illness_until)->toBeNull($at);
    }
    expect($pet->fresh()->is_hard_stopped)->toBeFalse()
        ->and($pet->fresh()->localDate($pet->fresh()->last_step_reset_at))->toBe('2026-12-11');
});

it('a parent who stops the pet himself during a holiday keeps it stopped after it', function () {
    [$parent, , $pet] = hcFamily();
    hcPlan($parent, $pet, '2026-12-08', '2026-12-08')->assertOk()->assertJsonPath('holiday.resumes', true);
    hcAt('2026-12-08 00:00');
    hcTick();
    hcAs($parent);
    getJson("/api/parent/pets/{$pet->id}/holiday")->assertJsonPath('holiday.resumes', true);
    postJson('/api/parent/hard-stop', ['pet_id' => $pet->id, 'active' => true])->assertOk()->assertJsonPath('changed', false);
    getJson("/api/parent/pets/{$pet->id}/holiday")->assertJsonPath('holiday.resumes', false);
    hcAt('2026-12-09 00:00');
    hcTick();
    expect($pet->fresh()->is_hard_stopped)->toBeTrue()->and(PetHoliday::sole()->status)->toBe(HolidayStatus::Finished);
});

it('a pet deactivated during a holiday comes back once it is active again', function () {
    [$parent, , $pet] = hcFamily();
    hcPlan($parent, $pet, '2026-12-08', '2026-12-08')->assertOk();
    hcAt('2026-12-08 00:00');
    hcTick();
    $pet->fresh()->update(['is_active' => false]);
    hcAt('2026-12-10 00:00');
    hcTick();
    expect(PetHoliday::sole()->status)->toBe(HolidayStatus::Active);
    $pet->fresh()->update(['is_active' => true]);
    hcTick();
    expect($pet->fresh()->is_hard_stopped)->toBeFalse()
        ->and(PetHoliday::sole()->status)->toBe(HolidayStatus::Finished)->and(PetHoliday::sole()->ends_on)->toBe('2026-12-08');
});

it('refuses bad dates, a second holiday and more than 14 days in 12 weeks', function () {
    [$parent, , $pet] = hcFamily();
    foreach ([['2026-12-07', '2026-12-08'], ['2026-12-12', '2026-12-11'], ['2027-02-06', '2027-02-07']] as [$from, $to]) {
        hcPlan($parent, $pet, $from, $to)->assertStatus(422)->assertJsonPath('reason', 'bad_dates');
    }
    hcPlan($parent, $pet, '2026-12-08', '2026-12-22')->assertStatus(422)->assertJsonPath('reason', 'too_many_days');
    hcPlan($parent, $pet, '2026-12-08', '2026-12-17')->assertOk(); // 10 days
    hcPlan($parent, $pet, '2026-12-28', '2026-12-28')->assertStatus(422)->assertJsonPath('reason', 'already_planned');

    hcAt('2026-12-08 00:00');
    hcTick();
    hcAt('2026-12-18 00:00');
    hcTick();
    hcPlan($parent, $pet, '2026-12-28', '2027-01-01')->assertStatus(422)->assertJsonPath('reason', 'too_many_days');
    hcPlan($parent, $pet, '2026-12-28', '2026-12-31')->assertOk()->assertJsonPath('days_left', 0);
});

it('a parent cancels it before, or ends it early by resuming the pet; only used days count', function () {
    [$parent, , $pet] = hcFamily();
    hcPlan($parent, $pet, '2026-12-08', '2026-12-14')->assertOk();
    deleteJson("/api/parent/pets/{$pet->id}/holiday")->assertOk()->assertJsonPath('holiday', null)->assertJsonPath('days_left', 14);
    deleteJson("/api/parent/pets/{$pet->id}/holiday")->assertOk();

    hcPlan($parent, $pet, '2026-12-08', '2026-12-14')->assertOk();
    hcAt('2026-12-08 00:00');
    hcTick();
    hcAt('2026-12-09 12:00');
    hcAs($parent);
    postJson('/api/parent/hard-stop', ['pet_id' => $pet->id, 'active' => false])->assertOk();
    getJson("/api/parent/pets/{$pet->id}/holiday")->assertJsonPath('holiday', null)->assertJsonPath('days_left', 12);
    hcTick();
    expect($pet->fresh()->is_hard_stopped)->toBeFalse();

    hcPlan($parent, $pet, '2026-12-10', '2026-12-11')->assertOk();
    hcAt('2026-12-10 00:00');
    hcTick();
    hcAs($parent);
    deleteJson("/api/parent/pets/{$pet->id}/holiday")->assertOk()->assertJsonPath('holiday', null);
    expect($pet->fresh()->is_hard_stopped)->toBeFalse();
});

it("never lifts the parent's own hard stop", function () {
    [$parent, , $pet] = hcFamily();
    hcPlan($parent, $pet, '2026-12-08', '2026-12-08')->assertOk();
    app(HardStopService::class)->set($pet->id, true);
    hcAt('2026-12-08 00:00');
    hcTick();
    hcAt('2026-12-09 00:00');
    hcTick();
    expect($pet->fresh()->is_hard_stopped)->toBeTrue()->and(PetHoliday::sole()->status)->toBe(HolidayStatus::Finished);
});

it('a running holiday still ends after the switch is turned off; a planned one is hidden from the child', function () {
    [$parent, $child, $pet] = hcFamily();
    hcPlan($parent, $pet, '2026-12-08', '2026-12-08')->assertOk();
    hcSwitch(FeatureMode::Off);
    hcAs($child);
    getJson('/api/child/pet/holiday')->assertJsonPath('holiday', null);
    hcAt('2026-12-08 00:00');
    hcTick();
    hcAt('2026-12-09 00:00');
    hcTick();
    expect($pet->fresh()->is_hard_stopped)->toBeFalse();
    hcPlan($parent, $pet, '2026-12-12', '2026-12-12')->assertStatus(422)->assertJsonPath('reason', 'not_available');
});

it('is cancelled when the server slept over it or the game ended', function () {
    [$parent, , $pet] = hcFamily();
    hcPlan($parent, $pet, '2026-12-08', '2026-12-09')->assertOk();
    hcAt('2026-12-10 00:00');
    hcTick();
    expect($pet->fresh()->is_hard_stopped)->toBeFalse()->and(PetHoliday::sole()->status)->toBe(HolidayStatus::Cancelled);
});

it('is only for parents of the family', function () {
    [, $child, $pet] = hcFamily();
    $stranger = User::factory()->parent()->create();
    hcPlan($stranger, $pet, '2026-12-08', '2026-12-08')->assertNotFound();
    hcAs($child);
    $status = postJson("/api/parent/pets/{$pet->id}/holiday", ['starts_on' => '2026-12-08', 'ends_on' => '2026-12-08'])->status();
    expect($status)->toBeIn([403, 404])->and(PetHoliday::count())->toBe(0);
});
