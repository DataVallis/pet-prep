/** M6-C05 — the child's calm HUD card »time for the vet« (opens the visit). Only while it is due. */

import { Pressable, StyleSheet } from 'react-native';
import { Stethoscope } from 'lucide-react-native';

import { Text } from '@/components/ui/Text';
import { t } from '@/i18n';
import { vetText, type VetCheckup } from '@/modules/vetCheckup/vetCheckup';
import { MIN_TOUCH, alpha, palette } from '@/theme';

export function showVetCheckupNote(checkup: VetCheckup | null): checkup is VetCheckup {
  return checkup !== null && checkup.status === 'due';
}

export default function VetCheckupNote({ onOpen, chapter = 2 }: { onOpen: () => void; chapter?: number }) {
  return (
    <Pressable
      testID="hud-vet-checkup"
      accessibilityRole="button"
      accessibilityHint={t('extras:vet.openHint')}
      onPress={onOpen}
      style={({ pressed }) => [styles.box, pressed && styles.pressed]}
    >
      <Stethoscope color={palette.mint} size={16} />
      <Text style={styles.text}>{t(vetText({ chapter }, 'card'))}</Text>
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
