/**
 * Language button of the start screen: one pill with a globe and the current language, whatever the
 * number of languages; opens `LanguageSheet`. The globe is understood without reading the language.
 */

import { useState } from 'react';
import { Pressable, StyleSheet, View, type StyleProp, type ViewStyle } from 'react-native';
import { useTranslation } from 'react-i18next';
import { ChevronDown, Globe } from 'lucide-react-native';

import LanguageSheet from '@/components/language/LanguageSheet';
import { Text } from '@/components/ui/Text';
import { LANGUAGE_NAMES, currentLanguage, t } from '@/i18n';
import { MIN_TOUCH, light, radius } from '@/theme';

export default function LanguageButton({ style, testID = 'start-language' }: { style?: StyleProp<ViewStyle>; testID?: string }) {
  useTranslation(); // re-render when the language changes
  const [open, setOpen] = useState(false);
  const name = LANGUAGE_NAMES[currentLanguage()];
  return (
    <View style={style}>
      <Pressable
        onPress={() => setOpen(true)}
        style={({ pressed }) => [styles.pill, pressed && styles.pressed]}
        accessibilityRole="button"
        accessibilityLabel={`${t('common:language.label')}: ${name}`}
        testID={testID}
      >
        <Globe color={light.ink} size={16} />
        <Text style={styles.text}>{name}</Text>
        <ChevronDown color={light.inkMuted} size={16} />
      </Pressable>
      <LanguageSheet visible={open} onClose={() => setOpen(false)} testID={testID} />
    </View>
  );
}

const styles = StyleSheet.create({
  pill: {
    minHeight: MIN_TOUCH,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    paddingHorizontal: 14,
    borderRadius: radius.pill,
    borderWidth: 1,
    borderColor: light.border,
    backgroundColor: light.surface,
  },
  text: { fontSize: 14, fontWeight: '600', color: light.ink },
  pressed: { opacity: 0.7 },
});
