<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccountEmailController;
use App\Http\Controllers\AppErrorController;
use App\Http\Controllers\AppFeaturesController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BreedController;
use App\Http\Controllers\BreedFactController;
use App\Http\Controllers\BreedQuizEventController;
use App\Http\Controllers\CareReminderController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\ChapterController;
use App\Http\Controllers\ChildAuthController;
use App\Http\Controllers\ChildChapterWishController;
use App\Http\Controllers\ChildContractController;
use App\Http\Controllers\ChildHolidayController;
use App\Http\Controllers\ChildPetController;
use App\Http\Controllers\ChildProfileController;
use App\Http\Controllers\ChildRealPetController;
use App\Http\Controllers\ChildRecoveryController;
use App\Http\Controllers\ChildReportController;
use App\Http\Controllers\ChildSettingsController;
use App\Http\Controllers\ChildSituationController;
use App\Http\Controllers\ChildVetCheckupController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\EmailSignupController;
use App\Http\Controllers\FalAiWebhookController;
use App\Http\Controllers\FamilyController;
use App\Http\Controllers\GiftVoucherController;
use App\Http\Controllers\PairingController;
use App\Http\Controllers\ParentDashboardController;
use App\Http\Controllers\ParentHolidayController;
use App\Http\Controllers\ParentSettingsController;
use App\Http\Controllers\ParentValidationController;
use App\Http\Controllers\PartnerInquiryController;
use App\Http\Controllers\PetGrowthController;
use App\Http\Controllers\PetMediaController;
use App\Http\Controllers\PetNameController;
use App\Http\Controllers\PetQuietHoursController;
use App\Http\Controllers\PetRestartController;
use App\Http\Controllers\PetTimezoneController;
use App\Http\Controllers\QuietHoursController;
use App\Http\Controllers\RealPetAssistantController;
use App\Http\Controllers\RealPetController;
use App\Http\Controllers\RevenueCatWebhookController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\StoryController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\SummaryLeadController;
use App\Http\Controllers\TimeFormatController;
use App\Http\Controllers\WebParentSessionController;
use App\Http\Controllers\WishController;
use App\Http\Middleware\LimitRequestBody;
use App\Http\Middleware\RequireWebSession;
use App\Http\Middleware\VerifyRevenueCatWebhook;
use App\Http\Middleware\VerifyStripeWebhook;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authentication Endpoints (public — no Sanctum token required)
|--------------------------------------------------------------------------
*/
// Brute-force guard (David 2026-11-11): per-IP throttle (10/min, 30/h) + per-account
// lockout (5 wrong passwords / 15 min) in PasswordLoginGuard → 429.
Route::post('login', [AuthController::class, 'login'])
    ->middleware('throttle:login');

// M2-10a: parent self-registration (e-mail + password) → parent + own family
// + parent token. Per-IP throttle (5/min, 20/h).
Route::post('register', [AuthController::class, 'register'])
    ->middleware('throttle:register');

// M2-10b: forgotten password — a 6-digit e-mail code, then the new password. Always the same
// answer for step 1 (no enumeration). Per-IP throttles (forgot 5/min + 20/h, reset 10/min + 30/h).
Route::post('password/forgot', [AccountEmailController::class, 'forgot'])
    ->middleware('throttle:password-forgot');
Route::post('password/reset', [AccountEmailController::class, 'reset'])
    ->middleware('throttle:password-reset');

// M2-10c: parent sign-in / sign-up with a Google or Apple ID token (verified
// against the provider's keys). Per-IP throttle (10/min, 30/h).
Route::post('auth/social', [AuthController::class, 'social'])
    ->middleware('throttle:social');

// M2-02: a child signs in with the one-time PIN their parent generated for
// their profile (no e-mail / password). Hard per-IP throttle on the route +
// failed-attempt lockouts (per IP and global) in ChildPinLoginService.
Route::post('child/pin-login', [ChildAuthController::class, 'pinLogin'])
    ->middleware('throttle:pin-login');

// M6-S01b: website sign-in of a parent on petprep.si's gift redeem page (password /
// Google / Apple, existing parents only, never creates or links an account) → a
// 15-minute token with the single ability `gift:redeem`. Per-IP throttle (10 / min,
// 30 / h) + per-account password lockout in WebParentSessionService.
Route::post('web/parent-session', [WebParentSessionController::class, 'store'])
    ->middleware('throttle:web-session')->name('web.parent-session.store');
Route::delete('web/parent-session', [WebParentSessionController::class, 'destroy'])
    ->middleware('throttle:web-session')->name('web.parent-session.destroy');

// Website gift voucher redemption (M6-S01 / S01b): called by petprep.si from the browser
// (CORS framework default) with the website sign-in token ONLY (RequireWebSession — app
// tokens get 401); rate limited per IP, per code and per family.
Route::post('gift/redeem', [GiftVoucherController::class, 'redeem'])
    ->middleware(['throttle:gift-redeem', RequireWebSession::class])->name('gift.redeem');

// M6-S09: website shop (Stripe Managed Payments). Checkout: public, per-IP throttle;
// 503 while the product's admin switch is off. Order: the thank-you page reads the paid
// order by its Checkout Session id (fulfils it when the webhook is late). Download:
// signed, expiring links of a paid order's files.
Route::post('shop/checkout', [ShopController::class, 'checkout'])
    ->middleware('throttle:shop-checkout')->name('shop.checkout');
Route::get('shop/orders/{session}', [ShopController::class, 'order'])
    ->middleware('throttle:shop-order')->where('session', 'cs_[A-Za-z0-9_]{10,250}')->name('shop.order');
Route::get('shop/downloads/{order}/{locale}', [ShopController::class, 'download'])
    ->middleware(['signed', 'throttle:shop-order'])->where(['order' => '[0-9]+', 'locale' => '[a-z]{2}'])->name('shop.download');
Route::get('shop/sample/{locale}', [ShopController::class, 'sample'])
    ->middleware(['signed', 'throttle:shop-order'])->where('locale', '[a-z]{2}')->name('shop.sample');

// David 2026-11-22: public product switches for the signed-out app (booleans only), 60 / min per IP.
Route::get('app-features', [AppFeaturesController::class, 'show'])
    ->middleware('throttle:app-features');

// M6-S03: partner inquiry form of petprep.si/partners. Public; per-IP throttle (5 / hour);
// 503 while the superadmin switch »Partner inquiries« is off.
Route::post('partner-inquiries', [PartnerInquiryController::class, 'store'])
    ->middleware('throttle:partner-inquiries');

// M6-S09: EVERY e-mail left on petprep.si (newsletter / early access; calculator, quiz, forms) with
// consent, source, page and targeting context → email_contacts + email_signups. Public; per-IP
// throttle (20 / hour); 204; no e-mail is sent, no IP stored.
Route::post('email-signups', [EmailSignupController::class, 'store'])
    ->middleware('throttle:email-signups');

// M6-S05: optional parent e-mail (with consent) on the petprep.si page »Koliko dela je pes«. KEPT for
// old cached pages (M6-S09): writes into email_contacts / email_signups like email-signups.
// Public; per-IP throttle (10 / hour); no e-mail is sent.
Route::post('summary-leads', [SummaryLeadController::class, 'store'])
    ->middleware('throttle:summary-leads');

// M6-S06: anonymous counters of the petprep.si breed quiz (BREED_QUIZ_SPEC §8). Public,
// per-IP throttle (60 / hour), no IP / cookie stored, 204.
Route::post('breed-quiz/events', [BreedQuizEventController::class, 'store'])
    ->middleware('throttle:breed-quiz-events');

// M5-05: crash / render-error reports from the app, with or without a token
// (a token only gives the role; an invalid one is ignored, never a 401).
// Throttled per IP (IPv6 /64; tighter when signed out) and per signed-in user;
// body ≤ 16 KB (checked before the throttle so oversized bodies are not parsed).
Route::post('app-errors', [AppErrorController::class, 'store'])
    ->middleware([LimitRequestBody::class.':'.config('system_health.app_errors.max_body_bytes', 16384), 'throttle:app-errors']);

/*
|--------------------------------------------------------------------------
| Authenticated Endpoints
|--------------------------------------------------------------------------
*/
// M6-S01b (W2): `ability:parent,child` — app tokens (parent, child, legacy ['*']) pass
// unchanged; a website `gift:redeem` token never does.
Route::middleware(['auth:sanctum', 'ability:parent,child'])->group(function () {
    Route::get('user', [AuthController::class, 'user']);
    // David 2026-11-16: own 12 / 24 h clock choice (auto | 24h | 12h).
    Route::put('user/time-format', [TimeFormatController::class, 'update']);
    Route::post('logout', [AuthController::class, 'logout']);

    // M3-02: push devices (parent or child token). Unregister takes the Expo
    // token in the body (PR #35 review: never in a URL / access log).
    // Own bucket (hotfix 2026-10-06): a looping client (iOS token echo, app
    // 1.24.4) must never exhaust the shared `api` budget for the pet state.
    Route::middleware('throttle:devices')->group(function () {
        Route::post('devices', [DeviceController::class, 'store']);
    });
    // Logout's unregister must never be starved by a looping register.
    Route::post('devices/unregister', [DeviceController::class, 'unregister'])
        ->middleware('throttle:api');
});

/*
|--------------------------------------------------------------------------
| Webhook Endpoints (no user auth — fal.ai: ED25519 signature; RevenueCat: bearer secret)
|--------------------------------------------------------------------------
*/
Route::post('webhooks/fal-ai', [FalAiWebhookController::class, 'handle'])
    ->middleware('throttle:api');

// M3-08: fails closed (no REVENUECAT_WEBHOOK_SECRET → 503), auth before validation.
Route::post('webhooks/revenuecat', [RevenueCatWebhookController::class, 'handle'])
    ->middleware(['throttle:api', VerifyRevenueCatWebhook::class]);

// Stripe webhook (M6-S09 website shop): Stripe-Signature (HMAC-SHA256 of "<t>.<raw body>",
// 5-minute tolerance); fails closed without STRIPE_WEBHOOK_SECRET (503).
Route::post('webhooks/stripe', [StripeWebhookController::class, 'handle'])
    ->middleware(['throttle:api', VerifyStripeWebhook::class]);

/*
|--------------------------------------------------------------------------
| Pet media (M4-05) — signed, expiring URLs from the pet state; no bearer needed
|--------------------------------------------------------------------------
| Players (expo-video / expo-image) fetch these without headers. The signature
| is relative (survives the reverse proxy); a request with a Sanctum token is
| additionally checked against PetPolicy::listen in the controller.
| Ids are numeric (whereNumber): anything else is a 404 before the model
| lookup, never a 500 from PostgreSQL's bigint cast (prod error 2026-12-18:
| a crawler requested `media/{$old-` scraped from a test file).
*/
Route::get('media/{media}', [PetMediaController::class, 'show'])
    ->whereNumber('media')
    ->middleware(['signed:relative', 'throttle:media'])
    ->name('media.show');
// School smooth playback (David 2026-10-28): ffmpeg-derived school clips (loops, release) of a phase slot.
Route::get('media/{media}/derived/{key}', [PetMediaController::class, 'showDerived'])
    ->whereNumber('media')
    ->where('key', '[a-z_]{1,64}')
    ->middleware(['signed:relative', 'throttle:media'])
    ->name('media.derived');
// M6-W03 »Želje« item content: catalogue pictures (no pet — product pictures, no child data) and
// a pet's item pictures / clips (`pet` in the signed query; a token must be allowed to listen to it).
Route::get('media/items/{itemMedia}', [PetMediaController::class, 'showItem'])
    ->whereNumber('itemMedia')
    ->middleware(['signed:relative', 'throttle:media'])
    ->name('media.item');
// David 2026-11-04: an item file waiting for its check (StillQualityService) — fal's vision model and the superadmin.
Route::get('media/items/{itemMedia}/candidate', [PetMediaController::class, 'showItemCandidate'])
    ->whereNumber('itemMedia')
    ->middleware(['signed:relative', 'throttle:media'])
    ->name('media.item-candidate');
// David 2026-11-19: an item clip's contact sheet for its AI realism check (fal's vision model).
Route::get('media/item-quality-sheets/{check}', [PetMediaController::class, 'showItemQualitySheet'])
    ->whereNumber('check')
    ->middleware(['signed:relative', 'throttle:media'])
    ->name('media.item-quality-sheet');
// M5-R04 growth album: archived reference images of earlier life stages.
Route::get('media/history/{history}', [PetMediaController::class, 'showHistory'])
    ->whereNumber('history')
    ->middleware(['signed:relative', 'throttle:media'])
    ->name('media.history.show');
// Quality check (David 2026-10-23): a clip's contact sheet for the vision model (via fal) and /admin.
Route::get('media/quality-sheets/{check}', [PetMediaController::class, 'showQualitySheet'])
    ->whereNumber('check')
    ->middleware(['signed:relative', 'throttle:media'])
    ->name('media.quality-sheet');
// QA #363 M3: a slot's quality-check candidate clip, for the superadmin's »Approve anyway«.
Route::get('media/candidates/{media}', [PetMediaController::class, 'showCandidate'])
    ->whereNumber('media')
    ->middleware(['signed:relative', 'throttle:media'])
    ->name('media.candidate');
// Frugal clips (David 2026-10-30): zero-cost previews from `media:frugal-preview` — URLs issued only to a superadmin.
Route::get('media/{media}/frugal-preview/{key}', [PetMediaController::class, 'showFrugalPreview'])
    ->whereNumber('media')
    ->where('key', '[a-z_]{1,64}')
    ->middleware(['signed:relative', 'throttle:media'])
    ->name('media.frugal-preview');
// M2-01d: Responsibility Certificate PDF (parents of the family + the child of the row).
Route::get('certificates/{certificate}/pdf', [CertificateController::class, 'pdf'])
    ->middleware(['signed:relative', 'throttle:media'])
    ->name('certificates.pdf');

/*
|--------------------------------------------------------------------------
| Parent Endpoints — token ability `parent` (M2-03; legacy '*' tokens pass)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'ability:parent', 'throttle:api'])
    ->prefix('parent')
    ->group(function () {
        // M2-10b: confirm the parent's e-mail with a 6-digit code (send limits in AuthCodeService).
        Route::post('email/verification', [AccountEmailController::class, 'sendVerification']);
        Route::post('email/verify', [AccountEmailController::class, 'verify'])
            ->middleware('throttle:email-verify');
        // Child profiles without e-mail (M2-02): create, sign out devices.
        Route::post('children', [ChildProfileController::class, 'store'])
            ->middleware('throttle:pairing');
        Route::delete('children/{child}/tokens', [ChildProfileController::class, 'revokeTokens']);
        // M5-T12 / M5-T11: child settings set by a parent — adapted mode (wheelchair pushes
        // instead of steps) and »Prikaz: Video / Slika«.
        Route::patch('children/{child}/settings', [ChildProfileController::class, 'updateSettings']);
        // M5-T12 (David 2026-10-21): the parent logs walk minutes for a child in adapted mode.
        Route::post('children/{child}/walks', [ChildProfileController::class, 'logWalk']);
        // M2-11: profile switching on one phone — the parent opens the child's
        // profile here (child token, no PIN). Own limiter (20 / min per parent).
        Route::post('children/{child}/device-session', [ChildAuthController::class, 'deviceSession'])
            ->middleware('throttle:child-device-session');
        // M2-07: a new pet for a child after game over (or join an active pet) — no PIN.
        Route::post('children/{child}/new-pet', [PetRestartController::class, 'store'])
            ->middleware('throttle:pairing');
        // M2-08: delete a child profile (password + confirm), irreversible.
        // Wrong passwords are limited in AccountDeletionService (5 / 15 min per
        // user and scope; only failures count).
        Route::delete('children/{child}', [ChildProfileController::class, 'destroy']);

        // M2-08: the parent's own account — delete (last parent → whole
        // family) and GDPR data export (JSON download).
        Route::post('account/delete', [AccountController::class, 'destroy']);
        Route::get('account/export', [AccountController::class, 'export'])
            ->middleware('throttle:account-export');
        // Care Score / routine report of one child (M2-05 / M2-06).
        Route::get('children/{child}/report', [ChildReportController::class, 'show']);
        // Growth album of one pet of the family (M5-R04): pictures across life stages.
        Route::get('pets/{pet}/growth', [PetGrowthController::class, 'parent']);
        // Optional pet name (M5-R08): set / change / clear, any parent of the family.
        Route::patch('pets/{pet}/name', [PetNameController::class, 'update']);

        // Generate a 6-digit one-time child PIN (throttled more aggressively).
        // child_id (M2-02) = PIN login for that child profile; without it the
        // deprecated flow (child signed in with e-mail → POST /api/child/pair).
        // Optional pet_id = the child joins that pet (shared pet, M2-01).
        Route::post('generate-pin', [PairingController::class, 'generatePin'])
            ->middleware('throttle:pairing');

        // Second parent (M2-01): invite code → join the family.
        Route::post('invite-parent', [FamilyController::class, 'invite'])
            ->middleware('throttle:family-invites');
        Route::post('join-family', [FamilyController::class, 'join'])
            ->middleware('throttle:pairing');

        // Dashboard & metrics
        Route::get('dashboard', [ParentDashboardController::class, 'dashboard']);
        Route::get('activities', [ParentDashboardController::class, 'activities']);
        // VALIDATION_PLAN §4.1 / §4.4 (David 2026-11-21): dashboard opens (H6, ≤ 1 row per
        // parent per 30 min) and the Phase-2 fake door »Dobili smo pravo žival« (H7).
        Route::post('dashboard-opened', [ParentValidationController::class, 'dashboardOpened'])
            ->middleware('throttle:dashboard-opens');
        Route::post('phase2-interest/viewed', [ParentValidationController::class, 'phase2Viewed'])
            ->middleware('throttle:phase2-interest');
        Route::post('phase2-interest', [ParentValidationController::class, 'phase2Submit'])
            ->middleware('throttle:phase2-interest');

        // Controls & interventions
        Route::post('hard-stop', [ParentDashboardController::class, 'toggleHardStop']);

        // Quiet Hours management
        Route::get('quiet-hours', [QuietHoursController::class, 'show']);
        Route::put('quiet-hours', [QuietHoursController::class, 'update']);

        // Family settings (timezone, M1-03)
        Route::put('settings', [ParentSettingsController::class, 'update']);
        // VALIDATION_PLAN §4.1 (David 2026-11-21): same handler; also takes the one-time
        // »Kje ste izvedeli za PetPrep?« answer (acquisition_source / acquisition_detail).
        Route::patch('settings', [ParentSettingsController::class, 'patch']);
        // Time zone per pet (David 2026-11-09): own zone or back to the family zone.
        Route::put('pets/{pet}/timezone', [PetTimezoneController::class, 'update'])->whereNumber('pet');
        // Quiet hours per pet (David 2026-11-16): own schedule or back to the family's.
        Route::put('pets/{pet}/quiet-hours', [PetQuietHoursController::class, 'update'])->whereNumber('pet');

        // 12-week challenge billing (M3-11, PAYMENTS_SPEC): unused purchases + pet
        // payment status; assign a purchase (challenge credit) to a pet.
        Route::get('billing', [BillingController::class, 'index']);
        Route::post('pets/{pet}/challenge/activate', [BillingController::class, 'activate']);
        // M6-U01 (FREE_PET_UPGRADE_SPEC §5.3): which pet the next store purchase is for (before the store sheet).
        Route::post('pets/{pet}/challenge/intent', [BillingController::class, 'intent']);
        // M6-N03: a holiday with a pet-sitter.
        Route::get('pets/{pet}/holiday', [ParentHolidayController::class, 'show']);
        Route::post('pets/{pet}/holiday', [ParentHolidayController::class, 'store']);
        Route::delete('pets/{pet}/holiday', [ParentHolidayController::class, 'destroy']);
        // Chapters (CHAPTERS_SPEC, David 2026-12-05): the pet's chapter card + starting chapter 2 »Najstnik».
        Route::get('pets/{pet}/chapters', [ChapterController::class, 'show']);
        Route::post('pets/{pet}/chapters/start', [ChapterController::class, 'start']);
        // M6-C03: the parent's »Ne zdaj« on the child's chapter wish + the reminders switch.
        Route::post('pets/{pet}/chapters/wish/decline', [ChapterController::class, 'declineWish']);
        Route::put('pets/{pet}/chapters/reminders', [ChapterController::class, 'reminders']);
        // M6-C08 (CHAPTERS_SPEC §4a): the closing screen »Vajina zgodba« and its four paths.
        Route::get('pets/{pet}/story', [StoryController::class, 'show']);
        Route::put('pets/{pet}/story', [StoryController::class, 'choose']);
        Route::post('pets/{pet}/story/opened', [StoryController::class, 'opened']);
        // M6-C07: how chapter 3 »Starost« ends (»Mirna starost« / »Slovo«).

        // M6-P02 »Moj pravi ljubljenček« (PHASE2_SPEC §6): the family's real pet — profile, daily
        // tasks, health reminders, weight / walk / health log. Admin switch `real_pet` (default off).
        Route::get('real-pets', [RealPetController::class, 'index']);
        Route::post('real-pets', [RealPetController::class, 'store']);
        Route::get('real-pets/{realPet}', [RealPetController::class, 'show']);
        Route::patch('real-pets/{realPet}', [RealPetController::class, 'update']);
        Route::delete('real-pets/{realPet}', [RealPetController::class, 'destroy']);
        Route::post('real-pets/{realPet}/tasks', [RealPetController::class, 'storeTask']);
        Route::patch('real-pets/{realPet}/tasks/{task}', [RealPetController::class, 'updateTask']);
        Route::delete('real-pets/{realPet}/tasks/{task}', [RealPetController::class, 'destroyTask']);
        Route::post('real-pets/{realPet}/tasks/{task}/check', [RealPetController::class, 'check']);
        Route::delete('real-pets/{realPet}/tasks/{task}/check', [RealPetController::class, 'uncheck']);
        Route::post('real-pets/{realPet}/reminders', [RealPetController::class, 'storeReminder']);
        Route::patch('real-pets/{realPet}/reminders/{reminder}', [RealPetController::class, 'updateReminder']);
        Route::delete('real-pets/{realPet}/reminders/{reminder}', [RealPetController::class, 'destroyReminder']);
        Route::post('real-pets/{realPet}/reminders/{reminder}/done', [RealPetController::class, 'completeReminder']);
        Route::post('real-pets/{realPet}/entries', [RealPetController::class, 'storeEntry']);
        Route::delete('real-pets/{realPet}/entries/{entry}', [RealPetController::class, 'destroyEntry']);
        // M6-A01 AI assistant chat (PHASE2_SPEC §7), switch `app_features.real_pet_assistant` (default off).
        Route::get('real-pets/{realPet}/assistant', [RealPetAssistantController::class, 'show']);
        Route::post('real-pets/{realPet}/assistant/messages', [RealPetAssistantController::class, 'ask'])->middleware('throttle:10,1');
        Route::delete('real-pets/{realPet}/assistant/messages', [RealPetAssistantController::class, 'clear']);
        Route::post('real-pet-assistant/consent', [RealPetAssistantController::class, 'consent']);
        Route::delete('real-pet-assistant/consent', [RealPetAssistantController::class, 'withdraw']);

        // M6-W01 / W02 »Želje«: the family's wish list, »Ne zdaj«, and putting a bought item on a pet.
        Route::get('wishes', [WishController::class, 'parentIndex']);
        Route::post('wishes/{wish}/decline', [WishController::class, 'decline']);
        Route::post('pets/{pet}/items/redeem', [WishController::class, 'redeem']);

        // M5-R18 / R20: the parent confirms a groomer visit / bath reminder (never scored).
        Route::post('pets/{pet}/care-reminders', [CareReminderController::class, 'confirm']);

        // M2-01d Responsibility Certificate: finished challenges of the family; generate the PDF.
        Route::get('certificates', [CertificateController::class, 'index']);
        Route::post('certificates/{certificate}/generate', [CertificateController::class, 'generate'])
            ->middleware('throttle:certificates');
    });

/*
|--------------------------------------------------------------------------
| Breed catalogue (M5-R06-01) — parent picker before the child PIN
|--------------------------------------------------------------------------
| GET /api/breeds?species=dog|cat&features[]=species_cat — the plan's path is
| top level (not /parent/…), but only parent tokens may read it.
*/
Route::middleware(['auth:sanctum', 'ability:parent', 'throttle:api'])
    ->get('breeds', [BreedController::class, 'index']);

/*
|--------------------------------------------------------------------------
| Breed facts »Ali si vedel?« (M5-R09b) — parent AND child tokens
|--------------------------------------------------------------------------
| Approved facts only; a child sees child facts of their own pet's breed (no
| source links), a parent both audiences for the family's breeds. Which
| breed / fact a caller may see: BreedFactService (else 404).
*/
Route::middleware(['auth:sanctum', 'ability:parent,child', 'throttle:api'])->group(function () {
    Route::get('breeds/{breed}/facts', [BreedFactController::class, 'index']);
    Route::post('breed-facts/{fact}/read', [BreedFactController::class, 'read']);
});

/*
|--------------------------------------------------------------------------
| Child Endpoints — token ability `child` (M2-03; legacy '*' tokens pass)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'ability:child', 'throttle:api'])
    ->prefix('child')
    ->group(function () {
        // Deprecated (M2-02): pair a child signed in with e-mail via PIN.
        // New child profiles use POST /api/child/pin-login instead.
        Route::post('pair', [PairingController::class, 'pairChild'])
            ->middleware('throttle:pairing');

        // Child API (M1-07): state + care actions. Children only (PetPolicy);
        // 423 while hard-stopped / ill / game over, 422 outside game rules.
        Route::get('pet', [ChildPetController::class, 'show']);
        // Growth album (M5-R04): the pet's pictures across life stages.
        Route::get('pet/growth', [PetGrowthController::class, 'child']);
        // M5-R09b »Ali si vedel?«: next unread breed fact + the automatic-sheet cap.
        Route::get('fact-of-the-day', [BreedFactController::class, 'factOfTheDay']);
        Route::post('fact-of-the-day/shown', [BreedFactController::class, 'shown']);
        // M5-T11 »Prikaz: Video / Slika« — the child's own display preference.
        Route::patch('settings', [ChildSettingsController::class, 'update']);

        // M6-W01 »Želje«: the child's wish catalogue for their pet.
        Route::get('wishes', [WishController::class, 'childIndex']);
        // M6-C08 »Vajina zgodba«: the finished pet's story + the memories.
        Route::get('stories', [StoryController::class, 'child']);
        // M6-C03: the card »new adventure« (wish for the next chapter).
        Route::get('pet/chapter-wish', [ChildChapterWishController::class, 'show']);
        // M6-N02: a surprise situation with a decision (no game effect).
        Route::get('pet/situation', [ChildSituationController::class, 'show']);
        // M6-N03: the pet's holiday with a sitter.
        Route::get('pet/holiday', [ChildHolidayController::class, 'show']);
        // M6-C05: the vet check-up of chapter 2 »Najstnik«.
        Route::get('pet/vet-checkup', [ChildVetCheckupController::class, 'show']);
        // M6-P02 »Moj pravi ljubljenček«: the family's real pets + today's tasks the child ticks.
        Route::get('real-pets', [ChildRealPetController::class, 'index']);

        Route::middleware('throttle:child-actions')->group(function () {
            Route::post('real-pets/{realPet}/tasks/{task}/check', [ChildRealPetController::class, 'check']);
            Route::delete('real-pets/{realPet}/tasks/{task}/check', [ChildRealPetController::class, 'uncheck']);
            // M6-W01 »Želje«: wish for an item; give a treat (looks only, max 2 / day).
            Route::post('wishes', [WishController::class, 'store']);
            Route::post('pet/chapter-wish', [ChildChapterWishController::class, 'send']);
            Route::post('pet/situation/answer', [ChildSituationController::class, 'answer']);
            Route::post('pet/holiday/prepare', [ChildHolidayController::class, 'prepare']);
            Route::post('pet/vet-checkup', [ChildVetCheckupController::class, 'complete']);
            Route::post('pet/chapter-wish/dismiss', [ChildChapterWishController::class, 'dismiss']);
            Route::post('pet/treat', [WishController::class, 'treat']);
            Route::post('pet/feed', [ChildPetController::class, 'feed']);
            Route::post('pet/water', [ChildPetController::class, 'water']);
            Route::post('pet/clean', [ChildPetController::class, 'clean']);
            // M5-R02 behaviour events: puppy take-out, tidy up after chewing.
            Route::post('pet/take-out', [ChildPetController::class, 'takeOut']);
            Route::post('pet/resolve-chewing', [ChildPetController::class, 'resolveChewing']);
            // M5-R03 training mini-game: server-generated schedule, server-scored taps.
            Route::post('pet/training/start', [ChildPetController::class, 'startTraining']);
            Route::post('pet/training/finish', [ChildPetController::class, 'finishTraining']);
            // M5-R05 play & cuddle: mood / video only, no score.
            Route::post('pet/play', [ChildPetController::class, 'play']);
            // M5-R06-04 cat wand play: server-generated session, server-judged finish.
            Route::post('pet/wand/start', [ChildPetController::class, 'startWand']);
            Route::post('pet/wand/finish', [ChildPetController::class, 'finishWand']);
            // M5-R06-05 cat litter (scoop, weekly change), Maine Coon grooming, scratching resolve.
            Route::post('pet/litter/scoop', [ChildPetController::class, 'scoopLitter']);
            Route::post('pet/litter-change/start', [ChildPetController::class, 'startLitterChange']);
            Route::post('pet/litter-change/finish', [ChildPetController::class, 'finishLitterChange']);
            Route::post('pet/grooming/start', [ChildPetController::class, 'startGrooming']);
            Route::post('pet/grooming/finish', [ChildPetController::class, 'finishGrooming']);
            Route::post('pet/scratching/start', [ChildPetController::class, 'startScratching']);
            Route::post('pet/scratching/finish', [ChildPetController::class, 'finishScratching']);
            // M5-R17 puppy socialisation: the weekly "new experience".
            Route::post('pet/socialisation', [ChildPetController::class, 'socialise']);
            // M5-R14 / R15 / R19 / R20 breed care mini-games (teeth, folds, ears, nails).
            Route::post('pet/care-task/start', [ChildPetController::class, 'startCareTask']);
            Route::post('pet/care-task/finish', [ChildPetController::class, 'finishCareTask']);
            Route::post('pet/steps', [ChildPetController::class, 'steps']);
            // M6-V01 recovery after an illness: vet lesson (also while at the vet) + medicine.
            Route::post('pet/recovery/lesson/start', [ChildRecoveryController::class, 'startLesson']);
            Route::post('pet/recovery/lesson/answer', [ChildRecoveryController::class, 'answerLesson']);
            Route::post('pet/recovery/dose', [ChildRecoveryController::class, 'dose']);
            Route::post('contract', [ChildContractController::class, 'store']);
        });
    });
