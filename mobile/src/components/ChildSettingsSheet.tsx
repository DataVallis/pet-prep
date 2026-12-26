/**
 * Child HUD settings sheet (was the language sheet, David 2026-10-12; M5-T11 2026-10-21):
 * - **Jezik / Language** — the app language on this device (pushes follow through
 *   `usePushNotifications`, which re-registers the device in the new language). One row with the
 *   current language; it swaps this sheet's content for `LanguageList` (David 2026-12-24: 15+
 *   languages) — not a second `Modal` over this one. Picking or back returns to the settings;
 * - **Prikaz: Video / Slika** (APP_REFINEMENT_SPEC §1) — stored on the child's profile
 *   (`PATCH /api/child/settings`, a parent can set it too); `picture` shows the key image of
 *   the current state and downloads no video (the hint says so).
 * - rows that used to be icons in the HUD top bar (David 2026-10-23, the bar truncated the
 *   name / stage / breed): **Album**, **Kako skrbim** (the M5-T05 care guide) and, last, the
 *   exit (**Odjava**, or »Nazaj k staršu« in a shared »Igraj kot« session).
 * - at the very bottom a muted read-only app version line (`modules/appVersion`, David 2026-10-29).
 * - **Želje** (M6-W04): the wish catalogue (`WishesSheet`) — not a care action, so it lives
 *   here and not in the dock / top stack.
 * - **Ali si vedel?** (M5-R09c; David 2026-11-28 — the header book squeezed the name / mood line):
 *   opens »Moja pasma« (an in-screen layer, so at once like the album); a raspberry dot while a fact
 *   is unread (the gear in the header carries the same dot).
 * - above the version line the realtime line »Povezava s strežnikom: v živo / povezujem … /
 *   samodejno osveževanje« (David 2026-11-28 — the header »V ŽIVO« pill read like »the dog is alive«).
 * - **Vajina zgodba / Spomini** (M6-C08): the story of the pet once its chapter is over and the
 *   finished stories (`ChildMemoriesScreen`, an in-screen layer).
 * A row closes the sheet first. The album is an in-screen layer and opens at once; the care
 * guide and the exit open a `Modal` (care guide sheet, parental gate), so they run once this
 * sheet is gone (iOS `onDismiss`, else after the slide-out) — iOS can't present a modal while
 * another one is still dismissing.
 * Opened from the gear button in the HUD header; same dark glass bottom sheet as
 * `PetProfileSheet` (RN `Modal`: Android back button and an accessibility-modal container).
 */

import { useCallback, useContext, useEffect, useMemo, useRef, useState, type ReactNode } from 'react';
import { Modal, Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { SafeAreaInsetsContext } from 'react-native-safe-area-context';
import { BookOpen, ChevronLeft, ChevronRight, CircleQuestionMark, Gift, Globe, Home, Images, LogOut, Sparkles, X } from 'lucide-react-native';

import LanguageList from '@/components/language/LanguageList';
import MediaDisplaySwitch from '@/components/MediaDisplaySwitch';
import { Text } from '@/components/ui/Text';
import { useSetMediaDisplay } from '@/hooks/queries/useChildSettings';
import type { MediaDisplay } from '@/modules/display/display';
import { appVersionFrom, formatAppVersionLine } from '@/modules/appVersion/appVersion';
import { readAppVersionSources } from '@/modules/appVersion/appVersionSource';
import { wsStatusLine } from '@/modules/hud/wsBadge';
import type { WebSocketStatus } from '@/store/appStore';
import { LANGUAGE_NAMES, currentLanguage, languageOptions, setLanguage, t, type Language } from '@/i18n';
import { strings } from '@/i18n/strings';
import { MIN_TOUCH, alpha, dark, fonts, palette, radius, tightTracking } from '@/theme';

/** User-visible strings (`child:hud.settingsSheet`). */
export const CHILD_SETTINGS_STRINGS = strings('child', 'hud', {});

interface ChildSettingsSheetProps {
  visible: boolean;
  onClose: () => void;
  /** The child's display from the server state (`view.settings.media_display`). */
  mediaDisplay: MediaDisplay;
  /** »Album« row — omitted when the pet has no album media yet. */
  album?: { label: string; onOpen: () => void };
  /** »Kako skrbim« row (care guide) — omitted on an older server without `care_guide`. */
  careGuide?: { label: string; hint: string; onOpen: () => void };
  /** »Ali si vedel?« row (M5-R09c) — omitted without approved facts for the breed. In-screen layer. */
  facts?: { label: string; accessibilityLabel: string; hint: string; unread: boolean; onOpen: () => void };
  /** »Želje« row (M6-W04) — omitted on an older server without the `wishes` block. Opens a Modal. */
  wishes?: { label: string; hint: string; onOpen: () => void };
  /** »Moj pravi ljubljenček« row (M6-P03) — only while the family's real-pet area is on and has a pet. Opens a Modal. */
  realPet?: { label: string; hint: string; onOpen: () => void };
  /** »Vajina zgodba« / »Spomini« row (M6-C08) — only once a chapter is over or a story is finished. In-screen layer. */
  story?: { label: string; hint: string; onOpen: () => void };
  /** The exit row at the bottom (»Odjava« / »Nazaj k staršu«). */
  exit?: { label: string; onPress: () => void };
  /** The family's IANA zone (`view.timezone`) for the update time in the version line. */
  timeZone?: string | null;
  /** Realtime status for the connection line above the version (omitted = no line). */
  wsStatus?: WebSocketStatus;
  testID?: string;
}

/** Fallback when the platform reports no dismissal (Android; iOS `onDismiss` is faster). */
export const AFTER_CLOSE_MS = 350;

export default function ChildSettingsSheet({
  visible,
  onClose,
  mediaDisplay,
  album,
  careGuide,
  facts,
  wishes,
  realPet,
  story,
  exit,
  timeZone = null,
  wsStatus,
  testID = 'hud-settings-sheet',
}: ChildSettingsSheetProps) {
  const S = CHILD_SETTINGS_STRINGS.settingsSheet;
  const bottomInset = useContext(SafeAreaInsetsContext)?.bottom ?? 0;
  const setDisplay = useSetMediaDisplay();
  // Read only while the sheet is open (never at boot); same short line as the parent's Nadzor.
  const versionInfo = useMemo(() => (visible ? appVersionFrom(readAppVersionSources()) : null), [visible]);
  const versionLine = versionInfo ? formatAppVersionLine(versionInfo, timeZone) : null;
  const connection = wsStatus !== undefined ? wsStatusLine(wsStatus) : null;

  const [picking, setPicking] = useState(false);
  useEffect(() => {
    if (!visible) setPicking(false); // reopened sheet starts with the settings
  }, [visible]);
  const language = currentLanguage();
  const chooseLanguage = (next: Language) => {
    if (next !== language) void setLanguage(next);
    setPicking(false);
  };

  // A row's action waits until this sheet is dismissed: iOS can't present a modal while another one closes.
  const pending = useRef<(() => void) | null>(null);
  const timer = useRef<ReturnType<typeof setTimeout> | null>(null);
  const runPending = useCallback(() => {
    if (timer.current) clearTimeout(timer.current);
    timer.current = null;
    const action = pending.current;
    pending.current = null;
    action?.();
  }, []);
  useEffect(
    () => () => {
      if (timer.current) clearTimeout(timer.current);
    },
    [],
  );
  const closeThen = (action: () => void) => {
    pending.current = action;
    onClose();
    if (timer.current) clearTimeout(timer.current);
    timer.current = setTimeout(runPending, AFTER_CLOSE_MS);
  };

  return (
    <Modal
      visible={visible}
      transparent
      animationType="slide"
      onRequestClose={picking ? () => setPicking(false) : onClose}
      onDismiss={runPending}
      statusBarTranslucent
    >
      <View style={styles.backdrop}>
        <Pressable
          style={StyleSheet.absoluteFill}
          onPress={onClose}
          accessible={false}
          importantForAccessibility="no"
          testID={`${testID}-backdrop`}
        />
        <View style={[styles.sheet, { paddingBottom: picking ? 0 : 24 + bottomInset }]} testID={testID} accessibilityViewIsModal>
          <View style={styles.headerRow}>
            {picking && (
              <Pressable
                onPress={() => setPicking(false)}
                accessibilityRole="button"
                accessibilityLabel={t('common:language.back')}
                style={({ pressed }) => [styles.close, pressed && styles.pressed]}
                testID="child-language-back"
              >
                <ChevronLeft color={palette.white} size={22} />
              </Pressable>
            )}
            <Text style={styles.title} accessibilityRole="header">
              {picking ? S.language : S.title}
            </Text>
            <Pressable
              onPress={onClose}
              accessibilityRole="button"
              accessibilityLabel={S.close}
              style={({ pressed }) => [styles.close, pressed && styles.pressed]}
              testID={`${testID}-close`}
            >
              <X color={palette.white} size={20} />
            </Pressable>
          </View>

          {picking ? (
            <>
              <Text style={styles.hint}>{t('common:language.hint')}</Text>
              {/* The bottom padding scrolls along, so a long list visibly continues below the edge. */}
              <ScrollView style={styles.languages} contentContainerStyle={{ paddingBottom: 24 + bottomInset }}>
                <LanguageList languages={languageOptions()} value={language} onSelect={chooseLanguage} tone="dark" testID="child-language" />
              </ScrollView>
            </>
          ) : (
            <>
              <View style={styles.rows}>
                <SettingsRow
                  icon={<Globe color={palette.mint} size={18} />}
                  label={S.language}
                  value={LANGUAGE_NAMES[language]}
                  onPress={() => setPicking(true)}
                  testID="child-language"
                />
              </View>

              <Text style={styles.section}>{S.display.label}</Text>
              <MediaDisplaySwitch
                value={mediaDisplay}
                onChange={(next) => setDisplay.mutate(next)}
                label={S.display.label}
                labels={{ video: S.display.video, picture: S.display.picture }}
                tone="dark"
                disabled={setDisplay.isPending}
                testID="child-media-display"
              />
              <Text style={styles.hint} testID="child-media-display-hint">
                {mediaDisplay === 'picture' ? S.display.hintPicture : S.display.hintVideo}
              </Text>
              {setDisplay.isError && (
                <Text style={styles.error} testID="child-media-display-error" accessibilityLiveRegion="polite">
                  {S.display.error}
                </Text>
              )}

              {(album || careGuide || facts || wishes || realPet || story) && (
                <View style={styles.rows}>
                  {album && (
                    <SettingsRow
                      icon={<Images color={palette.mint} size={18} />}
                      label={album.label}
                      onPress={() => {
                        onClose();
                        album.onOpen();
                      }}
                      testID="hud-album-open"
                    />
                  )}
                  {story && (
                    <SettingsRow
                      icon={<Sparkles color={palette.mint} size={18} />}
                      label={story.label}
                      hint={story.hint}
                      onPress={() => {
                        onClose();
                        story.onOpen();
                      }}
                      testID="hud-story-open"
                    />
                  )}
                  {careGuide && (
                    <SettingsRow
                      icon={<CircleQuestionMark color={palette.mint} size={18} />}
                      label={careGuide.label}
                      hint={careGuide.hint}
                      onPress={() => closeThen(careGuide.onOpen)}
                      testID="hud-care-guide-open"
                    />
                  )}
                  {facts && (
                    <SettingsRow
                      icon={<BookOpen color={palette.mint} size={18} />}
                      label={facts.label}
                      accessibilityLabel={facts.accessibilityLabel}
                      hint={facts.hint}
                      unread={facts.unread}
                      onPress={() => {
                        onClose();
                        facts.onOpen();
                      }}
                      testID="hud-facts-row"
                    />
                  )}
                  {wishes && (
                    <SettingsRow
                      icon={<Gift color={palette.mint} size={18} />}
                      label={wishes.label}
                      hint={wishes.hint}
                      onPress={() => closeThen(wishes.onOpen)}
                      testID="hud-wishes-open"
                    />
                  )}
                  {realPet && (
                    <SettingsRow
                      icon={<Home color={palette.mint} size={18} />}
                      label={realPet.label}
                      hint={realPet.hint}
                      onPress={() => closeThen(realPet.onOpen)}
                      testID="hud-real-pet-open"
                    />
                  )}
                </View>
              )}

              {exit && (
                <Pressable
                  accessibilityRole="button"
                  accessibilityLabel={exit.label}
                  onPress={() => closeThen(exit.onPress)}
                  style={({ pressed }) => [styles.exit, pressed && styles.pressed]}
                  testID="hud-logout"
                >
                  <LogOut color={palette.n400} size={16} />
                  <Text style={styles.exitText}>{exit.label}</Text>
                </Pressable>
              )}

              {connection && (
                <View style={styles.connection} accessible accessibilityLabel={connection.text} testID="child-ws-status">
                  <View style={[styles.connectionDot, styles[`ws_${connection.tone}`]]} testID={`child-ws-status-${connection.tone}`} />
                  <Text style={styles.version}>{connection.text}</Text>
                </View>
              )}

              {/* Read-only app version (David 2026-10-29) — no copy, no update button: the child can't act on it. */}
              {versionLine && (
                <Text
                  style={styles.version}
                  accessibilityLabel={t('common:appVersion.childA11y', { line: versionLine })}
                  testID="child-app-version"
                >
                  {versionLine}
                </Text>
              )}
            </>
          )}
        </View>
      </View>
    </Modal>
  );
}

interface SettingsRowProps {
  icon: ReactNode;
  label: string;
  /** Screen-reader label when it differs from the visible label (e.g. mentions unread facts). */
  accessibilityLabel?: string;
  hint?: string;
  /** Current value, muted, before the chevron. */
  value?: string;
  /** Raspberry dot before the chevron. */
  unread?: boolean;
  onPress: () => void;
  testID: string;
}

function SettingsRow({ icon, label, accessibilityLabel, hint, value, unread = false, onPress, testID }: SettingsRowProps) {
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={accessibilityLabel ?? (value !== undefined ? `${label}: ${value}` : label)}
      accessibilityHint={hint}
      onPress={onPress}
      style={({ pressed }) => [styles.row, pressed && styles.pressed]}
      testID={testID}
    >
      <View style={styles.rowIcon}>{icon}</View>
      <Text style={styles.rowLabel} numberOfLines={1}>
        {label}
      </Text>
      {value !== undefined && <Text style={styles.rowValue}>{value}</Text>}
      {unread && <View style={styles.unreadDot} testID={`${testID}-unread`} />}
      <ChevronRight color={alpha(palette.white, 0.5)} size={18} />
    </Pressable>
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
    gap: 12,
  },
  headerRow: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  title: { flex: 1, color: palette.white, fontSize: 20, letterSpacing: tightTracking(20), fontFamily: fonts.display },
  section: { color: palette.white, fontSize: 15, fontWeight: '700', marginTop: 4 },
  close: {
    width: MIN_TOUCH,
    height: MIN_TOUCH,
    borderRadius: MIN_TOUCH / 2,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: alpha(palette.white, 0.1),
  },
  languages: { flexGrow: 0, flexShrink: 1 },
  hint: { color: palette.n400, fontSize: 13 },
  error: { color: palette.danger, fontSize: 13 },
  rows: {
    marginTop: 4,
    borderRadius: radius.card,
    borderWidth: 1,
    borderColor: dark.glassBorder,
    backgroundColor: alpha(palette.white, 0.06),
    overflow: 'hidden',
  },
  row: { minHeight: MIN_TOUCH + 8, flexDirection: 'row', alignItems: 'center', gap: 12, paddingHorizontal: 14 },
  rowIcon: {
    width: 32,
    height: 32,
    borderRadius: 16,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: alpha(palette.mint, 0.12),
  },
  rowLabel: { flex: 1, color: palette.white, fontSize: 15, fontWeight: '600' },
  rowValue: { color: palette.n400, fontSize: 15 },
  // Secondary, quiet exit at the bottom (brand: danger red is for real errors, not for signing out).
  exit: {
    minHeight: MIN_TOUCH,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    marginTop: 4,
    borderRadius: radius.pill,
    borderWidth: 1,
    borderColor: dark.glassBorder,
  },
  exitText: { color: palette.n400, fontSize: 15, fontWeight: '600' },
  unreadDot: { width: 9, height: 9, borderRadius: 5, backgroundColor: palette.raspberry },
  connection: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 6 },
  connectionDot: { width: 6, height: 6, borderRadius: 3 },
  ws_live: { backgroundColor: palette.okDark },
  ws_connecting: { backgroundColor: palette.warnDark },
  ws_polling: { backgroundColor: palette.n500 },
  version: { color: alpha(palette.n400, 0.7), fontSize: 11, textAlign: 'center', fontVariant: ['tabular-nums'] },
  pressed: { opacity: 0.8 },
});
