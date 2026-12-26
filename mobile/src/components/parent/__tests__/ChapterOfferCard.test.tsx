/** M6-C06: the overview question, the chapter-2 offer with the store price, buy → start, pending → retry, »Ne zdaj«. */
import { act, fireEvent, screen } from '@testing-library/react-native';
import Purchases from 'react-native-purchases';

import { ApiError, api } from '@/api/client';
import ChapterOfferCard, { ChapterOfferCards } from '@/components/parent/ChapterOfferCard';
import { i18n } from '@/i18n';
import { answeredOffers, markOfferAnswered } from '@/modules/chapters/chapterOfferPrefs';
import { START_RETRIES } from '@/modules/chapters/chapters';
import { resetPurchasesForTests } from '@/modules/purchases/purchases';
import { useAppStore } from '@/store/appStore';
import { renderWithQuery } from '@/test-utils/renderWithQuery';

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  return { ...actual, api: { ...actual.api, getPetChapters: jest.fn(), startChapter: jest.fn(), declineChapterWish: jest.fn(), setChapterReminders: jest.fn() } };
});
jest.mock('@/config/env', () => {
  const actual = jest.requireActual<typeof import('@/config/env')>('@/config/env');
  return { ...actual, ENV: { ...actual.ENV, REVENUECAT_IOS_KEY: 'appl_test', REVENUECAT_ANDROID_KEY: 'goog_test' } };
});
jest.mock('expo-constants', () => {
  const actual = jest.requireActual<typeof import('expo-constants')>('expo-constants');
  return { ...actual, __esModule: true, default: { ...actual.default, executionEnvironment: 'bare' } };
});

const getPetChapters = api.getPetChapters as jest.Mock;
const startChapter = api.startChapter as jest.Mock;
const declineChapterWish = api.declineChapterWish as jest.Mock;
const setChapterReminders = api.setChapterReminders as jest.Mock;
const getProducts = Purchases.getProducts as jest.Mock;
const purchaseStoreProduct = Purchases.purchaseStoreProduct as jest.Mock;

const AVAILABLE = {
  chapter: 1,
  weeks_total: 12,
  started_at: '2026-09-01T10:00:00+02:00',
  ends_at: null,
  ended: true,
  age_frozen: true,
  next: { chapter: 2, status: 'available', product_id: 'petprep_chapter_2', weeks_total: 8 },
};

jest.setTimeout(20_000);

async function flush(times = 6) {
  for (let i = 0; i < times; i += 1) {
    await act(async () => {
      await new Promise((resolve) => setTimeout(resolve, 0));
    });
  }
}

beforeEach(async () => {
  jest.clearAllMocks();
  resetPurchasesForTests();
  await i18n.changeLanguage('sl');
  useAppStore.setState({ authToken: 'tok', bootStatus: 'ready', user: { id: 1, name: 'Starš', email: 'p@x.si', role: 'parent' } as never });
  getProducts.mockResolvedValue([{ identifier: 'petprep_chapter_2', priceString: '19,99 €' }]);
});

describe('ChapterOfferCard', () => {
  it('overview: question first; »Še ne« shows the offer with the store price; buying starts chapter 2 with the transaction id', async () => {
    getPetChapters.mockResolvedValue(AVAILABLE);
    purchaseStoreProduct.mockResolvedValue({ productIdentifier: 'petprep_chapter_2', customerInfo: {}, transaction: { transactionIdentifier: 'tx-2' } });
    startChapter.mockResolvedValue({ status: 'started', chapter: { ...AVAILABLE, chapter: 2, next: null } });
    renderWithQuery(<ChapterOfferCard petId={7} petName="Bafo" mode="overview" />);
    await flush();
    expect(screen.getByText('Bafo: 12-tedenski izziv je končan. Ste že dobili pravega psa?')).toBeTruthy();
    fireEvent.press(screen.getByTestId('chapter-offer-not-yet'));
    await flush();
    expect(screen.getByText('Isti ljubljenček, 8 novih tednov')).toBeTruthy();
    fireEvent.press(screen.getByText('Kupi poglavje 2 · 19,99 €'));
    await flush();
    expect(startChapter).toHaveBeenCalledWith(7, 'petprep_chapter_2', 'tx-2', expect.anything());
    expect(screen.getByTestId('chapter-offer-result')).toHaveTextContent('Poglavje 2 se je začelo. Novi ukazi bodo v šoli na voljo v nekaj minutah.');
    expect(await answeredOffers()).toEqual(['7:2']);
  });

  it('nothing while the server does not offer the next chapter', async () => {
    getPetChapters.mockResolvedValue({ ...AVAILABLE, next: { ...AVAILABLE.next, status: 'not_puppy' } });
    renderWithQuery(<ChapterOfferCard petId={7} petName="Bafo" mode="detail" />);
    await flush();
    expect(screen.queryByTestId('chapter-offer-7')).toBeNull();
  });

  it('detail: the offer directly, no »Ne zdaj«; no store product → »Nakup … ni mogoč«', async () => {
    getPetChapters.mockResolvedValue(AVAILABLE);
    getProducts.mockResolvedValue([]);
    renderWithQuery(<ChapterOfferCard petId={7} petName="Bafo" mode="detail" />);
    await flush();
    expect(screen.getByText('Poglavje 2 »Najstnik«')).toBeTruthy();
    expect(screen.getByTestId('chapter-offer-not-in-store')).toBeTruthy();
    expect(screen.queryByTestId('chapter-offer-not-now')).toBeNull();
    expect(screen.queryByTestId('chapter-offer-buy')).toBeNull();
  });

  it('purchase not on the server yet → pending, »Poskusi znova« starts with the same transaction', async () => {
    jest.useFakeTimers();
    try {
      getPetChapters.mockResolvedValue(AVAILABLE);
      purchaseStoreProduct.mockResolvedValue({ productIdentifier: 'petprep_chapter_2', customerInfo: {}, transaction: { transactionIdentifier: 'tx-9' } });
      startChapter.mockRejectedValue(new ApiError('no credit', 409, { reason: 'no_credit' }));
      renderWithQuery(<ChapterOfferCard petId={7} petName="Bafo" mode="detail" />);
      await act(async () => {
        await jest.advanceTimersByTimeAsync(50);
      });
      fireEvent.press(screen.getByTestId('chapter-offer-buy'));
      await act(async () => {
        await jest.advanceTimersByTimeAsync(20_000);
      });
      expect(startChapter).toHaveBeenCalledTimes(START_RETRIES + 1);
      expect(screen.getByTestId('chapter-offer-result')).toHaveTextContent(/Nakup je zabeležen/);
      startChapter.mockResolvedValue({ status: 'started', chapter: AVAILABLE });
      fireEvent.press(screen.getByTestId('chapter-offer-retry'));
      await act(async () => {
        await jest.advanceTimersByTimeAsync(50);
      });
      expect(startChapter).toHaveBeenLastCalledWith(7, 'petprep_chapter_2', 'tx-9', expect.anything());
      expect(purchaseStoreProduct).toHaveBeenCalledTimes(1);
      expect(screen.getByTestId('chapter-offer-result')).toHaveTextContent(/Poglavje 2 se je začelo/);
    } finally {
      jest.useRealTimers();
    }
  });

  it('overview list: only finished pets, »Ne zdaj« hides the card and is remembered', async () => {
    getPetChapters.mockResolvedValue(AVAILABLE);
    renderWithQuery(
      <ChapterOfferCards
        kids={[
          { pet_id: 7, certificate: { pet_id: 7 } },
          { pet_id: 8, certificate: null },
        ]}
        petName={() => 'Bafo'}
      />,
    );
    await flush();
    expect(getPetChapters).toHaveBeenCalledTimes(1);
    expect(getPetChapters).toHaveBeenCalledWith(7);
    fireEvent.press(screen.getByTestId('chapter-offer-not-yet'));
    fireEvent.press(screen.getByTestId('chapter-offer-not-now'));
    await flush();
    expect(screen.queryByTestId('chapter-offer-7')).toBeNull();
    expect(await answeredOffers()).toEqual(['7:2']);
  });

  it('»Dobili smo pravega psa« → thanks + the real-pet callback', async () => {
    getPetChapters.mockResolvedValue(AVAILABLE);
    const onRealPet = jest.fn();
    renderWithQuery(<ChapterOfferCard petId={7} petName="Bafo" mode="overview" onRealPet={onRealPet} />);
    await flush();
    fireEvent.press(screen.getByTestId('chapter-offer-real-pet'));
    await flush();
    expect(onRealPet).toHaveBeenCalled();
    expect(screen.getByTestId('chapter-offer-thanks')).toBeTruthy();
  });

  it('M6-C03: a child\'s open wish brings an answered pet\'s card back; »Ne zdaj« answers the wish on the server', async () => {
    await markOfferAnswered(7, 2);
    getPetChapters.mockResolvedValue({ ...AVAILABLE, wish: { wished_at: '2027-01-09T11:00:00+01:00' }, reminders_enabled: true });
    declineChapterWish.mockResolvedValue({ ...AVAILABLE, wish: null, reminders_enabled: true });
    renderWithQuery(<ChapterOfferCards kids={[{ pet_id: 7, certificate: { pet_id: 7 } }]} petName={() => 'Bafo'} />);
    await flush();
    expect(screen.getByTestId('chapter-offer-wish')).toHaveTextContent('Vaš otrok si želi naslednje poglavje.');
    // The offer directly (the question was answered before).
    expect(screen.getByText('Isti ljubljenček, 8 novih tednov')).toBeTruthy();
    fireEvent.press(screen.getByTestId('chapter-offer-not-now'));
    await flush();
    expect(declineChapterWish).toHaveBeenCalledWith(7);
    expect(screen.queryByTestId('chapter-offer-7')).toBeNull();
  });

  it('M6-C03: an answered pet without a wish shows nothing', async () => {
    await markOfferAnswered(7, 2);
    getPetChapters.mockResolvedValue({ ...AVAILABLE, wish: null, reminders_enabled: true });
    renderWithQuery(<ChapterOfferCards kids={[{ pet_id: 7, certificate: { pet_id: 7 } }]} petName={() => 'Bafo'} />);
    await flush();
    expect(screen.queryByTestId('chapter-offer-7')).toBeNull();
  });

  it('M6-C03: detail carries the switch »Opomniki za nova poglavja«', async () => {
    getPetChapters.mockResolvedValue({ ...AVAILABLE, wish: null, reminders_enabled: true });
    setChapterReminders.mockResolvedValue({ ...AVAILABLE, wish: null, reminders_enabled: false });
    renderWithQuery(<ChapterOfferCard petId={7} petName="Bafo" mode="detail" />);
    await flush();
    const toggle = screen.getByTestId('chapter-offer-reminders-switch');
    expect(toggle.props.value).toBe(true);
    fireEvent(toggle, 'valueChange', false);
    await flush();
    expect(setChapterReminders).toHaveBeenCalledWith(7, false);
    expect(screen.getByTestId('chapter-offer-reminders-switch').props.value).toBe(false);
  });
});

describe('M6-C07 chapter 3 »Starost«', () => {
  const AFTER_TWO = {
    ...AVAILABLE,
    chapter: 2,
    weeks_total: 8,
    next: { chapter: 3, status: 'available', product_id: 'petprep_chapter_3', weeks_total: 6 },
  };

  it('offers chapter 3 without the »real pet?« question, with its own texts, even after chapter 2 was answered', async () => {
    getPetChapters.mockResolvedValue(AFTER_TWO);
    getProducts.mockResolvedValue([{ identifier: 'petprep_chapter_3', priceString: '14,99 €' }]);
    await markOfferAnswered(7, 2);
    renderWithQuery(<ChapterOfferCards kids={[{ pet_id: 7, certificate: { pet_id: 7 } }]} petName={() => 'Bafo'} />);
    await flush();
    expect(screen.getByText('Poglavje 3 »Starost«')).toBeTruthy();
    expect(screen.queryByTestId('chapter-offer-not-yet')).toBeNull();
    expect(screen.getByText('Kupi poglavje 3 · 14,99 €')).toBeTruthy();
  });

  it('M6-C07e: chapter 2 with the 2 + 3 bundle; the bundle purchase starts chapter 2', async () => {
    getPetChapters.mockResolvedValue({ ...AVAILABLE, next: { ...AVAILABLE.next, bundle_product_id: 'petprep_chapters_2_3', paid: false } });
    getProducts.mockResolvedValue([
      { identifier: 'petprep_chapter_2', priceString: '19,99 €' },
      { identifier: 'petprep_chapters_2_3', priceString: '29,99 €' },
    ]);
    purchaseStoreProduct.mockResolvedValue({ productIdentifier: 'petprep_chapters_2_3', customerInfo: {}, transaction: { transactionIdentifier: 'tx-b' } });
    startChapter.mockResolvedValue({ status: 'started', chapter: { ...AVAILABLE, chapter: 2, next: null } });
    renderWithQuery(<ChapterOfferCard petId={7} petName="Bafo" mode="detail" />);
    await flush();
    expect(screen.getByText('Kupi poglavje 2 · 19,99 €')).toBeTruthy();
    fireEvent.press(screen.getByText('Kupi poglavji 2 in 3 · 29,99 €'));
    await flush();
    expect(startChapter).toHaveBeenCalledWith(7, 'petprep_chapters_2_3', 'tx-b', expect.anything());
  });

  it('M6-C07e: a chapter the family already paid for starts without a purchase', async () => {
    getPetChapters.mockResolvedValue({
      ...AVAILABLE,
      chapter: 2,
      weeks_total: 8,
      next: { chapter: 3, status: 'available', product_id: 'petprep_chapter_3', bundle_product_id: null, paid: true, weeks_total: 6 },
    });
    startChapter.mockResolvedValue({ status: 'started', chapter: { ...AVAILABLE, chapter: 3, next: null } });
    renderWithQuery(<ChapterOfferCard petId={7} petName="Bafo" mode="detail" />);
    await flush();
    expect(screen.getByTestId('chapter-offer-paid-note')).toHaveTextContent('To poglavje ste že plačali s paketom poglavij 2 in 3.');
    expect(screen.queryByTestId('chapter-offer-buy')).toBeNull();
    fireEvent.press(screen.getByText('Začni poglavje 3'));
    await flush();
    expect(purchaseStoreProduct).not.toHaveBeenCalled();
    expect(startChapter).toHaveBeenCalledWith(7, 'petprep_chapter_3', 'paid-7-3', expect.anything());
  });
});
