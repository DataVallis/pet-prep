/**
 * M6-C06 — chapters in the parent app: the pet's chapter summary (`GET …/chapters`), the store
 * price of the next chapter and the purchase → start flow. Parent only; prices only from the
 * store (missing product → »Nakup trenutno ni mogoč«), never on the child side.
 */

import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { api } from '@/api/client';
import { parentDashboardKey } from '@/modules/family/live';
import { fetchStoreProducts, purchaseStoreProduct, usePurchasesStatus, type PurchaseFailure } from '@/modules/purchases';
import { readChapterSummary, startChapterWithRetry, type ChapterEnding, type ChapterSummary, type StartOutcome } from '@/modules/chapters/chapters';
import { useAppStore } from '@/store/appStore';

export const chapterKey = (petId: number) => ['parent', 'chapters', petId] as const;
const CHAPTERS_ROOT = ['parent', 'chapters'] as const;

const noRetryOn4xx = (failureCount: number, error: unknown): boolean => {
  const status = (error as { status?: unknown } | null)?.status;
  if (typeof status === 'number' && status >= 400 && status < 500) return false;
  return failureCount < 1;
};

function useParentId(): number | null {
  return useAppStore((s) => (s.authToken !== null && s.bootStatus === 'ready' && s.user?.role === 'parent' ? s.user.id : null));
}

async function fetchSummary(petId: number): Promise<ChapterSummary> {
  const summary = readChapterSummary(await api.getPetChapters(petId));
  if (summary === null) throw new Error('Unexpected chapters response');
  return summary;
}

export function useChapterSummary(petId: number | null, enabled = true) {
  const parentId = useParentId();
  return useQuery<ChapterSummary>({
    queryKey: chapterKey(petId ?? 0),
    queryFn: () => fetchSummary(petId ?? 0),
    enabled: enabled && parentId !== null && petId !== null,
    staleTime: 60_000,
    retry: noRetryOn4xx,
  });
}

/** The store product of a chapter (localized price). Missing from the answer = not in the store yet. */
export function useChapterProduct(productId: string | null) {
  const parentId = useParentId();
  const status = usePurchasesStatus();
  return useQuery({
    queryKey: ['parent', 'chapterProduct', parentId, productId],
    queryFn: async () => (await fetchStoreProducts(productId ? [productId] : [])).find((p) => p.identifier === productId) ?? null,
    enabled: parentId !== null && status !== 'disabled' && productId !== null,
    staleTime: 5 * 60_000,
    retry: 1,
  });
}

export type ChapterPurchaseResult =
  | { kind: 'purchase'; failure: PurchaseFailure }
  | { kind: 'start'; outcome: StartOutcome };

export interface ChapterPurchaseInput {
  petId: number;
  productId: string;
  /** Null = start with a purchase already on the server (»Poskusi znova« after `pending`). */
  product: Parameters<typeof purchaseStoreProduct>[0] | null;
  /** The store transaction of an earlier purchase (retry after `pending`). */
  transactionId?: string | null;
}

export function useChapterPurchase() {
  const client = useQueryClient();
  return useMutation<ChapterPurchaseResult & { transactionId: string | null }, unknown, ChapterPurchaseInput>({
    mutationFn: async ({ petId, productId, product, transactionId = null }) => {
      let tx = transactionId;
      if (product !== null) {
        const bought = await purchaseStoreProduct(product);
        if (bought.status !== 'success') return { kind: 'purchase', failure: bought.status, transactionId: null };
        tx = bought.transactionId;
      }
      const outcome = await startChapterWithRetry({ petId, productId, transactionId: tx });
      return { kind: 'start', outcome, transactionId: tx };
    },
    retry: false,
    onSettled: () => {
      void client.invalidateQueries({ queryKey: CHAPTERS_ROOT });
      void client.invalidateQueries({ queryKey: parentDashboardKey });
    },
  });
}

/** M6-C03: the parent's »Ne zdaj« on the child's chapter wish. */
export function useDeclineChapterWish() {
  const client = useQueryClient();
  return useMutation<ChapterSummary | null, unknown, number>({
    mutationFn: async (petId) => readChapterSummary(await api.declineChapterWish(petId)),
    retry: false,
    onSuccess: (summary, petId) => {
      if (summary !== null) client.setQueryData(chapterKey(petId), summary);
    },
  });
}

/** M6-C07: the parent's choice of how chapter 3 ends. */
export function useChapterEnding() {
  const client = useQueryClient();
  return useMutation<ChapterSummary | null, unknown, { petId: number; ending: ChapterEnding }>({
    mutationFn: async ({ petId, ending }) => readChapterSummary(await api.setChapterEnding(petId, ending)),
    retry: false,
    onSuccess: (summary, { petId }) => {
      if (summary !== null) client.setQueryData(chapterKey(petId), summary);
    },
  });
}

/** M6-C03: the switch »Opomniki za nova poglavja«. */
export function useChapterReminders() {
  const client = useQueryClient();
  return useMutation<ChapterSummary | null, unknown, { petId: number; enabled: boolean }>({
    mutationFn: async ({ petId, enabled }) => readChapterSummary(await api.setChapterReminders(petId, enabled)),
    retry: false,
    onSuccess: (summary, { petId }) => {
      if (summary !== null) client.setQueryData(chapterKey(petId), summary);
    },
  });
}
