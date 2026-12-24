<?php

namespace App\Filament\Resources;

use App\Enums\LifeStage;
use App\Filament\Resources\PetLookResource\Pages;
use App\Filament\Support\AdminLinks;
use App\Filament\Support\LookSummary;
use App\Models\PetLook;
use App\Models\PetMedia;
use App\Models\User;
use App\Services\Media\LookClipRegenerator;
use App\Services\Media\PetMediaService;
use App\Services\Results\LookRegeneration;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\Grid;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Shared looks (M4-10 free pool + M5-R21 paid breed + colour) — read only,
 * with one action: regenerate the look's media (superadmin). One look's
 * files are shown by every pet of the look; regenerating costs one fal call
 * per look row, not per pet (PetMediaService::regenerateLook).
 */
class PetLookResource extends Resource
{
    protected static ?string $model = PetLook::class;

    protected static ?string $navigationIcon = 'heroicon-o-swatch';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.ai_media');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.looks.navigation');
    }

    public static function getModelLabel(): string
    {
        return __('admin.looks.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.looks.navigation');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperadmin();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['media:id,pet_look_id,kind,state,life_stage,status,storage_path,cost_usd', 'pets:id,name,breed_type,species,pet_look_id,is_active,is_game_over,plan'])
                ->withSum('media as cost_usd_sum', 'cost_usd'))
            ->defaultSort('pool_index')
            ->paginated([25, 50, 100, 'all'])
            ->defaultPaginationPageOption(50)
            ->defaultKeySort()
            ->defaultGroup(
                Tables\Grouping\Group::make('breed_type')
                    ->label(__('admin.looks.breed'))
                    ->getTitleFromRecordUsing(fn (PetLook $record): string => LookSummary::breedName($record))
                    ->collapsible(),
            )
            ->recordUrl(fn (PetLook $record): string => static::getUrl('view', ['record' => $record]))
            ->columns([
                Tables\Columns\ImageColumn::make('thumbnail')
                    ->label('')
                    ->getStateUsing(fn (PetLook $record): ?string => LookSummary::thumbnailUrl($record))
                    ->square()
                    ->size(72)
                    ->extraImgAttributes(['loading' => 'lazy', 'style' => 'object-fit:cover;border-radius:.5rem']),
                Tables\Columns\TextColumn::make('title')
                    ->label(__('admin.looks.look'))
                    ->getStateUsing(fn (PetLook $record): string => LookSummary::title($record))
                    ->description(fn (PetLook $record): string => LookSummary::description($record))
                    ->weight('bold')
                    ->wrap()
                    ->extraAttributes(['style' => 'min-width:16rem;max-width:22rem']),
                Tables\Columns\TextInputColumn::make('offered_order')
                    ->label(__('admin.looks.offered'))
                    ->tooltip(__('admin.looks.offered_help'))
                    ->type('number')
                    ->rules(['nullable', 'integer', 'min:1', 'max:99'])
                    ->disabled(fn (PetLook $record): bool => $record->colour_key !== null || ! static::canAccess())
                    ->extraAttributes(['style' => 'max-width:5rem']),
                Tables\Columns\TextColumn::make('stages')
                    ->label(__('admin.looks.ready'))
                    ->tooltip(__('admin.looks.ready_help'))
                    ->getStateUsing(fn (PetLook $record): HtmlString => LookSummary::stagesHtml($record))
                    ->html(),
                Tables\Columns\TextColumn::make('problems')
                    ->label(__('admin.looks.problems'))
                    ->getStateUsing(fn (PetLook $record): ?HtmlString => LookSummary::problemsHtml($record))
                    ->placeholder('—')
                    ->html(),
                Tables\Columns\TextColumn::make('pets_list')
                    ->label(__('admin.looks.pets'))
                    ->getStateUsing(fn (PetLook $record): HtmlString => $record->pets->isEmpty()
                        ? new HtmlString('<span style="opacity:.6">'.e(__('admin.looks.unused')).'</span>')
                        : AdminLinks::chips($record->pets->take(4)))
                    ->html(),
                Tables\Columns\TextColumn::make('cost_usd_sum')
                    ->label(__('admin.looks.cost'))
                    ->tooltip(__('admin.looks.cost_help'))
                    ->money('USD')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('admin.looks.created'))
                    ->dateTime('j. n. Y', 'Europe/Ljubljana')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('breed_type')
                    ->label(__('admin.looks.breed'))
                    ->options(fn (): array => PetLook::query()->distinct()->pluck('breed_type')
                        ->mapWithKeys(fn ($breed): array => [$breed->value => LookSummary::breedName(new PetLook(['breed_type' => $breed]))])
                        ->sort()->all()),
                Tables\Filters\TernaryFilter::make('colour_key')->label(__('admin.looks.kind'))
                    ->nullable()
                    ->trueLabel(__('admin.looks.kind_shared'))
                    ->falseLabel(__('admin.looks.kind_pool')),
                Tables\Filters\SelectFilter::make('set')
                    ->label(__('admin.looks.set'))
                    ->options([
                        LookSummary::SET_FULL => __('admin.looks.set_full'),
                        LookSummary::SET_BASIC => __('admin.looks.set_basic'),
                        LookSummary::SET_NONE => __('admin.looks.set_none'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => static::whereSet($query, $data['value'] ?? null)),
                Tables\Filters\SelectFilter::make('stage')
                    ->label(__('admin.looks.stage'))
                    ->options(collect(LifeStage::ordered())->mapWithKeys(fn (LifeStage $s): array => [$s->value => $s->label()])->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereHas('media', fn (Builder $q) => $q->where('life_stage', $data['value'])
                            ->where('kind', PetMedia::KIND_IMAGE)->where('status', PetMedia::STATUS_READY))
                        : $query),
                Tables\Filters\TernaryFilter::make('used')
                    ->label(__('admin.looks.used'))
                    ->queries(
                        true: fn (Builder $query) => $query->has('pets'),
                        false: fn (Builder $query) => $query->doesntHave('pets'),
                    ),
                Tables\Filters\Filter::make('problems')
                    ->label(__('admin.looks.only_problems'))
                    ->toggle()
                    ->query(fn (Builder $query) => $query->whereHas('media', fn (Builder $m) => $m->whereIn('status', [
                        PetMedia::STATUS_PENDING, PetMedia::STATUS_RUNNING, PetMedia::STATUS_FAILED,
                    ]))),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label(__('admin.looks.open')),
                static::regenerateAction(Tables\Actions\Action::make('regenerate'))->iconButton()->tooltip(__('admin.looks.regenerate')),
            ]);
    }

    /**
     * @template T of \Filament\Actions\Action|Tables\Actions\Action
     *
     * @param  T  $action
     * @return T
     */
    public static function regenerateAction($action)
    {
        return $action
            ->label(__('admin.looks.regenerate'))
            ->icon('heroicon-o-arrow-path')
            ->requiresConfirmation()
            ->modalDescription(__('admin.looks.regenerate_confirm'))
            ->visible(fn (): bool => static::canAccess())
            ->action(function (PetLook $record): void {
                $result = app(PetMediaService::class)->regenerateLook($record);
                $stages = implode(', ', $result->stages);

                $notification = match ($result->outcome) {
                    LookRegeneration::QUEUED => Notification::make()->success()
                        ->title(__('admin.looks.regenerate_queued', ['count' => $result->pets]))
                        ->body(__('admin.looks.regenerate_stages', ['stages' => $stages])),
                    LookRegeneration::BUSY => Notification::make()->warning()
                        ->title(__('admin.looks.regenerate_busy'))
                        ->body(__('admin.looks.regenerate_busy_body', ['stages' => $stages])),
                    LookRegeneration::NO_ACTIVE_PETS => Notification::make()->warning()
                        ->title(__('admin.looks.regenerate_no_pets')),
                    default => Notification::make()->danger()
                        ->title(__('admin.looks.regenerate_ai_off')),
                };

                $notification->send();
            });
    }

    /**
     * David 2026-12-24: one clip of the look again (LookClipRegenerator), with its check remark.
     */
    public static function regenerateClipAction(Action $action): Action
    {
        return $action
            ->label(__('admin.looks.regenerate_clip'))
            ->icon('heroicon-o-film')
            ->color('gray')
            ->modalDescription(__('admin.looks.regenerate_clip_confirm'))
            ->visible(fn (PetLook $record): bool => static::canAccess() && app(LookClipRegenerator::class)->clipsOf($record)->isNotEmpty())
            ->form([
                Select::make('clip')
                    ->label(__('admin.looks.regenerate_clip_field'))
                    ->options(function (PetLook $record): array {
                        $clips = app(LookClipRegenerator::class);

                        return $clips->clipsOf($record)->mapWithKeys(fn (PetMedia $m): array => [$m->id => implode(' · ', array_filter([
                            LookSummary::fileLabel($m),
                            (string) $m->life_stage,
                            '$'.number_format($clips->costOf($m), 2),
                            $m->status === PetMedia::STATUS_FAILED ? __('admin.looks.file_failed') : null,
                            $m->quality_reason !== null ? Str::limit((string) $m->quality_reason, 120) : null,
                        ]))])->all();
                    })
                    ->native(false)
                    ->required(),
            ])
            ->action(function (PetLook $record, array $data): void {
                $actor = auth()->user();
                $outcome = app(LookClipRegenerator::class)->regenerate($record, (int) $data['clip'], $actor instanceof User ? $actor : null);

                $notification = Notification::make()->title(__('admin.looks.regenerate_clip_'.$outcome));
                ($outcome === LookClipRegenerator::QUEUED ? $notification->success() : $notification->warning())->send();
            });
    }

    /**
     * Looks whose stored files make the full / basic set (any stage) — same rule as
     * {@see LookSummary::isFullOnly()}: full = a ready file beyond the image + basic videos.
     */
    public static function whereSet(Builder $query, ?string $set): Builder
    {
        $full = fn (Builder $m) => $m->where('status', PetMedia::STATUS_READY)
            ->where(fn (Builder $w) => $w->whereNotIn('kind', [PetMedia::KIND_IMAGE, PetMedia::KIND_VIDEO])
                ->orWhere(fn (Builder $v) => $v->where('kind', PetMedia::KIND_VIDEO)->whereNotIn('state', LookSummary::basicStates())));
        $image = fn (Builder $m) => $m->where('status', PetMedia::STATUS_READY)->where('kind', PetMedia::KIND_IMAGE);

        return match ($set) {
            LookSummary::SET_FULL => $query->whereHas('media', $full),
            LookSummary::SET_BASIC => $query->whereHas('media', $image)->whereDoesntHave('media', $full),
            LookSummary::SET_NONE => $query->whereDoesntHave('media', $image),
            default => $query,
        };
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Section::make(__('admin.looks.overview'))
                ->schema([
                    Grid::make(['default' => 2, 'lg' => 4])->schema([
                        TextEntry::make('breed')->label(__('admin.looks.breed'))
                            ->state(fn (PetLook $record): string => LookSummary::breedName($record)),
                        TextEntry::make('kind')->label(__('admin.looks.kind'))
                            ->state(fn (PetLook $record): string => $record->colour_key === null
                                ? __('admin.looks.kind_pool').' · '.__('admin.looks.look_no', ['n' => $record->pool_index])
                                : __('admin.looks.kind_shared').' · '.LookSummary::colourName($record)),
                        TextEntry::make('cost')->label(__('admin.looks.cost'))
                            ->state(fn (PetLook $record): string => '$'.number_format((float) $record->media()->sum('cost_usd'), 2))
                            ->helperText(__('admin.looks.cost_help')),
                        TextEntry::make('created_at')->label(__('admin.looks.created'))->dateTime('j. n. Y H:i', 'Europe/Ljubljana'),
                    ]),
                    TextEntry::make('traits')->label(__('admin.looks.traits'))
                        ->state(fn (PetLook $record): string => LookSummary::description($record)),
                ]),
            Section::make(__('admin.looks.pets'))
                ->icon('heroicon-o-heart')
                ->schema([
                    TextEntry::make('pets_list')->hiddenLabel()
                        ->state(fn (PetLook $record): HtmlString => $record->pets->isEmpty()
                            ? new HtmlString(e(__('admin.looks.unused')))
                            : AdminLinks::chips($record->pets)),
                ]),
            Section::make(__('admin.looks.ready'))
                ->description(__('admin.looks.ready_help'))
                ->schema([
                    TextEntry::make('stages_detail')->hiddenLabel()
                        ->state(fn (PetLook $record): HtmlString => LookSummary::stagesDetailHtml($record)),
                ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPetLooks::route('/'),
            'view' => Pages\ViewPetLook::route('/{record}'),
        ];
    }
}
