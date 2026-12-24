/**
 * »Novice po e-pošti« in Nadzor (M6-S19, David 2026-12-24): the parent gives or withdraws the consent
 * to PetPrep news, as easily as at sign-up. State from `GET /api/user` (`news_consent`; missing = an
 * older server → no card), saved with `PATCH /api/parent/settings`. An unsubscribe from an e-mail
 * switches it off too.
 */

import { ActivityIndicator, StyleSheet, Switch, View } from 'react-native';

import { Card, PARENT_COLORS as C, SectionTitle, parentStyles } from '@/components/parent/ParentUi';
import { Text } from '@/components/ui/Text';
import { useNewsConsentAccount, useSaveNewsConsent } from '@/hooks/queries/useNewsConsent';
import { strings } from '@/i18n/strings';
import { MIN_TOUCH } from '@/theme';

/** All user-visible strings (`parent:news`). */
export const NEWS_STRINGS = strings('parent', 'news');

const S = NEWS_STRINGS;

export default function NewsConsentCard() {
  const consent = useNewsConsentAccount().data?.news_consent;
  const save = useSaveNewsConsent();

  if (typeof consent !== 'boolean') return null;

  return (
    <Card testID="news-consent-card">
      <SectionTitle>{S.title}</SectionTitle>
      <View style={styles.row}>
        <Text style={styles.label}>{S.label}</Text>
        {save.isPending && <ActivityIndicator color={C.accent} />}
        <Switch
          value={save.isPending ? save.variables : consent}
          onValueChange={(next) => save.mutate(next)}
          disabled={save.isPending}
          trackColor={{ false: C.track, true: C.accent }}
          accessibilityLabel={S.label}
          testID="news-consent-switch"
        />
      </View>
      <Text style={parentStyles.muted}>{S.hint}</Text>
      {save.isError && (
        <Text style={styles.error} accessibilityRole="alert" testID="news-consent-error">
          {S.saveError}
        </Text>
      )}
    </Card>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', alignItems: 'center', gap: 10, minHeight: MIN_TOUCH },
  label: { flex: 1, fontSize: 14, lineHeight: 19, color: C.text },
  error: { fontSize: 13, color: C.redText },
});
