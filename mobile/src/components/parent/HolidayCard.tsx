/**
 * M6-N03 (PRODUCT_SPEC §14.3): the parent announces a holiday with a pet-sitter in »Nadzor«.
 * Two steppers (first day, number of days — no free text), then the state: did the child
 * prepare the care, cancel it, or bring a pet on holiday back now. Nothing when the server
 * does not offer it (admin switch).
 */

import { useState } from 'react';
import { Pressable, StyleSheet, View } from 'react-native';
import { Minus, Plus } from 'lucide-react-native';

import { ApiError } from '@/api/client';
import { Text } from '@/components/ui/Text';
import { Card, PARENT_COLORS as C, SectionTitle } from '@/components/parent/ParentUi';
import { useParentHoliday, useSaveHoliday } from '@/hooks/queries/useHoliday';
import { t } from '@/i18n';
import { addDays } from '@/modules/holiday/holiday';
import { formatDay } from '@/modules/realPet/realPet';
import { MIN_TOUCH, palette } from '@/theme';

interface HolidayCardProps {
  petId: number;
  petName: string;
  /** The pet plays (born, active, no game over). */
  enabled: boolean;
}

export default function HolidayCard({ petId, petName, enabled }: HolidayCardProps) {
  const card = useParentHoliday(petId, enabled).data ?? null;
  const save = useSaveHoliday(petId);
  const [form, setForm] = useState<{ start: string; days: number } | null>(null);
  if (!enabled || card === null || (!card.available && card.holiday === null)) return null;

  const testID = `holiday-${petId}`;
  const busy = save.isPending;
  const range = (from: string, to: string) => (from === to ? formatDay(from) : `${formatDay(from)} – ${formatDay(to)}`);

  const error = save.isError && (
    <Text style={styles.error} accessibilityRole="alert" testID={`${testID}-error`}>
      {t(save.error instanceof ApiError && save.error.status === 422 ? 'extras:holiday.parent.refused' : 'extras:holiday.parent.error')}
    </Text>
  );

  if (card.holiday !== null) {
    const { holiday } = card;
    const active = holiday.status === 'active';
    return (
      <Card testID={testID}>
        <SectionTitle>{t('extras:holiday.parent.title', { name: petName })}</SectionTitle>
        <Text style={styles.strong}>{range(holiday.starts_on, holiday.ends_on)}</Text>
        <Text style={styles.line} testID={`${testID}-status`}>
          {active
            ? t('extras:holiday.parent.active')
            : holiday.prepared && holiday.sitter !== null
              ? t('extras:holiday.parent.prepared', { sitter: t(`extras:holiday.sitters.${holiday.sitter}`) })
              : t('extras:holiday.parent.notPrepared')}
        </Text>
        {!holiday.resumes && (
          <Text style={styles.muted} testID={`${testID}-stays-stopped`}>
            {t('extras:holiday.parent.staysStopped')}
          </Text>
        )}
        <Action label={t(!active ? 'extras:holiday.parent.cancelPlan' : holiday.resumes ? 'extras:holiday.parent.endNow' : 'extras:holiday.parent.endStopped')} onPress={() => save.mutate(null)} disabled={busy} testID={`${testID}-cancel`} />
        {error}
      </Card>
    );
  }

  if (form === null) {
    return (
      <Card testID={testID}>
        <SectionTitle>{t('extras:holiday.parent.title', { name: petName })}</SectionTitle>
        <Text style={styles.line}>{t('extras:holiday.parent.intro')}</Text>
        {card.days_left > 0 ? (
          <Action label={t('extras:holiday.parent.plan')} onPress={() => setForm({ start: card.earliest, days: Math.min(3, card.days_left) })} testID={`${testID}-plan`} />
        ) : (
          <Text style={styles.muted}>{t('extras:holiday.parent.noneLeft')}</Text>
        )}
      </Card>
    );
  }

  const end = addDays(form.start, form.days - 1);
  return (
    <Card testID={testID}>
      <SectionTitle>{t('extras:holiday.parent.title', { name: petName })}</SectionTitle>
      <Stepper
        label={t('extras:holiday.parent.firstDay')}
        value={formatDay(form.start)}
        onLess={form.start > card.earliest ? () => setForm({ ...form, start: addDays(form.start, -1) }) : null}
        onMore={form.start < card.latest ? () => setForm({ ...form, start: addDays(form.start, 1) }) : null}
        testID={`${testID}-start`}
      />
      <Stepper
        label={t('extras:holiday.parent.days')}
        value={String(form.days)}
        onLess={form.days > 1 ? () => setForm({ ...form, days: form.days - 1 }) : null}
        onMore={form.days < card.days_left ? () => setForm({ ...form, days: form.days + 1 }) : null}
        testID={`${testID}-days`}
      />
      <Text style={styles.strong} testID={`${testID}-range`}>
        {range(form.start, end)}
      </Text>
      <Text style={styles.muted}>{t('extras:holiday.parent.effect')}</Text>
      <Action
        primary
        label={t('extras:holiday.parent.save')}
        onPress={() => save.mutate({ starts_on: form.start, ends_on: end }, { onSuccess: () => setForm(null) })}
        disabled={busy}
        testID={`${testID}-save`}
      />
      <Action label={t('extras:holiday.parent.back')} onPress={() => setForm(null)} disabled={busy} testID={`${testID}-back`} />
      {error}
    </Card>
  );
}

function Action({ label, onPress, disabled = false, primary = false, testID }: { label: string; onPress: () => void; disabled?: boolean; primary?: boolean; testID: string }) {
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityState={{ disabled }}
      disabled={disabled}
      onPress={onPress}
      style={({ pressed }) => [styles.button, primary && styles.primary, disabled && styles.disabled, pressed && styles.pressed]}
      testID={testID}
    >
      <Text style={[styles.buttonText, primary && styles.primaryText]}>{label}</Text>
    </Pressable>
  );
}

function Stepper({ label, value, onLess, onMore, testID }: { label: string; value: string; onLess: (() => void) | null; onMore: (() => void) | null; testID: string }) {
  const step = (kind: 'less' | 'more', onPress: (() => void) | null) => (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={`${label}: ${t(`extras:holiday.parent.${kind}`)}`}
      accessibilityState={{ disabled: onPress === null }}
      disabled={onPress === null}
      onPress={onPress ?? undefined}
      style={({ pressed }) => [styles.step, onPress === null && styles.disabled, pressed && styles.pressed]}
      testID={`${testID}-${kind}`}
    >
      {kind === 'less' ? <Minus color={C.accent} size={18} /> : <Plus color={C.accent} size={18} />}
    </Pressable>
  );
  return (
    <View style={styles.stepper}>
      <Text style={styles.stepLabel}>{label}</Text>
      {step('less', onLess)}
      <Text style={styles.stepValue} accessibilityLiveRegion="polite" testID={`${testID}-value`}>
        {value}
      </Text>
      {step('more', onMore)}
    </View>
  );
}

const styles = StyleSheet.create({
  line: { fontSize: 14, lineHeight: 20, color: C.text },
  strong: { marginTop: 4, fontSize: 16, lineHeight: 22, fontWeight: '700', color: C.text },
  muted: { marginTop: 6, fontSize: 13, lineHeight: 18, color: C.muted },
  error: { marginTop: 8, fontSize: 13, lineHeight: 18, color: C.redText },
  button: {
    minHeight: MIN_TOUCH,
    marginTop: 10,
    borderRadius: 14,
    paddingHorizontal: 14,
    borderWidth: 1,
    borderColor: C.border,
    backgroundColor: C.bg,
    alignItems: 'center',
    justifyContent: 'center',
  },
  buttonText: { fontSize: 14, fontWeight: '700', color: C.accent },
  primary: { backgroundColor: C.accent, borderColor: C.accent },
  primaryText: { color: palette.white },
  disabled: { opacity: 0.4 },
  pressed: { opacity: 0.85 },
  stepper: { flexDirection: 'row', alignItems: 'center', gap: 8, marginTop: 6 },
  stepLabel: { flex: 1, fontSize: 14, color: C.text },
  stepValue: { minWidth: 92, textAlign: 'center', fontSize: 15, fontWeight: '700', color: C.text },
  step: { width: MIN_TOUCH, height: MIN_TOUCH, borderRadius: 14, borderWidth: 1, borderColor: C.border, alignItems: 'center', justifyContent: 'center' },
});
