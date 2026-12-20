/**
 * M6-P03 »Moj pravi ljubljenček« for the child (PHASE2_SPEC §6 P3): today's tasks of the family's
 * real pets; the child ticks what it did and can take back only its own tick (the server answers
 * 403 `not_your_check` otherwise). No health, weight or names. Opened from the HUD settings sheet
 * (row only while `GET /api/child/real-pets` says `enabled` and there is a pet).
 */

import { useContext, useState } from 'react';
import { Modal, Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { SafeAreaInsetsContext } from 'react-native-safe-area-context';
import { Check, X } from 'lucide-react-native';

import { Text } from '@/components/ui/Text';
import { useChildRealPets, useChildRealPetTick } from '@/hooks/queries/useRealPetQueries';
import { errorText, mapRealPetError, taskLabel } from '@/modules/realPet/realPet';
import { t } from '@/i18n';
import { MIN_TOUCH, alpha, dark, fonts, palette, radius, tightTracking } from '@/theme';

export default function ChildRealPetSheet({ visible, onClose }: { visible: boolean; onClose: () => void }) {
  const bottomInset = useContext(SafeAreaInsetsContext)?.bottom ?? 0;
  const query = useChildRealPets(visible);
  const tick = useChildRealPetTick();
  const [error, setError] = useState<string | null>(null);
  const pets = query.data?.pets ?? [];

  const toggle = (petId: number, taskId: number, done: boolean) => {
    if (tick.isPending) return;
    setError(null);
    tick.mutate(
      { petId, taskId, done },
      {
        onError: (err) => {
          // M6-P05: never talk about buying to a child — just that ticking is paused.
          const code = mapRealPetError(err);
          setError(code === 'subscription_required' ? t('realPet:child.paused') : errorText(code));
        },
      },
    );
  };

  return (
    <Modal visible={visible} transparent animationType="slide" onRequestClose={onClose} statusBarTranslucent>
      <View style={styles.backdrop}>
        <Pressable style={StyleSheet.absoluteFill} onPress={onClose} accessible={false} importantForAccessibility="no" />
        <View style={[styles.sheet, { paddingBottom: 24 + bottomInset }]} testID="child-real-pet-sheet" accessibilityViewIsModal>
          <View style={styles.headerRow}>
            <Text style={styles.title} accessibilityRole="header">
              {t('realPet:child.title')}
            </Text>
            <Pressable onPress={onClose} style={styles.close} accessibilityRole="button" accessibilityLabel={t('realPet:child.close')} testID="child-real-pet-close">
              <X color={palette.white} size={20} />
            </Pressable>
          </View>
          <Text style={styles.hint}>{t('realPet:child.hint')}</Text>
          {query.data?.canTick === false && (
            <Text style={styles.hint} testID="child-real-pet-paused">
              {t('realPet:child.paused')}
            </Text>
          )}
          <ScrollView style={styles.list} contentContainerStyle={styles.listContent}>
            {pets.map((pet) => (
              <View key={pet.id} style={styles.pet}>
                <Text style={styles.petName}>{pet.name}</Text>
                {pet.streakDays > 0 && <Text style={styles.streak}>{t('realPet:child.streak', { count: pet.streakDays })}</Text>}
                {pet.tasks.map((task) => {
                  const someoneElse = task.done && !task.doneByMe;
                  return (
                    <Pressable
                      key={task.id}
                      style={styles.row}
                      onPress={() => (someoneElse ? setError(t('realPet:child.notYours')) : toggle(pet.id, task.id, !task.done))}
                      disabled={query.data?.canTick === false}
                      accessibilityRole="checkbox"
                      accessibilityState={{ checked: task.done }}
                      accessibilityLabel={taskLabel(task)}
                      accessibilityHint={someoneElse ? t('realPet:child.notYours') : undefined}
                      testID={`child-real-pet-task-${task.id}`}
                    >
                      <View style={[styles.box, task.done && styles.boxOn]}>{task.done && <Check color={palette.graphite} size={16} />}</View>
                      <Text style={styles.rowText}>{taskLabel(task)}</Text>
                    </Pressable>
                  );
                })}
              </View>
            ))}
          </ScrollView>
          {error && (
            <Text style={styles.error} accessibilityRole="alert" testID="child-real-pet-error">
              {error}
            </Text>
          )}
        </View>
      </View>
    </Modal>
  );
}

const styles = StyleSheet.create({
  backdrop: { flex: 1, justifyContent: 'flex-end', backgroundColor: alpha(palette.black, 0.5) },
  sheet: {
    maxHeight: '88%',
    paddingHorizontal: 20,
    paddingTop: 16,
    borderTopLeftRadius: radius.sheet,
    borderTopRightRadius: radius.sheet,
    backgroundColor: dark.glassStrong,
    borderWidth: 1,
    borderColor: dark.glassBorder,
    gap: 10,
  },
  headerRow: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  title: { flex: 1, color: palette.white, fontSize: 20, letterSpacing: tightTracking(20), fontFamily: fonts.display },
  close: { width: MIN_TOUCH, height: MIN_TOUCH, borderRadius: MIN_TOUCH / 2, alignItems: 'center', justifyContent: 'center', backgroundColor: alpha(palette.white, 0.1) },
  hint: { color: palette.n400, fontSize: 13 },
  list: { flexGrow: 0 },
  listContent: { gap: 14, paddingBottom: 8 },
  pet: { gap: 6 },
  petName: { color: palette.white, fontSize: 16, fontWeight: '700' },
  streak: { color: palette.n300, fontSize: 13, fontWeight: '600' },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    minHeight: MIN_TOUCH,
    paddingHorizontal: 12,
    borderRadius: radius.card,
    borderWidth: 1,
    borderColor: dark.glassBorder,
    backgroundColor: alpha(palette.white, 0.06),
  },
  rowText: { flex: 1, color: palette.white, fontSize: 15, fontWeight: '600' },
  box: { width: 26, height: 26, borderRadius: 8, borderWidth: 2, borderColor: alpha(palette.white, 0.4), alignItems: 'center', justifyContent: 'center' },
  boxOn: { backgroundColor: palette.mint, borderColor: palette.mint },
  error: { color: palette.warnDark, fontSize: 13, fontWeight: '600' },
});
