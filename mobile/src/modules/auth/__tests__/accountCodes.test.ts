/**
 * M2-10b: e-mail verification + forgotten password — code input, when to offer the card and
 * server-error mapping.
 */
import { ApiError } from '@/api/client';
import {
  EMAIL_VERIFY_STRINGS,
  FORGOT_STRINGS,
  isCompleteCode,
  mapResetError,
  mapVerifyError,
  normalizeCode,
  resendWaitSeconds,
  shouldOfferEmailVerification,
  validateForgotEmail,
  validateReset,
} from '@/modules/auth/accountCodes';

const F = FORGOT_STRINGS.errors;
const V = EMAIL_VERIFY_STRINGS.errors;

describe('code input', () => {
  it('keeps at most 6 digits and drops spaces / dashes', () => {
    expect(normalizeCode('123 456')).toBe('123456');
    expect(normalizeCode('12-34-567')).toBe('123456');
    expect(normalizeCode('ab1')).toBe('1');
    expect(isCompleteCode('123456')).toBe(true);
    expect(isCompleteCode('12345')).toBe(false);
  });
});

describe('shouldOfferEmailVerification', () => {
  it('only for a parent with an e-mail the server reports as not confirmed', () => {
    expect(shouldOfferEmailVerification({ role: 'parent', email: 'a@b.si', email_verified: false })).toBe(true);
    expect(shouldOfferEmailVerification({ role: 'parent', email: 'a@b.si', email_verified: true })).toBe(false);
    // Older server (no key) → never.
    expect(shouldOfferEmailVerification({ role: 'parent', email: 'a@b.si' })).toBe(false);
    expect(shouldOfferEmailVerification({ role: 'parent', email: null, email_verified: false })).toBe(false);
    expect(shouldOfferEmailVerification({ role: 'child', email: 'a@b.si', email_verified: false })).toBe(false);
    expect(shouldOfferEmailVerification(undefined)).toBe(false);
  });
});

describe('forgotten password form', () => {
  it('validates the e-mail and then code + new password', () => {
    expect(validateForgotEmail('ana@')).toBe(F.emailInvalid);
    expect(validateForgotEmail(' Ana@Example.com ')).toBeNull();
    expect(validateReset({ code: '123', password: 'Varno1Geslo', passwordRepeat: 'Varno1Geslo' })?.field).toBe('code');
    expect(validateReset({ code: '123456', password: 'kratko', passwordRepeat: 'kratko' })?.field).toBe('password');
    expect(validateReset({ code: '123456', password: 'Varno1Geslo', passwordRepeat: 'Varno1Geslx' })?.field).toBe('passwordRepeat');
    expect(validateReset({ code: '123456', password: 'Varno1Geslo', passwordRepeat: 'Varno1Geslo' })).toBeNull();
  });

  it('maps server answers', () => {
    expect(mapResetError(new ApiError('x', 422, { codes: { code: 'code_invalid' } }))).toEqual({ field: 'code', message: F.codeInvalid });
    expect(mapResetError(new ApiError('x', 422, { codes: { password: 'password_mismatch' } })).field).toBe('passwordRepeat');
    expect(mapResetError(new ApiError('x', 422, { codes: { password: 'password_weak' } })).field).toBe('password');
    expect(mapResetError(new ApiError('x', 422, { codes: { email: 'email_invalid' } })).field).toBe('email');
    expect(mapResetError(new ApiError('x', 429)).message).toBe(F.tooManyAttempts);
    expect(mapResetError(new ApiError('x', 500)).message).toBe(F.failed);
    expect(mapResetError(new TypeError('Network request failed')).message).toBe(F.offline);
  });
});

describe('e-mail verification errors', () => {
  it('maps wrong / expired / too soon / offline', () => {
    expect(mapVerifyError(new ApiError('x', 422, { codes: { code: 'code_invalid' } }))).toBe(V.codeInvalid);
    expect(mapVerifyError(new ApiError('x', 422, { codes: { code: 'code_expired' } }))).toBe(V.codeExpired);
    expect(mapVerifyError(new ApiError('x', 429, { status: 'too_soon', retry_after: 42 }))).toBe(V.tooSoon);
    expect(mapVerifyError(new Error('offline'))).toBe(V.offline);
    expect(resendWaitSeconds(new ApiError('x', 429, { retry_after: 42 }))).toBe(42);
    expect(resendWaitSeconds(new ApiError('x', 429, {}, 30))).toBe(30);
    expect(resendWaitSeconds(new ApiError('x', 422))).toBeNull();
  });
});
