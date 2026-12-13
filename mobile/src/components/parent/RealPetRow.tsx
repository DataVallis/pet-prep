/**
 * M6-P03 dashboard row »Moj pravi ljubljenček« (PHASE2_SPEC §6 P1) with a »Predogled« badge —
 * rendered only while `GET /api/parent/real-pets` says `enabled` (admin switch). It replaces the
 * »Dobili smo pravo žival« fake door for such families.
 */

import { Pressable, StyleSheet, View } from 'react-native';
import { ChevronRight, Home } from 'lucide-react-native';

import { Text } from '@/components/ui/Text';
import { PARENT_COLORS as C } from '@/components/parent/ParentUi';
import { rowSubtitle, type RealPetSummary } from '@/modules/realPet/realPet';
import { t } from '@/i18n';
import { radius } from '@/theme';

export default function RealPetRow({ pets, onPress }: { pets: RealPetSummary[]; onPress: () => void }) {
  const subtitle = rowSubtitle(pets);
  const title = t('realPet:row.title');
  const badge = t('realPet:row.badge');
  return (
    <Pressable
      style={({ pressed }) => [styles.row, pressed && styles.pressed]}
      onPress={onPress}
      accessibilityRole="button"
      accessibilityLabel={`${title}. ${badge}. ${subtitle}`}
      testID="dashboard-real-pet"
    >
      <View style={styles.icon}>
        <Home color={C.accent} size={18} />
      </View>
      <View style={styles.texts}>
        <View style={styles.titleRow}>
          <Text style={styles.title}>{title}</Text>
          <View style={styles.badge}>
            <Text style={styles.badgeText}>{badge}</Text>
          </View>
        </View>
        <Text style={styles.subtitle} testID="dashboard-real-pet-subtitle">
          {subtitle}
        </Text>
      </View>
      <ChevronRight color={C.muted} size={18} />
    </Pressable>
  );
}

const styles = StyleSheet.create({
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    minHeight: 56,
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderRadius: radius.card,
    borderWidth: 1,
    borderColor: C.border,
    backgroundColor: C.card,
  },
  icon: { width: 36, height: 36, borderRadius: 18, alignItems: 'center', justifyContent: 'center', backgroundColor: C.accentSoft },
  texts: { flex: 1, gap: 2 },
  titleRow: { flexDirection: 'row', alignItems: 'center', flexWrap: 'wrap', gap: 8 },
  title: { fontSize: 15, fontWeight: '700', color: C.text },
  badge: { paddingHorizontal: 8, paddingVertical: 2, borderRadius: 999, backgroundColor: C.divider },
  badgeText: { fontSize: 11, fontWeight: '600', color: C.muted },
  subtitle: { fontSize: 13, color: C.muted },
  pressed: { opacity: 0.85 },
});
