<?php

namespace App\Filament\Pages;

use App\Enums\AppFeature;
use App\Enums\CatsAvailability;
use App\Enums\ChaptersMode;
use App\Enums\FeatureMode;
use App\Enums\RealPetMode;
use App\Enums\UserRole;
use App\Enums\ValidationSignalsMode;
use App\Models\AppSettingChange;
use App\Models\User;
use App\Services\AppSettingsService;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use InvalidArgumentException;

/**
 * Feature switches (M5-R06-09, David 2026-10-10, superadmin
 * only): who may create a NEW cat — off / test families (parents picked by
 * e-mail) / everyone. Stored in app_settings via AppSettingsService
 * (cached ≤ 60 s, busted on save, every change audited in
 * app_setting_changes + the log). Existing cats keep working in every mode.
 * Also: unique vs shared AI media (M5-R21), state media on / off (M5-T08b) and
 * school & game phase clips on / off (M5-T09 / T10 QA M2) and the automatic clip
 * quality check on / off (David 2026-10-23) and app error reports on / off (M5-05,
 * QA #375 B1 — default off until the privacy policy and store labels cover them) and
 * stored video compression on / off (David 2026-10-30, `media:compress`, default off) and
 * frugal clips on / off (David 2026-10-30, AI cost — default off).
 *
 * @property Form $form
 */
class FeatureSwitches extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?string $slug = 'feature-switches';

    protected static string $view = 'filament.pages.feature-switches';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.configuration');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.features.navigation');
    }

    public function getTitle(): string
    {
        return __('admin.features.title');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperadmin();
    }

    public function mount(AppSettingsService $settings): void
    {
        $this->authorizeAccess();
        $stored = $settings->storedCats();
        $this->form->fill([
            'cats_mode' => $stored['mode']->value,
            'cats_test_parent_ids' => array_map('strval', $stored['test_parent_ids']),
            'unique_pet_media' => $settings->uniquePetMedia(),
            'state_media' => $settings->stateMedia(),
            'phase_clips' => $settings->phaseClips(),
            'frugal_clips' => $settings->frugalClips(),
            'quality_check' => $settings->qualityCheckMode(),
            'quality_stills' => $settings->qualityStillsMode(),
            'quality_pet_stills' => $settings->qualityPetStillsMode(),
            'quality_stage' => $settings->qualityStageMode(),
            'quality_clip_ai' => $settings->qualityClipAi(),
            'quality_serious_daily_usd' => $settings->qualitySeriousDailyUsd(),
            'app_error_reports' => $settings->appErrorReports(),
            'video_compression' => $settings->videoCompression(fresh: true),
            'gift_vouchers' => $settings->giftVouchers(fresh: true),
            'promise_kit' => $settings->promiseKit(fresh: true),
            'partner_inquiries' => $settings->partnerInquiries(fresh: true),
            'validation_signals_mode' => $settings->storedValidationSignals(fresh: true)['mode']->value,
            'validation_signals_test_parent_ids' => array_map('strval', $settings->storedValidationSignals(fresh: true)['test_parent_ids']),
            'chapters_mode' => $settings->storedChapters(fresh: true)['mode']->value,
            'chapters_test_parent_ids' => array_map('strval', $settings->storedChapters(fresh: true)['test_parent_ids']),
            'chapter_three_mode' => $settings->storedChapterThree(fresh: true)['mode']->value,
            'chapter_three_test_parent_ids' => array_map('strval', $settings->storedChapterThree(fresh: true)['test_parent_ids']),
            'chapter_three_goodbye' => $settings->storedChapterThree(fresh: true)['goodbye'],
            'real_pet_mode' => $settings->storedRealPet(fresh: true)['mode']->value,
            'real_pet_test_parent_ids' => array_map('strval', $settings->storedRealPet(fresh: true)['test_parent_ids']),
            'real_pet_subscription_required' => $settings->storedRealPet(fresh: true)['subscription_required'],
            'app_features' => array_map(fn (FeatureMode $m): string => $m->value, $settings->storedAppFeatures(fresh: true)['modes']),
            'app_features_test_parent_ids' => array_map('strval', $settings->storedAppFeatures(fresh: true)['test_parent_ids']),
        ]);
    }

    public function form(Form $form): Form
    {
        $settings = app(AppSettingsService::class);

        return $form
            ->statePath('data')
            ->schema([
                Section::make(__('admin.features.cats_section'))
                    ->description(__('admin.features.cats_description'))
                    ->schema([
                        Placeholder::make('cats_env_override')
                            ->hiddenLabel()
                            ->visible(fn (): bool => $settings->catsForcedByEnv())
                            ->content(new HtmlString(__('admin.features.env_override'))),
                        Radio::make('cats_mode')
                            ->label(__('admin.features.cats_mode'))
                            ->options(collect(CatsAvailability::cases())->mapWithKeys(fn (CatsAvailability $m): array => [$m->value => $m->label()])->all())
                            ->in(array_map(fn (CatsAvailability $m): string => $m->value, CatsAvailability::cases()))
                            ->required()
                            ->live(),
                        Select::make('cats_test_parent_ids')
                            ->label(__('admin.features.test_parents'))
                            ->multiple()
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => self::parentsMatching($search))
                            ->getOptionLabelsUsing(fn (array $values): array => self::parentLabels($values))
                            ->required(fn (Get $get): bool => $get('cats_mode') === CatsAvailability::TestFamilies->value)
                            ->helperText(__('admin.features.test_parents_help')),
                        Placeholder::make('cats_help')
                            ->hiddenLabel()
                            ->content(new HtmlString(__('admin.features.help'))),
                    ]),
                // VALIDATION_PLAN §4 (David 2026-11-22): test the validation signals in production
                // behind this switch, default off; »Vsi« only after the privacy policy is updated.
                Section::make(__('admin.features.validation_signals_section'))
                    ->description(__('admin.features.validation_signals_description'))
                    ->schema([
                        Radio::make('validation_signals_mode')
                            ->label(__('admin.features.validation_signals_mode'))
                            ->options(collect(ValidationSignalsMode::cases())->mapWithKeys(fn (ValidationSignalsMode $m): array => [$m->value => $m->label()])->all())
                            ->in(array_map(fn (ValidationSignalsMode $m): string => $m->value, ValidationSignalsMode::cases()))
                            ->required()
                            ->live(),
                        Select::make('validation_signals_test_parent_ids')
                            ->label(__('admin.features.test_parents'))
                            ->multiple()
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => self::parentsMatching($search))
                            ->getOptionLabelsUsing(fn (array $values): array => self::parentLabels($values))
                            ->required(fn (Get $get): bool => $get('validation_signals_mode') === ValidationSignalsMode::TestFamilies->value)
                            ->helperText(__('admin.features.test_parents_help')),
                        Placeholder::make('validation_signals_help')
                            ->hiddenLabel()
                            ->content(new HtmlString(__('admin.features.validation_signals_help'))),
                    ]),
                // CHAPTERS_SPEC (David 2026-12-05): chapter 2 »Najstnik« — offer + start, default off.
                Section::make(__('admin.features.chapters_section'))
                    ->description(__('admin.features.chapters_description'))
                    ->schema([
                        Radio::make('chapters_mode')
                            ->label(__('admin.features.chapters_mode'))
                            ->options(collect(ChaptersMode::cases())->mapWithKeys(fn (ChaptersMode $m): array => [$m->value => $m->label()])->all())
                            ->in(array_map(fn (ChaptersMode $m): string => $m->value, ChaptersMode::cases()))
                            ->required()
                            ->live(),
                        Select::make('chapters_test_parent_ids')
                            ->label(__('admin.features.test_parents'))
                            ->multiple()
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => self::parentsMatching($search))
                            ->getOptionLabelsUsing(fn (array $values): array => self::parentLabels($values))
                            ->required(fn (Get $get): bool => $get('chapters_mode') === ChaptersMode::TestFamilies->value)
                            ->helperText(__('admin.features.test_parents_help')),
                        Placeholder::make('chapters_help')
                            ->hiddenLabel()
                            ->content(new HtmlString(__('admin.features.chapters_help'))),
                    ]),
                // M6-C07 (CHAPTERS_SPEC §4): chapter 3 »Starost« — offer + start, its own switch (expert
                // review §7 first), default off; `goodbye` = the ending »Slovo« may be picked.
                Section::make(__('admin.features.chapter_three_section'))
                    ->description(__('admin.features.chapter_three_description'))
                    ->schema([
                        Radio::make('chapter_three_mode')
                            ->label(__('admin.features.chapter_three_mode'))
                            ->options(collect(ChaptersMode::cases())->mapWithKeys(fn (ChaptersMode $m): array => [$m->value => $m->label()])->all())
                            ->in(array_map(fn (ChaptersMode $m): string => $m->value, ChaptersMode::cases()))
                            ->required()
                            ->live(),
                        Select::make('chapter_three_test_parent_ids')
                            ->label(__('admin.features.test_parents'))
                            ->multiple()
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => self::parentsMatching($search))
                            ->getOptionLabelsUsing(fn (array $values): array => self::parentLabels($values))
                            ->required(fn (Get $get): bool => $get('chapter_three_mode') === ChaptersMode::TestFamilies->value)
                            ->helperText(__('admin.features.test_parents_help')),
                        Toggle::make('chapter_three_goodbye')
                            ->label(__('admin.features.chapter_three_goodbye'))
                            ->helperText(__('admin.features.chapter_three_goodbye_help')),
                        Placeholder::make('chapter_three_help')
                            ->hiddenLabel()
                            ->content(new HtmlString(__('admin.features.chapter_three_help'))),
                    ]),
                // M6-P (PHASE2_SPEC §6): »Moj pravi ljubljenček« — the real-pet area, default off.
                Section::make(__('admin.features.real_pet_section'))
                    ->description(__('admin.features.real_pet_description'))
                    ->schema([
                        Radio::make('real_pet_mode')
                            ->label(__('admin.features.real_pet_mode'))
                            ->options(collect(RealPetMode::cases())->mapWithKeys(fn (RealPetMode $m): array => [$m->value => $m->label()])->all())
                            ->in(array_map(fn (RealPetMode $m): string => $m->value, RealPetMode::cases()))
                            ->required()
                            ->live(),
                        Select::make('real_pet_test_parent_ids')
                            ->label(__('admin.features.test_parents'))
                            ->multiple()
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => self::parentsMatching($search))
                            ->getOptionLabelsUsing(fn (array $values): array => self::parentLabels($values))
                            ->required(fn (Get $get): bool => $get('real_pet_mode') === RealPetMode::TestFamilies->value)
                            ->helperText(__('admin.features.test_parents_help')),
                        // M6-P05: the subscription gate — off = free preview for everyone who sees the area.
                        Toggle::make('real_pet_subscription_required')
                            ->label(__('admin.features.real_pet_subscription_required'))
                            ->helperText(__('admin.features.real_pet_subscription_help')),
                        Placeholder::make('real_pet_help')
                            ->hiddenLabel()
                            ->content(new HtmlString(__('admin.features.real_pet_help'))),
                    ]),
                // M6-N: small app features — one mode each, shared test families, default off.
                Section::make(__('admin.features.app_features_section'))
                    ->description(__('admin.features.app_features_description'))
                    ->schema([
                        ...array_map(fn (AppFeature $feature): Radio => Radio::make('app_features.'.$feature->value)
                            ->label($feature->label())
                            ->helperText($feature->description())
                            ->options(collect(FeatureMode::cases())->mapWithKeys(fn (FeatureMode $m): array => [$m->value => $m->label()])->all())
                            ->in(array_map(fn (FeatureMode $m): string => $m->value, FeatureMode::cases()))
                            ->inline()
                            ->required()
                            ->live(), AppFeature::cases()),
                        Select::make('app_features_test_parent_ids')
                            ->label(__('admin.features.test_parents'))
                            ->multiple()
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => self::parentsMatching($search))
                            ->getOptionLabelsUsing(fn (array $values): array => self::parentLabels($values))
                            ->required(fn (Get $get): bool => in_array(FeatureMode::TestFamilies->value, (array) $get('app_features'), true))
                            ->helperText(__('admin.features.test_parents_help')),
                    ]),
                // M5-R21 (David 2026-10-14): unique vs shared AI media of paid breeds.
                Section::make(__('admin.features.media_section'))
                    ->description(__('admin.features.media_description'))
                    ->schema([
                        Toggle::make('unique_pet_media')
                            ->label(__('admin.features.unique_media'))
                            ->default(false),
                    ]),
                // M5-T08b (David 2026-10-21): state key images, loops and transitions.
                Section::make(__('admin.features.state_media_section'))
                    ->description(__('admin.features.state_media_description'))
                    ->schema([
                        Toggle::make('state_media')
                            ->label(__('admin.features.state_media'))
                            ->default(true),
                    ]),
                // M5-T09 / T10 (QA M2, David 2026-10-21): school & game phase clips.
                Section::make(__('admin.features.phase_clips_section'))
                    ->description(__('admin.features.phase_clips_description'))
                    ->schema([
                        Toggle::make('phase_clips')
                            ->label(__('admin.features.phase_clips'))
                            ->default(true),
                    ]),
                // David 2026-10-30: three AI-cost savings for NEW dog media (default off).
                Section::make(__('admin.features.frugal_clips_section'))
                    ->description(__('admin.features.frugal_clips_description'))
                    ->schema([
                        Toggle::make('frugal_clips')
                            ->label(__('admin.features.frugal_clips'))
                            ->default(false),
                    ]),
                // David 2026-10-23: automatic technical + AI vision check of every new clip.
                Section::make(__('admin.features.quality_check_section'))
                    ->description(__('admin.features.quality_check_description'))
                    ->schema([
                        // QA #363 M1: off / shadow (default until calibrated) / enforce.
                        Radio::make('quality_check')
                            ->label(__('admin.features.quality_check'))
                            ->options([
                                AppSettingsService::QUALITY_OFF => __('admin.features.quality_check_off'),
                                AppSettingsService::QUALITY_SHADOW => __('admin.features.quality_check_shadow'),
                                AppSettingsService::QUALITY_SERIOUS => __('admin.features.quality_check_serious'),
                                AppSettingsService::QUALITY_ENFORCE => __('admin.features.quality_check_enforce'),
                            ])
                            ->in(AppSettingsService::QUALITY_CLIP_MODES)
                            ->required(),
                        // David 2026-12-24: the daily cap of the automatic regenerations of mode »serious«.
                        TextInput::make('quality_serious_daily_usd')
                            ->label(__('admin.features.quality_serious_daily_usd'))
                            ->helperText(__('admin.features.quality_serious_daily_usd_help'))
                            ->numeric()->minValue(0)->maxValue(100)->prefix('$')
                            ->required(),
                        // QA #736 M3: the clip check's paid AI call (default on — shadow calibration).
                        Toggle::make('quality_clip_ai')
                            ->label(__('admin.features.quality_clip_ai'))
                            ->helperText(__('admin.features.quality_clip_ai_help'))
                            ->default(true),
                        // David 2026-11-04: the AI check of ITEM stills before a video is made (default enforce).
                        Radio::make('quality_stills')
                            ->label(__('admin.features.quality_stills'))
                            ->helperText(__('admin.features.quality_stills_help'))
                            ->options([
                                AppSettingsService::QUALITY_OFF => __('admin.features.quality_check_off'),
                                AppSettingsService::QUALITY_SHADOW => __('admin.features.quality_check_shadow'),
                                AppSettingsService::QUALITY_ENFORCE => __('admin.features.quality_check_enforce'),
                            ])
                            ->in(AppSettingsService::QUALITY_CHECK_MODES)
                            ->required(),
                        // QA #736 M2: the same check of PET / look key + pose images — default shadow until calibrated.
                        Radio::make('quality_pet_stills')
                            ->label(__('admin.features.quality_pet_stills'))
                            ->helperText(__('admin.features.quality_pet_stills_help'))
                            ->options([
                                AppSettingsService::QUALITY_OFF => __('admin.features.quality_check_off'),
                                AppSettingsService::QUALITY_SHADOW => __('admin.features.quality_check_shadow'),
                                AppSettingsService::QUALITY_ENFORCE => __('admin.features.quality_check_enforce'),
                            ])
                            ->in(AppSettingsService::QUALITY_CHECK_MODES)
                            ->required(),
                        // David 2026-11-28: the »looks older« check of life-stage images — default shadow until calibrated.
                        Radio::make('quality_stage')
                            ->label(__('admin.features.quality_stage'))
                            ->helperText(__('admin.features.quality_stage_help'))
                            ->options([
                                AppSettingsService::QUALITY_OFF => __('admin.features.quality_check_off'),
                                AppSettingsService::QUALITY_SHADOW => __('admin.features.quality_check_shadow'),
                                AppSettingsService::QUALITY_ENFORCE => __('admin.features.quality_check_enforce'),
                            ])
                            ->in(AppSettingsService::QUALITY_CHECK_MODES)
                            ->required(),
                    ]),
                // M5-05 (QA #375 B1): app crash / render-error reports, default off.
                Section::make(__('admin.features.app_error_reports_section'))
                    ->description(__('admin.features.app_error_reports_description'))
                    ->schema([
                        Toggle::make('app_error_reports')
                            ->label(__('admin.features.app_error_reports'))
                            ->default(false),
                    ]),
                // David 2026-10-30: re-encode stored AI videos once to save disk (media:compress), default off.
                Section::make(__('admin.features.video_compression_section'))
                    ->description(__('admin.features.video_compression_description'))
                    ->schema([
                        Toggle::make('video_compression')
                            ->label(__('admin.features.video_compression'))
                            ->default(false),
                    ]),
                // M6-S01 / M6-S09: website shop — gift voucher sales + redemption and the
                // promise kit, default off (Stripe webhooks run either way).
                Section::make(__('admin.features.gift_vouchers_section'))
                    ->description(__('admin.features.gift_vouchers_description'))
                    ->schema([
                        Toggle::make('gift_vouchers')
                            ->label(__('admin.features.gift_vouchers'))
                            ->helperText(__('admin.features.gift_vouchers_help'))
                            ->default(false),
                        Toggle::make('promise_kit')
                            ->label(__('admin.features.promise_kit'))
                            ->helperText(__('admin.features.promise_kit_help'))
                            ->default(false),
                    ]),
                // M6-S03: the partner inquiry form of petprep.si, default ON.
                Section::make(__('admin.features.partner_inquiries_section'))
                    ->description(__('admin.features.partner_inquiries_description'))
                    ->schema([
                        Toggle::make('partner_inquiries')
                            ->label(__('admin.features.partner_inquiries'))
                            ->default(true),
                    ]),
            ]);
    }

    public function save(AppSettingsService $settings): void
    {
        $this->authorizeAccess();
        $data = $this->form->getState();
        $mode = CatsAvailability::from((string) $data['cats_mode']);
        /** @var list<int|string> $ids */
        $ids = array_values($data['cats_test_parent_ids'] ?? []);

        $stored = $settings->storedCats();
        $storedIds = $stored['test_parent_ids'];
        $newIds = array_values(array_unique(array_map('intval', $ids)));
        sort($newIds);
        $unique = (bool) ($data['unique_pet_media'] ?? false);
        $stateMedia = (bool) ($data['state_media'] ?? AppSettingsService::stateMediaDefault());
        $phaseClips = (bool) ($data['phase_clips'] ?? AppSettingsService::phaseClipsDefault());
        $frugalClips = (bool) ($data['frugal_clips'] ?? AppSettingsService::frugalClipsDefault());
        $qualityCheck = (string) ($data['quality_check'] ?? AppSettingsService::qualityCheckDefault());
        $qualityStills = (string) ($data['quality_stills'] ?? AppSettingsService::qualityStillsDefault());
        $qualityPetStills = (string) ($data['quality_pet_stills'] ?? AppSettingsService::qualityPetStillsDefault());
        $qualityClipAi = (bool) ($data['quality_clip_ai'] ?? AppSettingsService::qualityClipAiDefault());
        $qualitySeriousUsd = round((float) ($data['quality_serious_daily_usd'] ?? AppSettingsService::qualitySeriousDailyDefault()), 2);
        $qualityStage = (string) ($data['quality_stage'] ?? AppSettingsService::qualityStageDefault());
        $appErrors = (bool) ($data['app_error_reports'] ?? false);
        $compression = (bool) ($data['video_compression'] ?? false);
        $giftVouchers = (bool) ($data['gift_vouchers'] ?? false);
        $promiseKit = (bool) ($data['promise_kit'] ?? false);
        $partnerInquiries = (bool) ($data['partner_inquiries'] ?? true);
        $signalsMode = ValidationSignalsMode::tryFrom((string) ($data['validation_signals_mode'] ?? '')) ?? ValidationSignalsMode::Off;
        /** @var list<int|string> $signalsIds */
        $signalsIds = array_values($data['validation_signals_test_parent_ids'] ?? []);
        $newSignalsIds = array_values(array_unique(array_map('intval', $signalsIds)));
        sort($newSignalsIds);
        $storedSignals = $settings->storedValidationSignals(fresh: true);
        $chaptersMode = ChaptersMode::tryFrom((string) ($data['chapters_mode'] ?? '')) ?? ChaptersMode::Off;
        /** @var list<int|string> $chaptersIds */
        $chaptersIds = array_values($data['chapters_test_parent_ids'] ?? []);
        $newChaptersIds = array_values(array_unique(array_map('intval', $chaptersIds)));
        sort($newChaptersIds);
        $storedChapters = $settings->storedChapters(fresh: true);
        $chapterThreeMode = ChaptersMode::tryFrom((string) ($data['chapter_three_mode'] ?? '')) ?? ChaptersMode::Off;
        /** @var list<int|string> $chapterThreeIds */
        $chapterThreeIds = array_values($data['chapter_three_test_parent_ids'] ?? []);
        $newChapterThreeIds = array_values(array_unique(array_map('intval', $chapterThreeIds)));
        sort($newChapterThreeIds);
        $chapterThreeGoodbye = (bool) ($data['chapter_three_goodbye'] ?? false);
        $storedChapterThree = $settings->storedChapterThree(fresh: true);
        $realPetMode = RealPetMode::tryFrom((string) ($data['real_pet_mode'] ?? '')) ?? RealPetMode::Off;
        /** @var list<int|string> $realPetIds */
        $realPetIds = array_values($data['real_pet_test_parent_ids'] ?? []);
        $newRealPetIds = array_values(array_unique(array_map('intval', $realPetIds)));
        sort($newRealPetIds);
        $storedRealPet = $settings->storedRealPet(fresh: true);
        $realPetPaywall = (bool) ($data['real_pet_subscription_required'] ?? false);
        $featureModes = array_map(
            fn (AppFeature $f): FeatureMode => FeatureMode::tryFrom((string) ($data['app_features'][$f->value] ?? '')) ?? FeatureMode::Off,
            array_column(AppFeature::cases(), null, 'value'),
        );
        /** @var list<int|string> $featureIds */
        $featureIds = array_values($data['app_features_test_parent_ids'] ?? []);
        $newFeatureIds = array_values(array_unique(array_map('intval', $featureIds)));
        sort($newFeatureIds);

        try {
            // Each switch is written only when its own fields changed, so saving
            // one switch never adds an audit row (or a no-row default) for the other.
            if ($mode !== $stored['mode'] || $newIds !== $storedIds) {
                $settings->updateCats($this->admin(), $mode, $ids);
            }
            if ($unique !== $settings->uniquePetMedia()) {
                $settings->updateUniquePetMedia($this->admin(), $unique);
            }
            if ($stateMedia !== $settings->stateMedia()) {
                $settings->updateStateMedia($this->admin(), $stateMedia);
            }
            if ($phaseClips !== $settings->phaseClips()) {
                $settings->updatePhaseClips($this->admin(), $phaseClips);
            }
            if ($frugalClips !== $settings->frugalClips(fresh: true)) {
                $settings->updateFrugalClips($this->admin(), $frugalClips);
            }
            if ($qualityCheck !== $settings->qualityCheckMode(fresh: true) || $qualityStills !== $settings->qualityStillsMode(fresh: true)
                || $qualityPetStills !== $settings->qualityPetStillsMode(fresh: true) || $qualityClipAi !== $settings->qualityClipAi(fresh: true)
                || $qualityStage !== $settings->qualityStageMode(fresh: true) || $qualitySeriousUsd !== round($settings->qualitySeriousDailyUsd(fresh: true), 2)) {
                $settings->updateQualityCheck($this->admin(), $qualityCheck, $qualityStills, $qualityPetStills, $qualityClipAi, $qualityStage, $qualitySeriousUsd);
            }
            if ($appErrors !== $settings->appErrorReports(fresh: true)) {
                $settings->updateAppErrorReports($this->admin(), $appErrors);
            }
            if ($compression !== $settings->videoCompression(fresh: true)) {
                $settings->updateVideoCompression($this->admin(), $compression);
            }
            if ($giftVouchers !== $settings->giftVouchers(fresh: true)) {
                $settings->updateGiftVouchers($this->admin(), $giftVouchers);
            }
            if ($promiseKit !== $settings->promiseKit(fresh: true)) {
                $settings->updatePromiseKit($this->admin(), $promiseKit);
            }
            if ($partnerInquiries !== $settings->partnerInquiries(fresh: true)) {
                $settings->updatePartnerInquiries($this->admin(), $partnerInquiries);
            }
            if ($signalsMode !== $storedSignals['mode'] || $newSignalsIds !== $storedSignals['test_parent_ids']) {
                $settings->updateValidationSignals($this->admin(), $signalsMode, $signalsIds);
            }
            if ($chaptersMode !== $storedChapters['mode'] || $newChaptersIds !== $storedChapters['test_parent_ids']) {
                $settings->updateChapters($this->admin(), $chaptersMode, $chaptersIds);
            }
            if ($chapterThreeMode !== $storedChapterThree['mode'] || $newChapterThreeIds !== $storedChapterThree['test_parent_ids'] || $chapterThreeGoodbye !== $storedChapterThree['goodbye']) {
                $settings->updateChapterThree($this->admin(), $chapterThreeMode, $chapterThreeIds, $chapterThreeGoodbye);
            }
            if ($realPetMode !== $storedRealPet['mode'] || $newRealPetIds !== $storedRealPet['test_parent_ids']
                || $realPetPaywall !== $storedRealPet['subscription_required']) {
                $settings->updateRealPet($this->admin(), $realPetMode, $realPetIds, $realPetPaywall);
            }
            if ($settings->storedAppFeatures(fresh: true) !== ['modes' => $featureModes, 'test_parent_ids' => $newFeatureIds]) {
                $settings->updateAppFeatures($this->admin(), $featureModes, $featureIds);
            }
        } catch (InvalidArgumentException $e) {
            Notification::make()->title(__('admin.features.not_saved'))->body($e->getMessage())->danger()->send();

            return;
        }

        $media = $settings->uniquePetMedia() ? __('admin.features.unique_media_on') : __('admin.features.unique_media_off');
        $states = $settings->stateMedia() ? __('admin.features.state_media_on') : __('admin.features.state_media_off');
        $phases = $settings->phaseClips() ? __('admin.features.state_media_on') : __('admin.features.state_media_off');
        Notification::make()->title(__('admin.features.saved'))->body(__('admin.features.saved_body_media', ['mode' => $mode->label(), 'media' => $media])
            .' · '.__('admin.features.saved_body_state_media', ['state' => $states])
            .' · '.__('admin.features.saved_body_phase_clips', ['state' => $phases])
            .' · '.__('admin.features.saved_body_frugal_clips', ['state' => $settings->frugalClips(fresh: true) ? __('admin.features.state_media_on') : __('admin.features.state_media_off')])
            .' · '.__('admin.features.saved_body_quality_check', ['state' => __('admin.features.quality_check_'.$settings->qualityCheckMode())])
            .' · '.__('admin.features.saved_body_quality_stills', ['state' => __('admin.features.quality_check_'.$settings->qualityStillsMode())])
            .' · '.__('admin.features.saved_body_quality_pet_stills', ['state' => __('admin.features.quality_check_'.$settings->qualityPetStillsMode())])
            .' · '.__('admin.features.saved_body_quality_stage', ['state' => __('admin.features.quality_check_'.$settings->qualityStageMode())])
            .' · '.__('admin.features.saved_body_quality_clip_ai', ['state' => $settings->qualityClipAi() ? __('admin.features.state_media_on') : __('admin.features.state_media_off')])
            .' · '.__('admin.features.saved_body_app_error_reports', ['state' => $settings->appErrorReports(fresh: true) ? __('admin.features.state_media_on') : __('admin.features.state_media_off')])
            .' · '.__('admin.features.saved_body_video_compression', ['state' => $settings->videoCompression(fresh: true) ? __('admin.features.state_media_on') : __('admin.features.state_media_off')])
            .' · '.__('admin.features.saved_body_partner_inquiries', ['state' => $settings->partnerInquiries(fresh: true) ? __('admin.features.state_media_on') : __('admin.features.state_media_off')])
            .' · '.__('admin.features.saved_body_validation_signals', ['mode' => $settings->storedValidationSignals(fresh: true)['mode']->label()])
            .' · '.__('admin.features.saved_body_chapters', ['mode' => $settings->storedChapters(fresh: true)['mode']->label()])
            .' · '.__('admin.features.saved_body_chapter_three', ['mode' => $settings->storedChapterThree(fresh: true)['mode']->label()])
            .' · '.__('admin.features.saved_body_real_pet', ['mode' => $settings->storedRealPet(fresh: true)['mode']->label()])
            .collect($settings->storedAppFeatures(fresh: true)['modes'])->map(fn (FeatureMode $m, string $f): string => ' · '.AppFeature::from($f)->label().': '.$m->label())->implode(''))->success()->send();
    }

    /**
     * @return Collection<int, AppSettingChange>
     */
    public function getChanges(): Collection
    {
        return AppSettingChange::with('user:id,name,email')
            ->whereIn('key', [AppSettingsService::CATS_KEY, AppSettingsService::UNIQUE_MEDIA_KEY, AppSettingsService::STATE_MEDIA_KEY, AppSettingsService::PHASE_CLIPS_KEY, AppSettingsService::FRUGAL_CLIPS_KEY, AppSettingsService::QUALITY_CHECK_KEY, AppSettingsService::APP_ERROR_REPORTS_KEY, AppSettingsService::VIDEO_COMPRESSION_KEY, AppSettingsService::GIFT_VOUCHERS_KEY, AppSettingsService::PROMISE_KIT_KEY, AppSettingsService::PARTNER_INQUIRIES_KEY, AppSettingsService::VALIDATION_SIGNALS_KEY, AppSettingsService::CHAPTERS_KEY, AppSettingsService::CHAPTER_THREE_KEY, AppSettingsService::REAL_PET_KEY, AppSettingsService::APP_FEATURES_KEY])
            ->latest('id')->limit(20)->get();
    }

    /**
     * @return array<string, string>
     */
    public static function parentsMatching(string $search): array
    {
        $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower(trim($search))).'%';

        return User::where('role', UserRole::Parent->value)
            ->where(fn ($q) => $q->whereRaw('LOWER(email) LIKE ?', [$term])->orWhereRaw('LOWER(name) LIKE ?', [$term]))
            ->orderBy('email')
            ->limit(20)
            ->get(['id', 'name', 'email'])
            ->mapWithKeys(fn (User $u): array => [(string) $u->id => self::label($u)])
            ->all();
    }

    /**
     * @param  array<int|string>  $values
     * @return array<string, string>
     */
    public static function parentLabels(array $values): array
    {
        return User::whereIn('id', array_map('intval', $values))
            ->get(['id', 'name', 'email'])
            ->mapWithKeys(fn (User $u): array => [(string) $u->id => self::label($u)])
            ->all();
    }

    private static function label(User $user): string
    {
        return "{$user->email} ({$user->name}, #{$user->id})";
    }

    private function authorizeAccess(): void
    {
        if (! static::canAccess()) {
            throw new AuthorizationException;
        }
    }

    private function admin(): User
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            throw new AuthorizationException;
        }

        return $user;
    }
}
