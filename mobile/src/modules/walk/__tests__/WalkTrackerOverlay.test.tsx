/**
 * Walk overlay (M1-14) after the NativeWind → StyleSheet conversion (2026-10-05):
 * TestFlight showed it as unstyled black text in the top-left corner.
 */
import { fireEvent, render, screen } from '@testing-library/react-native';
import { StyleSheet, type ViewStyle } from 'react-native';

import { normalizeChildState } from '@/modules/childPet/childPetView';
import type { HealthStatus, StepHealth, StepPermission, StepSync } from '@/modules/steps/useStepSync';
import WalkTrackerOverlay, { WALK_STRINGS } from '@/modules/walk/WalkTrackerOverlay';
import { makeLiveChildState, makePlayState } from '@/test-utils/fixtures';

function makeHealth(
  status: HealthStatus = 'unavailable',
  source: StepHealth['source'] = 'healthkit',
  measure: StepHealth['measure'] = 'steps',
): StepHealth {
  return {
    status,
    source,
    measure,
    connect: jest.fn(() => Promise.resolve()),
    openSettings: jest.fn(() => Promise.resolve()),
    openStore: jest.fn(() => Promise.resolve()),
  };
}

function makeStepSync(permission: StepPermission, overrides: Partial<StepSync> = {}): StepSync {
  const health = overrides.health ?? makeHealth();
  return {
    permission,
    requestPermission: jest.fn(() => Promise.resolve()),
    syncNow: jest.fn(() => Promise.resolve()),
    isSyncing: false,
    canSync: permission === 'granted' || health.status === 'connected',
    adaptedMode: false,
    ...overrides,
    health,
  };
}

function renderOverlay(permission: StepPermission, opts: { steps?: number; caretakers?: number; sync?: Partial<StepSync>; play?: ReturnType<typeof makePlayState> } = {}) {
  const view = normalizeChildState(
    makeLiveChildState({
      steps: { steps_today: opts.steps ?? 1250, my_steps_today: 800, goal: 4000, energy_level: 30 },
      pet: { caretakers_count: opts.caretakers ?? 1 },
      ...(opts.play ? { play: opts.play } : {}),
    }),
  );
  const stepSync = makeStepSync(permission, opts.sync);
  const onClose = jest.fn();
  render(<WalkTrackerOverlay view={view} stepSync={stepSync} onClose={onClose} />);
  return { stepSync, onClose };
}

function correctGateAnswer(): number {
  const [a, b] = (String(screen.getByTestId('parental-gate-question').props.children).match(/\d+/g) ?? []).map(Number);
  return a * b;
}

function answerGate(value: string) {
  fireEvent.changeText(screen.getByTestId('parental-gate-input'), value);
  fireEvent.press(screen.getByTestId('parental-gate-submit'));
}

const flat = (testID: string): ViewStyle => StyleSheet.flatten(screen.getByTestId(testID).props.style) as ViewStyle;

describe('WalkTrackerOverlay', () => {
  it('renders as a full-screen dark HUD overlay, not unstyled text', () => {
    renderOverlay('undetermined');

    const root = flat('walk-overlay');
    expect(root).toMatchObject({ position: 'absolute', top: 0, left: 0, right: 0, bottom: 0 });
    expect(root.zIndex).toBe(30);
    expect(root.backgroundColor).toMatch(/^rgba\(/);
    expect(root.justifyContent).toBe('center');

    const card = StyleSheet.flatten(screen.getByTestId('walk-overlay').props.children.props.style) as ViewStyle;
    expect(card.borderRadius).toBe(24);
    expect(card.backgroundColor).toMatch(/^rgba\(18, 22, 20/);
  });

  it('shows the title, steps / goal and energy from the server', () => {
    renderOverlay('granted');

    expect(screen.getByText(WALK_STRINGS.title)).toBeTruthy();
    expect(screen.getByText(/1.250 \/ 4.000 korakov/)).toBeTruthy();
    expect(screen.getByText('Energija 30 %')).toBeTruthy();
  });

  it('fills the progress bar proportionally', () => {
    renderOverlay('granted', { steps: 1000 });
    const fill = StyleSheet.flatten(screen.getByTestId('walk-progress').props.children.props.style) as ViewStyle;
    expect(fill.width).toBe('25%');
  });

  it('asks for the step permission with the hint and the green button', () => {
    const { stepSync } = renderOverlay('undetermined');

    expect(screen.getByText(WALK_STRINGS.allowHint)).toBeTruthy();
    fireEvent.press(screen.getByText(WALK_STRINGS.allow));
    expect(stepSync.requestPermission).toHaveBeenCalledTimes(1);
  });

  it('refreshes the steps when allowed, disabled while syncing', () => {
    const { stepSync } = renderOverlay('granted');
    fireEvent.press(screen.getByTestId('walk-refresh'));
    expect(stepSync.syncNow).toHaveBeenCalledTimes(1);
  });

  it('shows "Shranjujem …" and blocks the button while syncing', () => {
    renderOverlay('granted', { sync: { isSyncing: true } });
    expect(screen.getByText(WALK_STRINGS.syncing)).toBeTruthy();
    expect(screen.getByTestId('walk-refresh').props.accessibilityState).toMatchObject({ disabled: true });
  });

  it.each([
    ['denied', WALK_STRINGS.denied],
    ['unavailable', WALK_STRINGS.unavailable],
  ] as const)('explains a %s step counter', (permission, text) => {
    renderOverlay(permission);
    expect(screen.getByText(text)).toBeTruthy();
    expect(screen.queryByText(WALK_STRINGS.allow)).toBeNull();
  });

  it('shows my own steps only when the dog is shared', () => {
    renderOverlay('granted', { caretakers: 2 });
    expect(screen.getByText('Tvoji koraki danes: 800')).toBeTruthy();
  });

  it('celebrates a reached goal', () => {
    renderOverlay('granted', { steps: 4000 });
    expect(screen.getByText(WALK_STRINGS.goalReached)).toBeTruthy();
  });

  it('closes with the X button', () => {
    const { onClose } = renderOverlay('granted');
    fireEvent.press(screen.getByLabelText(WALK_STRINGS.close));
    expect(onClose).toHaveBeenCalledTimes(1);
  });

  describe('Apple Health / Health Connect card (M3-04 / M3-05)', () => {
    it('undetermined: a kind explanation first, the system sheet only after "Poveži"', () => {
      const health = makeHealth('undetermined');
      renderOverlay('undetermined', { sync: { health } });
      expect(screen.getByText(WALK_STRINGS.health.title.ios)).toBeTruthy();
      expect(screen.getByText(WALK_STRINGS.health.body)).toBeTruthy();
      expect(health.connect).not.toHaveBeenCalled();
      fireEvent.press(screen.getByTestId('walk-health-connect'));
      expect(health.connect).toHaveBeenCalledTimes(1);
    });

    it('says what leaves the phone: only today’s step count', () => {
      renderOverlay('undetermined', { sync: { health: makeHealth('undetermined', 'health_connect') } });
      expect(screen.getByText(/samo današnje število korakov/)).toBeTruthy();
      expect(screen.getByText('Štej korake s Health Connect')).toBeTruthy();
    });

    it('connected (sensor denied): Health is the source → "Osveži", no dead-end text', () => {
      const { stepSync } = renderOverlay('denied', { sync: { health: makeHealth('connected') } });
      expect(screen.getByText(WALK_STRINGS.health.connected.ios)).toBeTruthy();
      expect(screen.getByText(WALK_STRINGS.health.iosHelp)).toBeTruthy();
      expect(screen.queryByText(WALK_STRINGS.denied)).toBeNull();
      fireEvent.press(screen.getByTestId('walk-refresh'));
      expect(stepSync.syncNow).toHaveBeenCalledTimes(1);
    });

    it('connected + sensor undetermined: the sensor permission button stays (fallback for a 0 Health read)', () => {
      const { stepSync } = renderOverlay('undetermined', { sync: { health: makeHealth('connected') } });
      expect(screen.getByText(WALK_STRINGS.health.connected.ios)).toBeTruthy();
      expect(screen.getByTestId('walk-refresh')).toBeTruthy();
      fireEvent.press(screen.getByTestId('walk-allow'));
      expect(stepSync.requestPermission).toHaveBeenCalledTimes(1);
    });

    it('undetermined Health + undetermined sensor: both offered', () => {
      renderOverlay('undetermined', { sync: { health: makeHealth('undetermined') } });
      expect(screen.getByTestId('walk-health-connect')).toBeTruthy();
      expect(screen.getByTestId('walk-allow')).toBeTruthy();
    });

    it('Android connected: no "only while open" footnote', () => {
      const { Platform } = jest.requireActual<typeof import('react-native')>('react-native');
      const original = Platform.OS;
      Object.defineProperty(Platform, 'OS', { value: 'android', configurable: true });
      try {
        renderOverlay('granted', { sync: { health: makeHealth('connected', 'health_connect') } });
        expect(screen.getByText(WALK_STRINGS.health.connected.android)).toBeTruthy();
        expect(screen.queryByText(WALK_STRINGS.androidNote)).toBeNull();
      } finally {
        Object.defineProperty(Platform, 'OS', { value: original, configurable: true });
      }
    });

    it('denied (Android): explains and opens Health Connect to retry', () => {
      const health = makeHealth('denied', 'health_connect');
      renderOverlay('granted', { sync: { health } });
      expect(screen.getByText(WALK_STRINGS.health.denied)).toBeTruthy();
      fireEvent.press(screen.getByTestId('walk-health-settings'));
      expect(health.openSettings).toHaveBeenCalledTimes(1);
      expect(screen.getByTestId('walk-refresh')).toBeTruthy(); // the sensor path still works
    });

    it('Health Connect missing / outdated: offers Google Play instead of a dead end — behind the parental gate', () => {
      const health = makeHealth('needs_update', 'health_connect');
      renderOverlay('unavailable', { sync: { health } });
      expect(screen.getByText(WALK_STRINGS.health.needsUpdate)).toBeTruthy();
      expect(screen.queryByText(WALK_STRINGS.unavailable)).toBeNull();
      fireEvent.press(screen.getByTestId('walk-health-store'));
      // The child's tap alone never leaves the app: the gate asks first.
      expect(health.openStore).not.toHaveBeenCalled();
      expect(screen.getByTestId('parental-gate')).toBeTruthy();
      answerGate(String(correctGateAnswer()));
      expect(health.openStore).toHaveBeenCalledTimes(1);
    });

    it('Google Play: a wrong gate answer or cancel never opens the store', () => {
      const health = makeHealth('needs_update', 'health_connect');
      renderOverlay('unavailable', { sync: { health } });
      fireEvent.press(screen.getByTestId('walk-health-store'));
      answerGate(String(correctGateAnswer() + 1));
      expect(screen.getByTestId('parental-gate-wrong')).toBeTruthy();
      fireEvent.press(screen.getByTestId('parental-gate-cancel'));
      expect(health.openStore).not.toHaveBeenCalled();
    });

    it('unavailable: no card at all', () => {
      renderOverlay('granted');
      expect(screen.queryByTestId('walk-health-card')).toBeNull();
      expect(screen.queryByTestId('walk-health-connected')).toBeNull();
    });
  });
});

describe('WalkTrackerOverlay — M5-T12 adapted mode (wheelchair pushes)', () => {
  it('says "potiskov", offers the pushes health card and no motion-sensor button', () => {
    renderOverlay('undetermined', {
      sync: { adaptedMode: true, canSync: false, health: makeHealth('undetermined', 'healthkit', 'pushes') },
    });
    expect(screen.getByText(/1.250 \/ 4.000 potiskov/)).toBeTruthy();
    expect(screen.getByText('Štej potiske z aplikacijo Zdravje')).toBeTruthy();
    expect(screen.queryByTestId('walk-allow')).toBeNull();
    expect(screen.queryByText(/korak/)).toBeNull();
  });

  it('connected: "Potiski iz aplikacije Zdravje" and "Osveži potiske"; shared pet shows my pushes', () => {
    renderOverlay('granted', {
      caretakers: 2,
      sync: { adaptedMode: true, canSync: true, health: makeHealth('connected', 'healthkit', 'pushes') },
    });
    expect(screen.getByText('Potiski iz aplikacije Zdravje')).toBeTruthy();
    expect(screen.getByText('Osveži potiske')).toBeTruthy();
    expect(screen.getByText('Tvoji potiski danes: 800')).toBeTruthy();
  });

  it('no health store: explains that pushes need Apple Health / Health Connect', () => {
    renderOverlay('granted', { sync: { adaptedMode: true, canSync: false, health: makeHealth('unavailable', null, 'pushes') } });
    expect(screen.getByText(/Potiske štejeta aplikacija Zdravje ali Health Connect/)).toBeTruthy();
  });

  it('Android: no pushes source — tells the child a parent logs the walk', () => {
    const { Platform } = jest.requireActual<typeof import('react-native')>('react-native');
    const original = Platform.OS;
    Object.defineProperty(Platform, 'OS', { value: 'android', configurable: true });
    try {
      renderOverlay('granted', { sync: { adaptedMode: true, canSync: false, health: makeHealth('unavailable', null, 'pushes') } });
      expect(screen.getByText(WALK_STRINGS.pushes.unavailableAndroid)).toBeTruthy();
      expect(screen.queryByText(/Potiske štejeta/)).toBeNull();
    } finally {
      Object.defineProperty(Platform, 'OS', { value: original, configurable: true });
    }
  });

  describe('steps from the ball game (M5-R12, David 2026-12-19)', () => {
    const learned = (steps_today: number) =>
      makePlayState({ fetch: { progress: 100, learned: true, learn_rounds_left: 0, steps_today, steps_max: 2400, next_steps_at: null } });

    it('says how many of today\'s steps came from playing ball', () => {
      renderOverlay('granted', { steps: 600, play: learned(600) });
      expect(screen.getByTestId('walk-from-fetch')).toHaveTextContent(WALK_STRINGS.fromFetch('600'));
    });

    it('shows nothing without fetch steps today or before the dog has learned to fetch', () => {
      renderOverlay('granted', { play: learned(0) });
      expect(screen.queryByTestId('walk-from-fetch')).toBeNull();
      renderOverlay('granted', {
        play: makePlayState({ fetch: { progress: 40, learned: false, learn_rounds_left: 2, steps_today: 0, steps_max: 0, next_steps_at: null } }),
      });
      expect(screen.queryByTestId('walk-from-fetch')).toBeNull();
      renderOverlay('granted');
      expect(screen.queryByTestId('walk-from-fetch')).toBeNull();
    });
  });
});
