/** M6-A02: server state of the real pet's AI assistant chat (`modules/realPet/assistant.ts`). */

import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { api } from '@/api/client';
import { ASSISTANT_CONSENT_VERSION, isAnswerPending, readAssistantChat, type AssistantChat } from '@/modules/realPet/assistant';

export const assistantKey = (petId: number) => ['parent', 'realPetAssistant', petId] as const;
/** The answer comes from a queued job (usually a few seconds); the server fails it after 5 minutes. */
export const ANSWER_POLL_MS = 3_000;

export function useAssistantChat(petId: number) {
  return useQuery({
    queryKey: assistantKey(petId),
    queryFn: async () => readAssistantChat(await api.getRealPetAssistant(petId)),
    refetchInterval: (query) => (isAnswerPending(query.state.data) ? ANSWER_POLL_MS : false),
  });
}

/** Ask. A failure refetches the chat: the question may have arrived although the answer got lost. */
export function useAskAssistant(petId: number) {
  const queryClient = useQueryClient();
  return useMutation<AssistantChat | null, Error, { text: string; notEmergency?: boolean }>({
    mutationFn: async ({ text, notEmergency = false }) => readAssistantChat(await api.askRealPetAssistant(petId, { text, not_emergency: notEmergency })),
    onSuccess: async (chat) => {
      await queryClient.cancelQueries({ queryKey: assistantKey(petId) });
      if (chat) queryClient.setQueryData(assistantKey(petId), chat);
    },
    onError: () => void queryClient.invalidateQueries({ queryKey: assistantKey(petId) }),
  });
}

/** Consent of this parent (all their pets), withdrawal, and deleting the pet's chat. */
export function useAssistantAction(petId: number, action: 'accept' | 'withdraw' | 'clear') {
  const queryClient = useQueryClient();
  return useMutation<unknown, Error, void>({
    mutationFn: () => {
      if (action === 'accept') return api.giveAssistantConsent(ASSISTANT_CONSENT_VERSION);
      return action === 'withdraw' ? api.withdrawAssistantConsent() : api.clearRealPetAssistant(petId);
    },
    onSettled: () => queryClient.invalidateQueries({ queryKey: ['parent', 'realPetAssistant'] }),
  });
}
