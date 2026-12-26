/**
 * M6-C06 (CHAPTERS_SPEC §2.3, BUSINESS_MODEL §3a): after the 12-week challenge, the parent is
 * asked once on the overview »Ste že dobili pravega psa?«:
 *  - »Dobili smo pravega psa« → the »Moj pravi ljubljenček« row (when the family sees it), the
 *    virtual pet stays as a keepsake; the card does not come back on this phone;
 *  - »Še ne« → the chapter-2 »Najstnik« offer (what it is, store price, »Kupi poglavje 2«).
 * »Ne zdaj« hides the overview card on this phone; the child detail keeps the offer (`mode="detail"`).
 *
 * M6-C03 (§2a): a child's open wish shows »Vaš otrok si želi naslednje poglavje.« and brings the
 * overview card back even after an earlier »Ne zdaj« on this phone; the parent's »Ne zdaj« then
 * answers the wish on the server (child's card hidden for 30 days). The detail card carries the
 * switch »Opomniki za nova poglavja«.
 *
 * M6-C07: after chapter 2 the same card offers chapter 3 »Starost« (own texts, no »Ste že dobili
 * pravega psa?« question — that one belongs to the end of the challenge).
 *
 * M6-C07e: with chapter 2 the card also offers the chapters 2 + 3 bundle (`next.bundle_product_id`,
 * only while chapter 3 is open for the family); a chapter the family already paid for (`next.paid` —
 * the bundle) starts with »Začni poglavje N« and no new purchase.
 *
 * Shown only while the server says `next.status === 'available'`. Purchase → start with the store
 * transaction as `Idempotency-Key` (409 → retries → »Poskusi znova«). Parent only, light theme;
 * the child never sees a price.
 */

import { useEffect, useState } from 'react';
import { ActivityIndicator, Pressable, StyleSheet, Switch, View } from 'react-native';
import { BookOpen } from 'lucide-react-native';

import { Text } from '@/components/ui/Text';
import { Card, PARENT_COLORS as C } from '@/components/parent/ParentUi';
import { t } from '@/i18n';
import { useChapterProduct, useChapterPurchase, useChapterReminders, useChapterSummary, useDeclineChapterWish } from '@/hooks/queries/useChapters';
import { offerableNext, petsWithFinishedChapter } from '@/modules/chapters/chapters';
import { answeredOffers, isAnswered, markOfferAnswered } from '@/modules/chapters/chapterOfferPrefs';
import { purchaseOutcomeMessage } from '@/modules/purchases';
import { MIN_TOUCH, fonts, palette, radius, tightTracking } from '@/theme';

type Step = 'question' | 'offer' | 'thanks';
/** Offer texts chapter 3 has its own copy of (`certificate:chapters.chapter3.*`, M6-C07). */
type OfferKey = 'offerTitle' | 'offerBody' | 'offerCertificate' | 'buy' | 'notInStore' | 'result.started';
type Result = { kind: 'message'; text: string; tone: 'ok' | 'info' | 'error' } | null;

interface ChapterOfferCardProps {
  petId: number;
  petName: string;
  /** `overview`: asks the question first and can be answered away; `detail`: the offer, always while available. */
  mode: 'overview' | 'detail';
  /** »Dobili smo pravega psa« (overview): e.g. open the »Moj pravi ljubljenček« screen when the family has it. */
  onRealPet?: () => void;
  /** Overview: the card was answered (hide it). */
  onAnswered?: () => void;
  /** Overview: answered earlier on this phone (per chapter) — show only while a child's wish is open. */
  answeredFor?: (chapter: number) => boolean;
  testID?: string;
}

export default function ChapterOfferCard({
  petId,
  petName,
  mode,
  onRealPet,
  onAnswered,
  answeredFor = () => false,
  testID = 'chapter-offer',
}: ChapterOfferCardProps) {
  const summary = useChapterSummary(petId);
  const next = offerableNext(summary.data);
  const wish = summary.data?.wish ?? null;
  const decline = useDeclineChapterWish();
  const reminders = useChapterReminders();
  const [remindersFailed, setRemindersFailed] = useState(false);
  const product = useChapterProduct(next !== null && !next.paid ? next.product_id : null);
  const bundle = useChapterProduct(next !== null && !next.paid ? next.bundle_product_id : null);
  const purchase = useChapterPurchase();
  const answeredBefore = answeredFor(next?.chapter ?? 2);
  const [stepState, setStep] = useState<Step>(mode === 'overview' && !answeredFor(2) ? 'question' : 'offer');
  // M6-C07: the »real pet?« question is asked only after the challenge, never before chapter 3.
  const step: Step = stepState === 'question' && next !== null && next.chapter >= 3 ? 'offer' : stepState;
  const three = next !== null && next.chapter >= 3;
  const ct = (key: OfferKey, options?: { price: string }): string =>
    three ? t(`certificate:chapters.chapter3.${key}`, options ?? {}) : t(`certificate:chapters.${key}`, options ?? {});
  const [result, setResult] = useState<Result>(null);
  const [pendingTx, setPendingTx] = useState<{ tx: string | null; productId: string } | null>(null);
  const [started, setStarted] = useState(false);

  const answer = (realPet: boolean) => {
    void markOfferAnswered(petId, next?.chapter ?? 2);
    if (wish !== null) decline.mutate(petId);
    if (realPet) {
      setStep('thanks');
      onRealPet?.();
    } else {
      onAnswered?.();
    }
  };

  // Started: the summary moves to chapter 2 (no offer any more) — keep the confirmation on screen.
  if (!started && step !== 'thanks' && next === null) return null;
  if (mode === 'overview' && answeredBefore && wish === null && !started && step !== 'thanks') return null;

  /**
   * `buy`: a new store purchase of the chapter (or of the bundle); `retry`: start again with the
   * purchase already made (after `pending`); `paid`: start with a credit the family already owns.
   */
  const buy = (how: 'buy' | 'bundle' | 'retry' | 'paid') => {
    if (next === null) return;
    const productId =
      how === 'retry' ? (pendingTx?.productId ?? null) : how === 'bundle' ? next.bundle_product_id : next.product_id;
    if (productId === null) return;
    setResult(null);
    purchase.mutate(
      how === 'retry'
        ? { petId, productId, product: null, transactionId: pendingTx?.tx ?? null }
        : how === 'paid'
          ? // One key per pet + chapter: a second tap answers »already started«.
            { petId, productId, product: null, transactionId: `paid-${petId}-${next.chapter}` }
          : { petId, productId, product: (how === 'bundle' ? bundle.data : product.data) ?? null },
      {
        onSuccess: (r) => {
          if (r.kind === 'purchase') {
            if (r.failure !== 'cancelled') setResult({ kind: 'message', text: purchaseOutcomeMessage({ status: r.failure }), tone: 'error' });
            return;
          }
          if (r.outcome.status === 'started') {
            setStarted(true);
            setPendingTx(null);
            void markOfferAnswered(petId, next.chapter);
            setResult({ kind: 'message', text: ct('result.started'), tone: 'ok' });
          } else if (r.outcome.status === 'pending') {
            setPendingTx({ tx: r.transactionId, productId });
            setResult({ kind: 'message', text: t('certificate:chapters.result.pending'), tone: 'info' });
          } else {
            setResult({ kind: 'message', text: t('certificate:chapters.result.refused'), tone: 'error' });
          }
        },
        onError: () => setResult({ kind: 'message', text: t('certificate:chapters.result.refused'), tone: 'error' }),
      },
    );
  };

  const price = product.data?.priceString ?? null;
  const bundlePrice = bundle.data?.priceString ?? null;
  const busy = purchase.isPending;

  return (
    <Card testID={`${testID}-${petId}`}>
      <View style={styles.header}>
        <View style={styles.iconBadge}>
          <BookOpen color={C.text} size={20} />
        </View>
        <Text style={[styles.title, styles.flex]} accessibilityRole="header">
          {step === 'question' ? t('certificate:chapters.title') : ct('offerTitle')}
        </Text>
      </View>

      {wish !== null && !started && step !== 'thanks' && (
        <Text style={styles.wish} testID={`${testID}-wish`}>
          {t('certificate:chapters.wish.note')}
        </Text>
      )}

      {step === 'question' && (
        <>
          <Text style={styles.body}>{t('certificate:chapters.question', { pet: petName })}</Text>
          <Pressable
            style={({ pressed }) => [styles.secondary, pressed && styles.pressed]}
            onPress={() => answer(true)}
            accessibilityRole="button"
            testID={`${testID}-real-pet`}
          >
            <Text style={styles.secondaryText}>{t('certificate:chapters.realPet')}</Text>
          </Pressable>
          <Pressable
            style={({ pressed }) => [styles.primary, pressed && styles.pressed]}
            onPress={() => setStep('offer')}
            accessibilityRole="button"
            testID={`${testID}-not-yet`}
          >
            <Text style={styles.primaryText}>{t('certificate:chapters.notYet')}</Text>
          </Pressable>
        </>
      )}

      {step === 'thanks' && (
        <Text style={styles.body} testID={`${testID}-thanks`}>
          {t('certificate:chapters.realPetThanks')}
        </Text>
      )}

      {step === 'offer' && !started && next !== null && (
        <>
          <Text style={styles.weeks}>{t('certificate:chapters.offerWeeks', { weeks: next.weeks_total })}</Text>
          <Text style={styles.body}>{ct('offerBody')}</Text>
          <Text style={styles.muted}>{ct('offerCertificate')}</Text>
          {next.paid && pendingTx === null ? (
            <>
              <Text style={styles.muted} testID={`${testID}-paid-note`}>
                {t('certificate:chapters.paidNote')}
              </Text>
              <Pressable
                style={({ pressed }) => [styles.primary, busy && styles.disabled, pressed && styles.pressed]}
                onPress={() => buy('paid')}
                disabled={busy}
                accessibilityRole="button"
                accessibilityState={{ disabled: busy, busy }}
                testID={`${testID}-start-paid`}
              >
                {busy ? <ActivityIndicator color={palette.white} /> : <Text style={styles.primaryText}>{t('certificate:chapters.startPaid', { chapter: next.chapter })}</Text>}
              </Pressable>
            </>
          ) : pendingTx !== null ? (
            <Pressable
              style={({ pressed }) => [styles.primary, busy && styles.disabled, pressed && styles.pressed]}
              onPress={() => buy('retry')}
              disabled={busy}
              accessibilityRole="button"
              accessibilityState={{ disabled: busy, busy }}
              testID={`${testID}-retry`}
            >
              {busy ? <ActivityIndicator color={palette.white} /> : <Text style={styles.primaryText}>{t('certificate:chapters.retry')}</Text>}
            </Pressable>
          ) : product.isPending && product.fetchStatus !== 'idle' ? (
            <Text style={styles.muted} testID={`${testID}-loading`}>
              {t('certificate:chapters.buyLoading')}
            </Text>
          ) : price === null ? (
            <Text style={styles.muted} testID={`${testID}-not-in-store`}>
              {ct('notInStore')}
            </Text>
          ) : (
            <Pressable
              style={({ pressed }) => [styles.primary, busy && styles.disabled, pressed && styles.pressed]}
              onPress={() => buy('buy')}
              disabled={busy}
              accessibilityRole="button"
              accessibilityState={{ disabled: busy, busy }}
              testID={`${testID}-buy`}
            >
              {busy ? <ActivityIndicator color={palette.white} /> : <Text style={styles.primaryText}>{ct('buy', { price })}</Text>}
            </Pressable>
          )}
          {!next.paid && pendingTx === null && bundlePrice !== null && !busy && (
            <>
              <Pressable
                style={({ pressed }) => [styles.secondary, pressed && styles.pressed]}
                onPress={() => buy('bundle')}
                accessibilityRole="button"
                testID={`${testID}-bundle`}
              >
                <Text style={styles.secondaryText}>{t('certificate:chapters.bundle.buy', { price: bundlePrice })}</Text>
              </Pressable>
              <Text style={styles.muted}>{t('certificate:chapters.bundle.note')}</Text>
            </>
          )}
          {mode === 'overview' && !busy && pendingTx === null && (
            <Pressable
              style={({ pressed }) => [styles.link, pressed && styles.pressed]}
              onPress={() => answer(false)}
              accessibilityRole="button"
              testID={`${testID}-not-now`}
            >
              <Text style={styles.linkText}>{t('certificate:chapters.notNow')}</Text>
            </Pressable>
          )}
        </>
      )}

      {mode === 'detail' && summary.data !== undefined && !started && (
        <View style={styles.reminders} testID={`${testID}-reminders`}>
          <View style={styles.reminderRow}>
            <Text style={[styles.reminderLabel, styles.flex]}>{t('certificate:chapters.reminders.label')}</Text>
            <Switch
              value={summary.data.reminders_enabled}
              onValueChange={(enabled) => {
                setRemindersFailed(false);
                reminders.mutate({ petId, enabled }, { onError: () => setRemindersFailed(true) });
              }}
              disabled={reminders.isPending}
              trackColor={{ false: C.track, true: palette.mintDeep }}
              accessibilityLabel={t('certificate:chapters.reminders.label')}
              accessibilityHint={t('certificate:chapters.reminders.hint')}
              testID={`${testID}-reminders-switch`}
            />
          </View>
          <Text style={styles.muted}>{t('certificate:chapters.reminders.hint')}</Text>
          {remindersFailed && (
            <Text style={[styles.muted, styles.error]} accessibilityRole="alert" testID={`${testID}-reminders-error`}>
              {t('certificate:chapters.reminders.error')}
            </Text>
          )}
        </View>
      )}

      {result !== null && (
        <Text
          style={[styles.result, result.tone === 'error' && styles.error]}
          accessibilityRole={result.tone === 'error' ? 'alert' : 'text'}
          accessibilityLiveRegion="polite"
          testID={`${testID}-result`}
        >
          {result.text}
        </Text>
      )}
    </Card>
  );
}

interface ChildOfPet {
  pet_id: number | null;
  certificate: { pet_id: number } | null;
}

/**
 * The overview's chapter cards: one per pet whose chapter ended, not yet answered on this phone.
 * Each card asks the server itself and renders nothing unless the next chapter is `available`.
 */
export function ChapterOfferCards({
  kids,
  petName,
  onRealPet,
}: {
  kids: readonly ChildOfPet[];
  petName: (petId: number) => string;
  /** M6-P06: the pet whose challenge led here — »Moj pravi ljubljenček« pre-fills from it. */
  onRealPet?: (petId: number) => void;
}) {
  const [answered, setAnswered] = useState<string[] | null>(null);
  useEffect(() => {
    let live = true;
    void answeredOffers().then((list) => {
      if (live) setAnswered(list);
    });
    return () => {
      live = false;
    };
  }, []);
  const [hidden, setHidden] = useState<number[]>([]);
  if (answered === null) return null;
  // M6-C03: an answered pet still gets its card — it renders only while a child's wish is open.
  const petIds = petsWithFinishedChapter(kids).filter((id) => !hidden.includes(id));
  return (
    <>
      {petIds.map((petId) => (
        <ChapterOfferCard
          key={petId}
          petId={petId}
          petName={petName(petId)}
          mode="overview"
          onRealPet={onRealPet ? () => onRealPet(petId) : undefined}
          onAnswered={() => setHidden((h) => [...h, petId])}
          answeredFor={(chapter) => isAnswered(answered, petId, chapter)}
        />
      ))}
    </>
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  header: { flexDirection: 'row', alignItems: 'center', gap: 12, marginBottom: 10 },
  iconBadge: {
    width: 40,
    height: 40,
    borderRadius: radius.pill,
    backgroundColor: palette.mint,
    alignItems: 'center',
    justifyContent: 'center',
  },
  title: { fontFamily: fonts.displayBold, fontSize: 18, letterSpacing: tightTracking(18), color: C.text },
  wish: { fontSize: 15, lineHeight: 21, fontWeight: '700', color: C.text, marginBottom: 8 },
  reminders: { borderTopWidth: 1, borderTopColor: C.border, marginTop: 12, paddingTop: 10 },
  reminderRow: { flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: MIN_TOUCH },
  reminderLabel: { fontSize: 15, fontWeight: '600', color: C.text },
  weeks: { fontSize: 13, fontWeight: '700', color: C.muted, marginBottom: 6 },
  body: { fontSize: 15, lineHeight: 21, color: C.text, marginBottom: 10 },
  muted: { fontSize: 13, lineHeight: 18, color: C.muted, marginBottom: 10 },
  primary: {
    minHeight: 48,
    borderRadius: radius.button,
    backgroundColor: C.accent,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 16,
    marginTop: 4,
  },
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
    marginTop: 4,
  },
  secondaryText: { fontSize: 15, fontWeight: '700', color: C.accent },
  link: { minHeight: MIN_TOUCH, alignItems: 'center', justifyContent: 'center', marginTop: 4 },
  linkText: { fontSize: 14, fontWeight: '700', color: C.link },
  result: { fontSize: 14, lineHeight: 20, color: C.text, marginTop: 10 },
  error: { color: C.redText },
  disabled: { opacity: 0.6 },
  pressed: { opacity: 0.85 },
});
