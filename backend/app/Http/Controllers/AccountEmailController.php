<?php

namespace App\Http\Controllers;

use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\RegisterParentRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\VerifyEmailRequest;
use App\Services\Auth\AuthCodeService;
use App\Services\Auth\AuthEmailComposer;
use App\Services\Auth\EmailVerificationService;
use App\Services\Auth\PasswordResetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * E-mail verification + forgotten password (M2-10b, 2026-12-06). Both use a 6-digit code sent by
 * e-mail (queue `outbound_emails`, language from `Accept-Language`, all 15 site languages) that the
 * parent types into the app — no links, so nothing depends on deep links or a new app build.
 */
class AccountEmailController extends Controller
{
    /**
     * Forgotten password, step 1: e-mails a 6-digit code (valid 30 min) when the address belongs
     * to a parent account with a password. The answer is ALWAYS the same 202 (no account
     * enumeration) — also for unknown addresses, Google / Apple-only accounts and when the
     * per-account send limit (1 / min, 5 / h) holds the e-mail back. Throttled per IP: 5 / min, 20 / h.
     *
     * POST /api/password/forgot
     */
    public function forgot(ForgotPasswordRequest $request, PasswordResetService $resets): JsonResponse
    {
        $resets->request($request->emailAddress(), AuthEmailComposer::localeFrom($request->header('Accept-Language')));

        return response()->json([
            /** @var 'requested' */
            'status' => 'requested',
        ], 202);
    }

    /**
     * Forgotten password, step 2: e-mail + code + new password (twice, same rules as sign-up).
     * Success → the password is changed, every session of the account is signed out (the app
     * signs in with the new password), the sign-in lockout is cleared and the e-mail counts as
     * confirmed. A wrong, used, expired or unknown code → 422 `codes.code = code_invalid`
     * (always the same; 5 wrong tries kill the code). Throttled per IP: 10 / min, 30 / h.
     *
     * POST /api/password/reset
     */
    public function reset(ResetPasswordRequest $request, PasswordResetService $resets): JsonResponse
    {
        if (! $resets->reset($request->emailAddress(), $request->code(), $request->plainPassword())) {
            return RegisterParentRequest::errorResponse(
                ['code' => ['The code is wrong or no longer valid.']],
                ['code' => ResetPasswordRequest::CODE_CODE_INVALID],
            );
        }

        return response()->json([
            /** @var 'password_reset' */
            'status' => 'password_reset',
        ], 200);
    }

    /**
     * (Re)sends the e-mail confirmation code (valid 24 h) to the signed-in parent's address.
     * 202 `sent` (+ `retry_after` seconds until the next resend) · 200 `already_verified` ·
     * 429 `too_soon` (+ `retry_after`, header `Retry-After`; 1 / min, 5 / h) · 422 `no_email`.
     *
     * POST /api/parent/email/verification
     */
    public function sendVerification(Request $request, EmailVerificationService $verification): JsonResponse
    {
        $result = $verification->send($request->user(), AuthEmailComposer::localeFrom($request->header('Accept-Language')));
        $status = match ($result['status']) {
            EmailVerificationService::SENT => 202,
            EmailVerificationService::ALREADY_VERIFIED => 200,
            EmailVerificationService::TOO_SOON => 429,
            default => 422,
        };
        $headers = $result['status'] === EmailVerificationService::TOO_SOON ? ['Retry-After' => (string) $result['retry_after']] : [];

        return response()->json([
            /** @var 'sent'|'already_verified'|'too_soon'|'no_email' */
            'status' => $result['status'],
            'retry_after' => $result['retry_after'],
        ], $status, $headers);
    }

    /**
     * Confirms the signed-in parent's e-mail with the code. 200 `{email_verified: true}` (also when
     * it already was) · 422 `codes.code`: `code_invalid` (wrong, tries left) or `code_expired`
     * (no live code: used up, 5 wrong tries, older than 24 h or replaced — ask for a new one) ·
     * 422 `no_email`.
     *
     * POST /api/parent/email/verify
     */
    public function verify(VerifyEmailRequest $request, EmailVerificationService $verification): JsonResponse
    {
        $result = $verification->verify($request->user(), $request->code());
        if ($result === AuthCodeService::RESULT_OK || $result === EmailVerificationService::ALREADY_VERIFIED) {
            return response()->json(['email_verified' => true], 200);
        }
        $code = match ($result) {
            AuthCodeService::RESULT_WRONG => ResetPasswordRequest::CODE_CODE_INVALID,
            AuthCodeService::RESULT_EXPIRED => 'code_expired',
            default => EmailVerificationService::NO_EMAIL,
        };

        return RegisterParentRequest::errorResponse(['code' => ['The code could not be confirmed.']], ['code' => $code]);
    }
}
