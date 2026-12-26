/**
 * M6-C08 (CHAPTERS_SPEC §4a) — the parent's closing screen »Vajina zgodba«: the pet's story
 * (`StoryView`) and »Kako želite naprej?« with four paths.
 *
 *  - »Dobili smo pravega ljubljenčka«, »Še vadimo«, »Zaenkrat je dovolj« are saved at once and can
 *    be changed here any time (the first and the third stop the reminders on the server);
 *  - »Zaključimo zgodbo« is final (David 2026-12-26): its own step suggests talking with the child
 *    first, says what happens (all children of a shared pet, paid chapters that can't be started
 *    any more) and needs the »I understand« tick. The pet moves to the memories; nothing is deleted.
 *
 * Opens from the child detail, and once by itself after the last chapter (`autoOpened` → the server
 * is told, so it never does that again). A finished story shows only the memories and the way to a
 * new pet. Parent only; the child sees the story without the paths.
 */

import { useCallback, useEffect, useRef, useState } from 'react';
import { ActivityIndicator, BackHandler, Platform, Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { Check, ChevronLeft, CircleCheck } from 'lucide-react-native';
import { useQueryClient } from '@tanstack/react-query';

import { api } from '@/api/client';
import { Card, ErrorBanner, LoadingBlock, PARENT_COLORS as C } from '@/components/parent/ParentUi';
import PetAlbum from '@/components/PetAlbum';
import StoryView from '@/components/StoryView';
import { Text } from '@/components/ui/Text';
import { useChapterSummary } from '@/hooks/queries/useChapters';
import { useChooseStoryPath, usePetStory, useStoryCertificate, useStoryRefresh } from '@/hooks/queries/useStory';
import { t, tSpecies } from '@/i18n';
import { offerableNext } from '@/modules/chapters/chapters';
import { caretakerNames, type FamilyChild, type FamilyOverview, type FamilyPet } from '@/modules/family/family';
import { parentDashboardKey } from '@/modules/family/live';
import { petZoneOf } from '@/modules/familyZone/familyZone';
import { mapStoryError, STORY_PATHS, storyTitle, type StoryPath } from '@/modules/story/story';
import { MIN_TOUCH, fonts, light, palette, radius, tightTracking } from '@/theme';

interface StoryScreenProps {
  pet: FamilyPet;
  family: FamilyOverview;
  onBack: () => void;
  /** Opened by itself after the last chapter — reported to the server once. */
  autoOpened?: boolean;
  /** »Moj pravi ljubljenček« (prefilled from this pet); missing while the family does not have it. */
  onOpenRealPet?: () => void;
  onOpenChild: (childId: number) => void;
  onAddChild: () => void;
  /** A new pet for a child whose story is finished. */
  onNewPet: (child: FamilyChild) => void;
}

export default function StoryScreen({ pet, family, onBack, autoOpened = false, onOpenRealPet, onOpenChild, onAddChild, onNewPet }: StoryScreenProps) {
  const query = usePetStory(pet.id);
  const choose = useChooseStoryPath(pet.id);
  const queryClient = useQueryClient();
  const page = query.data;
  const story = page?.story ?? null;
  const [albumOpen, setAlbumOpen] = useState(false);
  /** The final step (talk with the child, what happens, »I understand«). */
  const [finishing, setFinishing] = useState(false);
  const [understood, setUnderstood] = useState(false);
  const timeZone = petZoneOf(pet, family.timezone) ?? family.timezone;
  const kids = family.children.filter((c) => pet.caretakers.some((k) => k.child_id === c.id));
  const names = caretakerNames(pet, family);
  const shared = kids.length > 1;

  const refetch = query.refetch;
  const refresh = useStoryRefresh(refetch);
  const pdf = useStoryCertificate(useCallback(async () => [(await refetch()).data?.story ?? null], [refetch]));

  const petId = pet.id;
  useEffect(() => {
    if (!autoOpened) return;
    // A failure is harmless: the screen may open by itself once more on the next launch.
    void api
      .markStoryOpened(petId)
      .then(() => queryClient.invalidateQueries({ queryKey: parentDashboardKey }))
      .catch(() => undefined);
  }, [autoOpened, petId, queryClient]);

  const closeFinish = () => {
    setFinishing(false);
    setUnderstood(false);
  };
  const back = useRef(onBack);
  back.current = finishing ? closeFinish : onBack;
  useEffect(() => {
    // The album has its own handler (registered later → asked first).
    const sub = BackHandler.addEventListener('hardwareBackPress', () => {
      back.current();
      return true;
    });
    return () => sub.remove();
  }, []);

  const scroll = useRef<ScrollView>(null);
  const toTop = () => scroll.current?.scrollTo({ y: 0, animated: false });

  const pick = (path: StoryPath) => {
    if (choose.isPending) return;
    choose.reset();
    if (path === 'finished') {
      setUnderstood(false);
      setFinishing(true);
      toTop();
    } else if (path !== page?.path) {
      choose.mutate({ path });
    }
  };
  const finish = () => {
    if (!understood || choose.isPending) return;
    choose.mutate(
      { path: 'finished', confirmed: true },
      {
        onSuccess: () => {
          closeFinish();
          toTop();
        },
      },
    );
  };

  const error = choose.isError ? (
    <Text style={styles.error} accessibilityRole="alert" testID="story-choose-error">
      {t(`story:errors.${mapStoryError(choose.error)}`)}
    </Text>
  ) : null;

  let body: React.ReactNode;
  if (page === undefined) {
    body = query.isError ? (
      <ErrorBanner text={t('story:error')} retryLabel={t('story:retry')} onRetry={() => void refetch()} testID="story-error" />
    ) : (
      <LoadingBlock text={t('story:loading')} testID="story-loading" />
    );
  } else if (story === null) {
    body = (
      <Text style={styles.body} testID="story-unavailable">
        {t('story:unavailable')}
      </Text>
    );
  } else if (finishing && page.status === 'available') {
    const effects = [
      t('story:finish.leavesHome'),
      t('story:finish.keeps'),
      ...(shared ? [t('story:finish.shared', { names })] : []),
      ...(page.unstartedChapters.length > 0
        ? [t('story:finish.unstarted', { count: page.unstartedChapters.length, chapters: page.unstartedChapters.join(' + ') })]
        : []),
      t('story:finish.final'),
    ];
    body = (
      <Card testID="story-finish">
        <Text style={styles.section} accessibilityRole="header">
          {t('story:finish.title')}
        </Text>
        <Text style={styles.talk} testID="story-finish-talk">
          {shared ? t('story:finish.talkMany') : t('story:finish.talk')}
        </Text>
        {effects.map((line) => (
          <Text key={line} style={styles.body}>
            • {line}
          </Text>
        ))}
        <Pressable
          onPress={() => setUnderstood((v) => !v)}
          style={styles.understand}
          accessibilityRole="checkbox"
          accessibilityState={{ checked: understood }}
          testID="story-finish-understand"
        >
          <View style={[styles.box, understood && styles.boxOn]}>{understood && <Check color={palette.graphite} size={16} />}</View>
          <Text style={[styles.body, styles.flex]}>{t('story:finish.understand')}</Text>
        </Pressable>
        {error}
        <Pressable
          onPress={finish}
          disabled={!understood || choose.isPending}
          style={({ pressed }) => [styles.primary, (!understood || choose.isPending) && styles.disabled, pressed && styles.pressed]}
          accessibilityRole="button"
          accessibilityState={{ disabled: !understood || choose.isPending, busy: choose.isPending }}
          testID="story-finish-confirm"
        >
          {choose.isPending ? <ActivityIndicator color={palette.white} /> : <Text style={styles.primaryText}>{t('story:finish.confirm')}</Text>}
        </Pressable>
        <SecondaryButton text={t('story:finish.cancel')} onPress={closeFinish} testID="story-finish-cancel" />
      </Card>
    );
  } else {
    const finished = page.status === 'finished';
    body = (
      <>
        {finished && (
          <Card testID="story-finished">
            <Text style={styles.section} accessibilityRole="header">
              {t('story:memories.finished')}
            </Text>
            <Text style={styles.body}>{t('story:memories.finishedBody')}</Text>
            {/* Only a child whose current pet is this one (nothing new started yet). */}
            {kids
              .filter((kid) => kid.pet_id === pet.id)
              .map((kid) => (
                <SecondaryButton key={kid.id} text={t('story:memories.newPet', { name: kid.name })} onPress={() => onNewPet(kid)} testID={`story-new-pet-${kid.id}`} />
              ))}
          </Card>
        )}
        <StoryView
          story={story}
          tone="light"
          timeZone={timeZone}
          onOpenAlbum={() => setAlbumOpen(true)}
          onMediaExpired={refresh}
          onOpenCertificate={pdf.open}
          certificateBusy={pdf.opening}
          certificateFailed={pdf.failed}
        />
        {page.status === 'available' && (
          <View style={styles.paths} testID="story-paths">
            <Text style={styles.section} accessibilityRole="header">
              {t('story:paths.title')}
            </Text>
            {shared && (
              <Text style={styles.body} testID="story-shared">
                {t('story:paths.shared', { names })}
              </Text>
            )}
            {STORY_PATHS.map((path) => {
              const chosen = page.path === path;
              const saving = choose.isPending && choose.variables?.path === path;
              return (
                <View key={path} style={[styles.path, chosen && styles.pathChosen]}>
                  <Pressable
                    onPress={() => pick(path)}
                    disabled={choose.isPending}
                    style={({ pressed }) => [styles.pathButton, pressed && styles.pressed]}
                    accessibilityRole="button"
                    accessibilityState={{ selected: chosen, disabled: choose.isPending, busy: saving }}
                    testID={`story-path-${path}`}
                  >
                    <View style={styles.flex}>
                      <Text style={styles.pathTitle}>{t(`story:paths.${path}.title`)}</Text>
                      <Text style={styles.muted}>{t(`story:paths.${path}.body`)}</Text>
                      {chosen && (
                        <Text style={styles.chosen} testID={`story-path-${path}-chosen`}>
                          {t('story:paths.chosen')}
                        </Text>
                      )}
                    </View>
                    {saving ? <ActivityIndicator color={C.accent} /> : chosen ? <CircleCheck color={C.link} size={22} /> : null}
                  </Pressable>
                  {chosen && path === 'real_pet' && (
                    <View style={styles.next}>
                      <Text style={styles.body}>{t('story:done.real_pet')}</Text>
                      {onOpenRealPet && <SecondaryButton text={t('story:done.openRealPet')} onPress={onOpenRealPet} testID="story-open-real-pet" />}
                    </View>
                  )}
                  {chosen && path === 'keep_practising' && (
                    <KeepPractising petId={pet.id} childId={kids[0]?.id ?? null} onOpenChild={onOpenChild} onAddChild={onAddChild} />
                  )}
                  {chosen && path === 'enough' && (
                    <View style={styles.next}>
                      <Text style={styles.body}>{t('story:done.enough')}</Text>
                    </View>
                  )}
                </View>
              );
            })}
            {error}
            <Text style={styles.muted}>{t('story:paths.changeable')}</Text>
          </View>
        )}
      </>
    );
  }

  return (
    <View style={styles.root} testID="story-screen">
      <View
        style={styles.flex}
        importantForAccessibility={albumOpen ? 'no-hide-descendants' : 'auto'}
        accessibilityElementsHidden={albumOpen}
      >
        <View style={styles.header}>
          <Pressable onPress={() => back.current()} hitSlop={10} accessibilityRole="button" accessibilityLabel={t('story:back')} testID="story-back">
            <ChevronLeft color={C.accent} size={26} />
          </Pressable>
          <Text style={styles.title} accessibilityRole="header">
            {page?.status === 'finished' ? t('story:memories.title') : storyTitle(kids.length)}
          </Text>
        </View>
        <ScrollView ref={scroll} style={styles.flex} contentContainerStyle={styles.content}>
          {body}
        </ScrollView>
      </View>
      {albumOpen && story !== null && (
        <PetAlbum
          media={story.media}
          title={story.petName ?? tSpecies('pet:album.parentTitle', story.species)}
          species={story.species}
          growth={story.growth}
          timeZone={timeZone}
          onClose={() => setAlbumOpen(false)}
          onMediaExpired={refresh}
          onGrowthExpired={refresh}
          testID="story-album"
        />
      )}
    </View>
  );
}

/** Path 2: the next chapter while the server offers it, a new challenge with a sibling. */
function KeepPractising({ petId, childId, onOpenChild, onAddChild }: { petId: number; childId: number | null; onOpenChild: (childId: number) => void; onAddChild: () => void }) {
  const next = offerableNext(useChapterSummary(petId).data);
  return (
    <View style={styles.next} testID="story-keep-practising">
      <Text style={styles.body}>{t('story:done.keep_practising')}</Text>
      {next !== null && childId !== null && <SecondaryButton text={t('story:done.nextChapter')} onPress={() => onOpenChild(childId)} testID="story-next-chapter" />}
      <SecondaryButton text={t('story:done.addChild')} onPress={onAddChild} testID="story-add-child" />
      <Text style={styles.muted}>{t('story:done.onePet')}</Text>
    </View>
  );
}

function SecondaryButton({ text, onPress, testID }: { text: string; onPress: () => void; testID: string }) {
  return (
    <Pressable onPress={onPress} style={({ pressed }) => [styles.secondary, pressed && styles.pressed]} accessibilityRole="button" testID={testID}>
      <Text style={styles.secondaryText}>{text}</Text>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, backgroundColor: light.bg },
  flex: { flex: 1 },
  header: {
    paddingTop: Platform.OS === 'ios' ? 56 : 40,
    paddingHorizontal: 16,
    paddingBottom: 14,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    backgroundColor: C.card,
    borderBottomWidth: 1,
    borderBottomColor: C.border,
  },
  title: { flex: 1, fontFamily: fonts.display, fontSize: 22, letterSpacing: tightTracking(22), color: C.text },
  content: { padding: 16, gap: 14, paddingBottom: 40 },
  section: { fontFamily: fonts.displayBold, fontSize: 18, letterSpacing: tightTracking(18), color: C.text },
  talk: { fontSize: 15, lineHeight: 22, color: C.text, padding: 12, borderRadius: radius.button, backgroundColor: C.accentSoft, overflow: 'hidden' },
  body: { fontSize: 15, lineHeight: 21, color: C.text },
  muted: { fontSize: 13, lineHeight: 19, color: C.muted },
  error: { fontSize: 14, lineHeight: 20, color: C.redText },
  understand: { minHeight: MIN_TOUCH, flexDirection: 'row', alignItems: 'center', gap: 12 },
  box: { width: 26, height: 26, borderRadius: 7, borderWidth: 2, borderColor: C.border, alignItems: 'center', justifyContent: 'center' },
  boxOn: { backgroundColor: palette.mint, borderColor: palette.mint },
  paths: { gap: 12 },
  path: { borderRadius: radius.card, borderWidth: 1, borderColor: C.border, backgroundColor: C.card },
  pathChosen: { borderColor: C.accentBorder, borderWidth: 2 },
  pathButton: { minHeight: 56, flexDirection: 'row', alignItems: 'center', gap: 12, padding: 16 },
  pathTitle: { fontSize: 16, fontWeight: '700', color: C.text, marginBottom: 2 },
  chosen: { fontSize: 13, fontWeight: '700', color: C.link, marginTop: 6 },
  next: { gap: 10, paddingHorizontal: 16, paddingBottom: 16 },
  primary: { minHeight: 48, borderRadius: radius.button, alignItems: 'center', justifyContent: 'center', backgroundColor: C.accent, paddingHorizontal: 16 },
  primaryText: { fontSize: 15, fontWeight: '700', color: palette.white },
  secondary: {
    minHeight: MIN_TOUCH,
    borderRadius: radius.button,
    borderWidth: 1,
    borderColor: C.border,
    backgroundColor: C.card,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 16,
  },
  secondaryText: { fontSize: 15, fontWeight: '700', color: C.accent },
  disabled: { opacity: 0.5 },
  pressed: { opacity: 0.85 },
});
