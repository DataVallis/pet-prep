/**
 * M6-C08 (CHAPTERS_SPEC §4a) — the child's »Vajina zgodba« and »Spomini«: the story of the pet it
 * cares for once a chapter is over, and the finished stories, whose pictures and videos stay.
 *
 *  - over the HUD (`onClose` given, from the settings sheet) — an in-screen layer like the album;
 *  - instead of the lock while the child's only pet is in the memories (`LockedScreen`, no
 *    `onClose`): the parent exit link stays, a new pet from the parent replaces the screen.
 *
 * Never the parent's choice, a price or a score. Certificates open outside the app, so only behind
 * the parental gate (as `ChildCertificateSheet`).
 */

import { useCallback, useContext, useEffect, useRef, useState } from 'react';
import { ActivityIndicator, BackHandler, Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { SafeAreaInsetsContext } from 'react-native-safe-area-context';
import { ChevronLeft, ChevronRight, X } from 'lucide-react-native';

import ParentalGate from '@/components/ParentalGate';
import ParentExitLink from '@/components/ParentExitLink';
import PetAlbum, { TileBackdrop } from '@/components/PetAlbum';
import StoryView from '@/components/StoryView';
import { Text } from '@/components/ui/Text';
import { useChildStories, useStoryCertificate, useStoryRefresh } from '@/hooks/queries/useStory';
import { t, tSpecies } from '@/i18n';
import { useParentalGate } from '@/modules/parentalGate/useParentalGate';
import { petLabel } from '@/modules/petName/petName';
import { storyPeriod, storyTitle, type Story, type StoryCertificate } from '@/modules/story/story';
import { MIN_TOUCH, fonts, palette, radius, tightTracking } from '@/theme';

interface ChildMemoriesScreenProps {
  /** Missing = the memories stand instead of the lock (nothing to go back to). */
  onClose?: () => void;
  timeZone: string | null;
  /** The child's »Prikaz: Video / Slika«. */
  mode?: 'video' | 'picture';
  testID?: string;
}

const label = (story: Story): string => petLabel({ name: story.petName, breed_type: story.breedType, species: story.species });

export default function ChildMemoriesScreen({ onClose, timeZone, mode, testID = 'child-memories' }: ChildMemoriesScreenProps) {
  const insets = useContext(SafeAreaInsetsContext) ?? { top: 0, bottom: 0 };
  const query = useChildStories();
  const stories = query.data ?? [];
  const [selectedId, setSelectedId] = useState<number | null>(null);
  const [albumOpen, setAlbumOpen] = useState(false);
  const story = stories.length === 1 ? stories[0] : (stories.find((s) => s.petId === selectedId) ?? null);
  const inList = story === null || stories.length === 1;

  const refetch = query.refetch;
  const refresh = useStoryRefresh(refetch);
  const pdf = useStoryCertificate(useCallback(async () => (await refetch()).data ?? [], [refetch]));
  const wanted = useRef<StoryCertificate | null>(null);
  const gate = useParentalGate({ onPass: () => wanted.current !== null && pdf.open(wanted.current) });

  const back = useRef<(() => void) | undefined>(undefined);
  back.current = inList ? onClose : () => setSelectedId(null);
  useEffect(() => {
    // The album has its own handler (registered later → asked first).
    const sub = BackHandler.addEventListener('hardwareBackPress', () => {
      if (back.current === undefined) return false;
      back.current();
      return true;
    });
    return () => sub.remove();
  }, []);

  const title = story !== null && !story.inMemories ? storyTitle(story.childrenCount) : t('story:child.memories');

  return (
    <View style={styles.root} testID={testID} accessibilityViewIsModal>
      <ParentalGate {...gate.props} />
      <View
        style={styles.flex}
        importantForAccessibility={albumOpen ? 'no-hide-descendants' : 'auto'}
        accessibilityElementsHidden={albumOpen}
      >
        <View style={[styles.header, { paddingTop: insets.top + 12 }]}>
          {!inList && (
            <Pressable onPress={() => setSelectedId(null)} style={styles.icon} accessibilityRole="button" accessibilityLabel={t('story:child.all')} testID={`${testID}-back`}>
              <ChevronLeft color={palette.white} size={24} />
            </Pressable>
          )}
          <Text style={styles.title} accessibilityRole="header">
            {title}
          </Text>
          {onClose !== undefined && (
            <Pressable onPress={onClose} style={styles.icon} accessibilityRole="button" accessibilityLabel={t('story:child.close')} testID={`${testID}-close`}>
              <X color={palette.white} size={22} />
            </Pressable>
          )}
        </View>
        <ScrollView contentContainerStyle={[styles.content, { paddingBottom: insets.bottom + 32 }]}>
          {query.data === undefined ? (
            query.isError ? (
              <View style={styles.note} testID={`${testID}-error`}>
                <Text style={styles.body}>{t('story:child.error')}</Text>
                <Pressable onPress={() => void refetch()} style={({ pressed }) => [styles.button, pressed && styles.pressed]} accessibilityRole="button" testID={`${testID}-retry`}>
                  <Text style={styles.buttonText}>{t('story:child.retry')}</Text>
                </Pressable>
              </View>
            ) : (
              <ActivityIndicator color={palette.mint} style={styles.loading} testID={`${testID}-loading`} />
            )
          ) : story !== null ? (
            <>
              {story.inMemories && (
                <View style={styles.note} testID={`${testID}-finished`}>
                  <Text style={styles.noteTitle}>{t('story:child.finishedTitle')}</Text>
                  <Text style={styles.body}>{tSpecies('story:child.finishedBody', story.species)}</Text>
                </View>
              )}
              <StoryView
                story={story}
                tone="dark"
                timeZone={timeZone}
                onOpenAlbum={() => setAlbumOpen(true)}
                onMediaExpired={refresh}
                onOpenCertificate={(certificate) => {
                  wanted.current = certificate;
                  gate.open();
                }}
                certificateBusy={pdf.opening}
                certificateFailed={pdf.failed}
              />
            </>
          ) : stories.length === 0 ? (
            <Text style={styles.body} testID={`${testID}-empty`}>
              {t('story:child.empty')}
            </Text>
          ) : (
            stories.map((s) => (
              <Pressable
                key={s.petId}
                onPress={() => setSelectedId(s.petId)}
                style={({ pressed }) => [styles.row, pressed && styles.pressed]}
                accessibilityRole="button"
                accessibilityLabel={t('story:child.openStory', { pet: label(s) })}
                testID={`${testID}-pet-${s.petId}`}
              >
                <View style={styles.thumb}>
                  <TileBackdrop url={s.media.referenceImageUrl} kind="photo" onExpired={refresh} testID={`${testID}-thumb-${s.petId}`} />
                </View>
                <View style={styles.flex}>
                  <Text style={styles.rowTitle}>{label(s)}</Text>
                  <Text style={styles.muted}>{s.inMemories ? storyPeriod(s) : storyTitle(s.childrenCount)}</Text>
                </View>
                <ChevronRight color={palette.n400} size={20} />
              </Pressable>
            ))
          )}
          {onClose === undefined && (
            <View style={styles.exit}>
              <ParentExitLink testID="memories-parent-exit" />
            </View>
          )}
        </ScrollView>
      </View>
      {albumOpen && story !== null && (
        <PetAlbum
          media={story.media}
          title={story.petName ?? undefined}
          species={story.species}
          growth={story.growth}
          timeZone={timeZone}
          mode={mode}
          onClose={() => setAlbumOpen(false)}
          onMediaExpired={refresh}
          onGrowthExpired={refresh}
          testID={`${testID}-album`}
        />
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  root: { ...StyleSheet.absoluteFill, zIndex: 50, backgroundColor: palette.graphite },
  flex: { flex: 1 },
  header: { flexDirection: 'row', alignItems: 'center', gap: 8, paddingHorizontal: 16, paddingBottom: 12 },
  icon: { width: MIN_TOUCH, height: MIN_TOUCH, alignItems: 'center', justifyContent: 'center' },
  title: { flex: 1, fontFamily: fonts.display, fontSize: 24, letterSpacing: tightTracking(24), color: palette.white },
  content: { gap: 14, paddingHorizontal: 16 },
  loading: { marginTop: 48 },
  note: { gap: 6, padding: 16, borderRadius: radius.card, backgroundColor: palette.n850 },
  noteTitle: { fontFamily: fonts.displayBold, fontSize: 18, letterSpacing: tightTracking(18), color: palette.mint },
  body: { fontSize: 16, lineHeight: 23, color: palette.fog },
  muted: { fontSize: 13, lineHeight: 18, color: palette.n400 },
  button: { minHeight: MIN_TOUCH, marginTop: 6, alignItems: 'center', justifyContent: 'center', borderRadius: radius.button, backgroundColor: palette.mint },
  buttonText: { fontSize: 15, fontWeight: '700', color: palette.graphite },
  row: { flexDirection: 'row', alignItems: 'center', gap: 12, padding: 12, borderRadius: radius.card, backgroundColor: palette.n850 },
  thumb: { width: 64, height: 64, borderRadius: radius.button, overflow: 'hidden' },
  rowTitle: { fontSize: 16, fontWeight: '700', color: palette.white },
  exit: { alignItems: 'center', paddingTop: 12 },
  pressed: { opacity: 0.85 },
});
