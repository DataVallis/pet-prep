<?php

namespace App\Services;

use App\Enums\ActivityType;
use App\Enums\PetStatusPeriodKind;
use App\Enums\RoutineType;
use App\Enums\StepUnit;
use App\Models\ActivityLog;
use App\Models\Pet;
use App\Models\PetCaretaker;
use App\Models\PetContract;
use App\Models\PetDailyStep;
use App\Models\PetStatusPeriod;
use App\Models\User;
use App\Services\Results\Routine;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Care Score, traffic light and progress (M2-06, David 2026-10-04,
 * PRODUCT_SPEC §9/§11), on top of the routine ledger.
 *
 * Pet:   score = done / expected × 100 − 10 per illness, clamped 0–100.
 * Child: "fair share" — every routine of the pet counts 1 / n for each of
 *        the n caretakers who were caring when it opened (from their own
 *        contract, or the birth for grandfathered caretakers);
 *        score = min(100, done_by_child / fair_expected × 100)
 *                − 10 per illness of the pet since the child started,
 *        clamped 0–100. done_by_child = routines that child performed
 *        (activities_log.actor_user_id); a walk counts for a child when the
 *        pet reached its goal AND that child walked ≥ goal / n steps
 *        (Claude's interpretation of "fair share", pending David). The cat's
 *        play routine (M5-R06-04, CAT_SPEC §5.2, David 2026-10-08) counts for
 *        a child when the cat reached its goal AND that child had at least
 *        ⌈goal / n⌉ successful wand sessions that day. One caretaker = the
 *        pet formula. Pending routines (deadline ahead) are not scored yet.
 * Light: RED = game over, phase-3 alarm active NOW (a metric shows 0 % and
 *        its neglect clock ran > 1 h — EscalationService::parentAlarmMetric,
 *        not the stored escalation_level; fix 2026-11-04) or the pet fell ill
 *        today; else YELLOW = more than 2 routines
 *        missed today — of today's date or with a deadline today (per
 *        child: every missed routine they shared — a sibling can't hide
 *        behind the other); else GREEN. Today = the family-local day.
 *        Illnesses count from the first ledger day (and the child's start).
 * Upgrade (M6-U01, FREE_PET_UPGRADE_SPEC §5.1 / §5.4, K1 / K2): for a free pet
 *        upgraded by a purchase (`pets.challenge_started_at`) the Care Score,
 *        the pet score, the illnesses and the 12-week progress count only from
 *        the purchase: a child's challenge start = max(their start, the
 *        purchase) (`challenge_starts`); a daily routine counts when its
 *        deadline is after the purchase, a weekly / monthly period only when it
 *        opens after it (challengeCounts()). History (`starts`, day rows, last 7
 *        days, the fair share) is unchanged — days before the purchase stay
 *        visible, marked `pre_challenge`.
 * Kept score (M6-U03, FREE_PET_UPGRADE_SPEC U7, David 2026-11-15): when the parent
 *        chose at the upgrade to keep the score (`pets.challenge_score_kept`), the
 *        Care Score, the pet score and the illnesses count from each child's own
 *        start (scoreSinceOf() / scoreStartOf()) and no day is `pre_challenge`; only
 *        the 12-week progress (and the certificate's end) still count from the purchase.
 * Test score (M5-12): `pets.test_score_floor` (internal / test families only, TestScoreService)
 *        lifts the overall and final score to at least that value; counts and lights stay real.
 */
class CareScoreService
{
    public const ILLNESS_PENALTY = 10;

    public const CHALLENGE_WEEKS = 12;

    /**
     * Routines of a period longer than a day (weekly / monthly — K1): they count for
     * an upgraded pet only when the period opens after the purchase.
     */
    public const PERIOD_ROUTINES = [
        RoutineType::LitterChange,
        RoutineType::Grooming,
        RoutineType::ToothBrushing,
        RoutineType::FoldCleaning,
        RoutineType::EarCleaning,
        RoutineType::NailTrim,
    ];

    /** Yellow when MORE than this many routines of today were missed. */
    public const YELLOW_AFTER_MISSED = 2;

    public function __construct(private readonly RoutineLedgerService $ledger) {}

    /**
     * Everything the dashboard / report needs for the given pets of one
     * family, in a constant number of queries.
     *
     * @param  Collection<int, Pet>  $pets
     * @param  Collection<int, PetCaretaker>|null  $caretakers
     * @param  Collection<int, PetContract>|null  $contracts
     * @return array<string, mixed>
     */
    public function board(Collection $pets, string $timezone, ?Collection $caretakers = null, ?Collection $contracts = null, ?CarbonInterface $now = null): array
    {
        $now = CarbonImmutable::instance($now ?? now())->utc();
        $ids = $pets->pluck('id');
        $caretakers ??= PetCaretaker::whereIn('pet_id', $ids)->orderBy('id')->get();
        $contracts ??= PetContract::whereIn('pet_id', $ids)->get(['pet_id', 'user_id', 'signed_at']);
        // $timezone = the family zone (default); each pet's day is read in its
        // own effective zone (David 2026-11-09, time zone per pet).
        $today = $now->setTimezone($timezone)->toDateString();
        $zones = [];
        $todays = [];
        $todayStarts = [];
        $todayEnds = [];
        foreach ($pets as $pet) {
            $zone = $pet->effectiveTimezone();
            $zones[$pet->id] = $zone;
            $todays[$pet->id] = $now->setTimezone($zone)->toDateString();
            $todayStarts[$pet->id] = CarbonImmutable::parse($todays[$pet->id], $zone)->startOfDay()->utc();
            $todayEnds[$pet->id] = CarbonImmutable::parse($todays[$pet->id], $zone)->addDay()->startOfDay()->utc();
        }
        $lastToday = $todays === [] ? $today : max(max($todays), $today);

        $born = $pets->filter(fn (Pet $p) => ! $p->isUnborn());
        $from = $born->isEmpty()
            ? $today
            : $born->map(fn (Pet $p) => $this->ledger->ledgerStartDate($p))->min();

        $routines = $this->ledger->routinesFor($born, $from, $lastToday, $now);

        // When each caretaker started: their own contract, or the birth for
        // grandfathered caretakers (no contract required). A deleted child's
        // tombstone (M2-08) keeps its stored started_at and has an end; it is
        // keyed "ended:{row id}" (no user) and only ever counts as a sharer of
        // routines that opened while it was caring.
        $starts = [];
        $ends = [];
        foreach ($pets as $pet) {
            $starts[$pet->id] = [];
            $ends[$pet->id] = [];
            if ($pet->isUnborn()) {
                continue;
            }
            $bornAt = CarbonImmutable::instance($pet->born_at)->utc();
            foreach ($caretakers->where('pet_id', $pet->id) as $c) {
                $key = $c->user_id !== null ? (int) $c->user_id : 'ended:'.$c->id;
                if ($c->started_at !== null) {
                    $start = CarbonImmutable::instance($c->started_at)->utc();
                } elseif ($c->user_id === null) {
                    $start = null; // tombstone without a known start: not a sharer
                } else {
                    $signed = $contracts->first(fn ($k) => (int) $k->pet_id === $pet->id && (int) $k->user_id === (int) $c->user_id);
                    $start = $c->requires_contract
                        ? ($signed?->signed_at !== null ? CarbonImmutable::instance($signed->signed_at)->utc() : null)
                        : $bornAt;
                }
                $starts[$pet->id][$key] = $start !== null && $start->lessThan($bornAt) ? $bornAt : $start;
                $ends[$pet->id][$key] = $c->ended_at !== null ? CarbonImmutable::instance($c->ended_at)->utc() : null;
            }
        }

        // M6-U01: an upgraded free pet's challenge starts at the purchase — per child
        // max(their start, the purchase); a child joining later starts at their contract.
        $challengeStarted = [];
        $challengeStarts = [];
        foreach ($pets as $pet) {
            // Chapters: chapter ≥ 2 counts from its purchase (Pet::challengeClockStart()).
            $started = $pet->challengeClockStart();
            $challengeStarted[$pet->id] = $started;
            $challengeStarts[$pet->id] = [];
            foreach ($starts[$pet->id] as $key => $start) {
                $challengeStarts[$pet->id][$key] = $start !== null && $started !== null && $start->lessThan($started) ? $started : $start;
            }
        }

        // Illnesses count only from the first ledger day on (routines before
        // it aren't scored either); per child additionally from their start.
        $ledgerStart = [];
        foreach ($pets as $pet) {
            $ledgerStart[$pet->id] = CarbonImmutable::parse($this->ledger->ledgerStartDate($pet), $zones[$pet->id])->startOfDay()->utc();
        }
        $illnesses = PetStatusPeriod::whereIn('pet_id', $ids)
            ->where('kind', PetStatusPeriodKind::Illness->value)
            ->orderBy('started_at')
            ->get(['pet_id', 'started_at', 'ended_at'])
            ->filter(fn ($r) => CarbonImmutable::instance($r->started_at)->greaterThanOrEqualTo($ledgerStart[$r->pet_id]))
            ->groupBy('pet_id');

        $steps = [];
        // M5-T12: the child-days whose phone counted wheelchair pushes (report wording only).
        $pushDays = [];
        // M5-T12: walk minutes a parent logged per child-day (report).
        $loggedMinutes = [];
        foreach (PetDailyStep::whereIn('pet_id', $ids)->where('local_date', '>=', $from)->get(['pet_id', 'user_id', 'local_date', 'steps', 'unit', 'manual_minutes']) as $row) {
            $date = substr((string) $row->local_date, 0, 10);
            $steps[$row->pet_id][$row->user_id][$date] = (int) $row->steps;
            if ($row->unit === StepUnit::Pushes) {
                $pushDays[$row->pet_id][$row->user_id][$date] = true;
            }
            if ((int) $row->manual_minutes > 0) {
                $loggedMinutes[$row->pet_id][$row->user_id][$date] = (int) $row->manual_minutes;
            }
        }

        // M5-R06-04: successful cat wand sessions per child and family-local day
        // (fair share of the play routine). No query for a family without cats.
        $plays = [];
        $catIds = $pets->filter(fn (Pet $p) => $p->isCat() && ! $p->isUnborn())->pluck('id');
        if ($catIds->isNotEmpty()) {
            // A day early covers every pet zone; rows are keyed by each pet's local date.
            $fromUtc = CarbonImmutable::parse($from, 'UTC')->subDay();
            foreach (ActivityLog::whereIn('pet_id', $catIds)
                ->where('activity_type', ActivityType::PlayedWand->value)
                ->where('created_at', '>=', $fromUtc)
                ->whereNotNull('actor_user_id')
                ->toBase()
                ->get(['pet_id', 'actor_user_id', 'created_at']) as $row) {
                $date = CarbonImmutable::parse((string) $row->created_at, 'UTC')->setTimezone($zones[(int) $row->pet_id])->toDateString();
                $plays[(int) $row->pet_id][(int) $row->actor_user_id][$date] = ($plays[(int) $row->pet_id][(int) $row->actor_user_id][$date] ?? 0) + 1;
            }
        }

        return [
            'now' => $now,
            'timezone' => $timezone,
            'today' => $today,
            // Today's family-local bounds (UTC): a routine whose deadline
            // falls in (start, end] counts for today's light.
            'today_start' => CarbonImmutable::parse($today, $timezone)->startOfDay()->utc(),
            'today_end' => CarbonImmutable::parse($today, $timezone)->addDay()->startOfDay()->utc(),
            // Per pet (David 2026-11-09): each pet's effective zone and its »today«.
            // Read them through zoneOf() / todayOf() — the keys above are the family default.
            'zones' => $zones,
            'todays' => $todays,
            'today_starts' => $todayStarts,
            'today_ends' => $todayEnds,
            'pets' => $pets->keyBy('id'),
            'routines' => $routines,
            'starts' => $starts,
            // M6-U01: when each child's CHALLENGE started (score, progress, certificate) and
            // the pet's upgrade purchase (null = not upgraded: equal to `starts`).
            'challenge_starts' => $challengeStarts,
            'challenge_started' => $challengeStarted,
            'ends' => $ends,
            'illnesses' => $illnesses->map(fn ($rows) => $rows->map(fn ($r) => CarbonImmutable::instance($r->started_at)->utc())->values()->all())->all(),
            // M6-V01: points won back per illness (VetRecoveryService) — keyed pet → illness start ISO.
            'recoveries' => app(VetRecoveryService::class)->recoveryPoints($ids),
            'steps' => $steps,
            'push_days' => $pushDays,
            'logged_minutes' => $loggedMinutes,
            'plays' => $plays,
        ];
    }

    // ──────────────────────────────────────────────────────────────
    //  Pet
    // ──────────────────────────────────────────────────────────────

    /**
     * @param  array<string, mixed>  $board
     * @return array<string, mixed>
     */
    public function petSummary(array $board, Pet $pet): array
    {
        // K2 (M6-U01): an upgraded pet's score counts from the purchase, like the certificate —
        // unless the parent kept the score (M6-U03): then from the birth, as for any pet.
        $since = self::scoreSinceOf($board, $pet);
        $routines = array_values(array_filter($board['routines'][$pet->id] ?? [], fn (Routine $r) => ! $r->isPending() && self::challengeCounts($r, $since)));
        $done = count(array_filter($routines, fn (Routine $r) => $r->isDone()));
        $expected = count($routines);
        $counted = array_values(array_filter($board['illnesses'][$pet->id] ?? [], fn (CarbonImmutable $at) => $since === null || $at->greaterThanOrEqualTo($since)));
        $illnesses = count($counted);
        $penalty = self::illnessPenalty($board, $pet, $counted, null);

        return [
            'traffic_light' => $this->petLight($board, $pet),
            'care_score' => [
                'score' => $expected > 0 ? self::withTestFloor($pet, $this->clamp($done / $expected * 100 - $penalty)) : null,
                'done' => $done,
                'expected' => $expected,
                'illnesses' => $illnesses,
                // M6-V01: points won back from illnesses (lesson / task / medicine).
                'illness_points_back' => self::ILLNESS_PENALTY * $illnesses - $penalty,
                'since' => $since !== null ? $since->toIso8601String() : $pet->born_at?->toIso8601String(),
            ],
            'today' => $this->dayBlock($board, $pet, null, self::todayOf($board, $pet)),
        ];
    }

    /**
     * @param  array<string, mixed>  $board
     * @return array{color: string, reasons: list<string>}
     */
    public function petLight(array $board, Pet $pet): array
    {
        if ($pet->isUnborn()) {
            return ['color' => 'green', 'reasons' => []];
        }

        $reasons = $this->redReasons($board, $pet);
        if ($reasons !== []) {
            return ['color' => 'red', 'reasons' => $reasons];
        }

        $missed = count(array_filter($this->todayRoutines($board, $pet), fn (Routine $r) => $r->isMissed()));

        return $missed > self::YELLOW_AFTER_MISSED
            ? ['color' => 'yellow', 'reasons' => ['missed_routines']]
            : ['color' => 'green', 'reasons' => []];
    }

    // ──────────────────────────────────────────────────────────────
    //  Child
    // ──────────────────────────────────────────────────────────────

    /**
     * Score, light, today, last 7 days and 12-week progress of one child
     * on their pet (null: not caring for a pet yet).
     *
     * @param  array<string, mixed>  $board
     * @return array<string, mixed>
     */
    public function childSummary(array $board, int $childId, ?Pet $pet): array
    {
        $start = $pet !== null ? ($board['starts'][$pet->id][$childId] ?? null) : null;

        $days = [];
        $today = self::todayOf($board, $pet);
        $todayDate = CarbonImmutable::parse($today, 'UTC');
        for ($i = 6; $i >= 0; $i--) {
            $days[] = $todayDate->subDays($i)->toDateString();
        }

        return [
            'traffic_light' => $this->childLight($board, $childId, $pet),
            'care_score' => $this->childScore($board, $childId, $pet),
            'today' => $pet !== null && $start !== null
                ? $this->dayBlock($board, $pet, $childId, $today)
                : $this->emptyDay($today),
            'last_7_days' => array_map(fn (string $date) => $this->dailyRow($board, $childId, $pet, $date), $days),
            // M3-11: the free plan has no 12-week program → no progress.
            // M6-U01: the week counts from the child's CHALLENGE start (an upgrade: the purchase).
            'progress' => $pet !== null && $pet->isFreePlan() ? null : $this->progress($board, $pet !== null ? self::challengeStartOf($board, $pet, $childId) : null, $pet),
        ];
    }

    /**
     * Care Score of one child. `$fromDate` / `$toDate` (family-local Y-m-d,
     * inclusive) limit the routines and illnesses counted — `$toDate` is the
     * frozen final score of a finished challenge (M2-01d: routines after the
     * local completion date never count).
     *
     * @param  array<string, mixed>  $board
     * @return array<string, mixed>
     */
    public function childScore(array $board, int $childId, ?Pet $pet, ?string $fromDate = null, ?string $toDate = null): array
    {
        // M6-U01: the child's CHALLENGE start (an upgraded pet: never before the purchase).
        // M6-U03: a kept score counts from the child's own start instead.
        $start = $pet !== null ? self::scoreStartOf($board, $pet, $childId) : null;
        if ($pet === null || $start === null) {
            return ['score' => null, 'done' => 0, 'expected' => 0, 'routines' => 0, 'illnesses' => 0, 'since' => null];
        }
        $since = self::scoreSinceOf($board, $pet);

        $fair = 0.0;
        $done = 0;
        $count = 0;
        foreach ($board['routines'][$pet->id] ?? [] as $r) {
            if ($r->isPending() || ($fromDate !== null && $r->localDate < $fromDate)
                || ($toDate !== null && $r->localDate > $toDate)
                || ! self::challengeCounts($r, $since)) {
                continue;
            }
            $n = $this->sharers($board, $pet, $r, $childId);
            if ($n === 0) {
                continue;
            }
            $fair += 1 / $n;
            $count++;
            if ($this->credited($board, $pet, $r, $childId, $n)) {
                $done++;
            }
        }

        $counted = array_values(array_filter(
            $board['illnesses'][$pet->id] ?? [],
            fn (CarbonImmutable $at) => $at->greaterThanOrEqualTo($start)
                && ($fromDate === null || $at->setTimezone(self::zoneOf($board, $pet))->toDateString() >= $fromDate)
                && ($toDate === null || $at->setTimezone(self::zoneOf($board, $pet))->toDateString() <= $toDate),
        ));
        $illnesses = count($counted);
        $penalty = self::illnessPenalty($board, $pet, $counted, $childId);

        $score = $fair > 0 ? $this->clamp(min(100.0, $done / $fair * 100) - $penalty) : null;

        return [
            // The test score covers the overall / final score only, never a report period.
            'score' => $score !== null && $fromDate === null ? self::withTestFloor($pet, $score) : $score,
            'done' => $done,
            // Fair-share expected routines (1 / n per shared routine).
            'expected' => round($fair, 2),
            // Routines of the pet this child shared (not divided).
            'routines' => $count,
            'illnesses' => $illnesses,
            // M6-V01: points won back from illnesses (this child's lesson + shared task / medicine).
            'illness_points_back' => self::ILLNESS_PENALTY * $illnesses - $penalty,
            'since' => $start->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, mixed>  $board
     * @return array{color: string, reasons: list<string>}
     */
    public function childLight(array $board, int $childId, ?Pet $pet): array
    {
        $start = $pet !== null ? ($board['starts'][$pet->id][$childId] ?? null) : null;
        if ($pet === null || $start === null || $pet->isUnborn()) {
            return ['color' => 'green', 'reasons' => []];
        }

        $reasons = $this->redReasons($board, $pet);
        if ($reasons !== []) {
            return ['color' => 'red', 'reasons' => $reasons];
        }

        // Every missed routine the child shared counts against them.
        $missed = 0;
        foreach ($this->todayRoutines($board, $pet) as $r) {
            if ($r->isMissed() && $this->sharers($board, $pet, $r, $childId) > 0) {
                $missed++;
            }
        }

        return $missed > self::YELLOW_AFTER_MISSED
            ? ['color' => 'yellow', 'reasons' => ['missed_routines']]
            : ['color' => 'green', 'reasons' => []];
    }

    /**
     * Routines of one family-local day for a pet; with $childId only those
     * the child shared, plus what that child did.
     *
     * @param  array<string, mixed>  $board
     * @return array<string, mixed>
     */
    public function dayBlock(array $board, Pet $pet, ?int $childId, string $date): array
    {
        $expected = 0;
        $done = 0;
        $byChild = 0;
        $pending = 0;
        $missed = [];
        $routines = $date === self::todayOf($board, $pet) ? $this->todayRoutines($board, $pet) : $this->routinesOn($board, $pet, $date);
        foreach ($routines as $r) {
            $n = $childId !== null ? $this->sharers($board, $pet, $r, $childId) : 1;
            if ($n === 0) {
                continue;
            }
            $expected++;
            if ($r->isDone()) {
                $done++;
                if ($childId !== null && $this->credited($board, $pet, $r, $childId, $n)) {
                    $byChild++;
                }
            } elseif ($r->isPending()) {
                $pending++;
            } else {
                $missed[] = $this->missedItem($board, $r);
            }
        }

        return [
            'date' => $date,
            'expected' => $expected,
            'done' => $done,
            // Of `done`, what this child earned (null on the pet block).
            'done_by_child' => $childId !== null ? (int) $byChild : null,
            'pending' => $pending,
            'missed_count' => count($missed),
            'missed' => $missed,
        ];
    }

    /**
     * One day of a child's history (chart, report).
     *
     * @param  array<string, mixed>  $board
     * @return array<string, mixed>
     */
    public function dailyRow(array $board, int $childId, ?Pet $pet, string $date): array
    {
        $row = [
            'date' => $date,
            'expected' => 0,
            'fair_expected' => 0.0,
            'done' => 0,
            'done_by_child' => 0,
            'missed' => 0,
            'pending' => 0,
            'walk_steps' => $pet !== null ? (int) ($board['steps'][$pet->id][$childId][$date] ?? 0) : 0,
            'walk_goal' => null,
            'walk_done' => null,
            // M5-T12: `pushes` when this child's phone counted wheelchair pushes that day
            // (adapted mode, 1 push = 1 step) — the report says "potiski"; numbers unchanged.
            'walk_unit' => $pet !== null && isset($board['push_days'][$pet->id][$childId][$date])
                ? StepUnit::Pushes->value
                : StepUnit::Steps->value,
            // M5-T12: walk minutes a parent logged for this child that day (part of walk_steps).
            'walk_logged_minutes' => $pet !== null ? (int) ($board['logged_minutes'][$pet->id][$childId][$date] ?? 0) : 0,
            // M6-U01 (§5.5): a day before the purchase that upgraded the free pet — shown in the
            // history (labelled »pred izzivom«), never counted in the Care Score / certificate.
            'pre_challenge' => $pet !== null && self::isPreChallengeDate($board, $pet, $date),
        ];
        // M5-R06-08b: a cat's day carries its wand play (all children together; null
        // while no play routine exists that day) — dogs' rows stay byte-identical.
        if ($pet !== null && $pet->isCat()) {
            $row += ['play_sessions' => null, 'play_goal' => null, 'play_done' => null];
        }
        if ($pet === null || ($board['starts'][$pet->id][$childId] ?? null) === null) {
            return $row;
        }

        $fair = 0.0;
        foreach ($this->routinesOn($board, $pet, $date) as $r) {
            if ($r->type === RoutineType::Walk) {
                $row['walk_goal'] = $r->goal;
                $row['walk_done'] = $r->isDone();
            }
            if ($r->type === RoutineType::Play) {
                $row['play_sessions'] = (int) $r->steps;
                $row['play_goal'] = $r->goal;
                $row['play_done'] = $r->isDone();
            }
            $n = $this->sharers($board, $pet, $r, $childId);
            if ($n === 0) {
                continue;
            }
            $row['expected']++;
            $fair += 1 / $n;
            if ($r->isDone()) {
                $row['done']++;
                if ($this->credited($board, $pet, $r, $childId, $n)) {
                    $row['done_by_child']++;
                }
            } elseif ($r->isPending()) {
                $row['pending']++;
            } else {
                $row['missed']++;
            }
        }
        $row['fair_expected'] = round($fair, 2);

        // One caretaker: steps without a per-child row (before M2-01) are theirs.
        $current = array_filter($board['ends'][$pet->id] ?? [], fn ($end) => $end === null);
        if ($row['walk_steps'] === 0 && count($current) === 1) {
            foreach ($this->routinesOn($board, $pet, $date) as $r) {
                if ($r->type === RoutineType::Walk) {
                    $row['walk_steps'] = (int) $r->steps;
                }
            }
        }

        return $row;
    }

    /**
     * 12-week challenge progress since the child started (contract).
     * Payment-lock time does not count (M3-11b, David 2026-10-07): the
     * days stand still while the pet waits for payment.
     *
     * @param  array<string, mixed>  $board
     * @return array<string, mixed>|null
     */
    public function progress(array $board, ?CarbonImmutable $start, ?Pet $pet = null): ?array
    {
        if ($start === null) {
            return null;
        }

        $now = $board['now'];
        $paused = $pet !== null ? $pet->programSecondsPausedBetween($start, $now) : 0;
        $days = max(0, intdiv($now->getTimestamp() - $start->getTimestamp() - $paused, 86400));

        // Chapters (CHAPTERS_SPEC): 12 weeks in chapter 1, 8 in chapter 2.
        $weeks = $pet?->chapterWeeks() ?? self::CHALLENGE_WEEKS;

        return [
            'started_at' => $start->toIso8601String(),
            'days_elapsed' => $days,
            'week' => min($weeks, intdiv($days, 7) + 1),
            'weeks_total' => $weeks,
            'completed' => $days >= $weeks * 7,
        ];
    }

    /**
     * M6-U01 (QA #978 e): the 12-week progress of ONE child on a challenge pet without the
     * routine ledger (child state): the child's challenge start = their start (stored /
     * contract / birth, never before the birth) but never before an upgrade purchase —
     * the same rule as `challenge_starts` on the board — then progress(). Null for a free
     * pet, an unborn pet or a child who is not (yet) a started caretaker.
     *
     * @return array<string, mixed>|null
     */
    public function progressForChild(Pet $pet, User $child, ?CarbonInterface $now = null): ?array
    {
        if ($pet->isFreePlan() || $pet->isUnborn()) {
            return null;
        }
        $caretaker = PetCaretaker::where('pet_id', $pet->id)->where('user_id', $child->id)->whereNull('ended_at')->first();
        if ($caretaker === null) {
            return null;
        }
        $contracts = PetContract::where('pet_id', $pet->id)->where('user_id', $child->id)->get(['pet_id', 'user_id', 'signed_at']);
        $start = app(ChallengeCertificateService::class)->startOf($pet, $caretaker, $contracts);

        return $this->progress(['now' => CarbonImmutable::instance($now ?? now())->utc()], $start, $pet);
    }

    /**
     * @param  array<string, mixed>  $board
     * @return array<string, mixed>
     */
    public function missedItem(array $board, Routine $r): array
    {
        $zone = $board['zones'][$r->petId] ?? $board['timezone'];

        return [
            'type' => $r->type->value,
            // M5-R02: which mess a missed `clean` was (poop | accident | chewing); null for other types.
            'kind' => $r->eventKind?->value,
            'date' => $r->localDate,
            'opens_at' => $r->opensAt->setTimezone($zone)->toIso8601String(),
            'due_at' => $r->dueAt->setTimezone($zone)->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, mixed>  $board
     * @return list<Routine>
     */
    public function routinesOn(array $board, Pet $pet, string $date): array
    {
        return array_values(array_filter($board['routines'][$pet->id] ?? [], fn (Routine $r) => $r->localDate === $date));
    }

    /**
     * Routines that make up "today" for the light and the today block: those
     * of today's family-local date, plus routines missed with a deadline
     * inside today (e.g. a 21:50 mess due 07:50 this morning). A deadline at
     * exactly midnight (yesterday's water / walk) belongs to yesterday.
     *
     * @param  array<string, mixed>  $board
     * @return list<Routine>
     */
    public function todayRoutines(array $board, Pet $pet): array
    {
        $today = self::todayOf($board, $pet);
        $start = $board['today_starts'][$pet->id] ?? $board['today_start'];
        $end = $board['today_ends'][$pet->id] ?? $board['today_end'];

        return array_values(array_filter(
            $board['routines'][$pet->id] ?? [],
            fn (Routine $r) => $r->localDate === $today
                || ($r->isMissed() && $r->dueAt->greaterThan($start) && $r->dueAt->lessThanOrEqualTo($end)),
        ));
    }

    /**
     * M6-U01: the purchase that upgraded the pet to the challenge (null = not an
     * upgraded pet — every rule below is then exactly as before).
     *
     * @param  array<string, mixed>  $board
     */
    public static function challengeStartedOf(array $board, Pet $pet): ?CarbonImmutable
    {
        if (array_key_exists('challenge_started', $board)) {
            return $board['challenge_started'][$pet->id] ?? null;
        }

        return $pet->challengeClockStart();
    }

    /**
     * When one child's 12-week CHALLENGE started on this pet: their start (contract /
     * birth / stored start), but never before an upgrade purchase (M6-U01).
     *
     * @param  array<string, mixed>  $board
     */
    public static function challengeStartOf(array $board, Pet $pet, int $childId): ?CarbonImmutable
    {
        return $board['challenge_starts'][$pet->id][$childId] ?? ($board['starts'][$pet->id][$childId] ?? null);
    }

    /**
     * M6-U03 (U7, David 2026-11-15): from when the SCORE of an upgraded pet counts — the
     * purchase, or null (= no cut: everything since the birth / the child's start) when the
     * parent chose to keep the score so far (`pets.challenge_score_kept`). The 12-week
     * clock (challengeStartedOf / challengeStartOf) is never affected.
     *
     * @param  array<string, mixed>  $board
     */
    public static function scoreSinceOf(array $board, Pet $pet): ?CarbonImmutable
    {
        // Chapters: a chapter ≥ 2 Care Score always starts at the chapter (CHAPTERS_SPEC §2.5).
        return $pet->challenge_score_kept && $pet->chapterNumber() === 1 ? null : self::challengeStartedOf($board, $pet);
    }

    /**
     * From when one child's Care Score counts: their challenge start, or — with a kept
     * score (M6-U03) — their own start (contract / birth / stored start).
     *
     * @param  array<string, mixed>  $board
     */
    public static function scoreStartOf(array $board, Pet $pet, int $childId): ?CarbonImmutable
    {
        return $pet->challenge_score_kept && $pet->chapterNumber() === 1
            ? ($board['starts'][$pet->id][$childId] ?? null)
            : self::challengeStartOf($board, $pet, $childId);
    }

    /**
     * K1 (M6-U01, David 2026-11-10): does routine $r count for a challenge that
     * started at $since? Daily routines count when their deadline is after the
     * purchase (an already open feed window / mess / today's walk included); a weekly
     * or monthly period only when it opens at or after the purchase (the next period).
     * Always true for a pet that was not upgraded ($since null).
     */
    public static function challengeCounts(Routine $r, ?CarbonImmutable $since): bool
    {
        if ($since === null) {
            return true;
        }

        return in_array($r->type, self::PERIOD_ROUTINES, true)
            ? $r->opensAt->greaterThanOrEqualTo($since)
            : $r->dueAt->greaterThan($since);
    }

    /**
     * A local date of the pet (its own zone) wholly before the upgrade purchase —
     * »pred izzivom« in the history (§5.5). The purchase day itself is a challenge day.
     * Never with a kept score (M6-U03): those days count.
     *
     * @param  array<string, mixed>  $board
     */
    public static function isPreChallengeDate(array $board, Pet $pet, string $date): bool
    {
        $since = self::scoreSinceOf($board, $pet);

        return $since !== null && $date < $since->setTimezone(self::zoneOf($board, $pet))->toDateString();
    }

    /**
     * The pet's effective zone on the board (David 2026-11-09); the family
     * zone for no pet.
     *
     * @param  array<string, mixed>  $board
     */
    public static function zoneOf(array $board, ?Pet $pet): string
    {
        return $pet !== null ? ($board['zones'][$pet->id] ?? $pet->effectiveTimezone()) : $board['timezone'];
    }

    /**
     * The pet's local »today« on the board (its own zone); the family's for no pet.
     *
     * @param  array<string, mixed>  $board
     */
    public static function todayOf(array $board, ?Pet $pet): string
    {
        return $pet !== null
            ? ($board['todays'][$pet->id] ?? $board['now']->setTimezone($pet->effectiveTimezone())->toDateString())
            : $board['today'];
    }

    /**
     * Number of caretakers sharing $r, or 0 when $childId is not one of them
     * (they started caring after the routine opened). A caretaker shares a
     * routine that opened while they were caring — including a deleted
     * child's tombstone (M2-08), so a sibling's deletion never rewrites the
     * remaining children's past fair share; routines opened after the end
     * are shared by the remaining caretakers only.
     *
     * @param  array<string, mixed>  $board
     */
    public function sharers(array $board, Pet $pet, Routine $r, int $childId): int
    {
        $n = 0;
        $member = false;
        foreach ($board['starts'][$pet->id] ?? [] as $id => $start) {
            $end = $board['ends'][$pet->id][$id] ?? null;
            if ($start !== null && $start->lessThanOrEqualTo($r->opensAt)
                && ($end === null || $end->greaterThan($r->opensAt))) {
                $n++;
                $member = $member || $id === $childId;
            }
        }

        return $member ? $n : 0;
    }

    /**
     * Did $childId earn routine $r (shared by $n caretakers)?
     *
     * @param  array<string, mixed>  $board
     */
    public function credited(array $board, Pet $pet, Routine $r, int $childId, int $n): bool
    {
        if (! $r->isDone()) {
            return false;
        }

        if ($r->type !== RoutineType::Walk && $r->type !== RoutineType::Play) {
            return $r->actorUserId === $childId;
        }

        if ($n <= 1) {
            return true;
        }

        if ($r->type === RoutineType::Play) {
            // M5-R06-04: at least ⌈goal / n⌉ of the day's successful sessions are this child's.
            $mine = (int) ($board['plays'][$pet->id][$childId][$r->localDate] ?? 0);

            return $mine >= (int) ceil((int) $r->goal / $n);
        }

        $mine = (int) ($board['steps'][$pet->id][$childId][$r->localDate] ?? 0);

        return $mine * $n >= (int) $r->goal;
    }

    /**
     * @param  array<string, mixed>  $board
     * @return list<string>
     */
    private function redReasons(array $board, Pet $pet): array
    {
        $reasons = [];
        if ($pet->is_game_over) {
            $reasons[] = 'game_over';
        } elseif (EscalationService::parentAlarmMetric($pet, $board['now']) !== null) {
            // The phase-3 condition as it is NOW (a metric shows 0 % > 1 h), never the
            // stored ladder level (fix 2026-11-04: a stale level 3 kept »Nujno«).
            $reasons[] = 'phase3_alarm';
        }

        foreach ($board['illnesses'][$pet->id] ?? [] as $at) {
            if ($at->setTimezone(self::zoneOf($board, $pet))->toDateString() === self::todayOf($board, $pet) && $at->lessThanOrEqualTo($board['now'])) {
                $reasons[] = 'fell_ill_today';
                break;
            }
        }

        return $reasons;
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyDay(string $date): array
    {
        return ['date' => $date, 'expected' => 0, 'done' => 0, 'done_by_child' => 0, 'pending' => 0, 'missed_count' => 0, 'missed' => []];
    }

    /**
     * M6-V01 (VET_RECOVERY_SPEC §1): what the counted illnesses cost — −10 each,
     * minus the points won back by its recovery (task + medicine shared; the
     * lesson for this child, or for the pet score any child). Never below 1 each.
     *
     * @param  array<string, mixed>  $board
     * @param  list<CarbonImmutable>  $illnesses
     */
    public static function illnessPenalty(array $board, Pet $pet, array $illnesses, ?int $childId): int
    {
        $penalty = 0;
        foreach ($illnesses as $at) {
            $r = $board['recoveries'][$pet->id][$at->utc()->toIso8601String()] ?? null;
            $back = 0;
            if ($r !== null) {
                $lesson = $childId === null ? ($r['lesson_any'] ?? $r['lesson_children'] !== []) : in_array($childId, $r['lesson_children'], true);
                $back = $r['shared'] + ($lesson ? VetRecoveryService::POINTS_PER_PART : 0);
            }
            $penalty += max(1, self::ILLNESS_PENALTY - $back);
        }

        return $penalty;
    }

    /** M5-12: a pet of an internal / test family may hold a test score (TestScoreService); null = the real one. */
    private static function withTestFloor(Pet $pet, int $score): int
    {
        return max($score, (int) ($pet->test_score_floor ?? 0));
    }

    private function clamp(float $value): int
    {
        return (int) max(0, min(100, round($value, 0, PHP_ROUND_HALF_UP)));
    }
}
