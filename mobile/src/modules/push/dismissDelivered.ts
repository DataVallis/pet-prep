/**
 * Clear delivered pushes that are no longer true (M6-V04, David 2026-12-22): once the medicine
 * is given, »Čas je za zdravilo« must not stay on the lock screen. Best effort, never throws.
 */

import * as Notifications from 'expo-notifications';

import { parsePushData, type PushType } from '@/modules/push/pushData';

export async function dismissDeliveredPushes(type: PushType, petId: number): Promise<void> {
  try {
    for (const n of await Notifications.getPresentedNotificationsAsync()) {
      const push = parsePushData(n.request.content.data);
      if (push?.type === type && push.petId === petId) await Notifications.dismissNotificationAsync(n.request.identifier);
    }
  } catch {
    // No native module / permission: the notification simply stays.
  }
}
