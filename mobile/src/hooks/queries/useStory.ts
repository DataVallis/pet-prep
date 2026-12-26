/**
 * M6-C08 »Vajina zgodba« (CHAPTERS_SPEC §4a): the parent's story of a pet and the choice of the
 * path, the child's stories. The payloads carry signed media addresses, so they are refetched
 * after half an hour and whenever one fails.
 */

import { useCallback, useRef } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { api } from '@/api/client';
import { useOpenCertificatePdf } from '@/modules/certificate/useCertificate';
import { parentDashboardKey } from '@/modules/family/live';
import { certificateUrl, readChildStories, readStoryPage, type Story, type StoryCertificate, type StoryPage, type StoryPath } from '@/modules/story/story';

export const petStoryKey = (petId: number) => ['parent', 'story', petId] as const;
export const childStoriesKey = ['child', 'stories'] as const;

/** Signed addresses live 60–90 minutes. */
const STALE_MS = 30 * 60_000;
/** A failed media address asks for fresh ones at most this often. */
export const STORY_REFRESH_MIN_GAP_MS = 60_000;

export function usePetStory(petId: number) {
  return useQuery<StoryPage>({
    queryKey: petStoryKey(petId),
    queryFn: async () => readStoryPage(await api.getPetStory(petId)),
    staleTime: STALE_MS,
    refetchOnMount: 'always',
    retry: false,
  });
}

export function useChooseStoryPath(petId: number) {
  const queryClient = useQueryClient();
  return useMutation<StoryPage, unknown, { path: StoryPath; confirmed?: boolean }>({
    mutationFn: async ({ path, confirmed = false }) => readStoryPage(await api.chooseStoryPath(petId, { path, confirmed })),
    retry: false,
    onSuccess: (page) => queryClient.setQueryData(petStoryKey(petId), page),
    onSettled: () => {
      void queryClient.invalidateQueries({ queryKey: parentDashboardKey });
      // The next-chapter offer follows the choice (`story_finished`, the child's wish).
      void queryClient.invalidateQueries({ queryKey: ['parent', 'chapters', petId] });
    },
  });
}

export function useChildStories(enabled = true) {
  return useQuery<Story[]>({
    queryKey: childStoriesKey,
    queryFn: async () => readChildStories(await api.getChildStories()),
    enabled,
    staleTime: STALE_MS,
    refetchOnMount: 'always',
    retry: false,
  });
}

/** »Fresh addresses please«: a failed picture refetches the story, at most once per minute. */
export function useStoryRefresh(refetch: () => unknown): () => void {
  const last = useRef<number | null>(null);
  const run = useRef(refetch);
  run.current = refetch;
  return useCallback(() => {
    const now = Date.now();
    if (last.current !== null && now - last.current < STORY_REFRESH_MIN_GAP_MS) return;
    last.current = now;
    run.current();
  }, []);
}

/** Opens a certificate PDF with a freshly signed address (`reload` = the current stories). */
export function useStoryCertificate(reload: () => Promise<readonly (Story | null)[]>) {
  const target = useRef<number | null>(null);
  const load = useRef(reload);
  load.current = reload;
  const refresh = useCallback(async () => (target.current === null ? null : certificateUrl(await load.current(), target.current)), []);
  const pdf = useOpenCertificatePdf(refresh);
  const openPdf = pdf.open;
  const open = useCallback(
    (certificate: StoryCertificate) => {
      target.current = certificate.id;
      void openPdf(certificate.pdfUrl);
    },
    [openPdf],
  );
  return { open, opening: pdf.opening, failed: pdf.failed };
}
