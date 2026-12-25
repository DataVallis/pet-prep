<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ItemMediaResource\Pages;
use App\Models\ItemMedia;
use App\Models\PetMedia;
use App\Models\User;
use App\Services\Media\ItemMediaService;
use App\Services\Media\MediaProfiles;
use App\Services\Media\StillQualityService;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * M6-W03 »Želje« item content (ItemMediaService) — superadmin only: every catalogue picture
 * and every look / pet row with its status, cost and self-healing state. Actions: Regenerate (a
 * new chain with a fresh seed; a shared look row serves every pet of the look, 0 $ for them) and,
 * since 2026-11-04, »Approve anyway« for a file that failed its check (AI still check / clip
 * technical check — StillQualityService; audited). Nothing here is ever needed — the scheduled
 * `media:item-media` heals by itself.
 */
class ItemMediaResource extends Resource
{
    protected static ?string $model = ItemMedia::class;

    protected static ?string $navigationIcon = 'heroicon-o-gift-top';

    protected static ?string $navigationLabel = 'Item media';

    protected static ?string $modelLabel = 'item media';

    protected static ?string $pluralModelLabel = 'Item media';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.ai_media');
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

    /** Kind labels of the list (David 2026-11-20: `drink_clip` = the bowls' drinking clip, played on »Voda«). */
    public const KIND_LABELS = [
        ItemMedia::KIND_PICTURE => 'catalogue picture',
        ItemMedia::KIND_IMAGE => 'key image',
        ItemMedia::KIND_CLIP => 'clip',
        ItemMedia::KIND_DRINK_CLIP => 'drinking clip (bowls)',
    ];

    /** The list showing only this row (absolute; works outside a request, e.g. in a queued alert). */
    public static function rowUrl(int $id): string
    {
        return self::getUrl('index', ['tableFilters' => ['row' => ['id' => $id]]], panel: 'admin');
    }

    public static function table(Table $table): Table
    {
        return self::configure($table)
            ->filters([
                // David 2026-12-25: the Discord alert links to exactly one row (rowUrl()).
                Tables\Filters\Filter::make('row')
                    ->form([TextInput::make('id')->label('Row number')->numeric()])
                    ->query(fn ($query, array $data) => $query->when(filled($data['id'] ?? null), fn ($q) => $q->whereKey((int) $data['id'])))
                    ->indicateUsing(fn (array $data): ?string => filled($data['id'] ?? null) ? 'Row '.(int) $data['id'] : null),
                Tables\Filters\SelectFilter::make('scope')->options([
                    ItemMedia::SCOPE_CATALOGUE => 'Catalogue picture',
                    ItemMedia::SCOPE_LOOK => 'Shared look',
                    ItemMedia::SCOPE_PET => 'Own pet media',
                ]),
                Tables\Filters\SelectFilter::make('status')->options([
                    ItemMedia::STATUS_PENDING => 'pending',
                    ItemMedia::STATUS_RUNNING => 'running',
                    ItemMedia::STATUS_READY => 'ready',
                    ItemMedia::STATUS_FAILED => 'failed',
                ]),
                // QA #1139 m2: find the rows of one item (HANDOFF §1b: the treat rows that keep »Priboljšek« locked).
                Tables\Filters\SelectFilter::make('item_key')->label('Item')->options([
                    'bed' => 'Bed / basket',
                    'bowls' => 'Bowls',
                    'toy_1' => 'Toy 1',
                    'toy_2' => 'Toy 2',
                    'collar' => 'Collar',
                    'treats' => 'Treats',
                ]),
                // David 2026-11-20: the bowls' drinking clip is its own kind.
                Tables\Filters\SelectFilter::make('kind')->options(self::KIND_LABELS),
                Tables\Filters\Filter::make('exhausted')->label('Given up (durable: shown without content · treats: »Treat« stays locked)')
                    ->query(fn ($query) => $query->whereNotNull('exhausted_at')),
                Tables\Filters\Filter::make('quality')->label('Needs review / failed check')
                    ->query(fn ($query) => $query->where(fn ($q) => $q->where(fn ($q) => $q->where('error_reason', 'quality_failed')->whereNotNull('candidate_path'))
                        ->orWhereIn('quality', [PetMedia::QUALITY_FLAGGED, PetMedia::QUALITY_SHADOW_FAILED]))),
            ]);
    }

    /** Columns + Regenerate, shared with the pet's »Item media« relation manager. */
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable(),
                Tables\Columns\TextColumn::make('scope')->badge(),
                Tables\Columns\TextColumn::make('owner')->label('Owner')
                    ->getStateUsing(fn (ItemMedia $r): string => $r->pet_look_id !== null ? 'look #'.$r->pet_look_id : ($r->pet_id !== null ? 'pet #'.$r->pet_id : '—')),
                Tables\Columns\TextColumn::make('design')->searchable(),
                Tables\Columns\TextColumn::make('kind')->badge()
                    ->formatStateUsing(fn (string $state): string => self::KIND_LABELS[$state] ?? $state),
                Tables\Columns\TextColumn::make('life_stage')->label('Stage')->placeholder('—'),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        ItemMedia::STATUS_READY => 'success',
                        ItemMedia::STATUS_FAILED => 'danger',
                        default => 'warning',
                    }),
                Tables\Columns\TextColumn::make('error')->label('Error')->limit(60)->placeholder('—')
                    ->getStateUsing(fn (ItemMedia $r): ?string => $r->error_reason !== null ? $r->error_reason.': '.$r->error : null),
                // David 2026-11-04: the check verdict (AI still check / clip technical check) + reason.
                Tables\Columns\TextColumn::make('quality')->label('Check')->badge()
                    ->getStateUsing(fn (ItemMedia $r): ?string => self::qualityLabel($r))
                    ->color(fn (?string $state): string => match ($state) {
                        'passed', 'approved', 'passed (technical)' => 'success',
                        'needs review', 'failed' => 'danger',
                        'given up (fallback shown)' => 'warning',
                        'would fail (shadow)' => 'warning',
                        'checking', 'retrying' => 'info',
                        default => 'gray',
                    })
                    ->description(fn (ItemMedia $r): ?string => self::qualityDetail($r))
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('candidate')->label('Candidate')
                    ->getStateUsing(fn (ItemMedia $r): ?string => filled($r->candidate_path) ? 'open' : null)->placeholder('—')
                    ->url(fn (ItemMedia $r): ?string => app(StillQualityService::class)->itemCandidateLink($r), shouldOpenInNewTab: true),
                Tables\Columns\TextColumn::make('auto_retries')->label('Retries'),
                Tables\Columns\TextColumn::make('prompt_variant')->label('Variant'),
                Tables\Columns\TextColumn::make('exhausted_at')->label('Given up')->dateTime()->placeholder('—'),
                Tables\Columns\TextColumn::make('generation')->label('Gen.'),
                Tables\Columns\TextColumn::make('cost_usd')->label('Cost (est.)')->money('USD'),
                Tables\Columns\TextColumn::make('file')->label('File')
                    ->getStateUsing(fn (ItemMedia $r): ?string => $r->isServable() ? 'open' : null)->placeholder('—')
                    ->url(fn (ItemMedia $r): ?string => $r->isServable()
                        ? app(ItemMediaService::class)->signedUrl($r, $r->isHidden() ? null : ($r->scope === ItemMedia::SCOPE_PET ? $r->pet : $r->look?->pets()->first()))
                        : null, shouldOpenInNewTab: true),
                Tables\Columns\TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->defaultKeySort()
            ->actions([
                // David 2026-11-04: use a file that failed its check after its automatic retries (audited).
                Tables\Actions\Action::make('approveQuality')
                    ->label('Approve anyway')
                    ->icon('heroicon-o-check-badge')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription(fn (ItemMedia $r): string => sprintf('This %s failed its check (%s). Approving uses it as it is (a key image: its clip is made from it). Open the candidate first.', $r->label(), mb_strimwidth((string) $r->error, 0, 160, '…')))
                    ->visible(fn (ItemMedia $r): bool => $r->needsReview())
                    ->authorize(fn (): bool => ($u = auth()->user()) instanceof User && $u->isSuperadmin())
                    ->action(function (ItemMedia $r): void {
                        $user = auth()->user();
                        $done = $user instanceof User && $user->isSuperadmin() && app(StillQualityService::class)->approveItem($r, $user);
                        Notification::make()->title($done ? 'Approved — it is used now' : 'Nothing to approve (changed meanwhile)')->{$done ? 'success' : 'warning'}()->send();
                    }),
                Tables\Actions\Action::make('regenerate')
                    ->label('Regenerate')
                    ->icon('heroicon-o-arrow-path')
                    ->requiresConfirmation()
                    ->modalDescription(function (ItemMedia $r): string {
                        $profiles = app(MediaProfiles::class);
                        $cost = match ($r->kind) {
                            ItemMedia::KIND_PICTURE => $profiles->itemPicture()?->estimatedCostUsd(),
                            ItemMedia::KIND_IMAGE => $profiles->itemImage()?->estimatedCostUsd(),
                            default => $profiles->clipVideo('item')->estimatedCostUsd(),
                        } ?? 0.0;

                        return sprintf('A new AI generation of this %s (≈ $%.2f, AI budget). ', $r->label(), $cost)
                            .($r->scope === ItemMedia::SCOPE_LOOK ? 'Every pet of the look gets the new file (0 $ for them). ' : '')
                            .'The current file stays visible until the new one is stored; a new key image also remakes its clip.';
                    })
                    ->action(function (ItemMedia $r): void {
                        $done = app(ItemMediaService::class)->regenerate($r);
                        Notification::make()->title($done ? 'Queued' : 'Not now — it is being generated')->{$done ? 'success' : 'warning'}()->send();
                    }),
            ])
            ->bulkActions([]);
    }

    /** Check badge: the waiting candidate first, else the verdict of the stored file. */
    private static function qualityLabel(ItemMedia $r): ?string
    {
        return match (true) {
            // David 2026-11-19: a durable item given up at once after its check tries — the fallback is shown, nothing to do.
            $r->needsReview() && $r->isExhausted() && ! in_array($r->item_key, ItemMediaService::ACTION_ITEMS, true) => 'given up (fallback shown)',
            $r->needsReview() => 'needs review',
            $r->status === ItemMedia::STATUS_RUNNING && filled($r->candidate_path) => 'checking',
            $r->isInFlight() && $r->quality_retries > 0 => 'retrying',
            $r->quality === PetMedia::QUALITY_PASSED => 'passed',
            $r->quality === PetMedia::QUALITY_PASSED_TECHNICAL => 'passed (technical)',
            $r->quality === PetMedia::QUALITY_UNCHECKED => 'unchecked',
            $r->quality === PetMedia::QUALITY_FLAGGED => 'failed',
            $r->quality === PetMedia::QUALITY_SHADOW_FAILED => 'would fail (shadow)',
            $r->quality === PetMedia::QUALITY_APPROVED => 'approved',
            default => null,
        };
    }

    /** The check's reason (failed / retrying: the row's error; else the stored file's verdict reason). */
    private static function qualityDetail(ItemMedia $r): ?string
    {
        $text = $r->needsReview() || ($r->isInFlight() && $r->quality_retries > 0) ? $r->error : $r->quality_reason;

        return $text !== null ? mb_strimwidth($text, 0, 160, '…') : null;
    }

    /** David 2026-12-08: the overview at the top of the list. */
    public static function getWidgets(): array
    {
        return [ItemMediaResource\Widgets\ItemMediaOverview::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListItemMedia::route('/'),
        ];
    }
}
