/**
 * M6-N02 (PRODUCT_SPEC §14.2) — one surprise situation: the question, the options, then the
 * verdict with a short explanation. One answer, final; a wrong one is never shaming and costs
 * nothing. A right one shows a check mark. A wrong one shows what was picked and, when dangerous,
 * adds that in real life a grown-up is needed right away (on a right answer that line looked like a
 * correction, and the right option already says it).
 */

import { useState } from 'react';
import { Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { CircleCheck, CircleHelp } from 'lucide-react-native';

import { Text } from '@/components/ui/Text';
import { useAnswerSituation } from '@/hooks/queries/useChildSituation';
import { t } from '@/i18n';
import { Busy, CatOverlayFrame, PrimaryButton, styles as gameStyles } from '@/modules/catCare/CatGameParts';
import type { Situation } from '@/modules/situations/situations';
import { MIN_TOUCH, alpha, palette, radius } from '@/theme';

export interface SituationOverlayProps {
  situation: Situation;
  onClose: () => void;
}

export default function SituationOverlay({ situation, onClose }: SituationOverlayProps) {
  const answer = useAnswerSituation();
  const result = answer.data;
  const picked = answer.variables === undefined ? undefined : situation.options[answer.variables.option];

  return (
    <CatOverlayFrame title={t('extras:situation.title')} icon={<CircleHelp color={palette.mint} size={22} />} onClose={onClose} testID="situation">
      {answer.isPending ? (
        <Busy text={t('extras:situation.saving')} testID="situation-saving" />
      ) : answer.isError ? (
        <View style={gameStyles.centered} testID="situation-error">
          <Text style={gameStyles.bodyCenter}>{t('extras:situation.error')}</Text>
          <PrimaryButton label={t('extras:situation.done')} onPress={onClose} testID="situation-error-close" />
        </View>
      ) : result !== undefined ? (
        <ScrollView contentContainerStyle={gameStyles.content} testID={result.correct ? 'situation-right' : 'situation-wrong'}>
          <View style={styles.verdict}>
            {result.correct && <CircleCheck color={palette.mint} size={32} testID="situation-check" />}
            <Text style={[styles.question, styles.verdictText, result.correct && gameStyles.doneText]} accessibilityLiveRegion="polite">
              {t(result.correct ? 'extras:situation.right' : 'extras:situation.wrong')}
            </Text>
          </View>
          <Text style={gameStyles.body}>{situation.question}</Text>
          {!result.correct && picked !== undefined && (
            <Text style={gameStyles.body} testID="situation-your-answer">
              {t('extras:situation.yourAnswer', { answer: picked })}
            </Text>
          )}
          <Text style={[gameStyles.bodyStrong, gameStyles.doneText]} testID="situation-right-option">
            {situation.options[result.right_option] ?? ''}
          </Text>
          <Text style={gameStyles.body}>{result.explanation}</Text>
          {result.urgent && !result.correct && (
            <Text style={gameStyles.note} testID="situation-urgent">
              {t('extras:situation.urgent')}
            </Text>
          )}
          <PrimaryButton label={t('extras:situation.done')} onPress={onClose} testID="situation-done" />
        </ScrollView>
      ) : (
        <Options situation={situation} onPick={(option) => answer.mutate({ id: situation.id, option })} />
      )}
    </CatOverlayFrame>
  );
}

function Options({ situation, onPick }: { situation: Situation; onPick: (option: number) => void }) {
  // One answer is final: a tap selects, »To naredim« sends it (no accidental answers).
  const [picked, setPicked] = useState<number | null>(null);
  return (
    <ScrollView contentContainerStyle={gameStyles.content} testID="situation-question">
      <Text style={styles.question}>{situation.question}</Text>
      {situation.options.map((option, i) => (
        <Pressable
          key={i}
          accessibilityRole="radio"
          accessibilityState={{ checked: picked === i }}
          onPress={() => setPicked(i)}
          style={({ pressed }) => [styles.option, picked === i && styles.picked, pressed && gameStyles.pressed]}
          testID={`situation-option-${i}`}
        >
          <Text style={styles.optionText}>{option}</Text>
        </Pressable>
      ))}
      <PrimaryButton label={t('extras:situation.confirm')} onPress={() => picked !== null && onPick(picked)} disabled={picked === null} testID="situation-confirm" />
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  question: { color: palette.white, fontSize: 19, fontWeight: '800', lineHeight: 26 },
  verdict: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  verdictText: { flexShrink: 1 },
  option: {
    minHeight: MIN_TOUCH,
    justifyContent: 'center',
    paddingHorizontal: 16,
    paddingVertical: 12,
    borderRadius: radius.card,
    backgroundColor: alpha(palette.white, 0.08),
    borderWidth: 1,
    borderColor: alpha(palette.white, 0.2),
  },
  picked: { borderColor: palette.mint, backgroundColor: alpha(palette.mint, 0.16) },
  optionText: { color: palette.white, fontSize: 16, lineHeight: 22 },
});
