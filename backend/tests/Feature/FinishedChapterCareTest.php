<?php

use App\Enums\PetStateEnum;
use App\Enums\PushType;
use App\Models\Pet;
use App\Models\PetCaretaker;
use App\Models\PetDailyWalk;
use App\Models\PushNotification;
use App\Models\User;
use App\Services\ChapterService;
use App\Services\EscalationService;
use App\Services\PetDecayService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

/*
|--------------------------------------------------------------------------
| M6-C09 (David 2026-12-26): once the challenge / chapter is over, the pet can
| no longer fall ill or go to the shelter. Born 2026-10-05 08:00 UTC, chapter 1
| ends 84 days later: 2026-12-28 08:00 UTC (09:00 in Ljubljana).
|--------------------------------------------------------------------------
*/

const FIN_BORN = '2026-10-05 08:00:00';
const FIN_END = '2026-12-28 08:00:00';

beforeEach(function () {
    Queue::fake();
    seedLifeStageData();
});

/** @return array{0: User, 1: User, 2: Pet} */
function finFamily(array $attributes = []): array
{
    Carbon::setTestNow(Carbon::parse(FIN_BORN, 'UTC'));
    $parent = User::factory()->parent()->create(['timezone' => 'Europe/Ljubljana']);
    $child = User::factory()->child()->create(['parent_id' => $parent->id]);
    $pet = disableHygieneEvents(Pet::factory()->labradorRetriever()->create(['user_id' => $child->id, 'arrival_age_months' => 2] + $attributes));

    return [$parent, $child, $pet->fresh()];
}

/** The pet as if nobody had cared for it since $since; the clock is set to $now. */
function finNeglect(Pet $pet, string $since, string $now): void
{
    Carbon::setTestNow(Carbon::parse($now, 'UTC'));
    DB::table('pets')->where('id', $pet->id)->update([
        'hunger_level' => 0, 'thirst_level' => 0, 'energy_level' => 0, 'hygiene_level' => 0,
        'hunger_zero_since' => $since, 'thirst_zero_since' => $since, 'hygiene_zero_since' => $since,
        'last_decay_at' => Carbon::now()->subMinute(), 'last_step_reset_at' => Carbon::now()->subMinute(),
    ]);
}

function finTick(Pet $pet): Pet
{
    app(PetDecayService::class)->processAllActivePets();
    app(EscalationService::class)->processAllActivePets();

    return $pet->refresh();
}

function finPushes(Pet $pet): array
{
    return PushNotification::where('pet_id', $pet->id)->pluck('type')->map(fn ($t) => $t instanceof PushType ? $t->value : $t)->unique()->values()->all();
}

it('goes to the shelter one minute before the end, but not after it', function () {
    [, , $before] = finFamily();
    finNeglect($before, '2026-12-26 08:00:00', '2026-12-28 07:59:00');
    expect(finTick($before)->is_game_over)->toBeTrue();

    [, , $after] = finFamily();
    finNeglect($after, '2026-12-26 08:00:00', '2026-12-28 08:00:00');
    $after = finTick($after);
    expect($after->is_game_over)->toBeFalse()
        ->and($after->is_active)->toBeTrue()
        ->and($after->isIll())->toBeFalse()
        ->and($after->hunger_zero_since)->toBeNull()
        ->and($after->hygiene_zero_since)->toBeNull();
});

it('is safe also when the escalation runs before the first tick after the end', function () {
    [, , $pet] = finFamily();
    finNeglect($pet, '2026-12-26 08:00:00', '2026-12-28 10:00:00');
    app(EscalationService::class)->processPetEscalation($pet);

    expect($pet->fresh()->is_game_over)->toBeFalse()->and($pet->fresh()->isIll())->toBeFalse();
});

it('stays well for weeks without care: one soft reminder, no alarm, never looks sick', function () {
    [, , $pet] = finFamily();
    finNeglect($pet, '2026-12-28 07:30:00', '2026-12-28 11:00:00');
    foreach (range(0, 20) as $day) {
        foreach (['07:00', '11:00', '16:00', '23:30'] as $time) {
            Carbon::setTestNow(Carbon::parse('2026-12-29 '.$time, 'UTC')->addDays($day));
            $pet = finTick($pet);
            expect($pet->pet_state)->not->toBe(PetStateEnum::Sick);
        }
    }

    expect($pet->is_game_over)->toBeFalse()
        ->and($pet->is_active)->toBeTrue()
        ->and($pet->illness_until)->toBeNull()
        ->and($pet->walk_illness_due_at)->toBeNull()
        ->and($pet->escalation_level)->toBe(1)
        ->and(PetDailyWalk::where('pet_id', $pet->id)->whereNotNull('illness_due_at')->count())->toBe(0)
        ->and(finPushes($pet))->not->toContain(PushType::CriticalAlert->value, PushType::ParentAlarm->value, PushType::Illness->value, PushType::GameOver->value);
});

it('drops a walk illness planned before the end', function () {
    [, , $pet] = finFamily();
    Carbon::setTestNow(Carbon::parse('2026-12-28 08:30:00', 'UTC'));
    DB::table('pets')->where('id', $pet->id)->update([
        'walk_illness_due_at' => '2026-12-28 08:15:00', 'last_decay_at' => '2026-12-28 08:00:00', 'last_step_reset_at' => '2026-12-28 07:00:00',
    ]);
    $pet = finTick($pet);

    expect($pet->isIll())->toBeFalse()->and($pet->walk_illness_due_at)->toBeNull();
});

it('steps a parent alarm of the last day down to the soft reminder', function () {
    [, , $pet] = finFamily();
    finNeglect($pet, '2026-12-28 05:00:00', '2026-12-28 09:00:00');
    DB::table('pets')->where('id', $pet->id)->update(['escalation_level' => 3]);

    expect(finTick($pet)->escalation_level)->toBe(1);
});

it('a child who joined later still has the normal rules until their own end', function () {
    [$parent, , $pet] = finFamily();
    $sibling = User::factory()->child()->create(['parent_id' => $parent->id]);
    PetCaretaker::where('user_id', $sibling->id)->delete();
    PetCaretaker::forceCreate(['pet_id' => $pet->id, 'user_id' => $sibling->id, 'started_at' => '2026-11-05 08:00:00', 'requires_contract' => false]);

    $service = app(ChapterService::class);
    expect($service->careFinished($pet->fresh(), Carbon::parse('2026-12-29 08:00:00', 'UTC')))->toBeFalse()
        ->and($service->careFinished($pet->fresh(), Carbon::parse('2027-01-28 08:00:00', 'UTC')))->toBeTrue();

    finNeglect($pet, '2026-12-28 09:00:00', '2026-12-29 10:00:00');
    expect(finTick($pet)->is_game_over)->toBeTrue();
});

it('never applies to a free pet and applies to a chapter stopped by a refund', function () {
    [, , $free] = finFamily(['plan' => 'free', 'challenge_paid_at' => null, 'challenge_paid_source' => null]);
    $service = app(ChapterService::class);
    expect($service->careFinished($free, Carbon::parse('2027-05-01', 'UTC')))->toBeFalse();

    [, , $pet] = finFamily();
    $pet->forceFill(['chapter' => 2, 'chapter_started_at' => '2027-01-10 08:00:00'])->save();
    expect($service->careFinished($pet->fresh(), Carbon::parse('2027-01-20', 'UTC')))->toBeFalse();
    $pet->forceFill(['chapter_revoked_at' => '2027-01-15 08:00:00'])->save();
    expect($service->careFinished($pet->fresh(), Carbon::parse('2027-01-20', 'UTC')))->toBeTrue();
});

it('brings the normal rules back with the next chapter, without counting old neglect', function () {
    [, , $pet] = finFamily();
    finNeglect($pet, '2026-12-28 07:00:00', '2027-01-10 11:00:00');
    finTick($pet);

    // Chapter 2 starts now; the pet was at 0 % for days, but its clocks start only here.
    DB::table('pets')->where('id', $pet->id)->update(['chapter' => 2, 'chapter_started_at' => '2027-01-10 11:00:30']);
    Carbon::setTestNow(Carbon::parse('2027-01-10 11:01:00', 'UTC'));
    $pet = finTick($pet);
    expect($pet->is_game_over)->toBeFalse()->and($pet->isIll())->toBeFalse()
        ->and($pet->hunger_zero_since?->toDateTimeString())->toBe('2027-01-10 11:01:00');

    finNeglect($pet, '2027-01-10 11:01:00', '2027-01-11 11:02:00');
    expect(finTick($pet)->is_game_over)->toBeTrue();
});
