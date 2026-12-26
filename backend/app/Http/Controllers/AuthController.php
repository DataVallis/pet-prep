<?php

namespace App\Http\Controllers;

use App\Enums\ClientFeature;
use App\Enums\TokenAbility;
use App\Exceptions\EmailTakenException;
use App\Exceptions\SocialAuthException;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterParentRequest;
use App\Http\Requests\SocialSignInRequest;
use App\Models\Pet;
use App\Models\User;
use App\Services\AppSettingsService;
use App\Services\Auth\AuthEmailComposer;
use App\Services\Auth\EmailVerificationService;
use App\Services\Auth\PasswordLoginGuard;
use App\Services\Auth\SocialSignInService;
use App\Services\Auth\SocialTokenVerifier;
use App\Services\ChildProfileService;
use App\Services\ParentRegistrationService;
use App\Services\RealPet\RealPetService;
use App\Services\Validation\ValidationSignals;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Parent self-registration with e-mail + password (M2-10a). Creates the
     * parent and their own family (timezone from the device, default
     * Europe/Ljubljana) and signs them in: same body as `POST /api/login`
     * (token with the `parent` ability, `pet` null), status 201.
     *
     * - `email` is trimmed and stored lower case; 422 when the address is
     *   already used (case-insensitive) — an accepted trade-off for parents.
     * - `timezone`: device aliases (Etc/UTC, Asia/Calcutta, Europe/Kiev …)
     *   are mapped to the canonical IANA name; an unknown but valid zone
     *   becomes Europe/Ljubljana (logged); only a non-timezone is a 422.
     * - Every 422 carries `codes` {field: code}: `name_invalid`,
     *   `email_invalid`, `email_taken`, `password_weak`, `password_mismatch`,
     *   `terms_required`, `timezone_invalid`, `device_name_invalid`.
     * - `password`: ≥ 10 characters, upper + lower case and a digit,
     *   `password_confirmation` must match.
     * - `accept_terms` must be true (terms of use + privacy policy);
     *   stored as `terms_accepted_at`.
     * - M2-10b: a 6-digit e-mail confirmation code is queued right away (in the
     *   `Accept-Language` language) when the build declares `email_codes` in
     *   `X-PetPrep-Features`; `user.email_verified` is false until the parent
     *   enters it (`POST /api/parent/email/verify`). Nothing is blocked meanwhile.
     *   Throttled: 5 / min and 20 / hour per IP (429 with `Retry-After`).
     * - Optional `acquisition_source` (»Kje ste izvedeli za PetPrep?«,
     *   VALIDATION_PLAN §4.1) + `acquisition_detail` (kept only with `other` /
     *   `ad`, ≤ 60 characters): an unknown value is stored as null and never
     *   fails the sign-up. Stored only while the admin switch »Validation
     *   signals« is »Everyone« (`GET /api/app-features`
     *   `validation_signals_signup`); otherwise ignored.
     * - Optional `news_consent` (M6-S19): true = the parent ticked »news by e-mail«.
     *
     * POST /api/register
     */
    public function register(RegisterParentRequest $request, ParentRegistrationService $registrations, EmailVerificationService $verification): JsonResponse
    {
        try {
            $result = $registrations->register(
                $request->displayName(),
                $request->emailAddress(),
                $request->plainPassword(),
                $request->familyTimezone(),
                $request->deviceName(),
                // David 2026-11-22: stored only while the »Validation signals« switch is `everyone`.
                app(ValidationSignals::class)->signupEnabled() ? $request->acquisitionAnswer() : null,
                $request->boolean('news_consent'),
            );
        } catch (EmailTakenException $e) {
            // Concurrent sign-up with the same address won the race.
            return RegisterParentRequest::errorResponse(
                ['email' => [__('validation.unique', ['attribute' => 'email'])]],
                ['email' => RegisterParentRequest::CODE_EMAIL_TAKEN],
            );
        }

        $user = $result['user'];
        // M2-10b: the confirmation code goes out with the next `emails:send` run — only to a build
        // that can type it (`email_codes` in X-PetPrep-Features).
        if (ClientFeature::EmailCodes->declaredBy($request)) {
            $verification->send($user, AuthEmailComposer::localeFrom($request->header('Accept-Language')));
        }

        return response()->json([
            'token' => $result['token'],
            'abilities' => TokenAbility::abilitiesFor($user),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                // M2-10c: how this account signs in (parents; a child: false / []).
                'has_password' => $user->hasPassword(),
                // M2-10b: the account's e-mail is confirmed (false = no e-mail yet or not confirmed — the app
                // offers the code; never blocks anything). Accounts from before M2-10b count as confirmed.
                'email_verified' => EmailVerificationService::isVerified($user),
                'linked_providers' => $user->linkedProviders(),
                /**
                 * 12 / 24 h clock choice (David 2026-11-16), same as GET /api/user.
                 *
                 * @var 'auto'|'24h'|'12h'
                 */
                'time_format' => $user->timeFormat()->value,
            ],
            // A new family has no pet yet; the parent adds a child next.
            'pet' => null,
            'awaiting_contract' => null,
        ], 201);
    }

    /**
     * Parent sign-in / sign-up with Google or Apple (M2-10c). The app sends
     * the ID token from the native SDK; the API verifies it (signature via
     * the provider's JWKS, `iss`, `aud` = our client IDs, `exp`; Apple: `nonce`
     * = sha256 of the raw `nonce` sent here) and then:
     *
     * - identity already linked → signs that parent in (`created: false`);
     * - unknown identity, no account with its e-mail → creates the parent +
     *   their own family (like `POST /api/register`) when `terms_accepted` is
     *   true (`created: true`), else 422 `terms_required` (nothing created —
     *   the app shows the terms and retries with the same token);
     * - unknown identity, the e-mail belongs to an account without a password
     *   (made with the other provider) and the provider verified the e-mail →
     *   links it and signs in;
     * - the e-mail belongs to an account WITH a password → 409 `email_in_use`
     *   (sign in with e-mail + password; never linked automatically).
     *
     * 200 = the `POST /api/login` body + `created`. Errors `{message, code}`:
     * 401 `invalid_token`, 403 `not_a_parent` / `superadmin_protected`,
     * 409 `email_in_use`, 422 `terms_required`, 503 `provider_disabled`
     * (no client ID configured) / `provider_unavailable` (provider keys
     * unreachable). Validation errors are the usual 422 `errors`. Children
     * never use this (PIN only). Throttled: 10 / min and 30 / hour per IP.
     *
     * Optional `acquisition_source` / `acquisition_detail` (as at
     * `POST /api/register`) are stored only when this call creates the
     * account; for an existing account they are ignored. The same goes for the
     * optional `news_consent` (M6-S19, news by e-mail).
     *
     * POST /api/auth/social
     *
     * @throws SocialAuthException
     */
    public function social(SocialSignInRequest $request, SocialTokenVerifier $verifier, SocialSignInService $signIn): JsonResponse
    {
        // External HTTP (JWKS) — before any DB transaction. Refusals are
        // SocialAuthException, rendered as `{message, code}`.
        $identity = $verifier->verify($request->provider(), $request->idToken(), $request->rawNonce());
        $result = $signIn->signIn(
            $identity,
            $request->termsAccepted(),
            $request->familyTimezone(),
            $request->displayName(),
            $request->deviceName(),
            // David 2026-11-22: stored only while the »Validation signals« switch is `everyone`.
            app(ValidationSignals::class)->signupEnabled() ? $request->acquisitionAnswer() : null,
            $request->boolean('news_consent'),
        );

        $user = $result->user;
        $activePet = $this->sessionPet($user);

        return response()->json([
            'token' => $result->token,
            'abilities' => TokenAbility::abilitiesFor($user),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                // M2-10c: how this account signs in (parents; a child: false / []).
                'has_password' => $user->hasPassword(),
                // M2-10b: the account's e-mail is confirmed (false = no e-mail yet or not confirmed — the app
                // offers the code; never blocks anything). Accounts from before M2-10b count as confirmed.
                'email_verified' => EmailVerificationService::isVerified($user),
                'linked_providers' => $user->linkedProviders(),
                /**
                 * 12 / 24 h clock choice (David 2026-11-16), same as GET /api/user.
                 *
                 * @var 'auto'|'24h'|'12h'
                 */
                'time_format' => $user->timeFormat()->value,
            ],
            'pet' => $this->petPayload($activePet, null),
            // Parents never sign a contract.
            'awaiting_contract' => null,
            // true = a new account (and family) was created just now.
            'created' => $result->created,
        ], 200);
    }

    /**
     * Authenticate a user with e-mail + password and issue a Sanctum API
     * token. The token carries one ability (M2-03): `parent` or `child`.
     *
     * Children: only legacy child accounts that still have an e-mail and a
     * password can sign in here (**deprecated**, dev/test accounts until they
     * are migrated). PIN-only child profiles (M2-02) have neither and use
     * `POST /api/child/pin-login`; this endpoint answers them like any wrong
     * credentials (401).
     *
     * Brute-force guard (David 2026-11-11): 429 (`{message}` + `Retry-After`)
     * after 10 requests / min or 30 / h per IP (IPv6 /64), and for an account
     * (normalised e-mail, any IP) after 5 wrong passwords in 15 min — while it
     * lasts even the right password gets 429; a success before that resets
     * the counter. Successful responses are unchanged.
     *
     * POST /api/login
     */
    public function login(LoginRequest $request, PasswordLoginGuard $guard): JsonResponse
    {
        $email = (string) $request->input('email');
        $guard->assertNotLocked($email);

        // Case-insensitive (M2-10a stores lower case; legacy rows may not be).
        $user = User::findByEmail($email);
        $hash = $user?->getAuthPassword();
        $usable = $user !== null && is_string($hash) && $hash !== '';
        // An unknown e-mail still runs Hash::check (dummy hash): same timing for every failure.
        $ok = Hash::check((string) $request->input('password'), $usable ? $hash : $guard->dummyHash()) && $usable;

        if (! $ok) {
            // Counted for unknown e-mails too (no account enumeration).
            $guard->recordFailure($email);

            return response()->json([
                'message' => 'Invalid credentials.',
            ], 401);
        }
        $guard->clear($email);

        $deviceName = (string) $request->input('device_name', 'mobile-app');
        if ($user->isChild()) {
            // Never store a child's raw device name (may contain their name).
            $deviceName = ChildProfileService::deviceLabel($deviceName);
        }
        $token = $user->createToken($deviceName, TokenAbility::abilitiesFor($user))->plainTextToken;

        $activePet = $this->sessionPet($user);
        $awaiting = $this->awaitingContract($user, $activePet);

        return response()->json([
            'token' => $token,
            'abilities' => TokenAbility::abilitiesFor($user),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                // M2-10c: how this account signs in (parents; a child: false / []).
                'has_password' => $user->hasPassword(),
                // M2-10b: the account's e-mail is confirmed (false = no e-mail yet or not confirmed — the app
                // offers the code; never blocks anything). Accounts from before M2-10b count as confirmed.
                'email_verified' => EmailVerificationService::isVerified($user),
                'linked_providers' => $user->linkedProviders(),
                /**
                 * 12 / 24 h clock choice (David 2026-11-16), same as GET /api/user.
                 *
                 * @var 'auto'|'24h'|'12h'
                 */
                'time_format' => $user->timeFormat()->value,
            ],
            'pet' => $this->petPayload($activePet, $awaiting),
            // Per child (M2-02): this child must sign before acting. null for a parent.
            'awaiting_contract' => $awaiting,
        ], 200);
    }

    /**
     * Get the authenticated user's profile (session restore on app launch).
     *
     * `awaiting_contract` (also inside `pet`) is evaluated for the signed-in
     * child: the pet is unborn, or the child joined a shared pet and hasn't
     * signed their own contract yet. null for a parent.
     *
     * GET /api/user
     */
    public function user(Request $request): JsonResponse
    {
        $user = $request->user();

        $activePet = $this->sessionPet($user);
        $awaiting = $this->awaitingContract($user, $activePet);
        $appErrorReports = (bool) app(AppSettingsService::class)->appErrorReports();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            // M2-10c: how this account signs in (parents; a child: false / []).
            'has_password' => $user->hasPassword(),
            // M2-10b: the account's e-mail is confirmed (false = no e-mail yet or not confirmed — the app
            // offers the code; never blocks anything). Accounts from before M2-10b count as confirmed.
            'email_verified' => EmailVerificationService::isVerified($user),
            'linked_providers' => $user->linkedProviders(),
            'pet' => $this->petPayload($activePet, $awaiting),
            'awaiting_contract' => $awaiting,
            // M5-05 (QA #375 B1): may the app queue / send error reports (superadmin switch, default off).
            'app_error_reports' => $appErrorReports,
            /**
             * 12 / 24 h clock choice (David 2026-11-16): `auto` = follow the phone (default),
             * `24h` / `12h` = the person's override. PUT /api/user/time-format.
             *
             * @var 'auto'|'24h'|'12h'
             */
            'time_format' => $user->timeFormat()->value,
            /**
             * VALIDATION_PLAN §4.1: the parent's answer to »Kje ste izvedeli za PetPrep?«
             * (null = not answered yet → the app may offer the question once, via
             * PATCH /api/parent/settings). Always null for a child.
             *
             * @var 'friend_family'|'instagram'|'tiktok'|'facebook'|'youtube'|'school_kindergarten'|'search'|'website'|'ad'|'other'|null
             */
            'acquisition_source' => $user->isParent() ? $user->acquisition_source : null,
            // M6-S19: this parent wants PetPrep news by e-mail (the switch in the settings); a child: false.
            'news_consent' => $user->isParent() && $user->news_consent_at !== null,
            // David 2026-11-22: the admin switch »Validation signals« is on for this parent's
            // family — only then may the app show the acquisition question, count dashboard opens
            // and show »Dobili smo pravo žival«. Always false for a child.
            /** @var bool */
            'validation_signals' => app(ValidationSignals::class)->enabledFor($user),
            // M6-P02 (PHASE2_SPEC §6): the admin switch »Moj pravi ljubljenček« is on for the
            // user's family (parent and child) — only then may the app show the real-pet area.
            /** @var bool */
            'real_pet' => app(RealPetService::class)->enabledFor($user),
        ], 200);
    }

    /**
     * The pet shown with the session (M2-01): a child's active caretaker
     * pet, or (M6-C08) the pet in their memories when the story is finished and no new pet has
     * started — `in_memories: true`, otherwise the app would sign the child out; for a parent the family's oldest active pet (legacy single-pet
     * field — the family is in GET /api/parent/dashboard).
     */
    private function sessionPet(User $user): ?Pet
    {
        if ($user->isChild()) {
            $pet = $user->currentPet();

            return $pet !== null && ($pet->is_active || $pet->isInMemories()) ? $pet : null;
        }

        $familyId = $user->family?->id;

        return $familyId === null
            ? null
            : Pet::where('family_id', $familyId)->where('is_active', true)->orderBy('id')->first();
    }

    /**
     * Child: must this child sign a contract before acting? True when the
     * pet is unborn or the child's own caretaker row still requires a
     * contract they haven't signed (shared pet joined after its birth).
     * Parent: null (parents never sign).
     */
    private function awaitingContract(User $user, ?Pet $pet): ?bool
    {
        if (! $user->isChild()) {
            return null;
        }

        return $pet !== null && ($pet->isUnborn() || $pet->caretakerNeedsContract($user));
    }

    /**
     * The raw pet model (legacy shape, unchanged — kept as a model so the
     * OpenAPI `Pet` schema stays) plus `awaiting_contract` when it is known
     * per child. The attribute lives only on this response instance, which
     * is never saved.
     */
    private function petPayload(?Pet $pet, ?bool $awaiting): ?Pet
    {
        if ($pet !== null && $awaiting !== null) {
            $pet->setAttribute('awaiting_contract', $awaiting);
        }
        if ($pet?->isInMemories()) {
            // M6-C08: the app opens the memories at once instead of the »game isn't on« lock.
            $pet->setAttribute('in_memories', true);
        }

        return $pet;
    }

    /**
     * Revoke the current API token (logout).
     *
     * POST /api/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully.',
        ], 200);
    }
}
