<?php

namespace App\Providers\Filament;

use App\Filament\Auth\EditProfile;
use App\Filament\Pages\InvestorStats;
use App\Http\Controllers\Admin\SwitchAdminLocaleController;
use App\Http\Middleware\RequireAdminTwoFactor;
use App\Http\Middleware\SetAdminLocale;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            // Security fix 2026-12-05: own profile page (name, e-mail, new password) in the user
            // menu — a superadmin can rotate their own password without the repo / seeder;
            // a new e-mail / password needs the current password (security review 2026-12-06).
            ->profile(EditProfile::class, isSimple: false)
            ->brandName('PetPrep Admin')
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            // App\Filament\Pages\Dashboard replaces Filament's default dashboard; the
            // default Welcome / Filament info widgets are gone (David 2026-10-11).
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            // Investor statistics widgets (M5-10): registered as Livewire components only —
            // not panel widgets, so they stay off the operations dashboard.
            ->livewireComponents(InvestorStats::WIDGETS)
            // EN + SL (David 2026-10-11): switcher in the top bar and the user menu.
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn (): string => view('filament.components.locale-switcher')->render())
            ->userMenuItems([
                'locale' => MenuItem::make()
                    ->label(fn (): string => __('admin.locale.switch_to'))
                    ->icon('heroicon-o-language')
                    ->url(fn (): string => route('filament.admin.locale', ['locale' => app()->getLocale() === 'sl' ? 'en' : 'sl'])),
            ])
            ->authenticatedRoutes(function (): void {
                Route::get('locale/{locale}', SwitchAdminLocaleController::class)->name('locale');
            })
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                // Before DispatchServingFilamentEvent, so navigation is built in the right language.
                SetAdminLocale::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            // Again as persistent middleware: Livewire updates (polling widgets, form
            // saves) skip the list above, and a re-render must not fall back to English.
            ->middleware([SetAdminLocale::class], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
            ])
            // M0-16 (David 2026-12-06): second factor for every superadmin — persistent, so
            // Livewire updates are covered too.
            ->authMiddleware([
                RequireAdminTwoFactor::class,
            ], isPersistent: true)
            ->authGuard('web')
            // M5-T15: AI budget / fal balance warnings land in the bell (notifications table).
            ->databaseNotifications()
            ->databaseNotificationsPolling('60s');
    }
}
