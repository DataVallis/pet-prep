/**
 * M6-N02 (PRODUCT_SPEC §14.2): a surprise situation with a decision (»Your dog ate chocolate.
 * What do you do?«). The server decides when one shows, shuffles the options and checks the
 * answer. No penalty, no points. An unreadable / older server answer = no card.
 */

export interface Situation {
  id: number;
  /** Dangerous in real life: the result adds that a grown-up is needed right away. */
  urgent: boolean;
  question: string;
  options: string[];
}

export interface SituationResult {
  correct: boolean;
  /** Position of the right option, as shown. */
  right_option: number;
  explanation: string;
  urgent: boolean;
}

function record(raw: unknown, key: string): Record<string, unknown> | null {
  if (typeof raw !== 'object' || raw === null) return null;
  const value = (raw as Record<string, unknown>)[key];
  return typeof value === 'object' && value !== null ? (value as Record<string, unknown>) : null;
}

export function readSituation(raw: unknown): Situation | null {
  const value = record(raw, 'situation');
  if (value === null || typeof value.id !== 'number' || typeof value.question !== 'string') return null;
  const options = Array.isArray(value.options) ? value.options.filter((o): o is string => typeof o === 'string') : [];
  if (options.length < 2) return null;
  return { id: value.id, urgent: value.urgent === true, question: value.question, options };
}

export function readSituationResult(raw: unknown): SituationResult | null {
  const value = record(raw, 'result');
  if (value === null || typeof value.correct !== 'boolean' || typeof value.right_option !== 'number') return null;
  return {
    correct: value.correct,
    right_option: value.right_option,
    explanation: typeof value.explanation === 'string' ? value.explanation : '',
    urgent: value.urgent === true,
  };
}
