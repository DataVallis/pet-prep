/**
 * M6-N02 — the surprise situation on the child HUD: card → question → one final answer → the
 * explanation (with the »tell a grown-up« line when dangerous and answered wrong); nothing without one or under a lock.
 */
import { fireEvent, screen, waitFor } from '@testing-library/react-native';

import { api } from '@/api/client';
import ChildHudScreen from '@/screens/ChildHudScreen';
import { useAppStore } from '@/store/appStore';
import { makeLiveChildState, makePet } from '@/test-utils/fixtures';
import { renderWithQuery } from '@/test-utils/renderWithQuery';

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  return {
    ...actual,
    api: { ...actual.api, getChildPet: jest.fn(), getChildPetGrowth: jest.fn(), syncSteps: jest.fn(), getChildSituation: jest.fn(), answerChildSituation: jest.fn() },
  };
});
jest.mock('@/hooks/usePetWebSocket', () => ({ usePetWebSocket: jest.fn() }));
jest.mock('@/modules/session/useSessionBootstrap', () => ({ useSessionBootstrap: () => ({ retry: jest.fn() }) }));
jest.mock('@/modules/push/pushPrompt', () => ({ maybeAskForPush: jest.fn(() => Promise.resolve('skipped')) }));

jest.setTimeout(20_000);

const getChildPet = api.getChildPet as jest.Mock;
const getSituation = api.getChildSituation as jest.Mock;
const answer = api.answerChildSituation as jest.Mock;
const OPEN = { id: 4, urgent: true, question: 'Kuža je pojedel čokolado.', options: ['Počakam', 'Povem odraslemu', 'Dam mu vodo'] };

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
  getSituation.mockResolvedValue({ situation: OPEN });
});

async function openCard() {
  renderWithQuery(<ChildHudScreen />);
  fireEvent.press(await screen.findByTestId('hud-situation'));
  expect(screen.getByTestId('situation-question')).toBeTruthy();
}

it('a tap only selects; the confirmed answer is sent once and explained', async () => {
  answer.mockResolvedValue({ result: { correct: false, right_option: 1, explanation: 'Čokolada je strupena.', urgent: true, source_url: 'https://example.org' } });
  await openCard();

  fireEvent.press(screen.getByTestId('situation-option-0'));
  expect(answer).not.toHaveBeenCalled();
  fireEvent.press(screen.getByTestId('situation-confirm'));

  await screen.findByTestId('situation-wrong');
  expect(answer).toHaveBeenCalledTimes(1);
  expect(answer).toHaveBeenCalledWith({ id: 4, option: 0 });
  expect(screen.getByTestId('situation-right-option').props.children).toBe('Povem odraslemu');
  expect(screen.getByText('Čokolada je strupena.')).toBeTruthy();
  expect(screen.getByTestId('situation-urgent')).toBeTruthy();
  expect(screen.getByTestId('situation-your-answer')).toHaveTextContent(/Počakam/);
  expect(screen.queryByTestId('situation-check')).toBeNull();

  fireEvent.press(screen.getByTestId('situation-done'));
  await waitFor(() => expect(screen.queryByTestId('situation')).toBeNull());
  expect(screen.queryByTestId('hud-situation')).toBeNull();
});

it('a right answer shows a check mark and no warning, also when dangerous', async () => {
  answer.mockResolvedValue({ result: { correct: true, right_option: 2, explanation: 'Tako je.', urgent: true, source_url: 'https://example.org' } });
  await openCard();
  fireEvent.press(screen.getByTestId('situation-option-2'));
  fireEvent.press(screen.getByTestId('situation-confirm'));
  await screen.findByTestId('situation-right');
  expect(screen.getByTestId('situation-check')).toBeTruthy();
  expect(screen.queryByTestId('situation-your-answer')).toBeNull();
  expect(screen.queryByTestId('situation-urgent')).toBeNull();
});

it('a refused answer says so calmly and asks the server again', async () => {
  answer.mockRejectedValue(new Error('422'));
  await openCard();
  fireEvent.press(screen.getByTestId('situation-option-2'));
  fireEvent.press(screen.getByTestId('situation-confirm'));
  await screen.findByTestId('situation-error');
  await waitFor(() => expect(getSituation).toHaveBeenCalledTimes(2));
});

it('shows nothing when no situation is open', async () => {
  getSituation.mockResolvedValue({ situation: null });
  renderWithQuery(<ChildHudScreen />);
  await screen.findByTestId('action-feed');
  await waitFor(() => expect(getSituation).toHaveBeenCalled());
  expect(screen.queryByTestId('hud-situation')).toBeNull();
});
