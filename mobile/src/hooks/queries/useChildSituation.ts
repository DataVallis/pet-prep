/**
 * M6-N02 (PRODUCT_SPEC §14.2) — the child's surprise situation: `GET /api/child/pet/situation`
 * and the one final answer. Child only; null = nothing to show now.
 */

import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { api } from '@/api/client';
import { readSituation, readSituationResult, type Situation, type SituationResult } from '@/modules/situations/situations';
import { useAppStore } from '@/store/appStore';

export const childSituationKey = (childId: number) => ['child', 'situation', childId] as const;

function useChildId(): number | null {
  return useAppStore((s) => (s.authToken !== null && s.bootStatus === 'ready' && s.user?.role === 'child' ? s.user.id : null));
}

/** `enabled` = the child can act (the HUD passes false while the pet is locked). */
export function useChildSituation(enabled: boolean) {
  const childId = useChildId();
  return useQuery<Situation | null>({
    queryKey: childSituationKey(childId ?? 0),
    queryFn: async () => readSituation(await api.getChildSituation()),
    enabled: enabled && childId !== null,
    staleTime: 10 * 60_000,
    retry: false,
  });
}

/** One answer, final. Any error (e.g. answered on another device) refetches what is open now. */
export function useAnswerSituation() {
  const client = useQueryClient();
  const childId = useChildId();
  return useMutation<SituationResult, unknown, { id: number; option: number }>({
    mutationFn: async (body) => {
      const result = readSituationResult(await api.answerChildSituation(body));
      if (result === null) throw new Error('unreadable situation result');
      return result;
    },
    retry: false,
    onSuccess: () => {
      if (childId !== null) client.setQueryData(childSituationKey(childId), null);
    },
    onError: () => {
      if (childId !== null) void client.invalidateQueries({ queryKey: childSituationKey(childId) });
    },
  });
}
