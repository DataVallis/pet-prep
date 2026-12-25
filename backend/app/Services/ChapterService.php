<?php

namespace App\Services;

use App\Enums\ChallengeCreditRevokeReason;
use App\Enums\ChapterEnding;
use App\Enums\LifeStage;
use App\Enums\PetPlan;
use App\Events\PetUpdated;
use App\Exceptions\ChapterException;
use App\Jobs\RegeneratePetStageMedia;
use App\Models\ChallengeCertificate;
use App\Models\ChapterCredit;
use App\Models\Family;
use App\Models\Pet;
use App\Models\PetCaretaker;
use App\Models\PetContract;
use App\Models\PetTrainingSkill;
use App\Models\PurchaseEvent;
use App\Models\User;
use App\Services\Media\PetMediaService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Chapters of the same pet (CHAPTERS_SPEC, David 2026-12-05 O1–O7): chapter 1 = the 12-week
 * challenge, chapter 2 »Najstnik« = 8 more weeks with the same dog (one-off purchase, parent only).
 *
 *  - O1 (age freeze, every challenge pet, NOT behind the switch): the dog stops ageing at the end
 *    of its chapter until the next chapter is bought — Pet::ageFreezeAt() →
 *    LifeStageService::ageMonthsAt(). No new life stage, so no new stage media without revenue.
 *  - Purchase: a store purchase of a chapter product (`services.revenuecat.chapter_products`,
 *    product => chapter) = one `chapter_credits` row (webhook, never auto-assigned); the parent
 *    app starts the chapter for a pet (POST /api/parent/pets/{pet}/chapters/start → start()).
 *  - Start: `pets.chapter` = 2, `chapter_started_at` = now (the chapter's clock: Care Score,
 *    8-week progress, certificate — Pet::challengeClockStart()), the age continues from the
 *    frozen age (`age_resumed_from_months`).
 *  - Certificate (O4): Care Score ≥ 70 AND every teen command learned (milestoneMet()); a
 *    certificate row per (pet, child, chapter).
 *  - Refund of a started chapter: `chapter_revoked_at` — the dog stops ageing at once and the
 *    chapter ends without a certificate (no game-play lock: core care never stops).
 *  - Switch: `app_settings.chapters` (ChaptersMode, default off) gates offer + start only.
 *
 * Offer rules (offer()): a born, active challenge DOG that arrived as a puppy (David's decision
 * pending — recommended »samo psom, ki so prišli kot mladiček«), not game over, whose chapter 1
 * is over on its own clock AND every active caretaker child has their chapter-1 row (so a child
 * who joined later finishes first). Cats: later, after CAT_SPEC (§1).
 *
 * Lock order: family row → pet row → credit rows (webhook and start alike).
 */
class ChapterService
{
    /** Program days per chapter (O7: 12 / 8 / 6 weeks). */
    public const CHAPTER_DAYS = [1 => 84, 2 => 56, 3 => 42];

    /**
     * The last chapter there is (M6-C07: chapter 3 »Starost«). Chapter 3 has its own admin switch
     * (`chapter_3`, AppSettingsService::chapterThreeEnabledForFamily) because it goes public only
     * after the expert review (§7).
     */
    public const LAST_BUYABLE_CHAPTER = 3;

    /** Days into chapter 3 until which the parent may still switch the ending to »Slovo« (§4.4: »do 5. tedna«). */
    public const GOODBYE_CHOICE_DAYS = 35;

    /**
     * The age freeze comes this long after a chapter's end on the absolute clock, so the last
     * weekly birthday of the chapter (local wall clock) still counts across a DST change.
     */
    public const AGE_FREEZE_MARGIN_SECONDS = 7200;

    /**
     * Chapter 2 milestone (O4): the teen command set (§3.2: »k nogi«, »pusti«, »počakaj«) —
     * TrainingCommand::teen() (M6-C02).
     */
    public const TEEN_COMMANDS = ['heel', 'leave', 'wait'];

    public function __construct(
        private readonly AppSettingsService $settings,
        private readonly LifeStageService $lifeStages,
        private readonly ChallengeCertificateService $certificates,
        private readonly VetCheckupService $vetCheckups,
        private readonly HolidayCareService $holidays,
    ) {}

    /**
     * The chapters deploy (migration `add_chapters`, run once): every born, profiled challenge pet
     * whose 12 weeks are already over at $now gets `age_frozen_at` = $now — it keeps the age it
     * has today (never younger) and stops ageing from then on. Returns how many were frozen.
     */
    public static function freezeFinishedChapterOne(CarbonInterface $now): int
    {
        $frozen = 0;
        Pet::query()
            ->where('plan', PetPlan::Challenge->value)
            ->whereNotNull('born_at')
            ->whereNotNull('arrival_age_months')
            ->whereNull('age_frozen_at')
            ->where('chapter', 1)
            ->where('born_at', '<=', CarbonImmutable::instance($now)->subDays(self::CHAPTER_DAYS[1]))
            // lazyById, not each(): each() pages by OFFSET and this loop removes rows from
            // the `whereNull('age_frozen_at')` set, which would skip every other page.
            ->lazyById(200)
            ->each(function (Pet $pet) use ($now, &$frozen): void {
                if ($pet->challengeSecondsAt($now) >= self::CHAPTER_DAYS[1] * 86400) {
                    DB::table('pets')->where('id', $pet->id)->update(['age_frozen_at' => $now]);
                    $frozen++;
                }
            });

        return $frozen;
    }

    /**
     * Chapter of a store product (null = not a chapter product).
     */
    public static function chapterForProduct(?string $productId): ?int
    {
        if ($productId === null) {
            return null;
        }
        $chapter = config('services.revenuecat.chapter_products', [])[$productId] ?? null;

        return is_int($chapter) || ctype_digit((string) $chapter) ? (int) $chapter : null;
    }

    /** The store product of a chapter (the first configured one). */
    public static function productFor(int $chapter): ?string
    {
        foreach ((array) config('services.revenuecat.chapter_products', []) as $product => $c) {
            if ((int) $c === $chapter) {
                return (string) $product;
            }
        }

        return null;
    }

    /**
     * O4: has the pet reached its current chapter's milestone? Chapter 1: none.
     */
    public function milestoneMet(Pet $pet): bool
    {
        // Chapter 3 (§4.5): Care Score ≥ 70 only.
        if ($pet->chapterNumber() !== 2) {
            return true;
        }

        return PetTrainingSkill::where('pet_id', $pet->id)
            ->whereIn('command', self::TEEN_COMMANDS)
            ->whereNotNull('learned_at')
            ->distinct()
            ->count('command') === count(self::TEEN_COMMANDS);
    }

    /**
     * The parent's chapter card of one pet (GET /api/parent/pets/{pet}/chapters).
     *
     * `next.status`: available | not_finished | not_puppy | not_dog | not_challenge | legacy |
     * game_over | refunded | last_chapter | no_stage_data (chapter 3: the breed has no senior stage
     * data) | unavailable (switch off for this family — chapter 3 has its own switch).
     *
     * M6-C07: `ending` = the parent's choice of how chapter 3 ends (endingSummary()).
     *
     * M6-C03: `wish` = the open wish of a child for the next chapter (`{wished_at}`, null when none —
     * never the child's name), `reminders_enabled` = the parent's switch »Opomniki za nova poglavja«.
     *
     * M6-C05: `vet_checkup` = the vet check-up of chapter 2 (`status` upcoming | due | done | missed,
     * `opens_at`, `stars` 1–3 once done); null in every other chapter. M6-C04: `holiday` = the
     * chapter-2 holiday rating (HolidayCareService::chapterSummary()).
     *
     * @return array{chapter: int, weeks_total: int, started_at: string|null, ends_at: string|null, ended: bool, age_frozen: bool, next: array{chapter: int, status: string, product_id: string|null, weeks_total: int}|null, wish: array{wished_at: string}|null, reminders_enabled: bool, ending: array{choice: 'calm'|'goodbye', goodbye_available: bool, goodbye_until: string|null, changeable: bool}|null, vet_checkup: array{status: 'upcoming'|'due'|'done'|'missed', opens_at: string, stars: int|null}|null, holiday: array{status: 'none'|'planned'|'prepared'|'not_prepared', available: bool, starts_on: string|null}|null}
     */
    public function summary(Pet $pet, ?CarbonInterface $now = null): array
    {
        $now = CarbonImmutable::instance($now ?? now())->utc();
        $endsAt = $pet->chapterEndAt();
        $freeze = $pet->ageFreezeAt();
        $next = $pet->chapterNumber() + 1;

        return [
            'chapter' => $pet->chapterNumber(),
            'weeks_total' => $pet->chapterWeeks(),
            'started_at' => $pet->challengeClockStart()?->toIso8601String(),
            'ends_at' => $endsAt?->toIso8601String(),
            'ended' => $endsAt !== null && $endsAt->lessThanOrEqualTo($now),
            'age_frozen' => $freeze !== null && $freeze->lessThanOrEqualTo($now),
            'next' => $next > count(self::CHAPTER_DAYS) ? null : [
                'chapter' => $next,
                'status' => $this->offerStatus($pet, $now),
                'product_id' => self::productFor($next),
                'weeks_total' => intdiv(self::CHAPTER_DAYS[$next], 7),
            ],
            'wish' => $pet->chapter_wish_at === null ? null : ['wished_at' => CarbonImmutable::instance($pet->chapter_wish_at)->utc()->toIso8601String()],
            'reminders_enabled' => ! $pet->chapter_reminders_off,
            'ending' => $this->endingSummary($pet, $now),
            // M6-C05: the vet check-up of chapter 2 (null for every other chapter).
            'vet_checkup' => $this->vetCheckups->parentSummary($pet, $now),
            // M6-C04: the holiday of chapter 2 — »priprava na dopust« (null for every other chapter).
            'holiday' => $this->holidays->chapterSummary($pet),
        ];
    }

    /**
     * M6-C07 (§4.4): the parent's ending choice of chapter 3 — shown once chapter 2 runs or later
     * (null before, and for a pet chapter 3 is not for). `goodbye_available` = the ending »Slovo«
     * may be picked at all (expert review, admin switch); `goodbye_until` = the last instant it can
     * still be picked (day 35 of chapter 3; null before chapter 3 starts); `changeable` = false
     * once chapter 3 is over.
     *
     * @return array{choice: 'calm'|'goodbye', goodbye_available: bool, goodbye_until: string|null, changeable: bool}|null
     */
    public function endingSummary(Pet $pet, ?CarbonInterface $now = null): ?array
    {
        if ($pet->chapterNumber() < 2 || ! $pet->isDog()) {
            return null;
        }
        // QA #1865: only a family chapter 3 is open for (or a pet already in it) ever hears of the
        // ending — the »Slovo« flag alone must never reach other chapter-2 families.
        $family = $pet->relationLoaded('family') ? $pet->family : Family::find($pet->family_id);
        if ($pet->chapterNumber() !== 3 && ! $this->settings->chapterThreeEnabledForFamily($family)) {
            return null;
        }
        $now = CarbonImmutable::instance($now ?? now())->utc();
        $until = $this->goodbyeChoiceUntil($pet);
        $endsAt = $pet->chapterNumber() === 3 ? $pet->chapterEndAt() : null;

        return [
            'choice' => ($pet->chapter_ending ?? ChapterEnding::Calm)->value,
            'goodbye_available' => $this->settings->chapterThreeGoodbyeEnabled(),
            'goodbye_until' => $until?->toIso8601String(),
            'changeable' => ! ($endsAt !== null && $endsAt->lessThanOrEqualTo($now)) && $pet->chapter_revoked_at === null,
        ];
    }

    /** The last instant the ending »Slovo« can still be picked (null = chapter 3 not started yet). */
    private function goodbyeChoiceUntil(Pet $pet): ?CarbonImmutable
    {
        if ($pet->chapterNumber() !== 3 || $pet->chapter_started_at === null) {
            return null;
        }

        return CarbonImmutable::instance($pet->chapter_started_at)->utc()->addDays(self::GOODBYE_CHOICE_DAYS);
    }

    /**
     * M6-C07 (§4.4, O5): the parent picks how chapter 3 ends. »Mirna starost« (calm) can always be
     * picked until the chapter is over (the parent may switch back »do zadnjega dne«); »Slovo«
     * (goodbye) only while the expert review allows it (admin switch) and until day 35 of chapter 3.
     *
     * @throws ChapterException not_available (a pet chapter 3 is not for), goodbye_unavailable,
     *                          goodbye_too_late, chapter_over (all 422)
     */
    public function chooseEnding(Pet $pet, User $parent, ChapterEnding $ending, ?CarbonInterface $now = null): Pet
    {
        $now = CarbonImmutable::instance($now ?? now())->startOfSecond()->utc();

        return DB::transaction(function () use ($pet, $parent, $ending, $now): Pet {
            $locked = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();
            $summary = $this->endingSummary($locked, $now);
            if ($summary === null) {
                throw new ChapterException('not_available', 'The ending can be chosen once chapter 2 has started.');
            }
            if (! $summary['changeable']) {
                throw new ChapterException('chapter_over', 'Chapter 3 is over; its ending can no longer change.');
            }
            if ($ending === ChapterEnding::Goodbye && $locked->chapter_ending !== ChapterEnding::Goodbye) {
                if (! $summary['goodbye_available']) {
                    throw new ChapterException('goodbye_unavailable', 'The ending »Slovo« cannot be chosen yet.');
                }
                $until = $this->goodbyeChoiceUntil($locked);
                if ($until !== null && $now->greaterThan($until)) {
                    throw new ChapterException('goodbye_too_late', 'The ending »Slovo« can be chosen only until week 5 of chapter 3.');
                }
            }

            if ($locked->chapter_ending !== $ending) {
                $locked->forceFill(['chapter_ending' => $ending, 'chapter_ending_set_at' => $now])->save();
                Log::info('Chapter 3 ending chosen', ['pet_id' => $locked->id, 'ending' => $ending->value, 'parent_id' => $parent->id]);
            }

            return $locked;
        });
    }

    /**
     * Can the parent start the next chapter for this pet now? 'available' or the reason why not.
     */
    public function offerStatus(Pet $pet, ?CarbonInterface $now = null, bool $ignoreSwitch = false): string
    {
        $now = CarbonImmutable::instance($now ?? now())->utc();
        $family = $pet->relationLoaded('family') ? $pet->family : Family::find($pet->family_id);

        $next = $pet->chapterNumber() + 1;

        return match (true) {
            $pet->chapterNumber() >= self::LAST_BUYABLE_CHAPTER => 'last_chapter',
            ! $ignoreSwitch && ! ($next === 3
                ? $this->settings->chapterThreeEnabledForFamily($family)
                : $this->settings->chaptersEnabledForFamily($family)) => 'unavailable',
            $pet->chapter_revoked_at !== null => 'refunded',
            ! $pet->isDog() => 'not_dog',
            $pet->plan !== PetPlan::Challenge || $pet->born_at === null => 'not_challenge',
            $pet->isLegacyProfile() => 'legacy',
            $pet->is_game_over || ! $pet->is_active => 'game_over',
            ! $this->arrivedAsPuppy($pet) => 'not_puppy',
            // M6-C07: chapter 3 jumps to the breed's senior stage (§4.1) — it needs that stage's data.
            $next === 3 && $this->seniorStartMonths($pet) === null => 'no_stage_data',
            ! $this->chapterFinished($pet, $now) => 'not_finished',
            default => 'available',
        };
    }

    /** First month of the breed's »starejši« (senior) stage (§4.1 time skip), null without stage data. */
    public function seniorStartMonths(Pet $pet): ?int
    {
        return $this->lifeStages->stageStarts($pet->breed_type->slug())[LifeStage::Senior->value] ?? null;
    }

    /** The dog's arrival stage was »mladiček« (puppy) — chapter 2 is about a teenage dog. */
    public function arrivedAsPuppy(Pet $pet): bool
    {
        if ($pet->arrival_age_months === null) {
            return false;
        }

        return $this->lifeStages->stageForAge($pet->breed_type->slug(), (int) $pet->arrival_age_months) === LifeStage::Puppy;
    }

    /**
     * The current chapter is over: on the pet's own clock AND for every active caretaker child
     * who started it (their certificate / report row exists — a child who joined later finishes
     * their own chapter first; the row also needs the end day closed by the ledger).
     */
    public function chapterFinished(Pet $pet, CarbonImmutable $now): bool
    {
        $end = $pet->chapterEndAt();
        if ($end === null || $end->greaterThan($now)) {
            return false;
        }

        $contracts = PetContract::where('pet_id', $pet->id)->get(['pet_id', 'user_id', 'signed_at']);
        $done = ChallengeCertificate::where('pet_id', $pet->id)->where('chapter', $pet->chapterNumber())
            ->pluck('child_user_id')->map(fn ($id) => (int) $id)->all();
        foreach (PetCaretaker::where('pet_id', $pet->id)->whereNull('ended_at')->whereNotNull('user_id')->get() as $c) {
            if ($this->certificates->startOf($pet, $c, $contracts) !== null && ! in_array((int) $c->user_id, $done, true)) {
                return false;
            }
        }

        return $done !== [];
    }

    /**
     * Start the next chapter for a pet with the family's purchase (parent).
     *
     * @return array{status: 'started'|'already_started', pet: Pet}
     *
     * @throws ChapterException unknown_product / not_available (422, `status` = offer status), no_credit (409)
     */
    public function start(Pet $pet, User $parent, string $productId, ?string $idempotencyKey): array
    {
        $chapter = self::chapterForProduct($productId);
        if ($chapter === null) {
            throw new ChapterException('unknown_product', 'This is not a chapter product.');
        }

        return DB::transaction(function () use ($pet, $parent, $productId, $chapter, $idempotencyKey): array {
            Family::whereKey($pet->family_id)->lockForUpdate()->first(['id']);
            $locked = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();

            if ($idempotencyKey !== null) {
                $done = ChapterCredit::where('family_id', $locked->family_id)->where('redeem_key', $idempotencyKey)->first();
                if ($done !== null) {
                    if ((int) $done->pet_id !== (int) $locked->id) {
                        throw new ChapterException('wrong_pet', 'This purchase was already used for another pet.');
                    }

                    return ['status' => 'already_started', 'pet' => $locked];
                }
            }

            // A second tap with a new key after the chapter already started: nothing to do.
            if ($locked->chapterNumber() === $chapter && $locked->chapter_revoked_at === null) {
                return ['status' => 'already_started', 'pet' => $locked];
            }

            $available = fn () => ChapterCredit::where('family_id', $locked->family_id)->where('product_id', $productId)->available();

            $now = CarbonImmutable::now()->startOfSecond()->utc();
            // A family that already paid may still start the chapter after the switch went off.
            $paid = $available()->exists();
            $status = $this->offerStatus($locked, $now, ignoreSwitch: $paid);
            if ($status !== 'available' || $chapter !== $locked->chapterNumber() + 1) {
                throw new ChapterException('not_available', 'This chapter cannot be started for this pet now ('.$status.').');
            }

            $credit = $idempotencyKey !== null
                ? $available()->where('transaction_id', $idempotencyKey)->lockForUpdate()->first()
                : null;
            $credit ??= $available()->orderBy('purchased_at')->orderBy('id')->lockForUpdate()->first();
            if ($credit === null) {
                throw new ChapterException('no_credit', 'The purchase has not reached the server yet.', 409);
            }

            // The age it has now (frozen at the end of the last chapter) is where it grows on from.
            $age = $this->lifeStages->ageMonthsAt($locked, $now);
            // M6-C07 (§4.1): chapter 3 starts with a time skip — »Minilo je nekaj let …« — to the
            // first month of the breed's senior stage (never younger than it is).
            $beforeSkip = null;
            if ($chapter === 3) {
                $beforeSkip = $age;
                $age = max((int) $age, (int) $this->seniorStartMonths($locked));
            }

            $credit->forceFill([
                'pet_id' => $locked->id,
                'assigned_at' => $now,
                'redeem_key' => $idempotencyKey,
            ])->save();

            $locked->forceFill([
                'chapter' => $chapter,
                'chapter_started_at' => $now,
                'chapter_credit_id' => $credit->id,
                'chapter_revoked_at' => null,
                'age_resumed_from_months' => $age,
                'age_before_skip_months' => $beforeSkip,
                // The anchor of the chapter that just ended (chapter 2 when chapter 3 starts), so its
                // days keep their ages (LifeStageService::ageMonthsAt).
                'previous_chapter_started_at' => $locked->chapter_started_at,
                'previous_age_resumed_from_months' => $locked->age_resumed_from_months,
                // A new chapter = a new certificate to look for.
                'certificate_next_check_at' => null,
                // M6-C03: a child's wish for this chapter is fulfilled; the reminders start over after it.
                'chapter_wish_at' => null,
                'chapter_wish_child_id' => null,
                'chapter_reminder_next_at' => null,
                'chapter_reminder_declines' => 0,
            ])->save();

            // M6-C07: the senior stage starts at once (the time skip), so its media — a new reference
            // image of the same dog, then its state clips — are queued now, at the purchase.
            $transition = $chapter === 3 ? $this->lifeStages->syncStage($locked, $now) : null;
            if ($locked->isDirty('life_stage')) {
                $locked->save();
            }

            Log::info('Chapter started', ['pet_id' => $locked->id, 'chapter' => $chapter, 'credit_id' => $credit->id, 'parent_id' => $parent->id]);
            PetUpdated::afterCommit($locked, 'chapter_started');
            // M6-C02: the chapter's own clips (teen-command school clips) are queued when it is
            // bought (media rule — never on first use); the school waits for them (»se še pripravlja«).
            $petId = $locked->id;
            DB::afterCommit(function () use ($petId, $transition): void {
                try {
                    if ($transition !== null) {
                        RegeneratePetStageMedia::dispatch($petId);
                    } elseif (($fresh = Pet::find($petId)) !== null) {
                        app(PetMediaService::class)->queueStateVideos($fresh);
                    }
                } catch (\Throwable $e) {
                    Log::error('Chapter: media not queued', ['pet_id' => $petId, 'error' => $e->getMessage()]);
                    report($e);
                }
            });

            return ['status' => 'started', 'pet' => $locked];
        });
    }

    // ──────────────────────────────────────────────────────────────
    //  Credits (RevenueCat webhook — family row locked by the caller)
    // ──────────────────────────────────────────────────────────────

    /**
     * @param  array{product_id: string, chapter: int, store: string|null, environment: string|null, transaction_id: string|null}  $attrs
     */
    public function createCredit(Family $family, PurchaseEvent $event, array $attrs, CarbonInterface $purchasedAt): ChapterCredit
    {
        return ChapterCredit::create([
            'family_id' => $family->id,
            'purchase_event_id' => $event->id,
            'product_id' => $attrs['product_id'],
            'chapter' => $attrs['chapter'],
            'store' => $attrs['store'],
            'environment' => $attrs['environment'],
            'transaction_id' => $attrs['transaction_id'],
            'purchased_at' => $purchasedAt,
        ]);
    }

    /**
     * Refund: the credit is revoked; a chapter it started ends at once (`chapter_revoked_at` —
     * the dog stops ageing, no certificate for that chapter). Core care goes on.
     */
    public function revokeForRefund(Family $family, ?string $productId, ?string $transactionId, string $eventId, CarbonInterface $now): ?ChapterCredit
    {
        $query = ChapterCredit::where('family_id', $family->id)->unrevoked();
        if ($transactionId !== null) {
            $query->where('transaction_id', $transactionId);
        } else {
            $query->when($productId !== null, fn ($q) => $q->where('product_id', $productId))
                ->orderByRaw('assigned_at IS NOT NULL')
                ->orderByDesc('purchased_at')
                ->orderByDesc('id');
        }
        $peek = $query->first();
        if ($peek === null) {
            return null;
        }
        $pet = $peek->pet_id !== null ? Pet::whereKey($peek->pet_id)->lockForUpdate()->first() : null;
        $credit = ChapterCredit::whereKey($peek->id)->whereNull('revoked_at')->lockForUpdate()->first();
        if ($credit === null) {
            return null;
        }

        $credit->forceFill([
            'revoked_at' => $now,
            'revoke_reason' => ChallengeCreditRevokeReason::Refund,
            'revoke_event_id' => $eventId,
        ])->save();

        if ($pet !== null && (int) $pet->chapter_credit_id === (int) $credit->id && $pet->chapter_revoked_at === null) {
            $pet->forceFill(['chapter_revoked_at' => $now])->save();
            Log::warning('Chapter refunded — the chapter ends without a certificate', ['pet_id' => $pet->id, 'credit_id' => $credit->id]);
            PetUpdated::afterCommit($pet, 'chapter_revoked');
        }

        return $credit;
    }

    /** TRANSFER: move every unused chapter credit of $from to $to (both family rows locked by the caller). */
    public function transferUnassigned(Family $from, Family $to, CarbonInterface $now): int
    {
        return ChapterCredit::where('family_id', $from->id)->available()->update([
            'family_id' => $to->id,
            'transferred_from_family_id' => $from->id,
            'transferred_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
