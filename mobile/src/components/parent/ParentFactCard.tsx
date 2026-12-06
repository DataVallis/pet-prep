/**
 * M5-R09d »Ali ste vedeli?« card on the parent dashboard (DID_YOU_KNOW_SPEC §4.1): a calm white
 * card under the children — pet picture, »ALI STE VEDELI?«, breed · category, the fact (16 px),
 * source, »Vodnik po pasmi« (graphite) and »Naslednja«. Never a window, never a push: the parent
 * can't miss it, and it never interrupts.
 *
 * Shown only for a pedigree pet of the family with approved facts (never the mutt / domestic cat);
 * several such pets alternate by family day. »Naslednja« marks the shown fact read for the parent
 * and moves to the next unread one; once all are read it keeps cycling. Hidden while loading / on
 * an error — the dashboard never shows an empty or broken card.
 */

import { useMemo, useState } from 'react';
import { Linking, Pressable, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import PetThumbnail from '@/components/parent/PetThumbnail';
import { PARENT_COLORS as C } from '@/components/parent/ParentUi';
import { Text } from '@/components/ui/Text';
import { useMarkParentFactRead, useParentBreedFacts } from '@/hooks/queries/useParentBreedFacts';
import { currentLanguageTag, t } from '@/i18n';
import { categoryLabel } from '@/modules/breedFacts/FactSheet';
import { cardFact, factPets, petForDay } from '@/modules/breedFacts/parentFacts';
import { familyCalendar } from '@/modules/childPet/familyTime';
import type { FamilyOverview } from '@/modules/family/family';
import { normalizePetMedia } from '@/modules/petMedia/petMedia';
import { breedName } from '@/modules/species/species';
import { MIN_TOUCH, fonts, radius, tightTracking } from '@/theme';

export interface ParentFactCardProps {
  family: FamilyOverview;
  onOpenGuide: (petId: number) => void;
  /** Tests: the clock that picks the day's pet. */
  nowMs?: number;
  testID?: string;
}

export default function ParentFactCard({ family, onOpenGuide, nowMs, testID = 'parent-fact-card' }: ParentFactCardProps) {
  const { i18n } = useTranslation();
  void i18n.language; // re-render on a switch
  const lang = currentLanguageTag();
  const pets = useMemo(() => factPets(family.pets), [family.pets]);
  const day = familyCalendar(family.timezone).dateOf(nowMs ?? Date.now());
  const factPet = petForDay(pets, day);
  const list = useParentBreedFacts(factPet?.breed ?? null, lang);
  const markRead = useMarkParentFactRead();
  // Skipped with »Naslednja« in this session, per breed (a day switch to another pet keeps its own).
  const [skipped, setSkipped] = useState<Record<string, number[]>>({});
  const familyPet = factPet === null ? null : (family.pets.find((p) => p.id === factPet.id) ?? null);
  const petMediaRaw = familyPet?.media;
  const media = useMemo(() => normalizePetMedia(petMediaRaw), [petMediaRaw]);

  if (factPet === null || familyPet === null) return null;
  const facts = list.data?.facts ?? [];
  const fact = cardFact(facts, skipped[factPet.breed] ?? []);
  if (fact === null) return null;

  const breed = breedName(factPet.breed, factPet.species);
  const next = () => {
    if (!fact.read) markRead.mutate({ id: fact.id });
    setSkipped((s) => ({ ...s, [factPet.breed]: [...(s[factPet.breed] ?? []).filter((id) => id !== fact.id), fact.id] }));
  };
  const sourceUrl = fact.source_url;

  return (
    <View style={styles.card} testID={testID}>
      <View style={styles.top}>
        <PetThumbnail media={media} size={56} species={factPet.species} testID={`${testID}-pet`} />
        <View style={styles.topText}>
          <Text style={styles.eyebrow}>{t('facts:parent.cardEyebrow')}</Text>
          <Text style={styles.meta} testID={`${testID}-meta`}>
            {t('facts:parent.cardMeta', { breed, category: categoryLabel(fact.category) })}
          </Text>
        </View>
      </View>
      <Text style={styles.title} testID={`${testID}-title`}>
        {fact.title}
      </Text>
      {fact.why !== null && <Text style={styles.why}>{fact.why}</Text>}
      {fact.not_vet_reviewed && (
        <Text style={styles.vetNote} testID={`${testID}-vet-note`}>
          {t('facts:parent.vetNote')}
        </Text>
      )}
      {sourceUrl ? (
        <Text
          style={[styles.source, styles.link]}
          accessibilityRole="link"
          accessibilityHint={t('facts:parent.openSource')}
          onPress={() => void Linking.openURL(sourceUrl).catch(() => undefined)}
          testID={`${testID}-source`}
        >
          {t('facts:parent.source', { source: fact.source_name })}
        </Text>
      ) : (
        <Text style={styles.source} testID={`${testID}-source`}>
          {t('facts:parent.source', { source: fact.source_name })}
        </Text>
      )}
      <View style={styles.buttons}>
        <Pressable
          onPress={() => onOpenGuide(factPet.id)}
          accessibilityRole="button"
          accessibilityLabel={t('facts:parent.guideButtonA11y', { breed })}
          style={({ pressed }) => [styles.primary, pressed && styles.pressed]}
          testID={`${testID}-guide`}
        >
          <Text style={styles.primaryText}>{t('facts:parent.guideButton')}</Text>
        </Pressable>
        {facts.length > 1 && (
          <Pressable
            onPress={next}
            accessibilityRole="button"
            accessibilityHint={t('facts:parent.nextA11y')}
            style={({ pressed }) => [styles.secondary, pressed && styles.pressed]}
            testID={`${testID}-next`}
          >
            <Text style={styles.secondaryText}>{t('facts:parent.next')}</Text>
          </Pressable>
        )}
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  card: {
    backgroundColor: C.card,
    borderRadius: radius.card,
    borderWidth: 1,
    borderColor: C.border,
    padding: 16,
    gap: 10,
  },
  top: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  topText: { flex: 1, minWidth: 0, gap: 2 },
  eyebrow: { color: C.link, fontSize: 12, fontWeight: '700', letterSpacing: 1.2 },
  meta: { color: C.muted, fontSize: 13, fontWeight: '600' },
  title: { color: C.text, fontSize: 16, lineHeight: 22, fontFamily: fonts.display, letterSpacing: tightTracking(16) },
  why: { color: C.muted, fontSize: 14, lineHeight: 20 },
  vetNote: { color: C.yellowText, fontSize: 13, lineHeight: 18 },
  source: { color: C.faint, fontSize: 12 },
  link: { color: C.link, textDecorationLine: 'underline' },
  buttons: { flexDirection: 'row', gap: 10, marginTop: 4 },
  primary: {
    flex: 1,
    minHeight: MIN_TOUCH,
    borderRadius: radius.button,
    backgroundColor: C.accent,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 12,
  },
  primaryText: { color: C.card, fontSize: 15, fontWeight: '700' },
  secondary: {
    minHeight: MIN_TOUCH,
    borderRadius: radius.button,
    backgroundColor: C.divider,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 18,
  },
  secondaryText: { color: C.text, fontSize: 15, fontWeight: '700' },
  pressed: { opacity: 0.8 },
});
