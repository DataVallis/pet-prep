/** M6-V02 — the vet lock screen offers the lesson only while the server says it is open. */
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { fireEvent, render, screen } from '@testing-library/react-native';

import { childPetKey } from '@/hooks/queries/useChildPet';
import { normalizeChildState } from '@/modules/childPet/childPetView';
import LockedScreen from '@/screens/LockedScreen';
import { useAppStore } from '@/store/appStore';
import { makeLiveChildState, makeRecovery } from '@/test-utils/fixtures';

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  return { ...actual, api: { ...actual.api, startRecoveryLesson: jest.fn(() => new Promise(() => undefined)) } };
});

function renderLocked(recovery: Record<string, unknown> | undefined) {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false, gcTime: Infinity }, mutations: { gcTime: Infinity } } });
  client.setQueryData(childPetKey, normalizeChildState(makeLiveChildState(recovery === undefined ? {} : { recovery })));
  return render(
    <QueryClientProvider client={client}>
      <LockedScreen />
    </QueryClientProvider>,
  );
}

beforeEach(() => {
  useAppStore.setState(useAppStore.getInitialState(), true);
  useAppStore.getState().setLockState('illness');
});

it('shows »Lekcija pri veterinarju« while the lesson is open and opens it', () => {
  renderLocked(makeRecovery({ returned_at: null, medicine: { status: 'pending', given: 0, total: 0, open_dose: null, next_dose: null } }));
  fireEvent.press(screen.getByTestId('locked-vet-lesson'));
  expect(screen.getByTestId('recovery')).toBeTruthy();
});

it('no button without a recovery, after a pass, or without a query client', () => {
  const { unmount } = renderLocked(undefined);
  expect(screen.queryByTestId('locked-vet-lesson')).toBeNull();
  unmount();
  const r = renderLocked(makeRecovery({ lesson: { available: false, in_progress: false, passed: true, attempts: 1, max_attempts: 3, next_allowed_at: null } }));
  expect(screen.queryByTestId('locked-vet-lesson')).toBeNull();
  r.unmount();
  render(<LockedScreen />);
  expect(screen.queryByTestId('locked-vet-lesson')).toBeNull();
});
