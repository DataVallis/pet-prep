<?php

use App\Enums\ActivityType;
use App\Models\ActivityLog;
use App\Models\Pet;
use App\Models\PetDailyStep;
use App\Models\PetDailyWalk;
use App\Models\PetPlayEvent;
use App\Models\User;
use App\Services\DailyWalkService;
use App\Services\LifeStageService;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

/*
|--------------------------------------------------------------------------
| M5-R12 — fetch game (David 2026-12-06, "learn, then up to 40 %")
|--------------------------------------------------------------------------
| The dog learns to fetch from finished ball rounds (3 learning rounds a day,
| +10 each, 100 = learned). A learned dog's ball round adds 10 % of today's
| step goal to the child's walk, at most 40 % a day and one counted round per
| 10 minutes. A day with only fetch steps is still a day without a walk.
|--------------------------------------------------------------------------
| Family in Europe/Ljubljana (UTC+2 in early October 2026), quiet hours
| 21:00–07:00 local.
*/

beforeEach(function () {
    seedLifeStageData();
});

function fgAt(string $utc): void
{
    Carbon::setTestNow(Carbon::parse($utc, 'UTC'));
}

/** @return array{0: User, 1: Pet} a born, paid Border Collie challenge, no random messes / invitations */
function fgFamily(array $attributes = []): array
{
    fgAt('2026-10-06 18:00:00');
    $parent = User::factory()->parent()->create(['timezone' => 'Europe/Ljubljana']);
    $child = User::factory()->child()->create(['parent_id' => $parent->id, 'name' => 'Maja']);
    $pet = Pet::factory()->borderCollie()->purchased()->create(array_merge([
        'user_id' => $child->id,
        'born_at' => now(),
        'last_decay_at' => now(),
        'last_step_reset_at' => now(),
        'arrival_age_months' => 4,
    ], $attributes));
    disableHygieneEvents($pet);
    Pet::whereKey($pet->id)->update(['play_scheduled_through' => '2999-12-31']);

    return [$child, $pet->fresh()];
}

/** Move the clock; fresh metrics, no decay owed, the local day already started. */
function fgNow(Pet $pet, string $utc, array $attributes = []): Pet
{
    fgAt($utc);
    Pet::whereKey($pet->id)->update(array_merge([
        'last_decay_at' => now(),
        'hunger_level' => 100,
        'thirst_level' => 100,
        'hygiene_level' => 100,
    ], $attributes));

    return $pet->refresh();
}

function fgPlay(User $child, string $kind = 'play'): TestResponse
{
    app('auth')->forgetGuards();
    actingAsRole($child);

    return postJson('/api/child/pet/play', ['kind' => $kind]);
}

function fgState(User $child): TestResponse
{
    app('auth')->forgetGuards();
    actingAsRole($child);

    return getJson('/api/child/pet')->assertOk();
}

function fgGoal(Pet $pet): int
{
    return app(LifeStageService::class)->rulesOn($pet, $pet->localDate(now()))->stepGoal;
}

describe('learning (M5-R12)', function () {
    it('teaches fetch with the first 3 ball rounds of a day, +10 each, no steps while learning', function () {
        [$child, $pet] = fgFamily();
        fgNow($pet, '2026-10-07 08:00:00', ['last_step_reset_at' => '2026-10-07 08:00:00', 'energy_level' => 0, 'daily_step_count' => 0]);

        expect(fgState($child)->json('play.fetch'))->toMatchArray(['progress' => 0, 'learned' => false, 'steps_today' => 0]);

        foreach (['08:00:00', '08:01:00', '08:02:00', '08:03:00'] as $i => $time) {
            fgAt("2026-10-07 {$time}");
            $response = fgPlay($child)->assertOk()->assertJsonPath('play.fetch.steps', 0);
            $response->assertJsonPath('play.fetch.learned_round', $i < 3);
        }

        expect($pet->fresh()->fetch_progress)->toBe(30);
        expect($pet->fresh()->daily_step_count)->toBe(0);
        expect(PetPlayEvent::where('fetch_learned', true)->count())->toBe(3);

        // The next pet-local day learns again.
        fgNow($pet, '2026-10-08 08:00:00', ['last_step_reset_at' => '2026-10-08 08:00:00']);
        fgPlay($child)->assertOk()->assertJsonPath('play.fetch.progress', 40);
    });

    it('a cuddle teaches nothing and has no fetch result', function () {
        [$child, $pet] = fgFamily();
        fgNow($pet, '2026-10-07 08:00:00', ['last_step_reset_at' => '2026-10-07 08:00:00']);

        fgPlay($child, 'cuddle')->assertOk()->assertJsonPath('play.fetch', null);
        expect($pet->fresh()->fetch_progress)->toBe(0);
    });

    it('the round that reaches 100 % does not add steps yet', function () {
        [$child, $pet] = fgFamily(['fetch_progress' => 90]);
        fgNow($pet, '2026-10-07 08:00:00', ['last_step_reset_at' => '2026-10-07 08:00:00', 'energy_level' => 0, 'daily_step_count' => 0]);

        fgPlay($child)->assertOk()
            ->assertJsonPath('play.fetch.learned', true)
            ->assertJsonPath('play.fetch.progress', 100)
            ->assertJsonPath('play.fetch.steps', 0);
        expect($pet->fresh()->daily_step_count)->toBe(0);
    });
});

describe('steps once learned (M5-R12)', function () {
    it('adds 10 % of the goal per round to the child\'s walk, one round per 10 minutes, at most 40 % a day', function () {
        [$child, $pet] = fgFamily(['fetch_progress' => 100]);
        $pet = fgNow($pet, '2026-10-07 08:00:00', ['last_step_reset_at' => '2026-10-07 08:00:00', 'energy_level' => 0, 'daily_step_count' => 0]);
        $goal = fgGoal($pet);
        $perRound = (int) round($goal * 0.10);
        expect($goal)->toBeGreaterThan(0);

        fgPlay($child)->assertOk()->assertJsonPath('play.fetch.steps', $perRound);
        $row = PetDailyStep::where('pet_id', $pet->id)->where('user_id', $child->id)->sole();
        expect([$row->steps, $row->manual_steps, $row->fetch_steps])->toBe([$perRound, $perRound, $perRound]);
        expect($pet->fresh()->daily_step_count)->toBe($perRound);
        expect($pet->fresh()->displayMetric('energy_level'))->toBe((int) round($perRound / $goal * 100));

        // Within 10 minutes: the round is played (happy), but adds nothing.
        fgAt('2026-10-07 08:05:00');
        fgPlay($child)->assertOk()->assertJsonPath('play.fetch.steps', 0);
        expect(fgState($child)->json('play.fetch'))->toMatchArray([
            'learned' => true,
            'steps_today' => $perRound,
            'steps_max' => (int) floor($goal * 0.40),
            'next_steps_at' => '2026-10-07T10:10:00+02:00',
        ]);

        foreach (['08:10:00', '08:20:00', '08:30:00'] as $time) {
            fgAt("2026-10-07 {$time}");
            fgPlay($child)->assertOk()->assertJsonPath('play.fetch.steps', $perRound);
        }
        // 4 × 10 % = 40 %: the cap.
        fgAt('2026-10-07 08:40:00');
        fgPlay($child)->assertOk()->assertJsonPath('play.fetch.steps', 0);
        expect($pet->fresh()->daily_step_count)->toBe(min(4 * $perRound, (int) floor($goal * 0.40)));
        expect(fgState($child)->json('play.fetch.next_steps_at'))->toBeNull();
    });

    it('a later health sync adds the device steps on top of the fetch steps (never counted twice)', function () {
        [$child, $pet] = fgFamily(['fetch_progress' => 100]);
        $pet = fgNow($pet, '2026-10-07 08:00:00', ['last_step_reset_at' => '2026-10-07 08:00:00', 'energy_level' => 0, 'daily_step_count' => 0]);
        $perRound = (int) round(fgGoal($pet) * 0.10);
        fgPlay($child)->assertOk();

        fgAt('2026-10-07 09:00:00');
        app('auth')->forgetGuards();
        actingAsRole($child);
        postJson('/api/child/pet/steps', ['steps_today' => 1000, 'source' => 'healthkit', 'recorded_at' => now()->toIso8601String()])->assertOk();

        expect($pet->fresh()->daily_step_count)->toBe(1000 + $perRound);
    });

    it('writes walked_pet when a fetch round completes the goal', function () {
        [$child, $pet] = fgFamily(['fetch_progress' => 100]);
        $pet = fgNow($pet, '2026-10-07 08:00:00', ['last_step_reset_at' => '2026-10-07 08:00:00']);
        $goal = fgGoal($pet);
        Pet::whereKey($pet->id)->update(['daily_step_count' => $goal - 10, 'energy_level' => 99]);

        fgPlay($child)->assertOk();
        expect($pet->fresh()->daily_step_count)->toBeGreaterThanOrEqual($goal);
        expect(ActivityLog::where('pet_id', $pet->id)->where('activity_type', ActivityType::WalkedPet->value)->count())->toBe(1);
    });
});

describe('the walk itself (M5-R12)', function () {
    it('a day with only fetch steps is a day without a walk (illness scheduled); with real steps it is not', function (bool $realSteps) {
        [$child, $pet] = fgFamily(['fetch_progress' => 100]);
        $pet = fgNow($pet, '2026-10-07 08:00:00', ['last_step_reset_at' => '2026-10-07 08:00:00', 'energy_level' => 0, 'daily_step_count' => 0]);
        fgPlay($child)->assertOk();
        if ($realSteps) {
            app('auth')->forgetGuards();
            actingAsRole($child);
            postJson('/api/child/pet/steps', ['steps_today' => 500, 'source' => 'healthkit', 'recorded_at' => now()->toIso8601String()])->assertOk();
        }

        fgAt('2026-10-07 22:30:00'); // 00:30 local on 8 Oct
        $pet = $pet->fresh();
        expect(app(DailyWalkService::class)->closeDayIfNeeded($pet, now(), allowIllness: true))->toBeTrue();

        $walk = PetDailyWalk::where('pet_id', $pet->id)->where('local_date', '2026-10-07')->sole();
        expect($walk->steps)->toBeGreaterThan(0);
        expect($walk->illness_due_at === null)->toBe($realSteps);
    })->with([
        'only fetch' => [false],
        'fetch and a walk' => [true],
    ]);
});
