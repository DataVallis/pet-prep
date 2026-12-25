/**
 * The parent's card »Naloge poglavja 2« in the child detail (parent only, light theme):
 *  - M6-C05 (CHAPTERS_SPEC §3.4) the vet check-up — when the child can do it, or how it went (1–3 stars);
 *  - M6-C04 (§3.3) the holiday — »priprava na dopust«: not yet announced (with the hint to announce
 *    one, week 5 suggested), announced, prepared by the child or not.
 */

import { StyleSheet, View } from 'react-native';
import { Stethoscope } from 'lucide-react-native';

import { Text } from '@/components/ui/Text';
import { Card, PARENT_COLORS as C } from '@/components/parent/ParentUi';
import { t } from '@/i18n';
import { useChapterSummary } from '@/hooks/queries/useChapters';
import { formatDay } from '@/modules/realPet/realPet';
import { fonts, palette, radius, tightTracking } from '@/theme';

/** The device-local calendar day of an ISO instant (`YYYY-MM-DD`). */
function localDay(iso: string): string | null {
  const d = new Date(iso);
  if (Number.isNaN(d.getTime())) return null;
  const pad = (n: number) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

export default function ChapterTasksCard({ petId, testID = 'chapter-tasks' }: { petId: number; testID?: string }) {
  const summary = useChapterSummary(petId).data;
  const vet = summary?.vet_checkup ?? null;
  const holiday = summary?.holiday ?? null;
  if (vet === null && holiday === null) return null;

  const vetLine =
    vet === null
      ? null
      : vet.status === 'upcoming'
      ? t('extras:vet.parent.upcoming', { date: formatDay(localDay(vet.opens_at)) })
      : vet.status === 'done'
        ? t('extras:vet.parent.done', { count: vet.stars ?? 1 })
        : t(vet.status === 'due' ? 'extras:vet.parent.due' : 'extras:vet.parent.missed');
  const holidayLine =
    holiday === null || (holiday.status === 'none' && !holiday.available)
      ? null
      : holiday.status === 'none'
        ? t('extras:holiday.chapter.none')
        : holiday.status === 'planned'
          ? t('extras:holiday.chapter.planned', { date: formatDay(holiday.starts_on) })
          : t(holiday.status === 'prepared' ? 'extras:holiday.chapter.prepared' : 'extras:holiday.chapter.notPrepared');
  if (vetLine === null && holidayLine === null) return null;

  return (
    <Card testID={`${testID}-${petId}`}>
      <View style={styles.header}>
        <View style={styles.iconBadge}>
          <Stethoscope color={C.text} size={20} />
        </View>
        <Text style={[styles.title, styles.flex]} accessibilityRole="header">
          {t('extras:vet.parent.cardTitle')}
        </Text>
      </View>
      {vetLine !== null && vet !== null && (
        <Text style={styles.body} testID={`${testID}-vet-${vet.status}`}>
          <Text style={styles.label}>{t('extras:vet.parent.title')}: </Text>
          {vetLine}
        </Text>
      )}
      {holidayLine !== null && holiday !== null && (
        <Text style={styles.body} testID={`${testID}-holiday-${holiday.status}`}>
          <Text style={styles.label}>{t('extras:holiday.chapter.title')}: </Text>
          {holidayLine}
        </Text>
      )}
    </Card>
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  header: { flexDirection: 'row', alignItems: 'center', gap: 12, marginBottom: 10 },
  iconBadge: { width: 40, height: 40, borderRadius: radius.pill, backgroundColor: palette.mint, alignItems: 'center', justifyContent: 'center' },
  title: { fontFamily: fonts.displayBold, fontSize: 18, letterSpacing: tightTracking(18), color: C.text },
  body: { fontSize: 15, lineHeight: 21, color: C.text, marginBottom: 6 },
  label: { fontWeight: '700' },
});
