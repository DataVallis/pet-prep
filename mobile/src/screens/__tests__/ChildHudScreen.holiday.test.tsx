/**
 * M6-N03 — a holiday with a sitter on the child HUD: prepare card → sitter + bag → done; back home; the lock says
 * who looks after the pet.
 */
import { fireEvent, screen, waitFor } from '@testing-library/react-native';

import { api } from '@/api/client';
import ChildHudScreen from '@/screens/ChildHudScreen';
import LockedScreen from '@/screens/LockedScreen';
import { useAppStore } from '@/store/appStore';
import { makeLiveChildState, makePet } from '@/test-utils/fixtures';
import { renderWithQuery } from '@/test-utils/renderWithQuery';

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  return {
    ...actual,
    api: { ...actual.api, getChildPet: jest.fn(), getChildPetGrowth: jest.fn(), syncSteps: jest.fn(), getChildHoliday: jest.fn(), prepareChildHoliday: jest.fn() },
  };
});
jest.mock('@/hooks/usePetWebSocket', () => ({ usePetWebSocket: jest.fn() }));
jest.mock('@/modules/session/useSessionBootstrap', () => ({ useSessionBootstrap: () => ({ retry: jest.fn() }) }));
jest.mock('@/modules/push/pushPrompt', () => ({ maybeAskForPush: jest.fn(() => Promise.resolve('skipped')) }));

jest.setTimeout(20_000);

const getChildPet = api.getChildPet as jest.Mock;
const getHoliday = api.getChildHoliday as jest.Mock;
const prepare = api.prepareChildHoliday as jest.Mock;
const PLANNED = { starts_on: '2026-12-30', ends_on: '2027-01-02', status: 'planned', sitter: null, prepared: false, bag: ['food', 'leash'] };

beforeEach(() => {
  jest.clearAllMocks();
  useAppStore.setState(useAppStore.getInitialState(), true);
  useAppStore.getState().signIn({
    token: 'child-token',
    user: { id: 2, name: 'Maja', email: null, role: 'child' },
    pet: makePet({ id: 7 }),
    awaitingContract: false,
  });
  useAppStore.getState().setWsStatus('connected');
  getChildPet.mockResolvedValue(makeLiveChildState());
});

it('the child picks a sitter, packs everything and is done', async () => {
  getHoliday.mockResolvedValue({ holiday: PLANNED });
  prepare.mockResolvedValue({ holiday: { ...PLANNED, sitter: 'friend', prepared: true } });
  renderWithQuery(<ChildHudScreen />);
  fireEvent.press(await screen.findByTestId('hud-holiday-prepare'));

  fireEvent.press(screen.getByTestId('holiday-sitter-friend'));
  fireEvent.press(screen.getByTestId('holiday-bag-food'));
  expect(screen.getByTestId('holiday-confirm').props.accessibilityState).toMatchObject({ disabled: true });
  fireEvent.press(screen.getByTestId('holiday-bag-leash'));
  fireEvent.press(screen.getByTestId('holiday-confirm'));

  fireEvent.press(await screen.findByTestId('holiday-close-done'));
  expect(prepare).toHaveBeenCalledWith({ sitter: 'friend', packed: ['food', 'leash'] });
  await waitFor(() => expect(screen.queryByTestId('holiday')).toBeNull());
  expect(screen.queryByTestId('hud-holiday-prepare')).toBeNull();
});

it('welcomes the pet back once', async () => {
  getHoliday.mockResolvedValue({ holiday: { ...PLANNED, status: 'finished' } });
  renderWithQuery(<ChildHudScreen />);
  fireEvent.press(await screen.findByTestId('hud-holiday-back'));
  expect(screen.queryByTestId('hud-holiday-back')).toBeNull();
});

it('the lock says who looks after the pet; another hard stop keeps the usual text', async () => {
  useAppStore.setState({ lockState: 'hard_stop' });
  getHoliday.mockResolvedValue({ holiday: { ...PLANNED, status: 'active', prepared: true, sitter: 'friend' } });
  const first = renderWithQuery(<LockedScreen />);
  expect(await screen.findByText('Ljubljenček je na varstvu')).toBeTruthy();
  expect(screen.getByText(/Družinski prijatelji.*2\. 1\. 2027/)).toBeTruthy();
  first.unmount();

  getHoliday.mockResolvedValue({ holiday: null });
  renderWithQuery(<LockedScreen />);
  await waitFor(() => expect(getHoliday).toHaveBeenCalledTimes(2));
  expect(screen.queryByText('Ljubljenček je na varstvu')).toBeNull();
});
