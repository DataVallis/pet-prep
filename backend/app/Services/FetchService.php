<?php

namespace App\Services;

use App\Enums\PlayKind;
use App\Enums\PlayStatus;
use App\Models\Pet;
use App\Models\PetDailyStep;
use App\Models\PetPlayEvent;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Fetch game (M5-R12, David 2026-12-06 — "learn, then up to 40 %",
 * GAMES_SPEC §4.5, PRODUCT_SPEC §5).
 *
 * The ball game is how the dog learns to fetch. Dogs only — a cat never
 * fetches (it has no ball game, PlayService::kindsFor()).
 *
 * - Learning: each of the first `fetch.learn_rounds_per_day` finished ball
 *   rounds of the pet-local day adds `fetch.learn_per_round` points to
 *   `pets.fetch_progress` (0–100). 100 = learned (~4 days at 3 × 10 %).
 *   Nothing decays it.
 * - Once learned, a finished ball round adds `fetch.steps_share_per_round`
 *   of today's step goal to the child's walk (pet_daily_steps.steps +
 *   manual_steps + fetch_steps), at most `fetch.steps_max_share` of the goal
 *   per pet-local day and at most one counted round per
 *   `fetch.steps_gap_minutes`. The round that reaches 100 % does not count yet.
 * - It never replaces the walk itself: the walk illness of a day looks at
 *   the steps WITHOUT the fetch steps (DailyWalkService).
 *
 * Callers hold the pet's row lock; `fetch_progress` is set on $pet and saved
 * by the caller, the event's fetch columns are saved here.
 */
class FetchService
{
    public const LEARNED = 100;

    public function __construct(
        private readonly LifeStageService $lifeStages,
    ) {}

    public function appliesTo(Pet $pet): bool
    {
        return ! $pet->isCat();
    }

    public static function isLearned(Pet $pet): bool
    {
        return (int) $pet->fetch_progress >= self::LEARNED;
    }

    /**
     * What a finished ball round did. `steps` > 0 → the caller adds them to
     * the child's walk of today (PetActivityService::play).
     *
     * @return array{learned_round: bool, progress: int, learned: bool, steps: int}
     */
    public function recordRound(Pet $pet, PetPlayEvent $event, CarbonInterface $now): array
    {
        $today = $pet->localDate($now);
        $learnedBefore = self::isLearned($pet);
        $learnedRound = false;
        $steps = 0;

        if (! $learnedBefore) {
            if ($this->learnRoundsLeft($pet, $today) > 0) {
                $learnedRound = true;
                $pet->fetch_progress = min(self::LEARNED, (int) $pet->fetch_progress + max(0, (int) config('fetch.learn_per_round', 10)));
            }
        } else {
            $steps = $this->creditFor($pet, $today, $now);
        }

        $event->forceFill(['fetch_learned' => $learnedRound, 'fetch_steps' => $steps])->save();

        return [
            'learned_round' => $learnedRound,
            'progress' => (int) $pet->fetch_progress,
            'learned' => self::isLearned($pet),
            'steps' => $steps,
        ];
    }

    /** Learning rounds the pet-local day `$today` still has (0 once learned). */
    public function learnRoundsLeft(Pet $pet, string $today): int
    {
        if (self::isLearned($pet)) {
            return 0;
        }
        $done = PetPlayEvent::where('pet_id', $pet->id)
            ->where('kind', PlayKind::Play->value)
            ->where('local_date', $today)
            ->where('fetch_learned', true)
            ->count();

        return max(0, (int) config('fetch.learn_rounds_per_day', 3) - $done);
    }

    /** Steps a ball round would add now (learned dog): share of the goal, cap and gap applied. */
    public function creditFor(Pet $pet, string $today, CarbonInterface $now): int
    {
        $goal = $this->goalOn($pet, $today);
        if ($goal <= 0 || $this->nextStepsAt($pet, $now) !== null) {
            return 0;
        }

        $perRound = (int) round($goal * (float) config('fetch.steps_share_per_round', 0.10));
        $left = $this->maxStepsFor($goal) - self::stepsOn($pet, $today);

        return max(0, min($perRound, $left));
    }

    /** The most fetch steps one pet-local day can have for a goal. */
    public function maxStepsFor(int $goal): int
    {
        return max(0, (int) floor($goal * (float) config('fetch.steps_max_share', 0.40)));
    }

    /** Fetch steps already on the pet's day `$localDate` (all children). */
    public static function stepsOn(Pet $pet, string $localDate): int
    {
        return (int) PetDailyStep::where('pet_id', $pet->id)->where('local_date', $localDate)->sum('fetch_steps');
    }

    /**
     * While the last counted round is less than `fetch.steps_gap_minutes`
     * ago: when the next one counts; else null.
     */
    public function nextStepsAt(Pet $pet, CarbonInterface $now): ?CarbonImmutable
    {
        $last = PetPlayEvent::where('pet_id', $pet->id)
            ->where('kind', PlayKind::Play->value)
            ->where('status', PlayStatus::Done->value)
            ->where('fetch_steps', '>', 0)
            ->max('completed_at');
        if ($last === null) {
            return null;
        }

        $next = CarbonImmutable::parse($last, 'UTC')->addMinutes(max(0, (int) config('fetch.steps_gap_minutes', 10)));

        return $next->greaterThan($now) ? $next : null;
    }

    /**
     * The `fetch` object of the play payload (dogs only).
     *
     * @return array{progress: int, learned: bool, learn_rounds_left: int, steps_today: int, steps_max: int, next_steps_at: CarbonImmutable|null}
     */
    public function state(Pet $pet, CarbonInterface $now): array
    {
        $today = $pet->localDate($now);
        $learned = self::isLearned($pet);

        return [
            'progress' => min(self::LEARNED, max(0, (int) $pet->fetch_progress)),
            'learned' => $learned,
            'learn_rounds_left' => $this->learnRoundsLeft($pet, $today),
            'steps_today' => $learned ? self::stepsOn($pet, $today) : 0,
            'steps_max' => $learned ? $this->maxStepsFor($this->goalOn($pet, $today)) : 0,
            'next_steps_at' => $learned ? $this->nextStepsAt($pet, $now) : null,
        ];
    }

    private function goalOn(Pet $pet, string $localDate): int
    {
        $config = $pet->breedConfig();

        return $config === null ? 0 : $this->lifeStages->rulesOn($pet, $localDate, $config)->stepGoal;
    }
}
