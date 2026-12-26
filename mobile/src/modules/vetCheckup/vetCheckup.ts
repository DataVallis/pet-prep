/**
 * M6-C05 (CHAPTERS_SPEC §3.4) — the vet check-up of chapter 2 »Najstnik«: pack the bag, pick the
 * right time (never within an hour after a meal) and keep the dog calm at each step, then at home.
 * The first answers count (1 point for the bag + 1 per step → 1–3 stars); wrong ones only teach.
 * Unreadable / older server → null = nothing shown.
 *
 * M6-C07b (§4.2): in chapter 3 »Starost« the older dog goes every 14 days (three visits) — senior
 * steps (weighing gently, joints, ears and teeth, a soft bed at home), no vaccination. The server sends
 * the steps; the app only picks the senior texts (`extras:vet.senior.*`) via `vetText`.
 */

/** The i18n key of a chapter-dependent vet text: chapter 3 has its own copy (`extras:vet.senior.*`). */
export type VetTextKey = 'card' | 'intro' | 'resultTitle' | 'result.1' | 'result.2' | 'result.3';

export function vetText<K extends VetTextKey>(checkup: { chapter: number }, key: K): `extras:vet.senior.${K}` | `extras:vet.${K}` {
  return checkup.chapter === 3 ? `extras:vet.senior.${key}` : `extras:vet.${key}`;
}

export type VetCheckupStatus = 'upcoming' | 'due' | 'done' | 'missed';

export interface VetCheckupStep {
  key: string;
  options: string[];
  right: string;
}

export interface VetCheckup {
  status: VetCheckupStatus;
  /** 2 = teen check with vaccination; 3 = M6-C07b senior check every 14 days (own texts). */
  chapter: number;
  /** The open (or next) visit and how many the chapter has. */
  visit: number;
  visits_total: number;
  opens_at: string;
  just_ate_until: string | null;
  stars: number | null;
  bag_options: string[];
  bag: string[];
  steps: VetCheckupStep[];
}

const KEY = /^[a-z_]{1,24}$/;
const isObject = (v: unknown): v is Record<string, unknown> => typeof v === 'object' && v !== null;
const keys = (v: unknown): string[] => (Array.isArray(v) ? v.filter((k): k is string => typeof k === 'string' && KEY.test(k)) : []);
const STATUSES: readonly VetCheckupStatus[] = ['upcoming', 'due', 'done', 'missed'];

export function readVetCheckup(raw: unknown): VetCheckup | null {
  const c = isObject(raw) ? raw.checkup : null;
  if (!isObject(c) || typeof c.opens_at !== 'string') return null;
  const status = STATUSES.find((s) => s === c.status);
  if (status === undefined) return null;
  const steps: VetCheckupStep[] = Array.isArray(c.steps)
    ? c.steps.flatMap((s): VetCheckupStep[] => {
        if (!isObject(s) || typeof s.key !== 'string' || !KEY.test(s.key) || typeof s.right !== 'string') return [];
        const options = keys(s.options);
        return options.includes(s.right) ? [{ key: s.key, options, right: s.right }] : [];
      })
    : [];
  const bagOptions = keys(c.bag_options);
  const bag = keys(c.bag).filter((k) => bagOptions.includes(k));
  if (status === 'due' && (steps.length === 0 || bag.length === 0)) return null;
  const num = (v: unknown, fallback: number): number => (typeof v === 'number' && Number.isInteger(v) && v >= 1 ? v : fallback);
  return {
    status,
    chapter: num(c.chapter, 2),
    visit: num(c.visit, 1),
    visits_total: num(c.visits_total, 1),
    opens_at: c.opens_at,
    just_ate_until: typeof c.just_ate_until === 'string' ? c.just_ate_until : null,
    stars: typeof c.stars === 'number' && c.stars >= 1 && c.stars <= 3 ? c.stars : null,
    bag_options: bagOptions,
    bag,
    steps,
  };
}

/** The bag is right when it holds exactly what belongs in it (order does not matter). */
export function bagIsRight(packed: readonly string[], bag: readonly string[]): boolean {
  const unique = [...new Set(packed)];
  return unique.length === bag.length && bag.every((k) => unique.includes(k));
}

/** Same scoring as the server (VetCheckupService::points / stars) — for the result screen only. */
export function scoreOf(checkup: VetCheckup, packed: readonly string[], answers: Record<string, string>): { points: number; stars: 1 | 2 | 3 } {
  const points = (bagIsRight(packed, checkup.bag) ? 1 : 0) + checkup.steps.filter((s) => answers[s.key] === s.right).length;
  const max = 1 + checkup.steps.length;
  return { points, stars: points >= max ? 3 : points >= max - 2 ? 2 : 1 };
}

/** Whole minutes until the dog may go (0 = now). */
export function minutesToWait(justAteUntil: string | null, now: number = Date.now()): number {
  if (justAteUntil === null) return 0;
  const until = Date.parse(justAteUntil);
  return Number.isFinite(until) && until > now ? Math.ceil((until - now) / 60_000) : 0;
}
