/**
 * M3-03 local meal reminders — the plan (pure) and the scheduler (expo-notifications mock).
 * Fixture: Ljubljana, Sunday 2026-10-04 12:00 (+02:00); windows 7–9, 11–13 (parent feeds),
 * 15–17, 19–21; sleep 21:00–07:00, no school.
 */
import * as Notifications from 'expo-notifications';

import type { ChildPetView } from '@/modules/childPet/childPetView';
import { normalizeChildState } from '@/modules/childPet/childPetView';
import { isQuietMinute, isoWeekday, nextDate, planMealReminders, wallClockMs } from '@/modules/reminders/mealReminders';
import { cancelMealReminders, mealReminderContent, resetMealRemindersForTests, syncMealReminders } from '@/modules/reminders/mealReminderScheduler';
import { makeLiveChildState } from '@/test-utils/fixtures';
import { DEFAULT_QUIET_TIMES, type QuietTimes } from '@/modules/quietHours/quietHours';
import { applyTimeFormat } from '@/modules/time/clock';

type Overrides = Parameters<typeof makeLiveChildState>[0];
const NOW = Date.parse('2026-10-04T12:00:00+02:00');
const view = (o: Overrides = {}, patch: Partial<ChildPetView> = {}): ChildPetView => ({ ...normalizeChildState(makeLiveChildState(o)), ...patch });
const at = (iso: string) => Date.parse(iso);
const fireTimes = (v: ChildPetView, now = NOW) => planMealReminders(v, now).map((r) => new Date(r.fireAtMs).toISOString());

const scheduled = (jest.requireMock('expo-notifications') as { scheduledForTests: Map<string, { identifier: string; trigger: { date: number }; content: { title: string; body: string; data: unknown } }> }).scheduledForTests;

describe('quiet-hours helpers', () => {
  it('weekday, next date and wall clock (DST included)', () => {
    expect(isoWeekday('2026-10-04')).toBe(7);
    expect(isoWeekday('2026-10-05')).toBe(1);
    expect(nextDate('2026-12-31')).toBe('2027-01-01');
    expect(wallClockMs('2026-10-04', 15 * 60, 'Europe/Ljubljana', null)).toBe(at('2026-10-04T15:00:00+02:00'));
    // 25 Oct 2026: the clocks go back — 07:00 is already winter time.
    expect(wallClockMs('2026-10-25', 7 * 60, 'Europe/Ljubljana', null)).toBe(at('2026-10-25T07:00:00+01:00'));
  });

  it('bedtime every day (across midnight), school only on its days, off = never', () => {
    const quiet: QuietTimes = { ...DEFAULT_QUIET_TIMES, school_start: '08:00', school_end: '13:00', school_days: [1, 2, 3, 4, 5] };
    expect(isQuietMinute(quiet, '2026-10-05', 6 * 60 + 59)).toBe(true);
    expect(isQuietMinute(quiet, '2026-10-05', 7 * 60)).toBe(false);
    expect(isQuietMinute(quiet, '2026-10-05', 11 * 60)).toBe(true); // Monday school
    expect(isQuietMinute(quiet, '2026-10-04', 11 * 60)).toBe(false); // Sunday
    expect(isQuietMinute(quiet, '2026-10-05', 21 * 60)).toBe(true);
    expect(isQuietMinute({ ...quiet, is_active: false }, '2026-10-05', 22 * 60)).toBe(false);
  });
});

describe('planMealReminders', () => {
  it("today's open child windows and all of tomorrow's outside quiet hours", () => {
    expect(fireTimes(view())).toEqual([
      '2026-10-04T13:00:00.000Z', // 15:00 today
      '2026-10-04T17:00:00.000Z', // 19:00 today
      '2026-10-05T05:00:00.000Z', // 07:00 tomorrow
      '2026-10-05T09:00:00.000Z', // 11:00 tomorrow (no school set)
      '2026-10-05T13:00:00.000Z',
      '2026-10-05T17:00:00.000Z',
    ]);
    const first = planMealReminders(view(), NOW)[0];
    expect(first).toMatchObject({ id: `petprep-meal-${view().pet.id}-2026-10-04-1500`, windowStart: '15:00', windowEnd: '17:00' });
  });

  it('skips a window already fed today, and the current (already open) one', () => {
    const v = view();
    const fed = { ...v, feeding: { ...v.feeding, today: v.feeding.today.map((w) => (w.start === '15:00' ? { ...w, fed: true } : w)) } };
    expect(fireTimes(fed)).not.toContain('2026-10-04T13:00:00.000Z');
    expect(fireTimes(v, at('2026-10-04T15:30:00+02:00'))).not.toContain('2026-10-04T13:00:00.000Z');
  });

  it('school on tomorrow (Monday) silences the 11–13 window; a window starting in quiet hours reminds at their end', () => {
    const v = view({}, { quiet_hours: { ...DEFAULT_QUIET_TIMES, bedtime_end: '07:30', school_start: '08:00', school_end: '14:00', school_days: [1, 2, 3, 4, 5] } });
    const times = fireTimes(v);
    expect(times).toContain('2026-10-05T05:30:00.000Z'); // 07:30, the end of the night
    expect(times).not.toContain('2026-10-05T09:00:00.000Z');
  });

  it('nothing for a locked, game-over, inactive or unborn pet; an ill pet only after the vet visit', () => {
    expect(planMealReminders(view({ lock: { is_locked: true, reason: 'hard_stopped' } }), NOW)).toEqual([]);
    expect(planMealReminders(view({ pet: { is_game_over: true } }), NOW)).toEqual([]);
    expect(planMealReminders(view({ pet: { is_active: false } }), NOW)).toEqual([]);
    expect(planMealReminders(view({ pet: { born_at: null } }), NOW)).toEqual([]);
    const ill = view({ lock: { is_locked: true, reason: 'ill', until: '2026-10-04T18:00:00+02:00' } });
    expect(fireTimes(ill)[0]).toBe('2026-10-04T17:00:00.000Z');
  });
});

describe('syncMealReminders', () => {
  beforeEach(() => {
    resetMealRemindersForTests();
    scheduled.clear();
    applyTimeFormat('24h');
  });

  it('never asks for permission; without it nothing is scheduled', async () => {
    await syncMealReminders(planMealReminders(view(), NOW), null, 0);
    expect(Notifications.requestPermissionsAsync).not.toHaveBeenCalled();
    expect(scheduled.size).toBe(0);
  });

  it('schedules each reminder once with the pet name (or PetPrep) and no child name; cancel removes only ours', async () => {
    jest.mocked(Notifications.getPermissionsAsync).mockResolvedValue({ status: 'granted', granted: true, canAskAgain: true, expires: 'never' } as never);
    scheduled.set('server-thing', { identifier: 'server-thing', trigger: { date: 0 }, content: { title: '', body: '', data: null } });
    const plan = planMealReminders(view(), NOW);
    await syncMealReminders(plan, 'Suki', 0);
    const first = scheduled.get(`petprep-meal-${view().pet.id}-2026-10-04-1500`);
    expect(first?.trigger.date).toBe(at('2026-10-04T15:00:00+02:00'));
    expect(first?.content).toMatchObject({ title: 'Suki', data: { type: 'meal_reminder', pet_id: view().pet.id } });
    expect(first?.content.body).toContain('17:00');
    expect(scheduled.size).toBe(7);

    // Same plan (the next poll) → the OS is not touched again.
    jest.mocked(Notifications.scheduleNotificationAsync).mockClear();
    await syncMealReminders(plan, 'Suki', 0);
    expect(Notifications.scheduleNotificationAsync).not.toHaveBeenCalled();

    expect(mealReminderContent(plan[0], null).title).toBe('PetPrep');

    await cancelMealReminders();
    expect([...scheduled.keys()]).toEqual(['server-thing']);
  });
});
