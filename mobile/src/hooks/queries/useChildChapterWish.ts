/**
 * M6-C03 (CHAPTERS_SPEC §2a) — the child's card »new adventure«: `GET /api/child/pet/chapter-wish`,
 * »Pošlji željo« and »Ne zdaj«. Child only; the server decides when the card shows (7 days after
 * the chapter's end, then at most every 30 days) and never sends a price.
 */

import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { api } from '@/api/client';
import { readChildChapterWish, type ChildChapterWish } from '@/modules/chapters/chapters';
import { useAppStore } from '@/store/appStore';

export const childChapterWishKey = (childId: number) => ['child', 'chapterWish', childId] as const;

function useChildId(): number | null {
  return useAppStore((s) => (s.authToken !== null && s.bootStatus === 'ready' && s.user?.role === 'child' ? s.user.id : null));
}

/** `enabled` = a dog the child can see (the HUD passes false for a cat / while locked). */
export function useChildChapterWish(enabled: boolean) {
  const childId = useChildId();
  return useQuery<ChildChapterWish>({
    queryKey: childChapterWishKey(childId ?? 0),
    queryFn: async () => readChildChapterWish(await api.getChildChapterWish()),
    enabled: enabled && childId !== null,
    staleTime: 10 * 60_000,
    retry: false,
  });
}

/** »Pošlji željo« (`send`) or »Ne zdaj« (`dismiss`); the answer replaces the card. */
export function useChildChapterWishAnswer() {
  const client = useQueryClient();
  const childId = useChildId();
  return useMutation<ChildChapterWish, unknown, 'send' | 'dismiss'>({
    mutationFn: async (action) => readChildChapterWish(action === 'send' ? await api.sendChapterWish() : await api.dismissChapterWish()),
    retry: false,
    onSuccess: (card) => {
      if (childId !== null) client.setQueryData(childChapterWishKey(childId), card);
    },
  });
}
