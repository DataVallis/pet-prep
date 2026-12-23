/**
 * M6-N03 (PRODUCT_SPEC §14.3) — the child prepares the pet's care before a holiday: who looks
 * after it (a fixed list, never a name) and the bag. Everything in the bag is needed; not
 * preparing costs nothing.
 */

import { useState } from 'react';
import { Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { Check, Luggage } from 'lucide-react-native';

import { Text } from '@/components/ui/Text';
import { usePrepareHoliday } from '@/hooks/queries/useHoliday';
import { t } from '@/i18n';
import { CatOverlayFrame, PrimaryButton, styles as gameStyles } from '@/modules/catCare/CatGameParts';
import { SITTERS, type BagItem, type ChildHoliday, type Sitter } from '@/modules/holiday/holiday';
import { formatDay } from '@/modules/realPet/realPet';
import { MIN_TOUCH, alpha, palette, radius } from '@/theme';

export default function HolidayOverlay({ holiday, onClose }: { holiday: ChildHoliday; onClose: () => void }) {
  const prepare = usePrepareHoliday();
  const [sitter, setSitter] = useState<Sitter | null>(null);
  const [packed, setPacked] = useState<readonly BagItem[]>([]);
  const toggle = (item: BagItem) => setPacked((now) => (now.includes(item) ? now.filter((i) => i !== item) : [...now, item]));
  const ready = sitter !== null && packed.length === holiday.bag.length;

  return (
    <CatOverlayFrame title={t('extras:holiday.child.title')} icon={<Luggage color={palette.mint} size={22} />} onClose={onClose} testID="holiday">
      {prepare.isSuccess ? (
        <View style={gameStyles.centered} testID="holiday-done">
          <Text style={gameStyles.resultTitle}>{t('extras:holiday.child.doneTitle')}</Text>
          <Text style={gameStyles.bodyCenter}>{t('extras:holiday.child.doneBody', { date: formatDay(holiday.starts_on) })}</Text>
          <PrimaryButton label={t('extras:holiday.child.close')} onPress={onClose} testID="holiday-close-done" />
        </View>
      ) : (
        <ScrollView contentContainerStyle={gameStyles.content}>
          <Text style={gameStyles.body}>{t('extras:holiday.child.intro')}</Text>
          <Text style={gameStyles.bodyStrong}>{t('extras:holiday.child.who')}</Text>
          {SITTERS.map((key) => (
            <Option key={key} role="radio" checked={sitter === key} label={t(`extras:holiday.sitters.${key}`)} onPress={() => setSitter(key)} testID={`holiday-sitter-${key}`} />
          ))}
          <Text style={gameStyles.bodyStrong}>{t('extras:holiday.child.bag')}</Text>
          {holiday.bag.map((item) => (
            <Option key={item} role="checkbox" checked={packed.includes(item)} label={t(`extras:holiday.bag.${item}`)} onPress={() => toggle(item)} testID={`holiday-bag-${item}`} />
          ))}
          {prepare.isError && (
            <Text style={gameStyles.note} accessibilityRole="alert" testID="holiday-error">
              {t('extras:holiday.child.error')}
            </Text>
          )}
          <PrimaryButton
            label={t('extras:holiday.child.confirm')}
            onPress={() => sitter !== null && prepare.mutate({ sitter, packed: [...packed] })}
            disabled={!ready || prepare.isPending}
            testID="holiday-confirm"
          />
        </ScrollView>
      )}
    </CatOverlayFrame>
  );
}

function Option({ role, checked, label, onPress, testID }: { role: 'radio' | 'checkbox'; checked: boolean; label: string; onPress: () => void; testID: string }) {
  return (
    <Pressable
      accessibilityRole={role}
      accessibilityState={{ checked }}
      onPress={onPress}
      style={({ pressed }) => [styles.option, checked && styles.checked, pressed && gameStyles.pressed]}
      testID={testID}
    >
      <Text style={styles.optionText}>{label}</Text>
      {checked && <Check color={palette.mint} size={18} />}
    </Pressable>
  );
}

const styles = StyleSheet.create({
  option: {
    minHeight: MIN_TOUCH,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 8,
    paddingHorizontal: 16,
    paddingVertical: 10,
    borderRadius: radius.card,
    backgroundColor: alpha(palette.white, 0.08),
    borderWidth: 1,
    borderColor: alpha(palette.white, 0.2),
  },
  checked: { borderColor: palette.mint, backgroundColor: alpha(palette.mint, 0.16) },
  optionText: { flexShrink: 1, color: palette.white, fontSize: 16, lineHeight: 22 },
});
