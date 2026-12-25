/** M6-C05 (CHAPTERS_SPEC §3.4) — the vet check-up of chapter 2: the child's card and the visit. */

import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { ApiError, api } from '@/api/client';
import { readVetCheckup, type VetCheckup } from '@/modules/vetCheckup/vetCheckup';
import { useAppStore } from '@/store/appStore';

const childVetCheckupKey = (childId: number) => ['child', 'vet-checkup', childId] as const;

function useChildId(): number | null {
  return useAppStore((s) => (s.authToken !== null && s.bootStatus === 'ready' && s.user?.role === 'child' ? s.user.id : null));
}

export function useChildVetCheckup(enabled: boolean) {
  const childId = useChildId();
  return useQuery<VetCheckup | null>({
    queryKey: childVetCheckupKey(childId ?? 0),
    queryFn: async () => readVetCheckup(await api.getChildVetCheckup()),
    enabled: enabled && childId !== null,
    staleTime: 5 * 60_000,
    retry: false,
  });
}

/** Why the server refused the visit; `wait_until` with `just_ate`. */
export interface VetCheckupRefusal {
  reason: string;
  waitUntil: string | null;
}

export function readVetCheckupRefusal(error: unknown): VetCheckupRefusal | null {
  if (!(error instanceof ApiError) || error.status !== 422 || typeof error.data !== 'object' || error.data === null) return null;
  const data = error.data as Record<string, unknown>;
  return typeof data.reason === 'string' ? { reason: data.reason, waitUntil: typeof data.wait_until === 'string' ? data.wait_until : null } : null;
}

export function useCompleteVetCheckup() {
  const client = useQueryClient();
  const childId = useChildId();
  return useMutation<VetCheckup | null, unknown, { packed: string[]; answers: Record<string, string> }>({
    mutationFn: async (body) => readVetCheckup(await api.completeChildVetCheckup(body)),
    retry: false,
    onSuccess: (checkup) => {
      if (childId !== null) client.setQueryData(childVetCheckupKey(childId), checkup);
    },
    onError: () => {
      if (childId !== null) void client.invalidateQueries({ queryKey: childVetCheckupKey(childId) });
    },
  });
}
