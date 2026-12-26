/**
 * M6-C05 (CHAPTERS_SPEC §3.4) — the vet check-up of chapter 2: pack the bag, go at the right time
 * (never within an hour after a meal), keep the dog calm at each step and at home. The child's
 * FIRST pick counts; a wrong pick shows the right one and why. No needles, no pain, no own clip.
 */

import { useEffect, useState } from 'react';
import { Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { Check, Star, Stethoscope } from 'lucide-react-native';

import { Text } from '@/components/ui/Text';
import { readVetCheckupRefusal, useCompleteVetCheckup } from '@/hooks/queries/useVetCheckup';
import { t, tSpecies } from '@/i18n';
import { CatOverlayFrame, PrimaryButton, styles as gameStyles } from '@/modules/catCare/CatGameParts';
import { bagIsRight, minutesToWait, scoreOf, vetText, type VetCheckup } from '@/modules/vetCheckup/vetCheckup';
import { MIN_TOUCH, alpha, palette, radius } from '@/theme';

type Phase = { kind: 'bag' } | { kind: 'time' } | { kind: 'step'; index: number } | { kind: 'send' };

export default function VetCheckupOverlay({ checkup, onClose }: { checkup: VetCheckup; onClose: () => void }) {
  const complete = useCompleteVetCheckup();
  const [phase, setPhase] = useState<Phase>({ kind: 'bag' });
  const [packed, setPacked] = useState<readonly string[]>([]);
  const [firstPacked, setFirstPacked] = useState<readonly string[] | null>(null);
  const [answers, setAnswers] = useState<Record<string, string>>({});
  const [now, setNow] = useState(() => Date.now());
  const wait = minutesToWait(checkup.just_ate_until, now);

  // The »just ate« wait counts down on screen.
  useEffect(() => {
    if (phase.kind !== 'time' || wait === 0) return;
    const id = setInterval(() => setNow(Date.now()), 15_000);
    return () => clearInterval(id);
  }, [phase.kind, wait]);

  const refusal = readVetCheckupRefusal(complete.error);
  const send = () => complete.mutate({ packed: [...(firstPacked ?? packed)], answers });

  const body = () => {
    if (complete.isSuccess) {
      const stars = complete.data?.stars ?? scoreOf(checkup, firstPacked ?? packed, answers).stars;
      return (
        <View style={gameStyles.centered} testID="vet-done">
          <Text style={gameStyles.resultTitle}>{t(vetText(checkup, 'resultTitle'))}</Text>
          <View style={styles.stars} accessible accessibilityLabel={t('extras:vet.stars', { count: stars })} testID="vet-stars">
            {[1, 2, 3].map((n) => (
              <Star key={n} size={28} color={palette.mint} fill={n <= stars ? palette.mint : 'transparent'} />
            ))}
          </View>
          <Text style={gameStyles.bodyCenter}>{tSpecies(vetText(checkup, `result.${Math.min(3, Math.max(1, stars)) as 1 | 2 | 3}`), 'dog')}</Text>
          <PrimaryButton label={t('extras:vet.close')} onPress={onClose} testID="vet-close-done" />
        </View>
      );
    }

    if (phase.kind === 'bag') {
      const checked = firstPacked !== null;
      const right = checked && bagIsRight(firstPacked, checkup.bag);
      const toggle = (key: string) => setPacked((p) => (p.includes(key) ? p.filter((k) => k !== key) : [...p, key]));
      return (
        <ScrollView contentContainerStyle={gameStyles.content}>
          <Text style={gameStyles.body}>{t(vetText(checkup, 'intro'))}</Text>
          <Text style={gameStyles.bodyStrong}>{t('extras:vet.bagTitle')}</Text>
          {checkup.bag_options.map((key) => (
            <Option
              key={key}
              role="checkbox"
              checked={packed.includes(key)}
              label={tSpecies(`extras:vet.bag.${key}`, 'dog')}
              onPress={() => !checked && toggle(key)}
              disabled={checked}
              testID={`vet-bag-${key}`}
            />
          ))}
          {checked && (
            <Text style={[gameStyles.note, right && styles.right]} accessibilityRole="alert" testID="vet-bag-feedback">
              {t(right ? 'extras:vet.bagRight' : 'extras:vet.bagWrong')}
            </Text>
          )}
          {checked ? (
            <PrimaryButton label={t('extras:vet.next')} onPress={() => setPhase({ kind: 'time' })} testID="vet-next" />
          ) : (
            <PrimaryButton
              label={t('extras:vet.pack')}
              onPress={() => {
                setFirstPacked([...packed]);
                setPacked([...checkup.bag]);
              }}
              disabled={packed.length === 0}
              testID="vet-pack"
            />
          )}
        </ScrollView>
      );
    }

    if (phase.kind === 'time') {
      return (
        <ScrollView contentContainerStyle={gameStyles.content}>
          <Text style={gameStyles.bodyStrong}>{t('extras:vet.timeTitle')}</Text>
          <Text style={gameStyles.body} testID={wait > 0 ? 'vet-time-wait' : 'vet-time-ok'}>
            {wait > 0 ? t('extras:vet.timeWait', { count: wait }) : t('extras:vet.timeOk')}
          </Text>
          <PrimaryButton label={t('extras:vet.go')} onPress={() => setPhase({ kind: 'step', index: 0 })} disabled={wait > 0} testID="vet-go" />
        </ScrollView>
      );
    }

    if (phase.kind === 'step') {
      const step = checkup.steps[phase.index];
      if (step === undefined) return null;
      const picked = answers[step.key];
      const last = phase.index === checkup.steps.length - 1;
      return (
        <ScrollView contentContainerStyle={gameStyles.content}>
          <Text style={gameStyles.muted}>{`${phase.index + 1} / ${checkup.steps.length}`}</Text>
          <Text style={gameStyles.bodyStrong}>{tSpecies(`extras:vet.steps.${step.key}.q`, 'dog')}</Text>
          {step.options.map((option) => (
            <Option
              key={option}
              role="radio"
              checked={picked === option || (picked !== undefined && option === step.right)}
              label={tSpecies(`extras:vet.steps.${step.key}.options.${option}`, 'dog')}
              onPress={() => picked === undefined && setAnswers((a) => ({ ...a, [step.key]: option }))}
              disabled={picked !== undefined}
              testID={`vet-${step.key}-${option}`}
            />
          ))}
          {picked !== undefined && (
            <Text style={[gameStyles.note, picked === step.right && styles.right]} accessibilityRole="alert" testID="vet-step-feedback">
              {tSpecies(`extras:vet.steps.${step.key}.${picked === step.right ? 'right' : 'wrong'}`, 'dog')}
            </Text>
          )}
          {picked !== undefined && (
            <PrimaryButton
              label={t(last ? 'extras:vet.send' : 'extras:vet.next')}
              onPress={() => (last ? (setPhase({ kind: 'send' }), send()) : setPhase({ kind: 'step', index: phase.index + 1 }))}
              testID={last ? 'vet-send' : 'vet-next'}
            />
          )}
        </ScrollView>
      );
    }

    // Sending (or failed).
    return (
      <View style={gameStyles.centered} testID="vet-sending">
        {complete.isError ? (
          <>
            <Text style={gameStyles.bodyCenter} accessibilityRole="alert" testID="vet-error">
              {refusal?.reason === 'just_ate'
                ? t('extras:vet.timeWait', { count: Math.max(1, minutesToWait(refusal.waitUntil)) })
                : refusal !== null && ['pet_away', 'already_done', 'not_due'].includes(refusal.reason)
                  ? tSpecies(`extras:vet.refused.${refusal.reason}`, 'dog')
                  : t('extras:vet.error')}
            </Text>
            {refusal === null ? (
              <PrimaryButton label={t('extras:vet.send')} onPress={send} testID="vet-retry" />
            ) : (
              <PrimaryButton label={t('extras:vet.close')} onPress={onClose} testID="vet-close-error" />
            )}
          </>
        ) : (
          <Text style={gameStyles.bodyCenter}>…</Text>
        )}
      </View>
    );
  };

  return (
    <CatOverlayFrame title={t('extras:vet.title')} icon={<Stethoscope color={palette.mint} size={22} />} onClose={onClose} testID="vet-checkup">
      {body()}
    </CatOverlayFrame>
  );
}

function Option({ role, checked, label, onPress, disabled, testID }: { role: 'radio' | 'checkbox'; checked: boolean; label: string; onPress: () => void; disabled: boolean; testID: string }) {
  return (
    <Pressable
      accessibilityRole={role}
      accessibilityState={{ checked, disabled }}
      onPress={onPress}
      style={({ pressed }) => [styles.option, checked && styles.checked, pressed && !disabled && gameStyles.pressed]}
      testID={testID}
    >
      <Text style={styles.optionText}>{label}</Text>
      {checked && <Check color={palette.mint} size={18} />}
    </Pressable>
  );
}

const styles = StyleSheet.create({
  option: {
    minHeight: MIN_TOUCH,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 8,
    paddingHorizontal: 16,
    paddingVertical: 10,
    borderRadius: radius.card,
    backgroundColor: alpha(palette.white, 0.08),
    borderWidth: 1,
    borderColor: alpha(palette.white, 0.2),
  },
  checked: { borderColor: palette.mint, backgroundColor: alpha(palette.mint, 0.16) },
  optionText: { flexShrink: 1, color: palette.white, fontSize: 16, lineHeight: 22 },
  right: { color: palette.mint },
  stars: { flexDirection: 'row', gap: 8 },
});
