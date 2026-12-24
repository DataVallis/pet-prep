/** M6-S19: the parent's consent to PetPrep news by e-mail (`news_consent` of `GET /api/user`). */

import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { api, type UpdateAcquisitionResponse, type UserResponse } from '@/api/client';
import { parentAccountKey } from '@/hooks/queries/useValidationQueries';

/** Read again each time Nadzor opens: an unsubscribe from an e-mail clears the consent on the server. */
export function useNewsConsentAccount() {
  return useQuery<UserResponse>({ queryKey: parentAccountKey, queryFn: () => api.getUser(), staleTime: 0 });
}

export function useSaveNewsConsent() {
  const queryClient = useQueryClient();
  return useMutation<UpdateAcquisitionResponse, Error, boolean>({
    mutationFn: async (consent) => {
      // A refetch still under way would put the old value back.
      await queryClient.cancelQueries({ queryKey: parentAccountKey });
      return api.updateNewsConsent(consent);
    },
    onSuccess: (data) => {
      queryClient.setQueryData<UserResponse>(parentAccountKey, (old) => (old ? { ...old, news_consent: data.settings.news_consent } : old));
    },
  });
}
