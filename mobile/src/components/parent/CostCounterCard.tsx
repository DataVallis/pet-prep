/**
 * M6-N01 (PRODUCT_SPEC §14.1): the parent's running cost counter in the child detail — what a real
 * dog of this size would have cost at least since the pet arrived, per month and per year. Always
 * an estimate (»at least ~«) with its source; never shown to the child, no effect on the Care Score.
 */

import { Linking, Pressable, StyleSheet } from 'react-native';

import { Text } from '@/components/ui/Text';
import { Card, PARENT_COLORS as C, SectionTitle } from '@/components/parent/ParentUi';
import { t } from '@/i18n';
import { formatThousands } from '@/i18n/format';
import { readCosts } from '@/modules/costs/costs';
import { fonts, tightTracking } from '@/theme';

interface CostCounterCardProps {
  /** The dashboard pet's raw `costs`. */
  costs: unknown;
  testID?: string;
}

export default function CostCounterCard({ costs: raw, testID = 'costs' }: CostCounterCardProps) {
  const costs = readCosts(raw);
  if (costs === null) return null;

  return (
    <Card testID={testID}>
      <SectionTitle>{t('extras:costs.title')}</SectionTitle>
      <Text style={styles.amount} testID={`${testID}-so-far`}>
        {t('extras:costs.soFar', { amount: formatThousands(costs.so_far) })}
      </Text>
      <Text style={styles.line}>{t('extras:costs.since', { count: costs.days })}</Text>
      {(['setup', 'monthly', 'yearly'] as const).map((key) => (
        <Text key={key} style={styles.line} testID={`${testID}-${key}`}>
          {t(`extras:costs.${key}`, { amount: formatThousands(costs[key]) })}
        </Text>
      ))}
      {costs.minimum_of_large && (
        <Text style={styles.note} testID={`${testID}-giant`}>
          {t('extras:costs.giant')}
        </Text>
      )}
      <Text style={styles.note}>{t('extras:costs.note')}</Text>
      {costs.source_url !== '' && (
        <Pressable
          onPress={() => void Linking.openURL(costs.source_url).catch(() => undefined)}
          accessibilityRole="link"
          accessibilityHint={t('extras:costs.sourceHint')}
          hitSlop={8}
          style={({ pressed }) => [styles.source, pressed && styles.pressed]}
          testID={`${testID}-source`}
        >
          <Text style={styles.sourceText}>{t('extras:costs.source', { source: costs.source })}</Text>
        </Pressable>
      )}
    </Card>
  );
}

const styles = StyleSheet.create({
  amount: { fontSize: 26, lineHeight: 34, fontFamily: fonts.displayBold, letterSpacing: tightTracking(26), color: C.text },
  line: { marginTop: 4, fontSize: 14, lineHeight: 20, color: C.text },
  note: { marginTop: 8, fontSize: 12, lineHeight: 17, color: C.muted },
  source: { marginTop: 8, alignSelf: 'flex-start' },
  sourceText: { fontSize: 12, lineHeight: 17, color: C.accent, textDecorationLine: 'underline' },
  pressed: { opacity: 0.6 },
});
