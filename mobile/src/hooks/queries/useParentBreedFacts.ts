/**
 * M5-R09d »Ali ste vedeli?« — server state of the parent's breed facts (TanStack Query).
 *
 * - `useParentBreedFacts(breed, lang)` — `GET /api/breeds/{breed}/facts` as a parent: approved facts
 *   of both audiences (only breeds of the family's pets), source links, `not_vet_reviewed` on health
 *   facts and `read_by_children` (DID_YOU_KNOW_SPEC §4). Never passed through the child filter.
 * - `useMarkParentFactRead()` — `POST /api/breed-facts/{fact}/read` for the parent's own progress
 *   (the dashboard card moves on to the next unread fact); optimistic, a failure undoes it.
 *
 * Keys live under `['parent', 'breedFacts']` — apart from the child's `['child', 'breedFacts']`
 * (a shared phone can hold both sessions; `logout()` clears the whole cache anyway).
 */

import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { ApiError, api, type BreedFact, type BreedFactsResponse } from '@/api/client';
import { markReadInList } from '@/modules/breedFacts/breedFacts';
import { BREED_FACTS_STALE_MS } from '@/hooks/queries/useBreedFacts';
import { currentUserId, sameSession, type SessionContext } from '@/hooks/queries/useChildActions';

export const parentBreedFactsRoot = ['parent', 'breedFacts'] as const;
/** The language is part of the key: facts come localized (Accept-Language), a switch refetches. */
export const parentBreedFactsKey = (breed: string, lang: string) => [...parentBreedFactsRoot, breed, lang] as const;

export function useParentBreedFacts(breed: string | null, lang: string) {
  return useQuery<BreedFactsResponse>({
    queryKey: parentBreedFactsKey(breed ?? '', lang),
    queryFn: ({ signal }) => api.getBreedFacts(breed ?? '', signal),
    enabled: breed !== null,
    staleTime: BREED_FACTS_STALE_MS,
  });
}

interface ReadContext extends SessionContext {
  previous: ReadonlyArray<readonly [readonly unknown[], BreedFactsResponse | undefined]>;
}

export function useMarkParentFactRead() {
  const client = useQueryClient();
  return useMutation<unknown, unknown, Pick<BreedFact, 'id'>, ReadContext>({
    mutationKey: ['parent', 'breedFacts', 'read'],
    networkMode: 'always',
    // Idempotent on the server: a lost connection may retry.
    retry: (failureCount, error) => failureCount < 2 && !(error instanceof ApiError),
    onMutate: async (fact) => {
      await client.cancelQueries({ queryKey: parentBreedFactsRoot });
      const previous = client.getQueriesData<BreedFactsResponse>({ queryKey: parentBreedFactsRoot });
      const nowIso = new Date().toISOString();
      client.setQueriesData<BreedFactsResponse>({ queryKey: parentBreedFactsRoot }, (list) =>
        list && Array.isArray(list.facts) ? markReadInList(list, fact.id, nowIso) : list,
      );
      return { previous, userId: currentUserId() };
    },
    mutationFn: (fact) => api.markBreedFactRead(fact.id),
    onError: (error, _fact, context) => {
      if (!sameSession(context)) return;
      // 404: the fact is gone (unapproved / pet removed) — the server's list wins.
      if (error instanceof ApiError) {
        void client.invalidateQueries({ queryKey: parentBreedFactsRoot });
        return;
      }
      for (const [key, data] of context?.previous ?? []) client.setQueryData(key, data);
    },
  });
}
