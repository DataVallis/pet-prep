/**
 * Optional consent to PetPrep news by e-mail (M6-S19, David 2026-12-24) under the terms box at
 * sign-up (e-mail form and the Google / Apple sheet). Never ticked in advance and never required;
 * the parent changes it later in Nadzor (`NewsConsentCard`). Text `auth:signup.news` — a new
 * wording needs a new `NewsConsentService::VERSION` on the server.
 */

import { Pressable, StyleSheet, View } from 'react-native';
import { Check } from 'lucide-react-native';

import { Text } from '@/components/ui/Text';
import { SIGNUP_STRINGS as S } from '@/modules/auth/signup';
import { light, palette } from '@/theme';

interface NewsConsentCheckboxProps {
  checked: boolean;
  onToggle: () => void;
  disabled?: boolean;
  testID: string;
}

export default function NewsConsentCheckbox({ checked, onToggle, disabled = false, testID }: NewsConsentCheckboxProps) {
  return (
    <Pressable
      onPress={onToggle}
      disabled={disabled}
      hitSlop={4}
      style={styles.row}
      accessibilityRole="checkbox"
      accessibilityState={{ checked, disabled }}
      accessibilityLabel={S.news}
      testID={testID}
    >
      <View style={[styles.checkbox, checked && styles.checkboxChecked]}>{checked && <Check color={palette.white} size={16} />}</View>
      <Text style={styles.text}>{S.news}</Text>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', alignItems: 'flex-start', gap: 10, marginTop: 14 },
  checkbox: {
    width: 24,
    height: 24,
    borderRadius: 7,
    borderWidth: 1.5,
    borderColor: palette.n400,
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: 1,
  },
  checkboxChecked: { backgroundColor: light.action, borderColor: light.action },
  text: { flex: 1, fontSize: 13, lineHeight: 19, color: light.inkMuted },
});
