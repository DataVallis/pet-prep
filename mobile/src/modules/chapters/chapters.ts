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
  /** M6-C08: the story is finished — no next chapter with this pet. */
  | 'story_finished'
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
  'story_finished',
  'refunded',
  'last_chapter',
  'no_stage_data',
  'unavailable',
];

export interface ChapterNext {
  chapter: number;
  status: ChapterOfferStatus;
  /** The store product of the next chapter (null = the server has none configured). */
  product_id: string | null;
  /** M6-C07e: the chapters 2 + 3 bundle offered with chapter 2 (null = not offered). */
  bundle_product_id: string | null;
  /** M6-C07e: the family already owns an unused credit for this chapter (the bundle) — start without buying. */
  paid: boolean;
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
  /** M6-C05: the vet check-up of chapter 2; M6-C07b: chapter 3 (every 14 days). Null in chapter 1 / older servers. */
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
  /** M6-C07b: visits done of visits_total (chapter 2: one visit; chapter 3: three). */
  visits_done: number;
  visits_total: number;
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
            bundle_product_id: typeof n.bundle_product_id === 'string' && n.bundle_product_id !== '' ? n.bundle_product_id : null,
            paid: n.paid === true,
            weeks_total: int(n.weeks_total, 8),
          },
    wish: typeof obj(c.wish)?.wished_at === 'string' ? { wished_at: obj(c.wish)?.wished_at as string } : null,
    reminders_enabled: c.reminders_enabled !== false,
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
  return {
    status,
    opens_at: v.opens_at,
    stars: typeof v.stars === 'number' && v.stars >= 1 && v.stars <= 3 ? v.stars : null,
    visits_done: int(v.visits_done, status === 'done' ? 1 : 0),
    visits_total: Math.max(1, int(v.visits_total, 1)),
  };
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
  /** M6-C07d: chapter 3 began less than a week ago — the child hears »Minilo je nekaj let …« once. */
  time_skip: { started_at: string } | null;
}

/** Reader of `GET /api/child/pet/chapter-wish`; anything unexpected reads as `none` (no card). */
export function readChildChapterWish(raw: unknown): ChildChapterWish {
  const c = obj(raw);
  const st = c?.status;
  return {
    status: st === 'ask' || st === 'wished' ? st : 'none',
    chapter: typeof c?.chapter === 'number' ? Math.round(c.chapter) : null,
    weeks_total: typeof c?.weeks_total === 'number' ? Math.round(c.weeks_total) : null,
    time_skip: typeof obj(c?.time_skip)?.started_at === 'string' ? { started_at: obj(c?.time_skip)?.started_at as string } : null,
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
