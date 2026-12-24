/**
 * "Jezik / Language" section of the Nadzor tab (M1-18): the app language on this
 * device. The app sends it as `Accept-Language`; the server stores it per push device
 * on registration (backend part of M1-18). One row with the current language → `LanguageSheet`.
 */

import { useState } from 'react';
import { Pressable, StyleSheet } from 'react-native';
import { useTranslation } from 'react-i18next';
import { ChevronRight, Globe } from 'lucide-react-native';

import LanguageSheet from '@/components/language/LanguageSheet';
import { Card, PARENT_COLORS as C, SectionTitle, parentStyles } from '@/components/parent/ParentUi';
import { Text } from '@/components/ui/Text';
import { LANGUAGE_NAMES, currentLanguage } from '@/i18n';
import { strings } from '@/i18n/strings';
import { MIN_TOUCH } from '@/theme';

export const LANGUAGE_STRINGS = strings('common', 'language');

export default function LanguageCard() {
  const S = LANGUAGE_STRINGS;
  useTranslation(); // re-render when the language changes
  const [open, setOpen] = useState(false);
  const name = LANGUAGE_NAMES[currentLanguage()];
  return (
    <Card testID="language-card">
      <SectionTitle>{S.title}</SectionTitle>
      <Pressable
        onPress={() => setOpen(true)}
        style={({ pressed }) => [styles.row, pressed && styles.pressed]}
        accessibilityRole="button"
        accessibilityLabel={`${S.label}: ${name}`}
        testID="parent-language"
      >
        <Globe color={C.muted} size={20} />
        <Text style={styles.name}>{name}</Text>
        <ChevronRight color={C.faint} size={18} />
      </Pressable>
      <Text style={parentStyles.muted}>{S.hint}</Text>
      <LanguageSheet visible={open} onClose={() => setOpen(false)} testID="parent-language" />
    </Card>
  );
}

const styles = StyleSheet.create({
  row: { minHeight: MIN_TOUCH, flexDirection: 'row', alignItems: 'center', gap: 12 },
  name: { flex: 1, fontSize: 16, fontWeight: '600', color: C.text },
  pressed: { opacity: 0.7 },
});
