/**
 * M6-A02 AI assistant of the family's real pet (PHASE2_SPEC §7) — the parent's chat. Emergency line
 * and the vet's phone on top, then the messages with their urgency, below the consent card or the
 * question field. The server recognises emergencies, counts the questions and writes the answers.
 */

import { useContext, useRef, useState, type ReactNode } from 'react';
import { ActivityIndicator, KeyboardAvoidingView, Linking, Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { ChevronLeft, Phone } from 'lucide-react-native';
import { SafeAreaInsetsContext } from 'react-native-safe-area-context';

import { animateDisclosure, ExpandRow } from '@/components/parent/Disclosure';
import { PARENT_COLORS as C } from '@/components/parent/ParentUi';
import { Text, TextInput } from '@/components/ui/Text';
import { useAskAssistant, useAssistantAction, useAssistantChat } from '@/hooks/queries/useRealPetAssistant';
import { useReduceMotion } from '@/hooks/useReduceMotion';
import { t } from '@/i18n';
import { privacyUrl } from '@/modules/auth/signup';
import {
  ASSISTANT_CONSENT_VERSION,
  assistantErrorText,
  followUpOf,
  formatMessageTime,
  isAnswerPending,
  mapAssistantError,
  QUESTION_MAX,
  questionsLeft,
  questionText,
  telUrl,
  type AssistantChat,
  type AssistantMessage,
  type AssistantVet,
  type Urgency,
} from '@/modules/realPet/assistant';
import { formatDay } from '@/modules/realPet/realPet';
import { fonts, light, MIN_TOUCH, radius, tightTracking } from '@/theme';

interface Props {
  petId: number;
  petName: string;
  /** M6-P05: false = the subscription is not running → read only. */
  canAsk: boolean;
  onBack: () => void;
}

export default function RealPetAssistantScreen({ petId, petName, canAsk, onBack }: Props) {
  const chat = useAssistantChat(petId);
  const ask = useAskAssistant(petId);
  const scroll = useRef<ScrollView>(null);
  const safeBottom = useContext(SafeAreaInsetsContext)?.bottom ?? 0;
  const [draft, setDraft] = useState('');
  const data = chat.data ?? null;

  const send = async (text: string, notEmergency = false) => {
    if (ask.isPending) return false;
    try {
      await ask.mutateAsync({ text, notEmergency });
      return true;
    } catch {
      return false; // shown from `ask.error`
    }
  };
  const sendDraft = async () => {
    const text = questionText(draft);
    if (text !== null && (await send(text))) setDraft('');
  };

  const blocked = data === null || ask.isPending || isAnswerPending(data);
  const mayAsk = data !== null && canAsk && data.consent.accepted && questionsLeft(data) > 0;
  const followUp = mayAsk ? followUpOf(data.messages) : null;

  let footer: ReactNode = null;
  if (data !== null) {
    if (!canAsk) footer = <Text style={styles.muted} testID="assistant-read-only">{t('realPet:errors.subscription_required')}</Text>;
    else if (!data.consent.accepted) footer = null; // the consent card is in the scroll: long text
    else if (questionsLeft(data) === 0)
      footer = (
        <Text style={styles.muted} testID="assistant-quota-reached">
          {t('realPet:assistant.quotaReached', { date: formatDay(data.quota.resetsOn) })}
        </Text>
      );
    else
      footer = (
        <>
          <View style={styles.inline}>
            <TextInput
              style={[styles.input, styles.flex]}
              value={draft}
              onChangeText={setDraft}
              placeholder={t('realPet:assistant.placeholder', { name: petName })}
              placeholderTextColor={light.inkFaint}
              accessibilityLabel={t('realPet:assistant.placeholder', { name: petName })}
              maxLength={QUESTION_MAX}
              multiline
              testID="assistant-input"
            />
            <Button
              label={t('realPet:assistant.send')}
              onPress={() => void sendDraft()}
              busy={ask.isPending}
              disabled={blocked || questionText(draft) === null}
              testID="assistant-send"
            />
          </View>
          <Text style={styles.small} testID="assistant-quota">
            {t('realPet:assistant.quota', { left: questionsLeft(data), limit: data.quota.limit })}
          </Text>
        </>
      );
  }

  return (
    <View style={styles.root} testID="assistant-screen">
      <View style={styles.header}>
        <Pressable onPress={onBack} hitSlop={8} accessibilityRole="button" accessibilityLabel={t('realPet:back')} testID="assistant-back">
          <ChevronLeft color={C.accent} size={26} />
        </Pressable>
        <Text style={styles.headerTitle} numberOfLines={1} accessibilityRole="header">
          {t('realPet:assistant.title')} · {petName}
        </Text>
      </View>
      {/* `padding` on Android too: the question field sits at the bottom edge and an edge-to-edge window
          may not resize for the keyboard (the padding is 0 when it does). */}
      <KeyboardAvoidingView behavior="padding" style={styles.flex}>
        <ScrollView
          ref={scroll}
          style={styles.flex}
          contentContainerStyle={styles.content}
          keyboardShouldPersistTaps="handled"
          // The newest message is at the bottom; without consent the parent starts reading at the top.
          onContentSizeChange={() => data?.consent.accepted && scroll.current?.scrollToEnd({ animated: false })}
        >
          <View style={styles.card} testID="assistant-emergency">
            <Text style={styles.strong}>{t('realPet:assistant.emergencyTitle')}</Text>
            <Text style={styles.body}>{t('realPet:assistant.emergencyBody')}</Text>
            {data && <CallVet vet={data.vet} testID="assistant-call-vet" />}
          </View>
          <Text style={styles.small}>{t('realPet:assistant.disclaimer')}</Text>
          {chat.isLoading && <ActivityIndicator color={C.accent} style={styles.loading} />}
          {!chat.isLoading && data === null && (
            <>
              <ErrorText text={assistantErrorText(mapAssistantError(chat.error))} />
              <Button label={t('realPet:assistant.retry')} onPress={() => void chat.refetch()} secondary testID="assistant-reload" />
            </>
          )}
          {data && data.messages.length === 0 && data.consent.accepted && (
            <Text style={styles.muted} testID="assistant-empty">
              {t('realPet:assistant.empty', { name: petName })}
            </Text>
          )}
          {data?.messages.map((m) => (m.role === 'parent' ? <Question key={m.id} message={m} /> : <Answer key={m.id} message={m} vet={data.vet} />))}
          {followUp && (
            <Button
              label={t(followUp.kind === 'retry' ? 'realPet:assistant.askAgain' : 'realPet:assistant.notEmergency')}
              onPress={() => void send(followUp.text, followUp.kind === 'not_emergency')}
              disabled={blocked}
              secondary
              testID={`assistant-${followUp.kind}`}
            />
          )}
          {ask.error && <ErrorText text={assistantErrorText(mapAssistantError(ask.error))} />}
          {data && canAsk && !data.consent.accepted && <ConsentCard petId={petId} chat={data} />}
          {data && (data.messages.length > 0 || data.consent.accepted) && <PrivacySection petId={petId} chat={data} />}
        </ScrollView>
        {footer && <View style={[styles.footer, { paddingBottom: 12 + safeBottom }]}>{footer}</View>}
      </KeyboardAvoidingView>
    </View>
  );
}

function CallVet({ vet, testID }: { vet: AssistantVet; testID: string }) {
  const url = telUrl(vet.phone);
  if (url === null) return <Text style={styles.small}>{t('realPet:assistant.noVet')}</Text>;
  return (
    <Pressable style={({ pressed }) => [styles.call, pressed && styles.pressed]} onPress={() => void Linking.openURL(url).catch(() => undefined)} accessibilityRole="button" testID={testID}>
      <Phone color={C.card} size={16} />
      <Text style={styles.callText}>{t('realPet:vet.call', { vet: vet.name ?? vet.phone })}</Text>
    </Pressable>
  );
}

function Question({ message }: { message: AssistantMessage }) {
  return (
    <View style={styles.question} testID={`assistant-message-${message.id}`}>
      <Text style={styles.body} selectable>
        {message.text}
      </Text>
      <Text style={styles.small}>{[message.mine ? null : t('realPet:assistant.otherParent'), formatMessageTime(message.createdAt)].filter(Boolean).join(' · ')}</Text>
    </View>
  );
}

const URGENCY_COLOR: Record<Urgency, { bg: string; text: string }> = {
  now: { bg: C.redSoft, text: C.redText },
  today: { bg: C.redSoft, text: C.redText },
  soon: { bg: C.yellowSoft, text: C.yellowText },
  watch: { bg: C.yellowSoft, text: C.yellowText },
  info: { bg: C.greenSoft, text: C.greenText },
};

function Answer({ message, vet }: { message: AssistantMessage; vet: AssistantVet }) {
  if (message.status === 'pending')
    return (
      <View style={[styles.answer, styles.inline]} accessibilityLiveRegion="polite" testID={`assistant-message-${message.id}`}>
        <ActivityIndicator color={C.accent} />
        <Text style={styles.muted}>{t('realPet:assistant.thinking')}</Text>
      </View>
    );
  if (message.status === 'failed')
    return (
      <View style={styles.answer} accessibilityLiveRegion="polite" testID={`assistant-message-${message.id}`}>
        <Text style={styles.muted}>{t('realPet:assistant.failed')}</Text>
      </View>
    );
  const color = message.urgency && URGENCY_COLOR[message.urgency];
  return (
    <View style={[styles.answer, message.urgency === 'now' && styles.answerNow]} accessibilityLiveRegion="polite" testID={`assistant-message-${message.id}`}>
      {message.urgency && color && (
        <View style={[styles.pill, { backgroundColor: color.bg }]}>
          <Text style={[styles.pillText, { color: color.text }]}>{t(`realPet:assistant.urgency.${message.urgency}`)}</Text>
        </View>
      )}
      <Text style={styles.body} selectable>
        {message.text}
      </Text>
      {(message.urgency === 'now' || message.urgency === 'today') && <CallVet vet={vet} testID={`assistant-call-vet-${message.id}`} />}
      <Text style={styles.small}>
        {t(message.source === 'rule' ? 'realPet:assistant.byRule' : 'realPet:assistant.byAi')} · {formatMessageTime(message.createdAt)}
      </Text>
    </View>
  );
}

/** Everything the parent agrees to is visible — never behind »več o tem«. */
function ConsentCard({ petId, chat }: { petId: number; chat: AssistantChat }) {
  const accept = useAssistantAction(petId, 'accept');
  if (chat.consent.version !== ASSISTANT_CONSENT_VERSION)
    return (
      <View style={styles.card} testID="assistant-update-app">
        <Text style={styles.body}>{t('realPet:assistant.errors.updateApp')}</Text>
      </View>
    );
  return (
    <View style={styles.card} testID="assistant-consent">
      <Text style={styles.strong} accessibilityRole="header">
        {t('realPet:assistant.consent.title')}
      </Text>
      <Text style={styles.body}>{t('realPet:assistant.consent.what')}</Text>
      <Text style={styles.body}>{t('realPet:assistant.consent.who')}</Text>
      <Text style={styles.body}>{t('realPet:assistant.consent.names')}</Text>
      <Text style={styles.body}>{t('realPet:assistant.consent.keep', { days: chat.retentionDays })}</Text>
      <Text style={styles.body}>{t('realPet:assistant.consent.withdraw')}</Text>
      <Pressable onPress={() => void Linking.openURL(privacyUrl())} accessibilityRole="link" style={styles.linkRow} testID="assistant-privacy-link">
        <Text style={styles.link}>{t('realPet:subscription.privacyLink')}</Text>
      </Pressable>
      <Button label={t('realPet:assistant.consent.accept')} onPress={() => accept.mutate()} busy={accept.isPending} testID="assistant-accept" />
      {accept.error && <ErrorText text={assistantErrorText(mapAssistantError(accept.error))} />}
    </View>
  );
}

function PrivacySection({ petId, chat }: { petId: number; chat: AssistantChat }) {
  const clear = useAssistantAction(petId, 'clear');
  const withdraw = useAssistantAction(petId, 'withdraw');
  const reduceMotion = useReduceMotion();
  const [open, setOpen] = useState(false);
  const [confirming, setConfirming] = useState(false);
  const error = clear.error ?? withdraw.error;
  return (
    <View>
      <ExpandRow
        label={t('realPet:assistant.privacy.title')}
        accessibilityLabel={t('realPet:assistant.privacy.title')}
        expanded={open}
        onToggle={() => {
          animateDisclosure(reduceMotion);
          setOpen((v) => !v);
        }}
        testID="assistant-privacy"
      />
      {open && (
        <View style={styles.stack}>
          <Text style={styles.small}>{t('realPet:assistant.privacy.body', { days: chat.retentionDays })}</Text>
          {chat.messages.length > 0 &&
            (confirming ? (
              <>
                <Text style={styles.body}>{t('realPet:assistant.privacy.clearConfirm')}</Text>
                <Button
                  label={t('realPet:delete.yes')}
                  onPress={() => clear.mutate(undefined, { onSuccess: () => setConfirming(false) })}
                  busy={clear.isPending}
                  danger
                  testID="assistant-clear-yes"
                />
                <Button label={t('realPet:delete.no')} onPress={() => setConfirming(false)} secondary testID="assistant-clear-no" />
              </>
            ) : (
              <Button label={t('realPet:assistant.privacy.clear')} onPress={() => setConfirming(true)} secondary testID="assistant-clear" />
            ))}
          {chat.consent.accepted && (
            <Button label={t('realPet:assistant.privacy.withdraw')} onPress={() => withdraw.mutate()} busy={withdraw.isPending} secondary testID="assistant-withdraw" />
          )}
          {error && <ErrorText text={assistantErrorText(mapAssistantError(error))} />}
        </View>
      )}
    </View>
  );
}

function Button(props: { label: string; onPress: () => void; busy?: boolean; disabled?: boolean; secondary?: boolean; danger?: boolean; testID: string }) {
  const { label, onPress, busy = false, disabled = false, secondary = false, danger = false, testID } = props;
  const off = busy || disabled;
  return (
    <Pressable
      style={({ pressed }) => [styles.button, secondary && styles.secondary, danger && styles.danger, off && styles.disabled, pressed && styles.pressed]}
      onPress={onPress}
      disabled={off}
      accessibilityRole="button"
      accessibilityState={{ disabled: off, busy }}
      testID={testID}
    >
      {busy ? <ActivityIndicator color={secondary ? C.accent : C.card} /> : <Text style={[styles.buttonText, secondary && styles.secondaryText]}>{label}</Text>}
    </Pressable>
  );
}

function ErrorText({ text }: { text: string }) {
  return (
    <Text style={styles.error} accessibilityRole="alert" testID="assistant-error">
      {text}
    </Text>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, backgroundColor: C.bg },
  flex: { flex: 1 },
  header: { flexDirection: 'row', alignItems: 'center', gap: 8, paddingHorizontal: 16, paddingTop: 56, paddingBottom: 12 },
  headerTitle: { flex: 1, fontSize: 20, color: C.text, fontFamily: fonts.display, letterSpacing: tightTracking(20) },
  content: { padding: 16, gap: 12, paddingBottom: 24 },
  loading: { marginTop: 32 },
  stack: { gap: 10 },
  card: { gap: 10, padding: 16, borderRadius: radius.card, borderWidth: 1, borderColor: C.border, backgroundColor: C.card },
  strong: { fontSize: 16, fontWeight: '700', color: C.text },
  body: { fontSize: 15, lineHeight: 21, color: C.text },
  muted: { fontSize: 14, color: C.muted },
  small: { fontSize: 12, color: C.muted },
  question: { alignSelf: 'flex-end', maxWidth: '85%', gap: 4, padding: 12, borderRadius: radius.card, borderWidth: 1, borderColor: C.accentBorder, backgroundColor: C.accentSoft },
  answer: { alignSelf: 'flex-start', maxWidth: '92%', gap: 8, padding: 12, borderRadius: radius.card, borderWidth: 1, borderColor: C.border, backgroundColor: C.card },
  answerNow: { borderColor: C.red },
  pill: { alignSelf: 'flex-start', paddingHorizontal: 10, paddingVertical: 4, borderRadius: 999 },
  pillText: { fontSize: 13, fontWeight: '700' },
  call: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, minHeight: MIN_TOUCH, paddingHorizontal: 16, borderRadius: radius.button, backgroundColor: C.red },
  callText: { color: C.card, fontSize: 15, fontWeight: '700', flexShrink: 1 },
  linkRow: { minHeight: MIN_TOUCH, justifyContent: 'center' },
  link: { fontSize: 14, color: C.link, textDecorationLine: 'underline' },
  footer: { gap: 6, paddingHorizontal: 16, paddingTop: 12, borderTopWidth: 1, borderTopColor: C.border, backgroundColor: C.card },
  inline: { flexDirection: 'row', alignItems: 'flex-end', gap: 8 },
  input: { minHeight: MIN_TOUCH, maxHeight: 120, paddingHorizontal: 12, paddingVertical: 10, borderRadius: radius.input, borderWidth: 1, borderColor: C.border, color: C.text, fontSize: 15, backgroundColor: C.card },
  button: { minHeight: MIN_TOUCH, borderRadius: radius.button, backgroundColor: C.accent, alignItems: 'center', justifyContent: 'center', paddingHorizontal: 16 },
  buttonText: { color: C.card, fontSize: 15, fontWeight: '700' },
  secondary: { backgroundColor: C.card, borderWidth: 1, borderColor: C.border },
  secondaryText: { color: C.accent },
  danger: { backgroundColor: C.red },
  error: { color: C.red, fontSize: 13, fontWeight: '600' },
  disabled: { opacity: 0.5 },
  pressed: { opacity: 0.85 },
});
