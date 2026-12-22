/**
 * M6-V02 — »Okrevanje«: home sections, the lesson (server questions → answers → verdict with
 * explanations), and the medicine in both input modes. A finger gives it on the
 * drawing (drag / rub / squeeze, M6-V04); with easy gestures labelled buttons do.
 */
import * as Notifications from 'expo-notifications';
import { QueryClientProvider } from '@tanstack/react-query';
import { act, fireEvent, screen } from '@testing-library/react-native';

import { api, type ChildPetState } from '@/api/client';
import { normalizeChildState, type ChildPetView } from '@/modules/childPet/childPetView';
import { BODY_ZONES, HEAD_TARGETS, ITEM_HOME, ITEM_TIP, TABLET_HOME, TREAT_HOME, type Point } from '@/modules/recovery/doseGame';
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

// ── Medicine by hand (M6-V04) ─────────────────────────────────

/** A recovery whose open dose is `form`. */
function doseState(form: string): ChildPetState {
  return state(makeRecovery({ medicine: { status: 'active', given: 1, total: 6, open_dose: { form, closes_at: null }, next_dose: null } }));
}

/** What the server answers after a give: no open dose any more. */
function givenState(): ChildPetState {
  return state(
    makeRecovery({ medicine: { status: 'active', given: 2, total: 6, open_dose: null, next_dose: { form: 'tablet', opens_at: '2026-10-05T19:00:00+02:00' } } }),
  );
}

function touch(handler: 'Grant' | 'Move' | 'Release', p: Point) {
  const stage = screen.queryByTestId('recovery-stage');
  if (stage === null) return; // the dose went in while the finger was still down
  fireEvent(stage, `responder${handler}`, { nativeEvent: { locationX: p.x, locationY: p.y, pageX: p.x, pageY: p.y } });
}

/** One finger through the points (stage units; no layout in Jest → scale 1). */
function finger(...points: Point[]) {
  touch('Grant', points[0]);
  points.slice(1).forEach((p) => touch('Move', p));
  touch('Release', points[points.length - 1]);
}

function rubAt(p: Point, times: number) {
  finger(p, ...Array.from({ length: times }, (_, i) => ({ x: p.x + (i % 2 === 0 ? 20 : -20), y: p.y })));
}

const tipAt = (form: 'liquid' | 'spot_on' | 'ear_drops' | 'eye_drops', p: Point): Point => ({ x: p.x - ITEM_TIP[form].x, y: p.y - ITEM_TIP[form].y });

function openDose(form: string, o: { easy?: boolean; random?: () => number } = {}) {
  renderWithQuery(<RecoveryOverlay view={viewOf(doseState(form), o.easy)} onClose={jest.fn()} random={o.random} />);
  fireEvent.press(screen.getByTestId('recovery-dose-start'));
}

it('a given dose stays »well done« when the new state has no open dose (David 2026-12-22)', async () => {
  const view = viewOf(doseState('tablet'));
  const { client, rerender } = renderWithQuery(<RecoveryOverlay view={view} onClose={jest.fn()} random={() => 1} />);
  fireEvent.press(screen.getByTestId('recovery-dose-start'));
  finger(TABLET_HOME, HEAD_TARGETS.mouth);
  await flush();
  rerender(
    <QueryClientProvider client={client}>
      <RecoveryOverlay view={viewOf(givenState())} onClose={jest.fn()} />
    </QueryClientProvider>,
  );
  expect(screen.getByTestId('recovery-dose-done')).toHaveTextContent(/Bravo/);
  expect(screen.queryByText('Zdaj ni čas za zdravilo.')).toBeNull();
  fireEvent.press(screen.getByTestId('recovery-dose-back'));
  expect(screen.getByTestId('recovery-dose-next')).toBeTruthy();
});

it('a given dose clears its push from the lock screen, and only its own', async () => {
  const pushed = (identifier: string, type: string, petId: number) => ({ request: { identifier, content: { data: { type, pet_id: petId } } } });
  const view = viewOf(doseState('tablet'));
  jest
    .mocked(Notifications.getPresentedNotificationsAsync)
    .mockResolvedValueOnce([pushed('a', 'medicine_due', view.pet.id), pushed('b', 'soft_warning', view.pet.id), pushed('c', 'medicine_due', 999)] as never);
  renderWithQuery(<RecoveryOverlay view={view} onClose={jest.fn()} random={() => 1} />);
  fireEvent.press(screen.getByTestId('recovery-dose-start'));
  finger(TABLET_HOME, HEAD_TARGETS.mouth);
  await flush();
  expect(jest.mocked(Notifications.dismissNotificationAsync).mock.calls).toEqual([['a']]);
});

it('tablet: bare it can be spat out (nothing posted); hidden in the treat it goes down', async () => {
  openDose('tablet', { random: () => 0 });
  finger(TABLET_HOME, HEAD_TARGETS.mouth);
  expect(screen.getByTestId('recovery-dose-hint')).toHaveTextContent(/izpljunil/);
  finger(TREAT_HOME, HEAD_TARGETS.mouth);
  expect(screen.getByTestId('recovery-dose-hint')).toHaveTextContent(/prazen/);
  expect(mocked.giveRecoveryDose).not.toHaveBeenCalled();
  finger(TABLET_HOME, TREAT_HOME);
  expect(screen.queryByTestId('recovery-item')).toBeNull();
  finger(TREAT_HOME, HEAD_TARGETS.mouth);
  await flush();
  expect(mocked.giveRecoveryDose).toHaveBeenCalledTimes(1);
  expect(mocked.giveRecoveryDose).toHaveBeenCalledWith('tablet');
});

it('liquid: syringe to the mouth, then a slow squeeze; letting go early does not count', async () => {
  openDose('liquid');
  finger(ITEM_HOME, { x: 40, y: 60 });
  expect(screen.getByTestId('recovery-dose-hint')).toHaveTextContent(/Skoraj/);
  finger(ITEM_HOME, tipAt('liquid', HEAD_TARGETS.mouth));
  touch('Grant', ITEM_HOME);
  await flush(800);
  touch('Release', ITEM_HOME);
  expect(screen.getByTestId('recovery-dose-hint')).toHaveTextContent(/Prekratko/);
  await flush(3000);
  expect(mocked.giveRecoveryDose).not.toHaveBeenCalled();
  touch('Grant', ITEM_HOME);
  await flush(2600);
  expect(mocked.giveRecoveryDose).toHaveBeenCalledTimes(1);
  expect(mocked.giveRecoveryDose).toHaveBeenCalledWith('liquid');
});

it('flea drops: part the fur in the right place, pipette there, squeeze', async () => {
  openDose('spot_on');
  expect(screen.queryByTestId('recovery-ring')).toBeNull(); // »where?« is the child's question
  rubAt(BODY_ZONES.head, 20);
  expect(screen.getByTestId('recovery-dose-hint')).toHaveTextContent(/polizal/);
  expect(screen.getByTestId('recovery-ring')).toBeTruthy();
  rubAt(BODY_ZONES.shoulders, 10);
  finger(ITEM_HOME, tipAt('spot_on', BODY_ZONES.shoulders));
  expect(mocked.giveRecoveryDose).not.toHaveBeenCalled();
  touch('Grant', ITEM_HOME);
  await flush(1300);
  expect(mocked.giveRecoveryDose).toHaveBeenCalledWith('spot_on');
});

it('ear drops: bottle to the ear, then rub the ear', async () => {
  openDose('ear_drops');
  finger(ITEM_HOME, tipAt('ear_drops', HEAD_TARGETS.ear));
  rubAt(HEAD_TARGETS.eye, 20);
  expect(mocked.giveRecoveryDose).not.toHaveBeenCalled();
  rubAt(HEAD_TARGETS.ear, 10);
  await flush();
  expect(mocked.giveRecoveryDose).toHaveBeenCalledWith('ear_drops');
});

it('eye drops: from the front the pet turns away, from above it works', async () => {
  openDose('eye_drops');
  const eye = tipAt('eye_drops', HEAD_TARGETS.eye);
  finger(ITEM_HOME, { x: 40, y: eye.y }, { x: 100, y: eye.y }, eye);
  expect(screen.getByTestId('recovery-dose-hint')).toHaveTextContent(/od zgoraj/);
  expect(mocked.giveRecoveryDose).not.toHaveBeenCalled();
  finger(ITEM_HOME, { x: 20, y: 200 }, { x: 40, y: 0 }, { x: eye.x, y: eye.y - 70 }, eye);
  await flush();
  expect(mocked.giveRecoveryDose).toHaveBeenCalledWith('eye_drops');
});

it.each([
  ['tablet', ['recovery-tablet-treat']],
  ['liquid', ['recovery-syringe']],
  ['spot_on', ['recovery-spot-head', 'recovery-spot-shoulders']],
  ['ear_drops', ['recovery-ear-drip', 'recovery-ear-massage']],
  ['eye_drops', ['recovery-eye-front', 'recovery-eye-above']],
])('easy gestures: %s with labelled buttons', async (form, buttons) => {
  openDose(form, { easy: true });
  expect(screen.queryByTestId('recovery-stage')).toBeNull();
  buttons.forEach((id) => fireEvent.press(screen.getByTestId(id)));
  await flush();
  expect(mocked.giveRecoveryDose).toHaveBeenCalledTimes(1);
  expect(mocked.giveRecoveryDose).toHaveBeenCalledWith(form);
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
