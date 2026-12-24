/**
 * The one list of languages (David 2026-12-24: 15 languages or more must fit): one full-width row per
 * language, named in its own language ("Slovenščina"), a check on the chosen one. Used by the start
 * screen and the parent »Jezik« card (`LanguageSheet`), the child settings and the certificate form.
 * It does not scroll by itself — the caller puts it into its own `ScrollView`.
 */

import { Pressable, StyleSheet, View } from 'react-native';
import { Check } from 'lucide-react-native';

import { Text } from '@/components/ui/Text';
import { LANGUAGE_NAMES, t, type Language } from '@/i18n';
import { MIN_TOUCH, alpha, light, palette, radius } from '@/theme';

interface LanguageListProps<T extends Language> {
  languages: readonly T[];
  value: T;
  onSelect: (language: T) => void;
  /** `dark` for the child HUD's dark glass; `light` elsewhere. */
  tone?: 'light' | 'dark';
  disabled?: boolean;
  /** Screen-reader name of the group (default: the app language). */
  label?: string;
  /** Rows get `${testID}-${language}`. */
  testID: string;
}

export default function LanguageList<T extends Language>({
  languages,
  value,
  onSelect,
  tone = 'light',
  disabled = false,
  label,
  testID,
}: LanguageListProps<T>) {
  const dark = tone === 'dark';
  return (
    <View accessibilityRole="radiogroup" accessibilityLabel={label ?? t('common:language.label')} style={styles.list} testID={`${testID}-list`}>
      {languages.map((language) => {
        const selected = language === value;
        return (
          <Pressable
            key={language}
            onPress={() => onSelect(language)}
            disabled={disabled}
            style={({ pressed }) => [
              styles.row,
              selected && (dark ? styles.rowDarkSelected : styles.rowSelected),
              pressed && styles.pressed,
            ]}
            accessibilityRole="radio"
            accessibilityState={{ selected, disabled }}
            accessibilityLabel={LANGUAGE_NAMES[language]}
            accessibilityLanguage={language}
            testID={`${testID}-${language}`}
          >
            <Text style={[styles.name, dark && styles.nameDark, selected && styles.nameSelected]}>{LANGUAGE_NAMES[language]}</Text>
            {selected && <Check color={dark ? palette.mint : light.mintText} size={20} />}
          </Pressable>
        );
      })}
    </View>
  );
}

const styles = StyleSheet.create({
  list: { gap: 2 },
  row: {
    minHeight: MIN_TOUCH + 4,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 12,
    paddingHorizontal: 14,
    borderRadius: radius.button,
  },
  rowSelected: { backgroundColor: palette.mintSoft },
  rowDarkSelected: { backgroundColor: alpha(palette.mint, 0.12) },
  name: { flex: 1, fontSize: 16, fontWeight: '500', color: light.ink },
  nameDark: { color: palette.white },
  nameSelected: { fontWeight: '700' },
  pressed: { opacity: 0.7 },
});
