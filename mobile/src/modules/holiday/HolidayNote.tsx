/**
 * M6-N03 — the child's calm HUD card: »prepare the care« before the holiday (opens the overlay),
 * »back home« after it (closed with a tap).
 */

import { Pressable, StyleSheet } from 'react-native';
import { Luggage } from 'lucide-react-native';

import { Text } from '@/components/ui/Text';
import { t } from '@/i18n';
import type { ChildHoliday } from '@/modules/holiday/holiday';
import { formatDay } from '@/modules/realPet/realPet';
import { MIN_TOUCH, alpha, palette } from '@/theme';

export function showHolidayNote(holiday: ChildHoliday | null): holiday is ChildHoliday {
  return holiday !== null && ((holiday.status === 'planned' && !holiday.prepared) || holiday.status === 'finished');
}

export default function HolidayNote({ holiday, onOpen, onClose }: { holiday: ChildHoliday; onOpen: () => void; onClose: () => void }) {
  const back = holiday.status === 'finished';
  return (
    <Pressable
      testID={back ? 'hud-holiday-back' : 'hud-holiday-prepare'}
      accessibilityRole="button"
      accessibilityHint={t(back ? 'extras:holiday.child.closeHint' : 'extras:holiday.child.openHint')}
      onPress={back ? onClose : onOpen}
      style={({ pressed }) => [styles.box, pressed && styles.pressed]}
    >
      <Luggage color={palette.mint} size={16} />
      <Text style={styles.text}>
        {back
          ? t(holiday.prepared ? 'extras:holiday.child.backPrepared' : 'extras:holiday.child.back')
          : t('extras:holiday.child.card', { date: formatDay(holiday.starts_on) })}
      </Text>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  box: {
    maxWidth: '100%',
    minHeight: MIN_TOUCH,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 14,
    backgroundColor: alpha(palette.graphite, 0.85),
    borderWidth: 1,
    borderColor: alpha(palette.mint, 0.3),
  },
  text: { flexShrink: 1, color: palette.n200, fontSize: 13, lineHeight: 18, fontWeight: '600' },
  pressed: { opacity: 0.6 },
});
