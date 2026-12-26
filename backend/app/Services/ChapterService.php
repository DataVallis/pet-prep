<?php

namespace App\Services;

use App\Enums\ChallengeCreditRevokeReason;
use App\Enums\LifeStage;
use App\Enums\PetPlan;
use App\Enums\Species;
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
     * The last chapter there is (M6-C07: chapter 3 »Starost«, which always ends in »Mirna starost« —
     * no illness, no goodbye; David 2026-12-25). Chapter 3 has its own admin switch (`chapter_3`,
     * AppSettingsService::chapterThreeEnabledForFamily).
     */
    public const LAST_BUYABLE_CHAPTER = 3;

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

    /**
     * Chapters a store product pays for: [n] for a chapter product, [2, 3] for the M6-C07e bundle
     * (`services.revenuecat.chapter_bundles`), [] = not a chapter product.
     *
     * @return list<int>
     */
    public static function chaptersForProduct(?string $productId): array
    {
        if ($productId === null) {
            return [];
        }
        $bundle = config('services.revenuecat.chapter_bundles', [])[$productId] ?? null;
        if (is_array($bundle)) {
            return array_values(array_map('intval', $bundle));
        }
        $chapter = self::chapterForProduct($productId);

        return $chapter === null ? [] : [$chapter];
    }

    /** M6-C07e: the store product of the bundle that pays for chapter $chapter and later ones (null = none). */
    public static function bundleProductFrom(int $chapter): ?string
    {
        foreach ((array) config('services.revenuecat.chapter_bundles', []) as $product => $chapters) {
            if (is_array($chapters) && (int) ($chapters[0] ?? 0) === $chapter) {
                return (string) $product;
            }
        }

        return null;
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
     * game_over | story_finished (M6-C08) | refunded | last_chapter | no_stage_data (chapter 3: the breed has no senior stage
     * data) | unavailable (switch off for this family — chapter 3 has its own switch).
     *
     * M6-C03: `wish` = the open wish of a child for the next chapter (`{wished_at}`, null when none —
     * never the child's name), `reminders_enabled` = the parent's switch »Opomniki za nova poglavja«.
     *
     * M6-C05: `vet_checkup` = the vet check-up of chapter 2 (`status` upcoming | due | done | missed,
     * `opens_at`, `stars` 1–3 once done); null in every other chapter. M6-C04: `holiday` = the
     * chapter-2 holiday rating (HolidayCareService::chapterSummary()).
     *
     * M6-C07e: `next.paid` = the family already owns an unused credit for that chapter (the bundle,
     * or a purchase not started yet) — the app starts it without a new purchase; `next.bundle_product_id`
     * = the chapters 2 + 3 bundle, offered with chapter 2 only while chapter 3 is open for the family.
     *
     * @return array{chapter: int, weeks_total: int, started_at: string|null, ends_at: string|null, ended: bool, age_frozen: bool, next: array{chapter: int, status: string, product_id: string|null, bundle_product_id: string|null, paid: bool, weeks_total: int}|null, wish: array{wished_at: string}|null, reminders_enabled: bool, vet_checkup: array{status: 'upcoming'|'due'|'done'|'missed', opens_at: string, stars: int|null}|null, holiday: array{status: 'none'|'planned'|'prepared'|'not_prepared', available: bool, starts_on: string|null}|null}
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
                'bundle_product_id' => $this->bundleOffer($pet, $next),
                'paid' => ChapterCredit::where('family_id', $pet->family_id)->where('chapter', $next)->available()->exists(),
                'weeks_total' => intdiv(self::CHAPTER_DAYS[$next], 7),
            ],
            'wish' => $pet->chapter_wish_at === null ? null : ['wished_at' => CarbonImmutable::instance($pet->chapter_wish_at)->utc()->toIso8601String()],
            'reminders_enabled' => ! $pet->chapter_reminders_off,
            // M6-C05: the vet check-up of chapter 2 (null for every other chapter).
            'vet_checkup' => $this->vetCheckups->parentSummary($pet, $now),
            // M6-C04: the holiday of chapter 2 — »priprava na dopust« (null for every other chapter).
            'holiday' => $this->holidays->chapterSummary($pet),
        ];
    }

    /** M6-C07e: the bundle is offered with chapter 2 only where chapter 3 is open for the family too. */
    private function bundleOffer(Pet $pet, int $next): ?string
    {
        $bundle = self::bundleProductFrom($next);
        if ($bundle === null) {
            return null;
        }
        $family = $pet->relationLoaded('family') ? $pet->family : Family::find($pet->family_id);
        // Sell chapter 3 inside the bundle only to a pet that can ever start it (§4.1 time skip)
        // and never twice: a family with an unused chapter-3 credit buys chapter 2 alone.
        if (! $this->settings->chapterThreeEnabledForFamily($family)
            || $pet->speciesValue() !== Species::Dog
            || $this->seniorStartMonths($pet) === null
            || ChapterCredit::where('family_id', $pet->family_id)->where('chapter', 3)->available()->exists()) {
            return null;
        }

        return $bundle;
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
            // M6-C08: the story is finished — no next chapter with this pet (older apps read »unavailable«).
            $pet->isInMemories() => 'story_finished',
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
     * M6-C09 (David 2026-12-26, PRODUCT_SPEC §7): the pet has finished its challenge / chapter and
     * waits — from now on it can no longer fall ill or go to the shelter; the child may still feed
     * it and play. True once the chapter is over on the pet's own clock AND for every active
     * caretaker child who started it (a child who joined later still has their full challenge with
     * the normal rules), or when a refund stopped a chapter ≥ 2. Unlike chapterFinished() it does
     * not wait for the certificate rows: they need the end day closed, the protection starts at
     * the end itself. Starting the next chapter (or a new child) brings the normal rules back.
     */
    public function careFinished(Pet $pet, ?CarbonInterface $now = null): bool
    {
        if ($pet->plan !== PetPlan::Challenge || $pet->born_at === null || $pet->is_game_over) {
            return false;
        }
        if ($pet->chapter_revoked_at !== null) {
            return true;
        }
        $now = CarbonImmutable::instance($now ?? now())->utc();
        $end = $pet->chapterEndAt();
        if ($end === null || $end->greaterThan($now)) {
            return false; // almost every pet: no query below
        }

        $contracts = PetContract::where('pet_id', $pet->id)->get(['pet_id', 'user_id', 'signed_at']);
        foreach (PetCaretaker::where('pet_id', $pet->id)->whereNull('ended_at')->whereNotNull('user_id')->get() as $c) {
            $start = $this->certificates->startOf($pet, $c, $contracts);
            if ($start === null) {
                continue; // has not signed the contract: nothing started for this child yet
            }
            $childEnd = $this->certificates->completionAt($pet, $start);
            if ($childEnd === null || $childEnd->greaterThan($now)) {
                return false;
            }
        }

        return true;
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
        $paysFor = self::chaptersForProduct($productId);
        if ($paysFor === []) {
            throw new ChapterException('unknown_product', 'This is not a chapter product.');
        }

        return DB::transaction(function () use ($pet, $parent, $paysFor, $idempotencyKey): array {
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

            // M6-C07e: the chapter this start is for — the pet's next one, which the product must pay
            // for (a chapter product its own chapter; the bundle 2 or 3). A repeat after the start
            // (the chapter is already the product's) answers already_started.
            $current = $locked->chapterNumber();
            if (in_array($current, $paysFor, true) && $locked->chapter_revoked_at === null && ! in_array($current + 1, $paysFor, true)) {
                return ['status' => 'already_started', 'pet' => $locked];
            }
            $chapter = $current + 1;

            // A paid credit for this chapter — any product that pays for it (chapter or bundle).
            $available = fn () => ChapterCredit::where('family_id', $locked->family_id)->where('chapter', $chapter)->available();

            $now = CarbonImmutable::now()->startOfSecond()->utc();
            // A family that already paid may still start the chapter after the switch went off.
            $paid = $available()->exists();
            $status = $this->offerStatus($locked, $now, ignoreSwitch: $paid);
            if ($status !== 'available' || ! in_array($chapter, $paysFor, true)) {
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
                // M6-C08: a new chapter — the story goes on, the closing screen starts over after it.
                'story_path' => null,
                'story_path_at' => null,
                'story_opened_at' => null,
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
     * the dog stops ageing, no certificate for that chapter). Core care goes on. M6-C07e: a refund
     * of the bundle (same transaction) revokes the credit of every chapter it paid for.
     */
    public function revokeForRefund(Family $family, ?string $productId, ?string $transactionId, string $eventId, CarbonInterface $now): ?ChapterCredit
    {
        // A store transaction is unique: revoke all its credits, also those a TRANSFER moved to
        // another family (a bundle's unused chapter 3 can live in another family than chapter 2).
        if ($transactionId !== null) {
            $query = ChapterCredit::where('transaction_id', $transactionId)->unrevoked()->orderBy('chapter');
        } else {
            $query = ChapterCredit::where('family_id', $family->id)->unrevoked();
            $query->when($productId !== null, fn ($q) => $q->where('product_id', $productId))
                ->orderByRaw('assigned_at IS NOT NULL')
                ->orderByDesc('purchased_at')
                ->orderByDesc('id');
        }
        $peeks = $transactionId !== null ? $query->get() : $query->limit(1)->get();
        if ($productId !== null && $transactionId === null && ($first = $peeks->first()) !== null && $first->transaction_id !== null) {
            // A bundle refund without a transaction id: the other chapters of the same purchase too.
            $peeks = ChapterCredit::unrevoked()->where('transaction_id', $first->transaction_id)->orderBy('chapter')->get();
        }

        $revoked = null;
        foreach ($peeks as $peek) {
            $revoked = $this->revokeOne($peek, $eventId, $now) ?? $revoked;
        }

        return $revoked;
    }

    private function revokeOne(ChapterCredit $peek, string $eventId, CarbonInterface $now): ?ChapterCredit
    {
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
