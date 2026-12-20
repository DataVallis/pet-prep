/**
 * M6-C03 (CHAPTERS_SPEC §2a) — the child's calm HUD top-stack card »Tvoj kuža je pripravljen na
 * novo dogodivščino … Želiš staršem povedati?« with »Pošlji željo« / »Ne zdaj«. No price, no
 * pressure, no countdown, never »the dog is sad«. After sending, one thank-you line with × (this
 * session only); the server keeps the card hidden while the parents decide.
 */

import { useState } from 'react';
import { ActivityIndicator, Pressable, StyleSheet, View } from 'react-native';
import { Sparkles, X } from 'lucide-react-native';

import { Text } from '@/components/ui/Text';
import { t } from '@/i18n';
import { useChildChapterWishAnswer } from '@/hooks/queries/useChildChapterWish';
import { alpha, palette } from '@/theme';

export interface ChapterWishNoteProps {
  weeks: number;
  /** M6-C07: the wished chapter (3 → »Starost« text; anything else = »Najstnik«). */
  chapter?: number | null;
  /** The thank-you line was closed (the HUD drops the card). */
  onClosed: () => void;
}

export default function ChapterWishNote({ weeks, chapter = null, onClosed }: ChapterWishNoteProps) {
  const answer = useChildChapterWishAnswer();
  const [sent, setSent] = useState(false);
  const [failed, setFailed] = useState(false);

  const act = (action: 'send' | 'dismiss') => {
    setFailed(false);
    answer.mutate(action, {
      onSuccess: () => {
        if (action === 'send') setSent(true);
        else onClosed();
      },
      onError: () => setFailed(true),
    });
  };

  if (sent) {
    return (
      <View style={styles.box} testID="hud-chapter-wish-sent">
        <Sparkles color={palette.mint} size={14} />
        <Text style={styles.text} accessibilityLiveRegion="polite">
          {t('certificate:chapters.child.sent')}
        </Text>
        <Pressable
          testID="hud-chapter-wish-close"
          accessibilityRole="button"
          accessibilityLabel={t('certificate:chapters.child.close')}
          onPress={onClosed}
          hitSlop={12}
          style={({ pressed }) => [styles.close, pressed && styles.pressed]}
        >
          <X color={palette.n300} size={14} />
        </Pressable>
      </View>
    );
  }

  const busy = answer.isPending;
  return (
    <View style={[styles.box, styles.column]} testID="hud-chapter-wish">
      <View style={styles.row}>
        <Sparkles color={palette.mint} size={14} />
        <Text style={styles.text}>{t(chapter === 3 ? 'certificate:chapters.child.ask3' : 'certificate:chapters.child.ask', { weeks })}</Text>
      </View>
      <View style={styles.buttons}>
        <Pressable
          testID="hud-chapter-wish-send"
          accessibilityRole="button"
          accessibilityState={{ disabled: busy, busy }}
          disabled={busy}
          onPress={() => act('send')}
          style={({ pressed }) => [styles.primary, pressed && styles.pressed]}
        >
          {busy ? <ActivityIndicator color={palette.graphite} size="small" /> : <Text style={styles.primaryText}>{t('certificate:chapters.child.send')}</Text>}
        </Pressable>
        <Pressable
          testID="hud-chapter-wish-not-now"
          accessibilityRole="button"
          disabled={busy}
          onPress={() => act('dismiss')}
          hitSlop={8}
          style={({ pressed }) => [styles.secondary, pressed && styles.pressed]}
        >
          <Text style={styles.secondaryText}>{t('certificate:chapters.child.notNow')}</Text>
        </Pressable>
      </View>
      {failed && (
        <Text style={styles.error} accessibilityRole="alert" testID="hud-chapter-wish-error">
          {t('certificate:chapters.child.error')}
        </Text>
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  box: {
    maxWidth: '100%',
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 6,
    paddingLeft: 12,
    paddingRight: 8,
    paddingVertical: 8,
    borderRadius: 14,
    backgroundColor: alpha(palette.graphite, 0.85),
    borderWidth: 1,
    borderColor: alpha(palette.mint, 0.3),
  },
  column: { flexDirection: 'column', alignItems: 'stretch', paddingRight: 12 },
  row: { flexDirection: 'row', alignItems: 'flex-start', gap: 6 },
  text: { flexShrink: 1, color: palette.n200, fontSize: 12, lineHeight: 17 },
  buttons: { flexDirection: 'row', alignItems: 'center', gap: 12, marginTop: 8 },
  primary: {
    minHeight: 36,
    paddingHorizontal: 14,
    borderRadius: 18,
    backgroundColor: palette.mint,
    alignItems: 'center',
    justifyContent: 'center',
  },
  primaryText: { color: palette.graphite, fontSize: 13, fontWeight: '700' },
  secondary: { minHeight: 36, justifyContent: 'center' },
  secondaryText: { color: palette.n200, fontSize: 13, fontWeight: '600' },
  error: { color: palette.n200, fontSize: 12, lineHeight: 17, marginTop: 6 },
  close: { padding: 2 },
  pressed: { opacity: 0.6 },
});
