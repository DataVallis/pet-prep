/**
 * Recovery mutations (M6-V02, VET_RECOVERY_SPEC): the vet lesson (start / answer) and the
 * medicine dose. Not optimistic — the server holds the questions, judges the answers and
 * owns the dose windows; every answer with a `state` replaces the child state in the cache
 * (`useSessionMutation`, like the care mini-games). Never retried automatically.
 */

import { api, type ChildPetState } from '@/api/client';
import { useSessionMutation } from '@/hooks/queries/useCatCare';
import { stateOfBody } from '@/modules/catCare/catCare';
import { readLessonAttempt, readLessonResult, type LessonAttempt, type LessonResult, type MedicineForm } from '@/modules/recovery/recovery';

export interface LessonStartResponse {
  lesson: LessonAttempt;
  state: ChildPetState;
}

export interface LessonAnswerResponse {
  result: LessonResult;
  state: ChildPetState;
}

export function readLessonStartResponse(raw: unknown): LessonStartResponse | null {
  const state = stateOfBody(raw);
  const lesson = typeof raw === 'object' && raw !== null ? readLessonAttempt((raw as { lesson?: unknown }).lesson) : null;
  return state !== null && lesson !== null ? { lesson, state } : null;
}

export function readLessonAnswerResponse(raw: unknown): LessonAnswerResponse | null {
  const state = stateOfBody(raw);
  const result = typeof raw === 'object' && raw !== null ? readLessonResult((raw as { result?: unknown }).result) : null;
  return state !== null && result !== null ? { result, state } : null;
}

export function readDoseResponse(raw: unknown): { state: ChildPetState } | null {
  const state = stateOfBody(raw);
  return state !== null && (raw as { status?: unknown }).status === 'accepted' ? { state } : null;
}

export const useStartRecoveryLesson = () =>
  useSessionMutation<void, LessonStartResponse>(['recovery', 'lesson', 'start'], () => api.startRecoveryLesson(), readLessonStartResponse);

export const useAnswerRecoveryLesson = () =>
  useSessionMutation<readonly number[], LessonAnswerResponse>(['recovery', 'lesson', 'answer'], (answers) => api.answerRecoveryLesson(answers), readLessonAnswerResponse);

export const useGiveRecoveryDose = () =>
  useSessionMutation<MedicineForm, { state: ChildPetState }>(['recovery', 'dose'], (form) => api.giveRecoveryDose(form), readDoseResponse);
