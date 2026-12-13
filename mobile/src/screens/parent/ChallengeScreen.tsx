/**
 * ChallengeScreen — the parent paywall (M3-09, PAYMENTS_SPEC P1–P6): the 12-week challenge
 * for one dog, 49,99 € (consumable `petprep_challenge_12w`). M3-13 (David 2026-10-08): no
 * free trial — the challenge starts with a purchase (also before the dog is born).
 *
 * - Lists the family's dogs that can (or must) be bought now (`GET /api/parent/billing`:
 *   status `payment_required`, or `trial` for a dog that still runs a pre-M3-13 trial), with
 *   "the game is paused", "starts once bought" (not born yet) or when the game will pause.
 * - "Kupi za …" buys with the store price from the RevenueCat offering; the purchase is
 *   assigned to that dog (webhook auto-assign or `activateChallenge`). "Uporabi kupljen
 *   izziv" spends an unassigned credit without buying. "Obnovi nakupe" re-reads the store.
 * - Honest copy: one dog, no subscription, no automatic charge; the store shows the final
 *   price. Parent app only (password-protected = parental gate); never in a child session.
 * - Outcomes are kept as codes and translated at render (follow a language switch).
 * - M5-R06-09: species-aware copy. A pet's own lines ("not born yet", "paused", "doesn't need a
 *   challenge") follow its species; the screen-level copy follows the pets it is about
 *   (`petGroup`: only dogs = the dog text, only cats = "cat" / "muca", both = neutral "pet").
 * - M6-U01 (FREE_PET_UPGRADE_SPEC §4, David 2026-11-10): opened for one FREE pet (`focusPetId`,
 *   from »Začni 12-tedenski izziv z [ime]«) it explains the upgrade — what stays (the same pet),
 *   what is added, that it starts at once, price + no subscription — and lists only that pet.
 *   With an unused purchase the list also offers every upgradeable free pet (»Uporabi kupljen
 *   izziv«). The purchase records the intent for the pet first (no intent, no store sheet).
 * - M6-U03 (U7, David 2026-11-15): a free pet with a Care Score gets the choice »Obdrži dosedanjo
 *   oceno« / »Začni na novo« (UpgradeScoreChoice — explained, with a warning for a low score); the
 *   choice travels with the intent and the activation. No score yet → no choice.
 */

import { petZoneOf } from '@/modules/familyZone/familyZone';
import { useEffect, useRef, useState } from 'react';
import { ActivityIndicator, BackHandler, Linking, Platform, Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { ChevronLeft, Check } from 'lucide-react-native';

import { ApiError, TRIAL_BUILD, api } from '@/api/client';
import { Text } from '@/components/ui/Text';
import { Card, PARENT_COLORS as C } from '@/components/parent/ParentUi';
import { currentLanguageTag, t, tPets, tSpecies, type PetGroup } from '@/i18n';
import { dateTimeText } from '@/modules/childPet/familyTime';
import { strings } from '@/i18n/strings';
import { parentDashboardKey } from '@/hooks/queries/useParentDashboard';
import { privacyUrl, termsUrl } from '@/modules/auth/signup';
import { breedLabel, caretakerNames, type FamilyOverview } from '@/modules/family/family';
import { canUpgradePet, challengePets, isBillingPetPurchasable, isBillingPetUpgradeable } from '@/modules/plan/purchaseEntry';
import { caretakerScores, defaultKeepScore } from '@/modules/plan/scoreChoice';
import UpgradeScoreChoice from '@/components/parent/UpgradeScoreChoice';
import { petGroup } from '@/modules/species/species';
import {
  BILLING_KEY,
  challengePackage,
  purchaseOutcomeMessage,
  restoreOutcomeMessage,
  useBilling,
  useOfferings,
  usePurchasePackage,
  useRestorePurchases,
  type PurchaseOutcome,
  type RestoreOutcome,
} from '@/modules/purchases';
import { fonts, palette, tightTracking } from '@/theme';
import { petLabel } from '@/modules/petName/petName';

export const CHALLENGE_STRINGS = strings('paywall', 'challenge', {
  petLine: (breed: string, names: string) => t('paywall:challenge.petLine', { breed, names }),
  pausesAt: (when: string) => t('paywall:challenge.pausesAt', { when }),
  buy: (price: string) => t('paywall:challenge.buy', { price }),
  credits: (count: number) => t('paywall:challenge.credits', { count }),
});
const RESULT = strings('paywall', 'result');


type Message =
  /** `upgrade` (M6-U01): the purchase was for a free pet — "the challenge has started". */
  | { kind: 'purchase'; outcome: PurchaseOutcome; upgrade?: boolean }
  | { kind: 'restore'; outcome: RestoreOutcome; activated: boolean | null }
  | { kind: 'activate'; result: 'unlocked' | 'noCredit' | 'refused' | 'failed'; species: string | null; upgrade?: boolean };

/** `group` = the pets the screen is about (restore); an activation names its own pet's species. */
function messageText(m: Message, group: PetGroup): string {
  switch (m.kind) {
    case 'purchase':
      return m.outcome.status === 'success' && m.outcome.serverConfirmed ? (m.upgrade ? RESULT.upgraded : RESULT.unlocked) : purchaseOutcomeMessage(m.outcome);
    case 'restore':
      if (m.outcome.status === 'restored' && m.activated === true) return RESULT.restoredUnlocked;
      if (m.outcome.status === 'restored' && m.activated === false) return tPets('paywall:result.restoredNoCredit', group);
      return restoreOutcomeMessage(m.outcome);
    case 'activate':
      return m.result === 'unlocked'
        ? m.upgrade
          ? RESULT.upgraded
          : RESULT.unlocked
        : m.result === 'noCredit'
          ? RESULT.noCredit
          : m.result === 'refused'
            ? tSpecies('paywall:result.refused', m.species)
            : RESULT.activateFailed;
  }
}

function isGoodMessage(m: Message): boolean {
  return (
    (m.kind === 'purchase' && m.outcome.status === 'success') ||
    (m.kind === 'restore' && m.outcome.status === 'restored') ||
    (m.kind === 'activate' && m.result === 'unlocked')
  );
}

/** "pon., 14. okt., 18:30" in the family's zone; the raw ISO string if Intl can't. */
export function formatTrialEnd(iso: string, timeZone: string): string {
  // David 2026-10-21 "7:00" / 2026-11-16 12 / 24 h: the time through `clockText`.
  return dateTimeText(iso, timeZone, currentLanguageTag()) ?? iso;
}

interface ChallengeScreenProps {
  family: FamilyOverview | null;
  onBack: () => void;
  /** M6-U01: opened for this pet (a free pet → the upgrade copy, only this pet listed). */
  focusPetId?: number;
}

export default function ChallengeScreen({ family, onBack, focusPetId }: ChallengeScreenProps) {
  useTranslation(); // all text below is read at render
  const S = CHALLENGE_STRINGS;
  const queryClient = useQueryClient();
  // Android hardware back = the header "Nazaj" (M5-F01 QA): returns where the parent came from.
  const backRef = useRef(onBack);
  backRef.current = onBack;
  useEffect(() => {
    const sub = BackHandler.addEventListener('hardwareBackPress', () => {
      backRef.current();
      return true;
    });
    return () => sub.remove();
  }, []);
  const billing = useBilling();
  const offerings = useOfferings();
  const purchase = usePurchasePackage();
  const restore = useRestorePurchases();
  const [message, setMessage] = useState<Message | null>(null);
  const [activating, setActivating] = useState<number | null>(null);
  // M6-U03: the parent's score choice per upgradeable pet (unset = the default for its scores).
  const [keepChoice, setKeepChoice] = useState<Record<number, boolean>>({});

  const pkg = challengePackage(offerings.data);
  const price = pkg?.product.priceString ?? null;
  const busy = purchase.isPending || restore.isPending || activating !== null;
  const credits = billing.data?.credits_available ?? 0;
  // M6-U01: opened from a free pet's »Začni 12-tedenski izziv« → the upgrade of that one pet.
  const upgradePet = focusPetId !== undefined ? (family?.pets.find((p) => p.id === focusPetId && canUpgradePet(p)) ?? null) : null;
  // M5-F01 QA: one shared rule with the buy buttons — a game-over pet / a free pet the server
  // does not allow to upgrade is never listed. Upgradeable free pets: the focused one, or all
  // of them while an unused purchase waits for a pet (M6-U01).
  const waiting = (billing.data?.pets ?? []).filter((p) =>
    upgradePet !== null
      ? p.pet_id === upgradePet.id && isBillingPetUpgradeable(p, family)
      : isBillingPetPurchasable(p, family) || (credits > 0 && isBillingPetUpgradeable(p, family)),
  );
  const timezone = family?.timezone ?? 'Europe/Ljubljana';
  // M5-R06-09: the pets this screen talks about — the waiting ones, else the family's
  // challenge pets, else every pet (no cat → exactly the dog texts).
  const waitingPets = (family?.pets ?? []).filter((p) => waiting.some((w) => w.pet_id === p.id));
  const offered = challengePets(family);
  const group = petGroup(waitingPets.length > 0 ? waitingPets : offered.length > 0 ? offered : (family?.pets ?? []));

  const refresh = () => {
    void queryClient.invalidateQueries({ queryKey: BILLING_KEY });
    void queryClient.invalidateQueries({ queryKey: parentDashboardKey });
  };

  /** M6-U03: keep the Care Score so far (true) / start again (false); null = nothing to choose. */
  const keepScoreFor = (petId: number): boolean | null => {
    if (billing.data?.pets.find((p) => p.pet_id === petId)?.plan !== 'free') return null;
    const fallback = defaultKeepScore(caretakerScores(family?.pets.find((p) => p.id === petId), family));
    return fallback === null ? null : (keepChoice[petId] ?? fallback);
  };

  const activate = async (petId: number): Promise<Message> => {
    setActivating(petId);
    const species = family?.pets.find((p) => p.id === petId)?.species ?? null;
    const upgrade = billing.data?.pets.find((p) => p.pet_id === petId)?.plan === 'free';
    try {
      const keep = keepScoreFor(petId);
      await (keep === null ? api.activateChallenge(petId) : api.activateChallenge(petId, keep));
      return { kind: 'activate', result: 'unlocked', species, upgrade };
    } catch (error) {
      if (error instanceof ApiError && error.status === 409) return { kind: 'activate', result: 'noCredit', species };
      if (error instanceof ApiError && error.status === 422) return { kind: 'activate', result: 'refused', species };
      return { kind: 'activate', result: 'failed', species };
    } finally {
      setActivating(null);
      refresh();
    }
  };

  const buy = (petId: number) => {
    if (!pkg || busy) return;
    setMessage(null);
    const upgrade = billing.data?.pets.find((p) => p.pet_id === petId)?.plan === 'free';
    const keep = keepScoreFor(petId);
    purchase.mutate(
      { pkg, target: { petId, baselineCredits: credits, ...(keep !== null ? { keepScore: keep } : {}) } },
      {
        onSuccess: (outcome) => {
          setMessage({ kind: 'purchase', outcome, upgrade });
          refresh();
        },
      },
    );
  };

  const restorePurchases = () => {
    if (busy) return;
    setMessage(null);
    restore.mutate(undefined, {
      // A restored purchase becomes a credit on the server; the parent picks the dog
      // ("Uporabi kupljen izziv") — never assigned automatically (QA PR #67 m1).
      onSuccess: (outcome) => {
        setMessage({ kind: 'restore', outcome, activated: null });
        refresh();
      },
    });
  };

  return (
    <View style={styles.root} testID="challenge-screen">
      <View style={styles.header}>
        <Pressable onPress={onBack} hitSlop={8} accessibilityRole="button" accessibilityLabel={S.back}>
          <ChevronLeft color={C.accent} size={26} />
        </Pressable>
        <Text style={styles.title} accessibilityRole="header">
          {S.title}
        </Text>
      </View>

      <ScrollView contentContainerStyle={styles.content}>
        {upgradePet !== null ? (
          // M6-U01 (§4): the upgrade of one free pet — same pet, what is added, starts now, price.
          <Card testID="challenge-upgrade">
            <Text style={styles.sectionTitle}>{t('paywall:upgrade.title')}</Text>
            {(
              [
                ['stays', upgradePet.name ? t('paywall:upgrade.stays', { name: upgradePet.name }) : t('paywall:upgrade.staysNoName')],
                ['adds', t('paywall:upgrade.adds')],
                ['starts', t('paywall:upgrade.starts')],
              ] as const
            ).map(([key, text]) => (
              <View key={key} style={styles.includeRow}>
                <Check color={C.accent} size={16} />
                <Text style={styles.body}>{text}</Text>
              </View>
            ))}
            <Text style={styles.honest}>{price ? t('paywall:upgrade.price', { price }) : t('paywall:upgrade.priceNoPrice')}</Text>
            <Text style={styles.muted}>{S.priceEstimate}</Text>
          </Card>
        ) : (
          <Text style={styles.intro}>{tPets('paywall:challenge.intro', group)}</Text>
        )}

        {upgradePet === null && (
          <Card>
            <Text style={styles.sectionTitle}>{S.includesTitle}</Text>
            {(['program', 'breed', 'certificate', 'history', 'media'] as const).map((key) => (
              <View key={key} style={styles.includeRow}>
                <Check color={C.accent} size={16} />
                <Text style={styles.body}>{key === 'media' ? tPets('paywall:challenge.includes.media', group) : S.includes[key]}</Text>
              </View>
            ))}
            <Text style={styles.honest}>
              {/* M6-T03: a trial build has no free mutt / house cat; the trial days count (TRIAL_SPEC T1). */}
              {TRIAL_BUILD
                ? price
                  ? tPets('paywall:challenge.honestTrial', group, { price })
                  : tPets('paywall:challenge.honestTrialNoPrice', group)
                : price
                  ? tPets('paywall:challenge.honest', group, { price })
                  : tPets('paywall:challenge.honestNoPrice', group)}
            </Text>
            <Text style={styles.muted}>{S.priceEstimate}</Text>
          </Card>
        )}

        {message && (
          <View style={[styles.message, isGoodMessage(message) ? styles.messageOk : styles.messageWarn]} testID="challenge-message">
            <Text style={styles.body}>{messageText(message, group)}</Text>
          </View>
        )}

        {billing.isPending ? (
          <View style={styles.center}>
            <ActivityIndicator color={C.accent} />
            <Text style={styles.muted}>{S.loading}</Text>
          </View>
        ) : billing.isError ? (
          <Card>
            <Text style={styles.body}>{billing.error instanceof ApiError ? S.loadError : S.offline}</Text>
            <Pressable style={styles.secondaryButton} onPress={() => void billing.refetch()} accessibilityRole="button">
              <Text style={styles.secondaryText}>{S.retry}</Text>
            </Pressable>
          </Card>
        ) : waiting.length === 0 ? (
          <Card testID="challenge-all-paid">
            <Text style={styles.body}>{tPets('paywall:challenge.allPaid', group)}</Text>
          </Card>
        ) : (
          <>
            <Text style={styles.sectionTitle}>{tPets('paywall:challenge.petsTitle', group)}</Text>
            {credits > 0 && <Text style={styles.body}>{S.credits(credits)}</Text>}
            {waiting.map((pet) => {
              const familyPet = family?.pets.find((p) => p.id === pet.pet_id);
              const names = familyPet && family ? caretakerNames(familyPet, family) : '';
              // M3-13: an unborn dog is bought first; it starts playing once the contract is signed.
              // With the server's kill switch off (status `trial`) nothing waits, so no "buy first" copy.
              const unborn = familyPet?.born_at === null && pet.status === 'payment_required';
              const paused = pet.status === 'payment_required' && familyPet?.born_at !== null;
              // M6-U01: a free pet is upgraded — the challenge starts at the purchase.
              const upgrade = pet.plan === 'free';
              return (
                <Card key={pet.pet_id} testID={`challenge-pet-${pet.pet_id}`}>
                  <Text style={styles.petTitle}>{S.petLine(familyPet ? petLabel(familyPet) : breedLabel('unknown', null), names)}</Text>
                  <Text style={[styles.body, paused && styles.pausedText]}>
                    {upgrade
                      ? t('paywall:upgrade.petLine')
                      : unborn
                        ? tSpecies('paywall:challenge.unborn', familyPet?.species)
                        : paused
                          ? tSpecies('paywall:challenge.paused', familyPet?.species)
                          : pet.trial_ends_at
                            ? S.pausesAt(formatTrialEnd(pet.trial_ends_at, petZoneOf(familyPet, timezone) ?? timezone))
                            : S.notBought}
                  </Text>
                  {upgrade && keepScoreFor(pet.pet_id) !== null && (
                    <UpgradeScoreChoice
                      petId={pet.pet_id}
                      scores={caretakerScores(familyPet, family)}
                      keep={keepScoreFor(pet.pet_id) === true}
                      disabled={busy}
                      onChange={(keep) => setKeepChoice((prev) => ({ ...prev, [pet.pet_id]: keep }))}
                    />
                  )}
                  {credits > 0 ? (
                    <Pressable
                      style={({ pressed }) => [styles.primaryButton, busy && styles.disabled, pressed && styles.pressed]}
                      disabled={busy}
                      onPress={() => void activate(pet.pet_id).then(setMessage)}
                      accessibilityRole="button"
                      testID={`challenge-use-credit-${pet.pet_id}`}
                    >
                      <Text style={styles.primaryText}>{activating === pet.pet_id ? S.busy : S.useCredit}</Text>
                    </Pressable>
                  ) : (
                    <Pressable
                      style={({ pressed }) => [styles.primaryButton, (busy || !pkg) && styles.disabled, pressed && styles.pressed]}
                      disabled={busy || !pkg}
                      onPress={() => buy(pet.pet_id)}
                      accessibilityRole="button"
                      testID={`challenge-buy-${pet.pet_id}`}
                    >
                      <Text style={styles.primaryText}>{purchase.isPending ? S.busy : price ? S.buy(price) : S.buyNoPrice}</Text>
                    </Pressable>
                  )}
                </Card>
              );
            })}
            {credits === 0 && !pkg && (
              <View style={styles.center} testID="challenge-store-state">
                {offerings.isPending ? (
                  <Text style={styles.muted}>{S.priceLoading}</Text>
                ) : (
                  <>
                    <Text style={styles.muted}>{S.offeringMissing}</Text>
                    <Pressable style={styles.secondaryButton} onPress={() => void offerings.refetch()} accessibilityRole="button">
                      <Text style={styles.secondaryText}>{S.retryStore}</Text>
                    </Pressable>
                  </>
                )}
              </View>
            )}
          </>
        )}

        <Pressable
          style={({ pressed }) => [styles.secondaryButton, busy && styles.disabled, pressed && styles.pressed]}
          disabled={busy}
          onPress={restorePurchases}
          accessibilityRole="button"
          testID="challenge-restore"
        >
          <Text style={styles.secondaryText}>{restore.isPending ? S.busy : S.restore}</Text>
        </Pressable>
        <Text style={styles.muted}>{S.storeNote}</Text>
        <View style={styles.links}>
          <Text style={styles.link} onPress={() => void Linking.openURL(termsUrl())} accessibilityRole="link">
            {S.terms}
          </Text>
          <Text style={styles.link} onPress={() => void Linking.openURL(privacyUrl())} accessibilityRole="link">
            {S.privacy}
          </Text>
        </View>
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, backgroundColor: C.bg },
  header: {
    paddingTop: Platform.OS === 'ios' ? 56 : 40,
    paddingHorizontal: 16,
    paddingBottom: 12,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    backgroundColor: C.card,
    borderBottomWidth: 1,
    borderBottomColor: C.border,
  },
  title: { fontSize: 20, letterSpacing: tightTracking(20), fontFamily: fonts.display, color: C.text },
  content: { padding: 16, gap: 14, paddingBottom: 40 },
  intro: { fontSize: 15, lineHeight: 21, color: C.text },
  sectionTitle: { fontSize: 13, fontWeight: '700', color: C.muted, textTransform: 'uppercase', letterSpacing: 0.4, marginBottom: 6 },
  includeRow: { flexDirection: 'row', gap: 8, alignItems: 'flex-start', marginBottom: 6 },
  body: { flex: 1, fontSize: 14, lineHeight: 20, color: C.text },
  honest: { marginTop: 8, fontSize: 14, lineHeight: 20, fontWeight: '600', color: C.text },
  muted: { fontSize: 12, lineHeight: 17, color: C.muted },
  petTitle: { fontSize: 16, fontWeight: '700', color: C.text, marginBottom: 4 },
  pausedText: { color: C.redText },
  message: { padding: 12, borderRadius: 12, borderWidth: 1 },
  messageOk: { backgroundColor: palette.okSoft, borderColor: palette.okBorder },
  messageWarn: { backgroundColor: palette.warnSoft, borderColor: palette.warnBorder },
  center: { alignItems: 'center', gap: 8, paddingVertical: 12 },
  primaryButton: { marginTop: 12, height: 50, borderRadius: 14, backgroundColor: C.accent, alignItems: 'center', justifyContent: 'center' },
  primaryText: { fontSize: 16, fontWeight: '700', color: palette.white },
  secondaryButton: {
    height: 48,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: C.border,
    backgroundColor: C.card,
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: 4,
  },
  secondaryText: { fontSize: 15, fontWeight: '700', color: C.accent },
  links: { flexDirection: 'row', gap: 20, justifyContent: 'center' },
  link: { fontSize: 13, color: palette.mintDeep, textDecorationLine: 'underline' },
  disabled: { opacity: 0.5 },
  pressed: { opacity: 0.85 },
});
