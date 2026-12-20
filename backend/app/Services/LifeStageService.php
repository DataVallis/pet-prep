<?php

namespace App\Services;

use App\Enums\LifeStage;
use App\Enums\StageParamKey;
use App\Models\BreedConfig;
use App\Models\BreedStageParam;
use App\Models\Pet;
use App\Services\Results\StageRules;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Age, life stage and stage-dependent care rules of a pet (M5-R01,
 * David 2026-10-05, REALISM_SPEC §2/§7, PRODUCT_SPEC §4/§5).
 *
 * Age: `pets.arrival_age_months` (parent's choice at creation) + one month
 * per program week since birth (contract signature). A "week" is 7 family-local
 * days at the birth's wall-clock time, so DST never moves the birthday hour.
 * Program time excludes payment locks (M3-11b): the dog does not age while
 * it waits for payment (see weeksSinceBirth()).
 * An unborn pet is as old as it arrived.
 *
 * Stage + rules: from `breed_stage_params` (sourced, cached per breed).
 * Rules of a family-local DAY follow the age at the START of that day, so a
 * stage or meal-band change takes effect at the next local midnight after
 * the weekly birthday ("rules switch next day").
 *
 * Resolution of a stage key at age A: the rows of the current stage with
 * `age_from_months` ≤ A (the greatest wins — puppy meal bands 0 / 3 / 6),
 * else the breed-level row (stage `all`). Feed windows belong to the meal
 * band: the windows row with the same (stage, from) as the meals row, else
 * the breed's breed_configs.feed_windows when the count matches, else N
 * derived windows (07:00 … 19:00, 2 h — logged). Step goal = exercise
 * minutes × steps per minute (puppy / young: minutes per month of age,
 * capped at the adult minutes), capped by breed_configs.daily_steps_cap.
 *
 * Without stage data for the breed every rule falls back to the pre-M5
 * breed config (feed_windows, daily_steps_required) and the stage is null.
 *
 * Legacy profile (`pets.arrival_age_months` null — pets created before
 * M5-R01 or without a profile choice; grandfathered PERMANENTLY, David
 * 2026-10-05 — also after their challenge ends): no age, no stage, never a
 * transition, and exactly the pre-M5 rules on every day, whatever the
 * stage data says.
 */
class LifeStageService
{
    public const CACHE_SECONDS = 300;

    /** Derived windows when data is inconsistent (same rule as the seeder). */
    private const DERIVED_FIRST_HOUR = 7;

    private const DERIVED_LAST_HOUR = 19;

    /** Window length (David 2026-10-05: 2 h). */
    private const DERIVED_WINDOW_MINUTES = 120;

    /** @var array<string, list<array<string, mixed>>> */
    private array $memo = [];

    public static function cacheKey(string $breedSlug): string
    {
        return 'breed-stage-params:v1:'.$breedSlug;
    }

    public static function forgetBreed(string $breedSlug): void
    {
        Cache::forget(self::cacheKey($breedSlug));
    }

    /**
     * Rows of one breed as plain arrays (cached).
     *
     * @return list<array{stage: string, from: int, key: string, value: mixed, source_id: string|null, verified: bool, confidence: string}>
     */
    public function paramsFor(string $breedSlug): array
    {
        return $this->memo[$breedSlug] ??= Cache::remember(self::cacheKey($breedSlug), self::CACHE_SECONDS, fn (): array => BreedStageParam::query()
            ->where('breed_slug', $breedSlug)
            ->orderBy('stage')->orderBy('age_from_months')->orderBy('key')
            ->get()
            ->map(fn (BreedStageParam $p): array => [
                'stage' => $p->stage,
                'from' => (int) $p->age_from_months,
                'key' => $p->key,
                'value' => $p->value,
                'source_id' => $p->source_id,
                'verified' => (bool) $p->verified,
                'confidence' => $p->confidence,
            ])->all());
    }

    public function hasStageData(string $breedSlug): bool
    {
        return $this->stageStarts($breedSlug) !== [];
    }

    // ──────────────────────────────────────────────────────────────
    //  Age
    // ──────────────────────────────────────────────────────────────

    /**
     * Dog age in months at an instant (arrival + completed local weeks since
     * birth); null for a legacy-profile pet.
     */
    public function ageMonthsAt(Pet $pet, CarbonInterface $at): ?int
    {
        if ($pet->isLegacyProfile()) {
            return null;
        }

        $arrival = (int) $pet->arrival_age_months;
        if ($pet->born_at === null) {
            return $arrival;
        }

        // O1 (CHAPTERS_SPEC §2.6, David 2026-12-05): the dog stops ageing at the end of its
        // chapter until the next chapter is bought (Pet::ageFreezeAt()).
        $freeze = $pet->ageFreezeAt();
        $t = $freeze !== null && $freeze->lessThan($at) ? $freeze : CarbonImmutable::instance($at);

        // A chapter ≥ 2: the age it had at the purchase + local weeks since the purchase.
        $resumed = $this->resumedAt($pet);
        if ($resumed !== null) {
            $base = (int) $pet->age_resumed_from_months;
            $tz = $pet->effectiveTimezone();
            if ($at->lessThan($resumed)) {
                // The purchase day itself already counts with the chapter's age (M6-C07: chapter 3's
                // time skip to the senior stage takes effect the day it is bought — the rules of a
                // day use the age at local midnight, ageMonthsOn()).
                $local = CarbonImmutable::instance($at)->setTimezone($tz);
                if ($local->toDateString() === $resumed->setTimezone($tz)->toDateString()) {
                    return $base;
                }

                // Before the chapter: the earlier chapter's age, never above the frozen one (for
                // chapter 3 the age before its time skip — `age_before_skip_months`).
                $cap = $pet->age_before_skip_months ?? $base;
                // Chapter 3 (QA #1865): the days of chapter 2 grow from chapter 2's own anchor.
                if ($pet->previous_chapter_started_at !== null && $pet->previous_age_resumed_from_months !== null) {
                    $previous = CarbonImmutable::instance($pet->previous_chapter_started_at)->utc();
                    $previousBase = (int) $pet->previous_age_resumed_from_months;
                    if ($local->greaterThanOrEqualTo($previous)) {
                        return min($cap, $previousBase + $this->localWeeksBetween($previous->setTimezone($tz), $local, $tz));
                    }
                    $cap = min($cap, $previousBase);
                }

                return min($cap, $arrival + $this->weeksSinceBirth($pet, $at));
            }

            return $base + $this->localWeeksBetween($resumed->setTimezone($tz), $t->setTimezone($tz), $tz);
        }

        return $arrival + $this->weeksSinceBirth($pet, $t);
    }

    /** Start of a chapter ≥ 2 whose age continues from `age_resumed_from_months`, else null. */
    private function resumedAt(Pet $pet): ?CarbonImmutable
    {
        if ($pet->chapter_started_at === null || $pet->age_resumed_from_months === null) {
            return null;
        }

        return CarbonImmutable::instance($pet->chapter_started_at)->utc();
    }

    /**
     * Completed local weeks from $start to $t (both in $tz): 7 local days at $start's
     * wall-clock time (same rule as weeksSinceBirth(), without payment locks — a chapter ≥ 2
     * is paid: a refund of the challenge purchase no longer locks a chapter-≥2 pet
     * (ChallengeService::markRefunded), and a chapter refund stops the age instead).
     */
    private function localWeeksBetween(CarbonImmutable $start, CarbonImmutable $t, string $tz): int
    {
        if ($t->lessThanOrEqualTo($start)) {
            return 0;
        }
        $days = (int) CarbonImmutable::parse($start->toDateString(), 'UTC')
            ->diffInDays(CarbonImmutable::parse($t->toDateString(), 'UTC'), false);
        $weeks = intdiv(max(0, $days), 7);
        while ($weeks > 0 && $t->lessThan($this->anniversary($start, $weeks, $tz))) {
            $weeks--;
        }

        return $weeks;
    }

    /**
     * The age the apps SHOW at $at (`age_months` of the profile / state / PetUpdated):
     * the age the dog reaches by the end of its local day, so a weekly "birthday"
     * counts from 00:00 of that date — the same whole-day rule as the first birthday
     * (PetBirthdayService, `birthday.is_today`). Without it the header said
     * "11 months" until the birth's wall-clock hour while the birthday card already
     * said "1 year" (Bafo, 2026-12-18). Payment locks / age freeze are applied by
     * ageMonthsAt() as usual (an open lock stops the clock at its start). The care
     * rules keep ageMonthsOn() (the age at local midnight). Null for a legacy pet.
     */
    public function displayAgeMonthsAt(Pet $pet, CarbonInterface $at): ?int
    {
        $tz = $pet->effectiveTimezone();
        $endOfDay = CarbonImmutable::instance($at)->setTimezone($tz)->endOfDay();

        return $this->ageMonthsAt($pet, $endOfDay);
    }

    /**
     * Dog age at the start (local midnight) of a family-local date — the age
     * the rules of that day use (null for a legacy-profile pet).
     */
    public function ageMonthsOn(Pet $pet, string $localDate): ?int
    {
        return $this->ageMonthsAt($pet, CarbonImmutable::parse($localDate, $pet->effectiveTimezone())->startOfDay());
    }

    /**
     * Completed program weeks since birth: 7 family-local days at the
     * birth's wall-clock time. Payment-lock time does not count (M3-11b,
     * David 2026-10-07): weeks run from the effective birth
     * (Pet::programBirthAt — `born_at` shifted by the lock time before $at)
     * up to Pet::programInstantAt($at) (the lock start while $at is inside a
     * lock), so the dog does not age while locked and the age of an older
     * date never moves because of a later lock. See Pet::programBirthAt()
     * for DST.
     */
    public function weeksSinceBirth(Pet $pet, CarbonInterface $at): int
    {
        if ($pet->born_at === null) {
            return 0;
        }

        $tz = $pet->effectiveTimezone();
        $born = $pet->programBirthAt($at)->setTimezone($tz);
        $t = $pet->programInstantAt($at)->setTimezone($tz);
        if ($t->lessThanOrEqualTo($born)) {
            return 0;
        }

        $days = (int) CarbonImmutable::parse($born->toDateString(), 'UTC')
            ->diffInDays(CarbonImmutable::parse($t->toDateString(), 'UTC'), false);
        $weeks = intdiv(max(0, $days), 7);

        while ($weeks > 0 && $t->lessThan($this->anniversary($born, $weeks, $tz))) {
            $weeks--;
        }

        return $weeks;
    }

    /**
     * The instant the dog completes $weeks weeks: same local wall-clock time,
     * 7 × $weeks local days later (a time in the spring-forward gap resolves
     * after the jump).
     */
    public function anniversary(CarbonImmutable $bornLocal, int $weeks, string $tz): CarbonImmutable
    {
        $date = CarbonImmutable::parse($bornLocal->toDateString(), 'UTC')->addDays(7 * $weeks)->toDateString();

        return CarbonImmutable::createFromFormat('Y-m-d H:i:s', $date.' '.$bornLocal->format('H:i:s'), $tz);
    }

    /**
     * M5-R06-05: the program period of $days family-local days that contains
     * $at — index (0 = from birth), start and end (UTC). Periods are counted
     * on the PROGRAM clock (M3-11b: payment-lock time is not program time):
     * period k starts at the real instant where the program clock reaches
     * the birth's wall-clock time + k × $days local days — i.e. that
     * anniversary shifted by every lock that began before it. A 7-day period
     * = the program week from one weekly birthday to the next (the cat's
     * weekly litter change and grooming, CAT_SPEC Q3 / Q8); a week with a
     * lock inside lasts 7 days + the lock in real time. DST keeps the
     * wall-clock hour (anniversaries are local). A lock still open at $at
     * counts until $at (its real end is not known yet). Null when unborn.
     *
     * $anchor (M5-R18 / R20, QA PR #377): count the periods from that real
     * instant instead of the birth (an existing dog's `care_tasks_since`) —
     * same program clock, same wall-clock rule; index 0 = from the anchor.
     * An anchor at / before the birth is the birth.
     *
     * @return array{index: int, start: CarbonImmutable, end: CarbonImmutable}|null
     */
    public function programPeriodAt(Pet $pet, CarbonInterface $at, int $days = 7, ?CarbonInterface $anchor = null): ?array
    {
        if ($pet->born_at === null) {
            return null;
        }

        $days = max(1, $days);
        $tz = $pet->effectiveTimezone();
        $born = CarbonImmutable::instance($pet->born_at)->setTimezone($tz);
        $atTs = CarbonImmutable::instance($at)->getTimestamp();
        // Where the program clock stands at $at, as an instant on the lock-free timeline.
        $virtual = CarbonImmutable::createFromTimestampUTC($born->getTimestamp() + $pet->programSecondsAt($at))->setTimezone($tz);
        // The first period's start on the lock-free timeline (the birth, or the anchor's program instant).
        $origin = $anchor !== null && $anchor->getTimestamp() > $born->getTimestamp()
            ? CarbonImmutable::createFromTimestampUTC($born->getTimestamp() + $pet->programSecondsAt($anchor))->setTimezone($tz)
            : $born;

        $index = 0;
        if ($virtual->greaterThan($origin)) {
            $elapsed = (int) CarbonImmutable::parse($origin->toDateString(), 'UTC')
                ->diffInDays(CarbonImmutable::parse($virtual->toDateString(), 'UTC'), false);
            $index = intdiv(max(0, $elapsed), $days);
            while ($index > 0 && $virtual->lessThan($this->periodStart($origin, $index * $days, $tz))) {
                $index--;
            }
        }

        $spans = $pet->paymentLockSpans();
        $real = function (CarbonImmutable $anniversary) use ($spans, $atTs): CarbonImmutable {
            $t = $anniversary->getTimestamp();
            foreach ($spans as [$start, $end]) {
                if ($start < $t) {
                    $t += ($end ?? max($atTs, $start)) - $start;
                }
            }

            return CarbonImmutable::createFromTimestampUTC($t);
        };

        return [
            'index' => $index,
            'start' => $real($this->periodStart($origin, $index * $days, $tz)),
            'end' => $real($this->periodStart($origin, ($index + 1) * $days, $tz)),
        ];
    }

    /** $offsetDays family-local days after the (program) birth, at its wall-clock time. */
    private function periodStart(CarbonImmutable $bornLocal, int $offsetDays, string $tz): CarbonImmutable
    {
        $date = CarbonImmutable::parse($bornLocal->toDateString(), 'UTC')->addDays($offsetDays)->toDateString();

        return CarbonImmutable::createFromFormat('Y-m-d H:i:s', $date.' '.$bornLocal->format('H:i:s'), $tz);
    }

    // ──────────────────────────────────────────────────────────────
    //  Stage
    // ──────────────────────────────────────────────────────────────

    /**
     * @return array<string, int> stage value → first month, ascending
     */
    public function stageStarts(string $breedSlug): array
    {
        $starts = [];
        foreach ($this->paramsFor($breedSlug) as $row) {
            if ($row['key'] === StageParamKey::StartsAtMonths->value && LifeStage::tryFrom($row['stage']) !== null && is_int($row['value'])) {
                $starts[$row['stage']] = $row['value'];
            }
        }
        asort($starts);

        return $starts;
    }

    public function stageForAge(string $breedSlug, int $ageMonths): ?LifeStage
    {
        $stage = null;
        foreach ($this->stageStarts($breedSlug) as $value => $from) {
            if ($from <= $ageMonths) {
                $stage = LifeStage::from($value);
            }
        }

        return $stage;
    }

    /**
     * Age in months a dog of this stage arrives with (parent's choice), or
     * null without stage data.
     */
    public function arrivalAgeFor(string $breedSlug, LifeStage $stage): ?int
    {
        foreach ($this->paramsFor($breedSlug) as $row) {
            if ($row['stage'] === $stage->value && $row['key'] === StageParamKey::ArrivalAgeMonths->value && is_int($row['value'])) {
                return $row['value'];
            }
        }

        // No explicit arrival age: the first month of the stage.
        return $this->stageStarts($breedSlug)[$stage->value] ?? null;
    }

    /**
     * Today's stage written onto the pet (attribute only — the caller holds
     * the row lock and saves). Returns the transition [from, to] only when
     * the dog moved FORWARD from a known stage (→ new stage images); null
     * otherwise: no change, first assignment, a backward move (an admin edit
     * of the stage boundaries — the stage follows, no new images), unborn
     * pet, no stage data, legacy profile (never touched).
     *
     * @return array{from: LifeStage, to: LifeStage}|null
     */
    public function syncStage(Pet $pet, CarbonInterface $now): ?array
    {
        if ($pet->isUnborn() || $pet->isLegacyProfile()) {
            return null;
        }

        $stage = $this->rulesOn($pet, $pet->localDate($now))->lifeStage;
        $previous = $pet->life_stage;
        if ($stage === null || $previous === $stage) {
            return null;
        }

        $pet->life_stage = $stage;

        if (! $previous instanceof LifeStage) {
            return null;
        }

        $order = array_flip(array_map(fn (LifeStage $s) => $s->value, LifeStage::ordered()));

        return $order[$stage->value] > $order[$previous->value] ? ['from' => $previous, 'to' => $stage] : null;
    }

    /**
     * The next stage change of a born pet: the stage and the family-local
     * date from which its rules apply. Null for an unborn pet, a senior, a
     * legacy-profile pet or without stage data.
     *
     * @return array{stage: LifeStage, date: string}|null
     */
    public function nextTransition(Pet $pet, CarbonInterface $now): ?array
    {
        if ($pet->born_at === null || $pet->isLegacyProfile()) {
            return null;
        }

        $slug = $pet->breed_type->slug();
        $age = $this->ageMonthsOn($pet, $pet->localDate($now));
        $freeze = $pet->ageFreezeAt();
        $resumed = $this->resumedAt($pet);
        foreach ($this->stageStarts($slug) as $value => $from) {
            if ($from > $age) {
                $tz = $pet->effectiveTimezone();
                if ($resumed !== null) {
                    // A chapter ≥ 2: weeks from the purchase, from the age it had then.
                    $at = $this->anniversary($resumed->setTimezone($tz), $from - (int) $pet->age_resumed_from_months, $tz);
                } else {
                    // Effective birth (M3-11b): all payment-lock time up to now is
                    // skipped — while locked this assumes the clock resumes now.
                    $born = CarbonImmutable::instance($pet->born_at)->utc()
                        ->addSeconds($pet->programSecondsPausedBefore($now))->setTimezone($tz);
                    $at = $this->anniversary($born, $from - (int) $pet->arrival_age_months, $tz);
                }
                // O1: no stage change after the chapter's end until the next chapter is bought.
                if ($freeze !== null && $at->greaterThan($freeze)) {
                    return null;
                }
                // Rules follow the age at local midnight: the day after the
                // birthday (or the day itself when born exactly at midnight).
                $date = $at->equalTo($at->startOfDay()) ? $at->toDateString() : $at->addDay()->toDateString();

                return ['stage' => LifeStage::from($value), 'date' => $date];
            }
        }

        return null;
    }

    // ──────────────────────────────────────────────────────────────
    //  Rules
    // ──────────────────────────────────────────────────────────────

    public function rulesAt(Pet $pet, CarbonInterface $at, ?BreedConfig $config = null): StageRules
    {
        return $this->rulesOn($pet, $pet->localDate($at), $config);
    }

    /**
     * Care rules of a family-local date.
     */
    public function rulesOn(Pet $pet, string $localDate, ?BreedConfig $config = null): StageRules
    {
        $config ??= $pet->breedConfig();
        $slug = $pet->breed_type->slug();
        $age = $this->ageMonthsOn($pet, $localDate);
        // Legacy profile → always the pre-M5 rules (grandfathered).
        $stage = $age !== null ? $this->stageForAge($slug, $age) : null;
        $breedWindows = $this->breedWindows($config);

        if ($stage === null) {
            // Pre-M5 rules (legacy profile or no stage data). The raw breed
            // windows: CareScheduleService validates them (and logs a broken
            // config) as before.
            return new StageRules(
                date: $localDate,
                ageMonths: $age,
                lifeStage: null,
                mealsPerDay: count($breedWindows),
                feedWindows: array_values((array) ($config->feed_windows ?? [])),
                exerciseMinutes: null,
                stepGoal: max(0, (int) ($config->daily_steps_required ?? 0)),
                sleepHours: null,
                provenance: [],
            );
        }

        $params = $this->paramsFor($slug);
        $provenance = [];
        $use = function (?array $row) use (&$provenance): mixed {
            if ($row !== null) {
                $provenance[$row['key']] = ['source_id' => $row['source_id'], 'verified' => $row['verified'], 'confidence' => $row['confidence']];
            }

            return $row['value'] ?? null;
        };

        // The stage itself rests on the stage boundary and the age at
        // arrival: their provenance counts for `data_verified` too.
        $use($this->row($params, $stage->value, 0, StageParamKey::StartsAtMonths));
        $arrivalStage = $this->stageForAge($slug, (int) $pet->arrival_age_months);
        if ($arrivalStage !== null) {
            $use($this->row($params, $arrivalStage->value, 0, StageParamKey::ArrivalAgeMonths));
        }

        // Meals and their windows (same band).
        $mealsRow = $this->band($params, $stage, StageParamKey::MealsPerDay, $age);
        $meals = is_int($mealsRow['value'] ?? null) && $mealsRow['value'] > 0 ? $mealsRow['value'] : null;
        $use($mealsRow);
        $windows = $breedWindows;
        if ($meals !== null) {
            $windowsRow = $this->row($params, $mealsRow['stage'], $mealsRow['from'], StageParamKey::FeedWindows);
            if ($windowsRow !== null && is_array($windowsRow['value']) && count($windowsRow['value']) === $meals) {
                $windows = array_values(array_map(fn (array $w): array => [(string) $w[0], (string) $w[1]], $windowsRow['value']));
                $use($windowsRow);
            } elseif (count($breedWindows) !== $meals) {
                $windows = $this->derivedWindows($meals);
                Log::warning('LifeStageService: no feed windows for the meal count, derived them', ['breed_slug' => $slug, 'meals' => $meals]);
            }
        }

        // Exercise minutes → step goal.
        $perAge = $use($this->band($params, $stage, StageParamKey::ExerciseMinutesPerAgeMonth, $age));
        $stageMinutes = $this->band($params, $stage, StageParamKey::ExerciseMinutesPerDay, $age);
        $adultMinutes = $this->band($params, LifeStage::Adult, StageParamKey::ExerciseMinutesPerDay, PHP_INT_MAX);
        $minutes = null;
        if (is_int($perAge)) {
            $minutes = $perAge * $age;
            $cap = $adultMinutes['value'] ?? $stageMinutes['value'] ?? null;
            if (is_int($cap)) {
                $minutes = min($minutes, $cap);
                $use($cap === ($adultMinutes['value'] ?? null) ? $adultMinutes : $stageMinutes);
            }
        } else {
            $row = $stageMinutes ?? $adultMinutes;
            $minutes = is_int($row['value'] ?? null) ? $row['value'] : null;
            $use($row);
        }

        $stepsPerMinute = $use($this->band($params, $stage, StageParamKey::StepsPerExerciseMinute, $age));
        $goal = $minutes !== null && is_int($stepsPerMinute)
            ? $minutes * $stepsPerMinute
            : max(0, (int) ($config->daily_steps_required ?? 0));
        $cap = $config?->daily_steps_cap;
        if ($cap !== null && (int) $cap > 0) {
            $goal = min($goal, (int) $cap);
        }

        $sleep = $use($this->band($params, $stage, StageParamKey::SleepHours, $age));

        return new StageRules(
            date: $localDate,
            ageMonths: $age,
            lifeStage: $stage,
            mealsPerDay: $meals ?? count($windows),
            feedWindows: $windows,
            exerciseMinutes: $minutes,
            stepGoal: max(0, $goal),
            sleepHours: is_array($sleep) ? [$sleep[0], $sleep[1]] : null,
            provenance: $provenance,
        );
    }

    /**
     * One stage-dependent value of a family-local date (M5-R02 behaviour
     * keys): the row of the dog's stage that day with the greatest
     * `age_from_months` ≤ age (else the breed-level row), with its stage and
     * the age the rules of that day use. Null for a legacy-profile pet, an
     * age without stage data, or a key without a row.
     *
     * @return array{value: mixed, stage: LifeStage, age: int, verified: bool, source_id: string|null}|null
     */
    public function stageValueOn(Pet $pet, string $localDate, StageParamKey $key): ?array
    {
        return $this->stageValueAtAge($pet, $this->ageMonthsOn($pet, $localDate), $key);
    }

    /**
     * The value of $key for this pet's breed at a dog age in months (the
     * stage that age falls in, its sub-band, else the breed row) — e.g. the
     * age a program week starts with (M5-R17). Null for a null age, no stage
     * data or no row.
     *
     * @return array{value: mixed, stage: LifeStage, age: int, verified: bool, source_id: string|null}|null
     */
    public function stageValueAtAge(Pet $pet, ?int $age, StageParamKey $key): ?array
    {
        if ($age === null) {
            return null;
        }

        $slug = $pet->breed_type->slug();
        $stage = $this->stageForAge($slug, $age);
        if ($stage === null) {
            return null;
        }

        $row = $this->band($this->paramsFor($slug), $stage, $key, $age);

        return $row === null ? null : [
            'value' => $row['value'],
            'stage' => $stage,
            'age' => $age,
            'verified' => (bool) $row['verified'],
            'source_id' => $row['source_id'],
        ];
    }

    /**
     * Evenly spread windows (same rule as the seeded ones, David
     * 2026-10-05): first 07:00, last 19:00, 2 hours each (shorter when the
     * spacing is shorter, so windows never overlap).
     *
     * @return list<array{0: string, 1: string}>
     */
    public function derivedWindows(int $meals): array
    {
        if ($meals <= 1) {
            return [['07:00', '09:00']];
        }

        $windows = [];
        $span = (self::DERIVED_LAST_HOUR - self::DERIVED_FIRST_HOUR) * 60;
        $length = min(self::DERIVED_WINDOW_MINUTES, intdiv($span, $meals - 1));
        $hm = fn (int $m): string => sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
        for ($i = 0; $i < $meals; $i++) {
            $start = self::DERIVED_FIRST_HOUR * 60 + intdiv($span * $i, $meals - 1);
            $windows[] = [$hm($start), $hm($start + $length)];
        }

        return $windows;
    }

    /**
     * @param  list<array<string, mixed>>  $params
     * @return array<string, mixed>|null
     */
    private function band(array $params, LifeStage $stage, StageParamKey $key, int $age): ?array
    {
        $best = null;
        foreach ($params as $row) {
            if ($row['key'] === $key->value && $row['stage'] === $stage->value && $row['from'] <= $age
                && ($best === null || $row['from'] > $best['from'])) {
                $best = $row;
            }
        }

        return $best ?? $this->row($params, BreedStageParam::STAGE_ALL, 0, $key);
    }

    /**
     * @param  list<array<string, mixed>>  $params
     * @return array<string, mixed>|null
     */
    private function row(array $params, string $stage, int $from, StageParamKey $key): ?array
    {
        foreach ($params as $row) {
            if ($row['key'] === $key->value && $row['stage'] === $stage && $row['from'] === $from) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    private function breedWindows(?BreedConfig $config): array
    {
        $windows = [];
        foreach ((array) ($config?->feed_windows ?? []) as $w) {
            if (is_array($w) && is_string($w[0] ?? null) && is_string($w[1] ?? null)) {
                $windows[] = [$w[0], $w[1]];
            }
        }

        return $windows !== [] ? $windows : BreedConfig::DEFAULT_FEED_WINDOWS;
    }
}
