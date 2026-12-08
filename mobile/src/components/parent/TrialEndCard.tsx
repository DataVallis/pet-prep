/**
 * M6-T03 (TRIAL_SPEC §8, T7): the family's 7-day trial of this pet is over and nobody bought the
 * challenge yet. On top of the child detail: what happened (the pet sleeps, nothing gets worse,
 * the week counts), the week report right below (the detail's default 7-day report) and a
 * certificate preview with the PET's name only — never the child's (a parent may share it).
 * The purchase button is the detail's existing »Kupi izziv« below. Parent only; the child never
 * sees prices or this card.
 */

import { Award } from 'lucide-react-native';
import { StyleSheet, View } from 'react-native';

import { Text } from '@/components/ui/Text';
import { Card, PARENT_COLORS as C } from '@/components/parent/ParentUi';
import { t } from '@/i18n';
import { fonts, radius } from '@/theme';

export default function TrialEndCard({ petName, testID = 'trial-end-card' }: { petName: string; testID?: string }) {
  return (
    <Card testID={testID}>
      <Text style={styles.title} accessibilityRole="header">
        {t('paywall:trialEnd.title')}
      </Text>
      <Text style={styles.body}>{t('paywall:trialEnd.body', { pet: petName })}</Text>
      <View style={styles.preview} accessible accessibilityLabel={t('paywall:trialEnd.previewLabel')} testID={`${testID}-preview`}>
        <Text style={styles.previewLabel}>{t('paywall:trialEnd.previewLabel')}</Text>
        <Award color={C.accent} size={28} />
        <Text style={styles.previewTitle}>{t('paywall:trialEnd.previewTitle')}</Text>
        <Text style={styles.previewFor}>{t('paywall:trialEnd.previewFor', { pet: petName })}</Text>
        <Text style={styles.previewNote}>{t('paywall:trialEnd.previewNote')}</Text>
      </View>
    </Card>
  );
}

const styles = StyleSheet.create({
  title: { fontSize: 18, fontFamily: fonts.displayBold, color: C.text, marginBottom: 6 },
  body: { fontSize: 15, lineHeight: 21, color: C.text },
  preview: {
    marginTop: 14,
    paddingVertical: 16,
    paddingHorizontal: 14,
    borderRadius: radius.button,
    borderWidth: 1,
    borderStyle: 'dashed',
    borderColor: C.border,
    backgroundColor: C.accentSoft,
    alignItems: 'center',
    gap: 4,
  },
  previewLabel: { fontSize: 12, color: C.muted, textTransform: 'uppercase', letterSpacing: 0.6 },
  previewTitle: { fontSize: 17, fontFamily: fonts.displayBold, color: C.text, textAlign: 'center' },
  previewFor: { fontSize: 15, color: C.text, textAlign: 'center' },
  previewNote: { fontSize: 12, lineHeight: 16, color: C.muted, textAlign: 'center', marginTop: 6 },
});
