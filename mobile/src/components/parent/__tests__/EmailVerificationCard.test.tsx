/**
 * M2-10b dashboard card »Potrdite e-pošto«: only while the server says `email_verified: false`;
 * the code confirms it, »Pošlji novo kodo« waits a minute.
 */
import { act, fireEvent, screen } from '@testing-library/react-native';

import { ApiError, api } from '@/api/client';
import { useAppStore, type AppUser } from '@/store/appStore';
import EmailVerificationCard from '@/components/parent/EmailVerificationCard';
import { EMAIL_VERIFY_STRINGS as S } from '@/modules/auth/accountCodes';
import { renderWithQuery } from '@/test-utils/renderWithQuery';

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  return {
    ...actual,
    api: { ...actual.api, verifyEmail: jest.fn(), sendEmailVerification: jest.fn() },
  };
});

const mocked = jest.mocked(api);

function signedIn(extra: Partial<AppUser>): void {
  useAppStore.setState({ user: { id: 1, name: 'Ana', email: 'ana@example.com', role: 'parent', ...extra } });
}

beforeEach(() => {
  jest.clearAllMocks();
  useAppStore.setState(useAppStore.getInitialState(), true);
});

it('hidden when the e-mail is confirmed or the server is older', async () => {
  signedIn({ email_verified: true });
  renderWithQuery(<EmailVerificationCard />);
  expect(screen.queryByTestId('email-verify-card')).toBeNull();
  signedIn({});
  renderWithQuery(<EmailVerificationCard />);
  expect(screen.queryByTestId('email-verify-card')).toBeNull();
});

it('confirms with the code', async () => {
  signedIn({ email_verified: false });
  mocked.verifyEmail.mockRejectedValueOnce(new ApiError('x', 422, { codes: { code: 'code_invalid' } }));
  mocked.verifyEmail.mockResolvedValueOnce({ email_verified: true });
  renderWithQuery(<EmailVerificationCard />);
  await screen.findByTestId('email-verify-card');
  expect(screen.getByText(S.body('ana@example.com'))).toBeTruthy();

  fireEvent.changeText(screen.getByTestId('email-verify-code'), '111 111');
  await act(async () => {
    fireEvent.press(screen.getByTestId('email-verify-submit'));
  });
  expect(mocked.verifyEmail).toHaveBeenCalledWith('111111');
  expect(screen.getByTestId('email-verify-message')).toHaveTextContent(S.errors.codeInvalid);

  fireEvent.changeText(screen.getByTestId('email-verify-code'), '222222');
  await act(async () => {
    fireEvent.press(screen.getByTestId('email-verify-submit'));
  });
  expect(screen.getByTestId('email-verify-done')).toHaveTextContent(S.done);
  expect(useAppStore.getState().user?.email_verified).toBe(true);
});

it('resend: sends a new code and then waits', async () => {
  signedIn({ email_verified: false });
  mocked.sendEmailVerification.mockResolvedValue({ status: 'sent', retry_after: 60 });
  renderWithQuery(<EmailVerificationCard />);
  await screen.findByTestId('email-verify-card');
  await act(async () => {
    fireEvent.press(screen.getByTestId('email-verify-resend'));
  });
  expect(mocked.sendEmailVerification).toHaveBeenCalledTimes(1);
  expect(screen.getByTestId('email-verify-message')).toHaveTextContent(S.sent);
  expect(screen.getByText(S.resendIn(60))).toBeTruthy();
});

it('»Pozneje« hides it', async () => {
  signedIn({ email_verified: false });
  renderWithQuery(<EmailVerificationCard />);
  await screen.findByTestId('email-verify-card');
  fireEvent.press(screen.getByTestId('email-verify-later'));
  expect(screen.queryByTestId('email-verify-card')).toBeNull();
});
