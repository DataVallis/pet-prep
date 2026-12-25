/**
 * M6-A02 AI assistant of »Moj pravi ljubljenček« (PHASE2_SPEC §7): pure readers and rules for the
 * chat. The server decides everything that matters (emergency signs, consent, quota, urgency) —
 * `RealPetAssistantScreen` only shows it. Payloads are loose, so read them only through here.
 */

import type { ApiError } from '@/api/client';
import { t } from '@/i18n';
import { formatInstantDay, mapRealPetError, errorText, type RealPetError } from '@/modules/realPet/realPet';

/**
 * The consent text bundled in this build (`realPet:assistant.consent`). It must describe the same
 * thing as the server's AssistantService::CONSENT_VERSION: a different server version → this build
 * cannot ask for consent (»posodobite aplikacijo«), it never sends a version the parent did not read.
 */
export const ASSISTANT_CONSENT_VERSION = '2026-12-25';
/** Server limits of a question. */
export const QUESTION_MIN = 2;
export const QUESTION_MAX = 1000;

/** Most urgent first. */
export const URGENCIES = ['now', 'today', 'soon', 'watch', 'info'] as const;
export type Urgency = (typeof URGENCIES)[number];

export interface AssistantMessage {
  id: number;
  role: 'parent' | 'assistant';
  /** The question was asked by this parent (else by the other one). */
  mine: boolean;
  status: 'sent' | 'pending' | 'answered' | 'failed';
  text: string;
  urgency: Urgency | null;
  /** `rule` = the fixed emergency answer (no AI). */
  source: 'ai' | 'rule' | null;
  createdAt: string | null;
}

export interface AssistantVet {
  name: string | null;
  phone: string | null;
}

export interface AssistantChat {
  consent: { accepted: boolean; version: string };
  quota: { limit: number; used: number; resetsOn: string | null };
  retentionDays: number;
  vet: AssistantVet;
  messages: AssistantMessage[];
}

type Obj = Record<string, unknown>;
const obj = (v: unknown): Obj => (typeof v === 'object' && v !== null && !Array.isArray(v) ? (v as Obj) : {});
const str = (v: unknown): string | null => (typeof v === 'string' && v !== '' ? v : null);
const count = (v: unknown): number => (typeof v === 'number' && Number.isFinite(v) ? Math.max(0, v) : 0);

function message(v: unknown): AssistantMessage | null {
  const o = obj(v);
  if (typeof o.id !== 'number' || (o.role !== 'parent' && o.role !== 'assistant')) return null;
  const known = o.status === 'sent' || o.status === 'pending' || o.status === 'answered' || o.status === 'failed';
  return {
    id: o.id,
    role: o.role,
    mine: o.mine === true,
    status: known ? (o.status as AssistantMessage['status']) : 'failed',
    text: str(o.text) ?? '',
    urgency: URGENCIES.includes(o.urgency as Urgency) ? (o.urgency as Urgency) : null,
    source: o.source === 'ai' || o.source === 'rule' ? o.source : null,
    createdAt: str(o.created_at),
  };
}

/** `GET …/assistant` and the answer of a new question; null = unreadable. */
export function readAssistantChat(data: unknown): AssistantChat | null {
  const o = obj(data);
  const consent = obj(o.consent);
  const version = str(consent.version);
  if (version === null) return null;
  const quota = obj(o.quota);
  const vet = obj(o.vet);
  return {
    consent: { accepted: consent.accepted === true, version },
    quota: { limit: count(quota.limit), used: count(quota.used), resetsOn: str(quota.resets_on) },
    retentionDays: count(o.retention_days),
    vet: { name: str(vet.name), phone: str(vet.phone) },
    messages: (Array.isArray(o.messages) ? o.messages : []).map(message).filter((m): m is AssistantMessage => m !== null),
  };
}

/** An answer is on its way: poll, and no second question. */
export function isAnswerPending(chat: Pick<AssistantChat, 'messages'> | null | undefined): boolean {
  return chat?.messages.some((m) => m.status === 'pending') ?? false;
}

export function questionsLeft(chat: Pick<AssistantChat, 'quota'>): number {
  return Math.max(0, chat.quota.limit - chat.quota.used);
}

/**
 * What the parent can do about the LAST answer: ask the AI anyway after the fixed emergency answer
 * (`not_emergency`), or repeat a question that got no answer. Only their own question; null = nothing.
 */
export function followUpOf(messages: readonly AssistantMessage[]): { kind: 'not_emergency' | 'retry'; text: string } | null {
  const answer = messages[messages.length - 1];
  const question = messages[messages.length - 2];
  if (answer?.role !== 'assistant' || question?.role !== 'parent' || !question.mine || question.text === '') return null;
  if (answer.status === 'failed') return { kind: 'retry', text: question.text };
  return answer.source === 'rule' ? { kind: 'not_emergency', text: question.text } : null;
}

/** The question as sent, or null while it is too short / too long. */
export function questionText(input: string): string | null {
  const text = input.trim();
  return text.length >= QUESTION_MIN && text.length <= QUESTION_MAX ? text : null;
}

/** `tel:` link of a typed phone number, null when there is nothing to call. */
export function telUrl(phone: string | null): string | null {
  const digits = (phone ?? '').replace(/[^\d+]/g, '');
  return /^\+?\d{3,}$/.test(digits) ? `tel:${digits}` : null;
}

/** The server's rule for the vet's phone (UpdateRealPetRequest); empty = none. */
export function isVetPhone(input: string): boolean {
  const s = input.trim();
  return s === '' || (s.length <= 32 && /^\+?[0-9][0-9 ()/.-]{4,}$/.test(s));
}

/** `25. 12. 2026, 14:05` on the phone's clock. */
export function formatMessageTime(iso: string | null): string {
  const day = formatInstantDay(iso);
  if (day === '' || iso === null) return '';
  const d = new Date(iso);
  return `${day}, ${d.getHours()}:${String(d.getMinutes()).padStart(2, '0')}`;
}

const REASONS = {
  assistant_unavailable: 'unavailable',
  assistant_consent_required: 'consentRequired',
  assistant_consent_outdated: 'updateApp',
  assistant_answer_pending: 'pending',
  assistant_quota_reached: 'quota',
} as const;
export type AssistantError = (typeof REASONS)[keyof typeof REASONS] | RealPetError;

/** A failed request → what to tell the parent. */
export function mapAssistantError(err: unknown): AssistantError {
  const reason = obj((err as Partial<ApiError> | null)?.data).reason;
  if (typeof reason === 'string' && Object.hasOwn(REASONS, reason)) return REASONS[reason as keyof typeof REASONS];
  return mapRealPetError(err);
}

export function assistantErrorText(error: AssistantError): string {
  switch (error) {
    case 'unavailable':
    case 'consentRequired':
    case 'updateApp':
    case 'pending':
    case 'quota':
      return t(`realPet:assistant.errors.${error}`);
    default:
      return errorText(error);
  }
}
