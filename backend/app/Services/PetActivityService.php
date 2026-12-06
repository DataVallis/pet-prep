<?php

namespace App\Services;

use App\Enums\ActivityType;
use App\Enums\CareRefusal;
use App\Enums\CareSessionKind;
use App\Enums\CareTask;
use App\Enums\PetLockReason;
use App\Enums\PlayKind;
use App\Enums\SocialisationExperience;
use App\Enums\StageParamKey;
use App\Enums\StepUnit;
use App\Enums\TrainingCommand;
use App\Events\PetUpdated;
use App\Models\ActivityLog;
use App\Models\BreedConfig;
use App\Models\ParentWalkEntry;
use App\Models\Pet;
use App\Models\PetCareSession;
use App\Models\PetContract;
use App\Models\PetDailyStep;
use App\Models\PetTrainingSession;
use App\Models\User;
use App\Services\Media\PetMediaService;
use App\Services\Media\PetPreparationService;
use App\Services\Results\ActionResult;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;

/**
 * Child actions (M1-04 steps, M1-05 cleaning, M1-07 feed / water / contract),
 * called by the child API (ChildPetController, ChildContractController).
 *
 * Every action follows the metric-write rule (backend/CLAUDE.md): transaction,
 * `lockForUpdate()` re-read, compute from the locked row, quiet write, one
 * `activities_log` row for an applied action, one `PetUpdated` broadcast
 * after commit (the activity-log observer is bypassed to avoid a duplicate).
 *
 * Family model (M2-01): every action takes the acting child. The activity
 * row records it (`actor_user_id`), the lock is evaluated for that child
 * (a caretaker without their own contract → 423 contract_required), and
 * steps are counted per child (`pet_daily_steps`); the pet's daily count is
 * the sum over its caretakers. Without an actor (system / old callers) the
 * primary caretaker (pets.user_id) is assumed.
 */
class PetActivityService
{
    /**
     * Anti-cheat (PRODUCT_SPEC §5): step increments implying more than this
     * many steps per minute since the last accepted sync are refused.
     */
    public const MAX_STEPS_PER_MINUTE = 200;

    /**
     * M5-T12: steps per logged walk minute when the breed has no stage data (legacy
     * profile) — the same 100 steps / min the stage goals use (S45, David 2026-10-05).
     */
    public const STEPS_PER_WALK_MINUTE = 100;

    /**
     * M5-T12 (David 2026-10-21): at most this many parent-logged walk minutes per
     * child and family-local day — the SUM of all entries, not one entry.
     */
    public const PARENT_WALK_MINUTES_PER_DAY = 240;

    /** M5-T12: `logParentWalk` refusals (extra.reason; the HTTP layer maps them). */
    public const WALK_ADAPTED_MODE_OFF = 'adapted_mode_off';

    public const WALK_DAILY_LIMIT = 'daily_limit_reached';

    public const WALK_ENTRY_CONFLICT = 'entry_id_conflict';

    /** "Pelji ven" twice within this many seconds counts once (double tap, M5-R02). */
    public const TAKE_OUT_DEDUPE_SECONDS = 60;

    public function __construct(
        private HygieneEventService $hygieneEvents,
        private DailyWalkService $dailyWalks,
        private PetDecayService $decay,
        private CareScheduleService $schedule,
        private LifeStageService $lifeStages,
        private BehaviourEventService $behaviour,
        private TrainingService $training,
        private ChallengeService $challenges,
        private PlayService $play,
        private ChallengeCreditService $credits,
        private WandPlayService $wand,
        private LitterService $litter,
        private CatChoreService $chores,
        private ScratchingService $scratching,
        private SocialisationService $socialisation,
        private CareTaskService $careTasks,
        private FetchService $fetch,
    ) {}

    /**
     * Sync today's step count from the device (HealthKit / Health Connect).
     *
     * - Idempotent: `$stepsToday` is the cumulative count for the family-local
     *   day; only the part above the stored count is new (the max wins).
     * - Anti-cheat: the increment is capped at 200 steps per minute between
     *   the last accepted sync (or local midnight) and `$recordedAt`; the
     *   excess is refused now and can still be accepted by a later sync.
     * - Energy = min(100, steps / today's step goal × 100) — the goal of the
     *   dog's life stage (M5-R01, LifeStageService); a sync
     *   never lowers it (birth-day grace, DECISIONS 2026-10-03).
     * - A sync for a local day that is already over is ignored (stale).
     * - Activity log: one `walked_pet` row per day, when the sync first
     *   reaches the daily goal (value = steps), not one per sync — so the
     *   dashboard counts a walk once (daily walk rule).
     * - Shared pet (M2-01): `$stepsToday` is the acting child's own count;
     *   idempotency and the anti-cheat cap apply per child; the pet's count
     *   (energy, daily walk goal) is the sum of all caretakers' steps that
     *   day. Steps the pet already has that no child row explains (data from
     *   before M2-01) belong to the primary caretaker.
     * - Adapted mode (M5-T12): `$unit` = pushes when the phone counted wheelchair
     *   pushes (1 push = 1 step) — every rule above applies unchanged; the unit
     *   is kept on the child's day row for the parent report wording only.
     */
    public function recordSteps(Pet $pet, int $stepsToday, CarbonInterface $recordedAt, ?User $actor = null, StepUnit $unit = StepUnit::Steps): ActionResult
    {
        if ($stepsToday < 0) {
            throw new InvalidArgumentException('stepsToday must be >= 0.');
        }

        return $this->withLockedPet($pet, ActivityType::WalkedPet, function (Pet $locked) use ($stepsToday, $recordedAt, $actor, $unit): ActionResult {
            $now = now()->startOfSecond();

            if ($reason = $locked->actionLockReasonFor($actor)) {
                return $this->locked($locked, $reason);
            }

            // M5-R06-04 (CAT_SPEC Q1, §5.3): phone steps are dog-only — the cat plays instead.
            if ($locked->isCat()) {
                return $this->refused($locked, CareRefusal::StepsNotApplicable);
            }

            $actorId = $actor?->id ?? $locked->user_id;
            // M5-T12 (QA): `pushes` only counts as pushes for a child in adapted mode —
            // anything else is a step day (the unit only names the day in the report).
            // Read the flag fresh under the pet lock: switching it off converts the
            // child's push days while holding this pet's lock, so a sync that waited
            // for it must not write a new push day afterwards.
            if ($unit === StepUnit::Pushes && ($actor === null || ! (bool) User::whereKey($actor->id)->value('adapted_mode'))) {
                $unit = StepUnit::Steps;
            }

            // Device clocks can run ahead; never accept time from the future.
            $at = Carbon::instance($recordedAt)->utc()->startOfSecond();
            if ($at->greaterThan($now)) {
                $at = $now->copy();
            }

            // Midnight may have passed since the last tick: close the day
            // (daily walk rule) exactly as the tick would.
            $this->dailyWalks->closeDayIfNeeded($locked, $now, allowIllness: true);

            $today = $locked->localDate($now);
            if ($locked->localDate($at) !== $today) {
                return $this->unchanged(ActionResult::STALE, $locked);
            }

            $row = $this->childStepRow($locked, $actorId, $today);
            $petCount = (int) $locked->daily_step_count;
            // M5-T12: walk minutes a parent logged are on top of the device's reading
            // (day = max(device readings) + parent entries): compare without them.
            $manual = (int) $row->manual_steps;
            $current = (int) $row->steps - $manual;
            $increment = $stepsToday - $current;
            if ($increment <= 0) {
                return $this->unchanged(ActionResult::UNCHANGED, $locked);
            }

            $dayStart = Carbon::parse($today, $locked->effectiveTimezone())->startOfDay()->utc();
            $reference = $row->last_sync_at !== null && $row->last_sync_at->greaterThan($dayStart)
                ? $row->last_sync_at
                : $dayStart;
            $seconds = max(0, (int) $reference->diffInSeconds($at, false));
            $allowed = intdiv($seconds * self::MAX_STEPS_PER_MINUTE, 60);
            $accepted = min($increment, $allowed);

            if ($accepted < $increment) {
                Log::warning('PetActivityService: step increment above anti-cheat limit', [
                    'pet_id' => $locked->id,
                    'actor_user_id' => $actorId,
                    'reported_increment' => $increment,
                    'accepted' => $accepted,
                    'seconds_since_reference' => $seconds,
                ]);
            }

            if ($accepted <= 0) {
                return $this->unchanged(ActionResult::REJECTED, $locked);
            }

            $breedConfig = $this->breedConfigOf($locked);
            // Today's goal of the dog's life stage (M5-R01).
            $goal = $this->lifeStages->rulesOn($locked, $today, $breedConfig)->stepGoal;

            // M5-T12: a day with accepted wheelchair pushes reads "potiski" in the parent
            // report; it never switches back to steps that day (the unit is wording only).
            $row->forceFill(['steps' => $current + $manual + $accepted, 'last_sync_at' => $at]);
            if ($unit === StepUnit::Pushes) {
                $row->unit = StepUnit::Pushes;
            }
            $row->save();

            $newCount = $petCount + $accepted;
            $energy = max((float) $locked->energy_level, self::energyForSteps($newCount, $goal));

            $locked->forceFill([
                'daily_step_count' => $newCount,
                'energy_level' => $energy,
                'last_step_sync_at' => $at,
                'energy_zero_since' => null,
            ]);
            // David 2026-11-25: the mood label (»Tired — needs a walk«) follows pet_state, so a
            // walk must refresh it at once like every other care action — not a minute later.
            $locked->pet_state = $this->decay->derivePetState($locked, $now);
            $locked->saveQuietly();

            if ($goal > 0 && $petCount < $goal && $newCount >= $goal) {
                $this->logActivity($locked, ActivityType::WalkedPet, $newCount, $actorId);
            }

            return $this->result($accepted < $increment ? ActionResult::CAPPED : ActionResult::ACCEPTED, $locked, $accepted);
        });
    }

    /**
     * M5-T12 (David 2026-10-21): a PARENT logs walk minutes for a child in adapted mode
     * (on iPhone pushes are recorded automatically only with an Apple Watch).
     *
     * - Minutes → steps with the rule of the step goal: minutes × the breed's
     *   `steps_per_exercise_minute` that day (100, LifeStageService), so 30 minutes
     *   are worth the same share of the goal as 30 minutes of a sourced walk.
     * - Added to that child's day on this pet (`pet_daily_steps.steps` and
     *   `.manual_steps`); a later health sync compares with `steps − manual_steps`,
     *   so the day = max(device readings) + parent entries — never counted twice.
     * - Idempotent per (child, `$entryId`): a retried request (same pet, day and
     *   minutes) changes nothing and returns the original entry; the same id with a
     *   different pet / day / minutes (e.g. one child, two pets) is refused
     *   (`entry_id_conflict`, HTTP 409), never a 500.
     * - Daily cap (David 2026-10-21): the SUM of parent-logged minutes for the child
     *   and that family-local day is at most PARENT_WALK_MINUTES_PER_DAY (240);
     *   more → refused `daily_limit_reached` with `remaining_minutes`.
     * - Adapted mode is re-checked on the locked child row (lock order child → pet,
     *   like the switch) → `adapted_mode_off`.
     * - TODAY only (family time zone, David 2026-10-21) — any other date → stale
     *   (`date_not_allowed`); past `pet_daily_steps` / `pet_daily_walks` are never written.
     * - Energy, the daily walk and `walked_pet` (actor = the child, as for steps) exactly
     *   like a step sync; no anti-cheat cap (the parent is the source).
     * - One `parent_logged_walk` activity row (actor = the parent, value = minutes).
     *
     * @param  string  $localDate  family-local Y-m-d; must be today
     */
    public function logParentWalk(Pet $pet, User $child, User $parent, string $localDate, int $minutes, string $entryId): ActionResult
    {
        // Lock order child → pet (as ChildProfileService::setAdaptedMode): every entry of
        // this child is serialised on the child row, so the entry-id check, the daily
        // cap and the adapted-mode check cannot race — also across two pets.
        return DB::transaction(function () use ($pet, $child, $parent, $localDate, $minutes, $entryId): ActionResult {
            $lockedChild = User::whereKey($child->id)->lockForUpdate()->firstOrFail();

            return $this->withLockedPet($pet, ActivityType::ParentLoggedWalk, fn (Pet $locked): ActionResult => $this->logParentWalkLocked($locked, $lockedChild, $parent, $localDate, $minutes, $entryId));
        });
    }

    private function logParentWalkLocked(Pet $locked, User $child, User $parent, string $localDate, int $minutes, string $entryId): ActionResult
    {
        $now = now()->startOfSecond();

        $existing = ParentWalkEntry::where('child_user_id', $child->id)->where('entry_id', $entryId)->first();
        if ($existing !== null) {
            $same = (int) $existing->pet_id === (int) $locked->id
                && $existing->local_date->toDateString() === $localDate
                && (int) $existing->minutes === $minutes;

            return $same
                ? $this->unchanged(ActionResult::UNCHANGED, $locked, ['entry' => $existing->toPayload()])
                : $this->unchanged(ActionResult::REFUSED, $locked, ['reason' => self::WALK_ENTRY_CONFLICT]);
        }
        // Locked child row: the switch may have been turned off since the request was authorised.
        if (! (bool) $child->adapted_mode) {
            return $this->unchanged(ActionResult::REFUSED, $locked, ['reason' => self::WALK_ADAPTED_MODE_OFF]);
        }
        if ($reason = $locked->actionLockReasonFor($child)) {
            return $this->locked($locked, $reason);
        }
        if ($locked->isCat()) {
            return $this->refused($locked, CareRefusal::StepsNotApplicable);
        }

        $this->dailyWalks->closeDayIfNeeded($locked, $now, allowIllness: true);
        // David 2026-10-21: today only (family time zone) — past days are never written.
        $today = $locked->localDate($now);
        if ($localDate !== $today) {
            return $this->unchanged(ActionResult::STALE, $locked);
        }

        $loggedThatDay = (int) ParentWalkEntry::where('child_user_id', $child->id)->where('local_date', $localDate)->sum('minutes');
        if ($loggedThatDay + $minutes > self::PARENT_WALK_MINUTES_PER_DAY) {
            return $this->unchanged(ActionResult::REFUSED, $locked, [
                'reason' => self::WALK_DAILY_LIMIT,
                'remaining_minutes' => max(0, self::PARENT_WALK_MINUTES_PER_DAY - $loggedThatDay),
            ]);
        }

        $perMinute = $this->lifeStages->stageValueOn($locked, $localDate, StageParamKey::StepsPerExerciseMinute)['value'] ?? null;
        $steps = $minutes * (is_int($perMinute) && $perMinute > 0 ? $perMinute : self::STEPS_PER_WALK_MINUTE);

        $row = $this->childStepRow($locked, $child->id, $today);
        $row->forceFill([
            'steps' => (int) $row->steps + $steps,
            'manual_steps' => (int) $row->manual_steps + $steps,
            'manual_minutes' => (int) $row->manual_minutes + $minutes,
        ])->save();

        $entry = ParentWalkEntry::create([
            'pet_id' => $locked->id,
            'child_user_id' => $child->id,
            'parent_user_id' => $parent->id,
            'local_date' => $localDate,
            'minutes' => $minutes,
            'steps' => $steps,
            'entry_id' => $entryId,
        ]);
        $this->logActivity($locked, ActivityType::ParentLoggedWalk, $minutes, $parent->id);

        $goal = $this->lifeStages->rulesOn($locked, $today, $this->breedConfigOf($locked))->stepGoal;
        $petCount = (int) $locked->daily_step_count;
        $newCount = $petCount + $steps;
        $locked->forceFill([
            'daily_step_count' => $newCount,
            'energy_level' => max((float) $locked->energy_level, self::energyForSteps($newCount, $goal)),
            'energy_zero_since' => null,
        ]);
        $locked->pet_state = $this->decay->derivePetState($locked, $now);
        $locked->saveQuietly();
        if ($goal > 0 && $petCount < $goal && $newCount >= $goal) {
            $this->logActivity($locked, ActivityType::WalkedPet, $newCount, $child->id);
        }

        return $this->result(ActionResult::ACCEPTED, $locked, $steps, extra: ['entry' => $entry->toPayload()]);
    }

    /**
     * Clean up after the dog (cleaning mini-game done): every open poop and
     * puppy accident (M5-R02) is cleaned; hygiene back to 100 % and the
     * hygiene neglect clock cleared — unless a chewing event is still open
     * (that one is tidied up with resolveChewing; hygiene stays 0 until
     * then). Decay owed since the last tick is caught up first, so messes
     * that are already due (also an accident) happen before the clean and
     * the pet doesn't get dirty again a minute after cleaning.
     */
    public function clean(Pet $pet, ?User $actor = null): ActionResult
    {
        return $this->withLockedPet($pet, ActivityType::CleanedPoop, function (Pet $locked) use ($actor): ActionResult {
            $now = now()->startOfSecond();

            if ($reason = $locked->actionLockReasonFor($actor)) {
                return $this->locked($locked, $reason);
            }

            $this->decay->catchUpLocked($locked);

            $handled = $this->hygieneEvents->settleForCleaning($locked, $now, $locked->quietHours());
            $stillOpen = $this->hygieneEvents->openEvents($locked)->isNotEmpty();

            if ($handled === 0 && ((float) $locked->hygiene_level >= 100.0 || $stillOpen)) {
                return $this->unchanged(ActionResult::UNCHANGED, $locked);
            }

            // M5-R06-05: cleaning the mess next to the tray also scoops the tray (CAT_SPEC §4).
            if ($handled > 0 && $locked->isCat()) {
                $this->litter->scoop($locked, $now);
            }

            $this->restoreHygieneIfResolved($locked, $stillOpen, $now);

            $this->logActivity($locked, ActivityType::CleanedPoop, null, $actor?->id ?? $locked->user_id);

            return $this->result(ActionResult::ACCEPTED, $locked);
        });
    }

    /**
     * "Pospravi in daj igračo" (M5-R02, David 2026-10-06): the child tidies
     * up what the dog chewed and gives it a toy — every open chewing event
     * is resolved; hygiene back to 100 % unless a poop / accident is still
     * open. Nothing to tidy up → unchanged (idempotent repeat).
     */
    public function resolveChewing(Pet $pet, ?User $actor = null): ActionResult
    {
        return $this->withLockedPet($pet, ActivityType::ResolvedChewing, function (Pet $locked) use ($actor): ActionResult {
            $now = now()->startOfSecond();

            if ($reason = $locked->actionLockReasonFor($actor)) {
                return $this->locked($locked, $reason);
            }

            $this->decay->catchUpLocked($locked);

            if ($this->hygieneEvents->settleChewing($locked, $now, $locked->quietHours()) === 0) {
                return $this->unchanged(ActionResult::UNCHANGED, $locked);
            }

            $this->restoreHygieneIfResolved($locked, $this->hygieneEvents->openEvents($locked)->isNotEmpty(), $now);

            $this->logActivity($locked, ActivityType::ResolvedChewing, null, $actor?->id ?? $locked->user_id);

            return $this->result(ActionResult::ACCEPTED, $locked);
        });
    }

    /**
     * "Pelji ven" (M5-R02, David 2026-10-06): a puppy's bladder clock
     * restarts now (BehaviourEventService). Only for a pet with a bladder
     * clock — behaviour events enabled, puppy stage (else 422
     * take_out_not_needed, exactly when `behaviour.take_out` is null). An accident that is
     * already due happens first (decay catch-up). A second take-out by
     * anyone within a minute is a double tap → unchanged. Allowed while a
     * mess is open (it is a different job) and in quiet hours.
     */
    public function takeOut(Pet $pet, ?User $actor = null): ActionResult
    {
        return $this->withLockedPet($pet, ActivityType::TookOutPet, function (Pet $locked) use ($actor): ActionResult {
            $now = now()->startOfSecond();

            if ($reason = $locked->actionLockReasonFor($actor)) {
                return $this->locked($locked, $reason);
            }

            $this->decay->catchUpLocked($locked);

            // Same rule as the payload (`behaviour.take_out` null ⇔ refused, PR #42 m2).
            if ($this->behaviour->pottyClock($locked, $locked->quietHours()) === null) {
                return $this->refused($locked, CareRefusal::TakeOutNotNeeded);
            }

            $recent = ActivityLog::where('pet_id', $locked->id)
                ->where('activity_type', ActivityType::TookOutPet->value)
                ->where('created_at', '>', $now->copy()->subSeconds(self::TAKE_OUT_DEDUPE_SECONDS))
                ->exists();
            if ($recent) {
                return $this->unchanged(ActionResult::UNCHANGED, $locked);
            }

            $this->behaviour->takeOut($locked, $now);
            $locked->saveQuietly();

            $this->logActivity($locked, ActivityType::TookOutPet, null, $actor?->id ?? $locked->user_id);

            return $this->result(ActionResult::ACCEPTED, $locked);
        });
    }

    /**
     * Start a training session (M5-R03, David 2026-10-06): the server
     * generates the schedule (TrainingService::start). Locks first (423),
     * then 422 training_not_available / training_session_active /
     * training_day_ending / training_daily_budget_used /
     * training_child_share_used (M5-R03b). `extra.session` = the
     * schedule for the app. One `PetUpdated('training_started')` (the payload
     * shows a running session). Broadcast only, no activity row (would need a
     * new activity type + timeline label; the routine is the completed session).
     */
    public function startTraining(Pet $pet, User $child, TrainingCommand $command, int $rules = TrainingService::RULES_V1): ActionResult
    {
        return $this->withLockedPet($pet, 'training_started', function (Pet $locked) use ($child, $command, $rules): ActionResult {
            $now = now();

            if ($reason = $locked->actionLockReasonFor($child)) {
                return $this->locked($locked, $reason);
            }

            // A missed day since the last tick decays progress first (same rule as the tick).
            $this->training->applyDecay($locked, $now);

            $started = $this->training->start($locked, $child, $command, $now, $rules);
            if ($started['refusal'] !== null) {
                return $this->refused($locked, $started['refusal'], $started['next_allowed_at']);
            }

            $locked->saveQuietly(); // learning factor drawn on the first session, decay pointer

            return $this->result(ActionResult::ACCEPTED, $locked, extra: [
                'session' => self::sessionPayload($started['session'], $locked->effectiveTimezone()),
            ]);
        });
    }

    /**
     * Finish a training session with the child's tap offsets (M5-R03): the
     * server scores them against its schedule, adds progress and logs one
     * `trained_pet` row (the day's training routine, value = correctly timed
     * praises). A repeat of a completed finish → `unchanged` with the stored
     * result. Refusals 422: training_not_available, training_session_invalid,
     * training_session_expired, training_session_not_over, training_invalid_taps,
     * training_session_interrupted (a lock began during the session — PR #53 m2).
     *
     * Rules v2 early end (GAMES_SPEC §4.1 Š3, `$endedAfterRound` 1): progress is saved, but
     * no `trained_pet` row is written — the day's routine counts only a full session; the
     * broadcast is still `trained_pet` (progress changed).
     *
     * School milestone (David 2026-11-28): when the session made the dog learn the command for
     * the first time, `extra.command_learned` = {command, learned_at} (else null), one
     * `command_learned` timeline row (actor = the child, value = TrainingCommand::code()) and
     * one parent push `command_learned` — never again for that pet + command. The broadcast
     * stays the one `trained_pet` (its training summary carries `learned_at`).
     *
     * @param  list<int>  $taps  ms since the session start
     */
    public function finishTraining(Pet $pet, User $child, string $sessionId, array $taps, ?int $endedAfterRound = null): ActionResult
    {
        return $this->withLockedPet($pet, ActivityType::TrainedPet->value, function (Pet $locked) use ($child, $sessionId, $taps, $endedAfterRound): ActionResult {
            $now = now();

            if ($reason = $locked->actionLockReasonFor($child)) {
                return $this->locked($locked, $reason);
            }

            $this->training->applyDecay($locked, $now);

            $finished = $this->training->finish($locked, $child, $sessionId, $taps, $now, $endedAfterRound);
            if ($finished['refusal'] !== null) {
                return $this->refused($locked, $finished['refusal']);
            }

            /** @var PetTrainingSession $session */
            $session = $finished['session'];
            $learnedAt = $finished['learned_at'];
            $extra = [
                'result' => self::resultPayload($session),
                // School milestone (David 2026-11-28): only the session that made the dog learn the
                // command for the first time; null otherwise. A repeat of that finish returns the same
                // object (read-only, QA #1737 M2) — the row and the push below are written once.
                'command_learned' => $learnedAt === null ? null : [
                    'command' => $session->command->value,
                    'learned_at' => $learnedAt->setTimezone($locked->effectiveTimezone())->toIso8601String(),
                ],
            ];
            if ($finished['repeat']) {
                return $this->unchanged(ActionResult::UNCHANGED, $locked, $extra);
            }

            $locked->saveQuietly();
            if ($finished['full']) {
                $this->logActivity($locked, ActivityType::TrainedPet, (int) ($session->result['successes'] ?? 0), $child->id);
            }
            if ($learnedAt !== null) {
                // Parent timeline row (actor = this child) + one parent push (queued after commit).
                $this->logActivity($locked, ActivityType::CommandLearned, $session->command->code(), $child->id);
                app(NotificationService::class)->commandLearned($locked, $session->command);
            }

            return $this->result(ActionResult::ACCEPTED, $locked, extra: $extra);
        });
    }

    /**
     * Play & cuddle (M5-R05, PLAY_CUDDLE_SPEC §12.5): the child finished a
     * ball game or a cuddle. Locks first (423, incl. this child's contract),
     * then 422 play_pet_sleeping (the pet sleeps — PetSleepService, ball
     * game and cuddle, M5-T02b; next_allowed_at = when it wakes), else
     * play_not_available (no play for this pet, or a mess to clean). Completes the shown
     * invitation of that kind or records a free play; the dog is happy for
     * `play.happy_minutes`; one timeline row per child + kind per merge
     * window. A repeat by the same child and kind within `play.repeat_seconds`
     * → unchanged. Never touches a metric, routine or score — except M5-R12:
     * a dog's ball round teaches fetch and, once learned, adds walk steps
     * (FetchService; `extra.play.fetch`, null for a cuddle / cat). One
     * `PetUpdated('play')` after commit. `extra.play` = what was recorded.
     */
    public function play(Pet $pet, User $child, PlayKind $kind): ActionResult
    {
        return $this->withLockedPet($pet, 'play', function (Pet $locked) use ($child, $kind): ActionResult {
            $now = now()->startOfSecond();

            if ($reason = $locked->actionLockReasonFor($child)) {
                return $this->locked($locked, $reason);
            }

            // Due messes / the midnight happen first (same as every action).
            $this->decay->catchUpLocked($locked);

            // M5-R06-04 (David 2026-10-08): the ball game is dog-only — a cat's play
            // is the wand game (its care routine); cuddles stay for both.
            if (! $this->play->kindAvailable($locked, $kind)) {
                return $this->refused($locked, CareRefusal::PlayNotAvailable);
            }

            // M5-T02b (David 2026-10-21): the sleeping pet is not disturbed — its own reason
            // (ball game and cuddle), next_allowed_at = when it wakes.
            if (($wakes = $this->play->sleepRefusalUntil($locked, $now)) !== null) {
                return $this->refused($locked, CareRefusal::PlayPetSleeping, $wakes);
            }
            if (! $this->play->canPlayNow($locked, $now)) {
                return $this->refused($locked, CareRefusal::PlayNotAvailable, $this->play->nextPlayAt($locked, $now));
            }
            // M5-T04 (David 2026-10-20): no clip = no start — never a half-working game.
            if (! $this->play->mediaReady($locked)) {
                return $this->refused($locked, CareRefusal::MediaNotReady);
            }

            $event = $this->play->complete($locked, $child, $kind, $now);
            if ($event === null) {
                return $this->unchanged(ActionResult::UNCHANGED, $locked);
            }

            // M5-R12 (David 2026-12-06): a dog's ball round teaches fetch; once learned it
            // covers part of today's walk (FetchService — share, daily cap, gap).
            $fetch = null;
            if ($kind === PlayKind::Play && $this->fetch->appliesTo($locked)) {
                $fetch = $this->fetch->recordRound($locked, $event, $now);
                if ($fetch['steps'] > 0) {
                    $this->addFetchSteps($locked, $child, $fetch['steps'], $now);
                }
            }

            $locked->saveQuietly();
            $this->play->recordTimeline($locked, $child, $kind, $now);

            return $this->result(ActionResult::ACCEPTED, $locked, acceptedSteps: $fetch['steps'] ?? 0, extra: [
                'play' => [
                    'kind' => $event->kind->value,
                    'source' => $event->source->value,
                    'fetch' => $fetch,
                ],
            ]);
        });
    }

    /**
     * M5-R12: steps a learned fetch round adds to the child's walk of today —
     * like a parent-logged walk (`manual_steps`, so a later health sync never
     * counts them twice) and marked `fetch_steps` (the walk illness ignores
     * them). Energy, the daily walk and `walked_pet` follow as for steps.
     * The caller saves the pet.
     */
    private function addFetchSteps(Pet $locked, User $child, int $steps, CarbonInterface $now): void
    {
        $today = $locked->localDate($now);
        $row = $this->childStepRow($locked, $child->id, $today);
        $row->forceFill([
            'steps' => (int) $row->steps + $steps,
            'manual_steps' => (int) $row->manual_steps + $steps,
            'fetch_steps' => (int) $row->fetch_steps + $steps,
        ])->save();

        $goal = $this->lifeStages->rulesOn($locked, $today, $this->breedConfigOf($locked))->stepGoal;
        $petCount = (int) $locked->daily_step_count;
        $newCount = $petCount + $steps;
        $locked->forceFill([
            'daily_step_count' => $newCount,
            'energy_level' => max((float) $locked->energy_level, self::energyForSteps($newCount, $goal)),
            'energy_zero_since' => null,
        ]);
        $locked->pet_state = $this->decay->derivePetState($locked, $now);
        if ($goal > 0 && $petCount < $goal && $newCount >= $goal) {
            $this->logActivity($locked, ActivityType::WalkedPet, $newCount, $child->id);
        }
    }

    /**
     * Puppy socialisation (M5-R17, David 2026-10-12): the child marks this
     * program week's "new experience" — a new person, another dog, a new
     * sound or a new place. Locks first (423), then 422
     * socialisation_not_available (no task this week) /
     * socialisation_week_done (next_allowed_at = the next puppy week, or
     * null) / socialisation_quiet_hours (next_allowed_at = their end). One
     * `socialised_pet` row (value = the experience code) and one
     * `PetUpdated('socialised_pet')`. Never a routine, score or metric.
     */
    public function socialise(Pet $pet, User $child, SocialisationExperience $experience): ActionResult
    {
        return $this->withLockedPet($pet, ActivityType::SocialisedPet, function (Pet $locked) use ($child, $experience): ActionResult {
            $now = now()->startOfSecond();

            if ($reason = $locked->actionLockReasonFor($child)) {
                return $this->locked($locked, $reason);
            }

            // Due messes / the midnight happen first (same as every action).
            $this->decay->catchUpLocked($locked);

            if (($refusal = $this->socialisation->refusal($locked, $now)) !== null) {
                return $this->refused($locked, $refusal['refusal'], $refusal['next_allowed_at']);
            }

            $this->logActivity($locked, ActivityType::SocialisedPet, $experience->code(), $child->id);

            return $this->result(ActionResult::ACCEPTED, $locked, extra: [
                'socialisation' => ['experience' => $experience->value],
            ]);
        });
    }

    /**
     * Cat wand play (M5-R06-04, CAT_SPEC §5.2): start a ~60 s session — the
     * server's schedule (pounces, the catch at the end) in `extra.session`.
     * Locks first (423), then 422 wand_not_available (a dog, no play data) /
     * needs_cleaning / wand_too_soon (next_allowed_at = end of the 2 h gap
     * after the last SUCCESSFUL session) / wand_session_active (another
     * child's game; next_allowed_at = its TTL) / wand_day_ending. The same
     * child's unfinished game is replaced (no penalty). One
     * `PetUpdated('wand_started')`; no activity row (the routine is the
     * successful session).
     */
    public function startWand(Pet $pet, User $child, int $rules = WandPlayService::RULES_V1): ActionResult
    {
        return $this->withLockedPet($pet, 'wand_started', function (Pet $locked) use ($child, $rules): ActionResult {
            $now = now();

            if ($reason = $locked->actionLockReasonFor($child)) {
                return $this->locked($locked, $reason);
            }

            // Due messes / the midnight (meter → 0) happen first.
            $this->decay->catchUpLocked($locked);

            $started = $this->wand->start($locked, $child, $now, $rules);
            if ($started['refusal'] !== null) {
                return $this->refused($locked, $started['refusal'], $started['next_allowed_at']);
            }

            if ($locked->isDirty()) {
                $locked->saveQuietly();
            }

            return $this->result(ActionResult::ACCEPTED, $locked, extra: [
                'session' => self::wandSessionPayload($started['session'], $locked->effectiveTimezone()),
            ]);
        });
    }

    /**
     * Finish a wand session with the feather moves the app saw
     * ({t: ms since start, away: bool}). The server judges participation
     * (WandPlayService::score): success → the session counts — play meter,
     * one `played_wand` row (the play routine, value = the session's number
     * of the day), the 2 h gap starts — status `accepted`; not enough →
     * `rejected` (200, nothing counts, no penalty, start again at once;
     * one `PetUpdated('wand_finished')` — the game ended).
     * `extra.result` = the verdict. A repeat → `unchanged` with the stored
     * result. 422 wand_not_available / wand_session_invalid /
     * wand_session_expired / wand_session_not_over / wand_invalid_moves /
     * wand_session_interrupted; 423 while locked.
     *
     * @param  list<array{t: int, away: bool}>  $moves
     * @param  list<int>  $releases  the simple hunt's let-go moments (rules 3)
     */
    public function finishWand(Pet $pet, User $child, string $sessionId, array $moves, array $releases = []): ActionResult
    {
        return $this->withLockedPet($pet, ActivityType::PlayedWand, function (Pet $locked) use ($child, $sessionId, $moves, $releases): ActionResult {
            $now = now();

            if ($reason = $locked->actionLockReasonFor($child)) {
                return $this->locked($locked, $reason);
            }

            $this->decay->catchUpLocked($locked);

            $finished = $this->wand->finish($locked, $child, $sessionId, $moves, $now, $releases);
            if ($finished['refusal'] !== null) {
                return $this->refused($locked, $finished['refusal']);
            }

            /** @var PetCareSession $session */
            $session = $finished['session'];
            $extra = ['result' => self::wandResultPayload($session)];
            if ($finished['repeat']) {
                return $this->unchanged(ActionResult::UNCHANGED, $locked, $extra);
            }
            if (! $finished['counted']) {
                // Nothing counts, but the running game ended (QA: siblings / parents
                // must not keep seeing session_running) → one `wand_finished`.
                if ($locked->isDirty()) {
                    $locked->saveQuietly();
                }

                return new ActionResult(
                    status: ActionResult::REJECTED,
                    dailyStepCount: (int) $locked->daily_step_count,
                    energyLevel: $locked->displayMetric('energy_level'),
                    hygieneLevel: $locked->displayMetric('hygiene_level'),
                    extra: $extra,
                    broadcastAs: 'wand_finished',
                );
            }

            $number = $this->wand->applySuccess($locked, $session);
            $locked->pet_state = $this->decay->derivePetState($locked, $now);
            $locked->saveQuietly();
            $this->logActivity($locked, ActivityType::PlayedWand, $number, $child->id);

            return $this->result(ActionResult::ACCEPTED, $locked, extra: $extra);
        });
    }

    // ──────────────────────────────────────────────────────────────
    //  M5-R06-05 — cat litter, grooming, scratching
    // ──────────────────────────────────────────────────────────────

    /**
     * "Počisti pesek" (CAT_SPEC Q3): scoop every open litter use now (the
     * scoop mini-game runs in the app, like cleaning). Due uses / an expired
     * deadline happen first (decay catch-up). A scoop after a use's deadline
     * still empties the tray but its routine stays missed. Nothing to scoop
     * → unchanged; not a cat with litter rules → 422 litter_not_available.
     * Allowed while a mess is open (it is a different job) and in quiet hours.
     * Activity `scooped_litter` (value = uses scooped).
     */
    public function scoopLitter(Pet $pet, User $child): ActionResult
    {
        return $this->withLockedPet($pet, ActivityType::ScoopedLitter, function (Pet $locked) use ($child): ActionResult {
            $now = now()->startOfSecond();

            if ($reason = $locked->actionLockReasonFor($child)) {
                return $this->locked($locked, $reason);
            }
            $this->decay->catchUpLocked($locked);

            if (! $this->litter->appliesTo($locked)) {
                return $this->refused($locked, CareRefusal::LitterNotAvailable);
            }
            $scooped = $this->litter->scoop($locked, $now);
            if ($scooped === 0) {
                return $this->unchanged(ActionResult::UNCHANGED, $locked);
            }
            if ($locked->isDirty()) {
                $locked->saveQuietly();
            }
            $this->logActivity($locked, ActivityType::ScoopedLitter, $scooped, $child->id);

            return $this->result(ActionResult::ACCEPTED, $locked, extra: ['scooped' => $scooped]);
        });
    }

    /**
     * Start the weekly full litter change / a brushed cat's or dog's grooming (server-led
     * stroke mini-game, CatChoreService). Locks first (423); refusals 422
     * (`next_allowed_at` where it ends). One `PetUpdated('{kind}_started')`.
     */
    public function startChore(Pet $pet, User $child, CareSessionKind $kind): ActionResult
    {
        return $this->withLockedPet($pet, $kind->value.'_started', function (Pet $locked) use ($child, $kind): ActionResult {
            $now = now();

            if ($reason = $locked->actionLockReasonFor($child)) {
                return $this->locked($locked, $reason);
            }
            $this->decay->catchUpLocked($locked);

            $started = $this->chores->start($locked, $child, $kind, $now);
            if ($started['refusal'] !== null) {
                return $this->refused($locked, $started['refusal'], $started['next_allowed_at']);
            }
            if ($locked->isDirty()) {
                $locked->saveQuietly();
            }

            return $this->result(ActionResult::ACCEPTED, $locked, extra: [
                'session' => CareSessionPayload::chore($started['session'], $locked->effectiveTimezone()),
            ]);
        });
    }

    /**
     * Finish a litter change / grooming with the strokes the app saw ({t}).
     * Success → `accepted`: litter change → `changed_litter` (the week's
     * routine) and every open litter use scooped; grooming → `groomed_pet`
     * (value = its number in the program week) and a matted coat resolved.
     * Not enough → `rejected` (200, nothing counts, start again at once; one
     * `PetUpdated('{kind}_finished')`). A repeat → `unchanged`. 422
     * litter_not_available / grooming_not_available / care_session_*.
     *
     * @param  list<array{t: int}>  $strokes
     */
    public function finishChore(Pet $pet, User $child, CareSessionKind $kind, string $sessionId, array $strokes): ActionResult
    {
        $activity = $kind === CareSessionKind::LitterChange ? ActivityType::ChangedLitter : ActivityType::GroomedPet;

        return $this->withLockedPet($pet, $activity, function (Pet $locked) use ($child, $kind, $sessionId, $strokes, $activity): ActionResult {
            $now = now();

            if ($reason = $locked->actionLockReasonFor($child)) {
                return $this->locked($locked, $reason);
            }
            $this->decay->catchUpLocked($locked);

            $finished = $this->chores->finish($locked, $child, $kind, $sessionId, $strokes, $now);
            if ($finished['refusal'] !== null) {
                return $this->refused($locked, $finished['refusal']);
            }
            /** @var PetCareSession $session */
            $session = $finished['session'];
            $extra = ['result' => CareSessionPayload::choreResult($session)];
            if ($finished['repeat']) {
                return $this->unchanged(ActionResult::UNCHANGED, $locked, $extra);
            }
            if (! $finished['counted']) {
                return $this->rejectedSession($locked, $extra, $kind->value.'_finished');
            }

            $number = $this->chores->applySuccess($locked, $session, $now->copy()->startOfSecond());
            $locked->pet_state = $this->decay->derivePetState($locked, $now);
            $locked->saveQuietly();
            $this->logActivity($locked, $activity, $number, $child->id);

            return $this->result(ActionResult::ACCEPTED, $locked, extra: $extra);
        });
    }

    // ──────────────────────────────────────────────────────────────
    //  M5-R14 / R15 / R18 / R19 / R20 — breed care tasks
    // ──────────────────────────────────────────────────────────────

    /**
     * Start a breed care mini-game (teeth, folds, ears, nails — CareTaskService).
     * Locks first (423); refusals 422 (`next_allowed_at` where it ends). One
     * `PetUpdated('care_task_started')`.
     */
    public function startCareTask(Pet $pet, User $child, CareTask $task): ActionResult
    {
        return $this->withLockedPet($pet, 'care_task_started', function (Pet $locked) use ($child, $task): ActionResult {
            $now = now();

            if ($reason = $locked->actionLockReasonFor($child)) {
                return $this->locked($locked, $reason);
            }
            $this->decay->catchUpLocked($locked);

            $started = $this->careTasks->start($locked, $child, $task, $now);
            if ($started['refusal'] !== null) {
                return $this->refused($locked, $started['refusal'], $started['next_allowed_at']);
            }
            if ($locked->isDirty()) {
                $locked->saveQuietly();
            }

            return $this->result(ActionResult::ACCEPTED, $locked, extra: [
                'session' => CareSessionPayload::careTask($started['session'], $locked->effectiveTimezone()),
            ]);
        });
    }

    /**
     * Finish a breed care mini-game with the strokes / claw taps the app saw.
     * Success → `accepted` and the task's activity row (value = its number in
     * the period; the ledger slot, actor = the child). Not enough → `rejected`
     * (200, nothing counts, start again at once; one `PetUpdated('care_task_finished')`).
     * A repeat → `unchanged`. 422 care_task_not_available / care_session_*.
     *
     * @param  list<array{t: int}>  $strokes
     */
    public function finishCareTask(Pet $pet, User $child, CareTask $task, string $sessionId, array $strokes): ActionResult
    {
        $activity = $task->activityType();

        return $this->withLockedPet($pet, $activity, function (Pet $locked) use ($child, $task, $sessionId, $strokes, $activity): ActionResult {
            $now = now();

            if ($reason = $locked->actionLockReasonFor($child)) {
                return $this->locked($locked, $reason);
            }
            $this->decay->catchUpLocked($locked);

            $finished = $this->careTasks->finish($locked, $child, $task, $sessionId, $strokes, $now);
            if ($finished['refusal'] !== null) {
                return $this->refused($locked, $finished['refusal']);
            }
            /** @var PetCareSession $session */
            $session = $finished['session'];
            $extra = ['result' => CareSessionPayload::careTaskResult($session)];
            if ($finished['repeat']) {
                return $this->unchanged(ActionResult::UNCHANGED, $locked, $extra);
            }
            if (! $finished['counted']) {
                return $this->rejectedSession($locked, $extra, 'care_task_finished');
            }

            $number = $this->careTasks->numberInPeriod($locked, $task, $now->copy()->startOfSecond());
            if ($locked->isDirty()) {
                $locked->saveQuietly();
            }
            $this->logActivity($locked, $activity, $number, $child->id);

            return $this->result(ActionResult::ACCEPTED, $locked, extra: $extra);
        });
    }

    /**
     * M5-R18 / R20: the parent confirms a reminder (groomer visit, bath) "done"
     * for the current period — one activity row (actor = the parent, value = the
     * period's number). Never a routine, score or stat. Already confirmed in this
     * period → `unchanged`; no such reminder → 422 `care_task_not_available`.
     * Allowed while the pet is locked (it is the parent's errand). One
     * `PetUpdated('care_reminder_done')`.
     */
    public function confirmCareReminder(Pet $pet, User $parent, CareTask $task): ActionResult
    {
        return $this->withLockedPet($pet, $task->activityType(), function (Pet $locked) use ($parent, $task): ActionResult {
            $now = now()->startOfSecond();
            $reminder = $this->careTasks->reminderFor($locked, $task, $now);
            if ($reminder === null) {
                return $this->refused($locked, CareRefusal::CareTaskNotAvailable);
            }
            if ($reminder['done_at'] !== null) {
                return $this->unchanged(ActionResult::UNCHANGED, $locked);
            }
            $this->logActivity($locked, $task->activityType(), $reminder['period']['index'] + 1, $parent->id);

            return $this->result(ActionResult::ACCEPTED, $locked);
        });
    }

    /**
     * "Odnesi na praskalnik" (CAT_SPEC Q10): the child carries the cat to the
     * scratcher — the server's schedule says when it lands. 422
     * scratching_not_needed (no open scratching mess) /
     * scratching_session_active; 423 while locked. One
     * `PetUpdated('scratching_started')`.
     */
    public function startScratching(Pet $pet, User $child): ActionResult
    {
        return $this->withLockedPet($pet, 'scratching_started', function (Pet $locked) use ($child): ActionResult {
            $now = now();

            if ($reason = $locked->actionLockReasonFor($child)) {
                return $this->locked($locked, $reason);
            }
            $this->decay->catchUpLocked($locked);

            $started = $this->scratching->start($locked, $child, $now);
            if ($started['refusal'] !== null) {
                return $this->refused($locked, $started['refusal'], $started['next_allowed_at']);
            }
            if ($locked->isDirty()) {
                $locked->saveQuietly();
            }

            return $this->result(ActionResult::ACCEPTED, $locked, extra: [
                'session' => CareSessionPayload::scratching($started['session'], $locked->effectiveTimezone()),
            ]);
        });
    }

    /**
     * "… in pohvali" — the praise (`praise_ms` since the start, null = none).
     * In time (≥ min reaction, ≤ 3 s after the landing) → `accepted`: every
     * open scratching mess is resolved, hygiene back to 100 % unless another
     * mess is open, one `resolved_scratching` row. Otherwise → `rejected`
     * (200, no penalty, try again; never a punishment — C23). A repeat →
     * `unchanged`. 422 care_session_*; 423 while locked.
     */
    public function finishScratching(Pet $pet, User $child, string $sessionId, ?int $praiseMs): ActionResult
    {
        return $this->withLockedPet($pet, ActivityType::ResolvedScratching, function (Pet $locked) use ($child, $sessionId, $praiseMs): ActionResult {
            $now = now();

            if ($reason = $locked->actionLockReasonFor($child)) {
                return $this->locked($locked, $reason);
            }
            $this->decay->catchUpLocked($locked);

            $finished = $this->scratching->finish($locked, $child, $sessionId, $praiseMs, $now);
            if ($finished['refusal'] !== null) {
                return $this->refused($locked, $finished['refusal']);
            }
            /** @var PetCareSession $session */
            $session = $finished['session'];
            $extra = ['result' => CareSessionPayload::scratchingResult($session)];
            if ($finished['repeat']) {
                return $this->unchanged(ActionResult::UNCHANGED, $locked, $extra);
            }
            if (! $finished['counted']) {
                return $this->rejectedSession($locked, $extra, 'scratching_finished');
            }

            $at = $now->copy()->startOfSecond();
            if ($this->scratching->resolve($locked, $at) === 0) {
                // Resolved meanwhile (a sibling, the vet): nothing left to do.
                return $this->unchanged(ActionResult::UNCHANGED, $locked, $extra);
            }
            $this->restoreHygieneIfResolved($locked, $this->hygieneEvents->openEvents($locked)->isNotEmpty(), $at);
            $this->logActivity($locked, ActivityType::ResolvedScratching, null, $child->id);

            return $this->result(ActionResult::ACCEPTED, $locked, extra: $extra);
        });
    }

    /**
     * A session finished without counting: nothing changes, but the running
     * game ended → one broadcast so no app keeps showing it.
     *
     * @param  array<string, mixed>  $extra
     */
    private function rejectedSession(Pet $locked, array $extra, string $broadcastAs): ActionResult
    {
        if ($locked->isDirty()) {
            $locked->saveQuietly();
        }

        return new ActionResult(
            status: ActionResult::REJECTED,
            dailyStepCount: (int) $locked->daily_step_count,
            energyLevel: $locked->displayMetric('energy_level'),
            hygieneLevel: $locked->displayMetric('hygiene_level'),
            extra: $extra,
            broadcastAs: $broadcastAs,
        );
    }

    /**
     * The wand session as the app gets it on start (instants in the family tz).
     *
     * @return array{id: string, started_at: string, ends_at: string, expires_at: string, duration_ms: int, catch_at_ms: int, pounces_ms: list<int>, min_away_moves: int, segments: int, min_move_interval_ms: int, pounce_window_ms: int, rules_version?: int, stalk_ms?: int, first_cue_ms?: int, cue_window_ms?: int, after_catch_ms?: int, after_miss_ms?: int, max_cues?: int, catches_needed?: int, catch_clip_ms?: int}
     */
    public static function wandSessionPayload(PetCareSession $session, string $tz): array
    {
        $schedule = $session->schedule;

        return [
            'id' => $session->public_id,
            'started_at' => $session->started_at->copy()->setTimezone($tz)->toIso8601String(),
            // The catch: the game has run its course; finish from here on.
            'ends_at' => $session->ends_at->copy()->setTimezone($tz)->toIso8601String(),
            // Last moment a finish is accepted (TTL).
            'expires_at' => $session->expires_at->copy()->setTimezone($tz)->toIso8601String(),
            'duration_ms' => $session->duration_ms,
            'catch_at_ms' => (int) ($schedule['catch_at_ms'] ?? $session->duration_ms),
            'pounces_ms' => array_map('intval', array_values($schedule['pounces_ms'] ?? [])),
            // What the server checks at finish (the app may show progress).
            'min_away_moves' => (int) ($schedule['min_away_moves'] ?? 0),
            'segments' => (int) ($schedule['segments'] ?? 1),
            'min_move_interval_ms' => (int) ($schedule['min_move_interval_ms'] ?? 0),
            // An "away" move must follow each pounce within this window (QA M5-R06-04).
            'pounce_window_ms' => (int) ($schedule['pounce_window_ms'] ?? 0),
        ] + (WandPlayService::rulesOf($session) === WandPlayService::RULES_SIMPLE ? [
            // GAMES_SPEC §5.2 / §7.2: only for a simple-hunt session (a v1 payload stays byte for byte).
            // The app plays the same timeline as WandPlayService::simpleTimeline() from these numbers.
            'rules_version' => WandPlayService::RULES_SIMPLE,
        ] + WandPlayService::simpleParams((array) $schedule) : []);
    }

    /**
     * The server's verdict on finish.
     *
     * @return array{session_id: string, success: bool, reason: 'too_few_moves'|'not_spread'|'wrong_technique'|'missed_pounces'|'too_uniform'|'too_few_catches'|null, away_moves: int, toward_moves: int, segments_hit: int, segments: int, pounces_hit: int, pounces: int, rules_version?: int, stars?: int, min_stars?: int, max_stars?: int, cues?: list<array{cue_ms: int, caught: bool, release_ms: int|null}>, hint?: 'let_go'|null}
     */
    public static function wandResultPayload(PetCareSession $session): array
    {
        $r = $session->result ?? [];

        return [
            'session_id' => $session->public_id,
            'success' => (bool) ($r['success'] ?? false),
            'reason' => $r['reason'] ?? null,
            'away_moves' => (int) ($r['away_moves'] ?? 0),
            'toward_moves' => (int) ($r['toward_moves'] ?? 0),
            'segments_hit' => (int) ($r['segments_hit'] ?? 0),
            'segments' => (int) ($r['segments'] ?? 0),
            'pounces_hit' => (int) ($r['pounces_hit'] ?? 0),
            'pounces' => (int) ($r['pounces'] ?? 0),
        ] + (WandPlayService::rulesOf($session) === WandPlayService::RULES_SIMPLE ? [
            // GAMES_SPEC §5.3 / §5.4: only for a simple-hunt session. One ★ per catch.
            'rules_version' => WandPlayService::RULES_SIMPLE,
            'stars' => (int) ($r['stars'] ?? 0),
            'min_stars' => (int) ($r['min_stars'] ?? 0),
            'max_stars' => (int) ($r['max_stars'] ?? 0),
            'cues' => array_values(array_map(fn (array $c): array => [
                'cue_ms' => (int) ($c['cue_ms'] ?? 0),
                'caught' => (bool) ($c['caught'] ?? false),
                'release_ms' => isset($c['release_ms']) ? (int) $c['release_ms'] : null,
            ], array_filter((array) ($r['cues'] ?? []), 'is_array'))),
            // The one hint after a hunt that did not count (null when it did).
            'hint' => ($r['hint'] ?? null) === 'let_go' ? 'let_go' : null,
        ] : []);
    }

    /**
     * The session as the app gets it on start (instants in the family tz).
     *
     * @return array{id: string, command: 'sit'|'come'|'place'|'potty', started_at: string, ends_at: string, expires_at: string, duration_ms: int, praise_window_ms: int, min_reaction_ms: int, trials: list<array{index: int, cue_at_ms: int, obeys: bool, perform_at_ms?: int|null, obey_at_ms: int|null, window_end_ms: int|null, release_at_ms?: int|null}>, rules_version?: int, mask_ms?: int, round_break_ms?: int, round_breaks_ms?: list<int>, rounds?: list<array{round: int, first_index: int, last_index: int, start_ms: int, end_ms: int}>}
     */
    public static function sessionPayload(PetTrainingSession $session, string $tz): array
    {
        return [
            'id' => $session->public_id,
            'command' => $session->command->value,
            'started_at' => $session->started_at->copy()->setTimezone($tz)->toIso8601String(),
            // The schedule has run its course; finish from here on.
            'ends_at' => $session->ends_at->copy()->setTimezone($tz)->toIso8601String(),
            // Last moment a finish is accepted (TTL).
            'expires_at' => $session->expires_at->copy()->setTimezone($tz)->toIso8601String(),
            'duration_ms' => $session->duration_ms,
            'praise_window_ms' => (int) $session->schedule['praise_window_ms'],
            // A praise earlier than obey_at + this counts as too early (human reaction floor).
            'min_reaction_ms' => (int) ($session->schedule['min_reaction_ms'] ?? TrainingService::MIN_REACTION_MS),
            'trials' => TrainingService::trialsOf($session->schedule),
            // GAMES_SPEC §7.3: rules-v2 keys (none for a v1 session — byte for byte).
            ...TrainingService::v2KeysOf((array) $session->schedule),
        ];
    }

    /**
     * The scored session on finish.
     *
     * @return array{session_id: string, command: 'sit'|'come'|'place'|'potty', successes: int, obeyed: int, trials: list<array{index: int, obeys: bool, outcome: 'in_time'|'too_early'|'too_late'|'no_praise'|'waited'|'praised_without_obeying', tap_ms: int|null}>, progress_before: int, progress_after: int, progress_gain: float, rules_version?: int, ended_after_round?: int|null, counts_for_routine?: bool}
     */
    public static function resultPayload(PetTrainingSession $session): array
    {
        $before = (float) $session->progress_before;
        $gain = (float) $session->progress_gain;

        return [
            'session_id' => $session->public_id,
            'command' => $session->command->value,
            'successes' => (int) ($session->result['successes'] ?? 0),
            'obeyed' => (int) ($session->result['obeyed'] ?? 0),
            'trials' => $session->result['trials'] ?? [],
            'progress_before' => Pet::displayValue($before),
            'progress_after' => Pet::displayValue($before + $gain),
            // Precise gain in percentage points (rounded to 0.01 for display).
            'progress_gain' => round($gain, 2),
            // GAMES_SPEC §4.1 Š3: rules-v2 only — 1 = stopped after round 1 (null = full), and
            // whether it counts for the day's »Šolanje« routine (only a full session does).
            ...(TrainingService::rulesOf((array) $session->schedule) === TrainingService::RULES_V2 ? [
                'rules_version' => TrainingService::RULES_V2,
                'ended_after_round' => isset($session->result['ended_after_round']) ? (int) $session->result['ended_after_round'] : null,
                'counts_for_routine' => ($session->result['ended_after_round'] ?? null) === null,
            ] : []),
        ];
    }

    /**
     * After a mess was resolved: hygiene 100 % and its neglect clock cleared
     * once no mess of any kind is open (M5-R02); the pet state follows.
     */
    private function restoreHygieneIfResolved(Pet $locked, bool $stillOpen, CarbonInterface $now): void
    {
        if (! $stillOpen) {
            $locked->forceFill([
                'hygiene_level' => 100.0,
                'hygiene_zero_since' => null,
            ]);
        }
        $locked->pet_state = $this->decay->derivePetState($locked, $now);
        $locked->saveQuietly();
    }

    /**
     * Feed the dog (PRODUCT_SPEC §5): inside a breed feed window
     * (family-local), one feed per window, hunger → 100 %. Emergency meal
     * (M3-12): also outside a window while hunger shows ≤ 20 % — the same
     * `fed_pet` row, which lies outside every window, so the ledger keeps
     * the window missed; the next window stays feedable unless it starts within
     * CareScheduleService::EMERGENCY_COVERS_NEXT_MINUTES — then the meal counts
     * as that window's meal (David 2026-10-20). Refused while the
     * mess isn't cleaned (hygiene shows 0 %, PRODUCT_SPEC §8). Rules:
     * CareScheduleService::feedCheck(). Activity value = hunger shown before
     * feeding.
     */
    public function feed(Pet $pet, ?User $actor = null): ActionResult
    {
        return $this->withLockedPet($pet, ActivityType::FedPet, function (Pet $locked) use ($actor): ActionResult {
            $now = now()->startOfSecond();

            if ($reason = $locked->actionLockReasonFor($actor)) {
                return $this->locked($locked, $reason);
            }

            // Decay owed since the last tick applies to the old value.
            $this->decay->catchUpLocked($locked);

            $check = $this->schedule->feedCheck($locked, $this->breedConfigOf($locked), $now);
            if (! $check->allowed) {
                return $this->refused($locked, $check->refusal ?? CareRefusal::OutsideFeedWindow, $check->nextAllowedAt);
            }

            $before = $locked->displayMetric('hunger_level');
            $locked->forceFill([
                'hunger_level' => 100.0,
                'hunger_zero_since' => null,
            ]);
            $locked->pet_state = $this->decay->derivePetState($locked, $now);
            $locked->saveQuietly();

            $this->logActivity($locked, ActivityType::FedPet, $before, $actor?->id ?? $locked->user_id);

            // M3-12: the app words an emergency meal honestly ("doesn't count as on time").
            // David 2026-10-20: an emergency meal close to the next window also counts
            // as that window's meal — `covers_window` tells the app which one.
            $covered = $check->isEmergency()
                ? $this->schedule->windowCoveredAt($locked, $this->breedConfigOf($locked), $now)
                : null;

            return $this->result(ActionResult::ACCEPTED, $locked, extra: [
                'feed_mode' => $check->mode,
                'covers_window' => $covered !== null
                    ? ['start' => $covered[0]->format('H:i'), 'end' => $covered[1]->format('H:i')]
                    : null,
            ]);
        });
    }

    /**
     * Fresh water (PRODUCT_SPEC §5, M5-F11 "Dolij, ko se prazni"): no daily cap —
     * live thirst shows ≤ breed water_refill_below and at least
     * water_min_gap_minutes since the last refill, thirst → 100 %. Refused while the mess isn't cleaned.
     * Activity value = thirst shown before the refill.
     */
    public function water(Pet $pet, ?User $actor = null): ActionResult
    {
        return $this->withLockedPet($pet, ActivityType::WateredPet, function (Pet $locked) use ($actor): ActionResult {
            $now = now()->startOfSecond();

            if ($reason = $locked->actionLockReasonFor($actor)) {
                return $this->locked($locked, $reason);
            }

            $this->decay->catchUpLocked($locked);

            $check = $this->schedule->waterCheck($locked, $this->breedConfigOf($locked), $now);
            if (! $check->allowed) {
                return $this->refused($locked, $check->refusal ?? CareRefusal::WaterTooSoon, $check->nextAllowedAt);
            }

            $before = $locked->displayMetric('thirst_level');
            $locked->forceFill([
                'thirst_level' => 100.0,
                'thirst_zero_since' => null,
            ]);
            $locked->pet_state = $this->decay->derivePetState($locked, $now);
            $locked->saveQuietly();

            $this->logActivity($locked, ActivityType::WateredPet, $before, $actor?->id ?? $locked->user_id);

            return $this->result(ActionResult::ACCEPTED, $locked);
        });
    }

    /**
     * Store the child's signed responsibility contract (PRODUCT_SPEC §3):
     * once per pet, server time as signed_at. A second signature is refused
     * (CareRefusal::ContractAlreadySigned → 409); the first one stays.
     * The caller validated the signature (SignContractRequest).
     *
     * Contract before birth (David 2026-10-04, M1-07b): for an unborn pet
     * the signature is the birth — in the same transaction, under the same
     * row lock, `born_at` = signed_at, metrics 100 %, every clock starts now
     * (Pet::giveBirth). The only lock it passes is `contract_required`; a
     * hard stop / inactive pet is still 423. A pet born before M1-07b
     * (grandfathered) can sign later; that only stores the contract.
     * One `PetUpdated('signed_contract')` after commit.
     *
     * Shared pet (M2-01): one contract per (pet, child). The pet is born at
     * the FIRST contract; a child who joins later signs their own (no
     * rebirth) and is locked with contract_required until then. The same
     * child signing twice → 409.
     */
    public function signContract(Pet $pet, User $child, string $format, string $signature): ActionResult
    {
        // M3-13: a purchase made before the birth that is still unassigned pays
        // this pet first (own transaction, lock order family → pet → credit), so
        // the birth below is not locked. Only when this contract will proceed
        // (QA PR #83 m2): an unborn pet whose only lock for this child is the
        // contract itself, and no contract of this child yet. A race between
        // this pre-check and the locked birth only means the credit pays a pet
        // that is the family's only unpaid one anyway.
        $fresh = $pet->fresh();
        if ($fresh !== null && $fresh->isUnborn()
            && $fresh->actionLockReasonFor($child) === PetLockReason::ContractRequired
            && ! PetContract::where('pet_id', $fresh->id)->where('user_id', $child->id)->exists()) {
            $this->credits->assignAvailableBeforeBirth($fresh);
        }

        return $this->withLockedPet($pet, ActivityType::SignedContract, function (Pet $locked) use ($child, $format, $signature): ActionResult {
            $lockReason = $locked->actionLockReasonFor($child);
            if ($lockReason !== null && $lockReason !== PetLockReason::ContractRequired) {
                return $this->locked($locked, $lockReason);
            }

            if (PetContract::where('pet_id', $locked->id)->where('user_id', $child->id)->exists()) {
                return $this->refused($locked, CareRefusal::ContractAlreadySigned);
            }

            $now = now()->startOfSecond();

            PetContract::create([
                'pet_id' => $locked->id,
                'user_id' => $child->id,
                'signature_format' => $format,
                'signature' => $signature,
                'signed_at' => $now,
            ]);

            if ($locked->isUnborn()) {
                // M3-13: no free trial — giveBirth() sets trial_ends_at = birth.
                $locked->giveBirth($now);
                $locked->pet_state = $this->decay->derivePetState($locked, $now);
                $locked->saveQuietly();
                // M3-13 (David 2026-10-08): an unpaid challenge waits for the purchase
                // from birth on — locked now, so the program clock never runs unpaid.
                $this->challenges->lockAtBirth($locked, $now);

                // State videos start at birth (M4-03, 2026-10-05): queued after the commit,
                // once the reference image is stored (else StorePetMedia queues them later).
                $petId = $locked->id;
                DB::afterCommit(function () use ($petId): void {
                    try {
                        $born = Pet::find($petId);

                        if ($born !== null) {
                            // M5-T06: the preparation starts at birth when media are still
                            // missing (before queueing, so even a fast queue can't skip it).
                            app(PetPreparationService::class)->begin($born, PetPreparationService::BEGIN_BIRTH);
                            app(PetMediaService::class)->queueStateVideos($born);
                        }
                    } catch (\Throwable $e) {
                        // The contract is signed either way; media:backfill can catch up.
                        Log::error('signContract: state videos not queued', ['pet_id' => $petId, 'error' => $e->getMessage()]);
                        report($e);
                    }
                });
            }

            $this->logActivity($locked, ActivityType::SignedContract, null, $child->id);

            return $this->result(ActionResult::ACCEPTED, $locked);
        });
    }

    /**
     * Run $action on a freshly locked copy of the pet, copy the result back
     * into $pet and broadcast once after commit if something changed.
     *
     * @param  Closure(Pet): ActionResult  $action
     */
    private function withLockedPet(Pet $pet, ActivityType|string $activity, Closure $action): ActionResult
    {
        $eventType = $activity instanceof ActivityType ? $activity->value : $activity;

        $work = function () use ($pet, $action): array {
            $locked = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();
            // An illness that ended before the next tick: fresh start first,
            // so the action sees the recovered pet.
            $recovered = $locked->recoverFromIllnessIfDue(now()->startOfSecond());
            $dayBefore = $locked->last_step_reset_at?->toIso8601String();
            $shownBefore = $this->shownState($locked);

            $result = $action($locked);
            if ($recovered && $locked->isDirty()) {
                $locked->saveQuietly();
            }

            // The action closed the previous local day (steps / energy → 0,
            // maybe a walk illness planned) or caught up decay that changed
            // what the child sees, even if the action itself was refused.
            $dayClosed = $dayBefore !== $locked->last_step_reset_at?->toIso8601String();
            $shownChanged = $shownBefore !== $this->shownState($locked);

            return [$locked, $result, $recovered || $dayClosed || $shownChanged];
        };

        /** @var array{0: Pet, 1: ActionResult, 2: bool} $outcome */
        $outcome = DB::transactionLevel() > 0 ? $work() : DB::transaction($work);
        [$locked, $result, $bookkeeping] = $outcome;

        $pet->setRawAttributes($locked->getAttributes(), true);

        // One broadcast after commit: the action's own event, or a plain
        // metric_changed for a recovery / midnight reset / decay catch-up
        // the action applied.
        if ($result->changed()) {
            PetUpdated::afterCommit($locked, $eventType);
        } elseif ($result->broadcastAs !== null) {
            PetUpdated::afterCommit($locked, $result->broadcastAs);
        } elseif ($bookkeeping) {
            PetUpdated::afterCommit($locked, 'metric_changed');
        }

        return $result;
    }

    /**
     * Persist bookkeeping (e.g. a midnight reset, illness recovery) without
     * counting as an action.
     */
    /**
     * @param  array<string, mixed>  $extra
     */
    private function unchanged(string $status, Pet $locked, array $extra = []): ActionResult
    {
        if ($locked->isDirty()) {
            $locked->saveQuietly();
        }

        return $this->result($status, $locked, extra: $extra);
    }

    /**
     * Hard stop / illness / inactive / game over / contract required:
     * nothing is changed (a due recovery was already applied by withLockedPet).
     */
    private function locked(Pet $locked, PetLockReason $reason): ActionResult
    {
        return $this->result(ActionResult::LOCKED, $locked, lockReason: $reason);
    }

    /**
     * Today's step row of one child on this pet (caller holds the pet lock).
     * Steps the pet already counts that no child row explains (recorded
     * before per-child steps existed) are given to the primary caretaker.
     */
    private function childStepRow(Pet $locked, ?int $actorId, string $today): PetDailyStep
    {
        $rows = PetDailyStep::where('pet_id', $locked->id)->where('local_date', $today)->get();
        $untracked = (int) $locked->daily_step_count - (int) $rows->sum('steps');

        if ($untracked > 0 && $locked->user_id !== null) {
            $primary = $rows->firstWhere('user_id', $locked->user_id)
                ?? new PetDailyStep(['pet_id' => $locked->id, 'user_id' => $locked->user_id, 'local_date' => $today, 'steps' => 0]);
            $primary->forceFill([
                'steps' => (int) $primary->steps + $untracked,
                'last_sync_at' => $primary->last_sync_at ?? $locked->last_step_sync_at,
            ])->save();
            $rows = $rows->reject(fn (PetDailyStep $r) => (int) $r->user_id === (int) $locked->user_id)->push($primary);
        }

        return $rows->firstWhere('user_id', $actorId)
            ?? new PetDailyStep(['pet_id' => $locked->id, 'user_id' => $actorId, 'local_date' => $today, 'steps' => 0]);
    }

    /**
     * A game rule refuses the action; bookkeeping done so far (decay
     * catch-up, midnight) is still saved.
     */
    private function refused(Pet $locked, CareRefusal $refusal, ?CarbonInterface $nextAllowedAt = null): ActionResult
    {
        if ($locked->isDirty()) {
            $locked->saveQuietly();
        }

        return $this->result(ActionResult::REFUSED, $locked, refusal: $refusal, nextAllowedAt: $nextAllowedAt);
    }

    private function result(
        string $status,
        Pet $pet,
        int $acceptedSteps = 0,
        ?PetLockReason $lockReason = null,
        ?CareRefusal $refusal = null,
        ?CarbonInterface $nextAllowedAt = null,
        array $extra = [],
    ): ActionResult {
        return new ActionResult(
            status: $status,
            acceptedSteps: $acceptedSteps,
            dailyStepCount: (int) $pet->daily_step_count,
            energyLevel: $pet->displayMetric('energy_level'),
            hygieneLevel: $pet->displayMetric('hygiene_level'),
            lockReason: $lockReason,
            refusal: $refusal,
            nextAllowedAt: $nextAllowedAt,
            extra: $extra,
        );
    }

    /**
     * What the child / parent sees of the pet (displayed metrics and state);
     * decides whether bookkeeping inside an action needs a broadcast.
     *
     * @return array<string, mixed>
     */
    private function shownState(Pet $pet): array
    {
        return array_merge($pet->displayMetrics(), [
            'pet_state' => $pet->pet_state?->value,
            'escalation_level' => (int) $pet->escalation_level,
            'is_ill' => $pet->isIll(),
        ]);
    }

    /**
     * Energy (0–100, precise) for a number of steps and a goal:
     * min(100, steps / goal × 100); a goal of 0 means "no walk needed".
     */
    public static function energyForSteps(int $steps, int $goal): float
    {
        if ($goal <= 0) {
            return 100.0;
        }

        return min(100.0, max(0, $steps) / $goal * 100);
    }

    private function breedConfigOf(Pet $pet): BreedConfig
    {
        return $pet->breedConfig()
            ?? throw new RuntimeException("No breed config for pet {$pet->id}.");
    }

    /**
     * One activities_log row per applied action. Created without model events:
     * the action broadcasts once itself after commit.
     */
    private function logActivity(Pet $pet, ActivityType $type, ?int $value, ?int $actorId): void
    {
        ActivityLog::withoutEvents(fn () => ActivityLog::create([
            'pet_id' => $pet->id,
            'actor_user_id' => $actorId,
            'activity_type' => $type->value,
            'value' => $value,
        ]));
    }
}
