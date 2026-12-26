/** M6-C07d: the child's »Minilo je nekaj let …« card — once per pet + chapter-3 start on this phone. */
import { act, fireEvent, render, renderHook, screen } from '@testing-library/react-native';

import { i18n } from '@/i18n';
import { setChapterOfferStoreForTests, timeSkipSeen } from '@/modules/chapters/chapterOfferPrefs';
import TimeSkipNote, { useTimeSkip } from '@/modules/chapters/TimeSkipNote';

const memory = new Map<string, string>();

beforeEach(async () => {
  memory.clear();
  setChapterOfferStoreForTests({
    getItemAsync: async (k) => memory.get(k) ?? null,
    setItemAsync: async (k, v) => {
      memory.set(k, v);
    },
  });
  await i18n.changeLanguage('sl');
});

afterAll(() => setChapterOfferStoreForTests(null));

const START = '2027-03-20T10:00:00+00:00';

it('shows the card once and remembers »Razumem«', async () => {
  const { result, rerender } = renderHook(({ start }: { start: string | null }) => useTimeSkip(7, start), { initialProps: { start: null as string | null } });
  expect(result.current.show).toBe(false);
  rerender({ start: START });
  await act(async () => {});
  expect(result.current.show).toBe(true);

  const onDismiss = jest.fn(() => result.current.dismiss());
  render(<TimeSkipNote onDismiss={onDismiss} />);
  expect(screen.getByText('Minilo je nekaj let …')).toBeTruthy();
  await act(async () => {
    fireEvent.press(screen.getByTestId('hud-time-skip-ok'));
  });
  expect(result.current.show).toBe(false);
  expect(await timeSkipSeen(7, START)).toBe(true);
});
