<?php

namespace App\Providers;

use App\Models\GiftVoucher;
use App\Models\User;
use App\Services\Auth\WebParentSessionService;
use App\Services\BreedCatalogService;
use App\Services\FamilyService;
use App\Services\GameLoop\PetLoopGuard;
use App\Services\Media\MediaEntitlementService;
use App\Services\SystemHealth\ErrorRecorder;
use App\Support\ClientIp;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Http\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * POST /api/child/pin-login requests per IP per minute (M2-02).
     */
    public const PIN_LOGIN_PER_MINUTE = 10;

    /**
     * POST /api/register requests per IP (M2-10a).
     */
    public const REGISTER_PER_MINUTE = 5;

    public const REGISTER_PER_HOUR = 20;

    /** M2-11: POST /api/parent/children/{child}/device-session per parent. */
    public const CHILD_DEVICE_SESSION_PER_MINUTE = 20;

    /** M2-10c: POST /api/auth/social per IP. */
    public const SOCIAL_SIGN_IN_PER_MINUTE = 10;

    public const SOCIAL_SIGN_IN_PER_HOUR = 30;

    /** Brute-force guard of POST /api/login (David 2026-11-11): attempts per IP (IPv6 /64). */
    public const LOGIN_PER_MINUTE = 10;

    public const LOGIN_PER_HOUR = 30;

    /** M2-10b: POST /api/password/forgot per IP (IPv6 /64). */
    public const PASSWORD_FORGOT_PER_MINUTE = 5;

    public const PASSWORD_FORGOT_PER_HOUR = 20;

    /** M2-10b: POST /api/password/reset per IP (each code also dies after 5 wrong tries). */
    public const PASSWORD_RESET_PER_MINUTE = 10;

    public const PASSWORD_RESET_PER_HOUR = 30;

    /** M2-10b: POST /api/parent/email/verify per parent. */
    public const EMAIL_VERIFY_PER_MINUTE = 10;

    public const EMAIL_VERIFY_PER_HOUR = 30;

    /** Wrong passwords per account (normalised e-mail, any IP) per LOGIN_FAILURE_WINDOW_SECONDS before the account locks (PasswordLoginGuard). */
    public const LOGIN_PASSWORD_FAILURES = 5;

    public const LOGIN_FAILURE_WINDOW_SECONDS = 900;

    /**
     * Data exports per user per hour (M2-08).
     */
    public const ACCOUNT_EXPORT_PER_HOUR = 3;

    /** M6-S01: website gift voucher redemption, per IP (IPv6 /64). */
    public const GIFT_REDEEM_PER_MINUTE = 10;

    public const GIFT_REDEEM_PER_HOUR = 30;

    /** M6-S01: attempts on ONE code per hour, from any IP. */
    public const GIFT_REDEEM_PER_CODE_PER_HOUR = 10;

    /** M6-S01b: redeem attempts of ONE family (website sign-in token) per hour. */
    public const GIFT_REDEEM_PER_FAMILY_PER_HOUR = 20;

    /** M6-S01b: POST / DELETE /api/web/parent-session per IP (IPv6 /64). */
    public const WEB_SESSION_PER_MINUTE = 10;

    public const WEB_SESSION_PER_HOUR = 30;

    /** M6-S01b: wrong passwords per account (any IP) per 15 min before the web sign-in locks (WebParentSessionService). */
    public const WEB_SESSION_PASSWORD_FAILURES = 5;

    /**
     * Minimum password length for parent accounts (M2-10a).
     */
    public const PASSWORD_MIN_LENGTH = 10;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // M5-R06-01: one breed catalogue (memo) per request / queued job.
        $this->app->scoped(BreedCatalogService::class);
        // Frugal clips (QA #451 m5): the fresh switch read is memoised per job / request.
        $this->app->scoped(MediaEntitlementService::class);

        // System health (David 2026-10-19): one recorder per process (its
        // re-entry guard and failure pause must outlive a single job).
        $this->app->singleton(ErrorRecorder::class);

        // Game loop (David 2026-11-04): the per-run failure list of `pets:process-decay`
        // is shared by every per-pet loop of the tick (begin() / finish() in the command).
        $this->app->singleton(PetLoopGuard::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // No broadcasting model observers (M1-08): every PetUpdated is
        // emitted explicitly by the service that made the change, via
        // PetUpdated::afterCommit() — exactly one per state change.

        $this->registerErrorCapture();

        // Parent passwords (M2-10a): ≥ 10 characters, upper + lower case and
        // a digit. Deliberately no ->uncompromised(): it calls the external
        // HIBP API (no external HTTP during sign-up — DECISIONS 2026-10-05).
        Password::defaults(fn () => Password::min(self::PASSWORD_MIN_LENGTH)->mixedCase()->numbers());

        // Configure rate limiters (per Phase 7 engineering standards)
        // In testing, rate limits are set to unlimited to avoid
        // interfering with functional test assertions.
        RateLimiter::for('api', function (Request $request) {
            if (app()->environment('testing')) {
                return Limit::none();
            }

            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Push device registration (M3-02): once per session is normal; 10/min
        // per user absorbs retries without touching the shared `api` bucket.
        RateLimiter::for('devices', function (Request $request) {
            if (app()->environment('testing')) {
                return Limit::none();
            }

            return Limit::perMinute(10)->by('devices:'.($request->user()?->id ?: $request->ip()));
        });

        // Child care actions (M1-07): a child taps a few buttons a day and the
        // phone syncs steps every few minutes; 30/min per user is generous
        // and still stops a scripted loop.
        // Signed pet media (M4-05): players issue several range requests per
        // video; generous per-IP limit, still bounded.
        RateLimiter::for('media', function (Request $request) {
            if (app()->environment('testing')) {
                return Limit::none();
            }

            return Limit::perMinute(240)->by('media:'.ClientIp::rateLimitKey($request->ip()));
        });

        // Admin MCP server (David 2026-12-08): per client IP, before the token check.
        RateLimiter::for('admin-mcp', function (Request $request) {
            if (app()->environment('testing')) {
                return Limit::none();
            }

            return Limit::perMinute((int) config('admin_mcp.per_minute', 120))->by('admin-mcp:'.ClientIp::rateLimitKey($request->ip()));
        });

        RateLimiter::for('child-actions', function (Request $request) {
            if (app()->environment('testing')) {
                return Limit::none();
            }

            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });

        // M2-01d: generating a certificate renders a PDF (CPU) — 10 / min per parent.
        RateLimiter::for('certificates', function (Request $request) {
            if (app()->environment('testing')) {
                return Limit::none();
            }

            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('pairing', function (Request $request) {
            if (app()->environment('testing')) {
                return Limit::none();
            }

            return Limit::perMinute(5)->by($request->user()?->id ?: $request->ip());
        });

        // PIN-only child login (M2-02): unauthenticated, 6-digit space →
        // hard per-IP limit. Active in testing too (the suite strips the
        // throttle middleware; the limit test re-enables it). Failed
        // attempts are limited separately (per IP + global) in
        // ChildPinLoginService.
        RateLimiter::for('pin-login', function (Request $request) {
            // IPv6 keyed on its /64 prefix (ClientIp).
            return Limit::perMinute(self::PIN_LOGIN_PER_MINUTE)->by('pin-login:'.ClientIp::rateLimitKey($request->ip()));
        });

        // M5-05 app error reports: unauthenticated or any token. Per IP (IPv6
        // /64) and per signed-in user (a token only resolves the user here —
        // the route has no auth middleware). Live in testing too.
        RateLimiter::for('app-errors', function (Request $request) {
            $ip = 'app-errors:ip:'.ClientIp::rateLimitKey($request->ip());
            $user = $request->user('sanctum');
            if ($user === null) {
                // QA #375 M1: signed out = no user limit applies → tighter per IP.
                return [
                    Limit::perMinute((int) config('system_health.app_errors.anonymous_per_minute'))->by($ip.':anon:minute'),
                    Limit::perDay((int) config('system_health.app_errors.anonymous_per_day'))->by($ip.':anon:day'),
                ];
            }
            $perMinute = (int) config('system_health.app_errors.per_minute');

            return [
                Limit::perMinute($perMinute)->by($ip),
                Limit::perMinute($perMinute)->by('app-errors:user:'.$user->getAuthIdentifier()),
            ];
        });

        // M6-S03 partner inquiry form (petprep.si): unauthenticated, writes a row and posts to
        // Discord → 5 per hour per IP (IPv6 /64). Live in testing too (like register).
        RateLimiter::for('partner-inquiries', function (Request $request) {
            return Limit::perHour(5)->by('partner-inquiries:'.ClientIp::rateLimitKey($request->ip()));
        });

        // M6-S09 website shop: checkout 10 / min + 30 / h per IP (IPv6 /64); the thank-you
        // page polls the order (and downloads) 60 / min per IP. Live in testing.
        RateLimiter::for('shop-checkout', function (Request $request) {
            $key = 'shop-checkout:'.ClientIp::rateLimitKey($request->ip());

            return [Limit::perMinute(10)->by($key.':minute'), Limit::perHour(30)->by($key.':hour')];
        });
        RateLimiter::for('shop-order', function (Request $request) {
            return Limit::perMinute(60)->by('shop-order:'.ClientIp::rateLimitKey($request->ip()));
        });

        // M6-S05 parent e-mail on the page »Koliko dela je pes« (petprep.si; old pages, M6-S09): unauthenticated,
        // writes a contact + signup → 10 per hour per IP (IPv6 /64). Live in testing too.
        RateLimiter::for('summary-leads', function (Request $request) {
            return Limit::perHour(10)->by('summary-leads:'.ClientIp::rateLimitKey($request->ip()));
        });

        // M6-S09 every e-mail left on petprep.si (POST /api/email-signups): unauthenticated, adds a
        // signup row → 20 per hour per IP (IPv6 /64). The address is only the key. Live in testing too.
        RateLimiter::for('email-signups', function (Request $request) {
            return Limit::perHour(20)->by('email-signups:'.ClientIp::rateLimitKey($request->ip()));
        });

        // M6-S06 breed quiz counters (petprep.si): unauthenticated, upserts counters →
        // 60 per hour per IP (IPv6 /64). The address is only the key. Live in testing too.
        RateLimiter::for('breed-quiz-events', function (Request $request) {
            return Limit::perHour(60)->by('breed-quiz-events:'.ClientIp::rateLimitKey($request->ip()));
        });

        // Parent self-registration (M2-10a): unauthenticated, creates rows →
        // 5 per minute and 20 per hour per IP (IPv6 /64). Live in testing too
        // (like pin-login); tests that register more often vary the IP.
        RateLimiter::for('register', function (Request $request) {
            $key = 'register:'.ClientIp::rateLimitKey($request->ip());

            return [
                Limit::perMinute(self::REGISTER_PER_MINUTE)->by($key.':minute'),
                Limit::perHour(self::REGISTER_PER_HOUR)->by($key.':hour'),
            ];
        });

        // Parent sign-in with Google / Apple (M2-10c): unauthenticated, may
        // create rows and fetch the provider's keys → 10 per minute and 30 per
        // hour per IP (IPv6 /64). Live in testing too (like register).
        RateLimiter::for('social', function (Request $request) {
            $key = 'social:'.ClientIp::rateLimitKey($request->ip());

            return [
                Limit::perMinute(self::SOCIAL_SIGN_IN_PER_MINUTE)->by($key.':minute'),
                Limit::perHour(self::SOCIAL_SIGN_IN_PER_HOUR)->by($key.':hour'),
            ];
        });

        // Parent / legacy password sign-in (David 2026-11-11): unauthenticated, bcrypt per call →
        // 10 per minute and 30 per hour per IP (IPv6 /64). Standard Laravel 429 + Retry-After
        // (old app builds show their generic "sign-in failed"). The per-account lockout lives in
        // PasswordLoginGuard. Live in testing (like register).
        RateLimiter::for('login', function (Request $request) {
            $key = 'login:'.ClientIp::rateLimitKey($request->ip());

            return [
                Limit::perMinute(self::LOGIN_PER_MINUTE)->by($key.':minute'),
                Limit::perHour(self::LOGIN_PER_HOUR)->by($key.':hour'),
            ];
        });

        // M2-10b forgotten password: public, may queue an e-mail → per IP (IPv6 /64). Live in
        // testing (like login). The per-account send limit lives in AuthCodeService.
        RateLimiter::for('password-forgot', function (Request $request) {
            $key = 'password-forgot:'.ClientIp::rateLimitKey($request->ip());

            return [
                Limit::perMinute(self::PASSWORD_FORGOT_PER_MINUTE)->by($key.':minute'),
                Limit::perHour(self::PASSWORD_FORGOT_PER_HOUR)->by($key.':hour'),
            ];
        });
        RateLimiter::for('password-reset', function (Request $request) {
            $key = 'password-reset:'.ClientIp::rateLimitKey($request->ip());

            return [
                Limit::perMinute(self::PASSWORD_RESET_PER_MINUTE)->by($key.':minute'),
                Limit::perHour(self::PASSWORD_RESET_PER_HOUR)->by($key.':hour'),
            ];
        });
        // M2-10b e-mail confirmation code tries, per parent.
        RateLimiter::for('email-verify', function (Request $request) {
            $key = 'email-verify:'.($request->user()?->id ?? ClientIp::rateLimitKey($request->ip()));

            return [
                Limit::perMinute(self::EMAIL_VERIFY_PER_MINUTE)->by($key.':minute'),
                Limit::perHour(self::EMAIL_VERIFY_PER_HOUR)->by($key.':hour'),
            ];
        });

        // Website gift voucher redemption (M6-S01, CONTRACT §2.3): public → 10 / min +
        // 30 / h per IP (IPv6 /64) and 10 / h per code (any IP).
        // Live in testing (like register).
        RateLimiter::for('gift-redeem', function (Request $request) {
            $key = 'gift-redeem:'.ClientIp::rateLimitKey($request->ip());
            $tooMany = fn (Request $request, array $headers) => response()->json([
                'error' => 'rate_limited',
                'message' => 'Too many attempts. Please try again later.',
            ], 429, $headers);

            $limits = [
                Limit::perMinute(self::GIFT_REDEEM_PER_MINUTE)->by($key.':minute')->response($tooMany),
                Limit::perHour(self::GIFT_REDEEM_PER_HOUR)->by($key.':hour')->response($tooMany),
            ];
            $code = $request->input('code');
            if (is_string($code) && trim($code) !== '') {
                $limits[] = Limit::perHour(self::GIFT_REDEEM_PER_CODE_PER_HOUR)
                    ->by('gift-redeem:code:'.hash('sha256', GiftVoucher::canonical($code)))
                    ->response($tooMany);
            }
            // M6-S01b: per family — only for a website sign-in token whose user has a family
            // (anything else gets 401 / 403 from RequireWebSession next anyway).
            $user = $request->bearerToken() !== null ? Auth::guard('sanctum')->user() : null;
            if ($user instanceof User && WebParentSessionService::isWebToken($user->currentAccessToken())) {
                $family = app(FamilyService::class)->familyOf($user);
                if ($family !== null) {
                    $limits[] = Limit::perHour(self::GIFT_REDEEM_PER_FAMILY_PER_HOUR)
                        ->by('gift-redeem:family:'.$family->id)
                        ->response($tooMany);
                }
            }

            return $limits;
        });

        // Website sign-in on the gift redeem page (M6-S01b, CONTRACT_WEB_SIGNIN §1.5): both
        // routes, 10 / min + 30 / h per IP (IPv6 /64). The per-account password lock lives in
        // WebParentSessionService. Live in testing (like register).
        RateLimiter::for('web-session', function (Request $request) {
            $key = 'web-session:'.ClientIp::rateLimitKey($request->ip());
            $tooMany = fn (Request $request, array $headers) => response()->json([
                'error' => 'rate_limited',
                'message' => 'Too many attempts. Please try again later.',
            ], 429, $headers);

            return [
                Limit::perMinute(self::WEB_SESSION_PER_MINUTE)->by($key.':minute')->response($tooMany),
                Limit::perHour(self::WEB_SESSION_PER_HOUR)->by($key.':hour')->response($tooMany),
            ];
        });

        // Profile switching on one phone (M2-11): a parent switches a few times a
        // day; 20 / min per parent stops a loop from churning child tokens. Live
        // in testing (like register).
        RateLimiter::for('child-device-session', function (Request $request) {
            return Limit::perMinute(self::CHILD_DEVICE_SESSION_PER_MINUTE)
                ->by('child-device-session:'.($request->user()?->id ?: ClientIp::rateLimitKey($request->ip())));
        });

        // Second-parent invite codes (M2-01): a parent needs one or two;
        // 10 per hour per account stops code farming. Wrong codes on
        // join-family are limited separately in FamilyInviteService.
        // Data export (M2-08): builds the whole family synchronously → 3 per
        // hour per user. Live in testing.
        RateLimiter::for('account-export', function (Request $request) {
            return Limit::perHour(self::ACCOUNT_EXPORT_PER_HOUR)
                ->by('account-export:'.($request->user()?->id ?: ClientIp::rateLimitKey($request->ip())));
        });

        // David 2026-11-22: GET /api/app-features (public booleans) — 60 / min per IP.
        RateLimiter::for('app-features', function (Request $request) {
            if (app()->environment('testing')) {
                return Limit::none();
            }

            return Limit::perMinute(60)->by('app-features:'.ClientIp::rateLimitKey($request->ip()));
        });

        // VALIDATION_PLAN §4.1 / §4.4 (David 2026-11-21): dashboard opens 30 / min per parent
        // (the server keeps ≤ 1 row per 30 min anyway); the Phase-2 fake door 10 / min per parent.
        RateLimiter::for('dashboard-opens', function (Request $request) {
            if (app()->environment('testing')) {
                return Limit::none();
            }

            return Limit::perMinute(30)->by('dashboard-opens:'.($request->user()?->id ?: ClientIp::rateLimitKey($request->ip())));
        });

        RateLimiter::for('phase2-interest', function (Request $request) {
            if (app()->environment('testing')) {
                return Limit::none();
            }

            return Limit::perMinute(10)->by('phase2-interest:'.($request->user()?->id ?: ClientIp::rateLimitKey($request->ip())));
        });

        RateLimiter::for('family-invites', function (Request $request) {
            if (app()->environment('testing')) {
                return Limit::none();
            }

            return Limit::perHour(10)->by($request->user()?->id ?: $request->ip());
        });
    }

    /**
     * System health (David 2026-10-19): error-level log lines go to
     * `system_errors` as well (reported exceptions come through the handler,
     * bootstrap/app.php), and the recorder learns which job / command is
     * running so a row says where it happened.
     */
    private function registerErrorCapture(): void
    {
        Event::listen(MessageLogged::class, function (MessageLogged $event): void {
            // Cheap filter first: debug / info / warning lines never reach the recorder.
            if (! config('system_health.capture_enabled', true)
                || ! in_array($event->level, (array) config('system_health.capture_log_levels', []), true)) {
                return;
            }
            app(ErrorRecorder::class)->recordLog((string) $event->level, (string) $event->message, $event->context);
        });
        Event::listen(JobProcessing::class, function (JobProcessing $event): void {
            app(ErrorRecorder::class)->jobStarted($event->job->resolveName());
        });
        Event::listen(JobProcessed::class, fn () => app(ErrorRecorder::class)->jobEnded());
        Event::listen(Looping::class, fn () => app(ErrorRecorder::class)->jobEnded());
        Event::listen(CommandStarting::class, function (CommandStarting $event): void {
            app(ErrorRecorder::class)->commandStarted($event->command);
        });
    }
}
