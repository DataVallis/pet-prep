<?php

namespace App\Services;

use App\Enums\ActivityType;
use App\Enums\Species;
use App\Models\ActivityLog;
use App\Models\Pet;
use App\Models\PetVetCheckup;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * M6-C05 (CHAPTERS_SPEC §3.4): the vet check-up of chapter 2 »Najstnik« — a vaccination and
 * a regular check (weighing, ears and teeth). M6-C07b (§4.2): in chapter 3 »Starost« the older
 * dog goes to a regular check every 14 days (three visits: days 1, 15 and 29 of the chapter) —
 * weighing, joints, ears and teeth, then rest on a soft bed at home; no vaccination, no illness,
 * no medicine (David 2026-12-25: »mirna starost«). Each visit is done by a child:
 *
 *  - a visit opens on its day and can be done until the next one opens (the last one until the
 *    chapter ends); a visit not done by then is missed;
 *  - the child packs the bag (leash, vaccination booklet, a treat for courage — among things
 *    that don't belong), picks the right time (never within an hour after a meal: refused with
 *    `just_ate` and the minute it is fine) and answers how to keep the dog calm at each step,
 *    then how to care for it at home;
 *  - the first answers count: 1 point for the right bag + 1 per step (6) → 1–3 stars, shown to
 *    the parent on the chapter card. Wrong answers only teach (the app shows the right one);
 *    nothing here touches needs, illness, Care Score or game over.
 *
 * No clip of its own (the pet's current media is shown), so nothing waits for media. No needles
 * in chapter 3, no pain, no neutering (O2). Fixed keys only — never free text.
 */
class VetCheckupService
{
    /** Chapters with vet check-ups. */
    public const CHAPTERS = [2, 3];

    /** Kept for chapter 2 callers: its visit opens this many days after the chapter started (day 22). */
    public const OPENS_AFTER_DAYS = 21;

    /** Days after the chapter start each visit opens (visit 1, 2, …). Chapter 3: every 14 days. */
    public const VISIT_DAYS = [2 => [21], 3 => [0, 14, 28]];

    /** Not right after a meal: this many minutes after the last feeding. */
    public const AFTER_MEAL_MINUTES = 60;

    /** What the child may pack, in the order shown. */
    public const BAG_OPTIONS = ['leash', 'ball', 'booklet', 'blanket', 'treat', 'food_bowl'];

    /** What belongs in the bag. */
    public const BAG = ['leash', 'booklet', 'treat'];

    /**
     * Chapter 2: the steps, their options (in the order shown) and the right one. Sources:
     * low-stress handling for vet visits (Fear Free / AAHA–AAFP handling guidelines).
     *
     * @var array<string, array{options: list<string>, right: string}>
     */
    public const STEPS = [
        'waiting' => ['options' => ['let_run', 'sit_close', 'meet_dogs'], 'right' => 'sit_close'],
        'scale' => ['options' => ['push_on', 'skip', 'treat_lure'], 'right' => 'treat_lure'],
        'ears_teeth' => ['options' => ['calm_voice', 'hold_down', 'scold'], 'right' => 'calm_voice'],
        'vaccine' => ['options' => ['look_away', 'stroke_treat', 'leave_room'], 'right' => 'stroke_treat'],
        'home' => ['options' => ['long_run', 'bath', 'rest_water'], 'right' => 'rest_water'],
    ];

    /**
     * Chapter 3 (M6-C07b): the senior check. Sources: AAHA Senior Care Guidelines (check-ups more
     * often for older dogs, joints and mobility, a soft orthopaedic bed and a ramp instead of
     * jumping) and the same low-stress handling as chapter 2.
     *
     * @var array<string, array{options: list<string>, right: string}>
     */
    public const SENIOR_STEPS = [
        'waiting' => ['options' => ['let_run', 'sit_close', 'meet_dogs'], 'right' => 'sit_close'],
        'senior_scale' => ['options' => ['jump_up', 'lift_gently', 'skip'], 'right' => 'lift_gently'],
        'joints' => ['options' => ['calm_voice', 'pull_legs', 'scold'], 'right' => 'calm_voice'],
        'ears_teeth' => ['options' => ['calm_voice', 'hold_down', 'scold'], 'right' => 'calm_voice'],
        'senior_home' => ['options' => ['long_run', 'soft_bed', 'stairs_play'], 'right' => 'soft_bed'],
    ];

    public const MAX_POINTS = 6;

    /** @return array<string, array{options: list<string>, right: string}> */
    public static function stepsFor(int $chapter): array
    {
        return $chapter === 3 ? self::SENIOR_STEPS : self::STEPS;
    }

    /** Every step key a request may carry (chapter 2 and 3), with its options. @return array<string, list<string>> */
    public static function allStepOptions(): array
    {
        $all = [];
        foreach ([self::STEPS, self::SENIOR_STEPS] as $steps) {
            foreach ($steps as $key => $step) {
                $all[$key] = array_values(array_unique([...($all[$key] ?? []), ...$step['options']]));
            }
        }

        return $all;
    }

    /** The pet has vet check-ups in its current chapter (a started dog in chapter 2 or 3). */
    private function applies(Pet $pet): bool
    {
        return in_array($pet->chapterNumber(), self::CHAPTERS, true) && $pet->speciesValue() === Species::Dog && $pet->chapter_started_at !== null
            && $pet->chapter_revoked_at === null; // a refunded chapter ends at once
    }

    /** The visit that is open at $now (1-based; 0 = none opened yet). */
    public function currentVisit(Pet $pet, ?CarbonInterface $now = null): int
    {
        $now = CarbonImmutable::instance($now ?? now());
        $visit = 0;
        foreach (array_keys(self::VISIT_DAYS[$pet->chapterNumber()] ?? []) as $i) {
            if ($this->visitOpensAt($pet, $i + 1)->lessThanOrEqualTo($now)) {
                $visit = $i + 1;
            }
        }

        return $visit;
    }

    public function visitsTotal(Pet $pet): int
    {
        return count(self::VISIT_DAYS[$pet->chapterNumber()] ?? []);
    }

    public function visitOpensAt(Pet $pet, int $visit): CarbonImmutable
    {
        $days = self::VISIT_DAYS[$pet->chapterNumber()][$visit - 1] ?? self::OPENS_AFTER_DAYS;

        return CarbonImmutable::instance($pet->chapter_started_at)->utc()->addDays($days);
    }

    /**
     * upcoming = the next visit opens later; due = a visit can be done now; done = every visit is
     * done; missed = the chapter ended with the last open visit not done. Null = no check-up for
     * this pet (not a dog in chapter 2 or 3).
     *
     * @return 'upcoming'|'due'|'done'|'missed'|null
     */
    public function status(Pet $pet, ?CarbonInterface $now = null): ?string
    {
        if (! $this->applies($pet)) {
            return null;
        }
        $now = CarbonImmutable::instance($now ?? now());
        $current = $this->currentVisit($pet, $now);
        $total = $this->visitsTotal($pet);
        if ($current > 0 && $this->record($pet, null, $current) === null) {
            $end = $pet->chapterEndAt();

            return $end !== null && $end->lessThanOrEqualTo($now) ? 'missed' : 'due';
        }
        if ($current >= $total) {
            return 'done';
        }
        $end = $pet->chapterEndAt();

        return $end !== null && $end->lessThanOrEqualTo($now) ? 'missed' : 'upcoming';
    }

    /** When the open visit opened, or the next one opens (upcoming). */
    public function opensAt(Pet $pet, ?CarbonInterface $now = null): CarbonImmutable
    {
        $current = $this->currentVisit($pet, $now);
        $visit = $current > 0 && ($this->record($pet, null, $current) === null || $current >= $this->visitsTotal($pet))
            ? $current
            : min($current + 1, max(1, $this->visitsTotal($pet)));

        return $this->visitOpensAt($pet, $visit);
    }

    public function record(Pet $pet, ?int $chapter = null, int $visit = 1): ?PetVetCheckup
    {
        return PetVetCheckup::where('pet_id', $pet->id)->where('chapter', $chapter ?? $pet->chapterNumber())->where('visit', $visit)->first();
    }

    /** The newest done visit of the current chapter. */
    private function latest(Pet $pet): ?PetVetCheckup
    {
        return PetVetCheckup::where('pet_id', $pet->id)->where('chapter', $pet->chapterNumber())->orderByDesc('visit')->first();
    }

    /** Until when the dog has just eaten (null = fine now). */
    public function justAteUntil(Pet $pet, ?CarbonInterface $now = null): ?CarbonImmutable
    {
        $now = CarbonImmutable::instance($now ?? now());
        $last = ActivityLog::where('pet_id', $pet->id)
            ->whereIn('activity_type', [ActivityType::FedPet, ActivityType::ParentFedPet])
            ->where('created_at', '>', $now->subMinutes(self::AFTER_MEAL_MINUTES))
            ->max('created_at');
        if ($last === null) {
            return null;
        }
        $until = CarbonImmutable::parse($last, 'UTC')->addMinutes(self::AFTER_MEAL_MINUTES);

        return $until->greaterThan($now) ? $until->utc() : null;
    }

    /**
     * The child's visit. Returns the refusal, or the saved check-up.
     *
     * @param  list<string>  $packed
     * @param  array<string, string>  $answers  step => option
     * @return array{refusal: 'not_due'|'already_done'|'pet_away'|'just_ate'|'wrong_steps'|null, wait_until: string|null, checkup: PetVetCheckup|null}
     */
    public function complete(Pet $pet, User $child, array $packed, array $answers, ?CarbonInterface $now = null): array
    {
        $now = CarbonImmutable::instance($now ?? now());
        $refuse = fn (string $why, ?CarbonImmutable $until = null): array => ['refusal' => $why, 'wait_until' => $until?->toIso8601String(), 'checkup' => null];

        try {
            return DB::transaction(function () use ($pet, $child, $packed, $answers, $now, $refuse): array {
                $pet = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();
                $status = $this->status($pet, $now);
                if ($status === 'done' || $status === 'upcoming') {
                    // The open visit is done (the next one, if any, opens later).
                    return $refuse($this->currentVisit($pet, $now) > 0 ? 'already_done' : 'not_due');
                }
                if ($status !== 'due') {
                    return $refuse('not_due');
                }
                $steps = self::stepsFor($pet->chapterNumber());
                if (array_diff(array_keys($steps), array_keys($answers)) !== [] || array_diff(array_keys($answers), array_keys($steps)) !== []) {
                    return $refuse('wrong_steps'); // an app that answered another chapter's steps
                }
                if ($pet->actionLockReasonFor($child) !== null) {
                    return $refuse('pet_away');
                }
                $until = $this->justAteUntil($pet, $now);
                if ($until !== null) {
                    return $refuse('just_ate', $until);
                }
                $points = self::points($packed, $answers, $steps);
                $checkup = PetVetCheckup::create([
                    'pet_id' => $pet->id,
                    'chapter' => $pet->chapterNumber(),
                    'visit' => $this->currentVisit($pet, $now),
                    'child_user_id' => $child->id,
                    'packed' => array_values(array_intersect(self::BAG_OPTIONS, $packed)),
                    'answers' => array_intersect_key($answers, $steps),
                    'points' => $points,
                    'stars' => self::stars($points),
                    'completed_at' => $now,
                ]);

                return ['refusal' => null, 'wait_until' => null, 'checkup' => $checkup];
            });
        } catch (UniqueConstraintViolationException) {
            return $refuse('already_done'); // a second device in the same instant
        }
    }

    /**
     * @param  list<string>  $packed
     * @param  array<string, string>  $answers
     * @param  array<string, array{options: list<string>, right: string}>|null  $steps  null = chapter 2
     */
    public static function points(array $packed, array $answers, ?array $steps = null): int
    {
        $bag = array_values(array_unique($packed));
        sort($bag);
        $right = self::BAG;
        sort($right);
        $points = $bag === $right ? 1 : 0;
        foreach ($steps ?? self::STEPS as $key => $step) {
            $points += ($answers[$key] ?? null) === $step['right'] ? 1 : 0;
        }

        return $points;
    }

    public static function stars(int $points): int
    {
        return match (true) {
            $points >= self::MAX_POINTS => 3,
            $points >= 4 => 2,
            default => 1,
        };
    }

    /**
     * The child's card (GET /api/child/pet/vet-checkup). Null = no check-up for this pet.
     * `chapter` 2 = teen check with vaccination, 3 = senior check (M6-C07b); `visit` / `visits_total`
     * = which visit is open (or next) of how many.
     *
     * @return array{status: 'upcoming'|'due'|'done'|'missed', chapter: int, visit: int, visits_total: int, opens_at: string, just_ate_until: string|null, stars: int|null, bag_options: list<string>, bag: list<string>, steps: list<array{key: string, options: list<string>, right: string}>}|null
     */
    public function childPayload(Pet $pet, ?CarbonInterface $now = null): ?array
    {
        $status = $this->status($pet, $now);
        if ($status === null) {
            return null;
        }
        $steps = self::stepsFor($pet->chapterNumber());

        return [
            'status' => $status,
            'chapter' => $pet->chapterNumber(),
            'visit' => $this->visitNumber($pet, $now),
            'visits_total' => $this->visitsTotal($pet),
            'opens_at' => $this->opensAt($pet, $now)->toIso8601String(),
            'just_ate_until' => $status === 'due' ? $this->justAteUntil($pet, $now)?->toIso8601String() : null,
            'stars' => $this->latest($pet)?->stars,
            'bag_options' => self::BAG_OPTIONS,
            // The right answers go to the app: it teaches them after the child's first pick.
            'bag' => self::BAG,
            'steps' => array_map(fn (string $key): array => ['key' => $key] + $steps[$key], array_keys($steps)),
        ];
    }

    /** The visit the card is about: the open one, else the next one, else the last one. */
    private function visitNumber(Pet $pet, ?CarbonInterface $now): int
    {
        $current = $this->currentVisit($pet, $now);
        if ($current === 0) {
            return 1;
        }

        return $this->record($pet, null, $current) !== null && $current < $this->visitsTotal($pet) ? $current + 1 : $current;
    }

    /**
     * The parent's line on the chapter card (ChapterService::summary). Null = none.
     * `stars` = the newest done visit; `visits_done` of `visits_total` (chapter 3: three visits).
     *
     * @return array{status: 'upcoming'|'due'|'done'|'missed', opens_at: string, stars: int|null, visits_done: int, visits_total: int}|null
     */
    public function parentSummary(Pet $pet, ?CarbonInterface $now = null): ?array
    {
        $status = $this->status($pet, $now);

        return $status === null ? null : [
            'status' => $status,
            'opens_at' => $this->opensAt($pet, $now)->toIso8601String(),
            'stars' => $this->latest($pet)?->stars,
            'visits_done' => PetVetCheckup::where('pet_id', $pet->id)->where('chapter', $pet->chapterNumber())->count(),
            'visits_total' => $this->visitsTotal($pet),
        ];
    }
}
