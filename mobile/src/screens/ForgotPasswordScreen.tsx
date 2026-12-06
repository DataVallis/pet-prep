/**
 * ForgotPasswordScreen (M2-10b) — opened from »Ste pozabili geslo?« on ParentLoginScreen.
 * Step 1: e-mail → `POST /api/password/forgot` (always the same answer, no account enumeration).
 * Step 2: the 6-digit code from the e-mail + new password twice → `POST /api/password/reset`;
 * success → `onDone(email, password)` and the login screen signs in with the new password
 * (the server signed every old session out). Plain RN + JS only — ships over the air.
 */

import { useEffect, useState } from 'react';
import { ActivityIndicator, KeyboardAvoidingView, Platform, Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { ChevronLeft, KeyRound, Mail } from 'lucide-react-native';

import { Text, TextInput } from '@/components/ui/Text';
import { AUTH_STYLES } from '@/components/auth/authStyles';
import { BrandLogo } from '@/components/brand/BrandLogo';
import { api } from '@/api/client';
import {
  CODE_LENGTH,
  FORGOT_STRINGS as S,
  RESEND_SECONDS,
  mapResetError,
  normalizeCode,
  validateForgotEmail,
  validateReset,
  type ResetField,
} from '@/modules/auth/accountCodes';
import { normalizeEmail } from '@/modules/auth/signup';
import { light, palette } from '@/theme';

interface Props {
  /** Pre-filled from the login form. */
  initialEmail?: string;
  onBack: () => void;
  /** The password was changed — sign in with it. */
  onDone: (email: string, password: string) => void;
}

export default function ForgotPasswordScreen({ initialEmail = '', onBack, onDone }: Props) {
  const [step, setStep] = useState<'email' | 'code'>('email');
  const [email, setEmail] = useState(initialEmail);
  const [code, setCode] = useState('');
  const [password, setPassword] = useState('');
  const [passwordRepeat, setPasswordRepeat] = useState('');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<{ field: ResetField | null; message: string } | null>(null);
  const [wait, setWait] = useState(0);

  useEffect(() => {
    if (wait <= 0) return;
    const timer = setTimeout(() => setWait((s) => s - 1), 1000);
    return () => clearTimeout(timer);
  }, [wait]);

  const sendCode = async () => {
    if (busy) return;
    const problem = validateForgotEmail(email);
    if (problem) {
      setError({ field: 'email', message: problem });
      return;
    }
    setBusy(true);
    setError(null);
    try {
      await api.forgotPassword(normalizeEmail(email));
      setStep('code');
      setWait(RESEND_SECONDS);
    } catch (err) {
      setError(mapResetError(err));
    } finally {
      setBusy(false);
    }
  };

  const submit = async () => {
    if (busy) return;
    const problem = validateReset({ code, password, passwordRepeat });
    if (problem) {
      setError(problem);
      return;
    }
    setBusy(true);
    setError(null);
    try {
      const address = normalizeEmail(email);
      await api.resetPassword({ email: address, code, password, password_confirmation: passwordRepeat });
      onDone(address, password);
    } catch (err) {
      setError(mapResetError(err));
      setBusy(false);
    }
  };

  const invalid = (field: ResetField) => error?.field === field;

  return (
    <View style={styles.container}>
      <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.flex}>
        <ScrollView contentContainerStyle={styles.scrollContent} keyboardShouldPersistTaps="handled" showsVerticalScrollIndicator={false}>
          <Pressable onPress={onBack} hitSlop={10} style={styles.backRow} accessibilityRole="button" accessibilityLabel={S.back} testID="forgot-back">
            <ChevronLeft color={light.inkMuted} size={22} />
            <Text style={styles.backText}>{S.back}</Text>
          </Pressable>

          <View style={styles.header}>
            <BrandLogo width={150} tone="light" />
            <Text style={styles.title}>{S.title}</Text>
          </View>

          <View style={styles.formCard}>
            {step === 'email' ? (
              <>
                <Text style={styles.body}>{S.intro}</Text>
                <View style={styles.inputsContainer}>
                  <TextInput
                    style={[styles.input, invalid('email') && styles.inputInvalid]}
                    placeholder={S.email}
                    placeholderTextColor={light.inkFaint}
                    keyboardType="email-address"
                    autoCapitalize="none"
                    autoCorrect={false}
                    autoComplete="email"
                    value={email}
                    onChangeText={setEmail}
                    editable={!busy}
                    onSubmitEditing={() => void sendCode()}
                    testID="forgot-email"
                  />
                </View>
              </>
            ) : (
              <>
                <Text style={styles.body} testID="forgot-sent">
                  {S.sentTo(normalizeEmail(email))}
                </Text>
                <Text style={styles.hint}>{S.socialHint}</Text>
                <View style={styles.inputsContainer}>
                  <TextInput
                    style={[styles.input, styles.codeInput, invalid('code') && styles.inputInvalid]}
                    placeholder={S.code}
                    placeholderTextColor={light.inkFaint}
                    keyboardType="number-pad"
                    autoComplete="one-time-code"
                    textContentType="oneTimeCode"
                    maxLength={CODE_LENGTH + 2}
                    value={code}
                    onChangeText={(text) => setCode(normalizeCode(text))}
                    editable={!busy}
                    accessibilityLabel={S.code}
                    testID="forgot-code"
                  />
                  <TextInput
                    style={[styles.input, invalid('password') && styles.inputInvalid]}
                    placeholder={S.password}
                    placeholderTextColor={light.inkFaint}
                    secureTextEntry
                    autoComplete="new-password"
                    textContentType="newPassword"
                    value={password}
                    onChangeText={setPassword}
                    editable={!busy}
                    accessibilityLabel={S.password}
                    testID="forgot-password"
                  />
                  <TextInput
                    style={[styles.input, invalid('passwordRepeat') && styles.inputInvalid]}
                    placeholder={S.passwordRepeat}
                    placeholderTextColor={light.inkFaint}
                    secureTextEntry
                    autoComplete="new-password"
                    textContentType="newPassword"
                    value={passwordRepeat}
                    onChangeText={setPasswordRepeat}
                    editable={!busy}
                    onSubmitEditing={() => void submit()}
                    accessibilityLabel={S.passwordRepeat}
                    testID="forgot-password-repeat"
                  />
                  <Text style={styles.hint}>{S.passwordHint}</Text>
                </View>
              </>
            )}

            {error && (
              <View style={styles.errorBox} testID="forgot-error">
                <Text style={styles.errorText} accessibilityRole="alert">
                  {error.message}
                </Text>
              </View>
            )}

            <Pressable
              style={({ pressed }) => [styles.primaryButton, busy && styles.buttonDisabled, pressed && styles.pressed]}
              onPress={() => void (step === 'email' ? sendCode() : submit())}
              disabled={busy}
              accessibilityRole="button"
              accessibilityState={{ disabled: busy, busy }}
              testID="forgot-submit"
            >
              {busy ? (
                <ActivityIndicator color={palette.white} />
              ) : (
                <>
                  {step === 'email' ? <Mail color={palette.white} size={18} /> : <KeyRound color={palette.white} size={18} />}
                  <Text style={styles.primaryButtonText}>{step === 'email' ? S.send : S.submit}</Text>
                </>
              )}
            </Pressable>

            {step === 'code' && (
              <>
                <Pressable
                  onPress={() => void sendCode()}
                  disabled={busy || wait > 0}
                  hitSlop={8}
                  style={styles.switchRow}
                  accessibilityRole="button"
                  accessibilityState={{ disabled: busy || wait > 0 }}
                  testID="forgot-resend"
                >
                  <Text style={[styles.switchText, wait > 0 && styles.muted]}>{wait > 0 ? S.resendIn(wait) : S.resend}</Text>
                </Pressable>
                <Pressable
                  onPress={() => {
                    setStep('email');
                    setCode('');
                    setError(null);
                  }}
                  disabled={busy}
                  hitSlop={8}
                  style={styles.switchRow}
                  accessibilityRole="button"
                  testID="forgot-other-email"
                >
                  <Text style={styles.switchText}>{S.otherEmail}</Text>
                </Pressable>
              </>
            )}
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </View>
  );
}

const styles = StyleSheet.create({
  ...AUTH_STYLES,
  body: { fontSize: 15, lineHeight: 22, color: light.ink, marginBottom: 14 },
  hint: { fontSize: 13, lineHeight: 19, color: light.inkMuted, marginBottom: 12 },
  codeInput: { fontSize: 22, letterSpacing: 6, textAlign: 'center' },
  muted: { color: light.inkMuted },
});
