/**
 * »Okrevanje« chip above the HUD dock (M6-V02): shown while a recovery after an illness has
 * something to do or follow (`showRecoveryChip`). Amber dot = a dose is due now or the lesson
 * can be taken now. Tapping opens `RecoveryOverlay`.
 */

import { Pressable, StyleSheet, View } from 'react-native';
import { HeartPulse } from 'lucide-react-native';

import { Text } from '@/components/ui/Text';
import { COMPACT_CHIP_HIT_SLOP, compactChipStyles } from '@/modules/hud/compactChip';
import { RECOVERY_STRINGS as R } from '@/modules/recovery/recovery';
import { MIN_TOUCH, alpha, palette } from '@/theme';

export function RecoveryChip({ due, onPress, compact = false }: { due: boolean; onPress: () => void; compact?: boolean }) {
  return (
    <Pressable
      testID="hud-recovery-chip"
      accessibilityRole="button"
      accessibilityLabel={due ? `${R.chipA11y} — ${R.doseNow}` : R.chipA11y}
      onPress={onPress}
      hitSlop={compact ? COMPACT_CHIP_HIT_SLOP : 6}
      style={({ pressed }) => [styles.chip, compact && compactChipStyles.chip, pressed && styles.pressed]}
    >
      <HeartPulse color={palette.mint} size={16} />
      {!compact && <Text style={styles.text}>{R.chip}</Text>}
      {due && <View style={[styles.badge, compact && compactChipStyles.corner]} testID="hud-recovery-chip-badge" />}
    </Pressable>
  );
}

const styles = StyleSheet.create({
  chip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    minHeight: MIN_TOUCH,
    paddingHorizontal: 14,
    borderRadius: 20,
    backgroundColor: alpha(palette.graphite, 0.85),
    borderWidth: 1,
    borderColor: alpha(palette.mint, 0.35),
  },
  text: { color: palette.white, fontSize: 14, fontWeight: '800' },
  badge: { width: 9, height: 9, borderRadius: 5, backgroundColor: palette.warnDark },
  pressed: { opacity: 0.75 },
});
