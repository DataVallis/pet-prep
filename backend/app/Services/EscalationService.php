<?php

namespace App\Services;

use App\Enums\ActivityType;
use App\Enums\PushType;
use App\Events\PetUpdated;
use App\Models\ActivityLog;
use App\Models\Pet;
use App\Models\PetDailyWalk;
use App\Models\QuietHours;
use App\Services\GameLoop\PetLoopGuard;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * EscalationService — 3-Tier Escalation Matrix & Neglect Mechanics
 *
 * Phase 1 (Soft Warning at 30%): push to every caretaker child
 *   "Tvoj kuža te milo gleda in kaže na posodo s hrano." (per metric)
 *
 * Phase 2 (Critical Alert at 10%): high-priority push with sound (Android
 *   channel "alarm") to every caretaker child
 *
 * Phase 3 (Parent Intervention at 0% for >1 hour, counted outside quiet hours
 *   — David 2026-12-11): Reverb event + push to every parent: "Vaš otrok danes ni poskrbel za psa."
 *
 * Pushes (M3-02) go through NotificationService::escalation() — one call per
 * escalation step, inside this per-pet transaction; it applies quiet hours
 * (no pushes), the duplicate guard and the recipients (FamilyService), and
 * queues the Expo send after commit.
 *
 * Severe Neglect:
 *   Illness State: hygiene at 0% for >=6 hours counted outside quiet hours,
 *     or no walk at all yesterday (daily walk rule: DailyWalkService plans
 *     the start at the end of the night's quiet hours)
 *     → Pet state = SICK, 12-hour action lockout; afterwards a fresh start
 *       (Pet::recoverFromIllnessIfDue: hygiene 100 %, clocks restart);
 *       push to parents + caretakers
 *
 *   Neither happens after the challenge / chapter is over (M6-C09, ChapterService::careFinished).
 *
 *   Game Over / Virtual Shelter Protocol: hunger, thirst or hygiene at 0% for
 *     24 continuous hours → Lock pet session, is_active = false, notify parent
 *
 * Energy (daily walk, David 2026-10-03) has no hourly neglect clock: no
 * phase 3, no 6 h illness and no game over from energy. Since the PR #35
 * re-review energy is not on the phase ladder at all: energy ≤ 30 % outside
 * quiet hours only asks NotificationService::walkReminder() (at most one
 * walk reminder per family-local day, its own timing rules);
 * escalation_level follows hunger / thirst / hygiene only.
 */
class EscalationService
{
    /**
     * Escalation level thresholds (percentage of metric).
     */
    public const SOFT_WARNING_THRESHOLD = 30;

    public const CRITICAL_ALERT_THRESHOLD = 10;

    public const PARENT_INTERVENTION_HOURS = 1;

    /**
     * Neglect thresholds (hours at 0%).
     */
    public const ILLNESS_HOURS = 6;

    public const GAME_OVER_HOURS = 24;

    /**
     * Illness lockout duration in hours.
     */
    public const ILLNESS_LOCKOUT_HOURS = 12;

    /**
     * Process escalation checks for all active pets.
     * Called every minute by the scheduler after decay processing.
     *
     * Per-pet isolation (David 2026-11-04): each pet runs in its own
     * transaction (a savepoint inside a caller's); an exception rolls back
     * only that pet, goes to PetLoopGuard and the loop continues — one
     * throwing pet never leaves another pet's level stale.
     *
     * @return array{processed: int, escalated: int, failed: int}
     */
    public function processAllActivePets(): array
    {
        // IDs only: every pet is re-read under its row lock when its turn
        // comes, so a child action or hard stop made in the meantime is seen.
        // Unborn pets (contract not signed, M1-07b) have nothing to escalate.
        $petIds = Pet::born()
            ->where('is_active', true)
            ->where('is_game_over', false)
            ->orderBy('id')
            ->pluck('id');

        $processed = 0;
        $escalated = 0;
        $failed = 0;

        foreach ($petIds as $petId) {
            try {
                $wasEscalated = $this->processPetEscalationById($petId, isolated: true);
            } catch (Throwable $e) {
                $failed++;
                app(PetLoopGuard::class)->failed('escalation', (int) $petId, $e);

                continue;
            }
            if ($wasEscalated === null) {
                continue; // deleted in the meantime
            }

            $processed++;
            if ($wasEscalated) {
                $escalated++;
            }
        }

        return ['processed' => $processed, 'escalated' => $escalated, 'failed' => $failed];
    }

    /**
     * Process escalation checks for a single pet.
     *
     * Same row-lock rule as the decay tick (backend/CLAUDE.md): the given
     * model is only used for its ID — the row is re-read with
     * `SELECT … FOR UPDATE` in a per-pet transaction and every decision is
     * made from that fresh row, so a concurrent clean() / feed / hard stop is
     * never overwritten or ignored. The result is copied back into $pet.
     * Each escalation step taken emits exactly one PetUpdated after commit
     * (M1-08); a tick takes at most one step per pet.
     *
     * @return bool True if an escalation action was taken.
     */
    public function processPetEscalation(Pet $pet): bool
    {
        return $this->processPetEscalationById($pet->id, $pet) ?? false;
    }

    /**
     * @return bool|null Null if the pet no longer exists.
     */
    private function processPetEscalationById(int $petId, ?Pet $target = null, bool $isolated = false): ?bool
    {
        $work = function () use ($petId): array {
            $locked = Pet::whereKey($petId)->lockForUpdate()->first();
            if (! $locked) {
                return [null, false];
            }

            return [$locked, $this->escalateLockedPet($locked)];
        };

        // Own transaction from the scheduler; inside a caller's transaction
        // the lock lives until that one commits (see PetDecayService).
        // In the per-pet loop ($isolated) always a transaction / savepoint, so a
        // failing pet rolls back alone (PetLoopGuard).
        [$locked, $escalated] = DB::transactionLevel() > 0 && ! $isolated ? $work() : DB::transaction($work);

        if (! $locked) {
            return null;
        }

        if ($target) {
            $target->setRawAttributes($locked->getAttributes(), true);
        }

        return $escalated;
    }

    /**
     * Escalation for a pet whose row the caller holds locked.
     */
    private function escalateLockedPet(Pet $pet): bool
    {
        if (! $pet->is_active || $pet->is_game_over || $pet->isUnborn()) {
            return false;
        }

        // M1-02: hard stop and illness freeze the neglect clocks — no new
        // escalation, illness or game over while frozen. (Illness still ends
        // by itself when illness_until passes.)
        if ($pet->isFrozen()) {
            return false;
        }

        // An illness that ended without a model event: fresh start
        // (recovery); a stale frozen_at: shift *_zero_since.
        $pet->thawIfDue();

        // M6-C09 (David 2026-12-26): once the challenge / chapter is over the pet can no
        // longer fall ill or go to the shelter; of the ladder only the soft reminder stays.
        $finished = app(ChapterService::class)->careFinished($pet);

        // Check for game over first (highest priority)
        if (! $finished && $this->checkGameOver($pet)) {
            return true;
        }

        // Check for illness state
        if (! $finished && $this->checkIllness($pet)) {
            return true;
        }

        // Check 3-tier escalation matrix (hunger / thirst / hygiene only)
        $isQuiet = $pet->quietHours()?->isQuietNow() ?? false;
        $escalated = $this->checkEscalationMatrix($pet, $finished);

        // Energy = the daily walk, outside the ladder (PR #35 re-review): a
        // separate, at most daily walk reminder; no level, no log row, no
        // broadcast (the HUD shows low_energy from the metric itself).
        // M5-R06-04: for a cat energy is the play meter → the daily play reminder.
        if (! $isQuiet && $pet->displayMetric('energy_level') <= self::SOFT_WARNING_THRESHOLD) {
            if ($pet->isCat()) {
                $this->notifications()->playReminder($pet);
            } else {
                $this->notifications()->walkReminder($pet);
            }
        }
        // M5-R02 morning rule: the night just ended — the puppy must go out soon.
        if (! $isQuiet && ! $pet->isCat() && $pet->behaviourEventsEnabled()) {
            $this->notifications()->takeOutReminder($pet);
        }
        // M5-R06-05: the cat's tray is due to be scooped within the hour.
        if (! $isQuiet && $pet->isCat()) {
            $this->notifications()->litterReminder($pet);
        }

        return $escalated;
    }

    // ──────────────────────────────────────────────────────────────
    //  3-Tier Escalation Matrix
    // ──────────────────────────────────────────────────────────────

    /**
     * Check and trigger the appropriate escalation tier based on metric levels.
     *
     * @param  bool  $finished  M6-C09: the challenge / chapter is over — only phase 1 (the soft
     *                          reminder), no critical alert (»or it will get sick«) and no parent alarm.
     * @return bool True if an escalation was triggered or changed.
     */
    private function checkEscalationMatrix(Pet $pet, bool $finished = false): bool
    {
        // Thresholds compare the value the child sees (rounded half up,
        // Pet::displayMetric): 30.4 shows 30 % → phase 1 (decision 2026-10-03).
        // Energy is not on this ladder (daily walk → separate walk reminder,
        // PR #35 re-review), so a low walk never blocks a hunger alarm.
        $lowestMetric = $this->lowestDisplayedMetric($pet);
        $currentLevel = $pet->escalation_level;

        // Phase 3: 0% for >1 hour — Parent WebSocket alarm
        $zeroMetric = $finished ? null : $this->metricAtZeroForHours($pet, self::PARENT_INTERVENTION_HOURS);
        if ($zeroMetric !== null) {
            if ($currentLevel < 3) {
                $this->triggerPhase3ParentAlarm($pet, $zeroMetric);

                return true;
            }

            return false;
        }

        // Phase 3 is over once no metric has shown 0 % for more than 1 h
        // (fix 2026-11-04, »Nujno« on the parent dashboard): the ladder steps
        // down to the phase that applies NOW instead of keeping level 3 until
        // every metric is back above 30 %. No push for a step down; a new
        // 0 % > 1 h later is a new phase-3 alarm.
        if ($currentLevel >= 3) {
            $level = min(self::phaseFor($lowestMetric), $finished ? 1 : 2);
            $pet->update(['escalation_level' => $level]);
            PetUpdated::afterCommit($pet, 'escalation_reset');
            Log::info('EscalationService: phase 3 ended — ladder stepped down', [
                'pet_id' => $pet->id,
                'level' => $level,
            ]);

            return true;
        }

        // Phase 2: Critical Alert at 10%
        if (! $finished && $lowestMetric <= self::CRITICAL_ALERT_THRESHOLD) {
            if ($currentLevel < 2) {
                $this->triggerPhase2CriticalAlert($pet, $this->lowestMetricKey($pet));

                return true;
            }

            return false;
        }

        // Phase 1: Soft Warning at 30%
        if ($lowestMetric <= self::SOFT_WARNING_THRESHOLD) {
            if ($currentLevel < 1) {
                $this->triggerPhase1SoftWarning($pet, $this->lowestMetricKey($pet));

                return true;
            }

            return false;
        }

        // No escalation needed — reset level if metrics recovered
        if ($currentLevel > 0) {
            $pet->update(['escalation_level' => 0]);
            PetUpdated::afterCommit($pet, 'escalation_reset');
            Log::info('EscalationService: Escalation level reset — metrics recovered', [
                'pet_id' => $pet->id,
            ]);

            return true;
        }

        return false;
    }

    /**
     * Trigger Phase 1: Soft Warning push notification to child.
     */
    private function triggerPhase1SoftWarning(Pet $pet, string $metric): void
    {
        $pet->update(['escalation_level' => 1]);

        // Log the warning event
        ActivityLog::create([
            'pet_id' => $pet->id,
            'activity_type' => ActivityType::IgnoredWarning->value,
            'value' => 30,
        ]);

        PetUpdated::afterCommit($pet, 'soft_warning');

        // Push to every caretaker child (M3-02).
        $this->notifications()->escalation($pet, PushType::SoftWarning, $metric);

        Log::info('EscalationService: Phase 1 soft warning triggered', [
            'pet_id' => $pet->id,
            'child_recipient_ids' => $this->families()->caretakerRecipients($pet)->pluck('id')->all(),
            'lowest_metric' => $this->lowestDisplayedMetric($pet),
        ]);
    }

    /**
     * Trigger Phase 2: Critical Alert push notification with sound/vibration.
     */
    private function triggerPhase2CriticalAlert(Pet $pet, string $metric): void
    {
        $pet->update(['escalation_level' => 2]);

        ActivityLog::create([
            'pet_id' => $pet->id,
            'activity_type' => ActivityType::IgnoredWarning->value,
            'value' => 10,
        ]);

        PetUpdated::afterCommit($pet, 'critical_alert');

        // Critical push to every caretaker child (M3-02).
        $this->notifications()->escalation($pet, PushType::CriticalAlert, $metric);

        Log::info('EscalationService: Phase 2 critical alert triggered', [
            'pet_id' => $pet->id,
            'child_recipient_ids' => $this->families()->caretakerRecipients($pet)->pluck('id')->all(),
        ]);
    }

    /**
     * Trigger Phase 3: Parent WebSocket alarm via Reverb.
     */
    private function triggerPhase3ParentAlarm(Pet $pet, string $metric): void
    {
        $pet->update(['escalation_level' => 3]);

        ActivityLog::create([
            'pet_id' => $pet->id,
            'activity_type' => ActivityType::IgnoredWarning->value,
            'value' => 0,
        ]);

        // Broadcast parent alarm via Reverb
        PetUpdated::afterCommit($pet, 'parent_intervention_alarm');

        // Every parent of the family is alarmed (M2-01): the realtime channel
        // reaches open apps, the push (M3-02) the others.
        $this->notifications()->escalation($pet, PushType::ParentAlarm, $metric);
        Log::warning('EscalationService: Phase 3 parent intervention alarm triggered', [
            'pet_id' => $pet->id,
            'parent_recipient_ids' => $this->families()->parentRecipients($pet)->pluck('id')->all(),
        ]);
    }

    // ──────────────────────────────────────────────────────────────
    //  Severe Neglect: Illness State
    // ──────────────────────────────────────────────────────────────

    /**
     * Check if the pet should enter illness state.
     * Conditions: a walk illness that came due (no walk at all yesterday,
     * planned by DailyWalkService), or hygiene at 0 % for ≥ 6 hours counted
     * outside quiet hours.
     *
     * @return bool True if illness state was triggered.
     */
    private function checkIllness(Pet $pet): bool
    {
        // Already ill — no re-trigger
        if ($pet->isIll()) {
            return false;
        }

        // Daily walk rule: the illness starts at the planned instant (end of
        // the night's quiet hours), also when this tick runs a bit late.
        $walkIllnessAt = $pet->walk_illness_due_at;
        if ($walkIllnessAt !== null && $walkIllnessAt->lessThanOrEqualTo(now())) {
            // So late that the whole 12 h would already be over (scheduler
            // down): skip it instead of an illness that ends instantly and
            // would trigger the recovery side effects.
            if ($walkIllnessAt->copy()->addHours(self::ILLNESS_LOCKOUT_HOURS)->lessThanOrEqualTo(now())) {
                $pet->forceFill(['walk_illness_due_at' => null])->saveQuietly();

                PetDailyWalk::where('pet_id', $pet->id)
                    ->where('illness_due_at', $walkIllnessAt)
                    ->update(['illness_skipped_at' => now()]);

                Log::warning('EscalationService: walk illness skipped — evaluated after its 12 h had passed', [
                    'pet_id' => $pet->id,
                    'illness_due_at' => $walkIllnessAt->toIso8601String(),
                ]);
            } else {
                $this->triggerIllnessState($pet, $walkIllnessAt, 'missed_walk');

                PetDailyWalk::where('pet_id', $pet->id)
                    ->where('illness_due_at', $walkIllnessAt)
                    ->update(['illness_started_at' => $walkIllnessAt]);

                return true;
            }
        }

        $quietHours = $pet->quietHours();
        $isQuiet = $quietHours?->isQuietNow() ?? false;

        // Only count neglect outside quiet hours
        if ($isQuiet) {
            return false;
        }

        $illnessTriggered = false;

        // Hygiene at 0 % for ≥ 6 h counted outside quiet hours only — the
        // illness clock pauses during school / bedtime (PRODUCT_SPEC §7).
        // Example: mess at 07:30, quiet 22–06 and 8–13 → 07:30–08 + 13–18:30.
        $zeroSince = $pet->hygiene_zero_since;
        if ($zeroSince && $this->neglectSecondsOutsideQuietHours($quietHours, $zeroSince) >= self::ILLNESS_HOURS * 3600) {
            $illnessTriggered = true;
        }

        if ($illnessTriggered) {
            $this->triggerIllnessState($pet, now(), 'hygiene');

            return true;
        }

        return false;
    }

    /**
     * Put the pet into illness/vet state with a 12-hour action lockout
     * starting at $start (now, or the planned start of a walk illness).
     */
    private function triggerIllnessState(Pet $pet, CarbonInterface $start, string $reason): void
    {
        $start = $start->copy()->startOfSecond();
        $illnessUntil = $start->copy()->addHours(self::ILLNESS_LOCKOUT_HOURS);

        $pet->forceFill([
            'illness_until' => $illnessUntil,
            'walk_illness_due_at' => null,
            'pet_state' => 'sick',
            'frozen_at' => $start,
        ])->save();

        ActivityLog::create([
            'pet_id' => $pet->id,
            'activity_type' => ActivityType::IgnoredWarning->value,
            'value' => -1, // Special value indicating illness trigger
        ]);

        // M6-V01: the recovery (vet lesson, vet's task, medicine) of this illness.
        app(VetRecoveryService::class)->start($pet, $start, $reason);

        // Broadcast illness state to parent and child
        PetUpdated::afterCommit($pet, 'illness_triggered');
        $this->notifications()->escalation($pet, PushType::Illness, $reason === 'missed_walk' ? 'walk' : $reason);

        Log::warning('EscalationService: Pet entered illness state', [
            'pet_id' => $pet->id,
            'parent_recipient_ids' => $this->families()->parentRecipients($pet)->pluck('id')->all(),
            'illness_until' => $illnessUntil->toIso8601String(),
            'reason' => $reason,
        ]);
    }

    // ──────────────────────────────────────────────────────────────
    //  Severe Neglect: Game Over / Virtual Shelter Protocol
    // ──────────────────────────────────────────────────────────────

    /**
     * Check if the pet should enter game over state.
     * Condition: any metric at 0% for 24 continuous hours.
     *
     * @return bool True if game over was triggered.
     */
    private function checkGameOver(Pet $pet): bool
    {
        if ($pet->is_game_over) {
            return false;
        }

        $gameOverTriggered = false;

        // Hunger, thirst or hygiene 24 continuous hours at 0 % (not energy)
        foreach ($this->neglectClocks($pet) as $zeroSince) {
            if ($zeroSince && $zeroSince->diffInHours(now()) >= self::GAME_OVER_HOURS) {
                $gameOverTriggered = true;
                break;
            }
        }

        if ($gameOverTriggered) {
            $this->triggerGameOver($pet);

            return true;
        }

        return false;
    }

    /**
     * Trigger the Virtual Shelter Protocol — lock the pet session.
     */
    private function triggerGameOver(Pet $pet): void
    {
        $pet->update([
            'is_game_over' => true,
            'is_active' => false,
            'pet_state' => 'sick',
            'escalation_level' => 3,
            'walk_illness_due_at' => null,
        ]);

        ActivityLog::create([
            'pet_id' => $pet->id,
            'activity_type' => ActivityType::IgnoredWarning->value,
            'value' => -2, // Special value indicating game over
        ]);

        // Broadcast game over to parent and child via Reverb
        PetUpdated::afterCommit($pet, 'game_over_virtual_shelter');
        $this->notifications()->escalation($pet, PushType::GameOver);

        // A game event, not a system error (info: not captured by System health).
        Log::info('EscalationService: VIRTUAL SHELTER PROTOCOL triggered — Game Over', [
            'pet_id' => $pet->id,
            'parent_recipient_ids' => $this->families()->parentRecipients($pet)->pluck('id')->all(),
        ]);
    }

    // ──────────────────────────────────────────────────────────────
    //  Helpers
    // ──────────────────────────────────────────────────────────────

    /**
     * Notification recipients (all parents / all caretakers) are resolved
     * in one place: FamilyService (M2-01).
     */
    private function families(): FamilyService
    {
        return app(FamilyService::class);
    }

    private function notifications(): NotificationService
    {
        return app(NotificationService::class);
    }

    /**
     * Seconds since $zeroSince that fall outside quiet hours (family-local
     * clock). Frozen time is already excluded: thawing shifts *_zero_since
     * forward by the frozen duration (Pet::applyThaw); illness recovery restarts them.
     */
    private function neglectSecondsOutsideQuietHours(?QuietHours $quietHours, CarbonInterface $zeroSince): float
    {
        return QuietHours::splitSecondsBetween($quietHours, $zeroSince, now())['normal'];
    }

    /**
     * Ladder phase (0–2) for the lowest displayed metric, without phase 3
     * (that one needs a neglect clock, see parentAlarmMetric()).
     */
    private static function phaseFor(int $lowestMetric): int
    {
        return match (true) {
            $lowestMetric <= self::CRITICAL_ALERT_THRESHOLD => 2,
            $lowestMetric <= self::SOFT_WARNING_THRESHOLD => 1,
            default => 0,
        };
    }

    /**
     * Is the phase-3 condition true NOW (PRODUCT_SPEC §6 / §9: a metric shows
     * 0 % for more than 1 h)? Returns the metric (hunger | thirst | hygiene)
     * or null. Read-only: the parent's traffic light uses it instead of the
     * stored `escalation_level`, which only the minute tick lowers (fix
     * 2026-11-04 — a stale level 3 showed »Nujno« with every meter green).
     * Neglect time runs to `frozen_at` while the pet is frozen (hard stop,
     * payment lock, illness — the clocks stand still, M1-02).
     */
    public static function parentAlarmMetric(Pet $pet, ?CarbonInterface $now = null): ?string
    {
        if ($pet->is_game_over || $pet->isUnborn()) {
            return null;
        }

        $end = $pet->isFrozen() && $pet->frozen_at !== null ? $pet->frozen_at : ($now ?? now());
        $clocks = [
            'hunger' => ['hunger_level', $pet->hunger_zero_since],
            'thirst' => ['thirst_level', $pet->thirst_zero_since],
            'hygiene' => ['hygiene_level', $pet->hygiene_zero_since],
        ];
        foreach ($clocks as $metric => [$column, $zeroSince]) {
            if ($zeroSince !== null && $pet->displayMetric($column) <= 0
                && self::phase3NeglectSeconds($pet, $zeroSince, $end) >= self::PARENT_INTERVENTION_HOURS * 3600) {
                return $metric;
            }
        }

        return null;
    }

    /**
     * Lowest of hunger / thirst / hygiene as displayed to the child (0–100).
     * Energy is never part of the ladder (daily walk rule, PR #35 re-review).
     */
    private function lowestDisplayedMetric(Pet $pet): int
    {
        $metrics = $pet->displayMetrics();
        unset($metrics['energy_level']);

        return min($metrics);
    }

    /**
     * The neglect clocks that drive phase 3, illness and game over. Energy is
     * not one of them (daily walk rule, David 2026-10-03).
     *
     * @return array{hunger: CarbonInterface|null, thirst: CarbonInterface|null, hygiene: CarbonInterface|null}
     */
    private function neglectClocks(Pet $pet): array
    {
        return [
            'hunger' => $pet->hunger_zero_since,
            'thirst' => $pet->thirst_zero_since,
            'hygiene' => $pet->hygiene_zero_since,
        ];
    }

    /**
     * The first neglect metric (hunger | thirst | hygiene) that has been at
     * 0 % for at least the given number of hours, or null.
     * *_zero_since is stamped when a metric first *shows* 0 % (PetDecayService).
     */
    private function metricAtZeroForHours(Pet $pet, float $hours): ?string
    {
        $now = now();
        foreach ($this->neglectClocks($pet) as $metric => $zeroSince) {
            if ($zeroSince && self::phase3NeglectSeconds($pet, $zeroSince, $now) >= $hours * 3600) {
                return $metric;
            }
        }

        return null;
    }

    /**
     * Phase-3 neglect time (David 2026-12-11, child review): seconds since $zeroSince
     * counted OUTSIDE the pet's quiet hours only — like the 6 h hygiene illness. A mess
     * minutes before bedtime no longer raises the parent alarm at night; the clock
     * resumes when the quiet stretch ends (poop 20:50, bed 21:00 → alarm 07:50 if
     * nobody cleaned it in the morning).
     */
    public static function phase3NeglectSeconds(Pet $pet, CarbonInterface $zeroSince, CarbonInterface $end): float
    {
        return QuietHours::splitSecondsBetween($pet->quietHours(), $zeroSince, $end)['normal'];
    }

    /**
     * Push copy key of the lowest displayed ladder metric (ties: hunger,
     * thirst, hygiene). M5-R06-06b (QA B1, David 2026-10-09): while a mess is
     * open, hygiene wins a tie — the mess is what the child can (and must) act
     * on first; food / water wait for it anyway.
     *
     * M5-R06-06c (QA m1, David 2026-10-09): only when the tied food / water
     * could NOT be given again today after cleaning. If it could (now or later
     * today — CareScheduleService::possibleTodayAfterCleaning), the tie names
     * that metric (hunger before thirst), so the push says "clean first, then
     * feed" (`clean_first`, `tidy_first`, `scratcher_first`, `clean_and_*_first`
     * or their `*_first_wait` with the time — NotificationService::actionCopy).
     */
    private function lowestMetricKey(Pet $pet): string
    {
        $shown = $pet->displayMetrics();
        $candidates = [
            'hunger' => $shown['hunger_level'],
            'thirst' => $shown['thirst_level'],
            'hygiene' => $shown['hygiene_level'],
        ];
        $lowest = min($candidates);
        if ($candidates['hygiene'] === $lowest && app(HygieneEventService::class)->openEvents($pet)->isNotEmpty()) {
            $config = $pet->breedConfig();
            if ($config !== null) {
                $schedule = app(CareScheduleService::class);
                $now = now();
                foreach (['hunger', 'thirst'] as $metric) {
                    if ($candidates[$metric] === $lowest && $schedule->possibleTodayAfterCleaning($pet, $config, $metric, $now)) {
                        return $metric;
                    }
                }
            }

            return 'hygiene';
        }

        return (string) array_search($lowest, $candidates, true);
    }
}
