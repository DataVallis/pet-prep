/**
 * M6-U01 (FREE_PET_UPGRADE_SPEC §4 / §5.3, David 2026-11-10) — upgrade an existing free pet
 * (mutt / domestic cat) to the 12-week challenge: readers, the shared purchase rule, the
 * »Začni 12-tedenski izziv z [ime]« entry, the legacy note (D3), the paywall's upgrade copy,
 * the unused-purchase prompt, the child's one-time message and the »pred izzivom« day label.
 */
import { act, fireEvent, render, screen } from '@testing-library/react-native';

import { api } from '@/api/client';
import type { ParentDashboardResponse } from '@/api/client';
import { i18n } from '@/i18n';
import ChallengeUpgradeEntry, { slovenianWithS, upgradeButtonLabel } from '@/components/parent/ChallengeUpgradeEntry';
import UnusedPurchasePrompt from '@/components/parent/UnusedPurchasePrompt';
import { familyFromDashboard, type FamilyOverview } from '@/modules/family/family';
import { readDayRows } from '@/modules/family/scoring';
import { challengeStartedAt, preChallengeBefore, readPetPlan, readPetUpgrade } from '@/modules/plan/plan';
import {
  canBuyChallenge,
  canUpgradePet,
  isBillingPetUpgradeable,
  isOfferablePet,
  showUnusedPurchasePrompt,
  upgradeNote,
} from '@/modules/plan/purchaseEntry';
import { readChallengeWeek } from '@/modules/childPet/childPetView';
import { caretakerScores, defaultKeepScore, scoreChoiceWarning } from '@/modules/plan/scoreChoice';
import { lowerDismissal, setUnusedPurchaseStoreForTests } from '@/modules/plan/unusedPurchasePrefs';
import {
  challengeStartedMessage,
  childChallengeWeek,
  markChallengeStartAnnounced,
  setChallengeStartedStoreForTests,
  shouldAnnounceChallengeStart,
  wasChallengeStartAnnounced,
} from '@/modules/plan/challengeStarted';
import { profileSheetRows } from '@/modules/petProfile/profileSheet';
import { readPetProfile } from '@/modules/petProfile/petProfile';
import { readBilling } from '@/modules/purchases/billing';
import ChallengeScreen from '@/screens/parent/ChallengeScreen';
import { isPreChallenge } from '@/screens/parent/ChildDetailScreen';
import { renderWithQuery } from '@/test-utils/renderWithQuery';
import { makeFamilyPet, makeScoredChild, makeScoredDashboard } from '@/test-utils/fixtures';
import { useAppStore } from '@/store/appStore';

const mockPurchase = jest.fn();
let mockPackage: { product: { identifier: string; priceString: string } } | null = null;

jest.mock('@/modules/purchases/usePurchases', () => {
  const actual = jest.requireActual<typeof import('@/modules/purchases/usePurchases')>('@/modules/purchases/usePurchases');
  return {
    ...actual,
    useOfferings: () => ({
      data: mockPackage ? { current: { availablePackages: [mockPackage] } } : undefined,
      isPending: false,
      refetch: jest.fn(),
    }),
    usePurchasePackage: () => ({ mutate: mockPurchase, isPending: false }),
    useRestorePurchases: () => ({ mutate: jest.fn(), isPending: false }),
  };
});

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  return { ...actual, api: { ...actual.api, getBilling: jest.fn(), activateChallenge: jest.fn() } };
});

const getBilling = api.getBilling as jest.Mock;
const activateChallenge = api.activateChallenge as jest.Mock;

const FREE_PLAN = { type: 'free', status: null, trial_ends_at: null, paid_at: null, payments_enforced: true, display_type: 'free' };
const UPGRADEABLE = { available: true, reason: null };
const LEGACY = { available: false, reason: 'legacy_profile' };

function familyWith(petExtra: Record<string, unknown>, breed = 'mutt'): FamilyOverview {
  const dashboard = makeScoredDashboard(
    [makeScoredChild()],
    [makeFamilyPet({ id: 7, breed_type: breed, name: 'Luna', caretakers: [{ child_id: 2, contract_signed: true }], plan: FREE_PLAN, ...petExtra } as never)],
  );
  return familyFromDashboard(dashboard as unknown as ParentDashboardResponse) as FamilyOverview;
}

const billingFree = (upgrade: unknown, credits = 0) =>
  readBilling({
    credits_available: credits,
    pets: [{ pet_id: 7, plan: 'free', status: null, trial_ends_at: null, paid_at: null, trial_available: null, deletion_loses_purchase: false, challenge_started_at: null, upgrade }],
  });

async function flush() {
  for (let i = 0; i < 3; i += 1) {
    await act(async () => {
      await new Promise((resolve) => setTimeout(resolve, 0));
    });
  }
}

beforeEach(() => {
  jest.clearAllMocks();
  useAppStore.setState({ authToken: 'tok', bootStatus: 'ready', user: { id: 1, name: 'Starš', email: 'p@x.si', role: 'parent' } as never });
  mockPackage = { product: { identifier: 'petprep_challenge_12w', priceString: '49,99 €' } };
});

afterEach(async () => {
  await i18n.changeLanguage('sl');
});

describe('readers', () => {
  it('reads the server upgrade flag; an older server / a challenge pet → null', () => {
    expect(readPetUpgrade(UPGRADEABLE)).toEqual({ available: true, reason: null });
    expect(readPetUpgrade(LEGACY)).toEqual({ available: false, reason: 'legacy_profile' });
    expect(readPetUpgrade({ available: false, reason: 'whatever' })).toEqual({ available: false, reason: null });
    expect(readPetUpgrade(undefined)).toBeNull();
    expect(readPetUpgrade({ reason: 'legacy_profile' })).toBeNull();
    expect(familyWith({}).pets[0].upgrade).toBeNull(); // older server: nothing offered
  });

  it('carries challenge_started_at only on an upgraded challenge plan (other plans unchanged)', () => {
    const upgraded = readPetPlan({ type: 'challenge', status: 'paid', paid_at: 'p', challenge_started_at: '2026-10-07T12:00:00+02:00' });
    expect(challengeStartedAt(upgraded)).toBe('2026-10-07T12:00:00+02:00');
    expect(readPetPlan({ type: 'challenge', status: 'paid', challenge_started_at: null })).not.toHaveProperty('challenge_started_at');
    expect(challengeStartedAt(readPetPlan({ type: 'free', challenge_started_at: '2026-10-07T12:00:00+02:00' }))).toBeNull();
  });

  it('marks the days before the upgrade (report rows, timeline)', () => {
    const [pre, day] = readDayRows([{ date: '2026-10-05', pre_challenge: true }, { date: '2026-10-07', pre_challenge: false }]);
    expect(pre.pre_challenge).toBe(true);
    expect(day).not.toHaveProperty('pre_challenge');
    expect(isPreChallenge('2026-10-06T10:00:00Z', '2026-10-07T10:00:00Z')).toBe(true);
    expect(isPreChallenge('2026-10-07T10:00:01Z', '2026-10-07T10:00:00Z')).toBe(false);
    expect(isPreChallenge('2026-10-06T10:00:00Z', null)).toBe(false);
  });
});

describe('shared purchase rule', () => {
  it('a free pet is offered only when the server allows the upgrade (not a buy button)', () => {
    const up = familyWith({ upgrade: UPGRADEABLE }).pets[0];
    expect(canUpgradePet(up)).toBe(true);
    expect(isOfferablePet(up)).toBe(true);
    expect(canBuyChallenge(up)).toBe(false); // its own button, not »kupi«
    const legacy = familyWith({ upgrade: LEGACY }).pets[0];
    expect(canUpgradePet(legacy)).toBe(false);
    expect(isOfferablePet(legacy)).toBe(false);
    expect(upgradeNote(legacy)).toBe('legacy_profile');
    const over = familyWith({ upgrade: UPGRADEABLE, is_game_over: true }).pets[0];
    expect(canUpgradePet(over)).toBe(false);
    expect(upgradeNote(over)).toBeNull();
    // A free domestic cat the same way.
    const cat = familyWith({ upgrade: UPGRADEABLE, species: 'cat' }, 'domestic_cat').pets[0];
    expect(canUpgradePet(cat)).toBe(true);
  });

  it('the unused-purchase prompt shows only with a credit AND a pet it can go to', () => {
    const f = familyWith({ upgrade: UPGRADEABLE });
    expect(showUnusedPurchasePrompt(billingFree(UPGRADEABLE, 1), f)).toBe(true);
    expect(showUnusedPurchasePrompt(billingFree(UPGRADEABLE, 0), f)).toBe(false);
    expect(showUnusedPurchasePrompt(billingFree(LEGACY, 1), familyWith({ upgrade: LEGACY }))).toBe(false);
    expect(showUnusedPurchasePrompt(undefined, f)).toBe(false);
    expect(isBillingPetUpgradeable(billingFree(UPGRADEABLE).pets[0], f)).toBe(true);
  });
});

describe('»Začni 12-tedenski izziv z [ime]«', () => {
  it('uses the pet name with the right Slovenian preposition (s / z); English "with"', async () => {
    expect(slovenianWithS('Pika')).toBe(true);
    expect(slovenianWithS('Luna')).toBe(false);
    expect(upgradeButtonLabel('Luna')).toBe('Začni 12-tedenski izziv z Luna');
    expect(upgradeButtonLabel('Pika')).toBe('Začni 12-tedenski izziv s Pika');
    expect(upgradeButtonLabel(null)).toBe('Začni 12-tedenski izziv');
    await act(async () => {
      await i18n.changeLanguage('en');
    });
    expect(upgradeButtonLabel('Pika')).toBe('Start the 12-week challenge with Pika');
  });

  it('opens the paywall for that pet; a legacy pet gets the honest note instead (D3); an older server nothing', () => {
    const onUpgrade = jest.fn();
    render(<ChallengeUpgradeEntry pet={familyWith({ upgrade: UPGRADEABLE }).pets[0]} childName="Maja" onUpgrade={onUpgrade} testID="up" />);
    fireEvent.press(screen.getByTestId('up'));
    expect(onUpgrade).toHaveBeenCalledWith(7);
    expect(screen.getByText('Začni 12-tedenski izziv z Luna')).toBeTruthy();
    screen.unmount();

    render(<ChallengeUpgradeEntry pet={familyWith({ upgrade: LEGACY }).pets[0]} childName="Maja" onUpgrade={onUpgrade} testID="up" />);
    expect(screen.queryByTestId('up')).toBeNull();
    expect(screen.getByTestId('up-legacy')).toBeTruthy();
    expect(screen.getByText(/ni mogoče nadgraditi/)).toBeTruthy();
    screen.unmount();

    render(<ChallengeUpgradeEntry pet={familyWith({}).pets[0]} childName="Maja" onUpgrade={onUpgrade} testID="up" />);
    expect(screen.queryByTestId('up')).toBeNull();
    expect(screen.queryByTestId('up-legacy')).toBeNull();
  });
});

describe('paywall for one free pet', () => {
  it('explains the upgrade (same pet, what is added, starts now, price, no subscription) and buys for that pet', async () => {
    getBilling.mockResolvedValue({
      credits_available: 0,
      pets: [{ pet_id: 7, plan: 'free', status: null, trial_ends_at: null, paid_at: null, trial_available: null, deletion_loses_purchase: false, challenge_started_at: null, upgrade: UPGRADEABLE }],
    });
    renderWithQuery(<ChallengeScreen family={familyWith({ upgrade: UPGRADEABLE })} onBack={jest.fn()} focusPetId={7} />);
    await flush();

    expect(screen.getByTestId('challenge-upgrade')).toBeTruthy();
    expect(screen.getByText(/Luna ostane isti/)).toBeTruthy();
    expect(screen.getByText(/takoj ob nakupu/)).toBeTruthy();
    expect(screen.getByText(/Enkratni nakup 49,99 €\. Brez naročnine/)).toBeTruthy();
    fireEvent.press(screen.getByTestId('challenge-buy-7'));
    // M6-U03: the child's score is 86 → »Obdrži dosedanjo oceno« is preselected and travels with the purchase.
    expect(mockPurchase).toHaveBeenCalledWith({ pkg: mockPackage, target: { petId: 7, baselineCredits: 0, keepScore: true } }, expect.anything());
  });

  it('with an unused purchase: »Uporabi kupljen izziv« upgrades the pet (activate)', async () => {
    getBilling.mockResolvedValue({
      credits_available: 1,
      pets: [{ pet_id: 7, plan: 'free', status: null, trial_ends_at: null, paid_at: null, trial_available: null, deletion_loses_purchase: false, challenge_started_at: null, upgrade: UPGRADEABLE }],
    });
    activateChallenge.mockResolvedValueOnce({ status: 'activated' });
    renderWithQuery(<ChallengeScreen family={familyWith({ upgrade: UPGRADEABLE })} onBack={jest.fn()} />);
    await flush();
    fireEvent.press(screen.getByTestId('challenge-use-credit-7'));
    await flush();
    expect(activateChallenge).toHaveBeenCalledWith(7, true);
    expect(screen.getByTestId('challenge-message')).toHaveTextContent(/izziv se je začel/);
  });

  it('never lists a free pet without a credit unless opened for it', async () => {
    getBilling.mockResolvedValue({
      credits_available: 0,
      pets: [{ pet_id: 7, plan: 'free', status: null, trial_ends_at: null, paid_at: null, trial_available: null, deletion_loses_purchase: false, challenge_started_at: null, upgrade: UPGRADEABLE }],
    });
    renderWithQuery(<ChallengeScreen family={familyWith({ upgrade: UPGRADEABLE })} onBack={jest.fn()} />);
    await flush();
    expect(screen.queryByTestId('challenge-pet-7')).toBeNull();
    expect(screen.queryByTestId('challenge-upgrade')).toBeNull();
  });
});

describe('score choice at the upgrade (M6-U03, U7)', () => {
  const FREE_BILLING = (credits = 0) => ({
    credits_available: credits,
    pets: [{ pet_id: 7, plan: 'free', status: null, trial_ends_at: null, paid_at: null, trial_available: null, deletion_loses_purchase: false, challenge_started_at: null, upgrade: UPGRADEABLE }],
  });
  const familyScored = (score: number | null): FamilyOverview => {
    const dashboard = makeScoredDashboard(
      [makeScoredChild({ care_score: { score, done: 0, expected: 0, routines: 0, illnesses: 0, illness_points_back: 0, since: null } })],
      [makeFamilyPet({ id: 7, breed_type: 'mutt', name: 'Luna', caretakers: [{ child_id: 2, contract_signed: true }], plan: FREE_PLAN, upgrade: UPGRADEABLE } as never)],
    );
    return familyFromDashboard(dashboard as unknown as ParentDashboardResponse) as FamilyOverview;
  };

  it('rules: default keeps a score of 70+, starts again below; warnings; no score → nothing to choose', () => {
    const scores = (score: number) => [{ childId: 2, name: 'Maja', score }];
    expect(defaultKeepScore(scores(70))).toBe(true);
    expect(defaultKeepScore(scores(69))).toBe(false);
    expect(defaultKeepScore([])).toBeNull();
    // Several children: the lowest score decides.
    expect(defaultKeepScore([...scores(90), { childId: 3, name: 'Luka', score: 40 }])).toBe(false);
    expect(scoreChoiceWarning(scores(55), true)).toBe('keepLow');
    expect(scoreChoiceWarning(scores(55), false)).toBeNull();
    expect(scoreChoiceWarning(scores(86), false)).toBe('dropGood');
    expect(scoreChoiceWarning(scores(86), true)).toBeNull();
    expect(caretakerScores(familyScored(null).pets[0], familyScored(null))).toEqual([]);
    expect(caretakerScores(familyScored(86).pets[0], familyScored(86))).toEqual([{ childId: 2, name: expect.any(String), score: 86 }]);
  });

  it('a kept score: the plan carries the flag and nothing is »pred izzivom« (timeline)', () => {
    const base = { type: 'challenge', status: 'paid', trial_ends_at: '2026-07-01T10:00:00+02:00', paid_at: '2026-10-07T12:00:00+02:00', payments_enforced: true, display_type: 'challenge', challenge_started_at: '2026-10-07T12:00:00+02:00' };
    const fresh = readPetPlan(base);
    const kept = readPetPlan({ ...base, challenge_score_kept: true });
    expect(fresh.challenge_score_kept).toBeUndefined();
    expect(preChallengeBefore(fresh)).toBe('2026-10-07T12:00:00+02:00');
    expect(kept.challenge_score_kept).toBe(true);
    expect(challengeStartedAt(kept)).toBe('2026-10-07T12:00:00+02:00'); // the 12 weeks still start at the purchase
    expect(preChallengeBefore(kept)).toBeNull();
    expect(isPreChallenge('2026-10-05T08:00:00+02:00', preChallengeBefore(kept))).toBe(false);
    expect(isPreChallenge('2026-10-05T08:00:00+02:00', preChallengeBefore(fresh))).toBe(true);
  });

  it('explains both options, preselects »Obdrži« for a good score and sends the changed choice', async () => {
    getBilling.mockResolvedValue(FREE_BILLING());
    renderWithQuery(<ChallengeScreen family={familyScored(86)} onBack={jest.fn()} focusPetId={7} />);
    await flush();

    expect(screen.getByText('Ocena skrbi do zdaj: 86 od 100.')).toBeTruthy();
    expect(screen.getByText(/šteje vse od začetka skrbi/)).toBeTruthy();
    expect(screen.getByText(/šteje samo skrb od nakupa naprej/)).toBeTruthy();
    expect(screen.getByText(/Izbire po nakupu ni mogoče spremeniti/)).toBeTruthy();
    expect(screen.getByTestId('score-choice-keep-7').props.accessibilityState.checked).toBe(true);
    expect(screen.queryByTestId('score-choice-warning-7')).toBeNull();

    fireEvent.press(screen.getByTestId('score-choice-fresh-7'));
    expect(screen.getByTestId('score-choice-warning-7')).toHaveTextContent(/86 se v tem primeru ne prenese/);
    fireEvent.press(screen.getByTestId('challenge-buy-7'));
    expect(mockPurchase).toHaveBeenCalledWith({ pkg: mockPackage, target: { petId: 7, baselineCredits: 0, keepScore: false } }, expect.anything());
  });

  it('a low score: »Začni na novo« is preselected; keeping it shows the warning', async () => {
    getBilling.mockResolvedValue(FREE_BILLING(1));
    activateChallenge.mockResolvedValueOnce({ status: 'activated' });
    renderWithQuery(<ChallengeScreen family={familyScored(48)} onBack={jest.fn()} />);
    await flush();

    expect(screen.getByTestId('score-choice-fresh-7').props.accessibilityState.checked).toBe(true);
    expect(screen.queryByTestId('score-choice-warning-7')).toBeNull();
    fireEvent.press(screen.getByTestId('score-choice-keep-7'));
    expect(screen.getByTestId('score-choice-warning-7')).toHaveTextContent(/dosedanja ocena je 48, potrdilo pa zahteva končno oceno vsaj 70/);

    fireEvent.press(screen.getByTestId('challenge-use-credit-7'));
    await flush();
    expect(activateChallenge).toHaveBeenCalledWith(7, true);
  });

  it('no score yet: no choice, nothing sent', async () => {
    getBilling.mockResolvedValue(FREE_BILLING());
    renderWithQuery(<ChallengeScreen family={familyScored(null)} onBack={jest.fn()} focusPetId={7} />);
    await flush();
    expect(screen.queryByTestId('score-choice-7')).toBeNull();
    fireEvent.press(screen.getByTestId('challenge-buy-7'));
    expect(mockPurchase).toHaveBeenCalledWith({ pkg: mockPackage, target: { petId: 7, baselineCredits: 0 } }, expect.anything());
  });

  it('English copy', async () => {
    await i18n.changeLanguage('en');
    getBilling.mockResolvedValue(FREE_BILLING());
    renderWithQuery(<ChallengeScreen family={familyScored(48)} onBack={jest.fn()} focusPetId={7} />);
    await flush();
    expect(screen.getByText('Keep the score so far')).toBeTruthy();
    expect(screen.getByText('Start again')).toBeTruthy();
    expect(screen.getByText(/cannot be changed after the purchase/)).toBeTruthy();
  });
});

describe('unused purchase prompt (§5.3)', () => {
  it('»Imate neporabljen nakup — izberite ljubljenčka« opens the paywall', async () => {
    getBilling.mockResolvedValue({
      credits_available: 1,
      pets: [{ pet_id: 7, plan: 'free', status: null, trial_ends_at: null, paid_at: null, trial_available: null, deletion_loses_purchase: false, challenge_started_at: null, upgrade: UPGRADEABLE }],
    });
    const onChoose = jest.fn();
    renderWithQuery(<UnusedPurchasePrompt family={familyWith({ upgrade: UPGRADEABLE })} onChoose={onChoose} />);
    await flush();
    expect(screen.getByText('Imate neporabljen nakup — izberite ljubljenčka')).toBeTruthy();
    fireEvent.press(screen.getByTestId('unused-purchase-choose'));
    expect(onChoose).toHaveBeenCalledTimes(1);
  });
});

describe('child: »Izziv se je začel!« (no price)', () => {
  const NOW = Date.parse('2026-10-08T10:00:00Z');

  it('says it once per (pet, upgrade), only for a recent upgrade, never over a lock', async () => {
    let saved: string | null = null;
    setChallengeStartedStoreForTests({ getItemAsync: async () => saved, setItemAsync: async (_k, v) => void (saved = v) });
    const at = '2026-10-07T12:00:00+02:00';
    expect(shouldAnnounceChallengeStart(at, false, false, NOW)).toBe(true);
    expect(shouldAnnounceChallengeStart(at, false, true, NOW)).toBe(false);
    expect(shouldAnnounceChallengeStart(at, false, false, NOW + 30 * 86_400_000)).toBe(false);
    expect(shouldAnnounceChallengeStart(null, false, false, NOW)).toBe(false);

    expect(await wasChallengeStartAnnounced(7, at)).toBe(false);
    await markChallengeStartAnnounced(7, at);
    expect(await wasChallengeStartAnnounced(7, at)).toBe(true);
    // K7: a new purchase after a refund is a new challenge → said again.
    expect(await wasChallengeStartAnnounced(7, '2026-11-02T10:00:00+01:00')).toBe(false);
    setChallengeStartedStoreForTests(null);

    expect(challengeStartedMessage(1)).toBe('Izziv se je začel! Teden 1 od 12');
    expect(challengeStartedMessage(1)).not.toMatch(/€|kup|nakup/i);
    await act(async () => {
      await i18n.changeLanguage('en');
    });
    expect(challengeStartedMessage(3)).toBe('The challenge has started! Week 3 of 12');
  });

  it('»O tvojem kužku« gets »Izziv: Teden N od 12« only for an upgraded pet', () => {
    const profile = readPetProfile({ origin: 'bought', age_months: 5, arrival_age_months: 2, life_stage: 'puppy', legacy: false });
    if (profile === null) throw new Error('profile');
    expect(profileSheetRows('Mešanček', profile).map((r) => r.key)).not.toContain('challenge');
    const rows = profileSheetRows('Mešanček', profile, 1);
    expect(rows.find((r) => r.key === 'challenge')).toEqual({ key: 'challenge', label: 'Izziv', value: 'Teden 1 od 12' });
  });
});

describe('QA #978 — the child\'s own week and a quiet prompt', () => {
  it('uses the child\'s own server progress (a later joiner is in an earlier week than the pet)', () => {
    expect(readChallengeWeek({ week: 2, weeks_total: 12 })).toBe(2);
    expect(readChallengeWeek(null)).toBeNull();
    expect(readChallengeWeek({ week: 'x' })).toBeNull();
    // Pet is 5 weeks into the upgrade, this child joined last week → week 1, not 6.
    expect(childChallengeWeek({ challenge_week: 1, virtual_age_months: 5 })).toBe(1);
    // Older server without challenge_progress → the pet clock.
    expect(childChallengeWeek({ challenge_week: null, virtual_age_months: 5 })).toBe(6);
  });

  it('is not shown while an unborn pet waits for the purchase (P11) and not again once dismissed', () => {
    const f = familyWith({ upgrade: UPGRADEABLE });
    const unborn = familyFromDashboard(
      makeScoredDashboard(
        [makeScoredChild()],
        [
          makeFamilyPet({ id: 7, breed_type: 'mutt', name: 'Luna', plan: FREE_PLAN, upgrade: UPGRADEABLE } as never),
          makeFamilyPet({ id: 8, breed_type: 'border_collie', born_at: null, plan: { ...FREE_PLAN, type: 'challenge', status: 'payment_required', display_type: 'challenge' } } as never),
        ],
      ) as unknown as ParentDashboardResponse,
    );
    const both = readBilling({
      credits_available: 1,
      pets: [
        { pet_id: 7, plan: 'free', status: null, trial_ends_at: null, paid_at: null, trial_available: null, deletion_loses_purchase: false, challenge_started_at: null, upgrade: UPGRADEABLE },
        { pet_id: 8, plan: 'challenge', status: 'payment_required', trial_ends_at: null, paid_at: null, trial_available: null, deletion_loses_purchase: false, challenge_started_at: null, upgrade: null },
      ],
    });
    expect(showUnusedPurchasePrompt(both, unborn)).toBe(false);
    expect(showUnusedPurchasePrompt(billingFree(UPGRADEABLE, 1), f, 1)).toBe(false); // dismissed for 1
    expect(showUnusedPurchasePrompt(billingFree(UPGRADEABLE, 2), f, 1)).toBe(true); // a new one
    expect(lowerDismissal(2, 0)).toBe(0);
  });

  it('»×« hides the prompt on this phone', async () => {
    let saved: string | null = null;
    setUnusedPurchaseStoreForTests({ getItemAsync: async () => saved, setItemAsync: async (_k, v) => void (saved = v) });
    getBilling.mockResolvedValue({
      credits_available: 1,
      pets: [{ pet_id: 7, plan: 'free', status: null, trial_ends_at: null, paid_at: null, trial_available: null, deletion_loses_purchase: false, challenge_started_at: null, upgrade: UPGRADEABLE }],
    });
    renderWithQuery(<UnusedPurchasePrompt family={familyWith({ upgrade: UPGRADEABLE })} onChoose={jest.fn()} />);
    await flush();
    fireEvent.press(screen.getByTestId('unused-purchase-dismiss'));
    await flush();
    expect(screen.queryByTestId('unused-purchase-prompt')).toBeNull();
    expect(saved).toBe(JSON.stringify({ '1': 1 }));
    screen.unmount();
    renderWithQuery(<UnusedPurchasePrompt family={familyWith({ upgrade: UPGRADEABLE })} onChoose={jest.fn()} />);
    await flush();
    expect(screen.queryByTestId('unused-purchase-prompt')).toBeNull();
    setUnusedPurchaseStoreForTests(null);
  });
});
