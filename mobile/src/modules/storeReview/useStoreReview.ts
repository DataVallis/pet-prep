/** M6-N05: asks once the parent has looked at a calm overview for a moment (see `storeReview.ts`). */

import { useEffect, useRef } from 'react';

import type { FamilyOverview } from '@/modules/family/family';
import { askForReview } from '@/modules/storeReview/storeReview';

export const REVIEW_DELAY_MS = 4_000;

/** `calm` = the overview is on screen, loaded, nothing else open or offered. Tries once per app run. */
export function useStoreReview(family: FamilyOverview | null, calm: boolean): void {
  const tried = useRef(false);
  const latest = useRef(family);
  latest.current = family;
  const ready = calm && family !== null;
  useEffect(() => {
    if (!ready || tried.current) return;
    const timer = setTimeout(() => {
      tried.current = true;
      if (latest.current !== null) void askForReview(latest.current);
    }, REVIEW_DELAY_MS);
    return () => clearTimeout(timer);
  }, [ready]);
}
