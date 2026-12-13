/** M6-C03: the child's »new adventure« card — send / not now, thank-you line, no price. */
import { act, fireEvent, screen } from '@testing-library/react-native';

import { api } from '@/api/client';
import { i18n } from '@/i18n';
import ChapterWishNote from '@/modules/chapters/ChapterWishNote';
import { useAppStore } from '@/store/appStore';
import { renderWithQuery } from '@/test-utils/renderWithQuery';

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  return { ...actual, api: { ...actual.api, sendChapterWish: jest.fn(), dismissChapterWish: jest.fn() } };
});

const sendChapterWish = api.sendChapterWish as jest.Mock;
const dismissChapterWish = api.dismissChapterWish as jest.Mock;

async function flush(times = 4) {
  for (let i = 0; i < times; i += 1) {
    await act(async () => {
      await new Promise((resolve) => setTimeout(resolve, 0));
    });
  }
}

beforeEach(async () => {
  jest.clearAllMocks();
  await i18n.changeLanguage('sl');
  useAppStore.setState({ authToken: 'tok', bootStatus: 'ready', user: { id: 5, name: 'Maja', email: null, role: 'child' } as never });
});

describe('ChapterWishNote', () => {
  it('asks without a price; »Pošlji željo« sends and thanks; × closes', async () => {
    sendChapterWish.mockResolvedValue({ result: 'sent', status: 'wished', chapter: 2, weeks_total: 8 });
    const onClosed = jest.fn();
    renderWithQuery(<ChapterWishNote weeks={8} onClosed={onClosed} />);
    expect(screen.getByTestId('hud-chapter-wish')).toHaveTextContent(
      'Tvoj kuža je pripravljen na novo dogodivščino: poglavje »Najstnik« (8 tednov). Želiš staršem povedati?Pošlji željoNe zdaj',
    );
    expect(screen.queryByText(/€/)).toBeNull();
    fireEvent.press(screen.getByTestId('hud-chapter-wish-send'));
    await flush();
    expect(sendChapterWish).toHaveBeenCalledTimes(1);
    expect(screen.getByTestId('hud-chapter-wish-sent')).toHaveTextContent('Starši so dobili tvojo željo. Odločili se bodo sami.');
    fireEvent.press(screen.getByTestId('hud-chapter-wish-close'));
    expect(onClosed).toHaveBeenCalled();
  });

  it('»Ne zdaj« dismisses on the server and closes', async () => {
    dismissChapterWish.mockResolvedValue({ status: 'none', chapter: 2, weeks_total: 8 });
    const onClosed = jest.fn();
    renderWithQuery(<ChapterWishNote weeks={8} onClosed={onClosed} />);
    fireEvent.press(screen.getByTestId('hud-chapter-wish-not-now'));
    await flush();
    expect(dismissChapterWish).toHaveBeenCalledTimes(1);
    expect(onClosed).toHaveBeenCalled();
  });

  it('a failed send keeps the card and says so', async () => {
    sendChapterWish.mockRejectedValue(new Error('offline'));
    renderWithQuery(<ChapterWishNote weeks={8} onClosed={jest.fn()} />);
    fireEvent.press(screen.getByTestId('hud-chapter-wish-send'));
    await flush();
    expect(screen.getByTestId('hud-chapter-wish-error')).toBeTruthy();
    expect(screen.getByTestId('hud-chapter-wish')).toBeTruthy();
  });
});
