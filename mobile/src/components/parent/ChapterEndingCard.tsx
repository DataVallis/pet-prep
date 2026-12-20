/**
 * M6-C07 (CHAPTERS_SPEC §4.4, David 2026-12-05 O5): the parent picks how chapter 3 »Starost« ends —
 * »Mirna starost« (default: the dog stays old and calm, the chapter ends with a certificate, no
 * death) or »Slovo« (a gentle goodbye in the last week, never a surprise, nobody's fault).
 *
 * Shown in the child detail from chapter 2 on, but ONLY once the server says »Slovo« may be picked
 * (`ending.goodbye_available` — the admin switch after the vet + child psychologist review, §7).
 * Until then the app never mentions a goodbye and »Mirna starost« applies. »Slovo« can be picked
 * until week 5 of chapter 3; »Mirna starost« until the last day. Parent only, light theme.
 */

import { useState } from 'react';
import { Pressable, StyleSheet, View } from 'react-native';
import { Hourglass } from 'lucide-react-native';

import { Text } from '@/components/ui/Text';
import { Card, PARENT_COLORS as C } from '@/components/parent/ParentUi';
import { t } from '@/i18n';
import { useChapterEnding, useChapterSummary } from '@/hooks/queries/useChapters';
import { goodbyeStillPossible, showEndingChoice, type ChapterEnding } from '@/modules/chapters/chapters';
import { MIN_TOUCH, fonts, palette, radius, tightTracking } from '@/theme';

interface ChapterEndingCardProps {
  petId: number;
  testID?: string;
}

export default function ChapterEndingCard({ petId, testID = 'chapter-ending' }: ChapterEndingCardProps) {
  const summary = useChapterSummary(petId);
  const choose = useChapterEnding();
  const [failed, setFailed] = useState(false);

  const ending = summary.data?.ending ?? null;
  if (ending === null || !showEndingChoice(summary.data)) return null;

  const goodbyeOpen = goodbyeStillPossible(ending);
  const pick = (value: ChapterEnding) => {
    if (value === ending.choice || choose.isPending) return;
    setFailed(false);
    choose.mutate({ petId, ending: value }, { onError: () => setFailed(true) });
  };

  const option = (value: ChapterEnding, disabled: boolean) => {
    const selected = ending.choice === value;
    return (
      <Pressable
        key={value}
        style={({ pressed }) => [styles.option, selected && styles.optionSelected, disabled && styles.disabled, pressed && styles.pressed]}
        onPress={() => pick(value)}
        disabled={disabled || choose.isPending}
        accessibilityRole="radio"
        accessibilityState={{ checked: selected, disabled: disabled || choose.isPending }}
        testID={`${testID}-${value}`}
      >
        <View style={[styles.radio, selected && styles.radioSelected]} />
        <View style={styles.flex}>
          <Text style={styles.optionTitle}>{t(`certificate:chapters.ending.${value}.title`)}</Text>
          <Text style={styles.optionBody}>{t(`certificate:chapters.ending.${value}.body`)}</Text>
        </View>
      </Pressable>
    );
  };

  return (
    <Card testID={`${testID}-${petId}`}>
      <View style={styles.header}>
        <View style={styles.iconBadge}>
          <Hourglass color={C.text} size={20} />
        </View>
        <Text style={[styles.title, styles.flex]} accessibilityRole="header">
          {t('certificate:chapters.ending.title')}
        </Text>
      </View>
      <Text style={styles.body}>{t('certificate:chapters.ending.intro')}</Text>
      <View accessibilityRole="radiogroup">
        {option('calm', false)}
        {option('goodbye', !goodbyeOpen && ending.choice !== 'goodbye')}
      </View>
      <Text style={styles.muted}>
        {goodbyeOpen ? t('certificate:chapters.ending.until') : t('certificate:chapters.ending.tooLate')}
      </Text>
      {failed && (
        <Text style={[styles.muted, styles.error]} accessibilityRole="alert" testID={`${testID}-error`}>
          {t('certificate:chapters.ending.error')}
        </Text>
      )}
    </Card>
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  header: { flexDirection: 'row', alignItems: 'center', gap: 12, marginBottom: 10 },
  iconBadge: {
    width: 40,
    height: 40,
    borderRadius: radius.pill,
    backgroundColor: palette.mint,
    alignItems: 'center',
    justifyContent: 'center',
  },
  title: { fontFamily: fonts.displayBold, fontSize: 18, letterSpacing: tightTracking(18), color: C.text },
  body: { fontSize: 15, lineHeight: 21, color: C.text, marginBottom: 10 },
  muted: { fontSize: 13, lineHeight: 18, color: C.muted, marginTop: 4 },
  option: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 12,
    minHeight: MIN_TOUCH,
    borderRadius: radius.button,
    borderWidth: 1,
    borderColor: C.border,
    backgroundColor: C.card,
    padding: 12,
    marginBottom: 8,
  },
  optionSelected: { borderColor: C.accent, borderWidth: 2 },
  radio: { width: 20, height: 20, borderRadius: 10, borderWidth: 2, borderColor: C.border, marginTop: 2 },
  radioSelected: { borderColor: C.accent, backgroundColor: C.accent },
  optionTitle: { fontSize: 15, fontWeight: '700', color: C.text, marginBottom: 2 },
  optionBody: { fontSize: 13, lineHeight: 18, color: C.muted },
  error: { color: C.redText },
  disabled: { opacity: 0.5 },
  pressed: { opacity: 0.85 },
});
