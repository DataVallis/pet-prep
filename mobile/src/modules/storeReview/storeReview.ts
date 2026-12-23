/**
 * M6-N05 (PRODUCT_SPEC §14.5): the store's own rating window for a PARENT, after a good moment.
 *
 * Never for a child; never next to a problem (vet, hard stop, game over, waiting for payment) or
 * an open question; no question of ours before it (store rules forbid filtering happy people) and
 * no reward. Each moment counts once and there are at least 90 days between two windows. The
 * store decides whether the window really shows and never tells us.
 */

import * as SecureStore from 'expo-secure-store';
import * as StoreReview from 'expo-store-review';

import type { FamilyOverview } from '@/modules/family/family';

export const REVIEW_STORE_KEY = 'petprep.store_review';
export const REVIEW_GAP_MS = 90 * 86_400_000;
const MAX_MOMENTS = 20;

export interface ReviewMemory {
  askedAt: number | null;
  /** Moments already used, e.g. `week1:7`, `certificate:3` (ids only). */
  moments: string[];
}

/** The admin switch for this family (missing from an older server = off). */
export function storeReviewOn(dashboard: unknown): boolean {
  if (typeof dashboard !== 'object' || dashboard === null) return false;
  const family = (dashboard as { family?: unknown }).family;
  return typeof family === 'object' && family !== null && (family as { store_review?: unknown }).store_review === true;
}

/** The good moment to ask at now, or null. Pure. */
export function reviewMoment(family: FamilyOverview, memory: ReviewMemory, now: number): string | null {
  if (memory.askedAt !== null && now - memory.askedAt < REVIEW_GAP_MS) return null;
  const pets = family.pets;
  const problem = pets.some((p) => p.is_ill || p.is_hard_stopped || p.is_game_over || !p.is_active || p.plan.status === 'payment_required');
  if (pets.length === 0 || problem || family.children.some((c) => c.traffic_light.color === 'red')) return null;

  const moments = family.children.flatMap((child) => {
    const certificate = child.certificate;
    if (certificate?.outcome === 'certificate' && certificate.generated) return [`certificate:${certificate.id}`];
    // The first week is behind them and went well enough (no report in sight).
    const progress = child.progress;
    const good = (child.care_score.score ?? 0) >= 70;
    return certificate === null && progress !== null && progress.days_elapsed >= 7 && good ? [`week1:${child.id}`] : [];
  });
  return moments.find((m) => !memory.moments.includes(m)) ?? null;
}

export async function readReviewMemory(): Promise<ReviewMemory | null> {
  try {
    const raw = await SecureStore.getItemAsync(REVIEW_STORE_KEY);
    if (raw === null) return { askedAt: null, moments: [] };
    const value = JSON.parse(raw) as Partial<ReviewMemory>;
    return {
      askedAt: typeof value.askedAt === 'number' ? value.askedAt : null,
      moments: Array.isArray(value.moments) ? value.moments.filter((m): m is string => typeof m === 'string') : [],
    };
  } catch {
    // An unreadable store never asks (it could ask on every start).
    return null;
  }
}

/** Ask at most once for this moment. Remembered BEFORE the window opens, so a crash can't repeat it. */
export async function askForReview(family: FamilyOverview, now: number = Date.now()): Promise<boolean> {
  const memory = await readReviewMemory();
  const moment = memory === null ? null : reviewMoment(family, memory, now);
  if (memory === null || moment === null) return false;
  try {
    if (!(await StoreReview.hasAction())) return false;
    await SecureStore.setItemAsync(REVIEW_STORE_KEY, JSON.stringify({ askedAt: now, moments: [...memory.moments, moment].slice(-MAX_MOMENTS) }));
    await StoreReview.requestReview();
    return true;
  } catch {
    return false;
  }
}
