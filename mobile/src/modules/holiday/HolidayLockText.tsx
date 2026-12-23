/**
 * M6-N03 — the hard-stop lock while the pet is on holiday: »who looks after it, until when«
 * instead of »talk to your parents«. Any other hard stop (or no answer) keeps the usual texts.
 */

import { useContext, type ReactNode } from 'react';
import { QueryClientContext } from '@tanstack/react-query';

import { useChildHoliday } from '@/hooks/queries/useHoliday';
import { t } from '@/i18n';
import { formatDay } from '@/modules/realPet/realPet';

interface LockTexts {
  title: string;
  body: string;
}

interface HolidayLockTextProps {
  /** Only a hard stop can be a holiday. */
  enabled: boolean;
  usual: LockTexts;
  children: (texts: LockTexts) => ReactNode;
}

export function HolidayLockText(props: HolidayLockTextProps) {
  // The lock screen also renders without a query client (tests, a restored session).
  const client = useContext(QueryClientContext);
  return client === undefined || !props.enabled ? props.children(props.usual) : <WithHoliday {...props} />;
}

function WithHoliday({ usual, children }: HolidayLockTextProps) {
  const holiday = useChildHoliday(true, true).data ?? null;
  if (holiday?.status !== 'active') return children(usual);
  const until = formatDay(holiday.ends_on);
  return children({
    title: t('extras:holiday.lock.title'),
    body:
      holiday.prepared && holiday.sitter !== null
        ? t('extras:holiday.lock.bodyPrepared', { sitter: t(`extras:holiday.sitters.${holiday.sitter}`), date: until })
        : t('extras:holiday.lock.body', { date: until }),
  });
}
