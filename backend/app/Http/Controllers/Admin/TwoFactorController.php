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
            RateLimiter::hit($this->key($user), self::DECAY_SECONDS);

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
            RateLimiter::hit($this->key($user), self::DECAY_SECONDS);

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
        return 'admin-2fa:'.$user->getKey();
    }

    private function throttled(User $user): ?RedirectResponse
    {
        if (! RateLimiter::tooManyAttempts($this->key($user), self::MAX_ATTEMPTS)) {
            return null;
        }
        $seconds = RateLimiter::availableIn($this->key($user));

        return back()->withErrors(['code' => "Preveč poskusov — počakaj {$seconds} s. / Too many attempts."]);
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
