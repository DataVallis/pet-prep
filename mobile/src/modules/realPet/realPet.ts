/**
 * M6-P03 »Moj pravi ljubljenček« (PHASE2_SPEC §6): the family's real dog or cat. Pure readers and
 * helpers — `RealPetScreen` (parent), `RealPetRow` (dashboard) and `ChildRealPetSheet` only wire
 * them up. The server sends loosely typed payloads (`array<string, mixed>` in schema.ts), so every
 * read goes through the defensive readers here. Days are FAMILY-zone days decided by the server
 * (`today`); the phone never computes them.
 */

import { ApiError } from '@/api/client';
import { t } from '@/i18n';

export type RealPetSpecies = 'dog' | 'cat';
export type ReminderStatus = 'none' | 'overdue' | 'due_today' | 'due_soon' | 'later';
export const REMINDER_KINDS = ['vaccination', 'parasites', 'vet_check', 'medication', 'grooming', 'other'] as const;
export type ReminderKind = (typeof REMINDER_KINDS)[number];
/** Repeat choices offered in the app (days; null = once). The server accepts 1–730. */
export const REPEAT_CHOICES: readonly (number | null)[] = [null, 30, 90, 365];

export interface RealPetPerson {
  id: number;
  name: string;
  role: string;
}

export interface RealPetTask {
  id: number;
  kind: string;
  title: string | null;
  done: boolean;
  /** Parent view: who ticked it today. */
  doneBy: RealPetPerson | null;
  /** Child view: ticked by this child. */
  doneByMe: boolean;
}

export interface RealPetReminder {
  id: number;
  kind: ReminderKind;
  title: string | null;
  nextDueOn: string | null;
  repeatDays: number | null;
  note: string | null;
  status: ReminderStatus;
}

export interface RealPetEntry {
  id: number;
  type: 'weight' | 'walk' | 'health';
  onDate: string;
  weightGrams: number | null;
  minutes: number | null;
  kind: string | null;
  title: string | null;
  note: string | null;
  by: RealPetPerson | null;
}

export interface RealPetSummary {
  id: number;
  species: RealPetSpecies;
  name: string;
  breedName: string | null;
  /** The virtual pet whose challenge led here (M6-P06), if any. */
  fromPetId: number | null;
  tasksTotal: number;
  tasksDoneToday: number;
  streakDays: number;
  remindersDue: number;
}

export interface RealPetDetail {
  id: number;
  species: RealPetSpecies;
  name: string;
  breedName: string | null;
  birthDate: string | null;
  arrivedOn: string | null;
  /** M6-P04: the parents get push reminders for this pet (health due today, streak). */
  remindersEnabled: boolean;
  /** M6-A01: the pet's own vet, typed by the parent. */
  vetName: string | null;
  vetPhone: string | null;
  today: string;
  tasks: RealPetTask[];
  streakDays: number;
  reminders: RealPetReminder[];
  weights: RealPetEntry[];
  walks: { thisWeekMinutes: number; lastWeekMinutes: number; recent: RealPetEntry[] };
  healthLog: RealPetEntry[];
}

/** M6-P05: who may write (server `access`). `lapsed` / `subscription_required` = read-only. */
export type RealPetAccess = 'preview' | 'subscribed' | 'lapsed' | 'subscription_required';

export interface RealPetSubscription {
  productId: string;
  expiresAt: string | null;
  willRenew: boolean;
  active: boolean;
}

export interface RealPetList {
  enabled: boolean;
  pets: RealPetSummary[];
  /** M6-P05; an older server (no field) → `preview`. */
  access: RealPetAccess;
  subscription: RealPetSubscription | null;
  /** The store subscription products the server accepts (monthly, yearly). */
  products: string[];
  /** M6-A01: the AI assistant chat is on for this family (an older server → false). */
  assistant: boolean;
}

const ACCESS: readonly RealPetAccess[] = ['preview', 'subscribed', 'lapsed', 'subscription_required'];

/** M6-P05: the family may add and change data (else read-only, the subscription card shows). */
export function canWriteRealPet(list: Pick<RealPetList, 'access'> | undefined): boolean {
  return list === undefined || list.access === 'preview' || list.access === 'subscribed';
}

function subscription(v: unknown): RealPetSubscription | null {
  const o = obj(v);
  const productId = str(o?.product_id);
  if (!o || productId === null) return null;
  return { productId, expiresAt: str(o.expires_at), willRenew: o.will_renew === true, active: o.active === true };
}

export interface ChildRealPet {
  id: number;
  name: string;
  species: RealPetSpecies;
  tasks: RealPetTask[];
  streakDays: number;
}

type Obj = Record<string, unknown>;
const obj = (v: unknown): Obj | null => (typeof v === 'object' && v !== null && !Array.isArray(v) ? (v as Obj) : null);
const num = (v: unknown, fallback = 0): number => (typeof v === 'number' && Number.isFinite(v) ? v : fallback);
const numOrNull = (v: unknown): number | null => (typeof v === 'number' && Number.isFinite(v) ? v : null);
const str = (v: unknown): string | null => (typeof v === 'string' && v !== '' ? v : null);
const list = (v: unknown): Obj[] => (Array.isArray(v) ? v.map(obj).filter((o): o is Obj => o !== null) : []);
const species = (v: unknown): RealPetSpecies => (v === 'cat' ? 'cat' : 'dog');

function person(v: unknown): RealPetPerson | null {
  const o = obj(v);
  if (!o || typeof o.id !== 'number') return null;
  return { id: o.id, name: str(o.name) ?? '', role: str(o.role) ?? '' };
}

function task(o: Obj): RealPetTask | null {
  if (typeof o.id !== 'number') return null;
  return {
    id: o.id,
    kind: str(o.kind) ?? 'custom',
    title: str(o.title),
    done: o.done === true,
    doneBy: person(o.done_by),
    doneByMe: o.done_by_me === true,
  };
}

const isKind = (v: unknown): v is ReminderKind => typeof v === 'string' && (REMINDER_KINDS as readonly string[]).includes(v);
const STATUSES: readonly ReminderStatus[] = ['none', 'overdue', 'due_today', 'due_soon', 'later'];

function reminder(o: Obj): RealPetReminder | null {
  if (typeof o.id !== 'number') return null;
  return {
    id: o.id,
    kind: isKind(o.kind) ? o.kind : 'other',
    title: str(o.title),
    nextDueOn: str(o.next_due_on),
    repeatDays: numOrNull(o.repeat_days),
    note: str(o.note),
    status: STATUSES.includes(o.status as ReminderStatus) ? (o.status as ReminderStatus) : 'none',
  };
}

function entry(o: Obj): RealPetEntry | null {
  if (typeof o.id !== 'number' || (o.type !== 'weight' && o.type !== 'walk' && o.type !== 'health')) return null;
  return {
    id: o.id,
    type: o.type,
    onDate: str(o.on_date) ?? '',
    weightGrams: numOrNull(o.weight_grams),
    minutes: numOrNull(o.minutes),
    kind: str(o.kind),
    title: str(o.title),
    note: str(o.note),
    by: person(o.by),
  };
}

const compact = <T>(items: (T | null)[]): T[] => items.filter((x): x is T => x !== null);

/** `GET /api/parent/real-pets`. Anything unreadable (older server) → disabled. */
export function readRealPetList(data: unknown): RealPetList {
  const o = obj(data);
  if (!o || o.enabled !== true) return { enabled: false, pets: [], access: 'preview', subscription: null, products: [], assistant: false };
  return {
    enabled: true,
    assistant: o.assistant === true,
    access: ACCESS.includes(o.access as RealPetAccess) ? (o.access as RealPetAccess) : 'preview',
    subscription: subscription(o.subscription),
    products: Array.isArray(o.products) ? o.products.filter((p): p is string => typeof p === 'string' && p !== '') : [],
    pets: list(o.pets)
      .filter((p) => typeof p.id === 'number')
      .map((p) => ({
        id: p.id as number,
        species: species(p.species),
        name: str(p.name) ?? '',
        breedName: str(p.breed_name),
        fromPetId: numOrNull(p.from_pet_id),
        tasksTotal: num(p.tasks_total),
        tasksDoneToday: num(p.tasks_done_today),
        streakDays: num(p.streak_days),
        remindersDue: num(p.reminders_due),
      })),
  };
}

/** `{pet: {...}}` of every parent detail / write answer → the detail, or null. */
export function readRealPetDetail(data: unknown): RealPetDetail | null {
  const p = obj(obj(data)?.pet);
  if (!p || typeof p.id !== 'number') return null;
  const walks = obj(p.walks) ?? {};
  return {
    id: p.id,
    species: species(p.species),
    name: str(p.name) ?? '',
    breedName: str(p.breed_name),
    birthDate: str(p.birth_date),
    arrivedOn: str(p.arrived_on),
    remindersEnabled: p.reminders_enabled !== false,
    vetName: str(p.vet_name),
    vetPhone: str(p.vet_phone),
    today: str(p.today) ?? '',
    tasks: compact(list(p.tasks).map(task)),
    streakDays: num(p.streak_days),
    reminders: compact(list(p.reminders).map(reminder)),
    weights: compact(list(p.weights).map(entry)),
    walks: {
      thisWeekMinutes: num(walks.this_week_minutes),
      lastWeekMinutes: num(walks.last_week_minutes),
      recent: compact(list(walks.recent).map(entry)),
    },
    healthLog: compact(list(p.health_log).map(entry)),
  };
}

/** `GET /api/child/real-pets` (and every child tick answer). */
export function readChildRealPets(data: unknown): { enabled: boolean; canTick: boolean; pets: ChildRealPet[] } {
  const o = obj(data);
  if (!o || o.enabled !== true) return { enabled: false, canTick: false, pets: [] };
  return {
    enabled: true,
    // M6-P05: false = the family's subscription is not running (an older server → true).
    canTick: o.can_tick !== false,
    pets: list(o.pets)
      .filter((p) => typeof p.id === 'number')
      .map((p) => ({
        id: p.id as number,
        name: str(p.name) ?? '',
        species: species(p.species),
        tasks: compact(list(p.tasks).map(task)),
        streakDays: num(p.streak_days),
      })),
  };
}

/** A task's name: the parent's title, else the translated preset. */
export const TASK_KINDS = ['walk_morning', 'walk_evening', 'feed_morning', 'feed_evening', 'water', 'litter', 'play', 'brush', 'custom'] as const;
export type TaskKind = (typeof TASK_KINDS)[number];
const isTaskKind = (v: string): v is TaskKind => (TASK_KINDS as readonly string[]).includes(v);

export function taskLabel(task: Pick<RealPetTask, 'kind' | 'title'>): string {
  if (task.title) return task.title;
  return t(`realPet:tasks.${isTaskKind(task.kind) ? task.kind : 'custom'}`);
}

export function reminderLabel(reminder: Pick<RealPetReminder, 'kind' | 'title'>): string {
  return reminder.title ?? t(`realPet:health.kinds.${reminder.kind}`);
}

/** Dashboard row subtitle. */
export function rowSubtitle(pets: RealPetSummary[]): string {
  if (pets.length === 0) return t('realPet:row.subtitleEmpty');
  const done = pets.reduce((s, p) => s + p.tasksDoneToday, 0);
  const total = pets.reduce((s, p) => s + p.tasksTotal, 0);
  return t('realPet:row.subtitlePets', { done, total });
}

/** An ISO instant (`2027-01-14T09:00:00+00:00`) → its calendar day in the app's date style. */
export function formatInstantDay(iso: string | null): string {
  if (!iso) return '';
  const d = new Date(iso);
  if (Number.isNaN(d.getTime())) return '';
  return `${d.getDate()}. ${d.getMonth() + 1}. ${d.getFullYear()}`;
}

/** `2026-03-15` → `15. 3. 2026` (the app's date style in both languages). */
export function formatDay(iso: string | null): string {
  const m = iso?.match(/^(\d{4})-(\d{2})-(\d{2})$/);
  if (!m) return '';
  return `${Number(m[3])}. ${Number(m[2])}. ${m[1]}`;
}

/**
 * The parent's typed date → `YYYY-MM-DD`, or null when it is not a real calendar day.
 * Accepts `15. 3. 2026`, `15.3.2026`, `15/3/2026` and `2026-03-15`. Empty → undefined (= not given).
 */
export function parseDay(input: string): string | null | undefined {
  const s = input.trim();
  if (s === '') return undefined;
  let y: number;
  let mo: number;
  let d: number;
  const iso = s.match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/);
  const dmy = s.match(/^(\d{1,2})\s*[./]\s*(\d{1,2})\s*[./]\s*(\d{4})\.?$/);
  if (iso) [y, mo, d] = [Number(iso[1]), Number(iso[2]), Number(iso[3])];
  else if (dmy) [d, mo, y] = [Number(dmy[1]), Number(dmy[2]), Number(dmy[3])];
  else return null;
  const date = new Date(Date.UTC(y, mo - 1, d));
  if (date.getUTCFullYear() !== y || date.getUTCMonth() !== mo - 1 || date.getUTCDate() !== d) return null;
  return `${y}-${String(mo).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
}

/** `12,5` / `12.5` kg → grams (1–150 000), else null. */
export function parseKg(input: string): number | null {
  const s = input.trim().replace(',', '.');
  if (!/^\d+(\.\d{1,3})?$/.test(s)) return null;
  const grams = Math.round(Number(s) * 1000);
  return grams >= 1 && grams <= 150_000 ? grams : null;
}

/** Whole minutes 1–600, else null. */
export function parseMinutes(input: string): number | null {
  const s = input.trim();
  if (!/^\d{1,3}$/.test(s)) return null;
  const n = Number(s);
  return n >= 1 && n <= 600 ? n : null;
}

/** grams → `12,5` (sl, de) / `12.5` (en), at most one decimal. */
export function formatKg(grams: number, language: string): string {
  const kg = Math.round(grams / 100) / 10;
  const text = Number.isInteger(kg) ? String(kg) : kg.toFixed(1);
  return language === 'en' ? text : text.replace('.', ',');
}

/** Change between the newest two weights (newest first), or null. */
export function weightChange(weights: RealPetEntry[]): number | null {
  const [a, b] = weights;
  return a?.weightGrams != null && b?.weightGrams != null ? a.weightGrams - b.weightGrams : null;
}

export type RealPetError =
  | 'offline'
  | 'failed'
  | 'unavailable'
  | 'invalid_date'
  | 'too_many_pets'
  | 'too_many_tasks'
  | 'too_many_reminders'
  | 'too_many_entries'
  | 'title_required'
  | 'not_your_check'
  | 'subscription_required';

const REASONS: readonly RealPetError[] = ['invalid_date', 'too_many_pets', 'too_many_tasks', 'too_many_reminders', 'too_many_entries', 'title_required', 'not_your_check'];

/** A failed request → what to tell the person. */
export function mapRealPetError(err: unknown): RealPetError {
  if (!(err instanceof ApiError)) return 'offline';
  const reason = obj(err.data)?.reason;
  if (reason === 'real_pet_unavailable') return 'unavailable';
  if (reason === 'real_pet_subscription_required') return 'subscription_required';
  if (typeof reason === 'string' && (REASONS as readonly string[]).includes(reason)) return reason as RealPetError;
  return 'failed';
}

/** The text for an error code. */
export function errorText(error: RealPetError): string {
  if (error === 'invalid_date') return t('realPet:errors.date');
  if (error === 'not_your_check') return t('realPet:child.notYours');
  return t(`realPet:errors.${error}`);
}

/**
 * M6-P06: what »Dobili smo …« at the certificate pre-fills from the virtual pet the family practised
 * with — its species and breed (a mixed breed / unknown breed leaves the breed empty).
 */
export interface RealPetPrefill {
  fromPetId: number;
  species: RealPetSpecies;
  breedName: string | null;
}
