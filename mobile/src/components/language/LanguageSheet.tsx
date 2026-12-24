/**
 * Light bottom sheet with the app languages (start screen, parent Nadzor). Picking one applies it at
 * once and closes the sheet. The child HUD does not use it: its settings are already a `Modal`, so
 * they show `LanguageList` inside (`ChildSettingsSheet`).
 */

import { useContext } from 'react';
import { Animated, Modal, Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { SafeAreaInsetsContext } from 'react-native-safe-area-context';
import { X } from 'lucide-react-native';

import LanguageList from '@/components/language/LanguageList';
import { Text } from '@/components/ui/Text';
import { useSwipeToClose } from '@/components/ui/useSwipeToClose';
import { currentLanguage, languageOptions, setLanguage, t, type Language } from '@/i18n';
import { MIN_TOUCH, alpha, fonts, light, palette, radius, tightTracking } from '@/theme';

interface LanguageSheetProps {
  visible: boolean;
  onClose: () => void;
  testID: string;
}

export default function LanguageSheet({ visible, onClose, testID }: LanguageSheetProps) {
  return (
    <Modal visible={visible} transparent animationType="slide" onRequestClose={onClose} statusBarTranslucent>
      {visible && <LanguageSheetBody onClose={onClose} testID={testID} />}
    </Modal>
  );
}

function LanguageSheetBody({ onClose, testID }: Omit<LanguageSheetProps, 'visible'>) {
  const insets = useContext(SafeAreaInsetsContext);
  const swipe = useSwipeToClose(onClose);
  const active = currentLanguage();

  const choose = (language: Language) => {
    if (language !== active) void setLanguage(language);
    onClose();
  };

  return (
    <View style={[styles.backdrop, { paddingTop: (insets?.top ?? 0) + 24 }]}>
      <Pressable
        style={StyleSheet.absoluteFill}
        onPress={onClose}
        accessible={false}
        importantForAccessibility="no"
        testID={`${testID}-backdrop`}
      />
      <Animated.View
        style={[styles.sheet, { transform: [{ translateY: swipe.dragY }] }]}
        accessibilityViewIsModal
        testID={`${testID}-sheet`}
      >
        <View {...swipe.panHandlers} style={styles.header}>
          <View style={styles.handle} accessible={false} importantForAccessibility="no" />
          <View style={styles.titleRow}>
            <Text style={styles.title} accessibilityRole="header">
              {t('common:language.title')}
            </Text>
            <Pressable
              onPress={onClose}
              accessibilityRole="button"
              accessibilityLabel={t('common:language.close')}
              style={({ pressed }) => [styles.close, pressed && styles.pressed]}
              testID={`${testID}-close`}
            >
              <X color={light.ink} size={20} />
            </Pressable>
          </View>
        </View>
        <ScrollView style={styles.scroll} contentContainerStyle={{ paddingBottom: 16 + (insets?.bottom ?? 0) }}>
          <LanguageList languages={languageOptions()} value={active} onSelect={choose} testID={testID} />
        </ScrollView>
      </Animated.View>
    </View>
  );
}

const styles = StyleSheet.create({
  backdrop: { flex: 1, justifyContent: 'flex-end', backgroundColor: alpha(palette.black, 0.4) },
  // As tall as the list, at most the screen; then the list scrolls.
  sheet: {
    flexShrink: 1,
    paddingHorizontal: 16,
    paddingTop: 8,
    borderTopLeftRadius: radius.sheet,
    borderTopRightRadius: radius.sheet,
    backgroundColor: light.surface,
  },
  header: { gap: 6, paddingBottom: 6 },
  handle: { alignSelf: 'center', width: 44, height: 5, borderRadius: 3, backgroundColor: palette.n300 },
  titleRow: { flexDirection: 'row', alignItems: 'center', gap: 12, paddingLeft: 14 },
  title: { flex: 1, fontSize: 20, fontFamily: fonts.displayBold, letterSpacing: tightTracking(20), color: light.ink },
  close: { width: MIN_TOUCH, height: MIN_TOUCH, alignItems: 'center', justifyContent: 'center' },
  scroll: { flexGrow: 0, flexShrink: 1 },
  pressed: { opacity: 0.7 },
});
