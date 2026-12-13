/**
 * Plan of a pet (M3-09 / M3-11, PAYMENTS_SPEC — David 2026-10-07): the free mutt sandbox
 * or the 12-week challenge. Since M3-13 (David 2026-10-08) there is no free trial: the free
 * mutt is the free try-out and the challenge starts with a purchase. Pure readers + labels;
 * no SDK, no network, so the child app may import it too (it never shows prices or purchase UI).
 *
 * - `free` — forever free mixed breed, no "week N of 12", 7 days of parent history.
 * - `challenge` — `payment_required` from creation on (unborn too: buy before the contract;
 *   born = server lock, like a hard stop) → `paid`. `trial` for a pet in its 7-day trial (M6-T01,
 *   until `trial_ends_at`), a pre-M3-13 trial, or while the server's kill switch is off. Since
 *   M6-T03 (TRIAL_SPEC §3) the PARENT sees »Brezplačni preizkus: še N dni«; the child never
 *   sees the word »trial«, a countdown or a price.
 * - A payload without `plan` (server before M3-11) reads as challenge / paid: nothing locked.
 * - `display_type` (M5-F02): what the parent sees — `free` for a grandfathered mutt too.
 * - `challenge_started_at` (M6-U01): a free pet upgraded by a purchase — its 12 weeks start
 *   there; set only when the server sends one (absent = not upgraded / older server).
 */

import type { BillingPet, ChallengeStatus, PetPlan, PetPlanType, PetUpgrade, PetUpgradeBlock } from '@/api/client';
import { t } from '@/i18n';

export type { ChallengeStatus, PetPlan, PetPlanType, PetUpgrade, PetUpgradeBlock };

const UPGRADE_BLOCKS: readonly PetUpgradeBlock[] = ['legacy_profile', 'pet_not_born', 'game_over', 'pet_not_active', 'free_plan'];

/**
 * M6-U01: the server's `upgrade` of a free pet (dashboard pet / billing pet) → typed. Anything
 * else (a challenge pet, an older server, a malformed value) → null = no upgrade offered.
 */
export function readPetUpgrade(raw: unknown): PetUpgrade | null {
  if (typeof raw !== 'object' || raw === null || Array.isArray(raw)) return null;
  const o = raw as Record<string, unknown>;
  if (typeof o.available !== 'boolean') return null;
  return { available: o.available, reason: UPGRADE_BLOCKS.find((r) => r === o.reason) ?? null };
}

/** What an older server (no `plan`) means: a paid challenge — nobody gets locked by an old payload. */
export const LEGACY_PLAN: PetPlan = { type: 'challenge', status: 'paid', trial_ends_at: null, paid_at: null };

const PLAN_TYPES: readonly PetPlanType[] = ['free', 'challenge'];
const STATUSES: readonly ChallengeStatus[] = ['trial', 'payment_required', 'paid'];

const DAY_MS = 86_400_000;

function strOrNull(value: unknown): string | null {
  return typeof value === 'string' && value.length > 0 ? value : null;
}

function readStatus(value: unknown): ChallengeStatus | null {
  return STATUSES.find((s) => s === value) ?? null;
}

/**
 * Loose `plan` (child state, dashboard pet, broadcast) → typed. Missing / not an object →
 * {@link LEGACY_PLAN}; an unknown type → challenge. A free pet never has a challenge status.
 */
export function readPetPlan(raw: unknown): PetPlan {
  if (typeof raw !== 'object' || raw === null || Array.isArray(raw)) return LEGACY_PLAN;
  const o = raw as Record<string, unknown>;
  const type = PLAN_TYPES.find((p) => p === o.type) ?? 'challenge';
  // M5-F02: what the parent sees (a grandfathered mutt reads as free); missing → the real type.
  const display_type: PetPlanType = type === 'free' ? 'free' : (PLAN_TYPES.find((p) => p === o.display_type) ?? type);
  // Kill switch on the server (`payments_enforced: false`): nobody is locked yet → no
  // countdown, no banner — just "Še ni kupljeno" until purchases are live.
  if (type === 'challenge' && o.payments_enforced === false && o.status !== 'paid') {
    return { type, status: 'trial', trial_ends_at: null, paid_at: null, display_type };
  }
  const challengeStartedAt = type === 'free' ? null : strOrNull(o.challenge_started_at);
  return {
    type,
    status: type === 'free' ? null : readStatus(o.status),
    trial_ends_at: type === 'free' ? null : strOrNull(o.trial_ends_at),
    paid_at: type === 'free' ? null : strOrNull(o.paid_at),
    display_type,
    // M6-U01: only an upgraded pet carries the key (every other plan stays exactly as before).
    ...(challengeStartedAt !== null ? { challenge_started_at: challengeStartedAt } : {}),
    // M6-U03: only when the parent kept the Care Score at that upgrade.
    ...(challengeStartedAt !== null && o.challenge_score_kept === true ? { challenge_score_kept: true } : {}),
    // M6-T03: the 7-day trial is over and the pet waits for the purchase.
    ...(type === 'challenge' && o.trial_ended === true ? { trial_ended: true } : {}),
  };
}

/** M6-T03: the family's 7-day trial of this pet ended without a purchase (end-of-trial card). */
export function trialEnded(plan: PetPlan): boolean {
  return plan.type === 'challenge' && plan.status === 'payment_required' && plan.trial_ended === true;
}

/** M6-U01: when a purchase upgraded this (former free) pet to the challenge; null otherwise. */
export function challengeStartedAt(plan: PetPlan): string | null {
  return plan.type === 'challenge' ? (plan.challenge_started_at ?? null) : null;
}

/**
 * M6-U03: from when activities are »pred izzivom« — the upgrade purchase, or null when the
 * parent kept the Care Score at it (then every day counts and nothing gets the label).
 */
export function preChallengeBefore(plan: PetPlan): string | null {
  return plan.challenge_score_kept === true ? null : challengeStartedAt(plan);
}

/** One `GET /api/parent/billing` pet as a {@link PetPlan}. */
export function planOfBillingPet(pet: BillingPet): PetPlan {
  return {
    type: pet.plan,
    status: pet.status,
    trial_ends_at: pet.trial_ends_at,
    paid_at: pet.paid_at,
    ...(pet.challenge_started_at ? { challenge_started_at: pet.challenge_started_at } : {}),
  };
}

export function isFreePlan(plan: PetPlan): boolean {
  return plan.type === 'free';
}

/**
 * M5-F02 (David 2026-10-07): the parent sees this pet as free — a free-plan pet, or a mutt
 * whose challenge nobody bought (server `display_type: free`). A mutt is never "Plačano".
 */
export function shownAsFree(plan: PetPlan): boolean {
  return plan.type === 'free' || plan.display_type === 'free';
}

/** The server locks the game until a parent buys (PAYMENTS_SPEC P3). */
export function isPaymentRequired(plan: PetPlan): boolean {
  return plan.type === 'challenge' && plan.status === 'payment_required';
}

/** A challenge pet that can (or must) be bought now: unpaid (waiting, or a pre-M3-13 trial). */
export function needsPurchase(plan: PetPlan): boolean {
  return plan.type === 'challenge' && (plan.status === 'trial' || plan.status === 'payment_required');
}

/** ms left of a pre-M3-13 trial (≤ 0 when over), null when not on such a trial or the end is unknown. */
export function trialMsLeft(plan: PetPlan, now: number = Date.now()): number | null {
  if (plan.type !== 'challenge' || plan.status !== 'trial' || plan.trial_ends_at === null) return null;
  const end = Date.parse(plan.trial_ends_at);
  return Number.isNaN(end) ? null : end - now;
}

/** Whole days of trial left, rounded up ("še 3 dni"); null when not on a trial with a known end. */
export function trialDaysLeft(plan: PetPlan, now: number = Date.now()): number | null {
  const ms = trialMsLeft(plan, now);
  return ms === null ? null : Math.max(0, Math.ceil(ms / DAY_MS));
}

/** Less than 24 h of trial left (and not over yet) — the parent gets a prominent banner. */
export function isTrialLastDay(plan: PetPlan, now: number = Date.now()): boolean {
  const ms = trialMsLeft(plan, now);
  return ms !== null && ms > 0 && ms <= DAY_MS;
}

/** Look of a plan badge (parent UI): status tokens only, never prices. */
export type PlanBadgeTone = 'neutral' | 'info' | 'warn' | 'danger' | 'ok';

export interface PlanBadge {
  tone: PlanBadgeTone;
  /** Translated at call time — call while rendering. */
  label: string;
}

/**
 * "Brezplačno" · "Čaka na nakup" · "Plačano" — and for a pet in its trial (the 7-day trial,
 * M6-T03 / TRIAL_SPEC §3: the parent sees "Brezplačni preizkus: še N dni" / "… zadnji dan";
 * the child never sees the word "trial"). A mutt the family never bought a challenge for
 * (grandfathered) is "Brezplačno" (M5-F02). An end that has passed but the server hasn't
 * flipped yet reads as the last day; `trial` without a known end (kill switch) → "Še ni kupljeno".
 */
export function planBadge(plan: PetPlan, now: number = Date.now()): PlanBadge {
  if (shownAsFree(plan)) return { tone: 'neutral', label: t('paywall:plan.badge.free') };
  switch (plan.status) {
    case 'paid':
      return { tone: 'ok', label: t('paywall:plan.badge.paid') };
    case 'payment_required':
      return { tone: 'danger', label: t('paywall:plan.badge.paymentRequired') };
    case 'trial': {
      const ms = trialMsLeft(plan, now);
      if (ms !== null && ms <= DAY_MS) return { tone: 'warn', label: t('paywall:plan.badge.pausesToday') };
      const days = trialDaysLeft(plan, now);
      return {
        tone: 'info',
        label: days === null ? t('paywall:plan.badge.notBought') : t('paywall:plan.badge.pausesInDays', { count: days }),
      };
    }
    default:
      return { tone: 'info', label: t('paywall:plan.badge.notBought') };
  }
}

/**
 * Which banner (if any) the parent should see for this plan right now: `payment_required`
 * (waiting for the purchase — born and paused, or not born yet: buy first, M3-13) or
 * `pause_soon` (a pre-M3-13 trial ends within 24 h or has just ended).
 */
export type PlanBanner = 'payment_required' | 'pause_soon';

export function planBanner(plan: PetPlan, now: number = Date.now()): PlanBanner | null {
  if (isPaymentRequired(plan)) return 'payment_required';
  // M6-T03 QA m5: an end that has already passed (cached state before the refetch) shows no
  // »ends in 24 h« banner — the server flips the pet to payment_required.
  if (isTrialLastDay(plan, now)) return 'pause_soon';
  return null;
}
