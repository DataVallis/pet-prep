/**
 * Schedules the local meal reminders (M3-03) with expo-notifications — the module has been
 * in every store build since M3-02, so this ships over the air (no new native module).
 *
 * - Never asks for the permission (only the push pre-prompt does); without it nothing is
 *   scheduled and earlier reminders are cancelled.
 * - Our reminders carry the identifier prefix `petprep-meal-` — only those are ever
 *   cancelled; the server pushes are untouched.
 * - Runs are serialized and skipped when the plan (ids, times, texts) did not change, so
 *   the 10 s HUD poll does not touch the OS scheduler.
 * - Logout and a parent session cancel them (`cancelMealReminders`).
 */

import * as Notifications from 'expo-notifications';
import { Platform } from 'react-native';

import { t } from '@/i18n';
import { clockText } from '@/modules/time/clock';
import { PUSH_CHANNELS } from '@/modules/push/pushConfig';
import { isPushAllowed } from '@/modules/push/pushRegistration';
import { MEAL_REMINDER_PREFIX, type PlannedMealReminder } from '@/modules/reminders/mealReminders';

export interface MealReminderContent {
  title: string;
  body: string;
}

/** Title = the pet's name (set by a parent) or »PetPrep« — as the server's pushes; never a child's name. */
export function mealReminderContent(reminder: PlannedMealReminder, petName: string | null): MealReminderContent {
  return {
    title: petName ?? 'PetPrep',
    body: t('push:push.mealReminder.body', { end: clockText(reminder.windowEnd) }),
  };
}

let lastSignature: string | null = null;
let chain: Promise<void> = Promise.resolve();

function supported(): boolean {
  return Platform.OS === 'ios' || Platform.OS === 'android';
}

function enqueue(job: () => Promise<void>): Promise<void> {
  chain = chain.then(job).catch(() => undefined);
  return chain;
}

async function cancelOurs(): Promise<void> {
  const scheduled = await Notifications.getAllScheduledNotificationsAsync();
  await Promise.all(
    scheduled
      .filter((n) => n.identifier.startsWith(MEAL_REMINDER_PREFIX))
      .map((n) => Notifications.cancelScheduledNotificationAsync(n.identifier)),
  );
}

/**
 * Make the OS schedule equal `reminders` (server-clock instants; `clockSkewMs` = server −
 * device). Never throws.
 */
export function syncMealReminders(
  reminders: readonly PlannedMealReminder[],
  petName: string | null,
  clockSkewMs: number,
): Promise<void> {
  if (!supported()) return Promise.resolve();
  const items = reminders.map((r) => ({ r, content: mealReminderContent(r, petName), at: r.fireAtMs - clockSkewMs }));
  // Skew moves every poll by a few ms — compare whole minutes.
  const signature = JSON.stringify(items.map((i) => [i.r.id, Math.round(i.at / 60_000), i.content.title, i.content.body]));
  return enqueue(async () => {
    const permissions = await Notifications.getPermissionsAsync();
    if (!isPushAllowed(permissions)) {
      if (lastSignature !== null) await cancelOurs();
      lastSignature = null;
      return;
    }
    if (signature === lastSignature) return;
    await cancelOurs();
    for (const { r, content, at } of items) {
      await Notifications.scheduleNotificationAsync({
        identifier: r.id,
        content: { title: content.title, body: content.body, data: { type: 'meal_reminder', pet_id: r.petId }, sound: false },
        trigger: { type: Notifications.SchedulableTriggerInputTypes.DATE, date: at, channelId: PUSH_CHANNELS.default },
      });
    }
    lastSignature = signature;
  });
}

/** Cancel every meal reminder of this app (logout, a parent session). Never throws. */
export function cancelMealReminders(): Promise<void> {
  if (!supported()) return Promise.resolve();
  return enqueue(async () => {
    lastSignature = null;
    await cancelOurs();
  });
}

/** Test hook. */
export function resetMealRemindersForTests(): void {
  lastSignature = null;
  chain = Promise.resolve();
}
