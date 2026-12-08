<?php

namespace App\Filament\Pages;

use App\Models\AdminMcpCall;
use App\Models\AdminMcpToken;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Locked;

/**
 * MCP access (David 2026-12-08, superadmin only): personal tokens for the admin
 * MCP server (POST /mcp — Claude reads system health, errors, logs, stats,
 * families, pets and AI media; read-only). Create a token (shown once), see when
 * each was last used, revoke it, and read the latest MCP calls (audit log).
 */
class McpAccess extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-key';

    protected static ?string $slug = 'mcp-access';

    protected static ?int $navigationSort = 90;

    protected static string $view = 'filament.pages.mcp-access';

    /**
     * The plain token right after it was created (shown once). Locked (the browser
     * can't set it) and cleared by »Done« or by any table action (QA #1819 m2).
     */
    #[Locked]
    public ?string $newToken = null;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.system');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.mcp.navigation');
    }

    public function getTitle(): string
    {
        return __('admin.mcp.title');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperadmin();
    }

    public function mount(): void
    {
        $this->authorizeAccess();
    }

    private function authorizeAccess(): void
    {
        if (! static::canAccess()) {
            throw new AuthorizationException;
        }
    }

    public function endpoint(): string
    {
        return url('/mcp');
    }

    public function enabled(): bool
    {
        return (bool) config('admin_mcp.enabled');
    }

    public function dismissToken(): void
    {
        $this->newToken = null;
    }

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('createToken')
                ->label(__('admin.mcp.create'))
                ->icon('heroicon-o-plus')
                ->authorize(fn (): bool => static::canAccess())
                ->form([
                    // QA #1819 m3: a token outlives the session — confirm with the password.
                    Forms\Components\TextInput::make('current_password')
                        ->label(__('admin.mcp.password'))
                        ->password()
                        ->required()
                        ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail): void {
                            $user = auth()->user();
                            if (! $user instanceof User || ! is_string($value) || ! Hash::check($value, (string) $user->getAuthPassword())) {
                                $fail(__('admin.mcp.password_wrong'));
                            }
                        }),
                    Forms\Components\TextInput::make('name')
                        ->label(__('admin.mcp.name'))
                        ->default('Claude')
                        ->required()
                        ->maxLength(80),
                    Forms\Components\Select::make('days')
                        ->label(__('admin.mcp.days'))
                        ->options([30 => '30', 90 => '90', 180 => '180', 365 => '365'])
                        ->default((int) config('admin_mcp.token_days', 90))
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $this->authorizeAccess();
                    /** @var User $user */
                    $user = auth()->user();
                    ['plain' => $plain] = AdminMcpToken::issue($user, (string) $data['name'], (int) $data['days']);
                    $this->newToken = $plain;
                    Notification::make()->title(__('admin.mcp.created'))->success()->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.mcp.tokens'))
            ->query(AdminMcpToken::query()->with('user'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('name')->label(__('admin.mcp.name'))
                    ->description(fn (AdminMcpToken $record): string => $record->token_prefix.'…'),
                Tables\Columns\TextColumn::make('user.email')->label(__('admin.mcp.owner')),
                Tables\Columns\TextColumn::make('status')->label(__('admin.mcp.status'))
                    ->badge()
                    ->state(fn (AdminMcpToken $record): string => match (true) {
                        $record->revoked_at !== null => __('admin.mcp.revoked'),
                        $record->expires_at->isPast() => __('admin.mcp.expired'),
                        default => __('admin.mcp.active'),
                    })
                    ->color(fn (AdminMcpToken $record): string => $record->revoked_at === null && $record->expires_at->isFuture() ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('last_used_at')->label(__('admin.mcp.last_used'))
                    ->since()->placeholder('—')
                    ->dateTimeTooltip('Y-m-d H:i', 'Europe/Ljubljana')
                    ->description(fn (AdminMcpToken $record): ?string => $record->last_used_ip),
                Tables\Columns\TextColumn::make('expires_at')->label(__('admin.mcp.expires'))
                    ->dateTime('Y-m-d', 'Europe/Ljubljana'),
                Tables\Columns\TextColumn::make('created_at')->label(__('admin.mcp.created_at'))
                    ->dateTime('Y-m-d H:i', 'Europe/Ljubljana'),
            ])
            ->actions([
                Tables\Actions\Action::make('revoke')
                    ->label(__('admin.mcp.revoke'))
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription(__('admin.mcp.revoke_confirm'))
                    ->authorize(fn (): bool => static::canAccess())
                    ->visible(fn (AdminMcpToken $record): bool => $record->revoked_at === null && $record->expires_at->isFuture())
                    ->action(function (AdminMcpToken $record): void {
                        $this->authorizeAccess();
                        $this->newToken = null;
                        $record->revoke();
                        Notification::make()->title(__('admin.mcp.revoked_done'))->success()->send();
                    }),
            ])
            ->emptyStateHeading(__('admin.mcp.empty'));
    }

    /**
     * The latest MCP requests (audit log).
     *
     * @return Collection<int, AdminMcpCall>
     */
    public function getCalls(): Collection
    {
        $this->authorizeAccess();

        return AdminMcpCall::query()->with('user')->orderByDesc('id')->limit(50)->get();
    }
}
