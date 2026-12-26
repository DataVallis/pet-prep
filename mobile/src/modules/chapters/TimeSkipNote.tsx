/**
 * M6-C07d (CHAPTERS_SPEC §4.1) — the child's moment at the start of chapter 3 »Starost«: a calm
 * HUD top-stack card »Minilo je nekaj let …« (the dog is older now; shorter walks, a soft bed,
 * more calm; still your best friend) with »Razumem«. Once per pet + chapter-3 start on this phone,
 * only during the first week (server `time_skip`). No clip of its own — the pet's current media
 * (its senior picture once ready) is on screen behind it.
 */

import { useEffect, useState } from 'react';
import { Pressable, StyleSheet, View } from 'react-native';
import { Hourglass } from 'lucide-react-native';

import { Text } from '@/components/ui/Text';
import { t } from '@/i18n';
import { markTimeSkipSeen, timeSkipSeen } from '@/modules/chapters/chapterOfferPrefs';
import { alpha, palette } from '@/theme';

/** Shown while the server sends `time_skip` and this phone has not shown it for that start yet. */
export function useTimeSkip(petId: number | null, startedAt: string | null): { show: boolean; dismiss: () => void } {
  const [seen, setSeen] = useState<boolean | null>(null);
  useEffect(() => {
    let alive = true;
    setSeen(null);
    if (petId === null || startedAt === null) return;
    void timeSkipSeen(petId, startedAt).then((v) => alive && setSeen(v));
    return () => {
      alive = false;
    };
  }, [petId, startedAt]);

  return {
    show: petId !== null && startedAt !== null && seen === false,
    dismiss: () => {
      setSeen(true);
      if (petId !== null && startedAt !== null) void markTimeSkipSeen(petId, startedAt);
    },
  };
}

export default function TimeSkipNote({ onDismiss }: { onDismiss: () => void }) {
  return (
    <View style={styles.box} testID="hud-time-skip">
      <View style={styles.row}>
        <Hourglass color={palette.mint} size={16} />
        <Text style={styles.title} accessibilityRole="header">
          {t('certificate:child.timeSkip.title')}
        </Text>
      </View>
      <Text style={styles.text}>{t('certificate:child.timeSkip.body')}</Text>
      <Pressable
        testID="hud-time-skip-ok"
        accessibilityRole="button"
        onPress={onDismiss}
        style={({ pressed }) => [styles.primary, pressed && styles.pressed]}
      >
        <Text style={styles.primaryText}>{t('certificate:child.timeSkip.ok')}</Text>
      </Pressable>
    </View>
  );
}

const styles = StyleSheet.create({
  box: {
    maxWidth: '100%',
    gap: 6,
    paddingHorizontal: 12,
    paddingVertical: 10,
    borderRadius: 14,
    backgroundColor: alpha(palette.graphite, 0.85),
    borderWidth: 1,
    borderColor: alpha(palette.mint, 0.3),
  },
  row: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  title: { flexShrink: 1, color: palette.white, fontSize: 14, lineHeight: 19, fontWeight: '700' },
  text: { color: palette.n200, fontSize: 12, lineHeight: 17 },
  primary: {
    alignSelf: 'flex-start',
    minHeight: 36,
    paddingHorizontal: 14,
    marginTop: 2,
    borderRadius: 18,
    backgroundColor: palette.mint,
    alignItems: 'center',
    justifyContent: 'center',
  },
  primaryText: { color: palette.graphite, fontSize: 13, fontWeight: '700' },
  pressed: { opacity: 0.6 },
});
