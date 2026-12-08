/** M6-T03: `plan.trial_ended` (present only when true) → the end-of-trial card. */
import { readPetPlan, trialEnded } from '@/modules/plan/plan';

const BASE = { type: 'challenge', status: 'payment_required', trial_ends_at: '2026-12-15T10:00:00+01:00', paid_at: null, payments_enforced: true };

describe('trialEnded', () => {
  it('is true only for an unpaid challenge whose server flag says the trial ended', () => {
    expect(trialEnded(readPetPlan({ ...BASE, trial_ended: true }))).toBe(true);
    expect(trialEnded(readPetPlan(BASE))).toBe(false);
    expect(trialEnded(readPetPlan({ ...BASE, status: 'paid', trial_ended: true }))).toBe(false);
    expect(trialEnded(readPetPlan({ ...BASE, type: 'free', status: null, trial_ended: true }))).toBe(false);
  });

  it('keeps an older plan byte for byte (no key without the flag)', () => {
    expect(readPetPlan(BASE)).not.toHaveProperty('trial_ended');
  });
});
