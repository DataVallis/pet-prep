/**
 * M6-N03 (PRODUCT_SPEC §14.3): a family holiday with a pet-sitter. The parent announces the
 * days, the child prepares the care, the server starts and ends it (a hard stop meanwhile).
 * Dates are the pet's local "YYYY-MM-DD". Unreadable / older server → null = nothing shown.
 */

export const SITTERS = ['grandparents', 'neighbour', 'friend', 'pet_hotel'] as const;
export type Sitter = (typeof SITTERS)[number];

export const BAG_ITEMS = ['food', 'bowls', 'leash', 'bed', 'toy', 'vet_number', 'litter', 'carrier'] as const;
export type BagItem = (typeof BAG_ITEMS)[number];

export interface ChildHoliday {
  starts_on: string;
  ends_on: string;
  status: 'planned' | 'active' | 'finished';
  sitter: Sitter | null;
  prepared: boolean;
  bag: BagItem[];
}

export interface ParentHoliday {
  available: boolean;
  days_left: number;
  earliest: string;
  latest: string;
  holiday: { starts_on: string; ends_on: string; days: number; status: 'planned' | 'active'; sitter: Sitter | null; prepared: boolean; resumes: boolean } | null;
}

const isDate = (v: unknown): v is string => typeof v === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(v);
const isObject = (v: unknown): v is Record<string, unknown> => typeof v === 'object' && v !== null;
const readSitter = (v: unknown): Sitter | null => SITTERS.find((s) => s === v) ?? null;

export function readChildHoliday(raw: unknown): ChildHoliday | null {
  const h = isObject(raw) ? raw.holiday : null;
  if (!isObject(h) || !isDate(h.starts_on) || !isDate(h.ends_on)) return null;
  if (h.status !== 'planned' && h.status !== 'active' && h.status !== 'finished') return null;
  const bag = Array.isArray(h.bag) ? BAG_ITEMS.filter((item) => (h.bag as unknown[]).includes(item)) : [];
  return { starts_on: h.starts_on, ends_on: h.ends_on, status: h.status, sitter: readSitter(h.sitter), prepared: h.prepared === true, bag };
}

export function readParentHoliday(raw: unknown): ParentHoliday | null {
  if (!isObject(raw) || !isDate(raw.earliest) || !isDate(raw.latest) || typeof raw.days_left !== 'number') return null;
  const h = raw.holiday;
  const open: ParentHoliday['holiday'] =
    isObject(h) && isDate(h.starts_on) && isDate(h.ends_on) && (h.status === 'planned' || h.status === 'active')
      ? {
          starts_on: h.starts_on,
          ends_on: h.ends_on,
          days: typeof h.days === 'number' ? h.days : 1,
          status: h.status,
          sitter: readSitter(h.sitter),
          prepared: h.prepared === true,
          // False = the parent stopped the pet himself: it stays stopped after the holiday.
          resumes: h.resumes !== false,
        }
      : null;
  return { available: raw.available === true, days_left: raw.days_left, earliest: raw.earliest, latest: raw.latest, holiday: open };
}

/** Calendar arithmetic on "YYYY-MM-DD" (UTC noon, so no DST surprises). */
export function addDays(date: string, days: number): string {
  return new Date(Date.parse(`${date}T12:00:00Z`) + days * 86_400_000).toISOString().slice(0, 10);
}
