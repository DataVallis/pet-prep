<?php

namespace App\Services;

use App\Enums\HygieneEventKind;
use App\Enums\HygieneEventStatus;
use App\Enums\MedicineForm;
use App\Enums\PetStatusPeriodKind;
use App\Enums\PushType;
use App\Enums\RecoveryCause;
use App\Enums\RecoveryPartStatus;
use App\Enums\Species;
use App\Events\PetUpdated;
use App\Models\Pet;
use App\Models\PetDailyWalk;
use App\Models\PetHygieneEvent;
use App\Models\PetRecovery;
use App\Models\PetRecoveryDose;
use App\Models\PetRecoveryLesson;
use App\Models\PetStatusPeriod;
use App\Models\QuietHours;
use App\Models\User;
use App\Services\GameLoop\PetLoopGuard;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Recovery after an illness (M6-V01, VET_RECOVERY_SPEC, David 2026-12-08):
 * an illness costs −10; the vet lesson (quiz, per child), the vet's task and
 * the medicine (shared by the pet's caretakers) give back 3 points each, so an
 * illness always costs at least −1.
 *
 *  - start(): EscalationService::triggerIllnessState, inside the pet's row lock.
 *    Only illnesses from this feature on get a recovery (David: »Samo nove bolezni«).
 *  - processDue(): `pets:process-decay` stage after the routines — plans the 3
 *    recovery days and the 6 doses once the pet is back from the vet, fails /
 *    passes the task and the medicine, decides the »medicine due« push.
 *  - lesson / dose: child endpoints (ChildRecoveryController). The lesson also
 *    works while the pet is at the vet — that is when it is meant to be done.
 *  - pointsBack(): CareScoreService reads the points through recoveryPoints().
 *
 * Core care (feed, water, clean, walk) is never gated by any of this.
 */
class VetRecoveryService
{
    public const POINTS_PER_PART = 3;

    public const RECOVERY_DAYS = 3;

    /** The vet's hygiene task: every mess cleaned within this many non-quiet seconds. */
    public const TASK_CLEAN_SECONDS = 3600;

    /** A dose window lasts this long (after the night / before bedtime). */
    public const DOSE_WINDOW_MINUTES = 120;

    /** Without night quiet hours: morning / evening windows start here (pet-local). */
    public const DEFAULT_MORNING = '07:00';

    public const DEFAULT_EVENING_END = '21:00';

    /**
     * The medicine plan per cause and species (6 doses: day 1 morning, day 1 evening, …).
     * VET_RECOVERY_SPEC §6.
     *
     * @var array<string, list<MedicineForm>>
     */
    private const PLANS = [
        'dog:hygiene' => [MedicineForm::Tablet, MedicineForm::Liquid, MedicineForm::SpotOn, MedicineForm::Tablet, MedicineForm::Liquid, MedicineForm::Tablet],
        'dog:walk' => [MedicineForm::Tablet, MedicineForm::EarDrops, MedicineForm::Liquid, MedicineForm::EyeDrops, MedicineForm::Tablet, MedicineForm::Liquid],
        'cat:hygiene' => [MedicineForm::Tablet, MedicineForm::Liquid, MedicineForm::SpotOn, MedicineForm::EyeDrops, MedicineForm::Liquid, MedicineForm::Tablet],
        'cat:walk' => [MedicineForm::Tablet, MedicineForm::Liquid, MedicineForm::SpotOn, MedicineForm::EyeDrops, MedicineForm::Liquid, MedicineForm::Tablet],
    ];

    // ──────────────────────────────────────────────────────────────
    //  Start (illness)
    // ──────────────────────────────────────────────────────────────

    /**
     * Called under the pet's row lock when an illness starts. A newer illness
     * ends the task and the medicine of a recovery still running (0 points).
     */
    public function start(Pet $pet, CarbonInterface $illnessStart, string $reason): PetRecovery
    {
        PetRecovery::where('pet_id', $pet->id)
            ->where('illness_started_at', '<', $illnessStart)
            ->get()
            ->each(fn (PetRecovery $r) => $this->failOpenParts($r));

        return PetRecovery::firstOrCreate(
            ['pet_id' => $pet->id, 'illness_started_at' => $illnessStart->copy()->startOfSecond()],
            ['cause' => $reason === 'missed_walk' || $reason === 'walk' ? RecoveryCause::Walk : RecoveryCause::Hygiene],
        );
    }

    // ──────────────────────────────────────────────────────────────
    //  Tick
    // ──────────────────────────────────────────────────────────────

    /**
     * @return array{checked: int, changed: int, failed: int}
     */
    public function processDue(?CarbonInterface $now = null): array
    {
        $now = CarbonImmutable::instance($now ?? now())->utc();
        $petIds = PetRecovery::query()
            ->where(fn ($q) => $q->whereIn('task_status', ['pending', 'active'])->orWhereIn('rehab_status', ['pending', 'active']))
            ->distinct()
            ->pluck('pet_id');

        $checked = 0;
        $changed = 0;
        $failed = 0;
        foreach ($petIds as $petId) {
            try {
                $didChange = DB::transaction(function () use ($petId, $now): bool {
                    $pet = Pet::whereKey($petId)->lockForUpdate()->first();
                    if ($pet === null) {
                        return false;
                    }
                    $any = false;
                    foreach (PetRecovery::where('pet_id', $petId)->orderBy('illness_started_at')->get() as $recovery) {
                        if ($recovery->isOpen()) {
                            $any = $this->advance($pet, $recovery, $now) || $any;
                        }
                    }
                    if ($any) {
                        PetUpdated::afterCommit($pet, 'recovery_changed');
                    }

                    return $any;
                });
            } catch (Throwable $e) {
                $failed++;
                app(PetLoopGuard::class)->failed('recoveries', (int) $petId, $e);

                continue;
            }
            $checked++;
            if ($didChange) {
                $changed++;
            }
        }

        return ['checked' => $checked, 'changed' => $changed, 'failed' => $failed];
    }

    /** One recovery one step forward. True when something the apps show changed. */
    private function advance(Pet $pet, PetRecovery $recovery, CarbonImmutable $now): bool
    {
        if ($pet->is_game_over || ! $pet->is_active) {
            return $this->failOpenParts($recovery);
        }

        if ($recovery->returned_at === null) {
            $returnAt = CarbonImmutable::instance($recovery->illness_started_at)->addHours(EscalationService::ILLNESS_LOCKOUT_HOURS);
            if ($pet->isIll() || $returnAt->greaterThan($now)) {
                return false;
            }
            $this->plan($pet, $recovery, $returnAt);

            return true;
        }

        $changed = false;
        $tz = $pet->effectiveTimezone();
        $from = CarbonImmutable::parse($recovery->days_from->format('Y-m-d'), $tz)->startOfDay()->utc();
        $to = CarbonImmutable::parse($recovery->days_to->format('Y-m-d'), $tz)->addDay()->startOfDay()->utc();
        $quiet = $pet->quietHours();

        // Medicine: a window that closed without a dose fails it (unless the pet was frozen).
        if ($recovery->rehab_status === RecoveryPartStatus::Active) {
            foreach ($recovery->doses()->get() as $dose) {
                if ($dose->isDone()) {
                    continue;
                }
                if ($dose->closes_at->lessThanOrEqualTo($now)) {
                    if ($this->frozenDuring($pet, $dose->opens_at, $dose->closes_at)) {
                        $dose->forceFill(['excused' => true])->save();
                    } else {
                        $recovery->rehab_status = RecoveryPartStatus::Failed;
                    }
                    $changed = true;
                } elseif ($dose->opens_at->lessThanOrEqualTo($now) && ! $dose->push_decided) {
                    $dose->forceFill(['push_decided' => true])->save();
                    app(NotificationService::class)->escalation($pet, PushType::MedicineDue, 'dose:'.$dose->id);
                    $changed = true;
                }
            }
            if ($recovery->rehab_status === RecoveryPartStatus::Active
                && $recovery->doses()->get()->every(fn (PetRecoveryDose $d) => $d->isDone())) {
                $recovery->rehab_status = RecoveryPartStatus::Passed;
                $changed = true;
            }
        }

        // The vet's task.
        if ($recovery->task_status === RecoveryPartStatus::Active) {
            $verdict = $recovery->cause === RecoveryCause::Walk
                ? $this->walkTaskVerdict($pet, $recovery, $now)
                : $this->hygieneTaskVerdict($pet, $quiet, $from, $to, $now);
            if ($verdict !== null) {
                $recovery->task_status = $verdict ? RecoveryPartStatus::Passed : RecoveryPartStatus::Failed;
                $changed = true;
            }
        }

        if ($recovery->isDirty()) {
            $recovery->save();
        }

        return $changed;
    }

    /** Back from the vet: the 3 days after the return day and their 6 doses. */
    private function plan(Pet $pet, PetRecovery $recovery, CarbonImmutable $returnAt): void
    {
        $tz = $pet->effectiveTimezone();
        $returnDay = CarbonImmutable::parse($pet->localDate($returnAt), $tz);
        $first = $returnDay->addDay();
        $last = $first->addDays(self::RECOVERY_DAYS - 1);

        $recovery->forceFill([
            'returned_at' => $returnAt,
            'days_from' => $first->toDateString(),
            'days_to' => $last->toDateString(),
            'task_status' => RecoveryPartStatus::Active,
            'rehab_status' => RecoveryPartStatus::Active,
        ])->save();

        $forms = self::PLANS[$pet->speciesValue()->value.':'.$recovery->cause->value] ?? self::PLANS['dog:hygiene'];
        [$morning, $eveningEnd] = $this->doseTimes($pet->quietHours());
        $slot = 0;
        for ($day = 0; $day < self::RECOVERY_DAYS; $day++) {
            $date = $first->addDays($day)->toDateString();
            $windows = [
                CarbonImmutable::parse("{$date} {$morning}", $tz),
                CarbonImmutable::parse("{$date} {$eveningEnd}", $tz)->subMinutes(self::DOSE_WINDOW_MINUTES),
            ];
            foreach ($windows as $opens) {
                PetRecoveryDose::firstOrCreate(
                    ['recovery_id' => $recovery->id, 'slot' => $slot + 1],
                    [
                        'form' => $forms[$slot] ?? MedicineForm::Tablet,
                        'opens_at' => $opens->utc(),
                        'closes_at' => $opens->addMinutes(self::DOSE_WINDOW_MINUTES)->utc(),
                    ],
                );
                $slot++;
            }
        }
    }

    /**
     * Morning window start (end of the night's quiet hours) and evening window
     * end (start of the night's quiet hours), pet-local "H:i".
     *
     * @return array{0: string, 1: string}
     */
    public function doseTimes(?QuietHours $quiet): array
    {
        $hm = fn ($v): ?string => is_string($v) && preg_match('/^\d{2}:\d{2}/', $v) ? substr($v, 0, 5) : null;
        if ($quiet === null || ! $quiet->is_active) {
            return [self::DEFAULT_MORNING, self::DEFAULT_EVENING_END];
        }
        $wake = $hm($quiet->bedtime_end) ?? self::DEFAULT_MORNING;
        $bed = $hm($quiet->bedtime_start) ?? self::DEFAULT_EVENING_END;
        // A bedtime before 03:00 (after midnight) or a morning window reaching it: keep sane defaults.
        if ($bed < '03:00' || $bed <= $wake) {
            $bed = self::DEFAULT_EVENING_END;
        }

        return [$wake, $bed];
    }

    /** Null = not decided yet; true / false = passed / failed. */
    private function hygieneTaskVerdict(Pet $pet, QuietHours $quiet, CarbonImmutable $from, CarbonImmutable $to, CarbonImmutable $now): ?bool
    {
        $messes = PetHygieneEvent::query()
            ->where('pet_id', $pet->id)
            ->whereIn('kind', HygieneEventKind::messes())
            ->where('status', HygieneEventStatus::Applied->value)
            ->where('scheduled_at', '>=', $from)
            ->where('scheduled_at', '<', $to)
            ->get(['scheduled_at', 'cleaned_at']);

        $undecided = false;
        foreach ($messes as $mess) {
            $end = $mess->cleaned_at !== null ? CarbonImmutable::instance($mess->cleaned_at) : $now;
            $seconds = QuietHours::splitSecondsBetween($quiet, CarbonImmutable::instance($mess->scheduled_at), $end)['normal'];
            if ($seconds > self::TASK_CLEAN_SECONDS) {
                return false;
            }
            if ($mess->cleaned_at === null) {
                $undecided = true;
            }
        }

        return $now->greaterThanOrEqualTo($to) && ! $undecided ? true : null;
    }

    private function walkTaskVerdict(Pet $pet, PetRecovery $recovery, CarbonImmutable $now): ?bool
    {
        $dates = [];
        for ($d = 0; $d < self::RECOVERY_DAYS; $d++) {
            $dates[] = CarbonImmutable::parse($recovery->days_from->format('Y-m-d'))->addDays($d)->toDateString();
        }
        // `local_date` is cast to a date (Carbon): key by its Y-m-d, never `(string)` — that is
        // »Y-m-d 00:00:00« and matched no date, so a walk task was never decided (journey 2026-12-19).
        $rows = PetDailyWalk::where('pet_id', $pet->id)->whereIn('local_date', $dates)->get(['local_date', 'achieved'])
            ->keyBy(fn (PetDailyWalk $r): string => CarbonImmutable::parse($r->local_date)->toDateString());
        foreach ($rows as $row) {
            if (! $row->achieved) {
                return false;
            }
        }
        // The current day can already count once its goal is reached.
        $today = $pet->localDate($now);
        $done = 0;
        foreach ($dates as $date) {
            if (isset($rows[$date])) {
                $done++;
            } elseif ($date === $today && $pet->displayMetric('energy_level') >= 100) {
                $done++;
            }
        }

        return $done === self::RECOVERY_DAYS ? true : null;
    }

    private function frozenDuring(Pet $pet, CarbonInterface $from, CarbonInterface $to): bool
    {
        return PetStatusPeriod::where('pet_id', $pet->id)
            ->whereIn('kind', [PetStatusPeriodKind::HardStop->value, PetStatusPeriodKind::PaymentLock->value])
            ->where('started_at', '<', $to)
            ->where(fn ($q) => $q->whereNull('ended_at')->orWhere('ended_at', '>', $from))
            ->exists();
    }

    private function failOpenParts(PetRecovery $recovery): bool
    {
        $changed = false;
        if ($recovery->task_status->isOpen()) {
            $recovery->task_status = RecoveryPartStatus::Failed;
            $changed = true;
        }
        if ($recovery->rehab_status->isOpen()) {
            $recovery->rehab_status = RecoveryPartStatus::Failed;
            $changed = true;
        }
        if ($changed) {
            $recovery->save();
        }

        return $changed;
    }

    // ──────────────────────────────────────────────────────────────
    //  Lesson (quiz)
    // ──────────────────────────────────────────────────────────────

    /** The recovery whose lesson this child can do now (or null). */
    public function lessonRecovery(Pet $pet, CarbonInterface $now): ?PetRecovery
    {
        $recovery = PetRecovery::where('pet_id', $pet->id)->orderByDesc('illness_started_at')->first();
        if ($recovery === null) {
            return null;
        }
        $until = CarbonImmutable::instance($recovery->illness_started_at)
            ->addHours(EscalationService::ILLNESS_LOCKOUT_HOURS)
            ->addHours((int) config('vet_lessons.available_after_return_hours', 24));

        return $until->greaterThan($now) ? $recovery : null;
    }

    /**
     * @return array{ok: bool, reason?: string, next_allowed_at?: CarbonInterface|null, attempt?: array<string, mixed>}
     */
    public function startLesson(Pet $pet, User $child, ?CarbonInterface $now = null): array
    {
        $now = CarbonImmutable::instance($now ?? now())->utc();

        return DB::transaction(function () use ($pet, $child, $now): array {
            $locked = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();
            $recovery = $this->lessonRecovery($locked, $now);
            if ($recovery === null) {
                return ['ok' => false, 'reason' => 'lesson_not_available'];
            }
            $lesson = PetRecoveryLesson::firstOrCreate(['recovery_id' => $recovery->id, 'user_id' => $child->id]);
            if ($lesson->passed_at !== null) {
                return ['ok' => false, 'reason' => 'lesson_passed'];
            }
            if (self::inProgress($lesson)) {
                return ['ok' => true, 'attempt' => $this->attemptPayload($lesson, $locked)];
            }
            if ($lesson->attempts >= (int) config('vet_lessons.max_attempts', 3)) {
                return ['ok' => false, 'reason' => 'lesson_no_attempts'];
            }
            $gap = (int) config('vet_lessons.attempt_gap_minutes', 60);
            if ($lesson->last_attempt_at !== null && $lesson->last_attempt_at->copy()->addMinutes($gap)->greaterThan($now)) {
                return ['ok' => false, 'reason' => 'lesson_too_soon', 'next_allowed_at' => $lesson->last_attempt_at->copy()->addMinutes($gap)];
            }

            $lesson->forceFill([
                'attempts' => $lesson->attempts + 1,
                'last_attempt_at' => $now,
                'current' => $this->drawQuestions($locked, $recovery, $lesson),
            ])->save();

            return ['ok' => true, 'attempt' => $this->attemptPayload($lesson, $locked)];
        });
    }

    /**
     * @param  list<int>  $answers  chosen option index (as shown) per question, in order
     * @return array{ok: bool, reason?: string, result?: array<string, mixed>}
     */
    public function answerLesson(Pet $pet, User $child, array $answers, ?CarbonInterface $now = null): array
    {
        $now = CarbonImmutable::instance($now ?? now())->utc();

        return DB::transaction(function () use ($pet, $child, $answers, $now): array {
            $locked = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();
            $recovery = $this->lessonRecovery($locked, $now);
            $lesson = $recovery === null ? null : PetRecoveryLesson::where('recovery_id', $recovery->id)->where('user_id', $child->id)->first();
            if ($lesson === null || ! self::inProgress($lesson)) {
                return ['ok' => false, 'reason' => 'lesson_not_started'];
            }
            $items = $lesson->current['items'] ?? [];
            if (count($answers) !== count($items)) {
                return ['ok' => false, 'reason' => 'lesson_answers_invalid'];
            }

            $bank = config('vet_lessons.questions', []);
            $locale = $this->locale();
            $results = [];
            $correct = 0;
            foreach ($items as $i => $item) {
                $question = $bank[$item['id']] ?? null;
                $shownCorrect = array_search($question['answer'] ?? -1, $item['order'], true);
                $isRight = $question !== null && (int) $answers[$i] === $shownCorrect;
                $correct += $isRight ? 1 : 0;
                $results[] = [
                    'correct' => $isRight,
                    'correct_index' => $shownCorrect === false ? null : (int) $shownCorrect,
                    'explanation' => $question['explain'][$locale] ?? $question['explain']['en'] ?? '',
                ];
            }
            $passed = $correct === count($items);
            $lesson->forceFill(['current' => ['items' => [], 'seen' => $lesson->current['seen'] ?? []], 'passed_at' => $passed ? $now : null])->save();
            PetUpdated::afterCommit($locked, 'recovery_changed');

            return ['ok' => true, 'result' => [
                'passed' => $passed,
                'correct' => $correct,
                'total' => count($items),
                'points' => $passed ? self::POINTS_PER_PART : 0,
                'attempts_left' => max(0, (int) config('vet_lessons.max_attempts', 3) - $lesson->attempts),
                'questions' => $results,
            ]];
        });
    }

    /** @return array<string, mixed> */
    private function drawQuestions(Pet $pet, PetRecovery $recovery, PetRecoveryLesson $lesson): array
    {
        $species = $pet->speciesValue() === Species::Cat ? 'cat' : 'dog';
        $cause = $species === 'cat' ? 'hygiene' : $recovery->cause->value;
        $bank = collect(config('vet_lessons.questions', []))->filter(fn (array $q) => $q['species'] === $species);
        $seen = collect($lesson->current['seen'] ?? []);
        $pick = function (string $topic, int $n) use ($bank, $seen): Collection {
            $ids = $bank->filter(fn (array $q) => $q['topic'] === $topic)->keys();
            $fresh = $ids->diff($seen)->shuffle();
            $used = $ids->intersect($seen)->shuffle();

            return $fresh->concat($used)->take($n);
        };
        $ids = $pick($cause, (int) config('vet_lessons.cause_questions', 3))
            ->concat($pick('general', (int) config('vet_lessons.general_questions', 2)))
            ->values();

        $items = $ids->map(function (string $id) use ($bank): array {
            $order = range(0, count($bank[$id]['options']) - 1);
            shuffle($order);

            return ['id' => $id, 'order' => $order];
        })->all();

        return ['items' => $items, 'seen' => $seen->concat($ids)->unique()->values()->all()];
    }

    /** @return array<string, mixed> */
    private function attemptPayload(PetRecoveryLesson $lesson, Pet $pet): array
    {
        $bank = config('vet_lessons.questions', []);
        $locale = $this->locale();
        $text = fn (array $t): string => $t[$locale] ?? $t['en'] ?? '';

        return [
            'attempt' => $lesson->attempts,
            'max_attempts' => (int) config('vet_lessons.max_attempts', 3),
            'questions' => array_map(fn (array $item): array => [
                'question' => $text($bank[$item['id']]['q']),
                'options' => array_map(fn (int $i): string => $text($bank[$item['id']]['options'][$i]), $item['order']),
            ], $lesson->current['items'] ?? []),
        ];
    }

    public static function inProgress(PetRecoveryLesson $lesson): bool
    {
        return ($lesson->current['items'] ?? []) !== [];
    }

    private function locale(): string
    {
        $l = app()->getLocale();

        return in_array($l, ['sl', 'en', 'de'], true) ? $l : 'en';
    }

    // ──────────────────────────────────────────────────────────────
    //  Dose
    // ──────────────────────────────────────────────────────────────

    /**
     * @return array{ok: bool, reason?: string, dose?: PetRecoveryDose, next_allowed_at?: CarbonInterface|null}
     */
    public function giveDose(Pet $pet, User $child, string $form, ?CarbonInterface $now = null): array
    {
        $now = CarbonImmutable::instance($now ?? now())->utc();

        return DB::transaction(function () use ($pet, $child, $form, $now): array {
            $locked = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();
            $dose = $this->openDose($locked, $now);
            if ($dose === null) {
                return ['ok' => false, 'reason' => 'medicine_not_due', 'next_allowed_at' => $this->nextDose($locked, $now)?->opens_at];
            }
            if ($dose->form->value !== $form) {
                return ['ok' => false, 'reason' => 'medicine_wrong_form'];
            }
            $dose->forceFill(['given_at' => $now, 'given_by' => $child->id])->save();
            PetUpdated::afterCommit($locked, 'medicine_given');

            return ['ok' => true, 'dose' => $dose];
        });
    }

    public function openDose(Pet $pet, CarbonInterface $now): ?PetRecoveryDose
    {
        return PetRecoveryDose::query()
            ->whereIn('recovery_id', PetRecovery::where('pet_id', $pet->id)->where('rehab_status', RecoveryPartStatus::Active->value)->select('id'))
            ->whereNull('given_at')
            ->where('excused', false)
            ->where('opens_at', '<=', $now)
            ->where('closes_at', '>', $now)
            ->orderBy('opens_at')
            ->first();
    }

    private function nextDose(Pet $pet, CarbonInterface $now): ?PetRecoveryDose
    {
        return PetRecoveryDose::query()
            ->whereIn('recovery_id', PetRecovery::where('pet_id', $pet->id)->where('rehab_status', RecoveryPartStatus::Active->value)->select('id'))
            ->whereNull('given_at')
            ->where('opens_at', '>', $now)
            ->orderBy('opens_at')
            ->first();
    }

    // ──────────────────────────────────────────────────────────────
    //  Points + payloads
    // ──────────────────────────────────────────────────────────────

    /**
     * Points back per pet and illness start (ISO, UTC): shared parts and the
     * children who passed the lesson.
     *
     * @param  Collection<int, int>|array<int, int>  $petIds
     * @return array<int, array<string, array{shared: int, lesson_children: list<int>}>>
     */
    public function recoveryPoints(Collection|array $petIds): array
    {
        $out = [];
        $recoveries = PetRecovery::whereIn('pet_id', collect($petIds)->all())->with(['lessons' => fn ($q) => $q->whereNotNull('passed_at')])->get();
        foreach ($recoveries as $r) {
            $shared = ($r->task_status === RecoveryPartStatus::Passed ? self::POINTS_PER_PART : 0)
                + ($r->rehab_status === RecoveryPartStatus::Passed ? self::POINTS_PER_PART : 0);
            $out[$r->pet_id][CarbonImmutable::instance($r->illness_started_at)->utc()->toIso8601String()] = [
                'shared' => $shared,
                'lesson_children' => $r->lessons->pluck('user_id')->filter()->map(fn ($id) => (int) $id)->values()->all(),
                // The pet score keeps a passed lesson of a child deleted since (user_id null) — no rewritten history.
                'lesson_any' => $r->lessons->isNotEmpty(),
            ];
        }

        return $out;
    }

    /**
     * Child state block `recovery` (null when no recovery is relevant now).
     *
     * @return array<string, mixed>|null
     */
    public function payloadFor(Pet $pet, ?User $child, CarbonInterface $now, string $tz): ?array
    {
        $recovery = PetRecovery::where('pet_id', $pet->id)->orderByDesc('illness_started_at')->first();
        if ($recovery === null) {
            return null;
        }
        $lessonOpen = $this->lessonRecovery($pet, $now)?->id === $recovery->id;
        if (! $recovery->isOpen() && ! $lessonOpen) {
            return null;
        }
        $iso = fn (?CarbonInterface $at): ?string => $at?->copy()->setTimezone($tz)->toIso8601String();
        $lesson = $child !== null ? PetRecoveryLesson::where('recovery_id', $recovery->id)->where('user_id', $child->id)->first() : null;
        $doses = $recovery->doses()->get();
        $open = $doses->first(fn (PetRecoveryDose $d) => $d->isOpenAt($now));
        $next = $doses->first(fn (PetRecoveryDose $d) => ! $d->isDone() && $d->opens_at->greaterThan($now));
        $maxAttempts = (int) config('vet_lessons.max_attempts', 3);
        $gap = (int) config('vet_lessons.attempt_gap_minutes', 60);
        $lessonNext = $lesson?->last_attempt_at?->copy()->addMinutes($gap);

        return [
            'cause' => $recovery->cause->value,
            'illness_started_at' => $iso($recovery->illness_started_at),
            'returned_at' => $iso($recovery->returned_at),
            'days_from' => $recovery->days_from?->format('Y-m-d'),
            'days_to' => $recovery->days_to?->format('Y-m-d'),
            'points_per_part' => self::POINTS_PER_PART,
            'lesson' => [
                'available' => $lessonOpen && $lesson?->passed_at === null && ($lesson?->attempts ?? 0) < $maxAttempts,
                'in_progress' => $lesson !== null && self::inProgress($lesson),
                'passed' => $lesson?->passed_at !== null,
                'attempts' => $lesson?->attempts ?? 0,
                'max_attempts' => $maxAttempts,
                'next_allowed_at' => ($lesson === null || ! self::inProgress($lesson)) && $lessonNext !== null && $lessonNext->greaterThan($now) ? $iso($lessonNext) : null,
            ],
            'task' => [
                'status' => $recovery->task_status->value,
                'kind' => $recovery->cause === RecoveryCause::Walk ? 'walk_goal_daily' : 'clean_within_hour',
            ],
            'medicine' => [
                'status' => $recovery->rehab_status->value,
                'given' => $doses->filter(fn (PetRecoveryDose $d) => $d->isDone())->count(),
                'total' => $doses->count(),
                'open_dose' => $open === null ? null : ['form' => $open->form->value, 'closes_at' => $iso($open->closes_at)],
                'next_dose' => $next === null ? null : ['form' => $next->form->value, 'opens_at' => $iso($next->opens_at)],
            ],
            'points_back' => ($lesson?->passed_at !== null ? self::POINTS_PER_PART : 0)
                + ($recovery->task_status === RecoveryPartStatus::Passed ? self::POINTS_PER_PART : 0)
                + ($recovery->rehab_status === RecoveryPartStatus::Passed ? self::POINTS_PER_PART : 0),
        ];
    }
}
