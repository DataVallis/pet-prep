/**
 * Local meal reminders (M3-03, ROADMAP »Lokalni opomniki po urniku — delujejo offline«).
 *
 * The child's phone schedules its own notification for the start of every meal window the
 * CHILD has to give — today's remaining ones and tomorrow's — so the reminder comes even
 * when the phone has no internet at that moment (the server pushes need a connection and
 * only react to low metrics; they never announce a window). Rules (*Claude, David lahko
 * spremeni* — PRODUCT_SPEC §6 »Lokalni opomniki«):
 *
 *  - one reminder per child meal window, at its start; never in quiet hours (the pet's own,
 *    else the family's; school only on its weekdays): a window that starts in quiet hours
 *    reminds at their end while the window is still open, and a window entirely in quiet
 *    hours (the parent feeds it) gets none;
 *  - today: the server's `feed_windows` decide (`parent_covered`, `fed`); a window already
 *    fed (also optimistically) or already started gets none — the HUD shows it;
 *  - tomorrow: today's windows, judged by the stored quiet hours for tomorrow's weekday
 *    (re-planned with tomorrow's real windows the next time the app has the state);
 *  - none while the pet is locked (game over, inactive, paused, waiting for payment or the
 *    contract), unborn, or — for an ill pet — before the vet visit ends;
 *  - no names of the child ever; the title is the pet's name or »PetPrep« (as the server's
 *    pushes); data `{type: 'meal_reminder', pet_id}` — a tap opens the HUD like a push.
 *
 * Pure: `planMealReminders` (tested in `__tests__/mealReminders.test.ts`). Scheduling with
 * expo-notifications (already in the binary since M3-02 — no new native module) lives in
 * `mealReminderScheduler.ts`.
 */

import { buildMealWindows } from '@/modules/childPet/mealWindows';
import type { ChildPetView } from '@/modules/childPet/childPetView';
import { isoOffsetMinutes, localParts, zoneOffsetMinutes } from '@/modules/childPet/familyTime';
import { DEFAULT_QUIET_TIMES, effectiveSchoolDays, type QuietTimes } from '@/modules/quietHours/quietHours';

/** Identifier prefix of every meal reminder this app schedules (cancel / replace by it). */
export const MEAL_REMINDER_PREFIX = 'petprep-meal-';

/** Do not schedule a reminder that would fire sooner than this (it would be stale at once). */
const MIN_LEAD_MS = 60_000;

export interface PlannedMealReminder {
  /** `petprep-meal-<pet>-<date>-<HHMM>` — stable per window. */
  id: string;
  petId: number;
  /** Instant (server clock, ms) the reminder fires. */
  fireAtMs: number;
  /** Pet-local window, "HH:MM". */
  windowStart: string;
  windowEnd: string;
}

function minutesOf(hhmm: string): number | null {
  const match = /^(\d{2}):(\d{2})$/.exec(hhmm);
  if (!match) return null;
  const minutes = Number(match[1]) * 60 + Number(match[2]);
  return minutes >= 0 && minutes < 24 * 60 ? minutes : null;
}

function inRange(minute: number, start: string | null, end: string | null): boolean {
  if (start === null || end === null) return false;
  const s = minutesOf(start);
  const e = minutesOf(end);
  if (s === null || e === null || s === e) return false;
  return s < e ? minute >= s && minute < e : minute >= s || minute < e;
}

/** ISO weekday (1 = Monday … 7 = Sunday) of a `YYYY-MM-DD` date. */
export function isoWeekday(date: string): number {
  const [y, m, d] = date.split('-').map(Number);
  const day = new Date(Date.UTC(y, m - 1, d)).getUTCDay();
  return day === 0 ? 7 : day;
}

/**
 * Is minute-of-day `minute` on `date` inside quiet hours? Bedtime applies every day (also
 * across midnight); the school window only on its weekdays. Switched off → never.
 */
export function isQuietMinute(quiet: QuietTimes, date: string, minute: number): boolean {
  if (!quiet.is_active) return false;
  if (inRange(minute, quiet.bedtime_start, quiet.bedtime_end)) return true;
  return effectiveSchoolDays(quiet).includes(isoWeekday(date)) && inRange(minute, quiet.school_start, quiet.school_end);
}

/** The next calendar date after `YYYY-MM-DD`. */
export function nextDate(date: string): string {
  const [y, m, d] = date.split('-').map(Number);
  const next = new Date(Date.UTC(y, m - 1, d + 1));
  return `${next.getUTCFullYear()}-${String(next.getUTCMonth() + 1).padStart(2, '0')}-${String(next.getUTCDate()).padStart(2, '0')}`;
}

/**
 * Instant (ms) of wall clock `date` + `minute` in `timeZone`; without Intl support for the
 * zone, the offset written in `referenceIso` (the server's pet-local `server_time`).
 */
export function wallClockMs(date: string, minute: number, timeZone: string, referenceIso: string | null): number | null {
  const [y, m, d] = date.split('-').map(Number);
  if (![y, m, d].every(Number.isFinite)) return null;
  const wall = Date.UTC(y, m - 1, d, Math.floor(minute / 60), minute % 60);
  const fallback = isoOffsetMinutes(referenceIso);
  const offsetAt = (ms: number): number | null => zoneOffsetMinutes(ms, timeZone) ?? fallback;
  const first = offsetAt(wall);
  if (first === null) return null;
  const guess = wall - first * 60_000;
  // The offset at the real instant can differ (a DST switch between the two guesses).
  const second = offsetAt(guess);
  return second === null || second === first ? guess : wall - second * 60_000;
}

/** First minute of [start, end) that is not in quiet hours; null when the whole window is quiet. */
function firstAwakeMinute(quiet: QuietTimes, date: string, start: string, end: string): number | null {
  const s = minutesOf(start);
  const e = minutesOf(end);
  if (s === null || e === null || e <= s) return null;
  for (let minute = s; minute < e; minute += 1) {
    if (!isQuietMinute(quiet, date, minute)) return minute;
  }
  return null;
}

/** Locks that stop every reminder (an ill pet only until the vet visit ends). */
function remindersAllowedFrom(view: ChildPetView): number | null {
  if (view.pet.born_at === null || view.pet.is_game_over || !view.pet.is_active || view.pet.awaiting_contract) return null;
  // M6-C08: the parent chose »real pet« / »enough for now« — the pet waits without reminders.
  if (view.story.remindersOff) return null;
  if (!view.lock.is_locked) return 0;
  if (view.lock.reason === 'ill' && view.lock.until !== null) {
    const until = Date.parse(view.lock.until);
    return Number.isNaN(until) ? null : until;
  }
  return null;
}

/**
 * The reminders to have scheduled now for this child's pet (oldest first). `nowMs` is the
 * server clock (device clock + `clockSkewMs`).
 */
export function planMealReminders(view: ChildPetView, nowMs: number): PlannedMealReminder[] {
  const allowedFrom = remindersAllowedFrom(view);
  if (allowedFrom === null) return [];
  const tz = view.timezone;
  const today = localParts(view.server_time, tz)?.date;
  if (!today || view.feeding.today.length === 0) return [];
  const quiet = view.quiet_hours ?? DEFAULT_QUIET_TIMES;
  const earliest = Math.max(nowMs + MIN_LEAD_MS, allowedFrom);
  const tomorrow = nextDate(today);

  const todayItems = buildMealWindows(view);
  const candidates: { date: string; start: string; end: string }[] = [];
  view.feeding.today.forEach((w, i) => {
    const item = todayItems[i];
    if (w.parent_covered || item?.done) return;
    candidates.push({ date: today, start: w.start, end: w.end });
  });
  for (const w of view.feeding.today) candidates.push({ date: tomorrow, start: w.start, end: w.end });

  const planned: PlannedMealReminder[] = [];
  for (const c of candidates) {
    const minute = firstAwakeMinute(quiet, c.date, c.start, c.end);
    if (minute === null) continue;
    const fireAtMs = wallClockMs(c.date, minute, tz, view.server_time);
    // A window already open (or past) gets no reminder — the HUD shows it.
    const startMs = wallClockMs(c.date, minutesOf(c.start) ?? minute, tz, view.server_time);
    if (fireAtMs === null || startMs === null || startMs <= nowMs || fireAtMs < earliest) continue;
    planned.push({
      id: `${MEAL_REMINDER_PREFIX}${view.pet.id}-${c.date}-${c.start.replace(':', '')}`,
      petId: view.pet.id,
      fireAtMs,
      windowStart: c.start,
      windowEnd: c.end,
    });
  }
  return planned.sort((a, b) => a.fireAtMs - b.fireAtMs);
}
