/**
 * M6-P03 »Moj pravi ljubljenček« (PHASE2_SPEC §6): server state of the family's real pets.
 * TanStack Query only. Every parent write answers the full detail `{pet}` → it replaces the
 * cached detail and the list is refetched (counts / streak on the dashboard row).
 */

import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { api } from '@/api/client';
import { readChildRealPets, readRealPetDetail, readRealPetList, type RealPetDetail } from '@/modules/realPet/realPet';

export const realPetsKey = ['parent', 'realPets'] as const;
export const realPetKey = (id: number) => ['parent', 'realPet', id] as const;
export const childRealPetsKey = ['child', 'realPets'] as const;

/** The list (and whether the area is on for the family). Off / older server → `enabled: false`. */
export function useRealPets(enabled = true) {
  return useQuery({
    queryKey: realPetsKey,
    queryFn: async () => readRealPetList(await api.getRealPets()),
    enabled,
    staleTime: 60_000,
    retry: false,
  });
}

export function useRealPet(id: number | null) {
  return useQuery({
    queryKey: realPetKey(id ?? 0),
    queryFn: async () => readRealPetDetail(await api.getRealPet(id ?? 0)),
    enabled: id !== null,
  });
}

/** A parent write that answers `{pet}` (or nothing useful, e.g. a delete). */
export function useRealPetWrite<V>(write: (vars: V) => Promise<unknown>) {
  const queryClient = useQueryClient();
  return useMutation<RealPetDetail | null, Error, V>({
    mutationFn: async (vars) => readRealPetDetail(await write(vars)),
    onSuccess: (detail) => {
      if (detail) queryClient.setQueryData(realPetKey(detail.id), detail);
      void queryClient.invalidateQueries({ queryKey: realPetsKey });
    },
  });
}

export function useChildRealPets(enabled = true) {
  return useQuery({
    queryKey: childRealPetsKey,
    queryFn: async () => readChildRealPets(await api.getChildRealPets()),
    enabled,
    staleTime: 60_000,
    retry: false,
  });
}

export function useChildRealPetTick() {
  const queryClient = useQueryClient();
  return useMutation<ReturnType<typeof readChildRealPets>, Error, { petId: number; taskId: number; done: boolean }>({
    mutationFn: async ({ petId, taskId, done }) => readChildRealPets(await api.setChildRealPetTask(petId, taskId, done)),
    onSuccess: (data) => queryClient.setQueryData(childRealPetsKey, data),
  });
}
