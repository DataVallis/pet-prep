/**
 * M6-C05 (CHAPTERS_SPEC §3.4): the parent's line about the chapter-2 vet check-up in the child
 * detail — when the child can do it, or how it went (1–3 stars). Parent only, light theme.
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

export default function ChapterVetCard({ petId, testID = 'chapter-vet' }: { petId: number; testID?: string }) {
  const vet = useChapterSummary(petId).data?.vet_checkup ?? null;
  if (vet === null) return null;

  const line =
    vet.status === 'upcoming'
      ? t('extras:vet.parent.upcoming', { date: formatDay(localDay(vet.opens_at)) })
      : vet.status === 'done'
        ? t('extras:vet.parent.done', { count: vet.stars ?? 1 })
        : t(vet.status === 'due' ? 'extras:vet.parent.due' : 'extras:vet.parent.missed');

  return (
    <Card testID={`${testID}-${petId}`}>
      <View style={styles.header}>
        <View style={styles.iconBadge}>
          <Stethoscope color={C.text} size={20} />
        </View>
        <Text style={[styles.title, styles.flex]} accessibilityRole="header">
          {t('extras:vet.parent.title')}
        </Text>
      </View>
      <Text style={styles.body} testID={`${testID}-${vet.status}`}>
        {line}
      </Text>
    </Card>
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  header: { flexDirection: 'row', alignItems: 'center', gap: 12, marginBottom: 10 },
  iconBadge: { width: 40, height: 40, borderRadius: radius.pill, backgroundColor: palette.mint, alignItems: 'center', justifyContent: 'center' },
  title: { fontFamily: fonts.displayBold, fontSize: 18, letterSpacing: tightTracking(18), color: C.text },
  body: { fontSize: 15, lineHeight: 21, color: C.text },
});
