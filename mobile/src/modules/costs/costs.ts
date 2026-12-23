/**
 * M6-N01 (PRODUCT_SPEC §14.1): the dashboard pet's `costs` — what a real dog of this size would
 * have cost at least since the pet arrived. The server's numbers are final (whole euros); null =
 * switched off, a cat, an unborn pet or an older server → no card.
 */

export interface PetCosts {
  days: number;
  so_far: number;
  setup: number;
  monthly: number;
  yearly: number;
  /** A giant dog: the source only has the figure for large dogs. */
  minimum_of_large: boolean;
  source: string;
  source_url: string;
}

const NUMBERS = ['days', 'so_far', 'setup', 'monthly', 'yearly'] as const;

export function readCosts(raw: unknown): PetCosts | null {
  if (typeof raw !== 'object' || raw === null) return null;
  const value = raw as Record<string, unknown>;
  if (value.currency !== 'EUR') return null;
  if (NUMBERS.some((key) => typeof value[key] !== 'number' || !Number.isFinite(value[key]))) return null;
  return {
    days: value.days as number,
    so_far: value.so_far as number,
    setup: value.setup as number,
    monthly: value.monthly as number,
    yearly: value.yearly as number,
    minimum_of_large: value.minimum_of_large === true,
    source: typeof value.source === 'string' ? value.source : '',
    source_url: typeof value.source_url === 'string' && value.source_url.startsWith('https://') ? value.source_url : '',
  };
}
