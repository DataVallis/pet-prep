/** M6-N05 — when a parent may get the store's rating window: a good moment, no problem, once per moment, 90 days apart. */
import * as SecureStore from 'expo-secure-store';
import * as StoreReview from 'expo-store-review';

import { familyFromDashboard, type FamilyOverview } from '@/modules/family/family';
import { REVIEW_GAP_MS, askForReview, reviewMoment, storeReviewOn, type ReviewMemory } from '@/modules/storeReview/storeReview';
import { makeFamilyPet, makeScoredChild, makeScoredDashboard } from '@/test-utils/fixtures';

const NEW: ReviewMemory = { askedAt: null, moments: [] };
const NOW = Date.parse('2027-01-20T18:00:00Z');

function family(change: { days?: number; score?: number | null; pet?: Partial<FamilyOverview['pets'][number]>; light?: 'green' | 'red' } = {}): FamilyOverview {
  const base = familyFromDashboard(makeScoredDashboard([makeScoredChild({ id: 2 })], [makeFamilyPet()]) as never);
  if (base === null) throw new Error('fixture');
  const child = base.children[0]!;
  const progress = { ...child.progress!, days_elapsed: change.days ?? 8 };
  return {
    ...base,
    pets: base.pets.slice(0, 1).map((p) => ({ ...p, is_active: true, is_ill: false, is_hard_stopped: false, is_game_over: false, plan: { ...p.plan, status: 'active' }, ...change.pet }) as typeof p),
    children: [
      {
        ...child,
        certificate: null,
        progress,
        care_score: { ...child.care_score, score: change.score === undefined ? 85 : change.score },
        traffic_light: { ...child.traffic_light, color: change.light ?? 'green' },
      },
    ],
  };
}

it('the first good week is a moment, once', () => {
  const f = family();
  const moment = reviewMoment(f, NEW, NOW);
  expect(moment).toBe(`week1:${f.children[0]!.id}`);
  expect(reviewMoment(f, { askedAt: NOW - REVIEW_GAP_MS - 1, moments: [moment!] }, NOW)).toBeNull();
  expect(reviewMoment(f, { askedAt: NOW - REVIEW_GAP_MS + 1, moments: [] }, NOW)).toBeNull();
});

it.each([
  ['the first week is not over', { days: 6 }],
  ['a low score', { score: 69 }],
  ['no score yet', { score: null }],
  ['a red light', { light: 'red' as const }],
  ['at the vet', { pet: { is_ill: true } }],
  ['a hard stop', { pet: { is_hard_stopped: true } }],
  ['the shelter', { pet: { is_game_over: true } }],
])('never with %s', (_name, change) => {
  expect(reviewMoment(family(change), NEW, NOW)).toBeNull();
});

it('a created certificate is a moment, a report is not', () => {
  const f = family();
  const certificate = { id: 3, outcome: 'certificate', generated: true } as NonNullable<FamilyOverview['children'][number]['certificate']>;
  const withCertificate = (c: typeof certificate): FamilyOverview => ({ ...f, children: [{ ...f.children[0]!, certificate: c }] });
  expect(reviewMoment(withCertificate(certificate), NEW, NOW)).toBe('certificate:3');
  expect(reviewMoment(withCertificate({ ...certificate, generated: false }), NEW, NOW)).toBeNull();
  expect(reviewMoment(withCertificate({ ...certificate, outcome: 'report' }), NEW, NOW)).toBeNull();
});

it('the switch is off unless the server says on', () => {
  expect(storeReviewOn({ family: { store_review: true } })).toBe(true);
  expect(storeReviewOn({ family: {} })).toBe(false);
  expect(storeReviewOn({ family: null })).toBe(false);
  expect(storeReviewOn(undefined)).toBe(false);
});

it('remembers the moment before the window opens; an unreadable store never asks', async () => {
  const get = SecureStore.getItemAsync as jest.Mock;
  const set = SecureStore.setItemAsync as jest.Mock;
  (StoreReview.hasAction as jest.Mock).mockResolvedValue(true);
  const request = StoreReview.requestReview as jest.Mock;
  request.mockClear();
  set.mockClear();
  get.mockResolvedValueOnce(null);
  await expect(askForReview(family(), NOW)).resolves.toBe(true);
  expect(request).toHaveBeenCalledTimes(1);
  expect(set.mock.invocationCallOrder[0]!).toBeLessThan(request.mock.invocationCallOrder[0]!);

  get.mockResolvedValueOnce(set.mock.calls[0]![1]);
  await expect(askForReview(family(), NOW + 1000)).resolves.toBe(false);
  get.mockRejectedValueOnce(new Error('keychain'));
  await expect(askForReview(family(), NOW)).resolves.toBe(false);
  expect(request).toHaveBeenCalledTimes(1);
});
