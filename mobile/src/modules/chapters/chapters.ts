/**
 * M6-C06 — chapters of the same pet in the parent app (`docs/product/CHAPTERS_SPEC.md` §2, §3).
 *
 * Pure logic: the reader of `GET /api/parent/pets/{pet}/chapters` (`ChapterService::summary`),
 * which pets may show the chapter-2 offer, and the start-after-purchase call with retries
 * (`POST …/chapters/start`, 409 `no_credit` = the store webhook has not reached the server yet).
 *
 * The server decides everything (`next.status`); the app only shows the offer while it says
 * `available`. Parents only — the child never sees a price or this offer.
 */

import { ApiError, api } from '@/api/client';

export type ChapterOfferStatus =
  | 'available'
  | 'not_finished'
  | 'not_puppy'
  | 'not_dog'
  | 'not_challenge'
  | 'legacy'
  | 'game_over'
  | 'refunded'
  | 'last_chapter'
  /** M6-C07: chapter 3 jumps to the senior stage — the breed has no senior stage data. */
  | 'no_stage_data'
  | 'unavailable';

const STATUSES: readonly ChapterOfferStatus[] = [
  'available',
  'not_finished',
  'not_puppy',
  'not_dog',
  'not_challenge',
  'legacy',
  'game_over',
  'refunded',
  'last_chapter',
  'no_stage_data',
  'unavailable',
];

/** M6-C07 (CHAPTERS_SPEC §4.4): how chapter 3 »Starost« ends — the parent's choice. */
export type ChapterEnding = 'calm' | 'goodbye';

export interface ChapterEndingSummary {
  /** `calm` = »Mirna starost« (default, no death), `goodbye` = »Slovo«. */
  choice: ChapterEnding;
  /** The ending »Slovo« may be picked at all (only after the expert review — admin switch). */
  goodbye_available: boolean;
  /** Last instant »Slovo« can still be picked (day 35 of chapter 3); null before chapter 3. */
  goodbye_until: string | null;
  /** False once chapter 3 is over. */
  changeable: boolean;
}

export interface ChapterNext {
  chapter: number;
  status: ChapterOfferStatus;
  /** The store product of the next chapter (null = the server has none configured). */
  product_id: string | null;
  weeks_total: number;
}

export interface ChapterSummary {
  /** 1 = the 12-week challenge, 2 = »Najstnik«, 3 = »Starost«. */
  chapter: number;
  weeks_total: number;
  ended: boolean;
  age_frozen: boolean;
  next: ChapterNext | null;
  /** M6-C03: a child's open wish for the next chapter (never the child's name). */
  wish: { wished_at: string } | null;
  /** M6-C03: the parent's switch »Opomniki za nova poglavja« (default on; older servers send nothing). */
  reminders_enabled: boolean;
  /** M6-C07: the chapter-3 ending choice (null before chapter 2 / older servers). */
  ending: ChapterEndingSummary | null;
  /** M6-C05: the vet check-up of chapter 2 (null in other chapters / older servers). */
  vet_checkup: ChapterVetCheckup | null;
  /** M6-C04: the chapter-2 holiday rating »priprava na dopust« (null in other chapters / older servers). */
  holiday: ChapterHoliday | null;
}

export interface ChapterHoliday {
  status: 'none' | 'planned' | 'prepared' | 'not_prepared';
  /** The parent can announce a holiday (the switch is on for the family). */
  available: boolean;
  starts_on: string | null;
}

export interface ChapterVetCheckup {
  status: 'upcoming' | 'due' | 'done' | 'missed';
  opens_at: string;
  stars: number | null;
}

type Obj = Record<string, unknown>;

function obj(value: unknown): Obj | null {
  return typeof value === 'object' && value !== null && !Array.isArray(value) ? (value as Obj) : null;
}
function int(value: unknown, fallback: number): number {
  return typeof value === 'number' && Number.isFinite(value) ? Math.round(value) : fallback;
}

/** Unknown status (newer server) → `unavailable` (never offers what the app doesn't understand). */
function status(value: unknown): ChapterOfferStatus {
  return STATUSES.includes(value as ChapterOfferStatus) ? (value as ChapterOfferStatus) : 'unavailable';
}

export function readChapterSummary(raw: unknown): ChapterSummary | null {
  const c = obj(raw);
  if (c === null || typeof c.chapter !== 'number') return null;
  const n = obj(c.next);
  return {
    chapter: int(c.chapter, 1),
    weeks_total: int(c.weeks_total, 12),
    ended: c.ended === true,
    age_frozen: c.age_frozen === true,
    next:
      n === null
        ? null
        : {
            chapter: int(n.chapter, 2),
            status: status(n.status),
            product_id: typeof n.product_id === 'string' && n.product_id !== '' ? n.product_id : null,
            weeks_total: int(n.weeks_total, 8),
          },
    wish: typeof obj(c.wish)?.wished_at === 'string' ? { wished_at: obj(c.wish)?.wished_at as string } : null,
    reminders_enabled: c.reminders_enabled !== false,
    ending: readEnding(c.ending),
    vet_checkup: readVetCheckup(c.vet_checkup),
    holiday: readHoliday(c.holiday),
  };
}

function readHoliday(raw: unknown): ChapterHoliday | null {
  const h = obj(raw);
  const statuses = ['none', 'planned', 'prepared', 'not_prepared'] as const;
  const status = statuses.find((s) => s === h?.status);
  if (h === null || status === undefined) return null;
  return { status, available: h.available === true, starts_on: typeof h.starts_on === 'string' ? h.starts_on : null };
}

function readVetCheckup(raw: unknown): ChapterVetCheckup | null {
  const v = obj(raw);
  const statuses = ['upcoming', 'due', 'done', 'missed'] as const;
  const status = statuses.find((s) => s === v?.status);
  if (v === null || status === undefined || typeof v.opens_at !== 'string') return null;
  return { status, opens_at: v.opens_at, stars: typeof v.stars === 'number' && v.stars >= 1 && v.stars <= 3 ? v.stars : null };
}

function readEnding(raw: unknown): ChapterEndingSummary | null {
  const e = obj(raw);
  if (e === null) return null;
  return {
    choice: e.choice === 'goodbye' ? 'goodbye' : 'calm',
    goodbye_available: e.goodbye_available === true,
    goodbye_until: typeof e.goodbye_until === 'string' ? e.goodbye_until : null,
    changeable: e.changeable === true,
  };
}

/**
 * M6-C07: may the parent see the ending choice now? Only once »Slovo« is open (expert review) —
 * until then the app never mentions a goodbye (CHAPTERS_SPEC §7) and »Mirna starost« simply applies.
 * A parent who already picked »Slovo« keeps the card (to switch back) even if it closed again.
 */
export function showEndingChoice(summary: ChapterSummary | null | undefined): boolean {
  const e = summary?.ending ?? null;
  return e !== null && e.changeable && (e.goodbye_available || e.choice === 'goodbye');
}

/** M6-C07: »Slovo« can still be picked at $now (before chapter 3, or until day 35 of it). */
export function goodbyeStillPossible(ending: ChapterEndingSummary, now: Date = new Date()): boolean {
  if (!ending.goodbye_available || !ending.changeable) return false;
  if (ending.goodbye_until === null) return true;
  const until = Date.parse(ending.goodbye_until);
  return Number.isNaN(until) ? false : now.getTime() <= until;
}

// ──────────────────────────────────────────────────────────────
//  M6-C03: the child's wish for the next chapter (CHAPTERS_SPEC §2a)
// ──────────────────────────────────────────────────────────────

export type ChildChapterWishStatus = 'ask' | 'wished' | 'none';

export interface ChildChapterWish {
  /** `ask` = show the card, `wished` = the parents have the wish, `none` = nothing. */
  status: ChildChapterWishStatus;
  chapter: number | null;
  weeks_total: number | null;
}

/** Reader of `GET /api/child/pet/chapter-wish`; anything unexpected reads as `none` (no card). */
export function readChildChapterWish(raw: unknown): ChildChapterWish {
  const c = obj(raw);
  const st = c?.status;
  return {
    status: st === 'ask' || st === 'wished' ? st : 'none',
    chapter: typeof c?.chapter === 'number' ? Math.round(c.chapter) : null,
    weeks_total: typeof c?.weeks_total === 'number' ? Math.round(c.weeks_total) : null,
  };
}

/** The next chapter can be bought now (the only state that shows the offer). */
export function offerableNext(summary: ChapterSummary | null | undefined): ChapterNext | null {
  const next = summary?.next ?? null;
  return next !== null && next.status === 'available' && next.product_id !== null ? next : null;
}

interface ChildOfPet {
  pet_id: number | null;
  certificate: { pet_id: number } | null;
}

/**
 * Pets worth asking the server about: a caretaker child has a finished-chapter row (certificate or
 * report) for that pet — the dashboard sends only the CURRENT chapter's row, so a pet already in
 * chapter 2 drops out until chapter 2 ends. Keeps the overview from one request per pet.
 */
export function petsWithFinishedChapter(children: readonly ChildOfPet[]): number[] {
  const ids = new Set<number>();
  for (const c of children) {
    if (c.pet_id !== null && c.certificate !== null && c.certificate.pet_id === c.pet_id) ids.add(c.pet_id);
  }
  return [...ids].sort((a, b) => a - b);
}

// ──────────────────────────────────────────────────────────────
//  Start after the store purchase
// ──────────────────────────────────────────────────────────────

export const START_RETRIES = 3;
/** Wait before retry 1, 2, 3 (ms) — same rhythm as the wish redeem. */
export const START_BACKOFF_MS: readonly number[] = [2_000, 4_000, 8_000];
export const START_TIMEOUT_MS = 15_000;

export type StartOutcome =
  | { status: 'started' }
  /** Bought, but the purchase has not reached the server yet — the parent can try again later. */
  | { status: 'pending' }
  /** The server refused (`not_available`, `unknown_product`, `wrong_pet`, …). */
  | { status: 'refused'; reason: string | null };

export interface StartDeps {
  start: (petId: number, productId: string, key: string | null) => Promise<unknown>;
  sleep: (ms: number) => Promise<void>;
}

const defaultDeps: StartDeps = {
  start: (petId, productId, key) => api.startChapter(petId, productId, key, { timeoutMs: START_TIMEOUT_MS }),
  sleep: (ms) => new Promise((resolve) => setTimeout(resolve, ms)),
};

function reasonOf(error: ApiError): string | null {
  const body = obj(error.data);
  return typeof body?.reason === 'string' ? body.reason : null;
}

/** Is this failure worth another attempt? 409 always; 5xx / network only with the transaction id (idempotent). */
function retryable(error: unknown, idempotent: boolean): boolean {
  if (error instanceof ApiError) {
    if (error.status === 409) return true;
    return idempotent && error.status >= 500;
  }
  return idempotent;
}

export async function startChapterWithRetry(
  req: { petId: number; productId: string; transactionId: string | null },
  deps: StartDeps = defaultDeps,
): Promise<StartOutcome> {
  const idempotent = req.transactionId !== null;
  for (let attempt = 0; ; attempt += 1) {
    try {
      await deps.start(req.petId, req.productId, req.transactionId);
      return { status: 'started' };
    } catch (error) {
      if (!retryable(error, idempotent)) {
        return { status: 'refused', reason: error instanceof ApiError ? reasonOf(error) : null };
      }
      if (attempt >= START_RETRIES) return { status: 'pending' };
      await deps.sleep(START_BACKOFF_MS[attempt] ?? 8_000);
    }
  }
}
