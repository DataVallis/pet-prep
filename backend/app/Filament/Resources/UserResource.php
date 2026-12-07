<?php

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Exceptions\AccountDeletionException;
use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\QuietHoursPanel;
use App\Filament\Support\AdminLinks;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\User;
use App\Services\AccountDeletionService;
use App\Services\FamilyService;
use App\Support\FamilyLocation;
use Closure;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Password;

class UserResource extends Resource
{
    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.management');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.navigation.users_label');
    }

    public static function getModelLabel(): string
    {
        return __('admin.navigation.user_model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.navigation.users_label');
    }

    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    /**
     * E-mail is required for parents, except a parent with a linked Google /
     * Apple identity (M2-10c); never for a child (PIN-only, M2-02).
     */
    public static function emailRequired(mixed $role, ?User $record): bool
    {
        $role = $role instanceof UserRole ? $role : UserRole::tryFrom((string) $role);
        if ($role === UserRole::Child) {
            return false;
        }

        return ! ($record?->exists && $record->socialAccounts()->exists());
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),

                // M2-02: PIN-only child profiles have no e-mail.
                // M2-10a / PR #25: stored trimmed + lower case; unique ignoring case
                // (same rule as POST /api/register and the lower(email) index).
                Forms\Components\TextInput::make('email')
                    ->email()
                    // M2-10c: a parent who signs in with Google / Apple may have no
                    // e-mail (provider gave none or was not authoritative for it).
                    ->required(fn (Forms\Get $get, ?User $record): bool => self::emailRequired($get('role'), $record))
                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? User::normalizeEmail($state) : null)
                    ->rule(fn (?User $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        if (is_string($value) && User::emailTaken($value, $record?->getKey())) {
                            $fail('This e-mail address is already used by another account (letter case is ignored).');
                        }
                    })
                    ->maxLength(255),

                // Security fix 2026-12-05 (AUDIT-2026-11-25 §1.1): a superadmin can set a new
                // password for any adult account (incl. the seeded superadmin). Empty = keep
                // the current one; never shown, hashed by the model's `hashed` cast.
                // Child profiles sign in with a PIN only — no password.
                Forms\Components\TextInput::make('password')
                    ->label('New password')
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->rule(Password::min(12))
                    ->confirmed()
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText('Leave empty to keep the current password. At least 12 characters.')
                    ->visible(fn (Forms\Get $get): bool => $get('role') !== UserRole::Child->value && $get('role') !== UserRole::Child),

                Forms\Components\TextInput::make('password_confirmation')
                    ->label('Repeat new password')
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->requiredWith('password')
                    ->dehydrated(false)
                    ->visible(fn (Forms\Get $get): bool => $get('role') !== UserRole::Child->value && $get('role') !== UserRole::Child),

                Forms\Components\TextInput::make('birth_year')
                    ->label('Birth year (child, optional)')
                    ->numeric()
                    ->minValue(1900)
                    ->maxValue(2100)
                    ->visible(fn (?User $record) => $record?->role === UserRole::Child),

                Forms\Components\Select::make('role')
                    ->options(UserRole::class)
                    ->enum(UserRole::class)
                    ->required()
                    ->native(false),

                Forms\Components\Toggle::make('is_superadmin')
                    ->label('Superadmin')
                    ->default(false),

                Forms\Components\Placeholder::make('family')
                    ->label(ucfirst(__('admin.families.model')))
                    ->content(fn (?User $record) => $record?->family
                        ? new HtmlString(AdminLinks::chips([$record->family])->toHtml().'<div style="margin-top:.25rem">'.e(FamilyLocation::label($record->family->timezone)).'</div>')
                        : '—')
                    ->hiddenOn('create'),

                // David 2026-12-07: every pet of the user as a link (child: own pets; parent: the family's).
                Forms\Components\Placeholder::make('pets_links')
                    ->label(__('admin.families.pets'))
                    ->content(fn (?User $record) => $record !== null ? AdminLinks::chips(self::petsOf($record)) : '—')
                    ->hiddenOn('create'),

                Forms\Components\Select::make('parent_id')
                    ->label('Parent (deprecated, M2-01)')
                    ->relationship('parent', 'name', fn ($query) => $query->where('role', UserRole::Parent->value))
                    ->searchable()
                    ->preload()
                    ->native(false)
                    ->visible(fn (?User $record) => $record?->role === UserRole::Child),

                Forms\Components\TextInput::make('pairing_pin')
                    ->label('Pairing PIN')
                    ->maxLength(6)
                    ->length(6),

                Forms\Components\DateTimePicker::make('pin_expires_at')
                    ->label('PIN Expires At')
                    ->native(false),

                Forms\Components\TextInput::make('revenuecat_id')
                    ->label('RevenueCat ID')
                    ->unique(User::class, 'revenuecat_id', ignoreRecord: true)
                    ->maxLength(255),

                // M5-R14 – R20 follow-up (QA PR #377 m3): what the user's app build declared
                // in `X-PetPrep-Features` on its latest authenticated request — read-only,
                // one value per USER (the latest request from any of their devices).
                Forms\Components\Placeholder::make('app_features')
                    ->label('App features (latest request)')
                    ->content(fn (?User $record): string => $record?->client_features ? implode(', ', $record->client_features) : '—')
                    ->helperText('Per user, not per device: the latest request from any of the user\'s phones wins.')
                    ->hiddenOn('create'),

                Forms\Components\Placeholder::make('app_features_at')
                    ->label('App features reported at (UTC)')
                    ->content(fn (?User $record): string => $record?->client_features_at?->utc()->format('Y-m-d H:i:s') ?? '—')
                    ->hiddenOn('create'),

                // David 2026-11-24: the family's stored quiet hours + the change log
                // (`quiet_hours_changes`, QuietHoursChangeLog) — read-only.
                Forms\Components\Section::make('Quiet hours (family)')
                    ->schema([
                        Forms\Components\Placeholder::make('quiet_hours_current')
                            ->label('Stored quiet hours')
                            ->content(fn (?User $record) => QuietHoursPanel::current($record)),
                        Forms\Components\Placeholder::make('quiet_hours_changes')
                            ->label('Latest changes (newest first, max '.QuietHoursPanel::CHANGES_SHOWN.')')
                            ->content(fn (?User $record) => QuietHoursPanel::changes($record)),
                    ])
                    ->collapsible()
                    ->visible(fn (?User $record): bool => QuietHoursPanel::familyOf($record) !== null)
                    ->hiddenOn('create'),
            ]);
    }

    /**
     * Admin list (David 2026-12-07): users grouped by family — parents first,
     * then the children — with the family's country and every pet as a link.
     * `family_sort` = the user's family id (one family per user, M2-01).
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->select('users.*')
            ->addSelect(['family_sort' => FamilyMember::query()->select('family_id')->whereColumn('family_user.user_id', 'users.id')->limit(1)])
            ->with(['family', 'caredPets', 'family.pets']);
    }

    /** Pets a user is linked to: a child's own pets, a parent's family pets. */
    public static function petsOf(User $user): Collection
    {
        return $user->role === UserRole::Child
            ? $user->caredPets
            : ($user->family?->pets ?? collect());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultGroup(
                Tables\Grouping\Group::make('family_sort')
                    ->label(ucfirst(__('admin.families.model')))
                    ->getTitleFromRecordUsing(fn (User $record): string => $record->family !== null
                        ? __('admin.families.title', ['id' => $record->family->id]).'  ·  '.FamilyLocation::label($record->family->timezone)
                        : __('admin.families.no_family'))
                    ->titlePrefixedWithLabel(false)
                    // Newest family first, whatever the grouping direction.
                    ->orderQueryUsing(fn (Builder $query): Builder => $query->orderByRaw('family_sort desc nulls last'))
                    ->collapsible(),
            )
            ->groupingDirectionSettingHidden()
            ->paginated([25, 50, 100, 'all'])
            ->defaultPaginationPageOption(50)
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('family_sort')->orderByDesc('role')->orderBy('users.id'))
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->icon(fn (User $record): string => $record->role === UserRole::Child ? 'heroicon-m-face-smile' : ($record->is_superadmin ? 'heroicon-m-shield-check' : 'heroicon-m-user'))
                    ->iconColor(fn (User $record): string => $record->role === UserRole::Child ? 'warning' : ($record->is_superadmin ? 'danger' : 'info'))
                    ->description(fn (User $record): ?string => $record->email),

                Tables\Columns\TextColumn::make('email')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('role')
                    ->badge()
                    ->colors([
                        'success' => UserRole::Parent->value,
                        'warning' => UserRole::Child->value,
                        'danger' => 'superadmin',
                    ])
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_superadmin')
                    ->label('Superadmin')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),

                // Family model (M2-01) — a link to the family page.
                Tables\Columns\TextColumn::make('family_link')
                    ->label(ucfirst(__('admin.families.model')))
                    ->state(fn (User $record): string => $record->family !== null ? AdminLinks::family($record->family) : '—')
                    ->html(),

                Tables\Columns\TextColumn::make('location')
                    ->label(__('admin.families.location'))
                    ->state(fn (User $record): string => $record->family !== null ? FamilyLocation::label($record->family->timezone) : '—')
                    // Already in the family group header.
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('pets')
                    ->label(__('admin.families.pets'))
                    ->state(fn (User $record): string => AdminLinks::chips(self::petsOf($record))->toHtml())
                    ->html()
                    ->wrap(),

                Tables\Columns\TextColumn::make('pairing_pin')
                    ->label('Pairing PIN')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('pin_expires_at')
                    ->label('PIN Expires At')
                    ->dateTime()
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('admin.families.created'))
                    ->date('j. n. Y')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('role')
                    ->options(UserRole::class),

                Tables\Filters\TernaryFilter::make('is_superadmin')
                    ->label('Superadmin'),

                Tables\Filters\SelectFilter::make('country')
                    ->label(__('admin.families.country'))
                    ->options(fn (): array => FamilyResource::countryOptions())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereIn('users.id', FamilyMember::query()->select('user_id')->whereIn('family_id', Family::query()
                            ->whereIn('timezone', FamilyResource::timezonesOf((string) $data['value']))->select('id')))
                        : $query),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('deleteFamily')
                    ->label('Delete family')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->visible(fn (User $record): bool => self::deletableFamilyOf($record) !== null)
                    ->requiresConfirmation()
                    ->modalHeading('Delete the whole family?')
                    ->modalDescription(fn (User $record): string => self::deleteFamilyDescription($record))
                    ->modalSubmitActionLabel('Delete family permanently')
                    ->action(fn (User $record) => self::runDeleteFamily($record)),
            ])
            // No plain (bulk) user delete (M2-08): deleting a user row directly
            // cascades through the deprecated parent_id / pets.user_id mirrors
            // and leaves media files behind. Families go through "Delete family".
            ->bulkActions([]);
    }

    /**
     * The user's family if a superadmin may delete it here (M2-08): it exists
     * and has no superadmin member.
     */
    public static function deletableFamilyOf(User $user): ?Family
    {
        $family = app(FamilyService::class)->familyOf($user);
        if ($family === null) {
            return null;
        }

        $hasSuperadmin = User::whereIn('id', FamilyMember::where('family_id', $family->id)->select('user_id'))
            ->where('is_superadmin', true)
            ->exists();

        return $hasSuperadmin ? null : $family;
    }

    public static function deleteFamilyDescription(User $user): string
    {
        $family = self::deletableFamilyOf($user);
        if ($family === null) {
            return 'This user has no family that can be deleted here.';
        }

        $parents = $family->parents()->count();
        $children = $family->children()->count();
        $pets = $family->pets()->count();

        return "Family #{$family->id}: {$parents} parent(s), {$children} child profile(s) and {$pets} pet(s) "
            .'with every contract, log, device and AI image / video will be deleted immediately. This cannot be undone.';
    }

    /**
     * Same service as the in-app deletion (AccountDeletionService::deleteFamily).
     */
    public static function runDeleteFamily(User $user): void
    {
        $family = self::deletableFamilyOf($user);
        if ($family === null) {
            Notification::make()->title('Nothing deleted')->body('No deletable family.')->warning()->send();

            return;
        }

        try {
            $result = app(AccountDeletionService::class)->deleteFamily($family);
        } catch (AccountDeletionException $e) {
            Notification::make()->title('Not deleted')->body($e->getMessage())->danger()->send();

            return;
        }

        Notification::make()
            ->title('Family deleted')
            ->body("{$result['parents']} parent(s), {$result['children']} child profile(s), {$result['pets']} pet(s).")
            ->success()
            ->send();
    }

    public static function getRelations(): array
    {
        return [
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
