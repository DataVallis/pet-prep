<?php

namespace App\Filament\Resources;

use App\Enums\BreedType;
use App\Enums\PetPlan;
use App\Enums\PetStateEnum;
use App\Enums\Species;
use App\Filament\Resources\PetResource\Pages;
use App\Filament\Resources\PetResource\RelationManagers;
use App\Filament\Support\AdminLinks;
use App\Models\Family;
use App\Models\Pet;
use App\Services\ChallengeCreditService;
use App\Services\Media\ReferenceImageRetryService;
use App\Services\PetNameService;
use App\Services\SpeciesAvailability;
use App\Services\TestScoreService;
use App\Support\FamilyLocation;
use DomainException;
use Filament\Actions\Action as PageAction;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\HtmlString;

class PetResource extends Resource
{
    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.management');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.navigation.pets_label');
    }

    public static function getModelLabel(): string
    {
        return __('admin.navigation.pet_model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.navigation.pets_label');
    }

    protected static ?string $model = Pet::class;

    /**
     * Metric field: shows the displayed integer and is only saved when the
     * admin actually changed that integer, so saving other fields never
     * overwrites the precise stored value with a rounded one.
     */
    public static function metricInput(string $metric, string $label): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make($metric)
            ->label($label)
            ->numeric()
            ->formatStateUsing(fn ($state): ?int => $state === null ? null : Pet::displayValue($state))
            ->dehydrated(fn (?Pet $record, $state): bool => $record === null
                || $state === null
                || (float) $state !== (float) $record->displayMetric($metric))
            ->minValue(0)
            ->maxValue(100)
            ->required();
    }

    /**
     * Metric column: displayed integer, colour thresholds on the displayed value.
     */
    public static function metricColumn(string $metric, string $label): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make($metric)
            ->label($label)
            ->formatStateUsing(fn ($state): int => Pet::displayValue($state))
            ->color(fn (Pet $record): string => match (true) {
                $record->displayMetric($metric) <= 25 => 'danger',
                $record->displayMetric($metric) <= 50 => 'warning',
                default => 'success',
            })
            ->sortable();
    }

    /** M5-12: test Care Score for a pet of an internal / test family (TestScoreService). Empty = off. */
    public static function configureTestScoreAction(Tables\Actions\Action|PageAction $action): Tables\Actions\Action|PageAction
    {
        return $action
            ->label(__('admin.test_score.action'))
            ->icon('heroicon-o-beaker')
            ->color('warning')
            ->modalHeading(__('admin.test_score.action'))
            ->modalDescription(__('admin.test_score.help'))
            ->fillForm(fn (Pet $record): array => ['floor' => $record->test_score_floor ?? 75])
            ->form([
                Forms\Components\TextInput::make('floor')
                    ->label(__('admin.test_score.field'))
                    ->helperText(__('admin.test_score.field_help'))
                    ->integer()->minValue(1)->maxValue(100),
            ])
            ->authorize(fn (): bool => auth()->user()?->is_superadmin === true)
            ->visible(fn (Pet $record): bool => $record->test_score_floor !== null || $record->family?->is_internal === true)
            ->action(function (Pet $record, array $data): void {
                $service = app(TestScoreService::class);
                $floor = $data['floor'] ?? null;
                if ($floor === null || $floor === '') {
                    $service->clear($record);
                    Notification::make()->title(__('admin.test_score.cleared'))->success()->send();

                    return;
                }
                try {
                    $service->set($record, (int) $floor);
                } catch (DomainException) {
                    Notification::make()->title(__('admin.test_score.internal_only'))->danger()->send();

                    return;
                }
                Notification::make()->title(__('admin.test_score.saved', ['score' => (int) $floor]))->success()->send();
            });
    }

    /**
     * "Clear name" (M5-R08, David 2026-10-09): the name is set only by a
     * parent (PATCH /api/parent/pets/{pet}/name) and is read-only here; an
     * admin can only remove an inappropriate one. Goes through
     * PetNameService::rename() — row lock + one `pet_renamed` PetUpdated after
     * commit, exactly like a parent clearing it. Superadmin only (the panel is
     * superadmin-only too; hidden actions cannot be called). One log line with
     * the admin id and pet id — never the old name.
     */
    public static function configureClearNameAction(Tables\Actions\Action|PageAction $action): Tables\Actions\Action|PageAction
    {
        return $action
            ->label('Clear name')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Clear the pet\'s name?')
            ->modalDescription('Removes the name the parent gave this pet. The apps show the pet without a name until a parent sets a new one.')
            ->modalSubmitActionLabel('Clear name')
            ->authorize(fn (): bool => auth()->user()?->is_superadmin === true)
            ->visible(fn (Pet $record): bool => $record->name !== null)
            ->action(function (Pet $record, $livewire): void {
                $pet = app(PetNameService::class)->rename($record, null);
                $record->setRawAttributes($pet->getAttributes(), true);
                if (method_exists($livewire, 'refreshFormData')) {
                    $livewire->refreshFormData(['name']); // EditPet: show the cleared field
                }

                Log::info('Admin cleared a pet name', [
                    'event' => 'admin_pet_name_cleared',
                    'pet_id' => $pet->id,
                    'admin_user_id' => auth()->id(),
                    'at' => now()->utc()->toIso8601String(),
                ]);

                Notification::make()->title('Name cleared')->success()->send();
            });
    }

    protected static ?string $navigationIcon = 'heroicon-o-heart';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Ownership')
                    ->schema([
                        // M5-R08: set by a parent in the app; read-only here (never
                        // saved by this form) — "Clear name" action removes it.
                        Forms\Components\TextInput::make('name')
                            ->label('Name (set by a parent)')
                            ->placeholder('—')
                            ->disabled()
                            ->dehydrated(false)
                            ->visibleOn('edit'),
                        // David 2026-12-07: family, its parents and the caretaker children as links.
                        Forms\Components\Placeholder::make('family_caretakers')
                            ->label('Family / caretakers')
                            ->content(fn (?Pet $record) => $record === null
                                ? 'Set by the owner\'s family'
                                : AdminLinks::chips(collect([$record->family])->filter()->concat($record->caretakers))),
                        Forms\Components\Placeholder::make('family_parents')
                            ->label(__('admin.families.parents'))
                            ->content(fn (?Pet $record) => AdminLinks::chips($record?->family?->parents ?? []))
                            ->visibleOn('edit'),
                        Forms\Components\Select::make('user_id')
                            ->label('Owner (primary caretaker)')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('breed_type')
                            ->label('Breed')
                            // M5-R06-01: an existing pet keeps its species (only breeds of
                            // that species); pets.species follows the breed (Pet::saving).
                            // New pet: cat breeds only while the cats switch is on for anyone (QA PR #91 m2, M5-R06-09).
                            ->options(fn (?Pet $record): array => collect(match (true) {
                                $record !== null => BreedType::forSpecies($record->speciesValue()),
                                app(SpeciesAvailability::class)->catsSwitchedOn() => BreedType::cases(),
                                default => BreedType::forSpecies(Species::Dog),
                            })
                                ->mapWithKeys(fn (BreedType $b): array => [$b->value => $b->name])->all())
                            // The server refuses a value outside the offered options.
                            ->in(fn (Forms\Components\Select $component): array => array_keys($component->getOptions()))
                            ->required(),
                        Forms\Components\Select::make('pet_state')
                            ->label('State')
                            // Only values pets.pet_state can hold — behaviour states
                            // (accident / chewing / scratching) are video slots only.
                            ->options(collect(PetStateEnum::petStates())->mapWithKeys(fn (PetStateEnum $s): array => [$s->value => $s->name])->all())
                            // The server refuses a value outside the offered options (QA M5-R06-07).
                            ->in(fn (Forms\Components\Select $component): array => array_keys($component->getOptions()))
                            ->required(),
                    ])
                    ->columns(3),

                // M5-R01: parent's choice at creation + age / stage (read-only; the
                // stage follows the age and the sourced breed_stage_params).
                Forms\Components\Section::make('Profile (origin, age, life stage)')
                    ->schema([
                        Forms\Components\Placeholder::make('origin_view')
                            ->label('Origin')
                            ->content(fn (?Pet $record): string => $record?->origin?->value ?? '—'),
                        Forms\Components\Placeholder::make('arrival_age_view')
                            ->label('Age at arrival (months)')
                            ->content(fn (?Pet $record): string => $record !== null ? (string) $record->arrival_age_months : '—'),
                        Forms\Components\Placeholder::make('age_view')
                            ->label('Age now (months)')
                            ->content(fn (?Pet $record): string => $record !== null ? (string) $record->ageMonths() : '—'),
                        Forms\Components\Placeholder::make('life_stage_view')
                            ->label('Life stage (last tick)')
                            ->content(fn (?Pet $record): string => $record?->life_stage?->value ?? '—'),
                    ])
                    ->columns(4)
                    ->visibleOn('edit'),

                Forms\Components\Section::make('Vital Levels')
                    ->schema([
                        self::metricInput('hunger_level', 'Hunger'),
                        self::metricInput('thirst_level', 'Thirst'),
                        self::metricInput('energy_level', 'Energy'),
                        self::metricInput('hygiene_level', 'Hygiene'),
                    ])
                    ->columns(4),

                Forms\Components\Section::make('Simulation State')
                    ->schema([
                        Forms\Components\Toggle::make('is_active')
                            ->label('Active')
                            // M6-C08: a finished story is final — the DB refuses to activate the pet again.
                            ->disabled(fn (?Pet $record): bool => $record?->isInMemories() ?? false)
                            ->helperText(fn (?Pet $record): ?string => $record?->isInMemories() ? __('admin.families.in_memories') : null),
                        Forms\Components\Toggle::make('is_game_over')
                            ->label('Game Over'),
                        Forms\Components\Select::make('escalation_level')
                            ->label('Escalation Level')
                            ->options([
                                0 => '0 - None',
                                1 => '1 - Warning',
                                2 => '2 - Critical',
                                3 => '3 - Terminal',
                            ])
                            ->required(),
                        Forms\Components\DateTimePicker::make('illness_until')
                            ->label('Illness Until')
                            ->nullable(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Pet DNA & Media')
                    ->schema([
                        // Read-only (PR #22 review): DNA v2 is nested JSON (traits, prompt…) that a
                        // KeyValue field would flatten / overwrite on save. Never edited here.
                        Forms\Components\Placeholder::make('pet_dna_view')
                            ->label('Pet DNA (read-only)')
                            ->content(fn (?Pet $record): HtmlString => new HtmlString(
                                '<pre style="white-space:pre-wrap;font-size:12px;max-height:24rem;overflow:auto">'
                                .e((string) json_encode($record?->pet_dna, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE))
                                .'</pre>'
                            ))
                            ->columnSpanFull(),
                        Forms\Components\Placeholder::make('media_error_view')
                            ->label('Media error')
                            ->content(fn (?Pet $record): string => $record?->media_error ?? '—'),
                        // Media files, status, cost and regeneration: "AI media" panel below (M4-05).
                    ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['family', 'caretakers']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Name')
                    ->placeholder('—')
                    ->searchable(),
                // Family model (M2-01) — David 2026-12-07: family + caretakers as links.
                Tables\Columns\TextColumn::make('family_id')
                    ->label(ucfirst(__('admin.families.model')))
                    ->state(fn (Pet $record): string => $record->family !== null ? AdminLinks::family($record->family) : '—')
                    ->html()
                    ->sortable(),
                Tables\Columns\TextColumn::make('caretakers_links')
                    ->label('Caretakers')
                    ->state(fn (Pet $record): string => AdminLinks::chips($record->caretakers)->toHtml())
                    ->html()
                    ->wrap(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Owner (primary)')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('location')
                    ->label(__('admin.families.location'))
                    ->state(fn (Pet $record): string => FamilyLocation::label($record->family?->timezone, withCity: false))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('species')
                    ->label('Species')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state instanceof Species ? $state->value : (string) $state)
                    ->sortable(),
                Tables\Columns\TextColumn::make('breed_type')
                    ->label('Breed')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('life_stage')
                    ->label('Stage')
                    ->badge()
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('origin')
                    ->label('Origin')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('pet_state')
                    ->label('State')
                    ->badge()
                    ->colors([
                        'gray' => PetStateEnum::Idle->value,
                        'info' => PetStateEnum::Sleeping->value,
                        'warning' => PetStateEnum::LowEnergy->value,
                        'warning' => PetStateEnum::Hungry->value,
                        'danger' => PetStateEnum::Sick->value,
                        'success' => PetStateEnum::Playing->value,
                    ])
                    ->sortable(),
                self::metricColumn('hunger_level', 'Hunger'),
                self::metricColumn('thirst_level', 'Thirst'),
                self::metricColumn('energy_level', 'Energy'),
                self::metricColumn('hygiene_level', 'Hygiene'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_game_over')
                    ->label('Game Over')
                    ->boolean()
                    ->sortable(),
                Tables\Columns\TextColumn::make('escalation_level')
                    ->label('Escalation')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('born_at')
                    ->label('Born At')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('media_status')
                    ->label('Media')
                    ->badge()
                    ->description(fn (Pet $record): ?string => $record->media_error)
                    ->color(fn (string $state): string => match ($state) {
                        'ready' => 'success',
                        'failed' => 'danger',
                        'pending' => 'warning',
                        default => 'gray',
                    })
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('country')
                    ->label(__('admin.families.country'))
                    ->options(fn (): array => FamilyResource::countryOptions())
                    ->query(fn ($query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereIn('family_id', Family::query()->whereIn('timezone', FamilyResource::timezonesOf((string) $data['value']))->select('id'))
                        : $query),
                Tables\Filters\SelectFilter::make('species')
                    ->label('Species')
                    ->options(collect(Species::cases())->mapWithKeys(fn (Species $s): array => [$s->value => ucfirst($s->value)])->all()),
                Tables\Filters\SelectFilter::make('breed_type')
                    ->label('Breed')
                    ->options(BreedType::class),
                Tables\Filters\SelectFilter::make('pet_state')
                    ->label('State')
                    ->options(collect(PetStateEnum::petStates())->mapWithKeys(fn (PetStateEnum $s): array => [$s->value => $s->name])->all()),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active'),
                Tables\Filters\TernaryFilter::make('is_game_over')
                    ->label('Game Over'),
                // QA #363 m7: pets with an AI clip that needs review (quality check) — own or of their shared look.
                Tables\Filters\Filter::make('media_needs_review')
                    ->label('AI clip needs review')
                    ->query(fn (Builder $query) => $query->whereHas('media', fn ($q) => $q->where(fn ($q) => $q
                        ->where(fn ($q) => $q->needingReview())
                        ->orWhereHas('lookMedia', fn ($q) => $q->needingReview())))),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                self::configureClearNameAction(Tables\Actions\Action::make('clearName')),
                self::configureTestScoreAction(Tables\Actions\Action::make('testScore')),
                // PR #22 review: re-queue a reference image that failed (budget, fal balance, errors).
                Tables\Actions\Action::make('retryMedia')
                    ->label('Retry image')
                    ->icon('heroicon-o-arrow-path')
                    ->requiresConfirmation()
                    ->modalDescription('Queues the reference image again. It still passes the AI budget check.')
                    ->visible(fn (Pet $record): bool => app(ReferenceImageRetryService::class)->canRetry($record))
                    ->action(function (Pet $record): void {
                        $queued = app(ReferenceImageRetryService::class)->retry($record);

                        Notification::make()
                            ->title($queued ? 'Reference image queued' : 'Cannot retry this pet')
                            ->status($queued ? 'success' : 'warning')
                            ->send();
                    }),
                // QA PR #67 B1c: unlock an unpaid challenge without a store purchase
                // (support / testers). Superadmin only; the pet's media tier stays basic (P6).
                Tables\Actions\Action::make('grantChallenge')
                    ->label('Unlock challenge (admin)')
                    ->icon('heroicon-o-lock-open')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription(fn (Pet $record): string => 'Marks this '.$record->speciesValue()->value.'\'s 12-week challenge as paid by an admin (no store purchase, no credit used). A payment lock is lifted.')
                    ->visible(fn (Pet $record): bool => auth()->user()?->is_superadmin === true
                        && $record->plan === PetPlan::Challenge
                        && $record->challenge_paid_at === null
                        && $record->is_active && ! $record->is_game_over)
                    ->action(function (Pet $record): void {
                        $granted = app(ChallengeCreditService::class)->grantByAdmin($record);

                        Notification::make()
                            ->title($granted ? 'Challenge unlocked' : 'Nothing to unlock for this '.$record->speciesValue()->value)
                            ->status($granted ? 'success' : 'warning')
                            ->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\MediaRelationManager::class,
            // M6-W01 »Želje« (read only).
            RelationManagers\WishesRelationManager::class,
            RelationManagers\ItemsRelationManager::class,
            // M6-W03: AI content of the items (superadmin; Regenerate / Generate missing).
            RelationManagers\ItemMediaRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPets::route('/'),
            'create' => Pages\CreatePet::route('/create'),
            'edit' => Pages\EditPet::route('/{record}/edit'),
        ];
    }
}
