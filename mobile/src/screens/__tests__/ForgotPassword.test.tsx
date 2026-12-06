/**
 * M2-10b: »Ste pozabili geslo?« on the parent login — e-mail → code + new password → signed in
 * with the new password.
 */
import { act, fireEvent, screen, waitFor } from '@testing-library/react-native';

import { ApiError, api } from '@/api/client';
import ParentLoginScreen, { PARENT_LOGIN_STRINGS as L } from '@/screens/ParentLoginScreen';
import { FORGOT_STRINGS as S } from '@/modules/auth/accountCodes';
import { renderWithQuery } from '@/test-utils/renderWithQuery';
import { useAppStore } from '@/store/appStore';

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  return {
    ...actual,
    api: {
      ...actual.api,
      getAppFeatures: jest.fn(async () => ({})),
      forgotPassword: jest.fn(),
      resetPassword: jest.fn(),
      login: jest.fn(),
    },
  };
});

const mocked = jest.mocked(api);

beforeEach(() => {
  jest.clearAllMocks();
  useAppStore.setState(useAppStore.getInitialState(), true);
});

it('sends the code, then saves the new password and signs in with it', async () => {
  mocked.forgotPassword.mockResolvedValue({ status: 'requested' });
  mocked.resetPassword.mockResolvedValue({ status: 'password_reset' });
  mocked.login.mockResolvedValue({
    token: 'new-token',
    abilities: ['parent'],
    user: { id: 1, name: 'Ana', email: 'ana@example.com', role: 'parent', has_password: true, linked_providers: [], email_verified: true },
    pet: null,
    awaiting_contract: null,
  } as unknown as Awaited<ReturnType<typeof api.login>>);
  renderWithQuery(<ParentLoginScreen onBack={jest.fn()} />);

  fireEvent.changeText(screen.getByPlaceholderText(L.email), ' Ana@Example.com ');
  fireEvent.press(screen.getByTestId('parent-login-forgot'));
  expect(screen.getByText(S.intro)).toBeTruthy();
  await act(async () => {
    fireEvent.press(screen.getByTestId('forgot-submit'));
  });
  expect(mocked.forgotPassword).toHaveBeenCalledWith('ana@example.com');
  expect(screen.getByTestId('forgot-sent')).toHaveTextContent(S.sentTo('ana@example.com'));

  // Incomplete code is caught before any request.
  fireEvent.changeText(screen.getByTestId('forgot-code'), '12 3');
  await act(async () => {
    fireEvent.press(screen.getByTestId('forgot-submit'));
  });
  expect(screen.getByTestId('forgot-error')).toHaveTextContent(S.errors.codeIncomplete);
  expect(mocked.resetPassword).not.toHaveBeenCalled();

  fireEvent.changeText(screen.getByTestId('forgot-code'), '123 456');
  fireEvent.changeText(screen.getByTestId('forgot-password'), 'Novo1Geslo2026');
  fireEvent.changeText(screen.getByTestId('forgot-password-repeat'), 'Novo1Geslo2026');
  await act(async () => {
    fireEvent.press(screen.getByTestId('forgot-submit'));
  });
  expect(mocked.resetPassword).toHaveBeenCalledWith({
    email: 'ana@example.com',
    code: '123456',
    password: 'Novo1Geslo2026',
    password_confirmation: 'Novo1Geslo2026',
  });
  expect(mocked.login).toHaveBeenCalledWith('ana@example.com', 'Novo1Geslo2026');
  expect(screen.queryByTestId('parent-login-error')).toBeNull();
  await waitFor(() => expect(useAppStore.getState().user?.role).toBe('parent'));
});

it('a wrong code shows the server answer and keeps the form', async () => {
  mocked.forgotPassword.mockResolvedValue({ status: 'requested' });
  mocked.resetPassword.mockRejectedValue(new ApiError('x', 422, { codes: { code: 'code_invalid' } }));
  renderWithQuery(<ParentLoginScreen onBack={jest.fn()} />);
  fireEvent.press(screen.getByTestId('parent-login-forgot'));
  fireEvent.changeText(screen.getByTestId('forgot-email'), 'ana@example.com');
  await act(async () => {
    fireEvent.press(screen.getByTestId('forgot-submit'));
  });
  fireEvent.changeText(screen.getByTestId('forgot-code'), '654321');
  fireEvent.changeText(screen.getByTestId('forgot-password'), 'Novo1Geslo2026');
  fireEvent.changeText(screen.getByTestId('forgot-password-repeat'), 'Novo1Geslo2026');
  await act(async () => {
    fireEvent.press(screen.getByTestId('forgot-submit'));
  });
  expect(screen.getByTestId('forgot-error')).toHaveTextContent(S.errors.codeInvalid);
  expect(mocked.login).not.toHaveBeenCalled();
});
