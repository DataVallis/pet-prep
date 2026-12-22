/**
 * M6-V04 — a tapped »Čas je za zdravilo« push opens »Okrevanje« over the child HUD: once, and
 * only for the pet on screen (the push of another profile's pet just shows the HUD).
 */
import { act, fireEvent, screen } from '@testing-library/react-native';

import { api } from '@/api/client';
import ChildHudScreen from '@/screens/ChildHudScreen';
import { useAppStore } from '@/store/appStore';
import { makeLiveChildState, makePet, makeRecovery } from '@/test-utils/fixtures';
import { renderWithQuery } from '@/test-utils/renderWithQuery';

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  return {
    ...actual,
    api: { ...actual.api, getChildPet: jest.fn(), getChildPetGrowth: jest.fn(), syncSteps: jest.fn(), logout: jest.fn() },
  };
});
jest.mock('@/hooks/usePetWebSocket', () => ({ usePetWebSocket: jest.fn() }));
jest.mock('@/modules/session/useSessionBootstrap', () => ({ useSessionBootstrap: () => ({ retry: jest.fn() }) }));
jest.mock('@/modules/push/pushPrompt', () => ({ maybeAskForPush: jest.fn(() => Promise.resolve('skipped')) }));

jest.setTimeout(20_000);

const state = makeLiveChildState({ recovery: makeRecovery() });

beforeEach(async () => {
  jest.clearAllMocks();
  (api.getChildPet as jest.Mock).mockResolvedValue(state);
  useAppStore.setState(useAppStore.getInitialState(), true);
  useAppStore.getState().signIn({ token: 't', user: { id: 2, name: 'Maja', email: null, role: 'child' }, pet: makePet(), awaitingContract: false });
  useAppStore.getState().setWsStatus('connected');
  renderWithQuery(<ChildHudScreen />);
  await screen.findByTestId('action-feed');
});

it('opens it once for the pet on screen', () => {
  act(() => useAppStore.getState().setRecoveryPetId(state.pet.id));
  expect(screen.getByTestId('recovery-dose-start')).toBeTruthy();
  expect(useAppStore.getState().recoveryPetId).toBeNull();
  fireEvent.press(screen.getByTestId('recovery-close'));
  expect(screen.queryByTestId('recovery')).toBeNull();
});

it('leaves the HUD alone for another pet', () => {
  act(() => useAppStore.getState().setRecoveryPetId(state.pet.id + 1));
  expect(screen.queryByTestId('recovery')).toBeNull();
  expect(useAppStore.getState().recoveryPetId).toBeNull();
});
