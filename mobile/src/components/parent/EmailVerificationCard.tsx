/**
 * M2-10b dashboard card »Potrdite e-pošto«: shown only while the signed-in user (from the
 * sign-in / `GET /api/user` restore, kept in `appStore.user`) has `email_verified: false`
 * (missing key = older server → never; `shouldOfferEmailVerification`). No extra request.
 * Never blocks anything. The parent types the 6-digit code from the sign-up e-mail
 * (`POST /api/parent/email/verify`) or asks for a new one (`POST /api/parent/email/verification`,
 * one a minute). »Pozneje« hides it until the app is opened again.
 */

import { useEffect, useState } from 'react';
import { ActivityIndicator, Pressable, StyleSheet, View } from 'react-native';

import { PARENT_COLORS as C } from '@/components/parent/ParentUi';
import { Text, TextInput } from '@/components/ui/Text';
import { api } from '@/api/client';
import { useAppStore } from '@/store/appStore';
import {
  CODE_LENGTH,
  EMAIL_VERIFY_STRINGS as S,
  RESEND_SECONDS,
  isCompleteCode,
  mapVerifyError,
  normalizeCode,
  resendWaitSeconds,
  shouldOfferEmailVerification,
} from '@/modules/auth/accountCodes';
import { fonts, MIN_TOUCH, radius, tightTracking } from '@/theme';

export default function EmailVerificationCard() {
  const user = useAppStore((s) => s.user);
  const setUser = useAppStore((s) => s.setUser);
  const [hidden, setHidden] = useState(false);
  const [code, setCode] = useState('');
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState<{ error: boolean; text: string } | null>(null);
  const [wait, setWait] = useState(0);
  const [done, setDone] = useState(false);

  useEffect(() => {
    if (wait <= 0) return;
    const timer = setTimeout(() => setWait((s) => s - 1), 1000);
    return () => clearTimeout(timer);
  }, [wait]);

  useEffect(() => {
    if (!done) return;
    const timer = setTimeout(() => setHidden(true), 4000);
    return () => clearTimeout(timer);
  }, [done]);

  if (hidden) return null;
  if (!done && !shouldOfferEmailVerification(user)) return null;

  if (done) {
    return (
      <View style={styles.card} testID="email-verify-card">
        <Text style={styles.done} accessibilityRole="alert" testID="email-verify-done">
          {S.done}
        </Text>
      </View>
    );
  }

  const markVerified = () => {
    const current = useAppStore.getState().user;
    if (current) setUser({ ...current, email_verified: true });
  };

  const confirm = async () => {
    if (busy) return;
    if (!isCompleteCode(code)) {
      setMessage({ error: true, text: S.errors.codeIncomplete });
      return;
    }
    setBusy(true);
    setMessage(null);
    try {
      await api.verifyEmail(code);
      setDone(true);
      markVerified();
    } catch (err) {
      setMessage({ error: true, text: mapVerifyError(err) });
    } finally {
      setBusy(false);
    }
  };

  const resend = async () => {
    if (busy || wait > 0) return;
    setBusy(true);
    setMessage(null);
    try {
      const res = await api.sendEmailVerification();
      if (res.status === 'already_verified') {
        setDone(true);
        markVerified();
        return;
      }
      setCode('');
      setWait(res.retry_after > 0 ? res.retry_after : RESEND_SECONDS);
      setMessage({ error: false, text: S.sent });
    } catch (err) {
      const seconds = resendWaitSeconds(err);
      if (seconds !== null) setWait(seconds);
      setMessage({ error: true, text: mapVerifyError(err) });
    } finally {
      setBusy(false);
    }
  };

  return (
    <View style={styles.card} testID="email-verify-card">
      <Text style={styles.title} accessibilityRole="header">
        {S.title}
      </Text>
      <Text style={styles.body}>{S.body(user?.email ?? '')}</Text>
      <TextInput
        style={styles.input}
        placeholder={S.code}
        placeholderTextColor={C.faint}
        keyboardType="number-pad"
        autoComplete="one-time-code"
        textContentType="oneTimeCode"
        maxLength={CODE_LENGTH + 2}
        value={code}
        onChangeText={(text) => setCode(normalizeCode(text))}
        editable={!busy}
        accessibilityLabel={S.code}
        onSubmitEditing={() => void confirm()}
        testID="email-verify-code"
      />
      {message && (
        <Text style={message.error ? styles.error : styles.info} accessibilityRole="alert" testID="email-verify-message">
          {message.text}
        </Text>
      )}
      <View style={styles.actions}>
        <Pressable
          style={({ pressed }) => [styles.secondary, pressed && styles.pressed]}
          onPress={() => void resend()}
          disabled={busy || wait > 0}
          accessibilityRole="button"
          accessibilityState={{ disabled: busy || wait > 0 }}
          testID="email-verify-resend"
        >
          <Text style={[styles.secondaryText, wait <= 0 && styles.link]}>{wait > 0 ? S.resendIn(wait) : S.resend}</Text>
        </Pressable>
        <Pressable
          style={({ pressed }) => [styles.secondary, pressed && styles.pressed]}
          onPress={() => setHidden(true)}
          disabled={busy}
          accessibilityRole="button"
          testID="email-verify-later"
        >
          <Text style={styles.secondaryText}>{S.later}</Text>
        </Pressable>
        <Pressable
          style={({ pressed }) => [styles.primary, (busy || !isCompleteCode(code)) && styles.disabled, pressed && styles.pressed]}
          onPress={() => void confirm()}
          disabled={busy}
          accessibilityRole="button"
          accessibilityState={{ disabled: busy, busy }}
          testID="email-verify-submit"
        >
          {busy ? <ActivityIndicator color={C.card} /> : <Text style={styles.primaryText}>{S.submit}</Text>}
        </Pressable>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  card: { borderRadius: radius.card, padding: 16, gap: 10, backgroundColor: C.card, borderWidth: 1, borderColor: C.accentBorder },
  title: { fontFamily: fonts.display, fontSize: 18, letterSpacing: tightTracking(18), color: C.text },
  body: { fontSize: 13, lineHeight: 18, color: C.muted },
  input: {
    minHeight: MIN_TOUCH,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: C.border,
    paddingHorizontal: 14,
    fontSize: 20,
    letterSpacing: 6,
    textAlign: 'center',
    color: C.text,
  },
  error: { fontSize: 13, color: C.redText },
  info: { fontSize: 13, color: C.link },
  done: { fontSize: 14, fontWeight: '600', color: C.link },
  actions: { flexDirection: 'row', justifyContent: 'flex-end', alignItems: 'center', flexWrap: 'wrap', gap: 6 },
  primary: { minHeight: MIN_TOUCH, paddingHorizontal: 16, borderRadius: 14, backgroundColor: C.accent, alignItems: 'center', justifyContent: 'center' },
  primaryText: { fontSize: 14, fontWeight: '700', color: C.card },
  secondary: { minHeight: MIN_TOUCH, paddingHorizontal: 10, alignItems: 'center', justifyContent: 'center' },
  secondaryText: { fontSize: 14, fontWeight: '600', color: C.muted },
  link: { color: C.link },
  disabled: { opacity: 0.5 },
  pressed: { opacity: 0.85 },
});
