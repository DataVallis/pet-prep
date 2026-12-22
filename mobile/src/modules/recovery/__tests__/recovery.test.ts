/** M6-V02 — recovery readers and the give rules (tablet spit-out, syringe hold). */
import {
  BARE_TABLET_SPIT_CHANCE,
  readChildRecovery,
  readLessonAttempt,
  readLessonResult,
  recoveryActionDue,
  showRecoveryChip,
  tabletSwallowed,
} from '@/modules/recovery/recovery';
import { BODY_ZONES, HEAD_TARGETS, eyeApproach, stageFit, zoneAt } from '@/modules/recovery/doseGame';
import { makeRecovery } from '@/test-utils/fixtures';

describe('readChildRecovery', () => {
  it('reads the server block', () => {
    const r = readChildRecovery(makeRecovery());
    expect(r).not.toBeNull();
    expect(r?.medicine.open_dose).toEqual({ form: 'tablet', closes_at: '2026-10-05T09:00:00+02:00' });
    expect(r?.task.kind).toBe('clean_within_hour');
    expect(r?.points_per_part).toBe(3);
  });

  it('is null for a missing or malformed block (older server)', () => {
    expect(readChildRecovery(null)).toBeNull();
    expect(readChildRecovery(undefined)).toBeNull();
    expect(readChildRecovery({ cause: 'hygiene' })).toBeNull();
  });

  it('drops a dose with an unknown form', () => {
    const r = readChildRecovery(makeRecovery({ medicine: { status: 'active', given: 0, total: 6, open_dose: { form: 'injection', closes_at: null }, next_dose: null } }));
    expect(r?.medicine.open_dose).toBeNull();
  });
});

describe('chip + due dot', () => {
  it('shows while something runs, never under a lock', () => {
    const r = readChildRecovery(makeRecovery());
    expect(showRecoveryChip(r, false)).toBe(true);
    expect(showRecoveryChip(r, true)).toBe(false);
    expect(showRecoveryChip(null, false)).toBe(false);
  });

  it('is hidden once everything is settled', () => {
    const r = readChildRecovery(
      makeRecovery({
        lesson: { available: false, in_progress: false, passed: true, attempts: 1, max_attempts: 3, next_allowed_at: null },
        task: { status: 'passed', kind: 'clean_within_hour' },
        medicine: { status: 'failed', given: 2, total: 6, open_dose: null, next_dose: null },
      }),
    );
    expect(showRecoveryChip(r, false)).toBe(false);
    expect(recoveryActionDue(r)).toBe(false);
  });

  it('dot for an open dose', () => {
    expect(recoveryActionDue(readChildRecovery(makeRecovery()))).toBe(true);
  });
});

describe('tablet', () => {
  it('a bare tablet is spat out below the chance, swallowed above', () => {
    expect(tabletSwallowed('bare', () => BARE_TABLET_SPIT_CHANCE - 0.01)).toBe(false);
    expect(tabletSwallowed('bare', () => BARE_TABLET_SPIT_CHANCE)).toBe(true);
  });

  it('hidden in a treat it always goes down', () => {
    expect(tabletSwallowed('treat', () => 0)).toBe(true);
  });
});

describe('medicine game rules', () => {
  it('the dropper comes from above only when it is higher than it is to the side', () => {
    const { x, y } = HEAD_TARGETS.eye;
    expect(eyeApproach({ x, y: y - 50 })).toBe('above');
    expect(eyeApproach({ x: x - 50, y })).toBe('front');
    expect(eyeApproach({ x, y: y + 50 })).toBe('front');
  });

  it('a small stage fits the whole drawing, centred', () => {
    expect(stageFit(160, 300)).toEqual({ scale: 0.5, left: 0, top: 75 });
    expect(stageFit(0, 0)).toEqual({ scale: 1, left: 0, top: 0 });
  });

  it('names the part of the body under the finger', () => {
    expect(zoneAt(BODY_ZONES.shoulders)).toBe('shoulders');
    expect(zoneAt(BODY_ZONES.tail)).toBe('tail');
    expect(zoneAt({ x: 160, y: 290 })).toBeNull();
  });
});

it('reads a lesson attempt and result', () => {
  expect(readLessonAttempt({ attempt: 1, max_attempts: 3, questions: [{ question: 'Q?', options: ['a', 'b', 'c'] }] })?.questions).toHaveLength(1);
  expect(readLessonAttempt({ questions: [] })).toBeNull();
  expect(readLessonResult({ passed: true, correct: 5, total: 5, points: 3, attempts_left: 2, questions: [{ correct: true, correct_index: 1, explanation: 'x' }] })?.questions[0]).toEqual({
    correct: true,
    correct_index: 1,
    explanation: 'x',
  });
});
