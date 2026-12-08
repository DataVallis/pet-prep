/**
 * M6-V02 — »Okrevanje«: home sections, the lesson (server questions → answers → verdict with
 * explanations), and the drawn medicine gestures — a bare tablet can be spat out (nothing is
 * posted), hidden in a treat it goes down; a syringe squeezed too fast doesn't count.
 */
import { act, fireEvent, screen } from '@testing-library/react-native';

import { api, type ChildPetState } from '@/api/client';
import { normalizeChildState, type ChildPetView } from '@/modules/childPet/childPetView';
import RecoveryOverlay from '@/modules/recovery/RecoveryOverlay';
import { useAppStore } from '@/store/appStore';
import { makeLiveChildState, makePet, makeRecovery, withEasyGestures } from '@/test-utils/fixtures';
import { renderWithQuery } from '@/test-utils/renderWithQuery';

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  return {
    ...actual,
    api: { ...actual.api, startRecoveryLesson: jest.fn(), answerRecoveryLesson: jest.fn(), giveRecoveryDose: jest.fn(), getChildPet: jest.fn() },
  };
});

const mocked = api as unknown as Record<string, jest.Mock>;
const T0 = Date.parse('2026-10-05T08:00:00+02:00');

function state(recovery: Record<string, unknown> = makeRecovery()): ChildPetState {
  return makeLiveChildState({ recovery });
}

function viewOf(s: ChildPetState, easy = false): ChildPetView {
  return withEasyGestures(normalizeChildState(s, 0, T0), easy);
}

async function flush(ms = 0) {
  await act(async () => {
    await jest.advanceTimersByTimeAsync(ms);
  });
}

beforeEach(() => {
  jest.clearAllMocks();
  jest.useFakeTimers({ doNotFake: ['nextTick', 'setImmediate'] });
  jest.setSystemTime(T0);
  const s = state();
  mocked.getChildPet.mockResolvedValue(s);
  mocked.giveRecoveryDose.mockResolvedValue({ status: 'accepted', state: s });
  useAppStore.setState(useAppStore.getInitialState(), true);
  useAppStore.getState().signIn({ token: 't', user: { id: 2, name: 'Maja', email: null, role: 'child' }, pet: makePet(), awaitingContract: false });
});

afterEach(() => {
  jest.useRealTimers();
});

it('home shows points, lesson, task and the due dose', () => {
  renderWithQuery(<RecoveryOverlay view={viewOf(state())} onClose={jest.fn()} />);
  expect(screen.getByTestId('recovery-points')).toHaveTextContent('Točke nazaj: 0 / 9');
  expect(screen.getByTestId('recovery-lesson-start')).toBeTruthy();
  expect(screen.getByTestId('recovery-task')).toHaveTextContent(/3 dni počisti vsak nered v eni uri/);
  expect(screen.getByTestId('recovery-dose-start')).toBeTruthy();
});

it('a bare tablet spat out posts nothing; hidden in a treat it is given', async () => {
  renderWithQuery(<RecoveryOverlay view={viewOf(state())} onClose={jest.fn()} random={() => 0} />);
  fireEvent.press(screen.getByTestId('recovery-dose-start'));
  fireEvent.press(screen.getByTestId('recovery-tablet-bare'));
  expect(screen.getByTestId('recovery-dose-hint')).toHaveTextContent(/izpljunil/);
  expect(mocked.giveRecoveryDose).not.toHaveBeenCalled();
  fireEvent.press(screen.getByTestId('recovery-tablet-treat'));
  await flush();
  expect(mocked.giveRecoveryDose).toHaveBeenCalledWith('tablet');
  expect(screen.getByTestId('recovery-dose-done')).toBeTruthy();
});

it('a syringe squeezed too fast does not count; a slow squeeze does', async () => {
  const s = state(makeRecovery({ medicine: { status: 'active', given: 1, total: 6, open_dose: { form: 'liquid', closes_at: null }, next_dose: null } }));
  renderWithQuery(<RecoveryOverlay view={viewOf(s)} onClose={jest.fn()} />);
  fireEvent.press(screen.getByTestId('recovery-dose-start'));
  fireEvent(screen.getByTestId('recovery-syringe'), 'pressIn');
  await flush(500);
  fireEvent(screen.getByTestId('recovery-syringe'), 'pressOut');
  expect(screen.getByTestId('recovery-dose-hint')).toHaveTextContent(/Prehitro/);
  expect(mocked.giveRecoveryDose).not.toHaveBeenCalled();
  fireEvent(screen.getByTestId('recovery-syringe'), 'pressIn');
  await flush(2500);
  fireEvent(screen.getByTestId('recovery-syringe'), 'pressOut');
  await flush();
  expect(mocked.giveRecoveryDose).toHaveBeenCalledWith('liquid');
});

it('easy gestures: one tap gives the syringe', async () => {
  const s = state(makeRecovery({ medicine: { status: 'active', given: 1, total: 6, open_dose: { form: 'liquid', closes_at: null }, next_dose: null } }));
  renderWithQuery(<RecoveryOverlay view={viewOf(s, true)} onClose={jest.fn()} />);
  fireEvent.press(screen.getByTestId('recovery-dose-start'));
  fireEvent.press(screen.getByTestId('recovery-syringe'));
  await flush();
  expect(mocked.giveRecoveryDose).toHaveBeenCalledWith('liquid');
});

it('flea drops: the wrong place gives a hint, between the shoulder blades counts', async () => {
  const s = state(makeRecovery({ medicine: { status: 'active', given: 2, total: 6, open_dose: { form: 'spot_on', closes_at: null }, next_dose: null } }));
  renderWithQuery(<RecoveryOverlay view={viewOf(s)} onClose={jest.fn()} />);
  fireEvent.press(screen.getByTestId('recovery-dose-start'));
  fireEvent.press(screen.getByTestId('recovery-spot-head'));
  expect(screen.getByTestId('recovery-dose-hint')).toBeTruthy();
  fireEvent.press(screen.getByTestId('recovery-spot-shoulders'));
  await flush();
  expect(mocked.giveRecoveryDose).toHaveBeenCalledWith('spot_on');
});

it('the lesson: server questions, answers sent once, verdict with explanations', async () => {
  const s = state();
  mocked.startRecoveryLesson.mockResolvedValue({
    status: 'accepted',
    lesson: { attempt: 1, max_attempts: 3, questions: [{ question: 'Q1?', options: ['a', 'b', 'c'] }, { question: 'Q2?', options: ['d', 'e', 'f'] }] },
    state: s,
  });
  mocked.answerRecoveryLesson.mockResolvedValue({
    status: 'accepted',
    result: { passed: false, correct: 1, total: 2, points: 0, attempts_left: 2, questions: [{ correct: true, correct_index: 0, explanation: 'Ker.' }, { correct: false, correct_index: 2, explanation: 'Zato.' }] },
    state: s,
  });
  renderWithQuery(<RecoveryOverlay view={viewOf(s)} onClose={jest.fn()} startOn="lesson" />);
  await flush();
  expect(screen.getByText('Q1?')).toBeTruthy();
  fireEvent.press(screen.getByTestId('recovery-option-0'));
  expect(screen.getByText('Q2?')).toBeTruthy();
  fireEvent.press(screen.getByTestId('recovery-option-1'));
  await flush();
  expect(mocked.answerRecoveryLesson).toHaveBeenCalledTimes(1);
  expect(mocked.answerRecoveryLesson).toHaveBeenCalledWith([0, 1]);
  expect(screen.getByTestId('recovery-lesson-failed')).toBeTruthy();
  expect(screen.getByText('→ f')).toBeTruthy();
  expect(screen.getByText('Zato.')).toBeTruthy();
});

it('a refused lesson start shows the reason', async () => {
  const { ApiError } = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  mocked.startRecoveryLesson.mockRejectedValue(new ApiError('x', 422, { status: 'refused', reason: 'lesson_too_soon', next_allowed_at: null, state: state() }));
  renderWithQuery(<RecoveryOverlay view={viewOf(state())} onClose={jest.fn()} startOn="lesson" />);
  await flush();
  expect(screen.getByTestId('recovery-lesson-error')).toHaveTextContent(/Malo počivaj/);
});
