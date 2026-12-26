<?php

namespace App\Services;

use App\Enums\ActivityType;
use App\Enums\AppFeature;
use App\Enums\MediaDisplay;
use App\Enums\PetStatusPeriodKind;
use App\Enums\RoutineType;
use App\Enums\TrainingCommand;
use App\Models\ActivityLog;
use App\Models\ChallengeCertificate;
use App\Models\Family;
use App\Models\Pet;
use App\Models\PetCaretaker;
use App\Models\PetContract;
use App\Models\PetDailyStep;
use App\Models\PetStatusPeriod;
use App\Models\QuietHours;
use App\Models\User;
use App\Services\Media\PetMediaService;
use App\Services\Media\PreparationPayload;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Parent dashboard data for a whole family (M2-01, ADR-012).
 *
 * Per-child stats are computed on read from `activities_log.actor_user_id`
 * and `pet_daily_steps` — every action on a shared pet counts for the child
 * who did it. Routines, Care Score, traffic light and 12-week progress per
 * child and per pet (M2-06, David 2026-10-04) come from CareScoreService on
 * top of the routine ledger (RoutineLedgerService).
 */
class FamilyDashboardService
{
    public const STATS_DAYS = 7;

    /** Timeline items per pet in the dashboard. */
    public const TIMELINE_ITEMS = 20;

    /** M3-11 (PAYMENTS_SPEC): a free-plan pet's parent history covers this many family-local days. */
    public const FREE_HISTORY_DAYS = 7;

    /**
     * Start (UTC) of the history a parent may see for a free-plan pet: the
     * family-local start of the day FREE_HISTORY_DAYS − 1 days ago (today
     * included) — the same window as the 7-day stats.
     */
    public static function historyStart(Pet $pet): Carbon
    {
        return Carbon::now($pet->effectiveTimezone())->startOfDay()->subDays(self::FREE_HISTORY_DAYS - 1)->utc();
    }

    /**
     * Free-plan rows of $free pets only from each pet's own history start.
     *
     * @param  Collection<int, Pet>  $free
     */
    private function sinceHistoryStart(mixed $query, Collection $free): void
    {
        foreach ($free as $pet) {
            $query->orWhere(fn ($w) => $w->where('pet_id', $pet->id)->where('created_at', '>=', self::historyStart($pet)));
        }
    }

    public function __construct(
        private readonly CareScoreService $scores,
        private readonly PetMediaService $media,
        private readonly PlayService $play,
        private readonly ChallengeCertificateService $certificates,
        private readonly SocialisationService $socialisation,
        private readonly CareTaskService $careTasks,
        private readonly AppSettingsService $settings,
        private readonly StoryService $stories,
    ) {}

    private const CHILD_ACTIONS = [
        ActivityType::FedPet,
        ActivityType::WateredPet,
        ActivityType::CleanedPoop,
        ActivityType::WalkedPet,
        ActivityType::TookOutPet,
        ActivityType::ResolvedChewing,
    ];

    /**
     * The pet the legacy single-pet dashboard fields describe (old app
     * builds): the family's oldest active pet, else its latest game-over pet.
     */
    public function legacyPet(Family $family): ?Pet
    {
        return Pet::where('family_id', $family->id)->where('is_active', true)->orderBy('id')->first()
            ?? Pet::where('family_id', $family->id)->where('is_game_over', true)->orderByDesc('id')->first();
    }

    /**
     * The pet a parent's request targets: `pet_id` when given (must belong
     * to the family, else null → 404), otherwise the legacy pet.
     */
    public function targetPet(Family $family, mixed $petId): ?Pet
    {
        if ($petId === null || $petId === '') {
            return $this->legacyPet($family);
        }

        // Callers validate (422); arrays or objects never reach ctype_digit.
        if (! is_scalar($petId) || ! ctype_digit((string) $petId)) {
            return null;
        }

        return Pet::where('family_id', $family->id)->find((int) $petId);
    }

    /**
     * @return array<string, mixed>
     */
    public function family(Family $family, User $viewer): array
    {
        // The family zone = the default for pets without their own (David 2026-11-09);
        // every per-pet date below reads the pet's effective zone.
        $tz = $family->timezone;
        $pets = Pet::where('family_id', $family->id)->orderBy('id')->with(['media', 'paymentLockPeriods'])->get()
            ->each(fn (Pet $p) => $p->setRelation('family', $family));
        $caretakers = PetCaretaker::whereIn('pet_id', $pets->pluck('id'))->orderBy('id')->get();
        $contracts = PetContract::whereIn('pet_id', $pets->pluck('id'))->get(['pet_id', 'user_id', 'signed_at']);
        $children = $family->children()->get(['users.id', 'users.name', 'users.birth_year', 'users.adapted_mode', 'users.media_display', 'users.easy_gestures', 'users.game_feedback', DB::raw('(users.password IS NULL) AS pin_only')]);
        // Signed-in devices per child (M2-02) = Sanctum tokens.
        $devices = PersonalAccessToken::query()
            ->where('tokenable_type', User::class)
            ->whereIn('tokenable_id', $children->pluck('id'))
            ->selectRaw('tokenable_id, count(*) as n')
            ->groupBy('tokenable_id')
            ->pluck('n', 'tokenable_id');
        $parents = $family->parents()->get(['users.id', 'users.name']);

        // Routines, Care Score, traffic light (M2-06): one board for the family.
        $board = $this->scores->board($pets, $tz, $caretakers, $contracts);
        // M5-T12: a parent can act too (a logged walk) — the timeline names this family's parents as well.
        $timelines = $this->timelines($pets, $children->pluck('name', 'id')->all() + $parents->pluck('name', 'id')->all());
        // M5-R05: today's ball games / cuddles per pet (all children, one query).
        $playToday = $this->play->todayCounts($pets);
        // M6-N01: the cost counter's admin switch.
        $showCosts = $this->settings->appFeatureEnabled(AppFeature::CostCounter, $family);
        // M2-01d: finished challenges (certificate / report rows) of the family, one query.
        $certificates = ChallengeCertificate::where('family_id', $family->id)->get()
            ->each(fn (ChallengeCertificate $c) => $c->setRelation('child', $children->firstWhere('id', $c->child_user_id))
                ->setRelation('pet', $pets->firstWhere('id', $c->pet_id)));

        // Last 7 local days of each pet, in that pet's own zone (David 2026-11-09).
        $statsFrom = $pets->mapWithKeys(fn (Pet $p) => [$p->id => now()->setTimezone($p->effectiveTimezone())->startOfDay()->subDays(self::STATS_DAYS - 1)])->all();

        $actionCounts = $pets->isEmpty() ? collect() : ActivityLog::query()
            ->whereIn('actor_user_id', $children->pluck('id'))
            ->where(function ($q) use ($statsFrom): void {
                foreach ($statsFrom as $petId => $from) {
                    $q->orWhere(fn ($w) => $w->where('pet_id', $petId)->where('created_at', '>=', $from->copy()->utc()));
                }
            })
            ->selectRaw('actor_user_id, activity_type, count(*) as n')
            ->groupBy('actor_user_id', 'activity_type')
            ->get()
            ->groupBy('actor_user_id');

        $steps = $pets->isEmpty() ? collect() : PetDailyStep::query()
            ->whereIn('user_id', $children->pluck('id'))
            ->where(function ($q) use ($statsFrom): void {
                foreach ($statsFrom as $petId => $from) {
                    $q->orWhere(fn ($w) => $w->where('pet_id', $petId)->where('local_date', '>=', $from->toDateString()));
                }
            })
            ->selectRaw('user_id, sum(steps) as total, count(*) filter (where steps > 0) as days')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        // David 2026-11-16: the family's quiet hours once for all pets that follow them (QA #1259 m6).
        $familyQuiet = QuietHours::where('family_id', $family->id)->first() ?? QuietHours::defaultFor($family);

        return [
            'id' => $family->id,
            'timezone' => $tz,
            'parents' => $parents->map(fn (User $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'is_me' => $p->id === $viewer->id,
            ])->values()->all(),
            'children' => $children->map(function (User $child) use ($caretakers, $pets, $actionCounts, $steps, $contracts, $devices, $board, $certificates) {
                // Same order as User::currentPet(): active, else the pet the child joined last.
                $joined = $caretakers->where('user_id', $child->id)->pluck('id', 'pet_id');
                $current = $pets->whereIn('id', $joined->keys())->sortByDesc(fn (Pet $p) => [(int) $p->is_active, $joined[$p->id]])->first();
                $counts = $this->countsByType($actionCounts->get($child->id, collect()));
                $stepRow = $steps->get($child->id);
                $certificate = $current === null ? null
                    : $certificates->first(fn (ChallengeCertificate $c) => $c->child_user_id === $child->id && $c->pet_id === $current->id
                        // Chapters: the CURRENT chapter's row only (null while chapter 2 runs; earlier ones stay in GET /certificates).
                        && (int) $c->chapter === $current->chapterNumber());

                return [
                    'id' => $child->id,
                    'name' => $child->name,
                    'birth_year' => $child->birth_year,
                    // M2-02: `pin` = profile without e-mail / password;
                    // `email` = legacy child account (deprecated).
                    'login' => $child->getAttribute('pin_only') ? 'pin' : 'email',
                    'devices' => (int) ($devices[$child->id] ?? 0),
                    /**
                     * M5-T12 »Prilagojen način« (parent-only switch): the child's walk counts
                     * wheelchair pushes instead of steps (1 : 1). No reason is stored.
                     *
                     * @var bool
                     */
                    'adapted_mode' => (bool) $child->adapted_mode,
                    /**
                     * M5-T11 »Prikaz: Video / Slika« of the child app (the parent or the child sets it).
                     *
                     * @var 'video'|'picture'
                     */
                    'media_display' => ($child->media_display ?? MediaDisplay::Video)->value,
                    /**
                     * M5-T17 »Lažje kretnje« (parent-only switch): true = the child app uses
                     * press-and-hold instead of swipe in every swipe game.
                     *
                     * @var bool
                     */
                    'easy_gestures' => (bool) $child->easy_gestures,
                    /**
                     * GAMES_SPEC phase 1 »Zvoki in vibracija v igrah« (parent-only switch):
                     * true (default) = game sounds and haptics on in the child app.
                     *
                     * @var bool
                     */
                    'game_feedback' => (bool) $child->game_feedback,
                    'pet_id' => $current?->id,
                    // M5-F07: true when the child no longer has to sign (born
                    // pet + signed or grandfathered caretaker) — not "a
                    // contract row exists".
                    'contract_signed' => $current !== null
                        && self::contractSettled($current, $child->id, $caretakers, $contracts),
                    // Last 7 family-local days, only this child's own actions.
                    'stats' => [
                        'days' => self::STATS_DAYS,
                        'fed' => $counts[ActivityType::FedPet->value],
                        'watered' => $counts[ActivityType::WateredPet->value],
                        'cleaned' => $counts[ActivityType::CleanedPoop->value],
                        // Days on which this child's sync completed the walk goal.
                        'walk_goals' => $counts[ActivityType::WalkedPet->value],
                        // M5-R02: puppy take-outs and chewing tidied up.
                        'taken_out' => $counts[ActivityType::TookOutPet->value],
                        'chewing_resolved' => $counts[ActivityType::ResolvedChewing->value],
                        'actions_total' => array_sum($counts),
                        'steps' => (int) ($stepRow->total ?? 0),
                        'active_step_days' => (int) ($stepRow->days ?? 0),
                    ],
                    // M2-06: traffic_light {color, reasons}, care_score,
                    // today, last_7_days, progress (12-week challenge).
                    ...$this->scores->childSummary($board, $child->id, $current),
                    // M2-01d: how this child's 12-week challenge on `pet_id` ended (certificate /
                    // report, same shape as a GET /api/parent/certificates item); null while it runs.
                    'certificate' => $certificate !== null ? $this->certificates->payload($certificate, $current->effectiveTimezone())->toArray() : null,
                ];
            })->values()->all(),
            'pets' => $pets->map(function (Pet $pet) use ($playToday, $caretakers, $contracts, $timelines, $board, $familyQuiet, $showCosts) {
                // M5-R01 profile, shared with the care guide (one computation per pet).
                $profile = PetProfilePayload::for($pet);

                return array_merge([
                    /**
                     * M5-R05: completed ball games / cuddles of today's family-local day
                     * (all children together); null for a pet without play (free, legacy).
                     *
                     * @var array{play: int, cuddle: int}|null
                     */
                    'play_today' => $playToday[$pet->id] ?? null,
                    'id' => $pet->id,
                    /**
                     * The pet's effective IANA time zone (David 2026-11-09): its own zone,
                     * else the family's. Every time of this pet is read on this clock.
                     *
                     * @var string
                     */
                    'timezone' => $pet->effectiveTimezone(),
                    /**
                     * True when the pet follows the family zone (`pets.timezone` null) —
                     * the app shows »po družini«.
                     *
                     * @var bool
                     */
                    'timezone_follows_family' => ! $pet->hasOwnTimezone(),
                    /**
                     * The pet's effective quiet hours (David 2026-11-16): its own schedule, else the
                     * family's — "HH:MM" | null, read on the pet's clock (`timezone`).
                     *
                     * @var array{school_start: string|null, school_end: string|null, bedtime_start: string|null, bedtime_end: string|null, is_active: bool, school_days: list<int>, follows_family: bool}
                     */
                    'quiet_hours' => PetQuietHoursService::payloadFor($pet, $familyQuiet),
                    /**
                     * True when the pet follows the family's quiet hours (»kot družina«).
                     *
                     * @var bool
                     */
                    'quiet_hours_follow_family' => ! $pet->hasOwnQuietHours(),
                    'breed_type' => $pet->breed_type->value,
                    // M5-R06-01: dog | cat.
                    'species' => $pet->speciesValue()->value,
                    // M5-R08: optional name set by a parent (null = none) — a label only.
                    'name' => $pet->name,
                    'born_at' => $pet->born_at?->toIso8601String(),
                    'awaiting_contract' => $pet->isUnborn(),
                    'is_active' => (bool) $pet->is_active,
                    'is_game_over' => (bool) $pet->is_game_over,
                    'is_hard_stopped' => (bool) $pet->is_hard_stopped,
                    'is_ill' => $pet->isIll(),
                    'escalation_level' => (int) $pet->escalation_level,
                    // Mood label (David 2026-11-05): the server's pet state, the same value
                    // the child state and the PetUpdated broadcast carry — the app never re-derives it.
                    'pet_state' => $pet->pet_state->value,
                    // M3-11: plan + payment status (paywall per pet).
                    'plan' => PetPlanPayload::for($pet, $pet->effectiveTimezone())->toArray(),
                    /**
                     * M6-U01: a free pet — can the parent upgrade it to the 12-week challenge
                     * (`reason` when not: `legacy_profile` → the app explains, D3)? Null for a
                     * challenge pet. Parent dashboard only (never in the child state).
                     *
                     * @var array{available: bool, reason: 'legacy_profile'|'pet_not_born'|'game_over'|'pet_not_active'|'free_plan'|null}|null
                     */
                    'upgrade' => ChallengeCreditService::upgradePayload($pet),
                    /**
                     * M6-U02 (FREE_PET_UPGRADE_SPEC U5 / D1): the day-7 reminder card »[Vzdevek] že 7
                     * dni skrbi za [ime]. Je čas za pravi preizkus?« — set once the reminder went out,
                     * while the free pet can still be upgraded, for 7 days. `child_id` = the child whose
                     * 5 of 7 days qualified (null when that profile was deleted). Parent dashboard only.
                     *
                     * @var array{sent_at: string, child_id: int|null}|null
                     */
                    'upgrade_reminder' => UpgradeReminderService::cardFor($pet),
                    // M5-R01: origin, age, life stage and today's rules (meals by
                    // child / by parent in quiet hours, step goal).
                    'profile' => $profile->toArray(),
                    // Active caretakers only; a deleted child's tombstone (M2-08)
                    // stays in the board for the fair share but is not listed.
                    'caretakers' => $caretakers->where('pet_id', $pet->id)->filter(fn (PetCaretaker $c) => ! $c->isTombstone())->map(fn (PetCaretaker $c) => [
                        'child_id' => $c->user_id,
                        'contract_signed' => self::contractSettled($pet, $c->user_id, $caretakers, $contracts),
                    ])->values()->all(),
                    // Displayed metrics (same rounding the child sees).
                    'metrics' => [
                        'hunger' => $pet->displayMetric('hunger_level'),
                        'thirst' => $pet->displayMetric('thirst_level'),
                        'energy' => $pet->displayMetric('energy_level'),
                        'hygiene' => $pet->displayMetric('hygiene_level'),
                    ],
                    'timeline' => $timelines[$pet->id] ?? [],
                    // M5-R02: puppy bladder clock, open messes, behaviour video (BehaviourPayload).
                    'behaviour' => BehaviourPayload::for($pet)->toArray(),
                    // M5-R03: "Kuža zna: sedi ✓, pridi 60 %" — progress per command, today's routine.
                    'training' => TrainingPayload::summaryFor($pet)->summary(),
                    // AI media (M4-05): signed URLs to our stored copies.
                    'media' => $this->media->mediaFor($pet, $slots = ($pet->relationLoaded('media') ? $pet->getRelation('media') : $pet->media()->get()))->toArray(),
                    // M5-T05b: the care guide »Kako skrbim za …« — the very block the child state
                    // carries (same CareGuidePayload, same profile), worded for the parent by the app.
                    'care_guide' => CareGuidePayload::for($pet, null, $profile)->toArray(),
                    // M5-T06: the pet's preparation (»Pripravljamo …« on the parent card too) — same rows.
                    'preparation' => PreparationPayload::for($pet, $slots)->toArray(),
                    // M5-T13: the pet's first birthday (the parent card shows it on the day).
                    'birthday' => BirthdayPayload::for($pet)?->toArray(),
                    // M5-R18 / R20 (David 2026-10-24): groomer visit / bath reminders of the current
                    // period — the parent confirms them (POST /api/parent/pets/{pet}/care-reminders);
                    // never scored. [] when the breed's source gives no frequency.
                    'care_reminders' => CareTasksPayload::reminders($pet),
                    // M6-N01: what a real dog of this size would have cost since the pet arrived
                    // (estimate). Null = switched off, a cat, an unborn pet. Never in the child state.
                    'costs' => $showCosts ? PetCostPayload::for($pet)?->toArray() : null,
                    // M6-C08 »Vajina zgodba«: can the closing screen open (`auto_open` = by itself, once,
                    // after the last chapter), the chosen path; `finished` = the pet is in the memories.
                    'story' => $this->stories->brief($pet),
                ], $this->scores->petSummary($board, $pet));
            })->values()->all(),
        ];
    }

    /**
     * Detail report of one child of the family over the last $days
     * family-local days (7, 30 or 84 — the whole 12-week challenge):
     * all-time Care Score, the score of the period, traffic light, 12-week
     * progress, totals per routine type, one row per day, the missed
     * routines and the pet's illnesses in the period; M5-R17: the puppy's
     * weekly "new experience" weeks (`socialisation`, never scored).
     *
     * @return array<string, mixed>
     */
    public function childReport(Family $family, User $child, int $days): array
    {
        $caretakers = PetCaretaker::where('user_id', $child->id)->orderBy('id')->get();
        $pet = Pet::where('family_id', $family->id)
            ->whereIn('id', $caretakers->pluck('pet_id'))
            ->get()
            ->sortByDesc(fn (Pet $p) => [(int) $p->is_active, $caretakers->firstWhere('pet_id', $p->id)?->id])
            ->first();
        $pet?->setRelation('family', $family);
        // The report covers the child's (current) pet: its days are that pet's
        // local days (David 2026-11-09); no pet → the family zone.
        $tz = $pet?->effectiveTimezone() ?? $family->timezone;

        // M3-11: a free-plan pet's history is limited to 7 days (30 / 84 → 7).
        $limited = $pet !== null && $pet->isFreePlan() && $days > self::FREE_HISTORY_DAYS;
        if ($pet !== null && $pet->isFreePlan()) {
            $days = min($days, self::FREE_HISTORY_DAYS);
        }

        $today = now()->setTimezone($tz)->toDateString();
        $from = Carbon::parse($today, 'UTC')->subDays($days - 1)->toDateString();

        $report = [
            // M5-T12: adapted mode (pushes instead of steps) — the day rows carry `walk_unit`.
            'child' => ['id' => $child->id, 'name' => $child->name, 'adapted_mode' => (bool) $child->adapted_mode],
            'pet_id' => $pet?->id,
            'timezone' => $tz,
            'days' => $days,
            // M3-11: true when the requested period was cut to 7 days (free plan).
            'history_limited' => $limited,
            'from' => $from,
            'to' => $today,
        ];

        $pets = $pet !== null ? collect([$pet]) : collect();
        $board = $this->scores->board($pets, $family->timezone);
        $summary = $this->scores->childSummary($board, $child->id, $pet);

        $byType = [];
        foreach (RoutineType::cases() as $type) {
            $byType[$type->value] = ['expected' => 0, 'done' => 0, 'done_by_child' => 0, 'missed' => 0, 'pending' => 0];
        }
        $missed = [];
        if ($pet !== null) {
            foreach ($board['routines'][$pet->id] ?? [] as $r) {
                if ($r->localDate < $from) {
                    continue;
                }
                $n = $this->scores->sharers($board, $pet, $r, $child->id);
                if ($n === 0) {
                    continue;
                }
                $t = &$byType[$r->type->value];
                $t['expected']++;
                if ($r->isDone()) {
                    $t['done']++;
                    $t['done_by_child'] += $this->scores->credited($board, $pet, $r, $child->id, $n) ? 1 : 0;
                } elseif ($r->isPending()) {
                    $t['pending']++;
                } else {
                    $t['missed']++;
                    $missed[] = $this->scores->missedItem($board, $r);
                }
                unset($t);
            }
        }

        $daily = [];
        for ($d = Carbon::parse($from, 'UTC'); $d->toDateString() <= $today; $d->addDay()) {
            $daily[] = $this->scores->dailyRow($board, $child->id, $pet, $d->toDateString());
        }

        $illnesses = $pet === null ? [] : PetStatusPeriod::where('pet_id', $pet->id)
            ->where('kind', PetStatusPeriodKind::Illness->value)
            ->where('started_at', '>=', Carbon::parse($from, $tz)->startOfDay()->utc())
            ->orderBy('started_at')
            ->get()
            ->map(fn (PetStatusPeriod $p) => [
                'started_at' => $p->started_at->copy()->setTimezone($tz)->toIso8601String(),
                'ended_at' => $p->ended_at?->copy()->setTimezone($tz)->toIso8601String(),
            ])->values()->all();

        return $report + [
            'traffic_light' => $summary['traffic_light'],
            'care_score' => $summary['care_score'],
            'period_score' => $this->scores->childScore($board, $child->id, $pet, $from),
            'progress' => $summary['progress'],
            'by_type' => $byType,
            'daily' => $daily,
            'missed' => array_reverse($missed),
            'illnesses' => $illnesses,
            // M5-R17 puppy socialisation: one row per program week with a "new
            // experience" task in the period (done / excused / open / missed) — shown,
            // never scored (not in by_type, daily, missed, the Care Score or the light).
            // Only the weeks since this child started caring (the board's start / end,
            // David 2026-10-12). Null when the pet had no such week in the period.
            'socialisation' => $pet !== null ? $this->socialisation->reportFor($pet, $child->id, $from, caretaker: [
                'start' => $board['starts'][$pet->id][$child->id] ?? null,
                'end' => $board['ends'][$pet->id][$child->id] ?? null,
            ]) : null,
            // M5-R18 / R20 (David 2026-10-24): the parent's groomer visit / bath reminders —
            // one row per period overlapping the report (done / open / not_done), newest
            // first. Shown, never scored (not in by_type, daily, missed, the Care Score or
            // the light). The child's own care tasks (teeth, folds, ears, nails) are normal
            // routines in by_type / missed.
            'care_reminders' => $pet !== null ? array_map(fn (array $r): array => [
                /** @var 'groomer_visit'|'bath' */
                'task' => $r['task'],
                'period_started_at' => $r['period_started_at']->setTimezone($tz)->toIso8601String(),
                'period_ends_at' => $r['period_ends_at']->setTimezone($tz)->toIso8601String(),
                'done_at' => $r['done_at']?->setTimezone($tz)->toIso8601String(),
                /** @var 'done'|'open'|'not_done' */
                'status' => $r['status'],
            ], $this->careTasks->reminderHistory($pet, Carbon::parse($from, $tz)->startOfDay()->utc(), now())) : [],
            // School milestone (David 2026-11-28): the commands THIS child's sessions taught the
            // dog in the period (`command_learned` timeline rows), newest first. Shown, never scored.
            'commands_learned' => $pet !== null ? $this->commandsLearned($pet, $child->id, Carbon::parse($from, $tz)->startOfDay()->utc(), $tz) : [],
        ];
    }

    /**
     * The `command_learned` rows of $childId for $pet since $since (newest first).
     *
     * @return list<array{command: 'sit'|'come'|'place'|'potty', learned_at: string}>
     */
    private function commandsLearned(Pet $pet, int $childId, Carbon $since, string $tz): array
    {
        $out = [];
        $rows = ActivityLog::where('pet_id', $pet->id)
            ->where('actor_user_id', $childId)
            ->where('activity_type', ActivityType::CommandLearned->value)
            ->where('created_at', '>=', $since)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get(['value', 'created_at']);
        foreach ($rows as $row) {
            $command = TrainingCommand::fromCode($row->value === null ? null : (int) $row->value);
            if ($command !== null) {
                $out[] = [
                    'command' => $command->value,
                    'learned_at' => $row->created_at->copy()->setTimezone($tz)->toIso8601String(),
                ];
            }
        }

        return $out;
    }

    /**
     * The last activities of each pet (one query), newest first, with the
     * acting child's nickname (null for system rows / unknown actors).
     *
     * @param  Collection<int, Pet>  $pets
     * @param  array<int, string>  $nicknames  child id → nickname, parent id → name (this family only)
     * @return array<int, list<array<string, mixed>>>
     */
    public function timelines(Collection $pets, array $nicknames, int $limit = self::TIMELINE_ITEMS): array
    {
        if ($pets->isEmpty()) {
            return [];
        }

        // M3-11: free-plan pets show only the last 7 family-local days.
        $freeIds = $pets->filter(fn (Pet $p) => $p->isFreePlan())->pluck('id')->all();
        $ranked = DB::table('activities_log')
            ->select(['id', 'pet_id', 'actor_user_id', 'activity_type', 'value', 'created_at'])
            ->selectRaw('row_number() over (partition by pet_id order by created_at desc, id desc) as rn')
            ->whereIn('pet_id', $pets->pluck('id'))
            ->when($freeIds !== [], fn ($q) => $q->where(fn ($w) => $w->whereNotIn('pet_id', $freeIds)
                ->orWhere(fn ($f) => $this->sinceHistoryStart($f, $pets->filter(fn (Pet $p) => $p->isFreePlan())))));

        $rows = DB::query()->fromSub($ranked, 't')
            ->where('rn', '<=', $limit)
            ->orderBy('pet_id')
            ->orderBy('rn')
            ->get();

        $zones = $pets->mapWithKeys(fn (Pet $p) => [$p->id => $p->effectiveTimezone()])->all();
        $out = [];
        foreach ($rows as $row) {
            // Each row on its own pet's clock (David 2026-11-09).
            $tz = $zones[(int) $row->pet_id];
            $actor = $row->actor_user_id !== null ? (int) $row->actor_user_id : null;
            $out[(int) $row->pet_id][] = [
                'id' => (int) $row->id,
                'activity_type' => $row->activity_type,
                'value' => $row->value !== null ? (int) $row->value : null,
                'actor_user_id' => $actor,
                'actor_nickname' => $actor !== null ? ($nicknames[$actor] ?? null) : null,
                'created_at' => Carbon::parse($row->created_at, 'UTC')->setTimezone($tz)->toIso8601String(),
                // Ignored warnings and M5-R02 behaviour events (accident, chewing) are negative.
                'is_positive' => ! (ActivityType::tryFrom((string) $row->activity_type)?->isNegativeEvent() ?? false),
                // School milestone (David 2026-11-28): the learned command of a `command_learned` row, else null.
                'command' => self::timelineCommand((string) $row->activity_type, $row->value !== null ? (int) $row->value : null),
            ];
        }

        return $out;
    }

    /**
     * The command (sit|come|place|potty) of a `command_learned` timeline row (value =
     * TrainingCommand::code()); null for every other row.
     */
    public static function timelineCommand(string $activityType, ?int $value): ?string
    {
        return $activityType === ActivityType::CommandLearned->value ? TrainingCommand::fromCode($value)?->value : null;
    }

    /**
     * M5-F07: true when $childId does not (any more) have to sign a contract
     * for $pet — the pet is born AND the child either signed (a
     * `pet_contracts` row) or is a grandfathered caretaker
     * (`pet_caretakers.requires_contract` false: pets born before contracts,
     * factory / test pets). The same rule as
     * `! ($pet->isUnborn() || $pet->caretakerNeedsContract($child))`, but
     * computed from the collections the dashboard already loaded (no N+1).
     *
     * @param  Collection<int, PetCaretaker>  $caretakers
     * @param  Collection<int, PetContract>  $contracts
     */
    public static function contractSettled(Pet $pet, int $childId, Collection $caretakers, Collection $contracts): bool
    {
        if ($pet->isUnborn()) {
            return false;
        }

        $row = $caretakers->first(fn (PetCaretaker $c) => (int) $c->pet_id === $pet->id && (int) $c->user_id === $childId);
        if ($row !== null && ! $row->requires_contract) {
            return true;
        }

        return $contracts->contains(fn (PetContract $k) => (int) $k->pet_id === $pet->id && (int) $k->user_id === $childId);
    }

    /**
     * Legacy pet-level traffic light (top-level `traffic_light` of the
     * dashboard, old app builds — deprecated since M2-06): red = game over,
     * phase 3 active now (EscalationService::parentAlarmMetric — fix
     * 2026-11-04) or ill; amber = escalation 1–3 without a current alarm;
     * green otherwise. The spec light (PRODUCT_SPEC §9) is
     * CareScoreService::petLight / childLight.
     */
    public static function trafficLight(Pet $pet): string
    {
        if ($pet->is_game_over || EscalationService::parentAlarmMetric($pet) !== null || $pet->isIll()) {
            return 'red';
        }

        if ($pet->escalation_level >= 1) {
            return 'amber';
        }

        return 'green';
    }

    /**
     * @param  Collection<int, ActivityLog>  $rows
     * @return array<string, int>
     */
    private function countsByType(Collection $rows): array
    {
        $counts = [];
        foreach (self::CHILD_ACTIONS as $type) {
            $row = $rows->first(fn ($r) => ($r->activity_type instanceof ActivityType ? $r->activity_type->value : $r->activity_type) === $type->value);
            $counts[$type->value] = (int) ($row->n ?? 0);
        }

        return $counts;
    }
}
