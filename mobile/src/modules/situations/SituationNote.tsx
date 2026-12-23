/** M6-N02 — the calm HUD top-stack card »Kaj narediš?«: a tap opens the situation. */

import { Pressable, StyleSheet } from 'react-native';
import { CircleHelp } from 'lucide-react-native';

import { Text } from '@/components/ui/Text';
import { t } from '@/i18n';
import { MIN_TOUCH, alpha, palette } from '@/theme';

export default function SituationNote({ onOpen }: { onOpen: () => void }) {
  return (
    <Pressable
      testID="hud-situation"
      accessibilityRole="button"
      accessibilityHint={t('extras:situation.openHint')}
      onPress={onOpen}
      style={({ pressed }) => [styles.box, pressed && styles.pressed]}
    >
      <CircleHelp color={palette.mint} size={16} />
      <Text style={styles.text}>{t('extras:situation.card')}</Text>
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
