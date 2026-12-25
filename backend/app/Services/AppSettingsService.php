<?php

namespace App\Services;

use App\Enums\AppFeature;
use App\Enums\CatsAvailability;
use App\Enums\ChaptersMode;
use App\Enums\FamilyRole;
use App\Enums\FeatureMode;
use App\Enums\RealPetMode;
use App\Enums\UserRole;
use App\Enums\ValidationSignalsMode;
use App\Jobs\ResumeStateMedia;
use App\Models\AiBudgetAlert;
use App\Models\AppSetting;
use App\Models\AppSettingChange;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\User;
use App\Services\Media\AiBudgetMonitor;
use App\Services\Media\MediaEntitlementService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Product switches stored in `app_settings` (M5-R06-09, David 2026-10-10:
 * switched in /admin → Funkcije, not in the server .env).
 *
 * `cats_availability` = {mode: off|test_families|everyone, test_parent_ids:
 * list<int>}. No row → off. Env PETPREP_CATS_ENABLED=true
 * (`petprep.cats_enabled`) stays as a backwards-compatible override meaning
 * `everyone`. Reads are cached for CACHE_TTL_SECONDS (shared cache store →
 * every PHP container) and the cache is forgotten after every save.
 *
 * `validation_signals` (VALIDATION_PLAN §4, David 2026-11-22) = the same shape as
 * `cats_availability` ({mode, test_parent_ids}), no env override; read through
 * Validation\ValidationSignals.
 *
 * `ai_budget` (M4-07b, David 2026-10-14: raise the AI budget in /admin, not
 * in the server .env) = {daily_usd: float|null, monthly_usd: float|null}.
 * Null / no row → the env cap (AI_DAILY_BUDGET_USD / AI_MONTHLY_BUDGET_USD)
 * applies. Read by AiSpendGuard.
 *
 * `ai_lab_budget` (M4-07c, David 2026-10-14) = {daily_usd, monthly_usd,
 * max_run_usd}: the separate AI Lab budget (AI_LAB_DAILY_USD /
 * AI_LAB_MONTHLY_USD / AI_LAB_MAX_RUN_USD), same rules.
 *
 * `state_media` (M5-T08b, David 2026-10-21: product switches belong in the
 * superadmin panel; on from the start) = {enabled: bool}: state key images,
 * state loops and transitions (MediaEntitlementService::usesStateMedia).
 * No row → env AI_STATE_MEDIA_ENABLED (default true).
 *
 * `phase_clips` (M5-T09 / T10 QA M2, David 2026-10-21: product switches in the
 * superadmin panel; on from the start — the phases are approved) = {enabled: bool}:
 * school and game phase clips + their pose images (MediaEntitlementService::
 * phaseClipsFor). Needs state media on as well. No row → env AI_PHASE_CLIPS_ENABLED
 * (default true).
 *
 * `frugal_clips` (David 2026-10-30: three AI-cost savings for dog media, default OFF) =
 * {enabled: bool}: one shared school attention clip, sleeping_to_idle reversed from
 * idle_to_sleeping (ffmpeg), 3 s low-motion loops served as a ping-pong
 * (MediaEntitlementService::frugalClipsEnabled). Only changes how NEW media are made.
 * No row → env AI_FRUGAL_CLIPS_ENABLED (default false).
 *
 * `fal_balance_alert` (M5-T15, David 2026-10-22) = {min_usd: float|null}: warn the
 * superadmins when the fal.ai account balance is below it. No row → 20 $.
 *
 * `quality_check` (David 2026-10-23: automatic technical + AI vision check of every new
 * clip; QA #363 M1: three modes) = {mode: off|shadow|enforce}. Shadow (default until the
 * thresholds are calibrated) records verdicts and always serves; enforce regenerates once
 * and hides a second failure; off = the old behaviour. No row → env AI_QUALITY_CHECK_MODE.
 * David 2026-11-04 (+ QA #736 M2 / M3): `stills_mode` (off|shadow|enforce) = the AI check of
 * ITEM key images and catalogue pictures before a video is made from them (no key → env
 * AI_QUALITY_STILLS_MODE, default enforce); `pet_stills_mode` = the same check of PET / look key
 * and pose images (no key → env AI_QUALITY_PET_STILLS_MODE, default SHADOW until the verdicts are
 * calibrated); `clip_ai` (bool) = whether the CLIP check makes its paid vision call (no key → env
 * AI_QUALITY_CLIP_AI, default on) — clip spend can be stopped without touching the stills.
 * David 2026-11-28: `stage_mode` (off|shadow|enforce) = the »looks older« check of a life-stage
 * reference image against the previous stage's image (StillQualityService::checkStageCandidate; no
 * key → env AI_QUALITY_STAGE_MODE, default SHADOW: verdict recorded on the row, never a retry).
 */
class AppSettingsService
{
    public const CATS_KEY = 'cats_availability';

    /** VALIDATION_PLAN §4 (David 2026-11-22): {mode: off|test_families|everyone, test_parent_ids: list<int>}. No row → off. */
    public const VALIDATION_SIGNALS_KEY = 'validation_signals';

    /** Chapter 2 »Najstnik« purchase / start (CHAPTERS_SPEC, David 2026-12-05) — off | test_families | everyone. */
    public const CHAPTERS_KEY = 'chapters';

    /**
     * Chapter 3 »Starost« purchase / start (M6-C07, CHAPTERS_SPEC §4) — {mode: off|test_families|everyone,
     * test_parent_ids: list<int>, goodbye: bool}. No row → off. Its own switch because chapter 3 goes
     * public only after the expert review (§7); `goodbye` = the parent may pick the ending »Slovo«
     * (§4.4 B) — off until the vet + child psychologist reviewed it.
     */
    public const CHAPTER_THREE_KEY = 'chapter_3';

    /** »Moj pravi ljubljenček« (M6-P, PHASE2_SPEC §6) — off | test_families | everyone. No row → off. */
    public const REAL_PET_KEY = 'real_pet';

    /** Small app features (ROADMAP M6-N, AppFeature) — a mode per feature, shared test families. No row → all off. */
    public const APP_FEATURES_KEY = 'app_features';

    public const AI_BUDGET_KEY = 'ai_budget';

    /** Sanity ceilings for the admin form (a typo must not lift the cap to $50 000). */
    public const AI_BUDGET_MAX_DAILY_USD = 500.0;

    public const AI_BUDGET_MAX_MONTHLY_USD = 5000.0;

    /**
     * M5-R21 (David 2026-10-14): `{enabled: bool}` — every new pet of a paid
     * breed gets its own AI media (true) or shares the media of its breed +
     * colour (false, the default: no row → false).
     */
    public const UNIQUE_MEDIA_KEY = 'unique_pet_media';

    public const AI_LAB_BUDGET_KEY = 'ai_lab_budget';

    /** M5-T08b: `{enabled: bool}` — state media on / off (no row → env default, on). */
    public const STATE_MEDIA_KEY = 'state_media';

    /** M5-T09 / T10 (QA M2): `{enabled: bool}` — school & game phase clips on / off (no row → env default, on). */
    public const PHASE_CLIPS_KEY = 'phase_clips';

    /** David 2026-10-30: `{enabled: bool}` — frugal clips on / off (no row → env default, OFF). */
    public const FRUGAL_CLIPS_KEY = 'frugal_clips';

    /** David 2026-10-23 / QA #363 M1: `{mode: off|shadow|enforce}` — clip quality check (no row → env default, shadow). */
    public const QUALITY_CHECK_KEY = 'quality_check';

    public const QUALITY_OFF = 'off';

    public const QUALITY_SHADOW = 'shadow';

    public const QUALITY_ENFORCE = 'enforce';

    /** @var list<string> */
    public const QUALITY_CHECK_MODES = [self::QUALITY_OFF, self::QUALITY_SHADOW, self::QUALITY_ENFORCE];

    /** David 2026-12-24: CLIP mode only — regenerate once (daily cap) for a serious defect, serve minor ones. */
    public const QUALITY_SERIOUS = 'serious';

    /** Modes of the clip check `mode` (the still / stage checks take QUALITY_CHECK_MODES). */
    public const QUALITY_CLIP_MODES = [self::QUALITY_OFF, self::QUALITY_SHADOW, self::QUALITY_SERIOUS, self::QUALITY_ENFORCE];

    /** M5-T15: `{min_usd}` — warn the superadmins when the fal.ai balance drops below it. */
    /**
     * M5-05 (QA #375 B1): app error reports on / off — DEFAULT OFF until the privacy
     * policy and the store privacy labels cover them. The app learns it from GET /api/user.
     */
    public const APP_ERROR_REPORTS_KEY = 'app_error_reports';

    /**
     * M6-S03: partner inquiries (POST /api/partner-inquiries) accepted on (default) or off (503).
     * No row = on.
     */
    public const PARTNER_INQUIRIES_KEY = 'partner_inquiries';

    public const FAL_BALANCE_ALERT_KEY = 'fal_balance_alert';

    /**
     * David 2026-10-30: re-encode stored AI videos once to save disk (`media:compress`,
     * Media\VideoCompressionService) — DEFAULT OFF; the scheduled run reads it fresh.
     */
    public const VIDEO_COMPRESSION_KEY = 'video_compression';

    /**
     * M6-S01 (WEBSITE_SALES_SPEC §3.4): `{enabled: bool}` — website gift voucher
     * sales (POST /api/shop/checkout) and redemption (POST /api/gift/redeem) — DEFAULT
     * OFF until the app is in the stores. The Stripe webhook is processed whatever this says.
     */
    public const GIFT_VOUCHERS_KEY = 'gift_vouchers';

    /**
     * M6-S09: `{enabled: bool}` — website sales of the »Promise kit« PDF
     * (POST /api/shop/checkout) — DEFAULT OFF until David approves the kit's text.
     */
    public const PROMISE_KIT_KEY = 'promise_kit';

    /** M5-T15 default low-balance threshold (no row / empty), USD. */
    public const FAL_BALANCE_ALERT_DEFAULT_USD = 20.0;

    public const FAL_BALANCE_ALERT_MAX_USD = 10000.0;

    public const AI_LAB_MAX_DAILY_USD = 200.0;

    public const AI_LAB_MAX_MONTHLY_USD = 2000.0;

    public const AI_LAB_MAX_RUN_CEILING_USD = 50.0;

    public const CACHE_TTL_SECONDS = 60;

    /**
     * The stored value (DB / cache only, without the env override).
     *
     * @return array{mode: CatsAvailability, test_parent_ids: list<int>}
     */
    public function storedCats(): array
    {
        // `[]` (not null) for "no row", so the default is cached too.
        /** @var array{mode?: string, test_parent_ids?: list<int|string>} $value */
        $value = Cache::remember(self::cacheKey(self::CATS_KEY), self::CACHE_TTL_SECONDS,
            fn (): array => AppSetting::find(self::CATS_KEY)?->value ?? []);

        return [
            'mode' => CatsAvailability::tryFrom((string) ($value['mode'] ?? '')) ?? CatsAvailability::Off,
            'test_parent_ids' => array_values(array_map('intval', $value['test_parent_ids'] ?? [])),
        ];
    }

    /**
     * True while env PETPREP_CATS_ENABLED=true forces `everyone`.
     */
    public function catsForcedByEnv(): bool
    {
        return (bool) config('petprep.cats_enabled', false);
    }

    /**
     * The effective mode (env override first).
     */
    public function catsMode(): CatsAvailability
    {
        return $this->catsForcedByEnv() ? CatsAvailability::Everyone : $this->storedCats()['mode'];
    }

    /**
     * May members of this family create a NEW cat (server side; the app
     * build must still declare `species_cat`)? A family is a test family
     * when any of its parents is in `test_parent_ids`.
     */
    public function catsEnabledForFamily(?Family $family): bool
    {
        return match ($this->catsMode()) {
            CatsAvailability::Everyone => true,
            CatsAvailability::Off => false,
            CatsAvailability::TestFamilies => $family !== null && $this->isTestFamily($family),
        };
    }

    public function isTestFamily(Family $family): bool
    {
        return $this->familyHasParentIn($family, $this->storedCats()['test_parent_ids']);
    }

    /**
     * @param  list<int>  $ids
     */
    private function familyHasParentIn(Family $family, array $ids): bool
    {
        if ($ids === []) {
            return false;
        }

        return FamilyMember::where('family_id', $family->id)
            ->where('role', FamilyRole::Parent->value)
            ->whereIn('user_id', $ids)
            ->exists();
    }

    /**
     * Save the cats switch (superadmin), audit it and bust the cache.
     *
     * @param  list<int|string>  $testParentIds  parent users; anything else is refused
     *
     * @throws InvalidArgumentException a listed id is not a parent account
     */
    public function updateCats(User $actor, CatsAvailability $mode, array $testParentIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $testParentIds)));
        sort($ids);

        $parents = User::whereIn('id', $ids)->where('role', UserRole::Parent->value)->count();
        if ($parents !== count($ids)) {
            throw new InvalidArgumentException('Test families can only be picked by parent accounts.');
        }

        $this->store($actor, self::CATS_KEY, ['mode' => $mode->value, 'test_parent_ids' => $ids]);
    }

    /**
     * The validation-signals switch (VALIDATION_PLAN §4, David 2026-11-22), cached like the cats
     * switch. No env override. `$fresh` reads the row itself (no cache) — the admin page.
     *
     * @return array{mode: ValidationSignalsMode, test_parent_ids: list<int>}
     */
    public function storedValidationSignals(bool $fresh = false): array
    {
        $read = fn (): array => AppSetting::find(self::VALIDATION_SIGNALS_KEY)?->value ?? [];
        /** @var array{mode?: string, test_parent_ids?: list<int|string>} $value */
        $value = $fresh ? $read() : Cache::remember(self::cacheKey(self::VALIDATION_SIGNALS_KEY), self::CACHE_TTL_SECONDS, $read);

        return [
            'mode' => ValidationSignalsMode::tryFrom((string) ($value['mode'] ?? '')) ?? ValidationSignalsMode::Off,
            'test_parent_ids' => array_values(array_map('intval', $value['test_parent_ids'] ?? [])),
        ];
    }

    public function validationSignalsMode(): ValidationSignalsMode
    {
        return $this->storedValidationSignals()['mode'];
    }

    /** On for this family (a test family = any of its parents is listed)? */
    public function validationSignalsEnabledForFamily(?Family $family): bool
    {
        $stored = $this->storedValidationSignals();

        return match ($stored['mode']) {
            ValidationSignalsMode::Everyone => true,
            ValidationSignalsMode::Off => false,
            ValidationSignalsMode::TestFamilies => $family !== null && $this->familyHasParentIn($family, $stored['test_parent_ids']),
        };
    }

    /**
     * Save the validation-signals switch (superadmin), audit it and bust the cache.
     *
     * @param  list<int|string>  $testParentIds  parent users; anything else is refused
     *
     * @throws InvalidArgumentException a listed id is not a parent account
     */
    public function updateValidationSignals(User $actor, ValidationSignalsMode $mode, array $testParentIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $testParentIds)));
        sort($ids);

        $parents = User::whereIn('id', $ids)->where('role', UserRole::Parent->value)->count();
        if ($parents !== count($ids)) {
            throw new InvalidArgumentException('Test families can only be picked by parent accounts.');
        }

        $this->store($actor, self::VALIDATION_SIGNALS_KEY, ['mode' => $mode->value, 'test_parent_ids' => $ids]);
    }

    /**
     * The chapters switch (CHAPTERS_SPEC), same shape as the validation signals; default off.
     *
     * @return array{mode: ChaptersMode, test_parent_ids: list<int>}
     */
    public function storedChapters(bool $fresh = false): array
    {
        $read = fn (): array => AppSetting::find(self::CHAPTERS_KEY)?->value ?? [];
        /** @var array{mode?: string, test_parent_ids?: list<int|string>} $value */
        $value = $fresh ? $read() : Cache::remember(self::cacheKey(self::CHAPTERS_KEY), self::CACHE_TTL_SECONDS, $read);

        return [
            'mode' => ChaptersMode::tryFrom((string) ($value['mode'] ?? '')) ?? ChaptersMode::Off,
            'test_parent_ids' => array_values(array_map('intval', $value['test_parent_ids'] ?? [])),
        ];
    }

    /** Chapter 2 can be bought / started by this family (a test family = any of its parents is listed)? */
    public function chaptersEnabledForFamily(?Family $family): bool
    {
        $stored = $this->storedChapters();

        return match ($stored['mode']) {
            ChaptersMode::Everyone => true,
            ChaptersMode::Off => false,
            ChaptersMode::TestFamilies => $family !== null && $this->familyHasParentIn($family, $stored['test_parent_ids']),
        };
    }

    /**
     * Save the chapters switch (superadmin), audit it and bust the cache.
     *
     * @param  list<int|string>  $testParentIds  parent users; anything else is refused
     *
     * @throws InvalidArgumentException a listed id is not a parent account
     */
    public function updateChapters(User $actor, ChaptersMode $mode, array $testParentIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $testParentIds)));
        sort($ids);

        $parents = User::whereIn('id', $ids)->where('role', UserRole::Parent->value)->count();
        if ($parents !== count($ids)) {
            throw new InvalidArgumentException('Test families can only be picked by parent accounts.');
        }

        $this->store($actor, self::CHAPTERS_KEY, ['mode' => $mode->value, 'test_parent_ids' => $ids]);
    }

    /**
     * The chapter 3 »Starost« switch (M6-C07), same shape as the chapters + `goodbye`; default off.
     *
     * @return array{mode: ChaptersMode, test_parent_ids: list<int>, goodbye: bool}
     */
    public function storedChapterThree(bool $fresh = false): array
    {
        $read = fn (): array => AppSetting::find(self::CHAPTER_THREE_KEY)?->value ?? [];
        /** @var array{mode?: string, test_parent_ids?: list<int|string>, goodbye?: bool} $value */
        $value = $fresh ? $read() : Cache::remember(self::cacheKey(self::CHAPTER_THREE_KEY), self::CACHE_TTL_SECONDS, $read);

        return [
            'mode' => ChaptersMode::tryFrom((string) ($value['mode'] ?? '')) ?? ChaptersMode::Off,
            'test_parent_ids' => array_values(array_map('intval', $value['test_parent_ids'] ?? [])),
            'goodbye' => (bool) ($value['goodbye'] ?? false),
        ];
    }

    /** Chapter 3 can be bought / started by this family (a test family = any of its parents is listed)? */
    public function chapterThreeEnabledForFamily(?Family $family): bool
    {
        $stored = $this->storedChapterThree();

        return match ($stored['mode']) {
            ChaptersMode::Everyone => true,
            ChaptersMode::Off => false,
            ChaptersMode::TestFamilies => $family !== null && $this->familyHasParentIn($family, $stored['test_parent_ids']),
        };
    }

    /** The ending »Slovo« (CHAPTERS_SPEC §4.4 B) may be picked — only after the expert review (§7). */
    public function chapterThreeGoodbyeEnabled(): bool
    {
        return $this->storedChapterThree()['goodbye'];
    }

    /**
     * Save the chapter 3 switch (superadmin), audit it and bust the cache.
     *
     * @param  list<int|string>  $testParentIds  parent users; anything else is refused
     *
     * @throws InvalidArgumentException a listed id is not a parent account
     */
    public function updateChapterThree(User $actor, ChaptersMode $mode, array $testParentIds, bool $goodbye): void
    {
        $ids = array_values(array_unique(array_map('intval', $testParentIds)));
        sort($ids);

        $parents = User::whereIn('id', $ids)->where('role', UserRole::Parent->value)->count();
        if ($parents !== count($ids)) {
            throw new InvalidArgumentException('Test families can only be picked by parent accounts.');
        }

        $this->store($actor, self::CHAPTER_THREE_KEY, ['mode' => $mode->value, 'test_parent_ids' => $ids, 'goodbye' => $goodbye]);
    }

    /**
     * The »Moj pravi ljubljenček« switch (M6-P, PHASE2_SPEC §6), same shape as the chapters; default off.
     *
     * M6-P05: `subscription_required` (default false) — while false every family with the switch
     * on has the free preview; true = only families with an active store subscription may write.
     *
     * @return array{mode: RealPetMode, test_parent_ids: list<int>, subscription_required: bool}
     */
    public function storedRealPet(bool $fresh = false): array
    {
        $read = fn (): array => AppSetting::find(self::REAL_PET_KEY)?->value ?? [];
        /** @var array{mode?: string, test_parent_ids?: list<int|string>, subscription_required?: bool} $value */
        $value = $fresh ? $read() : Cache::remember(self::cacheKey(self::REAL_PET_KEY), self::CACHE_TTL_SECONDS, $read);

        return [
            'mode' => RealPetMode::tryFrom((string) ($value['mode'] ?? '')) ?? RealPetMode::Off,
            'test_parent_ids' => array_values(array_map('intval', $value['test_parent_ids'] ?? [])),
            'subscription_required' => ($value['subscription_required'] ?? false) === true,
        ];
    }

    /** »Moj pravi ljubljenček« is on for this family (a test family = any of its parents is listed)? */
    public function realPetEnabledForFamily(?Family $family): bool
    {
        $stored = $this->storedRealPet();

        return match ($stored['mode']) {
            RealPetMode::Everyone => true,
            RealPetMode::Off => false,
            RealPetMode::TestFamilies => $family !== null && $this->familyHasParentIn($family, $stored['test_parent_ids']),
        };
    }

    /**
     * Save the »Moj pravi ljubljenček« switch (superadmin), audit it and bust the cache.
     *
     * @param  list<int|string>  $testParentIds  parent users; anything else is refused
     * @param  bool|null  $subscriptionRequired  M6-P05; null keeps the stored value
     *
     * @throws InvalidArgumentException a listed id is not a parent account
     */
    public function updateRealPet(User $actor, RealPetMode $mode, array $testParentIds, ?bool $subscriptionRequired = null): void
    {
        $ids = array_values(array_unique(array_map('intval', $testParentIds)));
        sort($ids);

        $parents = User::whereIn('id', $ids)->where('role', UserRole::Parent->value)->count();
        if ($parents !== count($ids)) {
            throw new InvalidArgumentException('Test families can only be picked by parent accounts.');
        }

        $this->store($actor, self::REAL_PET_KEY, [
            'mode' => $mode->value,
            'test_parent_ids' => $ids,
            'subscription_required' => $subscriptionRequired ?? $this->storedRealPet(fresh: true)['subscription_required'],
        ]);
    }

    /**
     * The small app features (M6-N): a mode per AppFeature (missing → off) and the shared test families.
     *
     * @return array{modes: array<string, FeatureMode>, test_parent_ids: list<int>}
     */
    public function storedAppFeatures(bool $fresh = false): array
    {
        $read = fn (): array => AppSetting::find(self::APP_FEATURES_KEY)?->value ?? [];
        /** @var array{modes?: array<string, string>, test_parent_ids?: list<int|string>} $value */
        $value = $fresh ? $read() : Cache::remember(self::cacheKey(self::APP_FEATURES_KEY), self::CACHE_TTL_SECONDS, $read);

        $modes = [];
        foreach (AppFeature::cases() as $feature) {
            $modes[$feature->value] = FeatureMode::tryFrom((string) ($value['modes'][$feature->value] ?? '')) ?? FeatureMode::Off;
        }

        return ['modes' => $modes, 'test_parent_ids' => array_values(array_map('intval', $value['test_parent_ids'] ?? []))];
    }

    /** Is the feature on for this family (a test family = any of its parents is listed)? */
    public function appFeatureEnabled(AppFeature $feature, ?Family $family): bool
    {
        $stored = $this->storedAppFeatures();

        return match ($stored['modes'][$feature->value]) {
            FeatureMode::Everyone => true,
            FeatureMode::Off => false,
            FeatureMode::TestFamilies => $family !== null && $this->familyHasParentIn($family, $stored['test_parent_ids']),
        };
    }

    /**
     * Save the small app features (superadmin), audit the change and bust the cache.
     *
     * @param  array<string, FeatureMode>  $modes  by AppFeature value; a missing feature = off
     * @param  list<int|string>  $testParentIds  parent users; anything else is refused
     *
     * @throws InvalidArgumentException a listed id is not a parent account
     */
    public function updateAppFeatures(User $actor, array $modes, array $testParentIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $testParentIds)));
        sort($ids);

        $parents = User::whereIn('id', $ids)->where('role', UserRole::Parent->value)->count();
        if ($parents !== count($ids)) {
            throw new InvalidArgumentException('Test families can only be picked by parent accounts.');
        }

        $values = [];
        foreach (AppFeature::cases() as $feature) {
            $values[$feature->value] = ($modes[$feature->value] ?? FeatureMode::Off)->value;
        }

        $this->store($actor, self::APP_FEATURES_KEY, ['modes' => $values, 'test_parent_ids' => $ids]);
    }

    /**
     * The production AI budget set in /admin (null = the env cap applies).
     *
     * @return array{daily_usd: float|null, monthly_usd: float|null}
     */
    public function storedAiBudget(): array
    {
        /** @var array{daily_usd?: float|int|string|null, monthly_usd?: float|int|string|null} $value */
        $value = Cache::remember(self::cacheKey(self::AI_BUDGET_KEY), self::CACHE_TTL_SECONDS,
            fn (): array => AppSetting::find(self::AI_BUDGET_KEY)?->value ?? []);

        $read = fn (mixed $v): ?float => is_numeric($v) ? max(0.0, (float) $v) : null;

        return ['daily_usd' => $read($value['daily_usd'] ?? null), 'monthly_usd' => $read($value['monthly_usd'] ?? null)];
    }

    /**
     * Save the production AI budget (superadmin), audit it and bust the cache.
     * Null = back to the env cap. 0 = no AI calls (as AI_DAILY_BUDGET_USD=0).
     *
     * @throws InvalidArgumentException a value is negative or above the sanity ceiling
     */
    public function updateAiBudget(User $actor, ?float $dailyUsd, ?float $monthlyUsd): void
    {
        foreach ([[$dailyUsd, self::AI_BUDGET_MAX_DAILY_USD, 'daily'], [$monthlyUsd, self::AI_BUDGET_MAX_MONTHLY_USD, 'monthly']] as [$value, $max, $name]) {
            if ($value !== null && (! is_finite($value) || $value < 0 || $value > $max)) {
                throw new InvalidArgumentException("The {$name} AI budget must be between 0 and {$max} USD.");
            }
        }

        // Decimal strings: jsonb turns 20.0 into 20, so a float would never compare
        // equal to the stored value and an unchanged save would add an audit row.
        $this->store($actor, self::AI_BUDGET_KEY, [
            'daily_usd' => $dailyUsd === null ? null : sprintf('%.2f', $dailyUsd),
            'monthly_usd' => $monthlyUsd === null ? null : sprintf('%.2f', $monthlyUsd),
        ], afterWrite: fn () => AiBudgetMonitor::forgetCurrentPeriod(AiBudgetAlert::BUDGET_PRODUCTION));
    }

    /**
     * The AI Lab budget set in /admin (null = the env value applies).
     *
     * @return array{daily_usd: float|null, monthly_usd: float|null, max_run_usd: float|null}
     */
    public function storedAiLabBudget(): array
    {
        /** @var array<string, mixed> $value */
        $value = Cache::remember(self::cacheKey(self::AI_LAB_BUDGET_KEY), self::CACHE_TTL_SECONDS,
            fn (): array => AppSetting::find(self::AI_LAB_BUDGET_KEY)?->value ?? []);

        $read = fn (mixed $v): ?float => is_numeric($v) ? max(0.0, (float) $v) : null;

        return [
            'daily_usd' => $read($value['daily_usd'] ?? null),
            'monthly_usd' => $read($value['monthly_usd'] ?? null),
            'max_run_usd' => $read($value['max_run_usd'] ?? null),
        ];
    }

    /**
     * Save the AI Lab budget (superadmin), audited. Null = the env value.
     *
     * @throws InvalidArgumentException a value is negative or above the sanity ceiling
     */
    public function updateAiLabBudget(User $actor, ?float $dailyUsd, ?float $monthlyUsd, ?float $maxRunUsd): void
    {
        foreach ([
            [$dailyUsd, self::AI_LAB_MAX_DAILY_USD, 'daily AI Lab budget'],
            [$monthlyUsd, self::AI_LAB_MAX_MONTHLY_USD, 'monthly AI Lab budget'],
            [$maxRunUsd, self::AI_LAB_MAX_RUN_CEILING_USD, 'AI Lab limit per run'],
        ] as [$value, $max, $name]) {
            if ($value !== null && (! is_finite($value) || $value < 0 || $value > $max)) {
                throw new InvalidArgumentException("The {$name} must be between 0 and {$max} USD.");
            }
        }

        $fmt = fn (?float $v): ?string => $v === null ? null : sprintf('%.2f', $v);

        $this->store($actor, self::AI_LAB_BUDGET_KEY, [
            'daily_usd' => $fmt($dailyUsd),
            'monthly_usd' => $fmt($monthlyUsd),
            'max_run_usd' => $fmt($maxRunUsd),
        ], afterWrite: fn () => AiBudgetMonitor::forgetCurrentPeriod(AiBudgetAlert::BUDGET_LAB));
    }

    /**
     * M5-T15: the stored low-balance threshold of the fal.ai account (null = default).
     */
    public function storedFalBalanceAlertUsd(): ?float
    {
        /** @var array{min_usd?: float|int|string|null} $value */
        $value = Cache::remember(self::cacheKey(self::FAL_BALANCE_ALERT_KEY), self::CACHE_TTL_SECONDS,
            fn (): array => AppSetting::find(self::FAL_BALANCE_ALERT_KEY)?->value ?? []);

        $v = $value['min_usd'] ?? null;

        return is_numeric($v) ? max(0.0, (float) $v) : null;
    }

    /** The effective low-balance threshold (admin value, else 20 $). */
    public function falBalanceAlertUsd(): float
    {
        return $this->storedFalBalanceAlertUsd() ?? self::FAL_BALANCE_ALERT_DEFAULT_USD;
    }

    /**
     * Save the fal.ai low-balance threshold (superadmin), audited. Null = default.
     *
     * @throws InvalidArgumentException negative or above the sanity ceiling
     */
    public function updateFalBalanceAlert(User $actor, ?float $minUsd): void
    {
        if ($minUsd !== null && (! is_finite($minUsd) || $minUsd < 0 || $minUsd > self::FAL_BALANCE_ALERT_MAX_USD)) {
            throw new InvalidArgumentException('The fal.ai low-balance warning must be between 0 and '.self::FAL_BALANCE_ALERT_MAX_USD.' USD.');
        }

        $this->store($actor, self::FAL_BALANCE_ALERT_KEY, ['min_usd' => $minUsd === null ? null : sprintf('%.2f', $minUsd)]);
    }

    /**
     * One audited write of a setting (row lock, change row, log), then the cache
     * is forgotten after the commit so the next read in any container sees it.
     *
     * @param  array<string, mixed>  $new
     * @param  array<string, mixed>|null  $default  the value "no row" stands for (saving it over no row is no change)
     * @param  (callable(): void)|null  $afterWrite  runs inside the same transaction, only when the value changed (M5-T15)
     */
    private function store(User $actor, string $key, array $new, ?array $default = null, ?callable $afterWrite = null): void
    {
        DB::transaction(function () use ($actor, $key, $new, $default, $afterWrite): void {
            $row = AppSetting::whereKey($key)->lockForUpdate()->first();
            $old = $row?->value;
            // "No row" and "every value empty" mean the same (env defaults):
            // saving an untouched form must not write an audit row.
            $blank = fn (mixed $v): bool => $v === null || (is_array($v) && array_filter($v, fn ($x) => $x !== null) === []);
            // jsonb returns keys reordered (by length, then bytes): compare without key order.
            // M5-R21: a key may name the value "no row" stands for ($default).
            if (self::sameValue($old, $new) || ($row === null && ($blank($new) || ($default !== null && self::sameValue($new, $default))))) {
                return;
            }

            AppSetting::updateOrCreate(['key' => $key], ['value' => $new, 'updated_by' => $actor->id]);
            AppSettingChange::create(['key' => $key, 'user_id' => $actor->id, 'old' => $old, 'new' => $new]);

            Log::info('Admin changed an app setting', [
                'key' => $key,
                'user_id' => $actor->id,
                'old' => $old,
                'new' => $new,
            ]);

            if ($afterWrite !== null) {
                $afterWrite();
            }
        });

        Cache::forget(self::cacheKey($key));
    }

    /**
     * M5-R21: unique AI media per pet (true) or shared per breed + colour
     * (false, default — SharedBreedLookService).
     */
    public function uniquePetMedia(): bool
    {
        /** @var array{enabled?: bool} $value */
        $value = Cache::remember(self::cacheKey(self::UNIQUE_MEDIA_KEY), self::CACHE_TTL_SECONDS,
            fn (): array => AppSetting::find(self::UNIQUE_MEDIA_KEY)?->value ?? []);

        return (bool) ($value['enabled'] ?? false);
    }

    /**
     * Save the "unique AI media per pet" switch (superadmin), audit it and bust
     * the cache. Only NEW pets follow the switch; existing pets keep their media.
     */
    public function updateUniquePetMedia(User $actor, bool $enabled): void
    {
        // No row already means "off", so saving "off" over no row is not a change.
        $this->store($actor, self::UNIQUE_MEDIA_KEY, ['enabled' => $enabled], ['enabled' => false]);
    }

    /**
     * M5-05 (QA #375 B1): may the app send error reports? Default off (no row = off).
     * `$fresh` reads the row itself (no cache).
     */
    public function appErrorReports(bool $fresh = false): bool
    {
        /** @var array{enabled?: bool} $value */
        $value = $fresh
            ? (AppSetting::find(self::APP_ERROR_REPORTS_KEY)?->value ?? [])
            : Cache::remember(self::cacheKey(self::APP_ERROR_REPORTS_KEY), self::CACHE_TTL_SECONDS,
                fn (): array => AppSetting::find(self::APP_ERROR_REPORTS_KEY)?->value ?? []);

        return (bool) ($value['enabled'] ?? false);
    }

    /**
     * M6-S03: does the server accept partner inquiries? Default ON (no row = on); off → 503.
     * `$fresh` reads the row itself (no cache).
     */
    public function partnerInquiries(bool $fresh = false): bool
    {
        /** @var array{enabled?: bool} $value */
        $value = $fresh
            ? (AppSetting::find(self::PARTNER_INQUIRIES_KEY)?->value ?? [])
            : Cache::remember(self::cacheKey(self::PARTNER_INQUIRIES_KEY), self::CACHE_TTL_SECONDS,
                fn (): array => AppSetting::find(self::PARTNER_INQUIRIES_KEY)?->value ?? []);

        return (bool) ($value['enabled'] ?? true);
    }

    /** Save the partner inquiries switch (superadmin), audit it and bust the cache. */
    public function updatePartnerInquiries(User $actor, bool $enabled): void
    {
        $this->store($actor, self::PARTNER_INQUIRIES_KEY, ['enabled' => $enabled], ['enabled' => true]);
    }

    /** Save the app error reports switch (superadmin), audit it and bust the cache. */
    public function updateAppErrorReports(User $actor, bool $enabled): void
    {
        $this->store($actor, self::APP_ERROR_REPORTS_KEY, ['enabled' => $enabled], ['enabled' => false]);
    }

    /**
     * M6-S01: may the website redeem gift vouchers? Default off (no row = off).
     * `$fresh` reads the row itself (no cache).
     */
    public function giftVouchers(bool $fresh = false): bool
    {
        /** @var array{enabled?: bool} $value */
        $value = $fresh
            ? (AppSetting::find(self::GIFT_VOUCHERS_KEY)?->value ?? [])
            : Cache::remember(self::cacheKey(self::GIFT_VOUCHERS_KEY), self::CACHE_TTL_SECONDS,
                fn (): array => AppSetting::find(self::GIFT_VOUCHERS_KEY)?->value ?? []);

        return (bool) ($value['enabled'] ?? false);
    }

    /** Save the gift vouchers switch (superadmin), audit it and bust the cache. */
    public function updateGiftVouchers(User $actor, bool $enabled): void
    {
        $this->store($actor, self::GIFT_VOUCHERS_KEY, ['enabled' => $enabled], ['enabled' => false]);
    }

    /** M6-S09: may the website sell the promise kit? Default off (no row = off). */
    public function promiseKit(bool $fresh = false): bool
    {
        /** @var array{enabled?: bool} $value */
        $value = $fresh
            ? (AppSetting::find(self::PROMISE_KIT_KEY)?->value ?? [])
            : Cache::remember(self::cacheKey(self::PROMISE_KIT_KEY), self::CACHE_TTL_SECONDS,
                fn (): array => AppSetting::find(self::PROMISE_KIT_KEY)?->value ?? []);

        return (bool) ($value['enabled'] ?? false);
    }

    /** Save the promise kit switch (superadmin), audit it and bust the cache. */
    public function updatePromiseKit(User $actor, bool $enabled): void
    {
        $this->store($actor, self::PROMISE_KIT_KEY, ['enabled' => $enabled], ['enabled' => false]);
    }

    /** M6-S09: is a shop product's admin switch on (`config('shop.products.<key>.switch')`)? */
    public function shopProductEnabled(string $productKey, bool $fresh = false): bool
    {
        return match (config('shop.products.'.$productKey.'.switch')) {
            self::GIFT_VOUCHERS_KEY => $this->giftVouchers($fresh),
            self::PROMISE_KIT_KEY => $this->promiseKit($fresh),
            default => false,
        };
    }

    /**
     * David 2026-10-30: stored video compression on / off. Default off (no row = off).
     * `$fresh` reads the row itself (no cache) — the scheduled `media:compress` uses it.
     */
    public function videoCompression(bool $fresh = false): bool
    {
        /** @var array{enabled?: bool} $value */
        $value = $fresh
            ? (AppSetting::find(self::VIDEO_COMPRESSION_KEY)?->value ?? [])
            : Cache::remember(self::cacheKey(self::VIDEO_COMPRESSION_KEY), self::CACHE_TTL_SECONDS,
                fn (): array => AppSetting::find(self::VIDEO_COMPRESSION_KEY)?->value ?? []);

        return (bool) ($value['enabled'] ?? false);
    }

    /** Save the video compression switch (superadmin), audit it and bust the cache. */
    public function updateVideoCompression(User $actor, bool $enabled): void
    {
        $this->store($actor, self::VIDEO_COMPRESSION_KEY, ['enabled' => $enabled], ['enabled' => false]);
    }

    /**
     * M5-T08b: state key images, loops and transitions on (default) or off.
     * Off also stops what is already queued (PetMediaService, retry, sweep).
     * No row → env AI_STATE_MEDIA_ENABLED (`media.state_media.enabled`, default true).
     */
    public function stateMedia(bool $fresh = false): bool
    {
        // M5-T08b (QA m4): `$fresh` reads the row itself (no cache) — the fal entry points
        // use it so queue workers stop spending the moment the switch is turned off.
        /** @var array{enabled?: bool} $value */
        $value = $fresh
            ? (AppSetting::find(self::STATE_MEDIA_KEY)?->value ?? [])
            : Cache::remember(self::cacheKey(self::STATE_MEDIA_KEY), self::CACHE_TTL_SECONDS,
                fn (): array => AppSetting::find(self::STATE_MEDIA_KEY)?->value ?? []);

        return array_key_exists('enabled', $value)
            ? (bool) $value['enabled']
            : self::stateMediaDefault();
    }

    /**
     * Save the state media switch (superadmin), audit it and bust the cache.
     */
    public function updateStateMedia(User $actor, bool $enabled): void
    {
        $wasOn = $this->stateMedia(fresh: true);

        // No row already means the env default, so saving that over no row is not a change.
        $this->store($actor, self::STATE_MEDIA_KEY, ['enabled' => $enabled], ['enabled' => self::stateMediaDefault()]);

        // M5-T08b (QA M1): off → on resumes what waited while it was off.
        if ($enabled && ! $wasOn) {
            ResumeStateMedia::dispatch();
        }
    }

    /** The value "no row" stands for (env AI_STATE_MEDIA_ENABLED, default on). */
    public static function stateMediaDefault(): bool
    {
        return (bool) config('media.state_media.enabled', true);
    }

    /**
     * M5-T09 / T10 (QA M2): school and game phase clips (+ their pose images) on (default)
     * or off. Off: no pose image / phase clip is generated — also nothing already queued,
     * retried or swept — and readiness / the app payload use the M5-T08 (v2) rules.
     * `$fresh` reads the row itself (the fal entry points). No row → env
     * AI_PHASE_CLIPS_ENABLED (`media.state_media.phase_clips_enabled`, default true).
     */
    public function phaseClips(bool $fresh = false): bool
    {
        /** @var array{enabled?: bool} $value */
        $value = $fresh
            ? (AppSetting::find(self::PHASE_CLIPS_KEY)?->value ?? [])
            : Cache::remember(self::cacheKey(self::PHASE_CLIPS_KEY), self::CACHE_TTL_SECONDS,
                fn (): array => AppSetting::find(self::PHASE_CLIPS_KEY)?->value ?? []);

        return array_key_exists('enabled', $value)
            ? (bool) $value['enabled']
            : self::phaseClipsDefault();
    }

    /**
     * Save the phase clips switch (superadmin), audit it and bust the cache. Off → on
     * resumes what waited while it was off (the same job as the state media switch).
     */
    public function updatePhaseClips(User $actor, bool $enabled): void
    {
        $wasOn = $this->phaseClips(fresh: true);

        $this->store($actor, self::PHASE_CLIPS_KEY, ['enabled' => $enabled], ['enabled' => self::phaseClipsDefault()]);

        if ($enabled && ! $wasOn) {
            ResumeStateMedia::dispatch();
        }
    }

    /** The value "no row" stands for (env AI_PHASE_CLIPS_ENABLED, default on). */
    public static function phaseClipsDefault(): bool
    {
        return (bool) config('media.state_media.phase_clips_enabled', true);
    }

    /**
     * Frugal clips (David 2026-10-30, default OFF): on = NEW dog media are made more cheaply —
     * one school attention clip for every command, sleeping_to_idle reversed from
     * idle_to_sleeping with ffmpeg, the low-motion loops 3 s + ping-pong. Stored media keep
     * being served as they are. `$fresh` reads the row itself (the fal entry points). No row →
     * env AI_FRUGAL_CLIPS_ENABLED (`media.state_media.frugal_clips_enabled`, default false).
     */
    public function frugalClips(bool $fresh = false): bool
    {
        /** @var array{enabled?: bool} $value */
        $value = $fresh
            ? (AppSetting::find(self::FRUGAL_CLIPS_KEY)?->value ?? [])
            : Cache::remember(self::cacheKey(self::FRUGAL_CLIPS_KEY), self::CACHE_TTL_SECONDS,
                fn (): array => AppSetting::find(self::FRUGAL_CLIPS_KEY)?->value ?? []);

        return array_key_exists('enabled', $value)
            ? (bool) $value['enabled']
            : self::frugalClipsDefault();
    }

    /** Save the frugal clips switch (superadmin), audit it and bust the cache. */
    public function updateFrugalClips(User $actor, bool $enabled): void
    {
        $this->store($actor, self::FRUGAL_CLIPS_KEY, ['enabled' => $enabled], ['enabled' => self::frugalClipsDefault()]);
        // The memoised fresh read of this request (MediaEntitlementService is scoped).
        app(MediaEntitlementService::class)->forgetFrugalSwitch();
    }

    /** The value "no row" stands for (env AI_FRUGAL_CLIPS_ENABLED, default off). */
    public static function frugalClipsDefault(): bool
    {
        return (bool) config('media.state_media.frugal_clips_enabled', false);
    }

    /**
     * Clip quality check mode (David 2026-10-23; QA #363 M1): `off` (a downloaded clip is
     * served at once, the pre-check behaviour), `shadow` (DEFAULT until the thresholds are
     * calibrated on production clips: checks run and record the would-be verdict + metrics,
     * the clip is ALWAYS served, no automatic regeneration, nothing hidden) or `enforce`
     * (a failed clip is regenerated once, a second failure is hidden — »Needs review«) or
     * `serious` (David 2026-12-24: like enforce, but only for a serious defect and up to
     * qualitySeriousDailyUsd() a day; a minor fault is recorded and served like in shadow).
     * `$fresh` reads the row itself (queue workers). No row → env AI_QUALITY_CHECK_MODE.
     */
    public function qualityCheckMode(bool $fresh = false): string
    {
        /** @var array{mode?: string, enabled?: bool} $value */
        $value = $fresh
            ? (AppSetting::find(self::QUALITY_CHECK_KEY)?->value ?? [])
            : Cache::remember(self::cacheKey(self::QUALITY_CHECK_KEY), self::CACHE_TTL_SECONDS,
                fn (): array => AppSetting::find(self::QUALITY_CHECK_KEY)?->value ?? []);

        $mode = $value['mode'] ?? null;

        return in_array($mode, self::QUALITY_CLIP_MODES, true) ? $mode : self::qualityCheckDefault();
    }

    /** The check runs at all (shadow or enforce). */
    public function qualityCheck(bool $fresh = false): bool
    {
        return $this->qualityCheckMode($fresh) !== self::QUALITY_OFF;
    }

    /**
     * Save the quality check settings (superadmin), audit them and bust the cache. A null argument
     * keeps the stored value (David 2026-11-04, QA #736 M2 / M3).
     */
    public function updateQualityCheck(User $actor, string $mode, ?string $stillsMode = null, ?string $petStillsMode = null, ?bool $clipAi = null, ?string $stageMode = null, ?float $seriousDailyUsd = null): void
    {
        if (! in_array($mode, self::QUALITY_CLIP_MODES, true)) {
            throw new InvalidArgumentException("Unknown quality check mode {$mode}.");
        }

        foreach (array_filter([$stillsMode, $petStillsMode, $stageMode], fn ($m) => $m !== null) as $value) {
            if (! in_array($value, self::QUALITY_CHECK_MODES, true)) {
                throw new InvalidArgumentException("Unknown quality check mode {$value}.");
            }
        }

        $this->store($actor, self::QUALITY_CHECK_KEY, [
            'mode' => $mode,
            'stills_mode' => $stillsMode ?? $this->qualityStillsMode(fresh: true),
            'pet_stills_mode' => $petStillsMode ?? $this->qualityPetStillsMode(fresh: true),
            'clip_ai' => $clipAi ?? $this->qualityClipAi(fresh: true),
            'stage_mode' => $stageMode ?? $this->qualityStageMode(fresh: true),
            'serious_daily_usd' => max(0.0, round($seriousDailyUsd ?? $this->qualitySeriousDailyUsd(fresh: true), 2)),
        ], [
            'mode' => self::qualityCheckDefault(),
            'stills_mode' => self::qualityStillsDefault(),
            'pet_stills_mode' => self::qualityPetStillsDefault(),
            'clip_ai' => self::qualityClipAiDefault(),
            'stage_mode' => self::qualityStageDefault(),
            'serious_daily_usd' => self::qualitySeriousDailyDefault(),
        ]);
    }

    /** @return array<string, mixed> the stored `quality_check` value ([] without a row). */
    private function qualityCheckValue(bool $fresh): array
    {
        return $fresh
            ? (AppSetting::find(self::QUALITY_CHECK_KEY)?->value ?? [])
            : Cache::remember(self::cacheKey(self::QUALITY_CHECK_KEY), self::CACHE_TTL_SECONDS,
                fn (): array => AppSetting::find(self::QUALITY_CHECK_KEY)?->value ?? []);
    }

    /**
     * David 2026-11-04: mode of the AI check of ITEM still images (item key images, catalogue
     * pictures) before a video is made from them — `enforce` (default: a failed still is regenerated
     * with a new seed, ≤ max_still_retries, then the self-healing fallback), `shadow` (verdict
     * recorded, the still is used anyway) or `off`. Independent of the clip mode.
     */
    public function qualityStillsMode(bool $fresh = false): string
    {
        $mode = $this->qualityCheckValue($fresh)['stills_mode'] ?? null;

        return in_array($mode, self::QUALITY_CHECK_MODES, true) ? $mode : self::qualityStillsDefault();
    }

    /** The item still mode "no key" stands for (env AI_QUALITY_STILLS_MODE, default enforce). */
    public static function qualityStillsDefault(): string
    {
        $mode = (string) config('media.quality_check.stills_mode', self::QUALITY_ENFORCE);

        return in_array($mode, self::QUALITY_CHECK_MODES, true) ? $mode : self::QUALITY_ENFORCE;
    }

    /**
     * QA #736 M2 (orchestrator, 2026-11-04): mode of the still check of PET / look key and pose
     * images — default `shadow` (verdicts recorded, every still used) until David has looked at the
     * verdicts in /admin (~48 h), then `enforce`.
     */
    public function qualityPetStillsMode(bool $fresh = false): string
    {
        $mode = $this->qualityCheckValue($fresh)['pet_stills_mode'] ?? null;

        return in_array($mode, self::QUALITY_CHECK_MODES, true) ? $mode : self::qualityPetStillsDefault();
    }

    /** The pet still mode "no key" stands for (env AI_QUALITY_PET_STILLS_MODE, default shadow). */
    public static function qualityPetStillsDefault(): string
    {
        $mode = (string) config('media.quality_check.pet_stills_mode', self::QUALITY_SHADOW);

        return in_array($mode, self::QUALITY_CHECK_MODES, true) ? $mode : self::QUALITY_SHADOW;
    }

    /**
     * David 2026-11-28 (production: a mutt's »young« image still showed the puppy): mode of the
     * »looks older« check of a life-stage reference image — `shadow` (default: verdict recorded on
     * the pet_media row, the image is always used, never a retry), `enforce` (≤ max_still_retries
     * stage edits with the next prompt variant, then the last image is kept + one admin alert) or `off`.
     */
    public function qualityStageMode(bool $fresh = false): string
    {
        $mode = $this->qualityCheckValue($fresh)['stage_mode'] ?? null;

        return in_array($mode, self::QUALITY_CHECK_MODES, true) ? $mode : self::qualityStageDefault();
    }

    /** The stage image mode "no key" stands for (env AI_QUALITY_STAGE_MODE, default shadow). */
    public static function qualityStageDefault(): string
    {
        $mode = (string) config('media.quality_check.stage_mode', self::QUALITY_SHADOW);

        return in_array($mode, self::QUALITY_CHECK_MODES, true) ? $mode : self::QUALITY_SHADOW;
    }

    /**
     * QA #736 M3: the CLIP check makes its paid AI vision call (default on — shadow calibration).
     * Off → clips are judged by the free technical check alone (»not AI-checked«); stills unaffected.
     */
    public function qualityClipAi(bool $fresh = false): bool
    {
        $value = $this->qualityCheckValue($fresh)['clip_ai'] ?? null;

        return is_bool($value) ? $value : self::qualityClipAiDefault();
    }

    /** `clip_ai` "no key" (env AI_QUALITY_CLIP_AI, default true). */
    public static function qualityClipAiDefault(): bool
    {
        return (bool) config('media.quality_check.clip_ai', true);
    }

    /**
     * David 2026-12-24: the most the clip mode `serious` may spend on automatic regenerations per
     * budget day (USD, estimated; 0 = never regenerate). No key → env AI_QUALITY_SERIOUS_DAILY_USD.
     */
    public function qualitySeriousDailyUsd(bool $fresh = false): float
    {
        $value = $this->qualityCheckValue($fresh)['serious_daily_usd'] ?? null;

        return is_numeric($value) ? max(0.0, (float) $value) : self::qualitySeriousDailyDefault();
    }

    public static function qualitySeriousDailyDefault(): float
    {
        return max(0.0, (float) config('media.quality_check.serious_daily_usd', 5.0));
    }

    /** The mode "no row" stands for (env AI_QUALITY_CHECK_MODE, default shadow). */
    public static function qualityCheckDefault(): string
    {
        $mode = (string) config('media.quality_check.mode', self::QUALITY_SHADOW);

        return in_array($mode, self::QUALITY_CLIP_MODES, true) ? $mode : self::QUALITY_SHADOW;
    }

    /** Equal settings values, ignoring the key order of (nested) arrays. */
    private static function sameValue(mixed $a, mixed $b): bool
    {
        $norm = function (mixed $v) use (&$norm): mixed {
            if (! is_array($v)) {
                return $v;
            }
            if (! array_is_list($v)) {
                ksort($v);
            }

            return array_map($norm, $v);
        };

        return $norm($a) === $norm($b);
    }

    public static function cacheKey(string $key): string
    {
        return 'app_settings:'.$key;
    }
}
