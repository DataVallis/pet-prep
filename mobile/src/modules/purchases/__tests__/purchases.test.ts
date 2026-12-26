import Purchases from 'react-native-purchases';

import { ApiError, api } from '@/api/client';
import { queryClient } from '@/api/queryClient';
import { i18n } from '@/i18n';
import { logout } from '@/modules/session/logout';
import { useAppStore } from '@/store/appStore';
import { BILLING_KEY, pollBilling, purchaseLanded, readBilling, type Billing } from '../billing';
import { purchaseOutcomeMessage, restoreOutcomeMessage } from '../messages';
import {
  ensureParentIdentified,
  fetchOfferings,
  fetchSubscriptionProducts,
  getPurchasesStatus,
  handleCustomerInfo,
  mapPurchaseError,
  purchasePackage,
  PURCHASES_LOGOUT_TIMEOUT_MS,
  resetPurchasesForTests,
  resetPurchasesIdentity,
  resolvePurchasesKey,
  restorePurchases,
  storeProductMatches,
  type ConfigureOptions,
} from '../purchases';

// The manual mock's fixtures (not part of the real package's types).
const { makeCustomerInfo, makePurchasesError, PURCHASES_ERROR_CODE } = jest.requireMock<{
  makeCustomerInfo: (active?: string[], products?: string[]) => ReturnType<typeof Object>;
  makePurchasesError: (code: string, userCancelled?: boolean | null) => object;
  PURCHASES_ERROR_CODE: Record<string, string>;
}>('react-native-purchases');

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  return { ...actual, api: { ...actual.api, logout: jest.fn(() => Promise.resolve({ message: 'ok' })), getBilling: jest.fn(), activateChallenge: jest.fn(), createChallengeIntent: jest.fn() } };
});

const sdk = Purchases as unknown as Record<string, jest.Mock>;
const getBilling = api.getBilling as jest.Mock;
const activateChallenge = api.activateChallenge as jest.Mock;
const createChallengeIntent = api.createChallengeIntent as jest.Mock;

beforeEach(() => {
  createChallengeIntent.mockResolvedValue({ intent_id: 1, pet_id: 7, expires_at: '2026-10-07T10:30:00+00:00' });
});

const KEYS = { REVENUECAT_IOS_KEY: 'appl_test', REVENUECAT_ANDROID_KEY: 'goog_test' };
const OPTS: ConfigureOptions = { platform: 'ios', keys: KEYS, executionEnvironment: 'bare' };
const PKG = { identifier: '$rc_lifetime' } as unknown as Parameters<typeof purchasePackage>[0];

function signIn(role: 'parent' | 'child', id = 7) {
  useAppStore.getState().signIn({
    token: `tok-${id}`,
    user: { id, name: 'X', email: role === 'parent' ? 'p@x.si' : null, role },
    pet: null,
  });
}

const pet = (status: 'trial' | 'payment_required' | 'paid') => ({
  pet_id: 7,
  plan: 'challenge',
  status,
  trial_ends_at: '2026-10-14T12:00:00+02:00',
  paid_at: status === 'paid' ? '2026-10-07T12:00:00+02:00' : null,
  trial_available: true,
  deletion_loses_purchase: status === 'paid',
});
const active = () => ({ credits_available: 0, pets: [pet('paid')] });
const inactive = { credits_available: 0, pets: [pet('trial')] };
const TARGET = { petId: 7, baselineCredits: 0 };

beforeEach(() => {
  jest.clearAllMocks();
  resetPurchasesForTests();
  queryClient.clear();
  useAppStore.setState(useAppStore.getInitialState(), true);
});

afterEach(() => {
  jest.useRealTimers();
});

describe('resolvePurchasesKey', () => {
  it('picks the platform key and trims it', () => {
    expect(resolvePurchasesKey(OPTS)).toBe('appl_test');
    expect(resolvePurchasesKey({ ...OPTS, platform: 'android' })).toBe('goog_test');
    expect(resolvePurchasesKey({ ...OPTS, keys: { ...KEYS, REVENUECAT_IOS_KEY: '  appl_x ' } })).toBe('appl_x');
  });

  it('is null for a missing key, web and Expo Go', () => {
    expect(resolvePurchasesKey({ ...OPTS, keys: { ...KEYS, REVENUECAT_IOS_KEY: '' } })).toBeNull();
    expect(resolvePurchasesKey({ ...OPTS, keys: { ...KEYS, REVENUECAT_IOS_KEY: '   ' } })).toBeNull();
    expect(resolvePurchasesKey({ ...OPTS, platform: 'web' })).toBeNull();
    expect(resolvePurchasesKey({ ...OPTS, executionEnvironment: 'storeClient' })).toBeNull();
  });
});

describe('missing key', () => {
  it('disables purchases without touching the SDK or the network', async () => {
    signIn('parent');
    const noKey = { ...OPTS, keys: { REVENUECAT_IOS_KEY: '', REVENUECAT_ANDROID_KEY: '' } };

    await expect(ensureParentIdentified(noKey)).resolves.toBe(false);
    expect(getPurchasesStatus()).toBe('disabled');
    await expect(purchasePackage(PKG)).resolves.toEqual({ status: 'unavailable' });
    await expect(restorePurchases()).resolves.toEqual({ status: 'unavailable' });
    await expect(fetchOfferings()).rejects.toMatchObject({ reason: 'unavailable' });
    await logout();

    for (const fn of Object.values(sdk)) if (jest.isMockFunction(fn)) expect(fn).not.toHaveBeenCalled();
    expect(getBilling).not.toHaveBeenCalled();
  });

  it('a throwing configure (native module missing) also just disables', async () => {
    sdk.configure.mockImplementationOnce(() => {
      throw new Error('RNPurchases not found');
    });
    signIn('parent');
    await expect(ensureParentIdentified(OPTS)).resolves.toBe(false);
    expect(getPurchasesStatus()).toBe('disabled');
  });
});

describe('identity', () => {
  it('configures once with the parent id as appUserID (no anonymous user, no logIn)', async () => {
    signIn('parent', 7);
    const [a, b] = await Promise.all([ensureParentIdentified(OPTS), ensureParentIdentified(OPTS)]);
    expect(a && b).toBe(true);
    await ensureParentIdentified(OPTS);

    expect(sdk.configure).toHaveBeenCalledTimes(1);
    expect(sdk.configure).toHaveBeenCalledWith({ apiKey: 'appl_test', appUserID: '7' });
    expect(sdk.addCustomerInfoUpdateListener).toHaveBeenCalledTimes(1);
    expect(sdk.logIn).not.toHaveBeenCalled();
    expect(getPurchasesStatus()).toBe('ready');
  });

  it('never configures, identifies or buys in a child session', async () => {
    signIn('child', 9);
    await expect(ensureParentIdentified(OPTS)).resolves.toBe(false);
    await expect(purchasePackage(PKG)).resolves.toEqual({ status: 'not_allowed' });
    await expect(restorePurchases()).resolves.toEqual({ status: 'not_allowed' });
    await expect(fetchOfferings()).rejects.toMatchObject({ reason: 'not_allowed' });

    expect(sdk.configure).not.toHaveBeenCalled();
    expect(sdk.logIn).not.toHaveBeenCalled();
    expect(sdk.purchasePackage).not.toHaveBeenCalled();
    expect(sdk.restorePurchases).not.toHaveBeenCalled();
    expect(sdk.getOfferings).not.toHaveBeenCalled();
  });

  it('a child after a parent on the same install gets nothing (no logIn)', async () => {
    signIn('parent', 7);
    await ensureParentIdentified(OPTS);
    await logout();
    signIn('child', 9);
    await expect(ensureParentIdentified(OPTS)).resolves.toBe(false);
    await expect(purchasePackage(PKG)).resolves.toEqual({ status: 'not_allowed' });
    expect(sdk.logIn).not.toHaveBeenCalled();
    expect(sdk.purchasePackage).not.toHaveBeenCalled();
  });

  it('logout() logs the parent out of RevenueCat; the next parent is logged in', async () => {
    signIn('parent', 7);
    await ensureParentIdentified(OPTS);
    await logout();
    expect(sdk.logOut).toHaveBeenCalledTimes(1);
    expect(getPurchasesStatus()).toBe('idle');

    signIn('parent', 8);
    await expect(ensureParentIdentified(OPTS)).resolves.toBe(true);
    expect(sdk.logIn).toHaveBeenCalledWith('8');
    expect(sdk.configure).toHaveBeenCalledTimes(1);
  });

  it('logout of a child session never calls the SDK', async () => {
    signIn('child', 9);
    await logout();
    expect(sdk.logOut).not.toHaveBeenCalled();
  });

  it('a hanging RevenueCat logOut is cut off after the budget and leaves no timer', async () => {
    jest.useFakeTimers();
    signIn('parent', 7);
    await ensureParentIdentified(OPTS);
    sdk.logOut.mockImplementationOnce(() => new Promise(() => undefined));
    let done = false;
    void resetPurchasesIdentity().then(() => {
      done = true;
    });
    await jest.advanceTimersByTimeAsync(PURCHASES_LOGOUT_TIMEOUT_MS - 1);
    expect(done).toBe(false);
    await jest.advanceTimersByTimeAsync(1);
    expect(done).toBe(true);
    expect(jest.getTimerCount()).toBe(0);
  });

  it('a logIn that finishes after logout is undone, not applied', async () => {
    signIn('parent', 7);
    await ensureParentIdentified(OPTS);
    await logout();
    signIn('parent', 8);
    let finishLogIn: () => void = () => undefined;
    sdk.logIn.mockImplementationOnce(() => new Promise((resolve) => (finishLogIn = () => resolve({ customerInfo: makeCustomerInfo(), created: false }))));
    const pending = ensureParentIdentified(OPTS);
    await resetPurchasesIdentity(); // logout while logIn is in flight
    sdk.logOut.mockClear();
    finishLogIn();
    await expect(pending).resolves.toBe(false);
    expect(sdk.logOut).toHaveBeenCalledTimes(1);
    expect(getPurchasesStatus()).toBe('idle');
  });

  it('a failed logIn sets error once and does not retry by itself', async () => {
    signIn('parent', 7);
    await ensureParentIdentified(OPTS);
    await logout();
    signIn('parent', 8);
    sdk.logIn.mockRejectedValueOnce(makePurchasesError(PURCHASES_ERROR_CODE.NETWORK_ERROR));
    await expect(ensureParentIdentified(OPTS)).resolves.toBe(false);
    expect(getPurchasesStatus()).toBe('error');
    expect(sdk.logIn).toHaveBeenCalledTimes(1);
    // The next explicit action tries exactly once more.
    await expect(restorePurchases()).resolves.toEqual({ status: 'nothing' });
    expect(sdk.logIn).toHaveBeenCalledTimes(2);
  });
});

describe('mapPurchaseError', () => {
  it.each([
    ['PURCHASE_CANCELLED_ERROR', 'cancelled'],
    ['PAYMENT_PENDING_ERROR', 'pending'],
    ['PRODUCT_ALREADY_PURCHASED_ERROR', 'already_owned'],
    ['RECEIPT_ALREADY_IN_USE_ERROR', 'already_owned'],
    ['NETWORK_ERROR', 'network'],
    ['OFFLINE_CONNECTION_ERROR', 'network'],
    ['PURCHASE_NOT_ALLOWED_ERROR', 'not_allowed'],
    ['INSUFFICIENT_PERMISSIONS_ERROR', 'not_allowed'],
    ['CONFIGURATION_ERROR', 'unavailable'],
    ['STORE_PROBLEM_ERROR', 'store_problem'],
    ['PRODUCT_NOT_AVAILABLE_FOR_PURCHASE_ERROR', 'store_problem'],
    ['UNKNOWN_ERROR', 'store_problem'],
  ])('%s → %s', (name, expected) => {
    expect(mapPurchaseError(makePurchasesError(PURCHASES_ERROR_CODE[name]))).toBe(expected);
  });

  it('userCancelled wins; garbage is a store problem', () => {
    expect(mapPurchaseError(makePurchasesError(PURCHASES_ERROR_CODE.UNKNOWN_ERROR, true))).toBe('cancelled');
    expect(mapPurchaseError(new Error('boom'))).toBe('store_problem');
    expect(mapPurchaseError(null)).toBe('store_problem');
    expect(mapPurchaseError({ code: 'nope' })).toBe('store_problem');
  });
});

describe('purchasePackage', () => {
  beforeEach(async () => {
    signIn('parent', 7);
    await ensureParentIdentified(OPTS);
  });

  it('success: polls the server billing until the dog is paid (bounded)', async () => {
    jest.useFakeTimers();
    sdk.purchasePackage.mockResolvedValueOnce({ productIdentifier: 'p', customerInfo: makeCustomerInfo(['challenge']), transaction: {} });
    getBilling.mockResolvedValueOnce(inactive).mockRejectedValueOnce(new Error('offline')).mockResolvedValueOnce(active());

    const result = purchasePackage(PKG, TARGET);
    await jest.advanceTimersByTimeAsync(10_000);
    await expect(result).resolves.toEqual({ status: 'success', serverConfirmed: true });
    expect(getBilling).toHaveBeenCalledTimes(3);
    expect(queryClient.getQueryData<Billing>(BILLING_KEY)?.pets[0].status).toBe('paid');
    expect(activateChallenge).not.toHaveBeenCalled(); // the webhook auto-assigned it
  });

  it('M6-U03: the score choice of an upgrade travels with the intent and the activation', async () => {
    jest.useFakeTimers();
    sdk.purchasePackage.mockResolvedValueOnce({ productIdentifier: 'p', customerInfo: makeCustomerInfo(), transaction: {} });
    getBilling.mockResolvedValueOnce({ credits_available: 1, pets: [pet('trial')] }).mockResolvedValueOnce(active());
    activateChallenge.mockResolvedValueOnce({ status: 'activated' });

    const result = purchasePackage(PKG, { ...TARGET, keepScore: true });
    await jest.advanceTimersByTimeAsync(10_000);
    await expect(result).resolves.toEqual({ status: 'success', serverConfirmed: true });
    expect(createChallengeIntent).toHaveBeenCalledWith(7, true);
    expect(activateChallenge).toHaveBeenCalledWith(7, true);
  });

  it('success: a new credit that was not auto-assigned is activated for the dog bought for', async () => {
    jest.useFakeTimers();
    sdk.purchasePackage.mockResolvedValueOnce({ productIdentifier: 'p', customerInfo: makeCustomerInfo(), transaction: {} });
    getBilling.mockResolvedValueOnce({ credits_available: 1, pets: [pet('trial')] }).mockResolvedValueOnce(active());
    activateChallenge.mockResolvedValueOnce({ status: 'activated' });

    const result = purchasePackage(PKG, TARGET);
    await jest.advanceTimersByTimeAsync(10_000);
    await expect(result).resolves.toEqual({ status: 'success', serverConfirmed: true });
    expect(activateChallenge).toHaveBeenCalledTimes(1);
    expect(activateChallenge).toHaveBeenCalledWith(7);
    expect(queryClient.getQueryData<Billing>(BILLING_KEY)?.pets[0].status).toBe('paid');
  });

  it('success: gives up after 5 reads × 2 s when the webhook is late', async () => {
    jest.useFakeTimers();
    sdk.purchasePackage.mockResolvedValueOnce({ productIdentifier: 'p', customerInfo: makeCustomerInfo(['challenge']), transaction: {} });
    getBilling.mockResolvedValue(inactive);
    // M6-U01: one activation is still tried (idempotent) — the webhook has not arrived: 409.
    activateChallenge.mockRejectedValueOnce(new ApiError('no credit', 409, { reason: 'no_credit' }));
    const invalidate = jest.spyOn(queryClient, 'invalidateQueries');

    const result = purchasePackage(PKG, TARGET);
    await jest.advanceTimersByTimeAsync(60_000);
    await expect(result).resolves.toEqual({ status: 'success', serverConfirmed: false });
    expect(activateChallenge).toHaveBeenCalledTimes(1);
    // 5 polls + one refresh after the activation try.
    expect(getBilling).toHaveBeenCalledTimes(6);
    expect(invalidate).toHaveBeenCalledWith({ queryKey: BILLING_KEY });
    // Nothing keeps polling (the only timer left is TanStack's cache GC of the written list).
    await jest.advanceTimersByTimeAsync(10 * 60_000);
    expect(getBilling).toHaveBeenCalledTimes(6);
  });

  it('M6-U01: records the purchase intent for the pet BEFORE the store sheet opens', async () => {
    jest.useFakeTimers();
    const order: string[] = [];
    createChallengeIntent.mockImplementationOnce(async () => {
      order.push('intent');
      return { intent_id: 1 };
    });
    sdk.purchasePackage.mockImplementationOnce(async () => {
      order.push('sheet');
      return { productIdentifier: 'p', customerInfo: makeCustomerInfo(['challenge']), transaction: {} };
    });
    getBilling.mockResolvedValue(active());

    const result = purchasePackage(PKG, TARGET);
    await jest.advanceTimersByTimeAsync(10_000);
    await expect(result).resolves.toEqual({ status: 'success', serverConfirmed: true });
    expect(createChallengeIntent).toHaveBeenCalledWith(7);
    expect(order).toEqual(['intent', 'sheet']);
  });

  it('M6-U01: a failed intent never opens the store sheet (nothing charged)', async () => {
    createChallengeIntent.mockRejectedValueOnce(new ApiError('legacy', 422, { reason: 'legacy_profile' }));
    await expect(purchasePackage(PKG, TARGET)).resolves.toEqual({ status: 'intent_failed' });
    expect(sdk.purchasePackage).not.toHaveBeenCalled();
    expect(getBilling).not.toHaveBeenCalled();

    createChallengeIntent.mockRejectedValueOnce(new TypeError('Network request failed'));
    await expect(purchasePackage(PKG, TARGET)).resolves.toEqual({ status: 'intent_failed' });
    expect(sdk.purchasePackage).not.toHaveBeenCalled();
    expect(purchaseOutcomeMessage({ status: 'intent_failed' })).toMatch(/nič ni bilo zaračunano|nothing was charged/);
  });

  it('M6-U01: no target pet (restore-style purchase) → no intent', async () => {
    sdk.purchasePackage.mockRejectedValueOnce(makePurchasesError(PURCHASES_ERROR_CODE.PURCHASE_CANCELLED_ERROR));
    await expect(purchasePackage(PKG)).resolves.toEqual({ status: 'cancelled' });
    expect(createChallengeIntent).not.toHaveBeenCalled();
  });

  it('logout stops the polling', async () => {
    jest.useFakeTimers();
    sdk.purchasePackage.mockResolvedValueOnce({ productIdentifier: 'p', customerInfo: makeCustomerInfo(['challenge']), transaction: {} });
    getBilling.mockResolvedValue(inactive);
    const result = purchasePackage(PKG, TARGET);
    await jest.advanceTimersByTimeAsync(0);
    expect(getBilling).toHaveBeenCalledTimes(1);
    await resetPurchasesIdentity();
    await jest.advanceTimersByTimeAsync(20_000);
    await expect(result).resolves.toEqual({ status: 'success', serverConfirmed: false });
    expect(getBilling).toHaveBeenCalledTimes(1);
  });

  it.each([
    ['PURCHASE_CANCELLED_ERROR', 'cancelled'],
    ['PAYMENT_PENDING_ERROR', 'pending'],
    ['PRODUCT_ALREADY_PURCHASED_ERROR', 'already_owned'],
    ['NETWORK_ERROR', 'network'],
    ['STORE_PROBLEM_ERROR', 'store_problem'],
    ['PURCHASE_NOT_ALLOWED_ERROR', 'not_allowed'],
  ])('store error %s → %s, no server polling', async (name, expected) => {
    sdk.purchasePackage.mockRejectedValueOnce(makePurchasesError(PURCHASES_ERROR_CODE[name]));
    await expect(purchasePackage(PKG)).resolves.toEqual({ status: expected });
    expect(getBilling).not.toHaveBeenCalled();
  });

  it('a double tap starts one purchase', async () => {
    sdk.purchasePackage.mockRejectedValueOnce(makePurchasesError(PURCHASES_ERROR_CODE.PURCHASE_CANCELLED_ERROR));
    const first = purchasePackage(PKG);
    const second = purchasePackage(PKG);
    expect(second).toBe(first);
    await first;
    expect(sdk.purchasePackage).toHaveBeenCalledTimes(1);
  });
});

describe('restorePurchases', () => {
  beforeEach(async () => {
    signIn('parent', 7);
    await ensureParentIdentified(OPTS);
  });

  it('restored / nothing, and re-reads the server billing', async () => {
    const invalidate = jest.spyOn(queryClient, 'invalidateQueries');
    sdk.restorePurchases.mockResolvedValueOnce(makeCustomerInfo(['challenge']));
    await expect(restorePurchases()).resolves.toEqual({ status: 'restored' });
    await expect(restorePurchases()).resolves.toEqual({ status: 'nothing' });
    expect(invalidate).toHaveBeenCalledWith({ queryKey: BILLING_KEY });
  });

  it('QA #416 m12: only challenge transactions count as restored (wish items do not)', async () => {
    const tx = (productIdentifier: string) => ({ transactionIdentifier: `tx-${productIdentifier}`, productIdentifier, purchaseDate: '2026-10-27T08:00:00Z' });
    sdk.restorePurchases.mockResolvedValueOnce({ ...makeCustomerInfo(), nonSubscriptionTransactions: [tx('petprep_wish_bed')] });
    await expect(restorePurchases()).resolves.toEqual({ status: 'nothing' });
    sdk.restorePurchases.mockResolvedValueOnce({ ...makeCustomerInfo(), nonSubscriptionTransactions: [tx('petprep_wish_bed'), tx('petprep_challenge_12w')] });
    await expect(restorePurchases()).resolves.toEqual({ status: 'restored' });
  });

  it('M6-A05: a running real-pet subscription (Google id:base_plan) counts as restored', async () => {
    sdk.restorePurchases.mockResolvedValueOnce({ ...makeCustomerInfo(), activeSubscriptions: ['petprep_real_pet_monthly:monthly'] });
    await expect(restorePurchases()).resolves.toEqual({ status: 'restored' });
  });

  it('maps errors (a cancel-like error is a store problem)', async () => {
    sdk.restorePurchases.mockRejectedValueOnce(makePurchasesError(PURCHASES_ERROR_CODE.NETWORK_ERROR));
    await expect(restorePurchases()).resolves.toEqual({ status: 'network' });
    sdk.restorePurchases.mockRejectedValueOnce(makePurchasesError(PURCHASES_ERROR_CODE.PAYMENT_PENDING_ERROR));
    await expect(restorePurchases()).resolves.toEqual({ status: 'store_problem' });
  });
});

describe('subscription products (M6-A05)', () => {
  beforeEach(async () => {
    signIn('parent', 7);
    await ensureParentIdentified(OPTS);
  });

  it('asks the store for the SUBSCRIPTION category (Android returns nothing for subscriptions otherwise)', async () => {
    sdk.getProducts.mockResolvedValueOnce([{ identifier: 'petprep_real_pet_monthly:monthly' }]);
    await expect(fetchSubscriptionProducts(['petprep_real_pet_monthly'])).resolves.toEqual([{ identifier: 'petprep_real_pet_monthly:monthly' }]);
    expect(sdk.getProducts).toHaveBeenCalledWith(['petprep_real_pet_monthly'], 'SUBSCRIPTION');
  });

  it("matches Google's id:base_plan identifier to the plain id, never another product", () => {
    expect(storeProductMatches({ identifier: 'petprep_real_pet_monthly' }, 'petprep_real_pet_monthly')).toBe(true);
    expect(storeProductMatches({ identifier: 'petprep_real_pet_monthly:monthly' }, 'petprep_real_pet_monthly')).toBe(true);
    expect(storeProductMatches({ identifier: 'petprep_real_pet_calls_monthly:monthly' }, 'petprep_real_pet_monthly')).toBe(false);
  });
});

describe('customerInfo listener', () => {
  it('invalidates the server billing only when the content changes', async () => {
    signIn('parent', 7);
    await ensureParentIdentified(OPTS);
    const listener = sdk.addCustomerInfoUpdateListener.mock.calls[0][0] as typeof handleCustomerInfo;
    const invalidate = jest.spyOn(queryClient, 'invalidateQueries');

    listener(makeCustomerInfo() as never); // baseline, nothing active → no refetch
    expect(invalidate).not.toHaveBeenCalled();
    for (let i = 0; i < 50; i += 1) listener(makeCustomerInfo(['challenge'], ['petprep_challenge_12w']) as never);
    expect(invalidate).toHaveBeenCalledTimes(1);
    expect(invalidate).toHaveBeenCalledWith({ queryKey: BILLING_KEY });
    // Refetching entitlements doesn't feed back into the SDK: no further events, no loop.
    listener(makeCustomerInfo() as never);
    expect(invalidate).toHaveBeenCalledTimes(2);
  });

  it('is ignored while nobody is identified', () => {
    const invalidate = jest.spyOn(queryClient, 'invalidateQueries');
    handleCustomerInfo(makeCustomerInfo(['challenge']) as never);
    expect(invalidate).not.toHaveBeenCalled();
  });
});

describe('billing', () => {
  it('reads loose bodies safely (nothing to buy by default)', () => {
    expect(readBilling(null)).toEqual({ credits_available: 0, pets: [] });
    expect(readBilling({ credits_available: -2, pets: 'x' })).toEqual({ credits_available: 0, pets: [] });
    expect(readBilling({ credits_available: 1.7, pets: [{ pet_id: 3, plan: 'free', status: 'trial', trial_available: true }, { plan: 'challenge' }] })).toEqual({
      credits_available: 1,
      pets: [{ pet_id: 3, plan: 'free', status: null, trial_ends_at: null, paid_at: null, trial_available: null, deletion_loses_purchase: false, challenge_started_at: null, upgrade: null }],
    });
  });

  it('a purchase has landed when the dog is paid or a new credit exists', () => {
    expect(purchaseLanded(readBilling(active()), TARGET)).toBe(true);
    expect(purchaseLanded(readBilling(inactive), TARGET)).toBe(false);
    expect(purchaseLanded(readBilling({ credits_available: 1, pets: [pet('trial')] }), TARGET)).toBe(true);
    expect(purchaseLanded(readBilling({ credits_available: 1, pets: [] }), { petId: null, baselineCredits: 1 })).toBe(false);
  });

  it('pollBilling never exceeds its attempts', async () => {
    const fetch = jest.fn(() => Promise.reject(new Error('500')));
    await expect(pollBilling({ target: TARGET, fetch, intervalMs: 0, attempts: 3 })).resolves.toBe(false);
    expect(fetch).toHaveBeenCalledTimes(3);
  });
});

describe('messages', () => {
  afterEach(async () => {
    await i18n.changeLanguage('sl');
  });

  it('every outcome has a message in both languages', async () => {
    const outcomes = [
      { status: 'success', serverConfirmed: true },
      { status: 'success', serverConfirmed: false },
      { status: 'cancelled' },
      { status: 'pending' },
      { status: 'already_owned' },
      { status: 'network' },
      { status: 'store_problem' },
      { status: 'not_allowed' },
      { status: 'unavailable' },
    ] as const;
    const sl = outcomes.map((o) => purchaseOutcomeMessage(o));
    await i18n.changeLanguage('en');
    const en = outcomes.map((o) => purchaseOutcomeMessage(o));
    expect(new Set(sl).size).toBe(outcomes.length);
    expect(new Set(en).size).toBe(outcomes.length);
    expect(sl[3]).toBe('Nakup čaka na odobritev. Odklene se takoj, ko je odobren.');
    expect(en[2]).toBe('Purchase cancelled. You were not charged.');
    expect(restoreOutcomeMessage({ status: 'nothing' })).toBe('No previous purchases found for this store account.');
    expect(restoreOutcomeMessage({ status: 'network' })).toBe(en[5]);
  });
});
