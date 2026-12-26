<?php

namespace App\Enums;

use App\Services\VetRecoveryService;

/**
 * Escalation pushes (M3-02, PRODUCT_SPEC §6/§7). The values equal the
 * PetUpdated event types of the same escalation step (except walk_reminder,
 * which replaces phase 1 / 2 when energy is the cause), so the app can treat a
 * push tap and a live event alike. Mirrored in the
 * `push_notifications_type_check` constraint.
 */
enum PushType: string
{
    /** Phase 1 — gentle reminder to the caretaker children. */
    case SoftWarning = 'soft_warning';

    /** Phase 2 — critical reminder (high priority, sound, alarm channel). */
    case CriticalAlert = 'critical_alert';

    /**
     * Phase 1 / 2 caused by energy = the daily walk (PR #35 review): a normal
     * reminder, never alarm style, at most one per family-local day and not
     * earlier than 2 h after the day's last quiet stretch ended.
     */
    case WalkReminder = 'walk_reminder';

    /**
     * M5-R06-04: the cat's counterpart of the walk reminder — the play meter
     * (energy column, CAT_SPEC §5.2) shows ≤ 30 %. Same rules: normal
     * priority, at most one per family-local day, not before the walk
     * reminder floor; dropped when the wand game cannot start now (M3-12).
     */
    case PlayReminder = 'play_reminder';

    /**
     * M5-R06-05: the cat's litter is waiting — an open litter use whose scoop
     * deadline is less than an hour away (outside quiet hours). Caretaker
     * children, normal priority, once per litter use; dropped when the tray
     * was scooped meanwhile (the app can always scoop outside locks — M3-12).
     */
    case LitterReminder = 'litter_reminder';

    /**
     * M5-R02 morning rule (David 2026-11-08 »ja, daj 30 min«): the night's quiet
     * stretch just ended and the puppy must go out within
     * `behaviour.puppy.morning_take_out_minutes` — »Dobro jutro! Kuža mora …
     * ven«. Caretaker children, normal priority, once per pet and family-local
     * day (metric `morning:<Y-m-d>`); decided at the first tick after the
     * night's end; dropped at send time once the puppy was taken out (or had
     * its accident), in quiet hours or while the pet is locked. Dog puppies
     * with behaviour events only. Evening rule (David 2026-11-26): the same
     * type with metric `evening:<Y-m-d>` at the start of the evening window
     * before bedtime — »Kuža mora pred spanjem še ven …« (PushCopy by metric).
     */
    case TakeOutReminder = 'take_out_reminder';

    /** Phase 3 — parent alarm (all parents of the family). */
    case ParentAlarm = 'parent_intervention_alarm';

    /** The pet went to the vet for 12 h — parents + caretakers. */
    case Illness = 'illness_triggered';

    /** Virtual Shelter Intervention — parents + caretakers. */
    case GameOver = 'game_over_virtual_shelter';

    /**
     * M3-11: trial day 6 of an unpaid challenge — "the trial ends tomorrow",
     * parents only. **No longer sent since M3-13** (no free trial, David
     * 2026-10-08); kept for stored rows and the DB CHECK.
     */
    case TrialEnding = 'trial_ending';

    /**
     * M3-11 / M3-13: the pet waits for the parent (lock reason
     * `payment_required` — at birth, or when a pre-M3-13 trial ends) —
     * parents + caretakers (kind child copy), once per lock start.
     */
    case PaymentRequired = 'payment_required';

    /**
     * M2-01d (CERTIFICATE_SPEC, David 2026-10-12): a child's 12-week challenge
     * ended — parents only, once per (pet, child) row of
     * `challenge_certificates` (metric `certificate` = ready to generate,
     * `report` = the report is available). News, not a reminder: also sent
     * for a game-over pet, held over quiet hours.
     */
    case ChallengeCompleted = 'challenge_completed';

    /**
     * M5-T06 (APP_REFINEMENT_SPEC §13, David 2026-10-20): the pet's preparation
     * ended — »Vse je pripravljeno« to the caretaker children and the family's
     * parents (David 2026-10-21), once per pet, only when the preparation was
     * shown and ended within 2 h (PetPreparationService::announces).
     * Good news, normal priority; dropped over quiet hours (the in-app message
     * still says it) and while the pet is locked.
     */
    case PetReady = 'pet_ready';

    /**
     * M5-T13 (APP_REFINEMENT_SPEC §9, David 2026-10-20): the pet turns 1 by the
     * simulation's age formula — caretaker children + parents, once per pet
     * (PetBirthdayService::celebrate). Good news, normal priority; held (not
     * dropped) over quiet hours — the day starts at the family-local midnight,
     * which is usually inside the night window — and dropped while the pet is locked.
     */
    case PetBirthday = 'pet_birthday';

    /**
     * M5-R18 / R20 follow-up (David 2026-10-24, answer (d)): a parent reminder
     * (groomer visit, bath) of a dog with care tasks — a new period started.
     * Parents only (formal copy, no name in the body), once per (pet, task,
     * period) — metric `<task>:<period index>` (CareReminderPushService); not
     * sent when the parent already confirmed it, dropped while the pet is locked.
     * Normal priority; held (not dropped) over quiet hours, like the birthday.
     */
    case CareReminder = 'care_reminder';

    /**
     * M6-W01 »Želje« (WISHES_API §6, David 2026-10-27): a child wished for an item —
     * the family's parents (formal copy, no names in the body; title = the pet's name
     * when set). Metric = the wish id; data carries `wish_id`. Max one per child per
     * 10 minutes (WishService); held over quiet hours; sent while the pet is
     * hard-stopped / ill (wishing is not a care action); dropped when the wish is no
     * longer open at delivery.
     */
    case WishCreated = 'wish_created';

    /**
     * M6-W03 (SHOP_SPEC §3 step 4, David 2026-11-03): the content of a bought item is there
     * (or will not come — the item is shown without it) — »Nova postelja je tu!« to the pet's
     * caretaker children (child copy, the pet's name only as the title). Metric = the item key;
     * once per (pet, item, design) — ItemMediaService::settle guards with item_media_notices (a
     * new life stage refreshes the picture without a second push). Held over quiet hours (news,
     * like the birthday); dropped while the pet is locked. Child pushes follow the pet opened
     * last (delivery rule of 2026-11-02).
     */
    case ItemReady = 'item_ready';

    /**
     * M6-U02 (FREE_PET_UPGRADE_SPEC U5 / D1 / §5.7, David 2026-11-10): the day-7 reminder of a
     * FREE pet — 7 days after the contract, with a child action on at least 5 of those 7
     * pet-local days: »Je čas za pravi preizkus?«. Parents only (formal copy; title = the
     * pet's name when set; the body never names the child), once per pet
     * (UpgradeReminderService guards with `pets.upgrade_reminder_sent_at`). Normal priority;
     * held (not dropped) over quiet hours; dropped while the pet is locked and when the pet is
     * no longer an upgradeable free pet at delivery (bought, game over). Never a price.
     */
    case UpgradeReminder = 'upgrade_reminder';

    /**
     * M6-T01 (TRIAL_SPEC T9, David 2026-12-07): 7 and 30 days after the family's 7-day trial
     * ended without a purchase, one gentle note to the family's parents that the pet still
     * sleeps and waits (metric `7` / `30`) — then nothing more. Never the children, never a
     * price. TrialReminderService guards with `pets.trial_reminders_sent`. Sent while the pet
     * is payment-locked (that is its subject — lock news); dropped at delivery once the pet
     * is paid, game over or inactive.
     */
    case TrialFollowUp = 'trial_follow_up';

    /**
     * School milestone (David 2026-11-28): a child's training session made the dog LEARN a
     * command for the first time (PetTrainingSkill::isMastered) — »Kuža zna nov ukaz:
     * »Prostor«!« to the family's parents (never the children; title = the pet's name when
     * set; the body names the command, never the child). Metric = the command (sit | come |
     * place | potty); once per pet + command ever (TrainingService writes
     * `pet_training_skills.learned_at` once; isDuplicate also refuses a second row with the
     * same metric). Good news, normal priority; held (not dropped) over quiet hours; sent even
     * when the pet is locked at delivery (like WishCreated — good news never vanishes, QA #1737 m1). Dog only — school is dog-only.
     */
    case CommandLearned = 'command_learned';

    /**
     * M6-V01 (VET_RECOVERY_SPEC §6, David 2026-12-08): a recovery medicine dose window
     * opened — »Čas je za zdravilo« to the caretaker children. Metric `dose:{id}`, once
     * per dose (VetRecoveryService marks `push_decided`); dropped at delivery once the
     * dose is given or its window closed. Normal priority, held over quiet hours.
     */
    case MedicineDue = 'medicine_due';

    /**
     * M6-C03 (CHAPTERS_SPEC §2a): a child sent a wish for the next chapter — »Vaš otrok si želi
     * naslednje poglavje« to the family's parents (never the children; title = the pet's name
     * when set; the body never names the child, never a price). Once per wish (ChapterWishService
     * writes `pets.chapter_wish_at` once); dropped at delivery when the wish is no longer open.
     * Normal priority; held (not dropped) over quiet hours; not dropped while the pet is locked.
     */
    case ChapterWish = 'chapter_wish';

    /** Phase 2 and above (not the walk reminder, not billing news): high priority, Android channel "alarm". */
    public function isUrgent(): bool
    {
        return ! in_array($this, [self::SoftWarning, self::WalkReminder, self::PlayReminder, self::LitterReminder, self::TakeOutReminder, self::TrialEnding, self::PaymentRequired, self::ChallengeCompleted, self::PetReady, self::PetBirthday, self::CareReminder, self::WishCreated, self::ItemReady, self::UpgradeReminder, self::CommandLearned, self::TrialFollowUp, self::MedicineDue, self::ChapterWish], true);
    }

    /**
     * Sent even while the pet is hard-stopped / inactive / game over / ill /
     * payment-locked, and held (not dropped) over quiet hours: the news itself
     * is the lock (or, for the trial reminder, a once-only billing notice;
     * M2-01d: the end of a child's challenge, which may follow a game over).
     */
    public function isLockNews(): bool
    {
        return in_array($this, [self::Illness, self::GameOver, self::TrialEnding, self::PaymentRequired, self::ChallengeCompleted, self::TrialFollowUp], true);
    }

    /**
     * Held until the quiet stretch ends instead of being dropped: the lock news,
     * (M5-T13) the birthday, which becomes due at the family-local midnight, and
     * (M5-R18 / R20) the parent's care reminder (a period may start at night).
     */
    public function holdsOverQuietHours(): bool
    {
        return $this->isLockNews() || $this === self::PetBirthday || $this === self::CareReminder || $this === self::WishCreated || $this === self::ItemReady
            || $this === self::UpgradeReminder || $this === self::CommandLearned || $this === self::ChapterWish;
    }

    /**
     * Care reminders that ask the child to do something (feed, water, clean,
     * walk) — M3-12: only children who can act right now get them (not a
     * caretaker who still has to sign their contract).
     */
    public function asksChildToAct(): bool
    {
        return in_array($this, [self::SoftWarning, self::CriticalAlert, self::WalkReminder, self::PlayReminder, self::LitterReminder, self::TakeOutReminder], true);
    }

    /**
     * The once-a-day reminders outside the phase ladder: the dog's walk and
     * (M5-R06-04) the cat's play — one per family-local day, not before the
     * walk-reminder floor, dropped once the day is over.
     */
    public function isDailyReminder(): bool
    {
        return $this === self::WalkReminder || $this === self::PlayReminder;
    }

    /**
     * Asks someone to do something for the pet. M6-C08: stopped once the parent chose »pravi
     * ljubljenček« / »dovolj« on the closing screen (StoryService::remindersStopped). News
     * (certificate, birthday, a ready item …) still comes.
     */
    public function isReminder(): bool
    {
        return $this->asksChildToAct() || in_array($this, [self::ParentAlarm, self::CareReminder, self::MedicineDue, self::ChapterWish], true);
    }

    /** Android notification channel (created by the app, M3-02). */
    public function androidChannel(): string
    {
        return $this->isUrgent() ? 'alarm' : 'default';
    }

    /**
     * Seconds Expo / APNs / FCM keep trying to deliver: a reminder that
     * arrives hours late is wrong, an illness / game over is still news.
     */
    public function ttlSeconds(): int
    {
        return match ($this) {
            self::SoftWarning, self::CriticalAlert, self::WalkReminder, self::PlayReminder, self::LitterReminder => 3600,
            // The morning deadline is this far away: a later delivery would be wrong.
            self::TakeOutReminder => max(60, (int) config('behaviour.puppy.morning_take_out_minutes', 30) * 60),
            self::ParentAlarm => 3 * 3600,
            self::Illness, self::GameOver, self::TrialEnding, self::PaymentRequired, self::ChallengeCompleted, self::TrialFollowUp => 12 * 3600,
            // "Ready" hours later is stale — the app shows it anyway.
            self::PetReady => 3600,
            // M5-T13: still news later that day.
            self::PetBirthday => 12 * 3600,
            // A reminder for a period of weeks: still useful hours later.
            self::CareReminder => 12 * 3600,
            // M6-W01: the wish waits on the list anyway.
            self::WishCreated => 12 * 3600,
            // M6-W03: the new item is still news later that day.
            self::ItemReady => 12 * 3600,
            // M6-U02: the dashboard card says the same; still useful later that day.
            self::UpgradeReminder => 12 * 3600,
            // School milestone: still news later that day.
            self::CommandLearned => 12 * 3600,
            // M6-C03: the wish waits on the dashboard anyway.
            self::ChapterWish => 12 * 3600,
            // M6-V01: the dose window is this long; dropped at delivery once it closed anyway.
            self::MedicineDue => VetRecoveryService::DOSE_WINDOW_MINUTES * 60,
        };
    }
}
