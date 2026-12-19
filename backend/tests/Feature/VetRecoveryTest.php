<?php

use App\Enums\HygieneEventKind;
use App\Enums\HygieneEventStatus;
use App\Enums\RecoveryPartStatus;
use App\Models\Pet;
use App\Models\PetDailyWalk;
use App\Models\PetHygieneEvent;
use App\Models\PetRecovery;
use App\Models\PetRecoveryLesson;
use App\Models\PushNotification;
use App\Models\User;
use App\Services\AccountExportService;
use App\Services\CareScoreService;
use App\Services\EscalationService;
use App\Services\VetRecoveryService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

/*
| M6-V01 recovery after an illness (VET_RECOVERY_SPEC, David 2026-12-08):
| lesson / vet's task / medicine, 3 points each, an illness always costs ≥ 1.
*/

function vrAt(string $local): void
{
    Carbon::setTestNow(Carbon::parse($local, 'Europe/Ljubljana')->utc());
}

/** @return array{0: User, 1: User, 2: Pet} */
function vrFamily(): array
{
    seedBreedConfigs();
    vrAt('2026-12-07 08:00');
    $parent = User::factory()->parent()->create(['timezone' => 'Europe/Ljubljana']);
    $child = User::factory()->child()->create(['parent_id' => $parent->id]);
    setQuietHours(['parent_id' => $parent->id, 'school_start' => null, 'school_end' => null, 'bedtime_start' => '21:00', 'bedtime_end' => '07:00', 'is_active' => true]);
    $pet = disableHygieneEvents(Pet::factory()->mutt()->create(['user_id' => $child->id]));

    return [$parent, $child, $pet];
}

/** Make the pet ill now (hygiene 0 % for 7 h outside quiet hours). */
function vrMakeIll(Pet $pet): Pet
{
    $pet->forceFill(['hygiene_level' => 0, 'hygiene_zero_since' => now()->subHours(7), 'illness_until' => null, 'frozen_at' => null])->save();
    app(EscalationService::class)->processPetEscalation($pet);

    return $pet->refresh();
}

/** Answer the running attempt (all right or the first one wrong). */
function vrAnswer(User $child, bool $allRight = true): array
{
    $lesson = PetRecoveryLesson::where('user_id', $child->id)->latest('id')->firstOrFail();
    $bank = config('vet_lessons.questions');
    $answers = [];
    foreach ($lesson->current['items'] as $i => $item) {
        $right = array_search($bank[$item['id']]['answer'], $item['order'], true);
        $answers[] = ($allRight || $i > 0) ? $right : ($right + 1) % count($item['order']);
    }
    actingAsRole($child);

    return test()->postJson('/api/child/pet/recovery/lesson/answer', ['answers' => $answers])->assertOk()->json();
}

afterEach(fn () => Carbon::setTestNow());

it('starts a recovery with the illness and lets the child take the lesson while at the vet', function () {
    [$parent, $child, $pet] = vrFamily();
    vrAt('2026-12-08 15:00');
    vrMakeIll($pet);

    $recovery = PetRecovery::where('pet_id', $pet->id)->sole();
    expect($recovery->cause->value)->toBe('hygiene')
        ->and($recovery->task_status)->toBe(RecoveryPartStatus::Pending);

    actingAsRole($child);
    $start = $this->postJson('/api/child/pet/recovery/lesson/start')->assertOk()->json();
    expect($start['lesson']['questions'])->toHaveCount(5)
        ->and($start['lesson']['questions'][0]['options'])->toHaveCount(3)
        ->and($start['state']['recovery']['lesson']['in_progress'])->toBeTrue();

    $result = vrAnswer($child);
    expect($result['result']['passed'])->toBeTrue()
        ->and($result['result']['points'])->toBe(3)
        ->and($result['state']['recovery']['lesson']['passed'])->toBeTrue()
        ->and($result['state']['recovery']['points_back'])->toBe(3);

    // Passed — no new attempt.
    actingAsRole($child);
    $this->postJson('/api/child/pet/recovery/lesson/start')->assertStatus(422)->assertJsonPath('reason', 'lesson_passed');

    // GDPR export: the recovery and the child's lesson are in it (ids only).
    $export = app(AccountExportService::class)->exportFor($parent);
    expect($export['pets'][0]['recoveries'][0]['cause'])->toBe('hygiene')
        ->and($export['pets'][0]['recoveries'][0]['lessons'][0]['child_id'])->toBe($child->id)
        ->and($export['pets'][0]['recoveries'][0]['lessons'][0]['passed_at'])->not->toBeNull();
});

it('gives no points for one wrong answer, waits an hour and stops after 3 attempts', function () {
    [, $child, $pet] = vrFamily();
    vrAt('2026-12-08 15:00');
    vrMakeIll($pet);

    actingAsRole($child);
    $this->postJson('/api/child/pet/recovery/lesson/start')->assertOk();
    $r = vrAnswer($child, allRight: false);
    expect($r['result']['passed'])->toBeFalse()->and($r['result']['points'])->toBe(0)
        ->and($r['result']['attempts_left'])->toBe(2);

    actingAsRole($child);
    $this->postJson('/api/child/pet/recovery/lesson/start')->assertStatus(422)->assertJsonPath('reason', 'lesson_too_soon');

    foreach ([1, 2] as $n) {
        $this->travel(61)->minutes();
        actingAsRole($child);
        $this->postJson('/api/child/pet/recovery/lesson/start')->assertOk();
        vrAnswer($child, allRight: false);
    }
    $this->travel(61)->minutes();
    actingAsRole($child);
    $this->postJson('/api/child/pet/recovery/lesson/start')->assertStatus(422)->assertJsonPath('reason', 'lesson_no_attempts');
});

it('plans three recovery days with six doses after the return and fails a missed dose', function () {
    [, $child, $pet] = vrFamily();
    vrAt('2026-12-08 15:00');
    vrMakeIll($pet);

    // Back from the vet at 03:00 on 9 Dec; recovery days 10–12 Dec.
    vrAt('2026-12-09 03:01');
    app(VetRecoveryService::class)->processDue();
    $recovery = PetRecovery::where('pet_id', $pet->id)->sole();
    expect($recovery->days_from->format('Y-m-d'))->toBe('2026-12-10')
        ->and($recovery->days_to->format('Y-m-d'))->toBe('2026-12-12')
        ->and($recovery->rehab_status)->toBe(RecoveryPartStatus::Active);

    $doses = $recovery->doses()->get();
    expect($doses)->toHaveCount(6)
        ->and($doses[0]->form->value)->toBe('tablet')
        ->and($doses[0]->opens_at->setTimezone('Europe/Ljubljana')->format('Y-m-d H:i'))->toBe('2026-12-10 07:00')
        ->and($doses[1]->opens_at->setTimezone('Europe/Ljubljana')->format('H:i'))->toBe('19:00')
        ->and($doses[1]->form->value)->toBe('liquid');

    // Not due yet.
    actingAsRole($child);
    $this->postJson('/api/child/pet/recovery/dose', ['form' => 'tablet'])->assertStatus(422)->assertJsonPath('reason', 'medicine_not_due');

    // Morning dose: wrong form refused, then given.
    vrAt('2026-12-10 07:30');
    actingAsRole($child);
    $state = $this->getJson('/api/child/pet')->assertOk()->json('recovery');
    expect($state['medicine']['open_dose']['form'])->toBe('tablet');
    $this->postJson('/api/child/pet/recovery/dose', ['form' => 'liquid'])->assertStatus(422)->assertJsonPath('reason', 'medicine_wrong_form');
    $this->postJson('/api/child/pet/recovery/dose', ['form' => 'tablet'])->assertOk()
        ->assertJsonPath('state.recovery.medicine.given', 1);

    // The evening dose is missed → medicine failed.
    vrAt('2026-12-10 21:01');
    app(VetRecoveryService::class)->processDue();
    expect($recovery->refresh()->rehab_status)->toBe(RecoveryPartStatus::Failed);
});

it('passes the hygiene task when every mess is cleaned within an hour, fails it otherwise', function () {
    [, $child, $pet] = vrFamily();
    vrAt('2026-12-08 15:00');
    vrMakeIll($pet);
    vrAt('2026-12-09 03:01');
    app(VetRecoveryService::class)->processDue();
    $recovery = PetRecovery::where('pet_id', $pet->id)->sole();

    $mess = fn (string $at, ?string $cleaned) => PetHygieneEvent::create([
        'pet_id' => $pet->id, 'kind' => HygieneEventKind::Poop->value, 'status' => HygieneEventStatus::Applied->value,
        'scheduled_at' => Carbon::parse($at, 'Europe/Ljubljana')->utc(), 'local_date' => substr($at, 0, 10),
        'cleaned_at' => $cleaned === null ? null : Carbon::parse($cleaned, 'Europe/Ljubljana')->utc(),
    ]);
    $mess('2026-12-10 10:00', '2026-12-10 10:30');
    $mess('2026-12-11 16:00', '2026-12-11 16:45');

    vrAt('2026-12-12 23:00');
    app(VetRecoveryService::class)->processDue();
    expect($recovery->refresh()->task_status)->toBe(RecoveryPartStatus::Active);
    vrAt('2026-12-13 00:01');
    app(VetRecoveryService::class)->processDue();
    expect($recovery->refresh()->task_status)->toBe(RecoveryPartStatus::Passed);

    // A second illness: a mess left 2 h fails the task at once.
    vrAt('2026-12-14 15:00');
    vrMakeIll($pet);
    vrAt('2026-12-15 03:01');
    app(VetRecoveryService::class)->processDue();
    expect(PetRecovery::where('pet_id', $pet->id)->count())->toBe(2);
    $second = PetRecovery::where('pet_id', $pet->id)->latest('illness_started_at')->first();
    $mess('2026-12-16 10:00', null);
    vrAt('2026-12-16 11:01');
    app(VetRecoveryService::class)->processDue();
    expect($second->refresh()->task_status)->toBe(RecoveryPartStatus::Failed);
});

it('passes the walk task when the goal is reached on all 3 days, fails it on a missed day (journey 2026-12-19)', function () {
    [, , $pet] = vrFamily();
    $svc = app(VetRecoveryService::class);
    $walk = fn (Pet $pet, string $date, bool $achieved) => PetDailyWalk::create([
        'pet_id' => $pet->id, 'local_date' => $date, 'steps' => $achieved ? 2300 : 400, 'goal' => 2000, 'achieved' => $achieved, 'birth_day' => false,
    ]);

    // Ill from a missed walk on 9 Dec at 07:00; back 19:00, recovery days 10–12 Dec.
    vrAt('2026-12-09 07:00');
    $recovery = $svc->start($pet, now(), 'missed_walk');
    vrAt('2026-12-09 19:01');
    $svc->processDue();
    expect($recovery->refresh()->days_from->format('Y-m-d'))->toBe('2026-12-10')
        ->and($recovery->task_status)->toBe(RecoveryPartStatus::Active);

    foreach (['2026-12-10', '2026-12-11', '2026-12-12'] as $date) {
        $walk($pet, $date, true);
    }
    vrAt('2026-12-13 00:01');
    $svc->processDue();
    expect($recovery->refresh()->task_status)->toBe(RecoveryPartStatus::Passed);

    // A second walk illness whose middle day misses the goal fails the task.
    vrAt('2026-12-14 07:00');
    $second = $svc->start($pet, now(), 'missed_walk');
    vrAt('2026-12-14 19:01');
    $svc->processDue();
    $walk($pet, '2026-12-15', true);
    $walk($pet, '2026-12-16', false);
    vrAt('2026-12-17 00:01');
    $svc->processDue();
    expect($second->refresh()->task_status)->toBe(RecoveryPartStatus::Failed);
});

it('fails the open parts of a recovery when the pet falls ill again', function () {
    [, , $pet] = vrFamily();
    vrAt('2026-12-08 15:00');
    vrMakeIll($pet);
    vrAt('2026-12-09 03:01');
    app(VetRecoveryService::class)->processDue();
    $first = PetRecovery::where('pet_id', $pet->id)->sole();

    vrAt('2026-12-10 15:00');
    $pet->forceFill(['hygiene_level' => 0, 'hygiene_zero_since' => now()->subHours(7), 'illness_until' => null, 'frozen_at' => null])->save();
    app(EscalationService::class)->processPetEscalation($pet->refresh());

    $first->refresh();
    expect($first->task_status)->toBe(RecoveryPartStatus::Failed)
        ->and($first->rehab_status)->toBe(RecoveryPartStatus::Failed)
        ->and(PetRecovery::where('pet_id', $pet->id)->count())->toBe(2);
});

it('counts −10 per illness minus the points won back, never less than −1', function () {
    $pet = new Pet;
    $pet->id = 1;
    $a = CarbonImmutable::parse('2026-12-08 14:19:00', 'UTC');
    $b = CarbonImmutable::parse('2026-12-14 14:00:00', 'UTC');
    $board = ['recoveries' => [1 => [
        $a->toIso8601String() => ['shared' => 6, 'lesson_children' => [7]],
        $b->toIso8601String() => ['shared' => 3, 'lesson_children' => []],
    ]]];

    // Child 7: first illness −1 (9 back), second −7.
    expect(CareScoreService::illnessPenalty($board, $pet, [$a, $b], 7))->toBe(8)
        // Child 8 did not take the lesson: −4 and −7.
        ->and(CareScoreService::illnessPenalty($board, $pet, [$a, $b], 8))->toBe(11)
        // An illness without a recovery (before the feature): −10.
        ->and(CareScoreService::illnessPenalty($board, $pet, [CarbonImmutable::parse('2026-11-30 19:51:00', 'UTC')], 7))->toBe(10);
});

it('decides one »medicine due« push to the children when a dose window opens', function () {
    config(['push.enabled' => true]);
    [, , $pet] = vrFamily();
    vrAt('2026-12-08 15:00');
    vrMakeIll($pet);
    vrAt('2026-12-09 03:01');
    app(VetRecoveryService::class)->processDue();

    vrAt('2026-12-10 07:01');
    app(VetRecoveryService::class)->processDue();
    app(VetRecoveryService::class)->processDue();

    $rows = PushNotification::where('pet_id', $pet->id)->where('type', 'medicine_due')->get();
    expect($rows)->toHaveCount(1)
        ->and($rows[0]->metric)->toStartWith('dose:');
});

it('keeps a passed lesson of a deleted child (user_id null on delete) in the pet score', function () {
    [, $child, $pet] = vrFamily();
    vrAt('2026-12-08 15:00');
    vrMakeIll($pet);
    actingAsRole($child);
    $this->postJson('/api/child/pet/recovery/lesson/start')->assertOk();
    vrAnswer($child);

    $recovery = PetRecovery::where('pet_id', $pet->id)->sole();
    $key = CarbonImmutable::instance($recovery->illness_started_at)->utc();
    $pointsAfter = fn () => CareScoreService::illnessPenalty(['recoveries' => app(VetRecoveryService::class)->recoveryPoints([$pet->id])], $pet, [$key], null);
    expect($pointsAfter())->toBe(7);

    // FK null on delete: the lesson row stays without its child, the pet score doesn't change.
    PetRecoveryLesson::where('recovery_id', $recovery->id)->update(['user_id' => null]);
    expect($pointsAfter())->toBe(7)
        ->and(CareScoreService::illnessPenalty(['recoveries' => app(VetRecoveryService::class)->recoveryPoints([$pet->id])], $pet, [$key], $child->id))->toBe(10);
});

it('refuses the child routes to a parent and the dose while the parent paused the game', function () {
    [$parent, $child, $pet] = vrFamily();
    vrAt('2026-12-08 15:00');
    vrMakeIll($pet);

    actingAsRole($parent);
    $this->postJson('/api/child/pet/recovery/lesson/start')->assertForbidden();
    $this->postJson('/api/child/pet/recovery/dose', ['form' => 'tablet'])->assertForbidden();

    vrAt('2026-12-10 07:30');
    app(VetRecoveryService::class)->processDue();
    $pet->refresh()->forceFill(['is_hard_stopped' => true])->save();
    actingAsRole($child);
    $this->postJson('/api/child/pet/recovery/dose', ['form' => 'tablet'])->assertStatus(423);
});
