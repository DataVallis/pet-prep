/**
 * M6-C08 (CHAPTERS_SPEC §4a.1) — »Zaključi zgodbo« in the child detail: shown once the chapter is
 * over for every child of the pet; afterwards it carries the chosen path (which can be changed) or,
 * for a finished story, the way to the memories. `memories` = finished pets this child cared for
 * before the current one.
 */

import { Pressable, StyleSheet, View } from 'react-native';
import { ChevronRight, Sparkles } from 'lucide-react-native';

import { Card, PARENT_COLORS as C, SectionTitle } from '@/components/parent/ParentUi';
import PetThumbnail from '@/components/parent/PetThumbnail';
import { Text } from '@/components/ui/Text';
import { t } from '@/i18n';
import type { FamilyPet } from '@/modules/family/family';
import { normalizePetMedia } from '@/modules/petMedia/petMedia';
import { petLabel } from '@/modules/petName/petName';
import { storyTitle } from '@/modules/story/story';
import { MIN_TOUCH, fonts, palette, radius, tightTracking } from '@/theme';

interface StoryEntryCardProps {
  pet: FamilyPet | null;
  onOpen: (petId: number) => void;
  testID?: string;
}

export default function StoryEntryCard({ pet, onOpen, testID = 'story-entry' }: StoryEntryCardProps) {
  if (pet === null || (pet.story.status !== 'available' && pet.story.status !== 'finished')) return null;
  const finished = pet.story.status === 'finished';
  const path = pet.story.path;
  return (
    <Card testID={testID}>
      <View style={styles.header}>
        <View style={styles.badge}>
          <Sparkles color={C.text} size={20} />
        </View>
        <Text style={styles.title} accessibilityRole="header">
          {finished ? t('story:memories.finished') : storyTitle(pet.caretakers.length)}
        </Text>
      </View>
      <Text style={styles.body}>
        {finished
          ? t('story:memories.finishedBody')
          : path !== null
            ? t('story:entry.chosen', { path: t(`story:paths.${path}.title`) })
            : t('story:entry.body')}
      </Text>
      <Pressable
        onPress={() => onOpen(pet.id)}
        style={({ pressed }) => [styles.button, pressed && styles.pressed]}
        accessibilityRole="button"
        testID={`${testID}-open`}
      >
        <Text style={styles.buttonText}>
          {finished ? t('story:memories.open') : path !== null ? t('story:entry.openButton') : t('story:entry.button')}
        </Text>
      </Pressable>
    </Card>
  );
}

export function MemoriesCard({ pets, onOpen, testID = 'memories' }: { pets: readonly FamilyPet[]; onOpen: (petId: number) => void; testID?: string }) {
  if (pets.length === 0) return null;
  return (
    <Card testID={testID}>
      <SectionTitle>{t('story:memories.title')}</SectionTitle>
      {pets.map((pet) => (
        <Pressable
          key={pet.id}
          onPress={() => onOpen(pet.id)}
          style={({ pressed }) => [styles.row, pressed && styles.pressed]}
          accessibilityRole="button"
          accessibilityLabel={t('story:memories.openA11y', { pet: petLabel(pet) })}
          testID={`${testID}-${pet.id}`}
        >
          <PetThumbnail media={normalizePetMedia(pet.media)} size={44} species={pet.species} testID={`${testID}-thumb-${pet.id}`} />
          <Text style={styles.rowText}>{petLabel(pet)}</Text>
          <ChevronRight color={C.muted} size={18} />
        </Pressable>
      ))}
    </Card>
  );
}

const styles = StyleSheet.create({
  header: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  badge: { width: 40, height: 40, borderRadius: radius.pill, alignItems: 'center', justifyContent: 'center', backgroundColor: palette.mint },
  title: { flex: 1, fontFamily: fonts.displayBold, fontSize: 18, letterSpacing: tightTracking(18), color: C.text },
  body: { fontSize: 15, lineHeight: 21, color: C.text },
  button: { minHeight: 48, borderRadius: radius.button, alignItems: 'center', justifyContent: 'center', backgroundColor: C.accent, paddingHorizontal: 16 },
  buttonText: { fontSize: 15, fontWeight: '700', color: palette.white },
  row: { minHeight: MIN_TOUCH, flexDirection: 'row', alignItems: 'center', gap: 12 },
  rowText: { flex: 1, fontSize: 15, fontWeight: '600', color: C.text },
  pressed: { opacity: 0.85 },
});
