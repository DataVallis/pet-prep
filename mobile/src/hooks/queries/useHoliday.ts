/** M6-N03 (PRODUCT_SPEC §14.3) — the holiday with a pet-sitter: the parent's card and the child's preparation. */

import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { api } from '@/api/client';
import { parentDashboardKey } from '@/modules/family/live';
import { readChildHoliday, readParentHoliday, type BagItem, type ChildHoliday, type ParentHoliday, type Sitter } from '@/modules/holiday/holiday';
import { useAppStore } from '@/store/appStore';

const parentHolidayKey = (petId: number) => ['parent', 'holiday', petId] as const;
const childHolidayKey = (childId: number, locked: boolean) => ['child', 'holiday', childId, locked] as const;

export function useParentHoliday(petId: number, enabled: boolean) {
  return useQuery<ParentHoliday | null>({
    queryKey: parentHolidayKey(petId),
    queryFn: async () => readParentHoliday(await api.getPetHoliday(petId)),
    enabled,
    retry: false,
  });
}

/** Announce (`{starts_on, ends_on}`) or cancel / end now (`null`). A running holiday also changes the pet → dashboard. */
export function useSaveHoliday(petId: number) {
  const client = useQueryClient();
  return useMutation<ParentHoliday | null, unknown, { starts_on: string; ends_on: string } | null>({
    mutationFn: async (dates) => readParentHoliday(dates === null ? await api.cancelPetHoliday(petId) : await api.planPetHoliday(petId, dates)),
    retry: false,
    onSuccess: (card) => client.setQueryData(parentHolidayKey(petId), card),
    onError: () => void client.invalidateQueries({ queryKey: parentHolidayKey(petId) }),
    onSettled: () => void client.invalidateQueries({ queryKey: parentDashboardKey }),
  });
}

function useChildId(): number | null {
  return useAppStore((s) => (s.authToken !== null && s.bootStatus === 'ready' && s.user?.role === 'child' ? s.user.id : null));
}

/** `locked` is part of the key: a holiday starts and ends with the pet's lock, so both are read afresh. */
export function useChildHoliday(enabled: boolean, locked: boolean) {
  const childId = useChildId();
  return useQuery<ChildHoliday | null>({
    queryKey: childHolidayKey(childId ?? 0, locked),
    queryFn: async () => readChildHoliday(await api.getChildHoliday()),
    enabled: enabled && childId !== null,
    staleTime: 60_000,
    retry: false,
  });
}

export function usePrepareHoliday() {
  const client = useQueryClient();
  const childId = useChildId();
  return useMutation<ChildHoliday | null, unknown, { sitter: Sitter; packed: BagItem[] }>({
    mutationFn: async (body) => readChildHoliday(await api.prepareChildHoliday(body)),
    retry: false,
    onSuccess: (holiday) => {
      if (childId !== null) client.setQueryData(childHolidayKey(childId, false), holiday);
    },
    onError: () => {
      if (childId !== null) void client.invalidateQueries({ queryKey: childHolidayKey(childId, false) });
    },
  });
}
