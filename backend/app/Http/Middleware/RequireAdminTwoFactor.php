<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Auth\TwoFactorService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * M0-16: /admin (Filament auth middleware, persistent — also Livewire updates) only
 * after the second factor of this session. A superadmin without 2FA is sent to set it
 * up first. Logout always works.
 */
class RequireAdminTwoFactor
{
    public function __construct(private readonly TwoFactorService $twoFactor) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');
        if (! config('auth.admin_two_factor') || ! $user instanceof User || ! $user->isSuperadmin()
            || $request->routeIs('filament.admin.auth.logout')
            || $this->twoFactor->passed($request, $user)) {
            return $next($request);
        }

        // A Livewire call can't follow a redirect into another page.
        if ($request->hasHeader('X-Livewire')) {
            abort(403, 'Second factor required.');
        }

        $request->session()->put('url.intended', $request->fullUrl());

        return redirect()->route($this->twoFactor->enabled($user) ? 'admin.two-factor.challenge' : 'admin.two-factor.setup');
    }
}
