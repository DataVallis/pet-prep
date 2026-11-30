/**
 * David 2026-11-30 (»ko so 4 gumbi bi lahko to bilo manjše … ko jih je 5 je ok kot je blo«): a puppy's
 * five-button dock stays full width; once »Pelji ven« is gone (grown dog) the four buttons keep the
 * 5-button slot size and the dock hugs them, centred (`hudLayout#dockFrame`).
 */
import { configure, screen } from '@testing-library/react-native';
import { StyleSheet, type ViewStyle } from 'react-native';

import { api } from '@/api/client';
import ChildHudScreen from '@/screens/ChildHudScreen';
import { dockFrame } from '@/modules/hud/hudLayout';
import { useAppStore } from '@/store/appStore';
import { makeLiveChildState, makePet, makeTakeOut } from '@/test-utils/fixtures';
import { renderWithQuery } from '@/test-utils/renderWithQuery';

configure({ defaultIncludeHiddenElements: true });

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  return {
    ...actual,
    api: { ...actual.api, getChildPet: jest.fn(), getChildPetGrowth: jest.fn(), syncSteps: jest.fn(), logout: jest.fn() },
  };
});
// iPhone SE.
const mockWindow = { width: 375, height: 667, scale: 2, fontScale: 1 };
jest.mock('react-native/Libraries/Utilities/useWindowDimensions', () => ({ __esModule: true, default: () => mockWindow }));
jest.mock('@/hooks/usePetWebSocket', () => ({ usePetWebSocket: jest.fn() }));
jest.mock('@/modules/session/useSessionBootstrap', () => ({ useSessionBootstrap: () => ({ retry: jest.fn() }) }));
jest.mock('@/modules/push/pushPrompt', () => ({ maybeAskForPush: jest.fn(() => Promise.resolve('skipped')) }));

jest.setTimeout(20_000);

const getChildPet = api.getChildPet as jest.Mock;

async function renderHud(state: ReturnType<typeof makeLiveChildState>) {
  getChildPet.mockResolvedValue(state);
  renderWithQuery(<ChildHudScreen />);
  await screen.findByTestId('action-feed');
}

const dockStyle = () => StyleSheet.flatten(screen.getByTestId('hud-dock').props.style) as ViewStyle;
const buttonWidth = (id: string) => (StyleSheet.flatten(screen.getByTestId(id).props.style) as ViewStyle).width;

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
});

describe('ChildHudScreen action dock width', () => {
  it('five buttons (puppy with »Pelji ven«): full width, 20 pt from both edges, compact buttons', async () => {
    await renderHud(makeLiveChildState({ behaviour: { take_out: makeTakeOut(), can_take_out: true } }));
    expect(screen.getByTestId('action-take-out')).toBeTruthy();
    expect(dockStyle()).toMatchObject({ left: 20, right: 20 });
    expect(buttonWidth('action-feed')).toBe(54);
  });

  it('four buttons (grown dog): same slot size, the dock hugs them and is centred', async () => {
    await renderHud(makeLiveChildState({ behaviour: { take_out: null, can_take_out: false } }));
    expect(screen.queryByTestId('action-take-out')).toBeNull();
    const style = dockStyle();
    const frame = dockFrame(375, 4);
    // (375 − 40 − 24 − 2) / 5 = 61.8 pt per slot; half a slot more on each side.
    expect(frame.slotWidth).toBeCloseTo(61.8);
    expect(style.left).toBeCloseTo(20 + 61.8 / 2);
    expect(style.right).toBe(style.left);
    // Dock width = 4 slots + padding + border.
    expect(375 - Number(style.left) - Number(style.right)).toBeCloseTo(4 * 61.8 + 24 + 2);
    // Buttons are as big as in the five-button dock.
    expect(buttonWidth('action-feed')).toBe(54);
    expect(buttonWidth('action-clean')).toBe(54);
  });
});
