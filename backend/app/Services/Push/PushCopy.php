<?php

namespace App\Services\Push;

use App\Enums\PushType;
use App\Enums\Species;
use App\Enums\TrainingCommand;
use App\Models\PushNotification;
use App\Support\RequestLocale;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Log;

/**
 * Push texts (M3-02, PRODUCT_SPEC §6/§7, DECISIONS 2026-10-05), per language
 * since M1-18: lang/<locale>/push.php. The caller passes the device's
 * language (`device_push_tokens.locale`); null or unsupported → the default
 * (config/locales.php, English).
 *
 * - Title = the pet's name when the parent set one, else "PetPrep" (title(),
 *   David 2026-10-17). Bodies never contain any name, and the child's name or
 *   nickname never appears in any push (Expo / APNs / FCM are third parties,
 *   and lock screens are public).
 * - Phase 1 / 2 hunger texts are the spec wording; the other metrics follow
 *   the same pattern. Phase 2 hunger / thirst never threaten illness (David
 *   2026-11-25: hunger and thirst never make the pet ill — only hygiene and the
 *   walk do; the old "zbolel v 30 minutah" text was untrue). Energy is the daily walk, not on the phase ladder: one
 *   `walk_reminder` per day (PR #35) — no "zbolel v 30 minutah"
 *   (a walk can't be missed in 30 min, DECISIONS 2026-10-03).
 * - Phase 3 = the spec sentence for the parent plus what is missing.
 * - M3-12 (David 2026-10-07): a push never asks for an action the app refuses
 *   at that moment. NotificationService::deliver() asks CareScheduleService
 *   and passes a variant: `wait` ("next meal at 17:00", "water again at
 *   15:30") or `clean_first` (hygiene 0 % blocks food and water); when the
 *   action is not possible again today the reminder is not sent at all.
 *   Hygiene reminders say `tidy` / `clean_and_tidy` while a chewed item is
 *   open (it is tidied up with a toy, not scrubbed), and (cat, M5-R06-05)
 *   `scratcher` / `clean_and_scratcher` while a scratching is open (carried
 *   to the scratcher + praise).
 *
 * Metric keys: hunger | thirst | hygiene (walk reminder: energy); illness uses
 * hygiene | walk (its reason); game over has none.
 *
 * Species (M5-R06-06, plan T8): a cat gets `push.cat.<key>` (EN + SL, the
 * Slovenian "muca" is feminine, so separate texts — not a swapped noun). A key
 * without a cat text is dog-only (walk, chewing — a cat never gets those) and
 * falls back to the dog text; `CatPushTextsTest` keeps that list explicit. A cat
 * key missing in a language falls back to the cat key of the default language
 * (logged), never to a dog text.
 * The cat-only keys (play / litter reminders, scratcher variants) live only
 * under `cat`. Dog output is byte-identical to before (DogPushTextSnapshotTest).
 */
final class PushCopy
{
    private const METRICS = ['hunger', 'thirst', 'hygiene'];

    private const ILLNESS_REASONS = ['hygiene', 'walk'];

    /** M3-12 copy variants of phase 1 / 2 reminders whose action is refused right now. */
    public const VARIANT_WAIT = 'wait';

    public const VARIANT_CLEAN_FIRST = 'clean_first';

    /**
     * M5-R06-06 (QA m3 of R06-05): food / water are refused while a cat's scratching is
     * open, but cleaning does not resolve it (POST /pet/clean leaves it) — "first carry
     * it to the scratcher"; with a mess next to the tray as well, "clean and scratcher".
     */
    public const VARIANT_SCRATCHER_FIRST = 'scratcher_first';

    public const VARIANT_CLEAN_AND_SCRATCHER_FIRST = 'clean_and_scratcher_first';

    /**
     * M5-R06-06b (David 2026-10-09): food / water are refused while a dog's chewed item is
     * open, but cleaning does not resolve it — "tidy first" (+ "clean and tidy first").
     */
    public const VARIANT_TIDY_FIRST = 'tidy_first';

    public const VARIANT_CLEAN_AND_TIDY_FIRST = 'clean_and_tidy_first';

    /**
     * M5-R06-06 (QA m1, cats) / M5-R06-06b (dogs, David 2026-10-09): the same first step, but
     * the meal / water stays refused until :time even once the mess is gone (no "then you
     * can feed it"). Variant = first-step variant + WAIT_SUFFIX.
     */
    public const WAIT_SUFFIX = '_wait';

    /**
     * Placeholders that hold a clock time (24 h text from ClockText::at).
     * NotificationService::message() turns them into the receiving person's
     * 12 h format when their choice / phone says so (David 2026-11-16).
     */
    public const CLOCK_PLACEHOLDERS = ['time'];

    public const VARIANT_CLEAN_FIRST_WAIT = 'clean_first_wait';

    public const VARIANT_SCRATCHER_FIRST_WAIT = 'scratcher_first_wait';

    public const VARIANT_CLEAN_AND_SCRATCHER_FIRST_WAIT = 'clean_and_scratcher_first_wait';

    public const VARIANT_TIDY_FIRST_WAIT = 'tidy_first_wait';

    public const VARIANT_CLEAN_AND_TIDY_FIRST_WAIT = 'clean_and_tidy_first_wait';

    private const VARIANTS = [
        self::VARIANT_WAIT, self::VARIANT_CLEAN_FIRST, self::VARIANT_SCRATCHER_FIRST, self::VARIANT_CLEAN_AND_SCRATCHER_FIRST,
        self::VARIANT_CLEAN_FIRST_WAIT, self::VARIANT_SCRATCHER_FIRST_WAIT, self::VARIANT_CLEAN_AND_SCRATCHER_FIRST_WAIT,
        self::VARIANT_TIDY_FIRST, self::VARIANT_CLEAN_AND_TIDY_FIRST, self::VARIANT_TIDY_FIRST_WAIT, self::VARIANT_CLEAN_AND_TIDY_FIRST_WAIT,
    ];

    /** M3-12 hygiene variants while a chewed item is open (only chewing / chewing + another mess). */
    public const VARIANT_TIDY = 'tidy';

    public const VARIANT_CLEAN_AND_TIDY = 'clean_and_tidy';

    /** M5-R06-05 hygiene variants while the cat's scratching is open (resolved at the scratcher, not cleaned). */
    public const VARIANT_SCRATCHER = 'scratcher';

    public const VARIANT_CLEAN_AND_SCRATCHER = 'clean_and_scratcher';

    private const HYGIENE_VARIANTS = [self::VARIANT_TIDY, self::VARIANT_CLEAN_AND_TIDY, self::VARIANT_SCRATCHER, self::VARIANT_CLEAN_AND_SCRATCHER];

    /** Cleaning is never refused (outside locks), so only food and water have variants. */
    private const VARIANT_METRICS = ['hunger', 'thirst'];

    /** Top-level groups that exist only under `push.cat` (the cat's own pushes and variants). */
    public const CAT_ONLY_GROUPS = [
        'play_reminder', 'litter_reminder', 'scratcher', 'clean_and_scratcher', 'scratcher_first', 'clean_and_scratcher_first',
        'scratcher_first_wait', 'clean_and_scratcher_first_wait',
    ];

    public static function locale(?string $locale): string
    {
        return RequestLocale::isSupported($locale) ? (string) $locale : RequestLocale::default();
    }

    /**
     * The push title: the pet's name when a parent set one (David 2026-10-17 — a label
     * only, never inside a sentence: no Slovenian declension), otherwise "PetPrep".
     */
    public static function title(?string $locale = null, ?string $petName = null): string
    {
        $name = $petName === null ? '' : trim($petName);

        return $name !== '' ? $name : self::line('title', self::locale($locale));
    }

    /**
     * @param  string|null  $variant  M3-12, phase 1 / 2 only. Hunger / thirst: `wait` (refused now —
     *                                "next meal at :time"); while a mess blocks them (hygiene 0 %)
     *                                `clean_first`, dog chewing `tidy_first` / `clean_and_tidy_first`,
     *                                cat scratching `scratcher_first` / `clean_and_scratcher_first`,
     *                                each also as `<variant>_wait` (+ :time) when the action stays
     *                                refused until later today once the mess is resolved. Hygiene:
     *                                `tidy` / `clean_and_tidy` (dog chewing), `scratcher` /
     *                                `clean_and_scratcher` (cat scratching). Null = the plain text.
     * @param  array<string, string>  $replace  e.g. ['time' => '17:00'] for `wait`.
     * @param  Species  $species  M5-R06-06: the pet's species (cat texts under `push.cat`).
     */
    public static function body(PushType $type, ?string $metric, string $audience, ?string $locale = null, ?string $variant = null, array $replace = [], Species $species = Species::Dog): string
    {
        $locale = self::locale($locale);
        $line = fn (string $key, array $with = []): string => self::line($key, $locale, $with, $species);
        $audience = $audience === PushNotification::AUDIENCE_PARENT
            ? PushNotification::AUDIENCE_PARENT
            : PushNotification::AUDIENCE_CHILD;
        $phaseMetric = in_array($metric, self::METRICS, true) ? $metric : 'hunger';

        // M3-12: a reminder never asks for an action the app refuses right now.
        if (in_array($type, [PushType::SoftWarning, PushType::CriticalAlert], true)
            && in_array($variant, self::VARIANTS, true)
            && in_array($phaseMetric, self::VARIANT_METRICS, true)) {
            return $line("{$variant}.{$phaseMetric}", $replace);
        }
        if (in_array($type, [PushType::SoftWarning, PushType::CriticalAlert], true)
            && $phaseMetric === 'hygiene'
            && in_array($variant, self::HYGIENE_VARIANTS, true)) {
            return $line($variant.'.'.($type === PushType::SoftWarning ? 'soft' : 'critical'));
        }

        return match ($type) {
            PushType::SoftWarning => $line("soft.{$phaseMetric}"),
            PushType::CriticalAlert => $line("critical.{$phaseMetric}"),
            PushType::WalkReminder => $line('walk_reminder'),
            // M5-R06-04: the cat's daily play reminder (push.cat.play_reminder).
            PushType::PlayReminder => $line('play_reminder'),
            // M5-R06-05: an open litter use is due within the hour (push.cat.litter_reminder).
            PushType::LitterReminder => $line('litter_reminder'),
            // M5-R02 morning rule (dog puppy only): the night ended, take the puppy out.
            // Evening rule (David 2026-11-26, metric `evening:<Y-m-d>`): out once more before bed.
            // David 2026-11-27: with the bedtime as `:time` (sent inside the window) »… najkasneje ob 21:00«.
            PushType::TakeOutReminder => str_starts_with((string) $metric, 'evening:')
                ? (isset($replace['time']) ? $line('take_out_reminder_evening_at', $replace) : $line('take_out_reminder_evening'))
                : $line('take_out_reminder'),
            PushType::ParentAlarm => trim($line('parent_alarm').' '.(in_array($metric, self::METRICS, true)
                ? $line("parent_alarm_detail.{$metric}")
                : '')),
            // A cat is never sick from a missed walk (CAT_SPEC Q2): a stray `walk` reason reads as `other`.
            PushType::Illness => $line('illness.'.$audience.'.'.(in_array($metric, self::ILLNESS_REASONS, true) && ! ($species === Species::Cat && $metric === 'walk') ? $metric : 'other')),
            PushType::GameOver => $line("game_over.{$audience}"),
            // M3-11: only parents got the trial reminder (not sent since M3-13; stored rows still render).
            PushType::TrialEnding => $line('trial_ending'),
            // M6-T01: 7 and 30 days after the trial ended, the pet still sleeps (parents only).
            PushType::TrialFollowUp => $line('trial_follow_up'),
            // M6-V01: a recovery medicine dose is due (children; species-neutral).
            PushType::MedicineDue => $line('medicine_due'),
            // `no_trial` = the challenge started without a free trial (every birth since
            // M3-13) — parents get no "the free trial has ended".
            // M6-T01 `trial_ended` = the end of the family's 7-day trial (both audiences have own copy).
            PushType::PaymentRequired => $line('payment_required.'.$audience.match (true) {
                $metric === 'trial_ended' => '_trial_ended',
                $metric === 'no_trial' && $audience === PushNotification::AUDIENCE_PARENT => '_no_trial',
                default => '',
            }),
            // M2-01d: parents only; species-neutral, no names (`report` = no certificate this time).
            PushType::ChallengeCompleted => $line('challenge_completed.'.($metric === 'report' ? 'report' : 'certificate')),
            // M5-T06: the preparation ended. The title carries the name (when set); the body never does.
            PushType::PetReady => $line('pet_ready.'.$audience),
            // M5-T13: the first birthday; child "ti", parent "vi" (SL). No name in the body.
            PushType::PetBirthday => $line('pet_birthday.'.$audience),
            // M5-R18 / R20: the parent's groomer / bath reminder (metric `<task>:<period>`); formal, no name.
            PushType::CareReminder => $line('care_reminder.'.(str_starts_with((string) $metric, 'bath') ? 'bath' : 'groomer_visit')),
            // M6-W01: parents only, formal; `variant` = the item variant (dog_bed …) → its accusative form.
            PushType::WishCreated => $line('wish_created.body', ['item' => $line('wish_items.'.(is_string($variant) && Lang::has("push.wish_items.{$variant}", $locale, false) ? $variant : 'other'))]),
            // M6-W03: the child's news; `variant` = the item variant → one whole sentence per item (no declension).
            PushType::ItemReady => $line('item_ready.'.(is_string($variant) && Lang::has("push.item_ready.{$variant}", $locale, false) ? $variant : 'other')),
            // M6-U02: parents only, formal; dog / cat text, no names, no price.
            PushType::UpgradeReminder => $line('upgrade_reminder'),
            // M6-C03 (CHAPTERS_SPEC §2a): parents only, formal; never the child's name, no price.
            // M6-C07: metric = the wished chapter (3 → »Starost«; older rows without a metric = chapter 2).
            PushType::ChapterWish => $line($metric === '3' ? 'chapter_wish_3' : 'chapter_wish'),
            // School milestone (David 2026-11-28): parents only; metric = the command → its name in
            // this language (the app's names), inside quotes; never the child's name.
            PushType::CommandLearned => in_array($metric, TrainingCommand::values(), true)
                ? $line('command_learned.body', ['command' => $line("command_learned.commands.{$metric}")])
                : $line('command_learned.other'),
        };
    }

    /**
     * The text for $key: a cat's own `push.cat.<key>` when it exists in that language
     * (cat-only groups always resolve there), else the dog key (dog-only keys).
     *
     * @param  array<string, string>  $replace
     */
    /**
     * M6-P04 »Moj pravi ljubljenček« (parents only): `health` — the health reminders due today
     * (`$count`; one reminder names its kind, never the parent's own title), `streak` — the
     * streak of `$count` days whose tasks for today are still open. Never names a child.
     */
    public static function realPet(string $kind, ?string $locale, int $count, ?string $reminderKind = null): string
    {
        $locale = self::locale($locale);
        if ($kind === 'streak') {
            return self::line('real_pet.streak', $locale, ['days' => $count]);
        }
        if ($count === 1) {
            $what = self::line('real_pet.kinds.'.($reminderKind ?? 'other'), $locale);
            if ($what === '' || str_starts_with($what, 'push.')) {
                $what = self::line('real_pet.kinds.other', $locale);
            }

            return self::line('real_pet.health_one', $locale, ['what' => $what]);
        }

        return self::line('real_pet.health_many', $locale, ['count' => $count]);
    }

    private static function line(string $key, string $locale, array $replace = [], Species $species = Species::Dog): string
    {
        $catOnly = in_array(explode('.', $key)[0], self::CAT_ONLY_GROUPS, true);
        if ($species === Species::Cat || $catOnly) {
            if (Lang::has("push.cat.{$key}", $locale, false)) {
                $key = "cat.{$key}";
            } elseif (($default = RequestLocale::default()) !== $locale && Lang::has("push.cat.{$key}", $default, false)) {
                // A language without this cat text: the cat text in the default language, never a dog text.
                Log::warning('Push: cat text missing in this language, using the default language', ['key' => $key, 'locale' => $locale]);
                $key = "cat.{$key}";
                $locale = $default;
            }
        }
        $line = trans("push.{$key}", $replace, $locale);

        return is_string($line) ? $line : '';
    }
}
