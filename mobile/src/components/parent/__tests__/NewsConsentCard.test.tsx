/** M6-S19: the news switch in Nadzor — hidden for an older server, saves, keeps the state on a failure. */
import { act, fireEvent, screen, waitFor } from '@testing-library/react-native';

import { ApiError, api } from '@/api/client';
import NewsConsentCard from '@/components/parent/NewsConsentCard';
import { renderWithQuery } from '@/test-utils/renderWithQuery';

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  return { ...actual, api: { ...actual.api, getUser: jest.fn(), updateNewsConsent: jest.fn() } };
});

const getUser = api.getUser as jest.Mock;
const update = api.updateNewsConsent as jest.Mock;
const USER = { id: 7, name: 'Ana', email: 'ana@example.com', role: 'parent', pet: null };

describe('NewsConsentCard', () => {
  beforeEach(() => jest.clearAllMocks());

  it('shows nothing when the server does not know the consent', async () => {
    getUser.mockResolvedValue(USER);
    renderWithQuery(<NewsConsentCard />);
    await act(async () => undefined);
    expect(screen.queryByTestId('news-consent-card')).toBeNull();
  });

  it('gives the consent and shows it', async () => {
    getUser.mockResolvedValue({ ...USER, news_consent: false });
    update.mockResolvedValue({ message: 'ok', settings: { timezone: 'Europe/Ljubljana', acquisition_source: null, news_consent: true } });
    renderWithQuery(<NewsConsentCard />);
    fireEvent(await screen.findByTestId('news-consent-switch'), 'valueChange', true);
    await waitFor(() => expect(update).toHaveBeenCalledWith(true));
    await waitFor(() => expect(screen.getByTestId('news-consent-switch').props.value).toBe(true));
  });

  it('keeps the old state and says so when saving fails', async () => {
    getUser.mockResolvedValue({ ...USER, news_consent: true });
    update.mockRejectedValue(new ApiError('x', 500, {}));
    renderWithQuery(<NewsConsentCard />);
    fireEvent(await screen.findByTestId('news-consent-switch'), 'valueChange', false);
    expect(await screen.findByTestId('news-consent-error')).toBeTruthy();
    expect(screen.getByTestId('news-consent-switch').props.value).toBe(true);
  });
});
