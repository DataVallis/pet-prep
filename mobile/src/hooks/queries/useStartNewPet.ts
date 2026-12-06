/**
 * `POST /api/parent/children/{child}/new-pet` as a TanStack mutation (M2-07): a new pet
 * (or joining an active pet) for a child whose pet went to the shelter. Throttled like
 * generate-pin (`throttle:pairing`).
 */

import { useMutation } from "@tanstack/react-query";

import {
  api,
  type GenerateChildPinRequest,
  type StartNewPetResponse,
} from "@/api/client";

export function useStartNewPet() {
  return useMutation<StartNewPetResponse, unknown, GenerateChildPinRequest>({
    mutationFn: (body) => api.startNewPet(body),
    retry: false,
  });
}
