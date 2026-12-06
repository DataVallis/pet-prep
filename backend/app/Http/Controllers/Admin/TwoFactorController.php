<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\TwoFactorService;
use App\Support\Auth\Totp;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * M0-16: set-up and challenge pages of the admin second factor (plain Blade, outside
 * the Filament panel so the panel's 2FA middleware can't loop on them).
 */
class TwoFactorController extends Controller
{
    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 300;

    /**
     * Security review 2026-12-06: a second, long window. 5 / 5 min alone still let a
     * password holder try ~1,440 codes a day (≈ 1 % chance a week with the ±1 step
     * window); 20 wrong codes a day caps that at a few in a million per day.
     */
    public const MAX_DAILY_FAILURES = 20;

    public const DAILY_DECAY_SECONDS = 86400;

    public function __construct(private readonly TwoFactorService $twoFactor) {}

    public function setupForm(Request $request): View|RedirectResponse
    {
        $user = $this->superadmin($request);
        if ($user === null) {
            return redirect('/admin/login');
        }
        if ($this->twoFactor->enabled($user)) {
            return redirect()->route('admin.two-factor.challenge');
        }
        $secret = $this->twoFactor->setupSecret($request);
        $uri = Totp::uri($secret, (string) $user->email);

        return view('admin.two-factor-setup', [
            'secret' => trim(chunk_split($secret, 4, ' ')),
            'uri' => $uri,
            'qrSvg' => $this->qrSvg($uri),
        ]);
    }

    public function setup(Request $request): View|RedirectResponse
    {
        $user = $this->superadmin($request);
        if ($user === null) {
            return redirect('/admin/login');
        }
        if ($this->twoFactor->enabled($user)) {
            return redirect()->route('admin.two-factor.challenge');
        }
        $request->validate(['code' => ['required', 'string', 'max:20']]);
        if ($response = $this->throttled($user)) {
            return $response;
        }

        $codes = $this->twoFactor->confirm($request, $user, (string) $request->input('code'));
        if ($codes === null) {
            $this->recordFailure($request, $user, 'setup');

            return back()->withErrors(['code' => 'Koda ni pravilna. / Wrong code.']);
        }
        RateLimiter::clear($this->key($user));

        return view('admin.two-factor-recovery', ['codes' => $codes, 'next' => $request->session()->pull('url.intended', '/admin')]);
    }

    public function challengeForm(Request $request): View|RedirectResponse
    {
        $user = $this->superadmin($request);
        if ($user === null) {
            return redirect('/admin/login');
        }
        if (! $this->twoFactor->enabled($user)) {
            return redirect()->route('admin.two-factor.setup');
        }

        return view('admin.two-factor-challenge');
    }

    public function challenge(Request $request): RedirectResponse
    {
        $user = $this->superadmin($request);
        if ($user === null) {
            return redirect('/admin/login');
        }
        $request->validate(['code' => ['required', 'string', 'max:20']]);
        if ($response = $this->throttled($user)) {
            return $response;
        }

        if (! $this->twoFactor->verify($user, (string) $request->input('code'))) {
            $this->recordFailure($request, $user, 'challenge');

            return back()->withErrors(['code' => 'Koda ni pravilna. / Wrong code.']);
        }
        RateLimiter::clear($this->key($user));
        $request->session()->regenerate();
        $this->twoFactor->markPassed($request, $user);

        return redirect()->to($request->session()->pull('url.intended', '/admin'));
    }

    private function superadmin(Request $request): ?User
    {
        $user = Auth::guard('web')->user();

        return $user instanceof User && $user->isSuperadmin() ? $user : null;
    }

    private function key(User $user): string
    {
        return TwoFactorService::throttleKeys($user)[0];
    }

    private function dailyKey(User $user): string
    {
        return TwoFactorService::throttleKeys($user)[1];
    }

    /**
     * A wrong code means someone holds this superadmin's password (or mistyped):
     * counted in both windows and logged (user id + IP), so a guess run shows up in
     * the logs. The daily counter is never cleared by a right code.
     */
    private function recordFailure(Request $request, User $user, string $stage): void
    {
        RateLimiter::hit($this->key($user), self::DECAY_SECONDS);
        $daily = RateLimiter::hit($this->dailyKey($user), self::DAILY_DECAY_SECONDS);
        Log::warning('Admin 2FA: wrong code', [
            'user_id' => $user->getKey(),
            'stage' => $stage,
            'ip' => $request->ip(),
            'failures_today' => $daily,
        ]);
    }

    private function throttled(User $user): ?RedirectResponse
    {
        foreach ([[$this->key($user), self::MAX_ATTEMPTS], [$this->dailyKey($user), self::MAX_DAILY_FAILURES]] as [$key, $max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $seconds = RateLimiter::availableIn($key);

                return back()->withErrors(['code' => "Preveč poskusov — počakaj {$seconds} s. / Too many attempts."]);
            }
        }

        return null;
    }

    /**
     * QR code of the otpauth URI, rendered on the server as inline SVG so the
     * secret never leaves this response (no third-party QR service).
     */
    private function qrSvg(string $uri): string
    {
        $writer = new Writer(new ImageRenderer(
            new RendererStyle(220, 2),
            new SvgImageBackEnd,
        ));

        $svg = $writer->writeString($uri);

        // Drop the XML prolog so the SVG can be inlined in HTML.
        return (string) preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg);
    }
}
