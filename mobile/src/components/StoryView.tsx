/**
 * M6-C08 (CHAPTERS_SPEC §4a.2) — the story of one pet: its picture, the time together, walks (a
 * cat's games), »how it grew«, the finished chapters with their certificates and the way to all
 * pictures and videos. Shared by the parent's screen (light) and the child's memories (dark).
 *
 * Shows only what the server already has: a missing picture is left out, a zero is not shown and a
 * chapter without a certificate is simply a finished chapter (no score, no reason).
 */

import { useMemo } from 'react';
import { ActivityIndicator, Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { Award, Check, Images } from 'lucide-react-native';

import { TileBackdrop } from '@/components/PetAlbum';
import { Text } from '@/components/ui/Text';
import { t, tSpecies } from '@/i18n';
import { hasAlbum } from '@/modules/petMedia/album';
import { growthViewerItems, hasGrowthSection } from '@/modules/petMedia/growth';
import { petLabel } from '@/modules/petName/petName';
import { chapterTitle, storyFacts, storyPeriod, type Story, type StoryCertificate } from '@/modules/story/story';
import { MIN_TOUCH, alpha, dark, fonts, light, palette, radius, tightTracking } from '@/theme';

interface StoryViewProps {
  story: Story;
  tone: 'light' | 'dark';
  timeZone: string | null;
  onOpenAlbum: () => void;
  onMediaExpired: () => void;
  onOpenCertificate: (certificate: StoryCertificate) => void;
  certificateBusy: boolean;
  certificateFailed: boolean;
  testID?: string;
}

export default function StoryView({
  story,
  tone,
  timeZone,
  onOpenAlbum,
  onMediaExpired,
  onOpenCertificate,
  certificateBusy,
  certificateFailed,
  testID = 'story',
}: StoryViewProps) {
  const child = tone === 'dark';
  const c = child ? DARK : LIGHT;
  const growth = useMemo(
    () => (hasGrowthSection(story.growth) ? growthViewerItems(story.growth, timeZone, story.species) : []),
    [story.growth, story.species, timeZone],
  );
  const period = storyPeriod(story);
  const facts = storyFacts(story);

  return (
    <View style={styles.root} testID={testID}>
      <View style={[styles.card, { backgroundColor: c.surface, borderColor: c.border }]}>
        {story.media.referenceImageUrl !== null && (
          <View style={styles.hero}>
            <TileBackdrop url={story.media.referenceImageUrl} kind="photo" onExpired={onMediaExpired} testID={`${testID}-hero`} />
          </View>
        )}
        <Text style={[styles.name, { color: c.ink }]} testID={`${testID}-pet`}>
          {petLabel({ name: story.petName, breed_type: story.breedType, species: story.species })}
        </Text>
        {period !== null && <Text style={[styles.muted, { color: c.muted }]}>{period}</Text>}
        {facts.length > 0 && (
          <View style={styles.facts} testID={`${testID}-facts`}>
            {facts.map((fact) => (
              <Text key={fact} style={[styles.fact, { color: c.ink, backgroundColor: c.chip }]}>
                {fact}
              </Text>
            ))}
          </View>
        )}
        {hasAlbum(story.media) && (
          <Pressable
            onPress={onOpenAlbum}
            accessibilityRole="button"
            style={({ pressed }) => [styles.album, { borderColor: c.border }, pressed && styles.pressed]}
            testID={`${testID}-album`}
          >
            <Images color={c.accent} size={18} />
            <Text style={[styles.albumText, { color: c.accent }]}>{t('story:view.album')}</Text>
          </Pressable>
        )}
      </View>

      {growth.length > 0 && (
        <View style={[styles.card, { backgroundColor: c.surface, borderColor: c.border }]} testID={`${testID}-growth`}>
          <Text style={[styles.section, { color: c.ink }]} accessibilityRole="header">
            {tSpecies('pet:growth.section', story.species)}
          </Text>
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.strip}>
            {growth.map((item) => (
              <Pressable
                key={item.id}
                onPress={onOpenAlbum}
                accessibilityRole="button"
                accessibilityLabel={item.label}
                style={({ pressed }) => [styles.growthItem, pressed && styles.pressed]}
              >
                <View style={styles.growthPicture}>
                  <TileBackdrop url={item.url} kind="photo" onExpired={onMediaExpired} testID={`${testID}-${item.id}`} />
                </View>
                <Text style={[styles.growthLabel, { color: c.ink }]} numberOfLines={2}>
                  {item.label}
                </Text>
                {item.dateLabel !== null && <Text style={[styles.small, { color: c.muted }]}>{item.dateLabel}</Text>}
              </Pressable>
            ))}
          </ScrollView>
        </View>
      )}

      {story.chapters.length > 0 && (
        <View style={[styles.card, { backgroundColor: c.surface, borderColor: c.border }]} testID={`${testID}-chapters`}>
          <Text style={[styles.section, { color: c.ink }]} accessibilityRole="header">
            {t('story:view.chapters')}
          </Text>
          {story.chapters.map((chapter) => {
            const title = chapterTitle(chapter.chapter);
            if (title === null) return null;
            return (
              <View key={chapter.chapter} style={styles.chapter} testID={`${testID}-chapter-${chapter.chapter}`}>
                <View style={styles.chapterRow}>
                  <View style={styles.check}>
                    <Check color={palette.graphite} size={14} />
                  </View>
                  <Text style={[styles.chapterTitle, { color: c.ink }]}>{title}</Text>
                </View>
                {chapter.certificates.map((certificate) => {
                  const label = certificate.childName ?? '';
                  return (
                    <View key={certificate.id} style={styles.certificate} testID={`${testID}-certificate-${certificate.id}`}>
                      <Award color={c.accent} size={18} />
                      <View style={styles.flex}>
                        <Text style={[styles.body, { color: c.ink }]}>{t('story:view.certificateOf', { name: label })}</Text>
                        {!certificate.generated && (
                          <Text style={[styles.small, { color: c.muted }]}>
                            {child ? t('story:child.certificateToCreate') : t('story:view.certificateToCreate')}
                          </Text>
                        )}
                      </View>
                      {certificate.generated && (
                        <Pressable
                          onPress={() => onOpenCertificate(certificate)}
                          disabled={certificateBusy}
                          accessibilityRole="button"
                          accessibilityLabel={t('story:view.openCertificateA11y', { name: label })}
                          accessibilityState={{ disabled: certificateBusy, busy: certificateBusy }}
                          style={({ pressed }) => [styles.open, { borderColor: c.border }, pressed && styles.pressed]}
                          testID={`${testID}-certificate-${certificate.id}-open`}
                        >
                          {certificateBusy ? (
                            <ActivityIndicator color={c.accent} />
                          ) : (
                            <Text style={[styles.openText, { color: c.accent }]}>{t('story:view.openCertificate')}</Text>
                          )}
                        </Pressable>
                      )}
                    </View>
                  );
                })}
              </View>
            );
          })}
          {certificateFailed && (
            <Text style={[styles.body, { color: c.danger }]} accessibilityRole="alert" testID={`${testID}-certificate-error`}>
              {child ? t('story:child.openError') : t('story:view.openError')}
            </Text>
          )}
        </View>
      )}
    </View>
  );
}

const LIGHT = {
  surface: light.surface,
  border: light.border,
  ink: light.ink,
  muted: light.inkMuted,
  accent: light.mintText,
  chip: light.surfaceMuted,
  danger: light.danger,
};
const DARK = {
  surface: dark.surface,
  border: dark.border,
  ink: dark.ink,
  muted: dark.inkMuted,
  accent: dark.mintText,
  chip: alpha(palette.white, 0.08),
  danger: dark.danger,
};

const styles = StyleSheet.create({
  root: { gap: 14 },
  flex: { flex: 1 },
  card: { gap: 10, padding: 16, borderRadius: radius.card, borderWidth: 1 },
  hero: { width: '100%', aspectRatio: 0.95, borderRadius: radius.button, overflow: 'hidden' },
  name: { fontFamily: fonts.displayBold, fontSize: 20, letterSpacing: tightTracking(20) },
  muted: { fontSize: 14, lineHeight: 20 },
  small: { fontSize: 12, lineHeight: 17 },
  body: { fontSize: 15, lineHeight: 21 },
  facts: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  fact: { fontSize: 14, fontWeight: '700', paddingHorizontal: 12, paddingVertical: 6, borderRadius: radius.button, overflow: 'hidden' },
  album: {
    minHeight: MIN_TOUCH,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    borderRadius: radius.button,
    borderWidth: 1,
  },
  albumText: { fontSize: 15, fontWeight: '700' },
  section: { fontFamily: fonts.displayBold, fontSize: 17, letterSpacing: tightTracking(17) },
  strip: { gap: 12 },
  growthItem: { width: 132, gap: 4 },
  growthPicture: { width: 132, height: 165, borderRadius: radius.button, overflow: 'hidden' },
  growthLabel: { fontSize: 13, fontWeight: '700' },
  chapter: { gap: 8 },
  chapterRow: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  check: { width: 22, height: 22, borderRadius: 11, alignItems: 'center', justifyContent: 'center', backgroundColor: palette.mint },
  chapterTitle: { flex: 1, fontSize: 15, fontWeight: '700' },
  certificate: { flexDirection: 'row', alignItems: 'center', gap: 10, paddingLeft: 32 },
  open: { minHeight: MIN_TOUCH, minWidth: 72, paddingHorizontal: 12, alignItems: 'center', justifyContent: 'center', borderRadius: radius.button, borderWidth: 1 },
  openText: { fontSize: 14, fontWeight: '700' },
  pressed: { opacity: 0.85 },
});
