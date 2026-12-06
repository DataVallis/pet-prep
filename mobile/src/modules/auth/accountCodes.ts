/**
 * M2-10b: e-mail verification + forgotten password with a 6-digit e-mail code.
 * Pure helpers (code input, when to offer verification, server-error mapping) — the
 * screens only wire them up. The server stays the authority for every rule.
 */

import { ApiError, type AccountCodeErrorCode } from '@/api/client';
import { t } from '@/i18n';
import { strings } from '@/i18n/strings';
import { isStrongPassword, isValidEmail, normalizeEmail } from '@/modules/auth/signup';

export const CODE_LENGTH = 6;

/** `auth:forgot` strings (M1-18). */
export const FORGOT_STRINGS = strings('auth', 'forgot', {
  sentTo: (email: string) => t('auth:forgot.sentTo', { email }),
  resendIn: (seconds: number) => t('auth:forgot.resendIn', { seconds }),
});

/** `auth:emailVerify` strings. */
export const EMAIL_VERIFY_STRINGS = strings('auth', 'emailVerify', {
  body: (email: string) => t('auth:emailVerify.body', { email }),
  resendIn: (seconds: number) => t('auth:emailVerify.resendIn', { seconds }),
});

/** Typed / pasted text → at most 6 digits (»123 456«, »123-456« → »123456«). */
export function normalizeCode(text: string): string {
  return text.replace(/\D/g, '').slice(0, CODE_LENGTH);
}

export function isCompleteCode(code: string): boolean {
  return new RegExp(`^\\d{${CODE_LENGTH}}$`).test(code);
}

/**
 * Offer the »Confirm your e-mail« card only when the server says so: an e-mail account with
 * `email_verified: false`. Missing key (older server) or no e-mail → never.
 */
export function shouldOfferEmailVerification(
  user: { email: string | null; role: string; email_verified?: boolean } | null | undefined,
): boolean {
  return !!user && user.role === 'parent' && typeof user.email === 'string' && user.email !== '' && user.email_verified === false;
}

function codesOf(data: unknown): Partial<Record<string, AccountCodeErrorCode>> {
  if (typeof data !== 'object' || data === null || !('codes' in data)) return {};
  const { codes } = data as { codes?: unknown };
  return typeof codes === 'object' && codes !== null ? (codes as Partial<Record<string, AccountCodeErrorCode>>) : {};
}

export type ResetField = 'email' | 'code' | 'password' | 'passwordRepeat';

export interface ResetFailure {
  field: ResetField | null;
  message: string;
}

/** Step 1 (e-mail) → message, or null when the form may be sent. */
export function validateForgotEmail(email: string): string | null {
  return isValidEmail(normalizeEmail(email)) ? null : FORGOT_STRINGS.errors.emailInvalid;
}

/** Step 2 (code + new password twice) → first problem, or null. */
export function validateReset(form: { code: string; password: string; passwordRepeat: string }): ResetFailure | null {
  const E = FORGOT_STRINGS.errors;
  if (!isCompleteCode(form.code)) return { field: 'code', message: E.codeIncomplete };
  if (!isStrongPassword(form.password)) return { field: 'password', message: E.passwordWeak };
  if (form.password !== form.passwordRepeat) return { field: 'passwordRepeat', message: E.passwordMismatch };
  return null;
}

/** A failed `api.forgotPassword` / `api.resetPassword` → what the form shows. */
export function mapResetError(err: unknown): ResetFailure {
  const E = FORGOT_STRINGS.errors;
  if (!(err instanceof ApiError)) return { field: null, message: E.offline };
  if (err.status === 429) return { field: null, message: E.tooManyAttempts };
  if (err.status === 422) {
    const codes = codesOf(err.data);
    if (codes.code !== undefined) return { field: 'code', message: E.codeInvalid };
    if (codes.password === 'password_mismatch') return { field: 'passwordRepeat', message: E.passwordMismatch };
    if (codes.password !== undefined) return { field: 'password', message: E.passwordWeak };
    if (codes.email !== undefined) return { field: 'email', message: E.emailInvalid };
  }
  return { field: null, message: E.failed };
}

/** A failed `api.verifyEmail` / `api.sendEmailVerification` → message. */
export function mapVerifyError(err: unknown): string {
  const E = EMAIL_VERIFY_STRINGS.errors;
  if (!(err instanceof ApiError)) return E.offline;
  if (err.status === 429) return E.tooSoon;
  if (err.status === 422) {
    const code = codesOf(err.data).code;
    if (code === 'code_expired') return E.codeExpired;
    if (code === 'code_invalid') return E.codeInvalid;
  }
  return E.failed;
}

/** Seconds to wait before another code (429 `retry_after` / `Retry-After`), else null. */
export function resendWaitSeconds(err: unknown): number | null {
  if (!(err instanceof ApiError) || err.status !== 429) return null;
  const data = err.data as { retry_after?: unknown } | undefined;
  if (data && typeof data.retry_after === 'number' && data.retry_after > 0) return Math.ceil(data.retry_after);
  return err.retryAfterSeconds !== null && err.retryAfterSeconds > 0 ? err.retryAfterSeconds : null;
}

/** Default wait after a code was sent (server: one code a minute per account). */
export const RESEND_SECONDS = 60;
