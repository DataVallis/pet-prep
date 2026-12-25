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
 * a regular check (weighing, ears and teeth). One per pet and chapter, done by a child:
 *
 *  - it opens on day 22 of chapter 2 (week 4) and can be done until the chapter ends;
 *  - the child packs the bag (leash, vaccination booklet, a treat for courage — among things
 *    that don't belong), picks the right time (never within an hour after a meal: refused with
 *    `just_ate` and the minute it is fine) and answers how to keep the dog calm at each step,
 *    then how to calm it at home;
 *  - the first answers count: 1 point for the right bag + 1 per step (6) → 1–3 stars, shown to
 *    the parent and on the chapter-2 card. Wrong answers only teach (the app shows the right
 *    one); nothing here touches needs, illness, Care Score or game over.
 *
 * No clip of its own (the pet's current media is shown), so nothing waits for media. No needles,
 * no pain, no neutering (O2). Fixed keys only — never free text.
 */
class VetCheckupService
{
    public const CHAPTER = 2;

    /** Opens this many days after chapter 2 started (= day 22, week 4). */
    public const OPENS_AFTER_DAYS = 21;

    /** Not right after a meal: this many minutes after the last feeding. */
    public const AFTER_MEAL_MINUTES = 60;

    /** What the child may pack, in the order shown. */
    public const BAG_OPTIONS = ['leash', 'ball', 'booklet', 'blanket', 'treat', 'food_bowl'];

    /** What belongs in the bag. */
    public const BAG = ['leash', 'booklet', 'treat'];

    /**
     * The steps, their options (in the order shown) and the right one. Sources: low-stress
     * handling for vet visits (Fear Free / AAHA–AAFP handling guidelines).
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

    public const MAX_POINTS = 6;

    /**
     * upcoming = opens later; due = can be done now; done; missed = chapter 2 ended without it.
     * Null = no check-up for this pet (not a dog in chapter 2).
     *
     * @return 'upcoming'|'due'|'done'|'missed'|null
     */
    public function status(Pet $pet, ?CarbonInterface $now = null): ?string
    {
        if ($pet->chapterNumber() !== self::CHAPTER || $pet->speciesValue() !== Species::Dog || $pet->chapter_started_at === null) {
            return null;
        }
        if ($this->record($pet) !== null) {
            return 'done';
        }
        $now = CarbonImmutable::instance($now ?? now());
        $end = $pet->chapterEndAt();
        if ($end !== null && $end->lessThanOrEqualTo($now)) {
            return 'missed';
        }

        return $this->opensAt($pet)->greaterThan($now) ? 'upcoming' : 'due';
    }

    public function opensAt(Pet $pet): CarbonImmutable
    {
        return CarbonImmutable::instance($pet->chapter_started_at)->utc()->addDays(self::OPENS_AFTER_DAYS);
    }

    public function record(Pet $pet, ?int $chapter = null): ?PetVetCheckup
    {
        return PetVetCheckup::where('pet_id', $pet->id)->where('chapter', $chapter ?? $pet->chapterNumber())->first();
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
     * @return array{refusal: 'not_due'|'already_done'|'pet_away'|'just_ate'|null, wait_until: string|null, checkup: PetVetCheckup|null}
     */
    public function complete(Pet $pet, User $child, array $packed, array $answers, ?CarbonInterface $now = null): array
    {
        $now = CarbonImmutable::instance($now ?? now());
        $refuse = fn (string $why, ?CarbonImmutable $until = null): array => ['refusal' => $why, 'wait_until' => $until?->toIso8601String(), 'checkup' => null];

        try {
            return DB::transaction(function () use ($pet, $child, $packed, $answers, $now, $refuse): array {
                $pet = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();
                $status = $this->status($pet, $now);
                if ($status === 'done') {
                    return $refuse('already_done');
                }
                if ($status !== 'due') {
                    return $refuse('not_due');
                }
                if ($pet->actionLockReasonFor($child) !== null) {
                    return $refuse('pet_away');
                }
                $until = $this->justAteUntil($pet, $now);
                if ($until !== null) {
                    return $refuse('just_ate', $until);
                }
                $points = self::points($packed, $answers);
                $checkup = PetVetCheckup::create([
                    'pet_id' => $pet->id,
                    'chapter' => $pet->chapterNumber(),
                    'child_user_id' => $child->id,
                    'packed' => array_values(array_intersect(self::BAG_OPTIONS, $packed)),
                    'answers' => array_intersect_key($answers, self::STEPS),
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
     */
    public static function points(array $packed, array $answers): int
    {
        $bag = array_values(array_unique($packed));
        sort($bag);
        $right = self::BAG;
        sort($right);
        $points = $bag === $right ? 1 : 0;
        foreach (self::STEPS as $key => $step) {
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
     *
     * @return array{status: 'upcoming'|'due'|'done'|'missed', opens_at: string, just_ate_until: string|null, stars: int|null, bag_options: list<string>, bag: list<string>, steps: list<array{key: string, options: list<string>, right: string}>}|null
     */
    public function childPayload(Pet $pet, ?CarbonInterface $now = null): ?array
    {
        $status = $this->status($pet, $now);
        if ($status === null) {
            return null;
        }

        return [
            'status' => $status,
            'opens_at' => $this->opensAt($pet)->toIso8601String(),
            'just_ate_until' => $status === 'due' ? $this->justAteUntil($pet, $now)?->toIso8601String() : null,
            'stars' => $this->record($pet)?->stars,
            'bag_options' => self::BAG_OPTIONS,
            // The right answers go to the app: it teaches them after the child's first pick.
            'bag' => self::BAG,
            'steps' => array_map(fn (string $key): array => ['key' => $key] + self::STEPS[$key], array_keys(self::STEPS)),
        ];
    }

    /**
     * The parent's line on the chapter card (ChapterService::summary). Null = none.
     *
     * @return array{status: 'upcoming'|'due'|'done'|'missed', opens_at: string, stars: int|null}|null
     */
    public function parentSummary(Pet $pet, ?CarbonInterface $now = null): ?array
    {
        $status = $this->status($pet, $now);

        return $status === null ? null : [
            'status' => $status,
            'opens_at' => $this->opensAt($pet)->toIso8601String(),
            'stars' => $this->record($pet)?->stars,
        ];
    }
}
