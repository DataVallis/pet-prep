<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FamilyResource\Pages;
use App\Filament\Support\AdminLinks;
use App\Models\ActivityLog;
use App\Models\DevicePushToken;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Services\TestScoreService;
use App\Support\FamilyLocation;
use Filament\Infolists\Components\Grid;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

/**
 * Families at a glance (David 2026-12-07): one row per family with its
 * parents, children and pets as clickable chips, where in the world it is
 * (country from the family time zone — FamilyLocation, no IP), the app
 * language and when it was last active. The flag »Internal / test« keeps a
 * family out of the investor statistics.
 */
class FamilyResource extends Resource
{
    protected static ?string $model = Family::class;

    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static ?int $navigationSort = -2;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.management');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.families.label');
    }

    public static function getModelLabel(): string
    {
        return __('admin.families.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.families.label');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof Family
            ? __('admin.families.title', ['id' => $record->id]).' '.FamilyLocation::flag(FamilyLocation::countryCode($record->timezone))
            : '';
    }

    /**
     * Latest care action of any pet of the family and the app language of
     * the family's most recently seen phone, as sub-selects (one query).
     *
     * @param  Builder<Family>  $query
     * @return Builder<Family>
     */
    public static function withFacts(Builder $query): Builder
    {
        return $query
            ->select('families.*')
            ->addSelect([
                'last_activity_at' => ActivityLog::query()
                    ->selectRaw('max(activities_log.created_at)')
                    ->join('pets', 'pets.id', '=', 'activities_log.pet_id')
                    ->whereColumn('pets.family_id', 'families.id'),
                'app_locale' => DevicePushToken::query()
                    ->select('device_push_tokens.locale')
                    ->whereIn('device_push_tokens.user_id', FamilyMember::query()->select('user_id')->whereColumn('family_user.family_id', 'families.id'))
                    ->whereNotNull('device_push_tokens.locale')
                    ->orderByRaw('device_push_tokens.last_seen_at desc nulls last')
                    ->orderByDesc('device_push_tokens.id')
                    ->limit(1),
            ])
            ->with(['parents', 'children', 'pets' => fn ($q) => $q->orderBy('pets.id')]);
    }

    public static function getEloquentQuery(): Builder
    {
        return self::withFacts(parent::getEloquentQuery());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->paginated([25, 50, 100, 'all'])
            ->defaultPaginationPageOption(25)
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->sortable()
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('location')
                    ->label(__('admin.families.location'))
                    ->state(fn (Family $record): string => FamilyLocation::label($record->timezone))
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('timezone', $direction)),

                Tables\Columns\TextColumn::make('people')
                    ->label(__('admin.families.people'))
                    ->state(fn (Family $record): string => AdminLinks::chips($record->parents->concat($record->children))->toHtml())
                    ->html()
                    ->wrap()
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('users', fn (Builder $q) => $q
                        ->where('users.name', 'ilike', "%{$search}%")
                        ->orWhere('users.email', 'ilike', "%{$search}%"))),

                Tables\Columns\TextColumn::make('pets_chips')
                    ->label(__('admin.families.pets'))
                    ->state(fn (Family $record): string => AdminLinks::chips($record->pets)->toHtml())
                    ->html()
                    ->wrap()
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('pets', fn (Builder $q) => $q
                        ->where('pets.name', 'ilike', "%{$search}%"))),

                Tables\Columns\TextColumn::make('app_locale')
                    ->label(__('admin.families.language'))
                    ->formatStateUsing(fn (?string $state): string => $state !== null ? strtoupper(substr($state, 0, 2)) : '—')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('last_activity_at')
                    ->label(__('admin.families.last_activity'))
                    ->formatStateUsing(fn ($state): string => $state !== null ? Carbon::parse($state)->diffForHumans() : '—')
                    ->color(fn ($state): string => self::activityColor($state))
                    ->placeholder('—')
                    ->sortable(),

                Tables\Columns\IconColumn::make('internal')
                    ->label(__('admin.families.internal'))
                    ->state(fn (Family $record): bool => $record->is_internal || $record->parents->contains('is_superadmin', true))
                    ->boolean()
                    ->trueIcon('heroicon-o-beaker')
                    ->falseIcon('heroicon-o-minus')
                    ->trueColor('warning')
                    ->falseColor('gray'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('admin.families.created'))
                    ->date('j. n. Y')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('country')
                    ->label(__('admin.families.country'))
                    ->options(fn (): array => self::countryOptions())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereIn('families.timezone', self::timezonesOf((string) $data['value']))
                        : $query),
                Tables\Filters\TernaryFilter::make('counted')
                    ->label(__('admin.families.counted_filter'))
                    ->trueLabel(__('admin.families.counted_only'))
                    ->falseLabel(__('admin.families.internal_only'))
                    ->queries(
                        true: fn (Builder $q) => $q->counted(),
                        false: fn (Builder $q) => $q->whereNotIn('families.id', Family::query()->counted()->select('families.id')),
                    ),
                Tables\Filters\Filter::make('active_7d')
                    ->label(__('admin.families.active_7d'))
                    ->query(fn (Builder $q) => $q->whereExists(fn ($s) => $s->selectRaw('1')->from('activities_log')
                        ->join('pets', 'pets.id', '=', 'activities_log.pet_id')
                        ->whereColumn('pets.family_id', 'families.id')
                        ->where('activities_log.created_at', '>=', now()->subDays(7)))),
            ])
            ->recordUrl(fn (Family $record): string => self::getUrl('view', ['record' => $record]))
            ->actions([
                Tables\Actions\ViewAction::make(),
                self::internalToggle(Tables\Actions\Action::make('toggleInternal')),
            ])
            ->bulkActions([]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Section::make(__('admin.families.overview'))
                ->schema([
                    Grid::make(['default' => 2, 'lg' => 4])->schema([
                        TextEntry::make('location')
                            ->label(__('admin.families.location'))
                            ->state(fn (Family $record): string => FamilyLocation::label($record->timezone))
                            ->helperText(__('admin.families.location_help')),
                        TextEntry::make('timezone')->label(__('admin.families.timezone')),
                        TextEntry::make('app_locale')
                            ->label(__('admin.families.language'))
                            ->formatStateUsing(fn (?string $state): string => $state !== null ? strtoupper(substr($state, 0, 2)) : '—')
                            ->placeholder('—'),
                        TextEntry::make('last_activity_at')
                            ->label(__('admin.families.last_activity'))
                            ->formatStateUsing(fn ($state): string => $state !== null ? Carbon::parse($state)->diffForHumans() : '—')
                            ->placeholder('—'),
                        TextEntry::make('created_at')->label(__('admin.families.created'))->dateTime('j. n. Y H:i', 'Europe/Ljubljana'),
                        TextEntry::make('credits')
                            ->label(__('admin.families.paid_challenges'))
                            ->state(fn (Family $record): string => (string) $record->challengeCredits()->whereNull('revoked_at')->count()),
                        TextEntry::make('care_30d')
                            ->label(__('admin.families.care_30d'))
                            ->state(fn (Family $record): string => (string) ActivityLog::query()
                                ->whereIn('pet_id', $record->pets()->select('id'))
                                ->where('created_at', '>=', now()->subDays(30))
                                ->count()),
                        IconEntry::make('internal')
                            ->label(__('admin.families.internal'))
                            ->state(fn (Family $record): bool => $record->isInternal())
                            ->boolean()
                            ->trueIcon('heroicon-o-beaker')
                            ->falseIcon('heroicon-o-check-badge')
                            ->trueColor('warning')
                            ->falseColor('success'),
                    ]),
                ]),
            Grid::make(['default' => 1, 'lg' => 2])->schema([
                Section::make(__('admin.families.people'))
                    ->icon('heroicon-o-users')
                    ->schema([
                        TextEntry::make('parents_chips')
                            ->label(__('admin.families.parents'))
                            ->state(fn (Family $record) => AdminLinks::chips($record->parents)),
                        TextEntry::make('children_chips')
                            ->label(__('admin.families.children'))
                            ->state(fn (Family $record) => AdminLinks::chips($record->children)),
                    ]),
                Section::make(__('admin.families.pets'))
                    ->icon('heroicon-o-heart')
                    ->schema([
                        TextEntry::make('pets_list')
                            ->hiddenLabel()
                            ->state(fn (Family $record) => AdminLinks::chips($record->pets)),
                        TextEntry::make('caretakers')
                            ->label(__('admin.families.caretakers'))
                            ->state(fn (Family $record) => new HtmlString($record->pets()->with('caretakers')->get()
                                ->map(fn ($pet): string => '<div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap">'
                                    .AdminLinks::pet($pet).'<span style="opacity:.6">←</span>'.AdminLinks::chips($pet->caretakers)->toHtml().'</div>')
                                ->implode('') ?: '—')),
                    ]),
            ]),
        ]);
    }

    /**
     * @template T of \Filament\Actions\Action|Tables\Actions\Action
     *
     * @param  T  $action
     * @return T
     */
    public static function internalToggle($action)
    {
        return $action
            ->label(fn (Family $record): string => $record->is_internal ? __('admin.families.mark_counted') : __('admin.families.mark_internal'))
            ->icon(fn (Family $record): string => $record->is_internal ? 'heroicon-o-check-badge' : 'heroicon-o-beaker')
            ->color('gray')
            ->requiresConfirmation()
            ->modalDescription(__('admin.families.internal_help'))
            ->authorize(fn (): bool => auth()->user()?->is_superadmin === true)
            ->action(function (Family $record): void {
                app(TestScoreService::class)->setInternal($record, ! $record->is_internal);
                Notification::make()
                    ->title($record->is_internal ? __('admin.families.marked_internal') : __('admin.families.marked_counted'))
                    ->success()
                    ->send();
            });
    }

    public static function activityColor(mixed $state): string
    {
        if ($state === null) {
            return 'gray';
        }
        $at = Carbon::parse($state);

        return match (true) {
            $at->gt(now()->subDay()) => 'success',
            $at->gt(now()->subDays(7)) => 'warning',
            default => 'danger',
        };
    }

    /**
     * Countries present among the families, »🇸🇮 Slovenia (12)«.
     *
     * @return array<string, string>
     */
    public static function countryOptions(): array
    {
        $counts = [];
        foreach (Family::query()->toBase()->selectRaw('timezone, count(*) as n')->groupBy('timezone')->get() as $row) {
            $code = FamilyLocation::countryCode($row->timezone) ?? 'ZZ';
            $counts[$code] = ($counts[$code] ?? 0) + (int) $row->n;
        }
        arsort($counts);

        $options = [];
        foreach ($counts as $code => $n) {
            $real = $code === 'ZZ' ? null : $code;
            $options[$code] = trim(FamilyLocation::flag($real).' '.FamilyLocation::countryName($real))." ({$n})";
        }

        return $options;
    }

    /**
     * Stored family zones that belong to a country code ('ZZ' = unknown).
     *
     * @return list<string>
     */
    public static function timezonesOf(string $code): array
    {
        return Family::query()->distinct()->pluck('timezone')
            ->filter(fn (?string $tz): bool => (FamilyLocation::countryCode($tz) ?? 'ZZ') === $code)
            ->values()->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFamilies::route('/'),
            'view' => Pages\ViewFamily::route('/{record}'),
        ];
    }
}
