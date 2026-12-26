<?php

namespace App\Services;

use App\Enums\CareRefusal;
use App\Enums\ClientFeature;
use App\Enums\HygieneEventKind;
use App\Enums\PetPlan;
use App\Enums\PushType;
use App\Enums\Species;
use App\Enums\TimeFormat;
use App\Enums\TrainingCommand;
use App\Enums\WishStatus;
use App\Jobs\SendPushNotification;
use App\Models\DevicePushToken;
use App\Models\Pet;
use App\Models\PetHygieneEvent;
use App\Models\PetRecoveryDose;
use App\Models\PetWish;
use App\Models\PushNotification;
use App\Models\PushTicket;
use App\Models\QuietHours;
use App\Models\User;
use App\Services\Push\ExpoMixedProjectsException;
use App\Services\Push\ExpoPushClient;
use App\Services\Push\PushCopy;
use App\Services\Push\PushDeviceService;
use App\Services\Push\PushTiming;
use App\Support\ClockText;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Escalation push notifications (M3-02, PRODUCT_SPEC §6/§7; PR #35 review).
 *
 * escalation() is called by EscalationService inside its per-pet
 * transaction (pet row locked): it decides — recipients, duplicate guard,
 * timing — writes one push_notifications row and, when it may go out now,
 * queues SendPushNotification after commit. No HTTP here.
 *
 * Timing (family-local clock, `timing()`):
 *  - the daily `walk_reminder` (walkReminder(), energy is not on the phase
 *    ladder): ONE per local day (normal priority, default channel), not
 *    before 2 h after the day's last quiet stretch ended — held until then;
 *  - quiet hours: illness / game over are held until the quiet stretch ends,
 *    every other push is dropped.
 * `push:dispatch-scheduled` (every minute) queues held rows when due.
 *
 * deliver() runs in the job: re-checks the pet (hard stop / inactive / game
 * over / ill → dropped, except illness / game over news; walk done or a
 * phase 1 / 2 metric back above its threshold → dropped; M3-12: a food /
 * water reminder whose action the app refuses now gets a "wait" / "clean
 * first" text or is dropped, and care reminders skip children who still have
 * to sign their contract)
 * and the timing, builds one message per enabled device of the recipients,
 * sends in chunks of ≤ 100 (split per Expo project on
 * PUSH_TOO_MANY_EXPERIENCE_IDS), stores one ticket per device (idempotent per
 * notification + device), disables DeviceNotRegistered tokens.
 * checkReceipts() reads the receipts ≥ 15 min later.
 *
 * Payload data = {type, pet_id} only (+ wish_id for wish_created). Texts come
 * from PushCopy: title = the pet's name when set, else "PetPrep"; bodies carry
 * no names; the child's name is never in a push.
 */
class NotificationService
{
    /** Expo makes receipts available ~15 min after the send and keeps them 24 h. */
    public const RECEIPT_DELAY_MINUTES = 15;

    public const RECEIPT_MAX_AGE_HOURS = 24;

    /** Held rows queued per `push:dispatch-scheduled` run. */
    public const DISPATCH_BATCH = 500;

    /**
     * A `queued` row without any attempt for this long lost its job. Longer
     * than SendPushNotification::$uniqueFor (15 min), so the lost job's
     * unique lock has expired and the re-dispatch isn't swallowed.
     */
    public const STUCK_MINUTES = 20;

    public function __construct(
        private readonly FamilyService $families,
        private readonly PushDeviceService $devices,
        private readonly CareScheduleService $schedule,
        private readonly HygieneEventService $hygieneEvents,
        private readonly WandPlayService $wand,
        private readonly LitterService $litter,
    ) {}

    /**
     * Record + queue (or hold) the push for one escalation step of a pet whose
     * row the caller holds locked. Returns null when push is switched off.
     */
    public function escalation(Pet $pet, PushType $type, ?string $metric = null): ?PushNotification
    {
        if (! config('push.enabled')) {
            return null;
        }

        $now = now();
        $recipients = $this->recipientsFor($pet, $type);
        $status = PushNotification::STATUS_QUEUED;
        $sendAfter = null;
        $suppressed = match (true) {
            $recipients === [] => 'no_recipients',
            $type->isReminder() && app(StoryService::class)->remindersStopped($pet) => 'story_ended',
            $this->isDuplicate($pet, $type, $now, $metric) => 'duplicate',
            default => null,
        };

        if ($suppressed === null) {
            [$action, $at, $reason] = $this->timing($pet, $type, $now);
            if ($action === 'drop') {
                $suppressed = $reason;
            } elseif ($action === 'defer') {
                $status = PushNotification::STATUS_SCHEDULED;
                $sendAfter = $at;
            }
        }

        $notification = PushNotification::create([
            'idempotency_key' => (string) Str::uuid(),
            'pet_id' => $pet->id,
            'type' => $type,
            'metric' => $metric,
            'recipients' => $recipients,
            'status' => $suppressed === null ? $status : PushNotification::STATUS_SUPPRESSED,
            'suppressed_reason' => $suppressed,
            'send_after' => $sendAfter,
        ]);

        if ($suppressed !== null) {
            Log::info('Push: suppressed', [
                'push_notification_id' => $notification->id,
                'pet_id' => $pet->id,
                'type' => $type->value,
                'reason' => $suppressed,
            ]);

            return $notification;
        }

        if ($status === PushNotification::STATUS_SCHEDULED) {
            Log::info('Push: held', [
                'push_notification_id' => $notification->id,
                'type' => $type->value,
                'send_after' => $sendAfter?->toIso8601String(),
            ]);

            return $notification;
        }

        $this->dispatch($notification->id, afterCommit: true);

        return $notification;
    }

    /**
     * The daily walk reminder (PR #35 re-review): called by EscalationService
     * for a pet whose energy shows ≤ 30 % outside quiet hours — energy is not
     * on the phase ladder. At most ONE decision per family-local day (any
     * row of today counts, so a dropped or device-less reminder isn't retried
     * every minute); timing rules in timing().
     */
    public function walkReminder(Pet $pet): ?PushNotification
    {
        if (! config('push.enabled')) {
            return null;
        }

        $dayStart = now()->setTimezone($pet->effectiveTimezone())->startOfDay()->utc();
        $decidedToday = PushNotification::where('pet_id', $pet->id)
            ->where('type', PushType::WalkReminder->value)
            ->where('created_at', '>=', $dayStart)
            ->exists();

        return $decidedToday ? null : $this->escalation($pet, PushType::WalkReminder, 'energy');
    }

    /**
     * The cat's daily play reminder (M5-R06-04, CAT_SPEC §5.2): the walk
     * reminder's twin — called by EscalationService for a cat whose play
     * meter (energy) shows ≤ 30 % outside quiet hours; one decision per
     * family-local day, same timing (walk-reminder floor). Only for a cat the
     * wand rules apply to.
     *
     * QA PR M5-R06-04: the reminder must not be lost for the day because the
     * game was briefly impossible (a sibling's game, the 2 h gap): it is only
     * decided while a start would be accepted, a row dropped at send time as
     * `not_actionable` does not count as "decided today", and deliver() holds
     * it until the refusal ends when that is later today.
     */
    public function playReminder(Pet $pet): ?PushNotification
    {
        if (! config('push.enabled') || ! $this->wand->appliesTo($pet)
            || $this->wand->startRefusal($pet, null, now()) !== null) {
            return null;
        }

        $dayStart = now()->setTimezone($pet->effectiveTimezone())->startOfDay()->utc();
        $decidedToday = PushNotification::where('pet_id', $pet->id)
            ->where('type', PushType::PlayReminder->value)
            ->where('created_at', '>=', $dayStart)
            ->where(fn ($q) => $q->whereNull('suppressed_reason')->orWhere('suppressed_reason', '!=', 'not_actionable'))
            ->exists();

        return $decidedToday ? null : $this->escalation($pet, PushType::PlayReminder, 'play');
    }

    /**
     * The cat's litter reminder (M5-R06-05, CAT_SPEC Q3): called by
     * EscalationService outside quiet hours for a cat with an unscooped
     * litter use whose deadline lies ahead and of which at most
     * LITTER_REMINDER_MINUTES of the outside-quiet budget are left — so a
     * deadline moved past the night (17:00 use → 07:00) is reminded in the
     * last hour before quiet hours start (QA m2). Once per litter use (the
     * row's metric is `litter:{use id}`, no 30-min type dedupe); caretaker
     * children; dropped at send time when that use was scooped (`scooped`).
     * Scooping is never refused outside locks (M3-12).
     */
    public function litterReminder(Pet $pet): ?PushNotification
    {
        if (! config('push.enabled') || ! $this->litter->appliesTo($pet)) {
            return null;
        }
        $use = $this->dueSoonLitterUse($pet);

        return $use === null ? null : $this->escalation($pet, PushType::LitterReminder, self::litterMetric($use->id));
    }

    /**
     * M5-R02 morning rule (David 2026-11-08): the night's quiet stretch ended
     * and the puppy's due instant is the morning take-out deadline — one push
     * to the caretaker children (»Dobro jutro! Kuža mora ven …«). Called by
     * EscalationService outside quiet hours for every unfrozen pet; decided
     * once per pet and family-local day (metric `morning:<Y-m-d>`, any status
     * counts) between the night's end and the deadline. Dropped at send time
     * when the morning deadline no longer stands (taken out, accident).
     *
     * Evening rule (David 2026-11-26): the same type with metric
     * `evening:<Y-m-d>` — once per pet and pet-local day, from the start of
     * the evening window (`behaviour.puppy.evening_window_minutes` before the
     * night) while the deadline is the evening one (not out in the window
     * yet), never in quiet hours (the caller), not when locked (send time).
     */
    public function takeOutReminder(Pet $pet): ?PushNotification
    {
        if (! config('push.enabled')) {
            return null;
        }
        $metric = $this->takeOutReminderMetric($pet);
        if ($metric === null) {
            return null;
        }
        $decided = PushNotification::where('pet_id', $pet->id)
            ->where('type', PushType::TakeOutReminder->value)
            ->where('metric', $metric)
            ->exists();

        return $decided ? null : $this->escalation($pet, PushType::TakeOutReminder, $metric);
    }

    /**
     * `morning:<local date of the night's end>` while the puppy's clock waits
     * for its morning take-out and the deadline lies ahead;
     * `evening:<local date of the night's start>` inside the evening window
     * while the deadline is the evening one (David 2026-11-26); null otherwise.
     */
    private function takeOutReminderMetric(Pet $pet): ?string
    {
        if ($pet->isCat()) {
            return null;
        }
        $clock = app(BehaviourEventService::class)->pottyClock($pet, $pet->quietHours());
        $now = now();
        if ($clock === null || ! $clock['due_at']->greaterThan($now)) {
            return null;
        }
        if ($clock['evening'] !== null) {
            $windowStart = app(BehaviourEventService::class)->eveningWindowStart($clock['evening']);

            return $windowStart->greaterThan($now) ? null : 'evening:'.$pet->localDate($clock['evening']);
        }
        if ($clock['morning'] === null || $clock['morning']->greaterThan($now)) {
            return null;
        }

        return 'morning:'.$pet->localDate($clock['morning']);
    }

    /**
     * M2-01d (CERTIFICATE_SPEC): one child's 12-week challenge ended — one push
     * to the family's parents (metric `certificate` | `report`). Called by
     * ChallengeCertificateService inside the transaction that creates the row
     * (queued after commit). Held over quiet hours, sent even when the pet is
     * locked / game over (PushType::isLockNews). Payload {type, pet_id} only.
     */
    public function challengeCompleted(Pet $pet, string $outcome): ?PushNotification
    {
        return $this->escalation($pet, PushType::ChallengeCompleted, $outcome === 'report' ? 'report' : 'certificate');
    }

    /**
     * M5-T06 (APP_REFINEMENT_SPEC §13): the pet's preparation ended — one push
     * to the caretaker children and the family's parents (David 2026-10-21;
     * title = the pet's name when set, body without it, gender-neutral; payload
     * {type, pet_id}; held devices follow the usual shared-phone registration). Called by PetPreparationService::settle()
     * inside the transaction that marks the pet ready (queued after commit), so
     * it is decided once per pet (no type dedupe needed).
     */
    public function petReady(Pet $pet): ?PushNotification
    {
        return $this->escalation($pet, PushType::PetReady);
    }

    /**
     * M5-T13 (APP_REFINEMENT_SPEC §9): the pet's first birthday — one push to
     * the caretaker children and the parents (title = the pet's name when set,
     * body without it; payload {type, pet_id}). Called by
     * PetBirthdayService::celebrate() inside the transaction that marks the
     * birthday (queued after commit), so it is decided once per pet. Held over
     * quiet hours (due at the family-local midnight).
     */
    public function petBirthday(Pet $pet): ?PushNotification
    {
        return $this->escalation($pet, PushType::PetBirthday);
    }

    /**
     * M5-R18 / R20 follow-up (David 2026-10-24): a parent reminder's new period
     * started — to the family's parents, metric `<task>:<period index>`. Called by
     * CareReminderPushService under the pet's row lock (once per period).
     */
    public function careReminder(Pet $pet, string $metric): ?PushNotification
    {
        return $this->escalation($pet, PushType::CareReminder, $metric);
    }

    /**
     * M6-W01 »Želje«: a child wished for an item — to the family's parents, metric
     * = the wish id. Called by WishService::create inside its transaction (queued
     * after commit); WishService keeps it to one per child per 10 minutes.
     */
    public function wishCreated(Pet $pet, PetWish $wish): ?PushNotification
    {
        return $this->escalation($pet, PushType::WishCreated, (string) $wish->id);
    }

    /**
     * M6-W03: the content of a bought item is there — the pet's caretaker children (payload
     * {type, pet_id} only; the body names the item, never the pet or the child; title = the
     * pet's name when set). Called once per (pet, item, design) by ItemMediaService::settle.
     */
    public function itemReady(Pet $pet, string $itemKey): ?PushNotification
    {
        return $this->escalation($pet, PushType::ItemReady, $itemKey);
    }

    /**
     * M6-U02 (FREE_PET_UPGRADE_SPEC U5 / D1): the day-7 reminder of a free pet — to the
     * family's parents. Called once per pet by UpgradeReminderService::remind under the
     * pet's row lock (queued after commit).
     */
    public function upgradeReminder(Pet $pet): ?PushNotification
    {
        return $this->escalation($pet, PushType::UpgradeReminder);
    }

    /**
     * M6-C03 (CHAPTERS_SPEC §2a): a child sent the wish for the next chapter — ONE push to the
     * family's parents (held over quiet hours; the body never names the child or a price).
     * Called once per wish by ChapterWishService::send under the pet's row lock.
     */
    public function chapterWish(Pet $pet): ?PushNotification
    {
        // M6-C07: metric = the wished chapter, so the text names it (»Najstnik« / »Starost«).
        return $this->escalation($pet, PushType::ChapterWish, (string) ($pet->chapterNumber() + 1));
    }

    /**
     * M6-T01 (TRIAL_SPEC T9): the parents' trial reminders — the day before the 7-day trial
     * ends (`trial_ending`) and 7 / 30 days after it ended (`trial_follow_up`, metric = the
     * day). Called once per step by TrialReminderService.
     */
    public function trialReminder(Pet $pet, PushType $type, ?string $metric = null): ?PushNotification
    {
        return $this->escalation($pet, $type, $metric);
    }

    /**
     * School milestone (David 2026-11-28): the dog learned `$command` for the first time — to
     * the family's parents, metric = the command. Called by PetActivityService::finishTraining
     * under the pet's row lock (queued after commit), only for the session that crossed the
     * »learned« threshold (TrainingService::finish `learned_at`).
     */
    public function commandLearned(Pet $pet, TrainingCommand $command): ?PushNotification
    {
        return $this->escalation($pet, PushType::CommandLearned, $command->value);
    }

    /** Minutes of outside-quiet time before a scoop deadline when the litter reminder is decided. */
    public const LITTER_REMINDER_MINUTES = 60;

    /** The push row's metric for one litter use (≤ 20 chars). */
    public static function litterMetric(int $useId): string
    {
        return 'litter:'.$useId;
    }

    /** The oldest unscooped litter use inside its reminder window that has no reminder yet. */
    private function dueSoonLitterUse(Pet $pet): ?PetHygieneEvent
    {
        $now = now();
        $quiet = $pet->quietHours();
        foreach ($this->litter->openUses($pet) as $use) {
            if ($use->due_at === null || $use->escalated_at !== null || ! $use->due_at->greaterThan($now)) {
                continue;
            }
            $left = QuietHours::splitSecondsBetween($quiet, $now, $use->due_at)['normal'];
            if ($left > self::LITTER_REMINDER_MINUTES * 60) {
                continue;
            }
            $decided = PushNotification::where('pet_id', $pet->id)
                ->where('type', PushType::LitterReminder->value)
                ->where('metric', self::litterMetric($use->id))
                ->exists();
            if (! $decided) {
                return $use;
            }
        }

        return null;
    }

    /** The litter use a reminder is about is still waiting (not scooped, deadline ahead). */
    private function litterStillOpen(Pet $pet, ?string $metric): bool
    {
        $id = is_string($metric) && str_starts_with($metric, 'litter:') ? (int) substr($metric, 7) : null;

        return $this->litter->openUses($pet)
            ->filter(fn (PetHygieneEvent $u) => ($id === null || $u->id === $id)
                && $u->escalated_at === null && $u->due_at !== null && $u->due_at->greaterThan(now()))
            ->isNotEmpty();
    }

    /**
     * `push:dispatch-scheduled`: queue held rows whose time has come, and
     * re-queue rows stuck in `queued` that no job ever picked up (no attempt
     * for STUCK_MINUTES — lost job, queue flushed). The job re-checks
     * everything (quiet hours, pet state, walk, recovery).
     */
    public function dispatchScheduled(): int
    {
        $queued = 0;

        $due = PushNotification::where('status', PushNotification::STATUS_SCHEDULED)
            ->where('send_after', '<=', now())
            ->orderBy('send_after')
            ->limit(self::DISPATCH_BATCH)
            ->pluck('id');

        foreach ($due as $id) {
            // Claim: a parallel run can't queue the same row twice.
            $claimed = PushNotification::whereKey($id)
                ->where('status', PushNotification::STATUS_SCHEDULED)
                ->update(['status' => PushNotification::STATUS_QUEUED]);
            if ($claimed === 1 && $this->dispatchOrRollBack((int) $id)) {
                $queued++;
            }
        }

        $stuck = PushNotification::where('status', PushNotification::STATUS_QUEUED)
            ->where('attempts', 0)
            ->where('updated_at', '<=', now()->subMinutes(self::STUCK_MINUTES))
            ->orderBy('id')
            ->limit(self::DISPATCH_BATCH)
            ->pluck('id');

        foreach ($stuck as $id) {
            // Touch (claim for the next STUCK_MINUTES) before queueing again.
            $claimed = PushNotification::whereKey($id)
                ->where('status', PushNotification::STATUS_QUEUED)
                ->where('attempts', 0)
                ->update(['updated_at' => now()]);
            if ($claimed === 1) {
                Log::warning('Push: re-queued a notification no job picked up', ['push_notification_id' => $id]);
                if ($this->dispatchOrRollBack((int) $id)) {
                    $queued++;
                }
            }
        }

        return $queued;
    }

    /**
     * Queue the send job; if queueing itself fails (Redis down), put the row
     * back to `scheduled` (due now) so the next run tries again.
     */
    private function dispatchOrRollBack(int $id): bool
    {
        try {
            $this->dispatch($id, afterCommit: false);

            return true;
        } catch (Throwable $e) {
            PushNotification::whereKey($id)
                ->where('status', PushNotification::STATUS_QUEUED)
                ->where('attempts', 0)
                ->update(['status' => PushNotification::STATUS_SCHEDULED, 'send_after' => now()]);
            Log::error('Push: could not queue the send job — back to scheduled', [
                'push_notification_id' => $id,
                'error' => $e->getMessage(),
            ]);
            report($e);

            return false;
        }
    }

    /**
     * Send a queued notification (job). Safe to run twice: devices that
     * already have a ticket for it are skipped; a sent / suppressed / failed
     * / scheduled notification is not touched.
     */
    public function deliver(int $notificationId, ExpoPushClient $client): void
    {
        $notification = PushNotification::with('pet.family')->find($notificationId);
        if ($notification === null || $notification->status !== PushNotification::STATUS_QUEUED) {
            return; // pet deleted (cascade) or already handled
        }

        $notification->increment('attempts');
        $pet = $notification->pet;
        $type = $notification->type;

        // The game moved on since the decision (PR #35 review, item 6).
        // M6-W01: wishing is not a care action — a hard stop / illness does not hold the parent's wish push.
        // School milestone (QA #1737 m1): nor the »learned a command« news — good news never vanishes.
        // M6-C03: nor the chapter wish (a chapter can follow an illness; game over is checked below).
        if (! $type->isLockNews() && $type !== PushType::WishCreated && $type !== PushType::CommandLearned && $type !== PushType::ChapterWish && $this->petLocked($pet)) {
            $this->markSuppressed($notification, 'pet_locked');

            return;
        }
        // M6-C08: the parent chose »pravi ljubljenček« / »dovolj« on the closing screen meanwhile.
        if ($type->isReminder() && app(StoryService::class)->remindersStopped($pet)) {
            $this->markSuppressed($notification, 'story_ended');

            return;
        }
        if ($type === PushType::WalkReminder && $pet->displayMetric('energy_level') > EscalationService::SOFT_WARNING_THRESHOLD) {
            $this->markSuppressed($notification, 'walk_done');

            return;
        }
        // M5-R06-04: the cat already played enough since the decision.
        if ($type === PushType::PlayReminder && $pet->displayMetric('energy_level') > EscalationService::SOFT_WARNING_THRESHOLD) {
            $this->markSuppressed($notification, 'play_done');

            return;
        }
        // M5-R06-05: the tray was scooped (or its deadline passed) since the decision.
        if ($type === PushType::LitterReminder && ! $this->litterStillOpen($pet, $notification->metric)) {
            $this->markSuppressed($notification, 'scooped');

            return;
        }
        // M6-V01: the dose was given (or its window closed) since the decision.
        if ($type === PushType::MedicineDue && ! $this->doseStillDue($notification->metric)) {
            $this->markSuppressed($notification, 'medicine_given');

            return;
        }
        // M5-R02 morning / evening rule: the puppy was taken out (or had its accident) since the decision.
        if ($type === PushType::TakeOutReminder && $this->takeOutReminderMetric($pet) !== $notification->metric) {
            $this->markSuppressed($notification, 'taken_out');

            return;
        }
        // M5-R18 / R20: the parent confirmed the groomer / bath meanwhile (or the period is over).
        if ($type === PushType::CareReminder && ! app(CareReminderPushService::class)->stillDue($pet, (string) $notification->metric)) {
            $this->markSuppressed($notification, 'already_done');

            return;
        }
        // M6-T01: the trial pet was bought (or ended / left) since the decision — no billing note.
        if (($type === PushType::TrialEnding || $type === PushType::TrialFollowUp)
            && ($pet->challenge_paid_at !== null || $pet->is_game_over || ! $pet->is_active
                // QA #1810 m8: »ends tomorrow« held past the end (quiet hours, outage) is stale.
                || ($type === PushType::TrialEnding && $pet->trial_ends_at !== null && $pet->trial_ends_at->isPast()))) {
            $this->markSuppressed($notification, 'not_needed');

            return;
        }
        // M6-U02: the free pet was upgraded (or can no longer be) since the decision.
        if ($type === PushType::UpgradeReminder && ! $pet->isUpgradeableFreePet()) {
            $this->markSuppressed($notification, 'not_upgradeable');

            return;
        }
        // M6-C03: the chapter was bought, the parent said »Ne zdaj«, switched reminders off, or the
        // pet can no longer get the next chapter (game over …) since the decision.
        if ($type === PushType::ChapterWish
            && ($pet->chapter_wish_at === null || $pet->chapter_reminders_off || app(ChapterService::class)->offerStatus($pet) !== 'available')) {
            $this->markSuppressed($notification, 'already_decided');

            return;
        }
        // M6-W01: the wish was bought / declined / cancelled meanwhile.
        if ($type === PushType::WishCreated && $this->openWish($notification) === null) {
            $this->markSuppressed($notification, 'already_decided');

            return;
        }
        // The child already fed / watered / cleaned (PR #35 re-review, m2).
        if ($this->reminderRecovered($notification, $pet)) {
            $this->markSuppressed($notification, 'recovered');

            return;
        }

        // A retry / held row that meets quiet hours or comes too early.
        [$action, $at, $reason] = $this->timing($pet, $type, $notification->created_at);
        if ($action === 'drop') {
            $this->markSuppressed($notification, (string) $reason);

            return;
        }
        if ($action === 'defer') {
            $notification->forceFill(['status' => PushNotification::STATUS_SCHEDULED, 'send_after' => $at])->save();

            return;
        }

        // M5-R06-04 (QA): a play reminder whose game is refused only for now (a
        // sibling's game, the 2 h gap) waits until it may start — same day only.
        if ($type === PushType::PlayReminder) {
            $refusal = $this->wand->startRefusal($pet, null, now());
            $next = $refusal['next_allowed_at'] ?? null;
            $tz = $pet->effectiveTimezone();
            if ($next !== null && $next->copy()->setTimezone($tz)->toDateString() === now()->setTimezone($tz)->toDateString()) {
                $notification->forceFill(['status' => PushNotification::STATUS_SCHEDULED, 'send_after' => $next->copy()->utc()])->save();

                return;
            }
        }

        // M3-12: never ask for an action the app refuses right now (decided at
        // send time, from the same rules as the feed / water actions).
        $copy = $this->actionCopy($notification, $pet);
        if ($copy === null) {
            $this->markSuppressed($notification, 'not_actionable');

            return;
        }
        // M5-R06-06: the texts follow the pet's species (cat: push.cat.*).
        $copy['species'] = $pet->speciesValue();

        $audience = collect($notification->recipients)
            ->mapWithKeys(fn (array $r): array => [(int) $r['user_id'] => (string) $r['audience']]);

        // M3-12: a caretaker who still has to sign their contract can't act
        // (423 contract_required) — care reminders skip them.
        if ($type->asksChildToAct()) {
            $blocked = $this->childrenWithoutContract($pet, $audience->filter(fn (string $a): bool => $a === PushNotification::AUDIENCE_CHILD)->keys()->all());
            $audience = $audience->reject(fn (string $a, int $userId): bool => in_array($userId, $blocked, true));
        }

        $devices = DevicePushToken::enabled()
            ->whereIn('user_id', $audience->keys()->all())
            ->orderBy('id')
            ->get();
        $devices = $this->onlyFollowedChildRows($devices, $audience);
        // David 2026-11-16: each person's 12 / 24 h choice for `:time` (message()).
        $devices->load('user:id,time_format');

        if ($devices->isEmpty()) {
            $this->markSuppressed($notification, 'no_devices');

            return;
        }

        $done = PushTicket::where('push_notification_id', $notification->id)->pluck('device_push_token_id')->all();
        $pending = $devices->reject(fn (DevicePushToken $d): bool => in_array($d->id, $done, true))->values();

        foreach ($pending->chunk((int) config('push.chunk_size', 100)) as $chunk) {
            // Throws on transport / Expo errors → the job retries; tickets
            // stored for earlier chunks / groups keep those devices from a repeat.
            $this->sendChunk($notification, $chunk->values(), $audience, $client, $copy);
        }

        $notification->forceFill([
            'status' => PushNotification::STATUS_SENT,
            'sent_at' => now(),
            'last_error' => null,
        ])->save();
    }

    public function markFailed(int $notificationId, string $error): void
    {
        PushNotification::whereKey($notificationId)
            ->where('status', PushNotification::STATUS_QUEUED)
            ->update(['status' => PushNotification::STATUS_FAILED, 'last_error' => mb_substr($error, 0, 2000)]);
    }

    /**
     * Read receipts of tickets older than 15 min (≤ 24 h) and disable
     * devices Expo reports as DeviceNotRegistered.
     *
     * @return array{checked: int, errors: int}
     */
    public function checkReceipts(ExpoPushClient $client, int $limit = 5000): array
    {
        $checked = 0;
        $errors = 0;

        $tickets = PushTicket::query()
            ->where('status', 'ok')
            ->whereNotNull('ticket_id')
            ->whereNull('receipt_checked_at')
            ->where('created_at', '<=', now()->subMinutes(self::RECEIPT_DELAY_MINUTES))
            ->where('created_at', '>', now()->subHours(self::RECEIPT_MAX_AGE_HOURS))
            ->orderBy('id')
            ->limit($limit)
            ->get();

        foreach ($tickets->chunk((int) config('push.receipts_chunk_size', 1000)) as $chunk) {
            $receipts = $client->receipts($chunk->pluck('ticket_id')->all());

            foreach ($chunk as $ticket) {
                $receipt = $receipts[$ticket->ticket_id] ?? null;
                if (! is_array($receipt)) {
                    continue; // not ready yet — next run
                }

                $error = ($receipt['status'] ?? null) === 'ok' ? null : $this->errorCode($receipt);
                $ticket->forceFill([
                    'receipt_status' => $error === null ? 'ok' : 'error',
                    'receipt_error' => $error,
                    'receipt_checked_at' => now(),
                ])->save();
                $checked++;

                if ($error !== null) {
                    $errors++;
                    $this->handleDeviceError($ticket->device_push_token_id, $error, 'receipt');
                }
            }
        }

        // Older than Expo keeps them: stop asking.
        PushTicket::whereNull('receipt_checked_at')
            ->where('created_at', '<=', now()->subHours(self::RECEIPT_MAX_AGE_HOURS))
            ->update(['receipt_checked_at' => now()]);

        return ['checked' => $checked, 'errors' => $errors];
    }

    // ──────────────────────────────────────────────────────────────

    /**
     * Shared phone follows the pet opened last (David 2026-11-02): a child row
     * gets the push only when it is its install's followed child row (the
     * child who registered there last). Installs without a stamped row keep
     * every child row (legacy); parent rows are never filtered. Decided at
     * delivery, so a profile switch after the decision counts. Skipped rows
     * get no ticket and nothing is marked failed.
     *
     * @param  Collection<int, DevicePushToken>  $devices
     * @param  Collection<int, string>  $audience  user id => audience
     * @return Collection<int, DevicePushToken>
     */
    private function onlyFollowedChildRows(Collection $devices, Collection $audience): Collection
    {
        $isChildRow = fn (DevicePushToken $d): bool => $audience->get((int) $d->user_id) === PushNotification::AUDIENCE_CHILD;
        $childTokens = $devices->filter($isChildRow)->pluck('expo_push_token')->all();
        if ($childTokens === []) {
            return $devices;
        }
        $followed = $this->devices->followedChildRows($childTokens);

        return $devices->reject(fn (DevicePushToken $d): bool => $isChildRow($d)
            && isset($followed[$d->expo_push_token])
            && $followed[$d->expo_push_token] !== (int) $d->id)->values();
    }

    /**
     * Who hears about which step (single recipient resolution: FamilyService).
     * Phase 1 / 2 and the walk reminder → caretakers; phase 3 → all parents; illness / game over →
     * parents + caretakers.
     *
     * @return list<array{user_id: int, audience: string}>
     */
    private function recipientsFor(Pet $pet, PushType $type): array
    {
        $children = fn (): Collection => $this->families->caretakerRecipients($pet)
            ->map(fn (User $u): array => ['user_id' => $u->id, 'audience' => PushNotification::AUDIENCE_CHILD]);
        $parents = fn (): Collection => $this->families->parentRecipients($pet)
            ->map(fn (User $u): array => ['user_id' => $u->id, 'audience' => PushNotification::AUDIENCE_PARENT]);

        $list = match ($type) {
            PushType::SoftWarning, PushType::CriticalAlert, PushType::WalkReminder, PushType::PlayReminder, PushType::LitterReminder, PushType::TakeOutReminder, PushType::MedicineDue => $children(),
            PushType::ParentAlarm => $parents(),
            PushType::Illness, PushType::GameOver => $parents()->concat($children()),
            // M6-U02 (QA #983 m3): a free-breed challenge pet (»mešanček + izziv«) can be bought only
            // from a build that declared `free_breed_challenge` — prefer those parents, every parent
            // when none did (nobody is left without the notice).
            // M6-T01 (TRIAL_SPEC §7 / T9, QA #1810 M2 / m5): a trial build's pet — parents only,
            // the trial builds first (they can buy it); the child is never told about billing.
            PushType::PaymentRequired => match (true) {
                $pet->trial_build => $this->parentsSupporting($pet, ClientFeature::Trial),
                self::isFreeBreedChallenge($pet) => $this->parentsSupporting($pet, ClientFeature::FreeBreedChallenge)->concat($children()),
                default => $parents()->concat($children()),
            },
            // M3-11: billing is the parent's business.
            PushType::TrialEnding => $parents(),
            // M2-01d: the parent generates the certificate / reads the report.
            PushType::ChallengeCompleted => $parents(),
            // M5-T06 (David 2026-10-21): the children and the family's parents (parent copy formal).
            PushType::PetReady => $children()->concat($parents()),
            // M5-T13: the whole family celebrates.
            PushType::PetBirthday => $parents()->concat($children()),
            // M5-R18 / R20: the groomer / bath is the parent's errand — to the parents
            // whose app can show / confirm it (QA PR #377 m2); all parents when none can.
            PushType::CareReminder => $this->parentsSupporting($pet, ClientFeature::CareTasks),
            // M6-W01: buying is the parent's business.
            PushType::WishCreated => $parents(),
            // M6-W03: the child's news — the pet's caretaker children.
            PushType::ItemReady => $children(),
            // M6-U02: buying is the parent's business — never the child (no prices on the child side).
            // QA #983 m4: to the parents whose app shows the reminder card (`free_breed_challenge`), all when none.
            PushType::UpgradeReminder => $this->parentsSupporting($pet, ClientFeature::FreeBreedChallenge),
            // School milestone (David 2026-11-28): the parents' news — never the children.
            PushType::CommandLearned => $parents(),
            // M6-T01 (TRIAL_SPEC T9): buying is the parent's business — never the children.
            PushType::TrialFollowUp => $parents(),
            // M6-C03 (CHAPTERS_SPEC §2a): buying is the parent's business — never the children.
            PushType::ChapterWish => $parents(),
        };

        return $list->unique('user_id')->values()->all();
    }

    /**
     * Same pet + type within PUSH_DEDUPE_MINUTES (held, queued or sent); the
     * walk reminder at most once per family-local day.
     */
    private function isDuplicate(Pet $pet, PushType $type, CarbonInterface $now, ?string $metric = null): bool
    {
        // QA M5-R06-05 m2: the litter reminder is once per litter use (litterReminder), not per type.
        if ($type === PushType::LitterReminder || $type === PushType::TakeOutReminder) {
            return false; // M5-R02: the morning / evening reminder is once per day each (takeOutReminder, metric)
        }
        // M2-01d: once per certificate row (ChallengeCertificateService guards with
        // `notified_at`); two children of a shared pet may finish within minutes.
        if ($type === PushType::ChallengeCompleted || $type === PushType::PetReady || $type === PushType::PetBirthday) {
            return false; // M5-T06 / M5-T13: once per pet (`preparation_ready_at` / `birthday_celebrated_at` are set once)
        }
        // M5-R18 / R20: once per (task, period) — CareReminderPushService guards with the metric.
        if ($type === PushType::CareReminder) {
            return false;
        }
        // M6-V01: once per dose — VetRecoveryService guards with `push_decided`.
        if ($type === PushType::MedicineDue) {
            return false;
        }
        // M6-W01: one per wish; WishService limits it to one per child per 10 minutes.
        if ($type === PushType::WishCreated) {
            return false;
        }
        // M6-W03: once per (pet, item, design) — ItemMediaService::settle guards with item_media_notices.
        if ($type === PushType::ItemReady) {
            return false;
        }
        // M6-T01: once per pet and step — TrialReminderService guards with `trial_reminders_sent`.
        if ($type === PushType::TrialFollowUp || $type === PushType::TrialEnding) {
            return false;
        }
        // M6-U02: once per pet — UpgradeReminderService guards with `upgrade_reminder_sent_at`.
        // M6-C03: once per wish — ChapterWishService::send guards with `chapter_wish_at`.
        if ($type === PushType::UpgradeReminder || $type === PushType::ChapterWish) {
            return false;
        }
        // School milestone: once per pet + command ever (metric = the command) — learned_at is
        // written once; this also refuses a second row for the same command.
        if ($type === PushType::CommandLearned) {
            return $metric !== null && PushNotification::where('pet_id', $pet->id)
                ->where('type', $type->value)
                ->where('metric', $metric)
                ->exists();
        }

        $since = $type->isDailyReminder()
            ? Carbon::instance($now)->setTimezone($pet->effectiveTimezone())->startOfDay()->utc()
            : Carbon::instance($now)->subMinutes((int) config('push.dedupe_minutes', 30));

        return PushNotification::where('pet_id', $pet->id)
            ->where('type', $type->value)
            ->whereIn('status', [PushNotification::STATUS_SCHEDULED, PushNotification::STATUS_QUEUED, PushNotification::STATUS_SENT])
            ->where('created_at', $type->isDailyReminder() ? '>=' : '>', $since)
            ->exists();
    }

    /**
     * When may this push go out (family-local clock)?
     *  - walk reminder (and the cat's play reminder, M5-R06-04): not before
     *    PushTiming::walkReminderEarliest(); dropped when that is no longer
     *    the day it was decided on;
     *  - quiet hours: illness / game over (lock news) and the birthday held
     *    until the stretch ends, the rest dropped.
     *
     * @return array{0: 'send'|'defer'|'drop', 1: Carbon|null, 2: string|null}
     */
    private function timing(Pet $pet, PushType $type, CarbonInterface $decidedAt): array
    {
        $now = now();
        $quietHours = $pet->quietHours();
        $timezone = $pet->effectiveTimezone();

        if ($type->isDailyReminder()) {
            $earliest = PushTiming::walkReminderEarliest($quietHours, $now, $timezone);
            $day = Carbon::instance($decidedAt)->setTimezone($timezone)->toDateString();
            if ($earliest->copy()->setTimezone($timezone)->toDateString() !== $day) {
                return ['drop', null, 'walk_day_over'];
            }

            // Stored as UTC (timestamp columns drop the offset).
            return $earliest->greaterThan($now) ? ['defer', $earliest->copy()->utc(), null] : ['send', null, null];
        }

        if ($quietHours?->isQuietNow($now) ?? false) {
            return $type->holdsOverQuietHours()
                ? ['defer', PushTiming::quietStretchEnd($quietHours, $now)->utc(), null]
                : ['drop', null, 'quiet_hours'];
        }

        return ['send', null, null];
    }

    /**
     * The parents whose app declared `$feature` on its latest request (User::appSupports —
     * per user, not per device); when none did (e.g. no request since the header shipped),
     * every parent. Care reminders (`care_tasks`), the M6-U02 upgrade reminder and the lock
     * news of a free-breed challenge pet (`free_breed_challenge`).
     *
     * @return Collection<int, array{user_id: int, audience: string}>
     */
    private function parentsSupporting(Pet $pet, ClientFeature $feature): Collection
    {
        $parents = $this->families->parentRecipients($pet);
        $ready = $parents->filter(fn (User $u): bool => $u->appSupports($feature));

        return ($ready->isNotEmpty() ? $ready : $parents)->values()
            ->map(fn (User $u): array => ['user_id' => $u->id, 'audience' => PushNotification::AUDIENCE_PARENT]);
    }

    /** M6-U02: an unpaid-or-paid challenge of the species' free breed (»mešanček + izziv«). */
    private static function isFreeBreedChallenge(Pet $pet): bool
    {
        return $pet->plan === PetPlan::Challenge && ! $pet->breed_type->isPremium();
    }

    /**
     * Phase 1 / 2 reminder whose metric now shows above its phase threshold
     * (phase 1: > 30 %, phase 2: > 10 %).
     */
    private function reminderRecovered(PushNotification $notification, Pet $pet): bool
    {
        $threshold = match ($notification->type) {
            PushType::SoftWarning => EscalationService::SOFT_WARNING_THRESHOLD,
            PushType::CriticalAlert => EscalationService::CRITICAL_ALERT_THRESHOLD,
            default => null,
        };
        $metric = $notification->metric;
        if ($threshold === null || ! in_array($metric, ['hunger', 'thirst', 'hygiene'], true)) {
            return false;
        }

        return $pet->displayMetric($metric.'_level') > $threshold;
    }

    /**
     * M3-12 (David 2026-10-07): which text a phase 1 / 2 food or water
     * reminder may use right now — CareScheduleService decides, exactly as for
     * the feed / water actions:
     *  - the action is allowed (meal window, emergency meal after a missed
     *    window at ≤ 20 % hunger, water gap passed and thirst ≤ the breed's
     *    refill threshold — M5-F11) → the normal text (variant null);
     *  - hygiene shows 0 % (food and water refused) → `clean_first`;
     *  - refused until a later time today (next meal window, water gap / the
     *    forecast minute thirst reaches the refill threshold) →
     *    `wait` with that family-local time;
     *  - not possible again today (last window over; water whose next time is
     *    tomorrow or cannot be forecast — there is no daily water cap since
     *    M5-F11) → null:
     *    the reminder is not sent.
     * Hygiene reminders point to "Pospravi in daj igračo" while a chewed item
     * is open (hygieneVariant). Every other push (walk, parent alarm, illness,
     * game over, billing) asks for nothing the app refuses → the normal text.
     *
     * `metric` (optional) overrides the notification's metric for the text (QA B1: the
     * mess text when food / water are not possible again today but a mess is open).
     *
     * Clock times (`:time`) are the pet-local 24 h text (ClockText::at); each
     * phone gets them in its person's 12 / 24 h format in message() (David
     * 2026-11-16).
     *
     * @return array{variant: string|null, replace: array<string, string>, metric?: string}|null
     */
    private function actionCopy(PushNotification $notification, Pet $pet): ?array
    {
        $plain = ['variant' => null, 'replace' => []];
        $metric = $notification->metric;
        // M6-W01: the item names come from the wish (variant per species).
        if ($notification->type === PushType::WishCreated) {
            $wish = $this->openWish($notification);

            return $wish === null ? null : ['variant' => WishService::pushVariant($wish->item_key, $pet->speciesValue()), 'replace' => []];
        }
        // M6-W03: the item (metric = item key) → its variant for the species (dog_bed, cat_basket, …).
        if ($notification->type === PushType::ItemReady) {
            return ['variant' => WishService::pushVariant((string) $notification->metric, $pet->speciesValue()), 'replace' => []];
        }
        // David 2026-11-27: the evening take-out reminder names the bedtime (the deadline) in the pet's clock.
        if ($notification->type === PushType::TakeOutReminder && str_starts_with((string) $metric, 'evening:')) {
            $clock = app(BehaviourEventService::class)->pottyClock($pet, $pet->quietHours());

            return $clock !== null && $clock['evening'] !== null
                ? ['variant' => null, 'replace' => ['time' => ClockText::at($clock['evening'], $pet->effectiveTimezone())]]
                : $plain;
        }
        // M5-R06-04 (M3-12): the play reminder only when the wand game can start now.
        if ($notification->type === PushType::PlayReminder) {
            return $this->wand->startRefusal($pet, null, now()) === null ? $plain : null;
        }
        if (! in_array($notification->type, [PushType::SoftWarning, PushType::CriticalAlert], true)) {
            return $plain;
        }
        if ($metric === 'hygiene') {
            return ['variant' => $this->hygieneVariant($pet), 'replace' => []];
        }
        if (! in_array($metric, ['hunger', 'thirst'], true)) {
            return $plain;
        }

        $config = $pet->breedConfig();
        if ($config === null) {
            return $plain;
        }

        $now = now();
        $check = $metric === 'hunger'
            ? $this->schedule->feedCheck($pet, $config, $now)
            : $this->schedule->waterCheck($pet, $config, $now);

        if ($check->allowed) {
            return $plain;
        }
        $tz = $pet->effectiveTimezone();
        if ($check->refusal === CareRefusal::NeedsCleaning) {
            $variant = $this->messFirstVariant($pet);
            // M5-R06-06 (QA m1, cats) / M5-R06-06b (dogs, David 2026-10-09): would the meal / water
            // be possible once the mess is gone? Same rules on an in-memory copy with hygiene
            // 100 % (never saved): yes → the first step + "then you can feed it"; later today →
            // the first step + the time; not again today → the mess reminder instead (QA B1,
            // David 2026-10-09: the child must still hear about the mess — otherwise the ladder
            // has already moved on and the pet gets sick unannounced).
            // EscalationService::lowestMetricKey names food / water on a tie with an open mess
            // only in the first two cases (M5-R06-06c, QA m1, David 2026-10-09).
            $after = $this->schedule->checkAfterCleaning($pet, $config, $metric, $now);
            if ($after->allowed) {
                return ['variant' => $variant, 'replace' => []];
            }
            if ($this->schedule->allowedToday($after, $pet, $now)) {
                return ['variant' => $variant.PushCopy::WAIT_SUFFIX, 'replace' => ['time' => ClockText::at($after->nextAllowedAt, $tz)]];
            }

            return ['variant' => $this->hygieneVariant($pet), 'replace' => [], 'metric' => 'hygiene'];
        }

        if ($this->schedule->allowedToday($check, $pet, $now)) {
            return ['variant' => PushCopy::VARIANT_WAIT, 'replace' => ['time' => ClockText::at($check->nextAllowedAt, $tz)]];
        }

        return null;
    }

    /**
     * M3-12: what food / water wait for while hygiene shows 0 %. Cleaning resolves
     * neither a cat's scratching (only the scratcher does — M5-R06-06, QA m3 of R06-05)
     * nor a dog's chewed item (tidied up with a toy — M5-R06-06b, David 2026-10-09):
     * scratching → `scratcher_first` / with another mess `clean_and_scratcher_first`;
     * chewing → `tidy_first` / with another mess `clean_and_tidy_first`; else `clean_first`.
     */
    private function messFirstVariant(Pet $pet): string
    {
        $kinds = $this->openMessKinds($pet);
        if ($kinds->contains(HygieneEventKind::Scratching->value)) {
            return $kinds->count() > 1 ? PushCopy::VARIANT_CLEAN_AND_SCRATCHER_FIRST : PushCopy::VARIANT_SCRATCHER_FIRST;
        }
        if ($kinds->contains(HygieneEventKind::Chewing->value)) {
            return $kinds->count() > 1 ? PushCopy::VARIANT_CLEAN_AND_TIDY_FIRST : PushCopy::VARIANT_TIDY_FIRST;
        }

        return PushCopy::VARIANT_CLEAN_FIRST;
    }

    /**
     * Kinds of the pet's open messes (distinct values).
     *
     * @return Collection<int, string>
     */
    private function openMessKinds(Pet $pet): Collection
    {
        return $this->hygieneEvents->openEvents($pet)
            ->map(fn ($event): string => $event->kind instanceof HygieneEventKind ? $event->kind->value : (string) $event->kind)
            ->unique()
            ->values();
    }

    /**
     * M3-12: a chewed item is not scrubbed away — it is tidied up with "Pospravi
     * in daj igračo" (resolve-chewing). Only chewing open → `tidy`; chewing plus
     * a poop / accident → `clean_and_tidy`; otherwise the plain mess text.
     */
    private function hygieneVariant(Pet $pet): ?string
    {
        $kinds = $this->openMessKinds($pet);
        // M5-R06-05: the cat's scratching is resolved at the scratcher, not cleaned.
        if ($kinds->contains(HygieneEventKind::Scratching->value)) {
            return $kinds->count() > 1 ? PushCopy::VARIANT_CLEAN_AND_SCRATCHER : PushCopy::VARIANT_SCRATCHER;
        }
        if (! $kinds->contains(HygieneEventKind::Chewing->value)) {
            return null;
        }

        return $kinds->count() > 1 ? PushCopy::VARIANT_CLEAN_AND_TIDY : PushCopy::VARIANT_TIDY;
    }

    /**
     * Children among $userIds who still have to sign their own contract for
     * $pet (Pet::caretakerNeedsContract — 423 contract_required for every
     * care action).
     *
     * @param  list<int>  $userIds
     * @return list<int>
     */
    private function childrenWithoutContract(Pet $pet, array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        return User::whereIn('id', $userIds)->get()
            ->filter(fn (User $child): bool => $pet->caretakerNeedsContract($child))
            ->map(fn (User $child): int => (int) $child->id)
            ->values()
            ->all();
    }

    /** M6-W01: the still-open wish a `wish_created` push is about (metric = wish id). */
    private function openWish(PushNotification $notification): ?PetWish
    {
        if (! ctype_digit((string) $notification->metric)) {
            return null;
        }

        return PetWish::whereKey((int) $notification->metric)->where('pet_id', $notification->pet_id)
            ->where('status', WishStatus::Open->value)->first();
    }

    private function petLocked(Pet $pet): bool
    {
        return (bool) $pet->is_hard_stopped || ! $pet->is_active || (bool) $pet->is_game_over || $pet->isIll()
            || $pet->isPaymentLocked();
    }

    private function dispatch(int $notificationId, bool $afterCommit): void
    {
        $pending = SendPushNotification::dispatch($notificationId)->onQueue((string) config('push.queue'));
        if ($afterCommit) {
            $pending->afterCommit();
        }
    }

    /**
     * Send one chunk and store its tickets. On PUSH_TOO_MANY_EXPERIENCE_IDS
     * (tokens of more than one Expo project) the chunk is sent again per
     * project, each group's tickets stored before the next request.
     *
     * @param  Collection<int, DevicePushToken>  $chunk
     * @param  Collection<int, string>  $audience  user id → audience
     * @param  array{variant: string|null, replace: array<string, string>, species: Species, metric?: string}  $copy
     */
    private function sendChunk(PushNotification $notification, Collection $chunk, Collection $audience, ExpoPushClient $client, array $copy): void
    {
        $messages = $chunk->map(fn (DevicePushToken $d): array => $this->message(
            $notification, $d, $audience[$d->user_id] ?? PushNotification::AUDIENCE_CHILD, $copy,
        ))->all();

        try {
            $this->storeTickets($notification, $chunk, $client->send($messages));

            return;
        } catch (ExpoMixedProjectsException $e) {
            $projectOf = [];
            foreach ($e->groups as $project => $tokens) {
                foreach ($tokens as $token) {
                    $projectOf[$token] = $project;
                }
            }
            $groups = $chunk->groupBy(fn (DevicePushToken $d): string => $projectOf[$d->expo_push_token] ?? '?');
            if ($groups->count() < 2) {
                throw $e; // nothing to split by — give up (not retryable)
            }

            Log::warning('Push: tokens of several Expo projects — sending per project', [
                'push_notification_id' => $notification->id,
                'projects' => $groups->count(),
            ]);

            foreach ($groups as $group) {
                $group = $group->values();
                $groupMessages = $group->map(fn (DevicePushToken $d): array => $this->message(
                    $notification, $d, $audience[$d->user_id] ?? PushNotification::AUDIENCE_CHILD, $copy,
                ))->all();
                $this->storeTickets($notification, $group, $client->send($groupMessages));
            }
        }
    }

    /**
     * One Expo message. data = {type, pet_id} only (third parties).
     *
     * Clock times are rendered per phone (David 2026-11-16): the receiving
     * person's `users.time_format`, `auto` = this phone's own setting
     * (`device_push_tokens.hour12`; null = an older app → 24 h, as before) —
     * the same text that person's app shows.
     *
     * @param  array{variant: string|null, replace: array<string, string>, species: Species, metric?: string}  $copy
     * @return array<string, mixed>
     */
    private function message(PushNotification $notification, DevicePushToken $device, string $audience, array $copy): array
    {
        $type = $notification->type;
        $variant = $copy['variant'];
        if (($device->user?->timeFormat() ?? TimeFormat::Auto)->hour12On($device->hour12)) {
            foreach (PushCopy::CLOCK_PLACEHOLDERS as $key) {
                if (isset($copy['replace'][$key])) {
                    $copy['replace'][$key] = ClockText::to12h($copy['replace'][$key], PushCopy::locale($device->locale));
                }
            }
        }

        return [
            'to' => $device->expo_push_token,
            // M1-18: in this install's language (null → default).
            // David 2026-10-17: the pet's name as the title when set (else PetPrep).
            'title' => PushCopy::title($device->locale, $notification->pet?->name),
            'body' => PushCopy::body($type, $copy['metric'] ?? $notification->metric, $audience, $device->locale, $variant, $copy['replace'], $copy['species']),
            'data' => array_merge([
                'type' => $type->value,
                'pet_id' => $notification->pet_id,
            ], $type === PushType::WishCreated ? ['wish_id' => (int) $notification->metric] : []),
            'sound' => 'default',
            'priority' => $type->isUrgent() ? 'high' : 'default',
            'channelId' => $type->androidChannel(),
            'ttl' => $type->ttlSeconds(),
        ];
    }

    /**
     * @param  Collection<int, DevicePushToken>  $chunk
     * @param  list<array<string, mixed>>  $tickets
     */
    private function storeTickets(PushNotification $notification, Collection $chunk, array $tickets): void
    {
        foreach ($chunk as $i => $device) {
            $ticket = $tickets[$i] ?? [];
            $ok = ($ticket['status'] ?? null) === 'ok';
            $error = $ok ? null : $this->errorCode($ticket);

            PushTicket::insertOrIgnore([[
                'push_notification_id' => $notification->id,
                'device_push_token_id' => $device->id,
                'ticket_id' => $ok && is_string($ticket['id'] ?? null) ? $ticket['id'] : null,
                'status' => $ok ? 'ok' : 'error',
                'error' => $error,
                'created_at' => now(),
                'updated_at' => now(),
            ]]);

            if ($error !== null) {
                $this->handleDeviceError($device->id, $error, 'ticket');
            }
        }
    }

    private function handleDeviceError(int $deviceId, string $error, string $stage): void
    {
        if ($error === 'DeviceNotRegistered') {
            $this->devices->disable($deviceId, $error);

            return;
        }

        Log::warning('Push: Expo reported an error', [
            'device_push_token_id' => $deviceId,
            'stage' => $stage,
            'error' => $error,
        ]);
    }

    /**
     * @param  array<string, mixed>  $ticketOrReceipt
     */
    private function errorCode(array $ticketOrReceipt): string
    {
        $code = $ticketOrReceipt['details']['error'] ?? null;

        return mb_substr(is_string($code) && $code !== '' ? $code : 'unknown', 0, 64);
    }

    private function markSuppressed(PushNotification $notification, string $reason): void
    {
        $notification->forceFill([
            'status' => PushNotification::STATUS_SUPPRESSED,
            'suppressed_reason' => $reason,
        ])->save();

        Log::info('Push: suppressed at send time', [
            'push_notification_id' => $notification->id,
            'reason' => $reason,
        ]);
    }

    /** M6-V01: a `dose:{id}` medicine push is still worth sending (not given, window open). */
    private function doseStillDue(?string $metric): bool
    {
        if ($metric === null || ! str_starts_with($metric, 'dose:')) {
            return false;
        }
        $dose = PetRecoveryDose::find((int) substr($metric, 5));

        return $dose !== null && $dose->isOpenAt(now());
    }
}
