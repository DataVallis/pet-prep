/**
 * M3-03: keep the local meal reminders in step with the child HUD state. Mounted once in
 * `ChildHudScreen`; every new state (poll, broadcast, action answer) re-plans, the scheduler
 * skips unchanged plans. A language switch re-plans (texts).
 */

import { useEffect } from 'react';
import { useTranslation } from 'react-i18next';

import type { ChildPetView } from '@/modules/childPet/childPetView';
import { planMealReminders } from '@/modules/reminders/mealReminders';
import { syncMealReminders } from '@/modules/reminders/mealReminderScheduler';
import { useTimeFormat } from '@/modules/time/clock';

export function useMealReminders(view: ChildPetView | undefined): void {
  const { i18n } = useTranslation();
  const language = i18n.language;
  const timeFormat = useTimeFormat();
  useEffect(() => {
    if (!view) return;
    const plan = planMealReminders(view, Date.now() + view.clockSkewMs);
    void syncMealReminders(plan, view.pet.name, view.clockSkewMs);
  }, [view, language, timeFormat]);
}
