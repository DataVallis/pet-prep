/**
 * M5-R09d »Vodnik po pasmi« — the parent's breed guide (DID_YOU_KNOW_SPEC §4.2), light theme, a
 * full-screen overlay of the parent dashboard (opened from the »Ali ste vedeli?« card or the
 * »O pasmi« row in a child's detail).
 *
 * - header: pet picture, breed, »Luna (Maja) · 40 preverjenih zanimivosti«;
 * - »Za starše« / »Kar bere otrok«: every fact the parent may read, or the child facts with which
 *   children of the family already read each one (a talk at the table);
 * - search + category chips (incl. the parent-only Družina / Zdravje);
 * - every fact shows its source (tap opens the link); health facts carry the not-vet-reviewed note;
 * - footer »Vsaka zanimivost ima preverjen vir. Ste našli napako? Sporočite nam.« (e-mail).
 *
 * Only the server's list (approved, family breeds only); nothing is unlocked or hidden here.
 */

import { useEffect, useMemo, useRef, useState } from 'react';
import { ActivityIndicator, BackHandler, FlatList, Linking, Platform, Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import { ChevronLeft, Search, WifiOff, X } from 'lucide-react-native';

import type { BreedFact } from '@/api/client';
import PetThumbnail from '@/components/parent/PetThumbnail';
import { PARENT_COLORS as C } from '@/components/parent/ParentUi';
import { Text, TextInput } from '@/components/ui/Text';
import { useParentBreedFacts } from '@/hooks/queries/useParentBreedFacts';
import { currentLanguageTag, t } from '@/i18n';
import { breedFactsBreed, filterFacts, presentCategories, type FactCategory } from '@/modules/breedFacts/breedFacts';
import { categoryLabel } from '@/modules/breedFacts/FactSheet';
import { childReadCount, guideFacts, readerNames, reportMistakeUrl, type GuideView } from '@/modules/breedFacts/parentFacts';
import type { FamilyOverview } from '@/modules/family/family';
import { normalizePetMedia } from '@/modules/petMedia/petMedia';
import { breedName } from '@/modules/species/species';
import { MIN_TOUCH, fonts, radius, tightTracking } from '@/theme';

export interface ParentBreedGuideScreenProps {
  family: FamilyOverview;
  petId: number;
  onBack: () => void;
  testID?: string;
}

export default function ParentBreedGuideScreen({ family, petId, onBack, testID = 'parent-breed-guide' }: ParentBreedGuideScreenProps) {
  const { i18n } = useTranslation();
  void i18n.language;
  const lang = currentLanguageTag();
  const pet = family.pets.find((p) => p.id === petId) ?? null;
  const breed = breedFactsBreed(pet?.breed_type ?? null);
  const list = useParentBreedFacts(breed, lang);
  const [view, setView] = useState<GuideView>('parent');
  const [query, setQuery] = useState('');
  const [category, setCategory] = useState<FactCategory | null>(null);
  const petMediaRaw = pet?.media;
  const media = useMemo(() => normalizePetMedia(petMediaRaw), [petMediaRaw]);

  const all = useMemo(() => list.data?.facts ?? [], [list.data]);
  const inView = useMemo(() => guideFacts(all, view), [all, view]);
  const categories = useMemo(() => presentCategories(inView), [inView]);
  const shown = useMemo(() => filterFacts(inView, query, category), [inView, query, category]);
  // A category missing from the other view falls back to »Vse«.
  const activeCategory = category !== null && categories.includes(category) ? category : null;
  useEffect(() => {
    if (category !== activeCategory) setCategory(activeCategory);
  }, [category, activeCategory]);

  const backRef = useRef(onBack);
  backRef.current = onBack;
  useEffect(() => {
    const sub = BackHandler.addEventListener('hardwareBackPress', () => {
      backRef.current();
      return true;
    });
    return () => sub.remove();
  }, []);

  const breedLabel = breedName(pet?.breed_type ?? null, pet?.species ?? null);
  const carers = family.children.filter((c) => c.pet_id === petId).map((c) => c.name);
  const count = all.length;
  const subtitle =
    pet?.name == null
      ? t('facts:parent.guideSubtitleNoName', { count })
      : carers.length > 0
        ? t('facts:parent.guideSubtitle', { pet: pet.name, children: carers.join(', '), count })
        : t('facts:parent.guideSubtitleNoChild', { pet: pet.name, count });
  const childFacts = guideFacts(all, 'child');

  const header = (
    <View style={styles.headerBlock}>
      <View style={styles.hero}>
        <PetThumbnail media={media} size={72} species={pet?.species ?? null} testID={`${testID}-pet`} />
        <View style={styles.heroText}>
          <Text style={styles.breed} accessibilityRole="header" testID={`${testID}-breed`}>
            {breedLabel}
          </Text>
          <Text style={styles.subtitle} testID={`${testID}-subtitle`}>
            {subtitle}
          </Text>
        </View>
      </View>

      <View style={styles.segment} accessibilityRole="tablist">
        {(['parent', 'child'] as const).map((v) => {
          const selected = v === view;
          return (
            <Pressable
              key={v}
              onPress={() => setView(v)}
              accessibilityRole="tab"
              accessibilityState={{ selected }}
              style={[styles.segmentItem, selected && styles.segmentSelected]}
              testID={`${testID}-view-${v}`}
            >
              <Text style={[styles.segmentText, selected && styles.segmentTextSelected]}>
                {v === 'parent' ? t('facts:parent.viewParent') : t('facts:parent.viewChild')}
              </Text>
            </Pressable>
          );
        })}
      </View>

      {view === 'child' && childFacts.length > 0 && (
        <Text style={styles.subtitle} testID={`${testID}-child-summary`}>
          {t('facts:parent.childReadSummary', { read: childReadCount(childFacts), total: childFacts.length })}
        </Text>
      )}

      <View style={styles.searchBox}>
        <Search color={C.faint} size={18} />
        <TextInput
          value={query}
          onChangeText={setQuery}
          placeholder={t('facts:parent.search')}
          placeholderTextColor={C.faint}
          accessibilityLabel={t('facts:parent.searchA11y')}
          style={styles.searchInput}
          autoCorrect={false}
          autoCapitalize="none"
          returnKeyType="search"
          testID={`${testID}-search`}
        />
        {query.length > 0 && (
          <Pressable onPress={() => setQuery('')} accessibilityRole="button" accessibilityLabel={t('facts:guide.clearSearch')} hitSlop={8}>
            <X color={C.faint} size={18} />
          </Pressable>
        )}
      </View>

      {categories.length > 1 && (
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.chips}>
          {[null, ...categories].map((c) => {
            const selected = c === activeCategory;
            return (
              <Pressable
                key={c ?? 'all'}
                onPress={() => setCategory(c)}
                accessibilityRole="button"
                accessibilityState={{ selected }}
                style={({ pressed }) => [styles.chip, selected && styles.chipSelected, pressed && styles.pressed]}
                testID={`${testID}-category-${c ?? 'all'}`}
              >
                <Text style={[styles.chipText, selected && styles.chipTextSelected]}>{c === null ? t('facts:guide.all') : categoryLabel(c)}</Text>
              </Pressable>
            );
          })}
        </ScrollView>
      )}
    </View>
  );

  const footer = (
    <View style={styles.footer} testID={`${testID}-footer`}>
      <Text style={styles.footerText}>{t('facts:parent.footer')}</Text>
      <Text
        style={styles.link}
        accessibilityRole="link"
        accessibilityLabel={t('facts:parent.reportA11y')}
        onPress={() => void Linking.openURL(reportMistakeUrl(breedLabel)).catch(() => undefined)}
        testID={`${testID}-report`}
      >
        {t('facts:parent.report')}
      </Text>
    </View>
  );

  const renderFact = ({ item }: { item: BreedFact }) => {
    const readers = readerNames(item.read_by_children, family.children);
    const sourceUrl = item.source_url;
    return (
      <View style={styles.card} testID={`${testID}-fact-${item.id}`}>
        <Text style={styles.cardCategory}>{categoryLabel(item.category)}</Text>
        <Text style={styles.cardTitle}>{item.title}</Text>
        {item.why !== null && <Text style={styles.cardWhy}>{item.why}</Text>}
        {item.not_vet_reviewed && (
          <Text style={styles.vetNote} testID={`${testID}-vet-note-${item.id}`}>
            {t('facts:parent.vetNote')}
          </Text>
        )}
        {sourceUrl ? (
          <Text
            style={[styles.source, styles.link]}
            accessibilityRole="link"
            accessibilityHint={t('facts:parent.openSource')}
            onPress={() => void Linking.openURL(sourceUrl).catch(() => undefined)}
            testID={`${testID}-source-${item.id}`}
          >
            {t('facts:parent.source', { source: item.source_name })}
          </Text>
        ) : (
          <Text style={styles.source} testID={`${testID}-source-${item.id}`}>
            {t('facts:parent.source', { source: item.source_name })}
          </Text>
        )}
        {view === 'child' && (
          <Text style={readers.length > 0 ? styles.readBy : styles.notRead} testID={`${testID}-readers-${item.id}`}>
            {readers.length > 0 ? t('facts:parent.readBy', { names: readers.join(', ') }) : t('facts:parent.notReadYet')}
          </Text>
        )}
      </View>
    );
  };

  return (
    <View style={styles.root} testID={testID}>
      <View style={styles.topBar}>
        <Pressable
          onPress={onBack}
          accessibilityRole="button"
          accessibilityLabel={t('facts:guide.back')}
          style={({ pressed }) => [styles.back, pressed && styles.pressed]}
          testID={`${testID}-back`}
        >
          <ChevronLeft color={C.text} size={22} />
        </Pressable>
        <Text style={styles.topTitle}>{t('facts:parent.guideTitle')}</Text>
      </View>

      {list.isLoading && all.length === 0 ? (
        <View style={styles.center} testID={`${testID}-loading`}>
          <ActivityIndicator color={C.accent} />
          <Text style={styles.centerText}>{t('facts:guide.loading')}</Text>
        </View>
      ) : list.isError && all.length === 0 ? (
        <View style={styles.center} testID={`${testID}-error`}>
          <WifiOff color={C.faint} size={28} />
          <Text style={styles.centerText}>{t('facts:guide.loadFailed')}</Text>
          <Pressable accessibilityRole="button" onPress={() => void list.refetch()} style={({ pressed }) => [styles.retry, pressed && styles.pressed]}>
            <Text style={styles.retryText}>{t('facts:guide.retry')}</Text>
          </Pressable>
        </View>
      ) : (
        <FlatList
          data={shown}
          keyExtractor={(f) => String(f.id)}
          ListHeaderComponent={header}
          ListFooterComponent={footer}
          keyboardShouldPersistTaps="handled"
          contentContainerStyle={styles.listContent}
          ListEmptyComponent={
            <Text style={styles.empty} testID={`${testID}-empty`}>
              {query.length > 0 ? t('facts:guide.noResults') : t('facts:parent.empty')}
            </Text>
          }
          renderItem={renderFact}
        />
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, backgroundColor: C.bg },
  topBar: {
    paddingTop: Platform.OS === 'ios' ? 56 : 40,
    paddingHorizontal: 12,
    paddingBottom: 10,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: C.card,
    borderBottomWidth: 1,
    borderBottomColor: C.border,
  },
  back: { width: MIN_TOUCH, height: MIN_TOUCH, borderRadius: MIN_TOUCH / 2, alignItems: 'center', justifyContent: 'center' },
  topTitle: { color: C.text, fontSize: 17, fontWeight: '700' },
  listContent: { padding: 16, gap: 10, paddingBottom: 32 },
  headerBlock: { gap: 14, paddingBottom: 6 },
  hero: { flexDirection: 'row', alignItems: 'center', gap: 14 },
  heroText: { flex: 1, minWidth: 0, gap: 4 },
  breed: { color: C.text, fontSize: 26, lineHeight: 32, fontFamily: fonts.display, letterSpacing: tightTracking(26) },
  subtitle: { color: C.muted, fontSize: 14 },
  segment: { flexDirection: 'row', backgroundColor: C.divider, borderRadius: radius.button, padding: 4, gap: 4 },
  segmentItem: { flex: 1, minHeight: MIN_TOUCH - 4, borderRadius: radius.button, alignItems: 'center', justifyContent: 'center' },
  segmentSelected: { backgroundColor: C.card },
  segmentText: { color: C.muted, fontSize: 14, fontWeight: '700' },
  segmentTextSelected: { color: C.text },
  searchBox: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    minHeight: MIN_TOUCH + 4,
    paddingHorizontal: 14,
    borderRadius: radius.input,
    backgroundColor: C.card,
    borderWidth: 1,
    borderColor: C.border,
  },
  searchInput: { flex: 1, color: C.text, fontSize: 16, paddingVertical: 10 },
  chips: { gap: 8, paddingRight: 8 },
  chip: {
    minHeight: 36,
    paddingHorizontal: 14,
    borderRadius: radius.pill,
    justifyContent: 'center',
    backgroundColor: C.card,
    borderWidth: 1,
    borderColor: C.border,
  },
  chipSelected: { backgroundColor: C.accent, borderColor: C.accent },
  chipText: { color: C.muted, fontSize: 14, fontWeight: '700' },
  chipTextSelected: { color: C.card },
  card: { gap: 6, padding: 16, borderRadius: radius.card, backgroundColor: C.card, borderWidth: 1, borderColor: C.border },
  cardCategory: { color: C.faint, fontSize: 12, fontWeight: '700', textTransform: 'uppercase', letterSpacing: 0.6 },
  cardTitle: { color: C.text, fontSize: 16, lineHeight: 22, fontWeight: '700' },
  cardWhy: { color: C.muted, fontSize: 14, lineHeight: 20 },
  vetNote: { color: C.yellowText, fontSize: 13, lineHeight: 18 },
  source: { color: C.faint, fontSize: 12 },
  link: { color: C.link, textDecorationLine: 'underline', fontSize: 13, fontWeight: '600' },
  readBy: { color: C.greenText, fontSize: 13, fontWeight: '600' },
  notRead: { color: C.faint, fontSize: 13 },
  footer: { paddingTop: 12, gap: 4, alignItems: 'center' },
  footerText: { color: C.muted, fontSize: 13, textAlign: 'center' },
  empty: { color: C.muted, fontSize: 15, textAlign: 'center', paddingVertical: 24 },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center', gap: 12, paddingHorizontal: 32 },
  centerText: { color: C.muted, fontSize: 15, fontWeight: '600', textAlign: 'center' },
  retry: { paddingHorizontal: 24, paddingVertical: 12, borderRadius: radius.button, backgroundColor: C.accent },
  retryText: { color: C.card, fontWeight: '700', fontSize: 15 },
  pressed: { opacity: 0.8 },
});
