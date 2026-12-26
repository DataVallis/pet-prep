<?php

namespace App\Services;

use App\Enums\PetStatusPeriodKind;
use App\Models\Pet;
use App\Models\PetDailyWalk;
use App\Models\QuietHours;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Daily walk rule (David, 2026-10-03, PRODUCT_SPEC §5/§7).
 *
 * Energy is today's walk: steps of the family-local day / the day's step
 * goal (life stage, M5-R01: exercise minutes × 100 steps). 0 % after the midnight reset means "not walked yet",
 * not neglect, so energy has no hourly neglect clock. Instead, once per pet
 * at the family-local midnight the finished day is closed:
 *
 *  - one `pet_daily_walks` row (steps, goal, achieved) — idempotent;
 *  - steps and energy back to 0 for the new day;
 *  - the finished day ended with energy showing 0 % (no walk at all) → the
 *    dog falls ill at the END of that night's quiet hours (not at midnight):
 *    `pets.walk_illness_due_at`, started by EscalationService through the
 *    normal illness mechanism. Some steps but below the goal → only recorded
 *    as a missed goal. Steps of the fetch game (M5-R12) are not a walk: a
 *    day with only fetch steps still counts as "no walk at all".
 *
 * Never causes illness for the pet's birth day, for a day closed while the
 * pet is frozen (hard stop / illness; the caller passes $allowIllness=false),
 * for a recovery day — a day on which the dog was at the vet at any time
 * (an `illness` status period overlaps it, David 2026-10-29: back from the
 * vet at 19:00, the goal can't be walked any more, so the dog must not fall
 * ill again the next morning) — or when more than one midnight passed since
 * the last close (the finished day is not "yesterday", e.g. after a long
 * scheduler outage), nor once the challenge / chapter is finished (M6-C09). A recovery day is still recorded (steps, goal,
 * achieved) as usual, only without `illness_due_at`.
 *
 * Cats (M5-R06-04, CAT_SPEC Q1 / Q2): no steps, no walk row and never a walk
 * illness — the same midnight resets the play meter (energy) to 0 and
 * WandPlayService::closeDay() remembers a missed play day
 * (`pets.play_missed_on`, for M5-R06-05's scratching).
 *
 * The caller holds the pet's row lock (decay tick, step sync) and saves the
 * pet attributes; the walk row is written here.
 */
class DailyWalkService
{
    /**
     * Upper bound on quiet-window hops when looking for the end of the night
     * (bedtime directly followed by a school window, DST transitions …).
     */
    private const MAX_QUIET_HOPS = 8;

    public function __construct(
        private readonly LifeStageService $lifeStages,
        private readonly WandPlayService $wand,
    ) {}

    /**
     * Close the finished local day if `$now` is on a later local date than
     * the last step reset. Returns true if a day was closed.
     */
    public function closeDayIfNeeded(Pet $pet, CarbonInterface $now, bool $allowIllness): bool
    {
        // Unborn (contract not signed, M1-07b): no days to close yet; birth
        // stamps last_step_reset_at (birth-day grace).
        if ($pet->isUnborn()) {
            return false;
        }

        // Pet without a reset stamp: today is its first step day (birth-day grace).
        if ($pet->last_step_reset_at === null) {
            $pet->last_step_reset_at = $now;

            return false;
        }

        $closedDate = $pet->localDate($pet->last_step_reset_at);
        $today = $pet->localDate($now);
        if ($closedDate === $today) {
            return false;
        }

        // M5-R06-04: a cat's day is its play, not a walk — no walk row, no
        // illness; the meter (energy) goes back to 0 like the dog's.
        if ($pet->isCat()) {
            $this->wand->closeDay($pet, $closedDate, $now);
            $pet->resetDailyStepsIfNewDay($now);

            return true;
        }

        $timezone = $pet->effectiveTimezone();
        $steps = (int) $pet->daily_step_count;
        // Goal of the closed day's life stage (M5-R01; pre-M5 breed goal without stage data).
        $config = $pet->breedConfig();
        $goal = $config !== null ? $this->lifeStages->rulesOn($pet, $closedDate, $config)->stepGoal : 0;
        $birthDay = $closedDate === $pet->localDate($pet->born_at);
        $yesterday = Carbon::parse($today, $timezone)->subDay()->toDateString();
        $noWalk = $pet->displayMetric('energy_level') === 0;
        // M5-R12 (David 2026-12-06): the fetch game covers part of the goal, never the
        // walk itself — a day with only fetch steps is still a day without a walk.
        $fetchSteps = FetchService::stepsOn($pet, $closedDate);
        if (! $noWalk && $fetchSteps > 0) {
            $noWalk = Pet::displayValue(PetActivityService::energyForSteps($steps - $fetchSteps, $goal)) === 0;
        }
        $recoveryDay = $this->wasAtVetOn($pet, $closedDate, $timezone);

        $illnessAt = null;
        if ($allowIllness && ! $birthDay && ! $recoveryDay && $closedDate === $yesterday && $noWalk
            && ! app(ChapterService::class)->careFinished($pet, $now)) { // M6-C09: never ill after the end
            $midnight = Carbon::parse($today, $timezone)->startOfDay()->utc();
            $illnessAt = $this->endOfQuietStretch($pet->quietHours(), $midnight);
        }

        $walk = PetDailyWalk::firstOrCreate(
            ['pet_id' => $pet->id, 'local_date' => $closedDate],
            [
                'steps' => max(0, $steps),
                'goal' => max(0, $goal),
                'achieved' => $goal > 0 && $steps >= $goal,
                'birth_day' => $birthDay,
                'illness_due_at' => $illnessAt,
            ],
        );

        $pet->resetDailyStepsIfNewDay($now);

        // A date that was already closed (a family time zone change to the west
        // repeats it, David 2026-11-08) never schedules a second walk illness.
        if ($illnessAt !== null && $walk->wasRecentlyCreated) {
            $pet->walk_illness_due_at = $illnessAt;

            Log::info('DailyWalkService: no walk yesterday, illness scheduled', [
                'pet_id' => $pet->id,
                'local_date' => $closedDate,
                'illness_due_at' => $illnessAt->toIso8601String(),
            ]);
        }

        return true;
    }

    /**
     * Recovery day (David 2026-10-29): the dog spent some of the family-local
     * day `$localDate` at the vet — an illness status period overlaps it.
     * The period row exists from the start of the illness, so this also holds
     * when the recovery and the midnight close happen in the same tick.
     */
    public function wasAtVetOn(Pet $pet, string $localDate, string $timezone): bool
    {
        $dayStart = Carbon::parse($localDate, $timezone)->startOfDay()->utc();
        $dayEnd = $dayStart->copy()->setTimezone($timezone)->addDay()->startOfDay()->utc();

        return $pet->statusPeriods()
            ->where('kind', PetStatusPeriodKind::Illness->value)
            ->where('started_at', '<', $dayEnd)
            ->where(fn ($q) => $q->whereNull('ended_at')->orWhere('ended_at', '>', $dayStart))
            ->exists();
    }

    /**
     * The first non-quiet instant at or after $from: the end of the quiet
     * stretch that contains $from, or $from itself when it isn't quiet.
     */
    public function endOfQuietStretch(?QuietHours $quietHours, CarbonInterface $from): Carbon
    {
        $at = Carbon::instance($from)->utc();
        if (! $quietHours || ! $quietHours->is_active) {
            return $at;
        }

        for ($hop = 0; $hop < self::MAX_QUIET_HOPS && $quietHours->isQuietNow($at); $hop++) {
            $next = $quietHours->nextBoundaryAfter($at);
            if ($next === null) {
                break;
            }
            $at = Carbon::instance($next)->utc();
        }

        return $at;
    }
}
