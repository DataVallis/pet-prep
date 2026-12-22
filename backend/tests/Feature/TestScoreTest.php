<?php

use App\Enums\CertificateOutcome;
use App\Filament\Resources\FamilyResource\Pages\ViewFamily;
use App\Filament\Resources\PetResource\Pages\ListPets;
use App\Models\ChallengeCertificate;
use App\Models\Pet;
use App\Models\PetDailyRoutine;
use App\Models\User;
use App\Services\CareScoreService;
use App\Services\ChallengeCertificateService;
use App\Services\TestScoreService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

// M5-12 — test Care Score for a pet of an internal / test family (David 2026-12-22).

beforeEach(function () {
    Queue::fake();
    seedBreedConfigs();
});

/** A pet with a real score of 50 (10 done, 10 missed). @return array{0: User, 1: Pet} */
function testScorePet(bool $internal = true): array
{
    Carbon::setTestNow(Carbon::parse('2026-10-05 08:00:00', 'UTC'));
    $parent = User::factory()->parent()->create(['timezone' => 'Europe/Ljubljana']);
    $child = User::factory()->child()->create(['parent_id' => $parent->id]);
    $pet = disableHygieneEvents(Pet::factory()->labradorRetriever()->create(['user_id' => $child->id]));
    DB::table('pets')->where('id', $pet->id)->update(['routines_closed_through' => '2027-03-31', 'routines_next_close_at' => null]);
    foreach (range(0, 19) as $i) {
        $opens = Carbon::parse('2026-10-06 07:00:00', 'UTC')->addDays($i);
        PetDailyRoutine::create([
            'pet_id' => $pet->id, 'local_date' => $opens->toDateString(), 'routine_type' => 'feed', 'slot' => 0,
            'opens_at' => $opens, 'due_at' => $opens->copy()->addHours(2), 'status' => $i < 10 ? 'done' : 'missed',
            'done_at' => $i < 10 ? $opens->copy()->addMinutes(30) : null, 'actor_user_id' => $i < 10 ? $child->id : null,
        ]);
    }
    $pet->family->forceFill(['is_internal' => $internal])->save();
    Carbon::setTestNow(Carbon::parse('2026-11-10 12:00:00', 'UTC'));

    return [$child, $pet->fresh()];
}

function testScoreOf(User $child, Pet $pet, ?string $from = null): array
{
    $scores = app(CareScoreService::class);
    $pet = $pet->fresh();
    $board = $scores->board(collect([$pet]), 'Europe/Ljubljana');

    return [$scores->childScore($board, $child->id, $pet, $from)['score'], $scores->petSummary($board, $pet)['care_score']['score']];
}

it('lifts the overall score, leaves report periods and the history alone, and can be switched off', function () {
    [$child, $pet] = testScorePet();
    expect(testScoreOf($child, $pet))->toBe([50, 50]);

    app(TestScoreService::class)->set($pet, 75);
    expect(testScoreOf($child, $pet))->toBe([75, 75])
        ->and(testScoreOf($child, $pet, '2026-10-06')[0])->toBe(50)
        ->and(PetDailyRoutine::where('pet_id', $pet->id)->where('status', 'done')->count())->toBe(10);

    expect($pet->fresh()->toArray())->not->toHaveKey('test_score_floor');

    app(TestScoreService::class)->set($pet, 40);
    expect(testScoreOf($child, $pet))->toBe([50, 50]); // never lowers the real score

    app(TestScoreService::class)->clear($pet);
    expect($pet->fresh()->test_score_floor)->toBeNull();
});

it('ends the challenge with a certificate', function () {
    [$child, $pet] = testScorePet();
    app(TestScoreService::class)->set($pet, 75);

    Carbon::setTestNow(Carbon::parse('2026-12-28 08:00:00', 'UTC'));
    app(ChallengeCertificateService::class)->processCompletions();

    $row = ChallengeCertificate::where('pet_id', $pet->id)->where('child_user_id', $child->id)->first();
    expect($row->outcome)->toBe(CertificateOutcome::Certificate)->and($row->care_score)->toBe(75);
});

it('refuses a real family and a value out of range', function () {
    [, $pet] = testScorePet(internal: false);
    expect(fn () => app(TestScoreService::class)->set($pet, 75))->toThrow(DomainException::class);
    $pet->family->forceFill(['is_internal' => true])->save();
    expect(fn () => app(TestScoreService::class)->set($pet, 101))->toThrow(DomainException::class)
        ->and($pet->fresh()->test_score_floor)->toBeNull();
});

it('is an admin action on internal pets, and counting the family again removes it', function () {
    $this->actingAs(User::factory()->parent()->create(['is_superadmin' => true, 'email_verified_at' => now()]));
    [, $real] = testScorePet(internal: false);
    [, $pet] = testScorePet();

    Livewire::test(ListPets::class)
        ->assertTableActionHidden('testScore', $real)
        ->callTableAction('testScore', $pet, ['floor' => 75])
        ->assertHasNoTableActionErrors();
    expect($pet->fresh()->test_score_floor)->toBe(75);

    Livewire::test(ListPets::class)->callTableAction('testScore', $pet, ['floor' => null]);
    expect($pet->fresh()->test_score_floor)->toBeNull();

    app(TestScoreService::class)->set($pet, 75);
    Livewire::test(ViewFamily::class, ['record' => $pet->family->getRouteKey()])->callAction('toggleInternal');
    expect($pet->fresh()->test_score_floor)->toBeNull()->and($pet->family->fresh()->is_internal)->toBeFalse();
});
