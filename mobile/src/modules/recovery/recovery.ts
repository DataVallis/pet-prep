/**
 * Recovery after an illness (M6-V01 server / M6-V02 app, VET_RECOVERY_SPEC, David 2026-12-08).
 *
 * An illness costs 10 Care Score points; the child wins back up to 9 — 3 for the vet lesson
 * (5 questions, all right), 3 for the vet's task (3 days: every mess cleaned within an hour,
 * or the walk goal every day) and 3 for the medicine given on time. Everything is the
 * SERVER's (the child state's `recovery` block, the lesson's questions and verdict, the
 * dose windows); this module only reads the blocks, words the texts (`recovery:`) and runs
 * the give gestures, which are drawn (no AI media — like the mess clean-up).
 *
 * The one rule decided here is how a bare tablet goes down: the dog spits it out with
 * probability ½ and the child tries again; hidden in a treat it is always swallowed
 * (David: »pri tabletah … da jo pljune ven«). Only a swallowed tablet is posted.
 */

import { t } from '@/i18n';
import { strings } from '@/i18n/strings';

export const MEDICINE_FORMS = ['tablet', 'liquid', 'spot_on', 'ear_drops', 'eye_drops'] as const;
export type MedicineForm = (typeof MEDICINE_FORMS)[number];

export type RecoveryPartStatus = 'pending' | 'active' | 'passed' | 'failed';
export type RecoveryTaskKind = 'clean_within_hour' | 'walk_goal_daily';

export interface ChildRecovery {
  cause: 'hygiene' | 'walk';
  illness_started_at: string | null;
  returned_at: string | null;
  days_from: string | null;
  days_to: string | null;
  points_per_part: number;
  lesson: {
    available: boolean;
    in_progress: boolean;
    passed: boolean;
    attempts: number;
    max_attempts: number;
    next_allowed_at: string | null;
  };
  task: { status: RecoveryPartStatus; kind: RecoveryTaskKind };
  medicine: {
    status: RecoveryPartStatus;
    given: number;
    total: number;
    open_dose: { form: MedicineForm; closes_at: string | null } | null;
    next_dose: { form: MedicineForm; opens_at: string | null } | null;
  };
  points_back: number;
}

export interface LessonQuestion {
  question: string;
  options: string[];
}

export interface LessonAttempt {
  attempt: number;
  max_attempts: number;
  questions: LessonQuestion[];
}

export interface LessonResult {
  passed: boolean;
  correct: number;
  total: number;
  points: number;
  attempts_left: number;
  questions: { correct: boolean; correct_index: number | null; explanation: string }[];
}

type Obj = Record<string, unknown>;
const isObj = (v: unknown): v is Obj => typeof v === 'object' && v !== null && !Array.isArray(v);
const str = (v: unknown): string | null => (typeof v === 'string' && v !== '' ? v : null);
const int = (v: unknown, fallback = 0): number => (typeof v === 'number' && Number.isFinite(v) ? Math.max(0, Math.round(v)) : fallback);
const status = (v: unknown): RecoveryPartStatus => (v === 'active' || v === 'passed' || v === 'failed' ? v : 'pending');
const form = (v: unknown): MedicineForm | null => (MEDICINE_FORMS as readonly unknown[]).includes(v) ? (v as MedicineForm) : null;

/** The child state's `recovery` block; null when none is relevant or the block is malformed (an older server sends none). */
export function readChildRecovery(raw: unknown): ChildRecovery | null {
  if (!isObj(raw) || !isObj(raw.lesson) || !isObj(raw.task) || !isObj(raw.medicine)) return null;
  const l = raw.lesson;
  const m = raw.medicine;
  const open = isObj(m.open_dose) ? form(m.open_dose.form) : null;
  const next = isObj(m.next_dose) ? form(m.next_dose.form) : null;
  return {
    cause: raw.cause === 'walk' ? 'walk' : 'hygiene',
    illness_started_at: str(raw.illness_started_at),
    returned_at: str(raw.returned_at),
    days_from: str(raw.days_from),
    days_to: str(raw.days_to),
    points_per_part: int(raw.points_per_part, 3),
    lesson: {
      available: l.available === true,
      in_progress: l.in_progress === true,
      passed: l.passed === true,
      attempts: int(l.attempts),
      max_attempts: int(l.max_attempts, 3),
      next_allowed_at: str(l.next_allowed_at),
    },
    task: { status: status(raw.task.status), kind: raw.task.kind === 'walk_goal_daily' ? 'walk_goal_daily' : 'clean_within_hour' },
    medicine: {
      status: status(m.status),
      given: int(m.given),
      total: int(m.total),
      open_dose: open !== null && isObj(m.open_dose) ? { form: open, closes_at: str(m.open_dose.closes_at) } : null,
      next_dose: next !== null && isObj(m.next_dose) ? { form: next, opens_at: str(m.next_dose.opens_at) } : null,
    },
    points_back: int(raw.points_back),
  };
}

export function readLessonAttempt(raw: unknown): LessonAttempt | null {
  if (!isObj(raw) || !Array.isArray(raw.questions)) return null;
  const questions: LessonQuestion[] = [];
  for (const q of raw.questions) {
    if (!isObj(q) || str(q.question) === null || !Array.isArray(q.options)) return null;
    const options = q.options.filter((o): o is string => typeof o === 'string');
    if (options.length < 2) return null;
    questions.push({ question: q.question as string, options });
  }
  if (questions.length === 0) return null;
  return { attempt: int(raw.attempt, 1), max_attempts: int(raw.max_attempts, 3), questions };
}

export function readLessonResult(raw: unknown): LessonResult | null {
  if (!isObj(raw) || !Array.isArray(raw.questions) || typeof raw.passed !== 'boolean') return null;
  return {
    passed: raw.passed,
    correct: int(raw.correct),
    total: int(raw.total),
    points: int(raw.points),
    attempts_left: int(raw.attempts_left),
    questions: raw.questions.filter(isObj).map((q) => ({
      correct: q.correct === true,
      correct_index: typeof q.correct_index === 'number' ? q.correct_index : null,
      explanation: typeof q.explanation === 'string' ? q.explanation : '',
    })),
  };
}

/** Show the »Okrevanje« chip on the HUD: a recovery with something the child can still do or follow. */
export function showRecoveryChip(recovery: ChildRecovery | null, locked: boolean): boolean {
  if (recovery === null || locked) return false;
  return (
    recovery.lesson.available ||
    recovery.lesson.in_progress ||
    recovery.task.status === 'active' ||
    recovery.medicine.status === 'active' ||
    recovery.medicine.open_dose !== null
  );
}

/** The amber dot: a dose is due now, or the lesson can be taken now. */
export function recoveryActionDue(recovery: ChildRecovery | null): boolean {
  if (recovery === null) return false;
  return recovery.medicine.open_dose !== null || lessonCanStart(recovery);
}

export function lessonCanStart(recovery: ChildRecovery): boolean {
  return recovery.lesson.in_progress || (recovery.lesson.available && recovery.lesson.next_allowed_at === null);
}

// ── Tablet ────────────────────────────────────────────────────────

/** VET_RECOVERY_SPEC §6: a bare tablet is spat out with probability ½. */
export const BARE_TABLET_SPIT_CHANCE = 0.5;

export type TabletWay = 'bare' | 'treat';

/** Does the dog swallow it? Hidden in a treat: always. `random` is injectable for tests. */
export function tabletSwallowed(way: TabletWay, random: () => number = Math.random): boolean {
  if (way === 'treat') return true;
  return random() >= BARE_TABLET_SPIT_CHANCE;
}

// ── Syringe / massage hold ───────────────────────────────────────

/** Liquid by syringe: squeeze slowly — a hold of at least 2 s; at 4 s it is done by itself. */
export const SYRINGE_MIN_MS = 2_000;
export const SYRINGE_MAX_MS = 4_000;
/** Ear drops: massage the base of the ear for 2 s. */
export const MASSAGE_MS = 2_000;

export type HoldVerdict = 'too_fast' | 'ok';

export function syringeVerdict(heldMs: number): HoldVerdict {
  return heldMs >= SYRINGE_MIN_MS ? 'ok' : 'too_fast';
}

// ── Spot-on / eye drops: where ───────────────────────────────────

export const SPOT_ON_ZONES = ['head', 'shoulders', 'tail'] as const;
export type SpotOnZone = (typeof SPOT_ON_ZONES)[number];
/** Between the shoulder blades — where the pet can't lick it off. */
export const SPOT_ON_TARGET: SpotOnZone = 'shoulders';

export const EYE_DROP_WAYS = ['front', 'above'] as const;
export type EyeDropWay = (typeof EYE_DROP_WAYS)[number];
/** From above, with the hand behind the head — the pet doesn't see the dropper coming. */
export const EYE_DROP_TARGET: EyeDropWay = 'above';

// ── Texts ────────────────────────────────────────────────────────

const tr = (key: string, options?: Record<string, unknown>): string => (t as unknown as (k: string, o?: Record<string, unknown>) => string)(key, options);

export const RECOVERY_STRINGS = strings('recovery', 'common', {
  points: (points: number, max: number) => t('recovery:common.points', { points, max }),
  attempts: (attempts: number, max: number) => t('recovery:common.attempts', { attempts, max }),
  nextAttempt: (time: string) => t('recovery:common.nextAttempt', { time }),
  medicineCount: (given: number, total: number) => t('recovery:common.medicineCount', { given, total }),
  doseUntil: (time: string) => t('recovery:common.doseUntil', { time }),
  nextDose: (name: string, time: string) => t('recovery:common.nextDose', { name, time }),
  question: (n: number, total: number) => t('recovery:common.question', { n, total }),
  score: (correct: number, total: number) => t('recovery:common.score', { correct, total }),
});

export function medicineName(f: MedicineForm): string {
  return tr(`recovery:forms.${f}.name`);
}

export function medicineText(f: MedicineForm, key: 'how' | 'action' | 'done'): string {
  return tr(`recovery:forms.${f}.${key}`);
}

export function taskText(kind: RecoveryTaskKind): string {
  return tr(`recovery:task.${kind}`);
}

export function partStatusText(s: RecoveryPartStatus): string {
  return tr(`recovery:status.${s}`);
}

/** A 422 reason of the three endpoints, worded for the child (never shaming). */
export function recoveryRefusalText(reason: string | null): string {
  switch (reason) {
    case 'lesson_not_available':
    case 'lesson_passed':
    case 'lesson_no_attempts':
    case 'lesson_too_soon':
    case 'lesson_not_started':
    case 'medicine_not_due':
    case 'medicine_wrong_form':
      return tr(`recovery:refusal.${reason}`);
    default:
      return t('recovery:refusal.unknown');
  }
}
