/**
 * M6-P03 »Moj pravi ljubljenček« (PHASE2_SPEC §6) — the parent's area for the family's real dog or
 * cat: »Dobili smo …« → add form; then today's tasks (who ticked them, streak), health reminders
 * with »Opravljeno«, weight and walks. Behind the admin switch (`GET /api/parent/real-pets`
 * `enabled`); a free preview while the subscription is not sold. Rules live on the server — the
 * screen only sends what the parent typed and shows the server's answer.
 */

import { useEffect, useRef, useState } from 'react';
import { ActivityIndicator, BackHandler, KeyboardAvoidingView, Linking, Platform, Pressable, ScrollView, StyleSheet, Switch, View } from 'react-native';
import { Check, ChevronLeft, Phone, Plus, X } from 'lucide-react-native';
import { useTranslation } from 'react-i18next';

import { api } from '@/api/client';
import { Text, TextInput } from '@/components/ui/Text';
import { PARENT_COLORS as C } from '@/components/parent/ParentUi';
import { animateDisclosure, ExpandRow } from '@/components/parent/Disclosure';
import { useReduceMotion } from '@/hooks/useReduceMotion';
import {
  useRealPet,
  useRealPets,
  useRealPetSubscribe,
  useRealPetSubscriptionProducts,
  useRealPetWrite,
  type RealPetSubscribeResult,
} from '@/hooks/queries/useRealPetQueries';
import { purchaseOutcomeMessage, restoreOutcomeMessage, restorePurchases, type RestoreOutcome } from '@/modules/purchases';
import { useQueryClient } from '@tanstack/react-query';
import { privacyUrl, termsUrl } from '@/modules/auth/signup';
import { isVetPhone, telUrl } from '@/modules/realPet/assistant';
import {
  canWriteRealPet,
  errorText,
  formatDay,
  formatInstantDay,
  formatKg,
  mapRealPetError,
  parseDay,
  parseKg,
  parseMinutes,
  REMINDER_KINDS,
  reminderLabel,
  REPEAT_CHOICES,
  taskLabel,
  weightChange,
  type RealPetDetail,
  type RealPetError,
  type RealPetList,
  type RealPetPrefill,
  type RealPetSpecies,
  type ReminderKind,
} from '@/modules/realPet/realPet';
import RealPetAssistantScreen from '@/screens/parent/RealPetAssistantScreen';
import { t } from '@/i18n';
import { fonts, light, MIN_TOUCH, palette, radius, tightTracking } from '@/theme';

type FormError = RealPetError | 'name' | 'date' | 'number' | 'phone';
const message = (e: FormError) => (e === 'name' || e === 'date' || e === 'number' || e === 'phone' ? t(`realPet:errors.${e}`) : errorText(e));

/** `prefill` (M6-P06): opened from »Dobili smo …« at the certificate — the form starts from that virtual pet. */
export default function RealPetScreen({ onBack, prefill = null }: { onBack: () => void; prefill?: RealPetPrefill | null }) {
  /** M6-A02: the pet whose AI assistant chat is open. */
  const [chatWith, setChatWith] = useState<number | null>(null);
  const backRef = useRef(onBack);
  backRef.current = chatWith === null ? onBack : () => setChatWith(null);
  useEffect(() => {
    const sub = BackHandler.addEventListener('hardwareBackPress', () => {
      backRef.current();
      return true;
    });
    return () => sub.remove();
  }, []);

  const pets = useRealPets();
  const [selected, setSelected] = useState<number | null>(null);
  const [adding, setAdding] = useState(false);
  const [dismissedPrefill, setDismissedPrefill] = useState(false);
  const list = pets.data?.pets ?? [];
  // M6-P06: a real pet already added from this virtual pet → its page, not a second form.
  const prefillDone = prefill !== null && list.some((p) => p.fromPetId === prefill.fromPetId);
  const prefillOpen = prefill !== null && !prefillDone && !dismissedPrefill;
  const current = list.find((p) => p.id === selected) ?? list[0] ?? null;

  const chatPet = pets.data?.assistant ? list.find((p) => p.id === chatWith) : undefined;
  if (chatPet) return <RealPetAssistantScreen petId={chatPet.id} petName={chatPet.name} canAsk={canWriteRealPet(pets.data)} onBack={() => setChatWith(null)} />;

  let body: React.ReactNode;
  if (pets.isLoading) body = <ActivityIndicator color={C.accent} style={styles.loading} />;
  else if (!pets.data?.enabled) body = <Text style={styles.muted} testID="real-pet-unavailable">{t('realPet:errors.unavailable')}</Text>;
  else if (!canWriteRealPet(pets.data) && list.length === 0) body = null; // M6-P05: only the subscription card
  else if (adding || list.length === 0 || prefillOpen)
    body = (
      <AddRealPetForm
        intro={list.length === 0 && !adding && !prefillOpen}
        prefill={prefillOpen ? prefill : null}
        onCancel={
          list.length > 0
            ? () => {
                setAdding(false);
                setDismissedPrefill(true);
              }
            : undefined
        }
        onCreated={(id) => {
          setAdding(false);
          setDismissedPrefill(true);
          setSelected(id);
        }}
      />
    );
  else
    body = (
      <>
        <View style={styles.chips}>
          {list.map((p) => (
            <Pressable
              key={p.id}
              onPress={() => setSelected(p.id)}
              style={[styles.chip, current?.id === p.id && styles.chipOn]}
              accessibilityRole="tab"
              accessibilityState={{ selected: current?.id === p.id }}
              testID={`real-pet-tab-${p.id}`}
            >
              <Text style={styles.chipText}>{p.name}</Text>
            </Pressable>
          ))}
          <Pressable onPress={() => setAdding(true)} style={styles.chip} accessibilityRole="button" accessibilityLabel={t('realPet:add.another')} testID="real-pet-add-another">
            <Plus color={C.accent} size={16} />
          </Pressable>
        </View>
        {current && pets.data.assistant && (
          <View style={styles.card} testID="real-pet-assistant">
            <Text style={styles.sectionTitle}>{t('realPet:assistant.title')}</Text>
            <Text style={styles.muted}>{t('realPet:assistant.card', { name: current.name })}</Text>
            <PrimaryButton label={t('realPet:assistant.open')} onPress={() => setChatWith(current.id)} testID="real-pet-assistant-open" />
          </View>
        )}
        {current && <RealPetDetailView key={current.id} id={current.id} onDeleted={() => setSelected(null)} />}
      </>
    );

  return (
    <View style={styles.root} testID="real-pet-screen">
      <View style={styles.header}>
        <Pressable onPress={onBack} hitSlop={8} accessibilityRole="button" accessibilityLabel={t('realPet:back')} testID="real-pet-back">
          <ChevronLeft color={C.accent} size={26} />
        </Pressable>
        <Text style={styles.headerTitle} numberOfLines={1}>
          {t('realPet:title')}
        </Text>
      </View>
      <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.flex}>
        <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
          {pets.data?.enabled && <SubscriptionCard list={pets.data} />}
          {body}
        </ScrollView>
      </KeyboardAvoidingView>
    </View>
  );
}

function AddRealPetForm({
  intro,
  prefill = null,
  onCancel,
  onCreated,
}: {
  intro: boolean;
  prefill?: RealPetPrefill | null;
  onCancel?: () => void;
  onCreated: (id: number) => void;
}) {
  const [open, setOpen] = useState(!intro);
  const [species, setSpecies] = useState<RealPetSpecies>(prefill?.species ?? 'dog');
  const [name, setName] = useState('');
  const [breed, setBreed] = useState(prefill?.breedName ?? '');
  const [birth, setBirth] = useState('');
  const [error, setError] = useState<FormError | null>(null);
  const create = useRealPetWrite(api.createRealPet);

  if (!open) {
    return (
      <View style={styles.card} testID="real-pet-intro">
        <Text style={styles.title} accessibilityRole="header">
          {t('realPet:intro.title')}
        </Text>
        <Text style={styles.body}>{t('realPet:intro.body')}</Text>
        <Text style={styles.muted}>{t('realPet:intro.preview')}</Text>
        <PrimaryButton label={t('realPet:intro.cta')} onPress={() => setOpen(true)} testID="real-pet-got" />
      </View>
    );
  }

  const save = async () => {
    if (create.isPending) return;
    if (name.trim() === '') return setError('name');
    const birthDate = parseDay(birth);
    if (birthDate === null) return setError('date');
    setError(null);
    try {
      const detail = await create.mutateAsync({
        species,
        name: name.trim(),
        breed_name: breed.trim() || null,
        birth_date: birthDate ?? null,
        ...(prefill ? { from_pet_id: prefill.fromPetId } : {}),
      });
      if (detail) onCreated(detail.id);
    } catch (err) {
      setError(mapRealPetError(err));
    }
  };

  return (
    <View style={styles.card} testID="real-pet-add">
      <Text style={styles.title} accessibilityRole="header">
        {t('realPet:add.title')}
      </Text>
      {prefill && (
        <Text style={styles.muted} testID="real-pet-prefill">
          {t('realPet:add.fromChallenge')}
        </Text>
      )}
      <Text style={styles.label}>{t('realPet:add.species')}</Text>
      <View style={styles.chips} accessibilityRole="radiogroup">
        {(['dog', 'cat'] as const).map((s) => (
          <Pressable
            key={s}
            onPress={() => setSpecies(s)}
            style={[styles.chip, species === s && styles.chipOn]}
            accessibilityRole="radio"
            accessibilityState={{ checked: species === s }}
            testID={`real-pet-species-${s}`}
          >
            <Text style={styles.chipText}>{t(`realPet:add.${s}`)}</Text>
          </Pressable>
        ))}
      </View>
      <Field label={t('realPet:add.name')} value={name} onChange={setName} placeholder={t('realPet:add.namePlaceholder')} maxLength={40} testID="real-pet-name" />
      <Field label={t('realPet:add.breed')} value={breed} onChange={setBreed} placeholder={t('realPet:add.breedPlaceholder')} maxLength={60} testID="real-pet-breed" />
      <Field label={t('realPet:add.birth')} value={birth} onChange={setBirth} placeholder={t('realPet:add.datePlaceholder')} maxLength={12} testID="real-pet-birth" />
      {error && <ErrorText text={message(error)} />}
      <PrimaryButton label={t('realPet:add.save')} onPress={() => void save()} busy={create.isPending} testID="real-pet-save" />
      {onCancel && <SecondaryButton label={t('realPet:add.cancel')} onPress={onCancel} testID="real-pet-cancel" />}
    </View>
  );
}

function RealPetDetailView({ id, onDeleted }: { id: number; onDeleted: () => void }) {
  const detail = useRealPet(id);
  const pet = detail.data;
  if (detail.isLoading) return <ActivityIndicator color={C.accent} style={styles.loading} />;
  if (!pet) return <ErrorText text={errorText(mapRealPetError(detail.error))} />;
  return (
    <View style={styles.sections} testID={`real-pet-detail-${pet.id}`}>
      <TodaySection pet={pet} />
      <HealthSection pet={pet} />
      <VetSection pet={pet} />
      <WeightSection pet={pet} />
      <WalksSection pet={pet} />
      <PushSection pet={pet} />
      <DeleteSection pet={pet} onDeleted={onDeleted} />
    </View>
  );
}

function TodaySection({ pet }: { pet: RealPetDetail }) {
  const tick = useRealPetWrite((v: { taskId: number; done: boolean }) => api.setRealPetTask(pet.id, v.taskId, v.done));
  const addTask = useRealPetWrite((title: string) => api.addRealPetTask(pet.id, { kind: 'custom', title }));
  const removeTask = useRealPetWrite((taskId: number) => api.deleteRealPetTask(pet.id, taskId));
  const [editing, setEditing] = useState(false);
  const [newTask, setNewTask] = useState('');
  const [error, setError] = useState<FormError | null>(null);
  const reduceMotion = useReduceMotion();
  const run = async (p: Promise<unknown>) => {
    setError(null);
    try {
      await p;
      return true;
    } catch (err) {
      setError(mapRealPetError(err));
      return false;
    }
  };

  return (
    <View style={styles.card} testID="real-pet-today">
      <Text style={styles.sectionTitle}>{t('realPet:today.title')}</Text>
      <Text style={styles.muted} testID="real-pet-streak">
        {pet.streakDays > 0 ? t('realPet:today.streak', { count: pet.streakDays }) : t('realPet:today.streakNone')}
      </Text>
      {pet.tasks.length === 0 && <Text style={styles.muted}>{t('realPet:today.empty')}</Text>}
      {pet.tasks.map((task) => (
        <Pressable
          key={task.id}
          style={styles.taskRow}
          onPress={() => void run(tick.mutateAsync({ taskId: task.id, done: !task.done }))}
          disabled={tick.isPending}
          accessibilityRole="checkbox"
          accessibilityState={{ checked: task.done, disabled: tick.isPending }}
          accessibilityLabel={taskLabel(task)}
          testID={`real-pet-task-${task.id}`}
        >
          <View style={[styles.box, task.done && styles.boxOn]}>{task.done && <Check color={palette.white} size={14} />}</View>
          <View style={styles.flex}>
            <Text style={styles.taskText}>{taskLabel(task)}</Text>
            {task.done && task.doneBy && <Text style={styles.small}>{t('realPet:today.doneBy', { name: task.doneBy.name })}</Text>}
          </View>
        </Pressable>
      ))}
      <ExpandRow
        label={t('realPet:today.edit')}
        accessibilityLabel={t('realPet:today.edit')}
        expanded={editing}
        onToggle={() => {
          animateDisclosure(reduceMotion);
          setEditing((v) => !v);
        }}
        testID="real-pet-edit-tasks"
      />
      {editing && (
        <View style={styles.sections}>
          {pet.tasks.map((task) => (
            <View key={task.id} style={styles.editRow}>
              <Text style={[styles.taskText, styles.flex]}>{taskLabel(task)}</Text>
              <Pressable
                onPress={() => void run(removeTask.mutateAsync(task.id))}
                hitSlop={8}
                accessibilityRole="button"
                accessibilityLabel={t('realPet:today.remove', { task: taskLabel(task) })}
                testID={`real-pet-remove-task-${task.id}`}
              >
                <X color={C.muted} size={18} />
              </Pressable>
            </View>
          ))}
          <InlineAdd
            value={newTask}
            onChange={setNewTask}
            placeholder={t('realPet:today.taskPlaceholder')}
            button={t('realPet:today.addTask')}
            maxLength={60}
            busy={addTask.isPending}
            onAdd={async () => {
              if (newTask.trim() === '') return setError('title_required');
              if (await run(addTask.mutateAsync(newTask.trim()))) setNewTask('');
            }}
            testID="real-pet-new-task"
          />
        </View>
      )}
      {error && <ErrorText text={message(error)} />}
    </View>
  );
}

function HealthSection({ pet }: { pet: RealPetDetail }) {
  const done = useRealPetWrite((reminderId: number) => api.completeRealPetReminder(pet.id, reminderId));
  const remove = useRealPetWrite((reminderId: number) => api.deleteRealPetReminder(pet.id, reminderId));
  const add = useRealPetWrite((body: { kind: ReminderKind; title: string | null; next_due_on: string | null; repeat_days: number | null }) =>
    api.addRealPetReminder(pet.id, body),
  );
  const reduceMotion = useReduceMotion();
  const [adding, setAdding] = useState(false);
  const [kind, setKind] = useState<ReminderKind>('vaccination');
  const [title, setTitle] = useState('');
  const [due, setDue] = useState('');
  const [repeat, setRepeat] = useState<number | null>(365);
  const [error, setError] = useState<FormError | null>(null);

  const run = async (p: Promise<unknown>) => {
    setError(null);
    try {
      await p;
      return true;
    } catch (err) {
      setError(mapRealPetError(err));
      return false;
    }
  };
  const save = async () => {
    const dueOn = parseDay(due);
    if (dueOn === null) return setError('date');
    if (kind === 'other' && title.trim() === '') return setError('title_required');
    if (await run(add.mutateAsync({ kind, title: title.trim() || null, next_due_on: dueOn ?? null, repeat_days: repeat }))) {
      setAdding(false);
      setTitle('');
      setDue('');
    }
  };
  const repeatLabel = (r: number | null) =>
    r === null ? t('realPet:health.repeatOnce') : r === 30 ? t('realPet:health.repeat30') : r === 90 ? t('realPet:health.repeat90') : r === 365 ? t('realPet:health.repeat365') : t('realPet:health.repeatDays', { count: r });

  return (
    <View style={styles.card} testID="real-pet-health">
      <Text style={styles.sectionTitle}>{t('realPet:health.title')}</Text>
      {pet.reminders.length === 0 && <Text style={styles.muted}>{t('realPet:health.empty')}</Text>}
      {pet.reminders.map((r) => (
        <View key={r.id} style={styles.reminderRow} testID={`real-pet-reminder-${r.id}`}>
          <View style={styles.flex}>
            <Text style={styles.taskText}>{reminderLabel(r)}</Text>
            <Text style={styles.small}>
              {r.nextDueOn ? `${t('realPet:health.due')}: ${formatDay(r.nextDueOn)}` : t('realPet:health.noDate')} · {repeatLabel(r.repeatDays)}
            </Text>
          </View>
          {r.status !== 'none' && r.status !== 'later' && (
            <View style={[styles.pill, r.status === 'overdue' ? styles.pillDanger : styles.pillWarn]}>
              <Text style={styles.pillText}>{t(`realPet:health.status.${r.status}`)}</Text>
            </View>
          )}
          <Pressable
            onPress={() => void run(done.mutateAsync(r.id))}
            style={styles.smallButton}
            accessibilityRole="button"
            accessibilityLabel={`${t('realPet:health.done')}: ${reminderLabel(r)}`}
            testID={`real-pet-reminder-done-${r.id}`}
          >
            <Text style={styles.smallButtonText}>{t('realPet:health.done')}</Text>
          </Pressable>
          <Pressable onPress={() => void run(remove.mutateAsync(r.id))} hitSlop={8} accessibilityRole="button" accessibilityLabel={t('realPet:delete.button', { name: reminderLabel(r) })}>
            <X color={C.muted} size={16} />
          </Pressable>
        </View>
      ))}
      {pet.healthLog.length > 0 && (
        <Text style={styles.small} testID="real-pet-health-log">
          {t('realPet:health.log')}: {pet.healthLog.slice(0, 3).map((e) => `${e.title ?? t(`realPet:health.kinds.${(REMINDER_KINDS as readonly string[]).includes(e.kind ?? '') ? (e.kind as ReminderKind) : 'other'}`)} ${formatDay(e.onDate)}`).join(' · ')}
        </Text>
      )}
      <ExpandRow
        label={t('realPet:health.add')}
        accessibilityLabel={t('realPet:health.add')}
        expanded={adding}
        onToggle={() => {
          animateDisclosure(reduceMotion);
          setAdding((v) => !v);
        }}
        testID="real-pet-add-reminder"
      />
      {adding && (
        <View style={styles.sections}>
          <Text style={styles.label}>{t('realPet:health.kind')}</Text>
          <View style={styles.chips}>
            {REMINDER_KINDS.map((k) => (
              <Pressable key={k} onPress={() => setKind(k)} style={[styles.chip, kind === k && styles.chipOn]} accessibilityRole="radio" accessibilityState={{ checked: kind === k }} testID={`real-pet-kind-${k}`}>
                <Text style={styles.chipText}>{t(`realPet:health.kinds.${k}`)}</Text>
              </Pressable>
            ))}
          </View>
          <Field label={kind === 'other' ? t('realPet:health.titleRequired') : t('realPet:health.titleField')} value={title} onChange={setTitle} maxLength={60} testID="real-pet-reminder-title" />
          <Field label={t('realPet:health.due')} value={due} onChange={setDue} placeholder={t('realPet:add.datePlaceholder')} maxLength={12} testID="real-pet-reminder-due" />
          <Text style={styles.label}>{t('realPet:health.repeat')}</Text>
          <View style={styles.chips}>
            {REPEAT_CHOICES.map((r) => (
              <Pressable key={String(r)} onPress={() => setRepeat(r)} style={[styles.chip, repeat === r && styles.chipOn]} accessibilityRole="radio" accessibilityState={{ checked: repeat === r }} testID={`real-pet-repeat-${String(r)}`}>
                <Text style={styles.chipText}>{repeatLabel(r)}</Text>
              </Pressable>
            ))}
          </View>
          <PrimaryButton label={t('realPet:add.save')} onPress={() => void save()} busy={add.isPending} testID="real-pet-reminder-save" />
        </View>
      )}
      {error && <ErrorText text={message(error)} />}
      <Text style={styles.small}>{t('realPet:health.note')}</Text>
    </View>
  );
}

/** M6-A02: the pet's own vet — called from here and from the assistant's emergency answer. */
function VetSection({ pet }: { pet: RealPetDetail }) {
  const save = useRealPetWrite((body: { vet_name: string | null; vet_phone: string | null }) => api.updateRealPet(pet.id, body));
  const reduceMotion = useReduceMotion();
  const [editing, setEditing] = useState(false);
  const [name, setName] = useState(pet.vetName ?? '');
  const [phone, setPhone] = useState(pet.vetPhone ?? '');
  const [error, setError] = useState<FormError | null>(null);
  const url = telUrl(pet.vetPhone);
  const label = t(pet.vetName || pet.vetPhone ? 'realPet:vet.edit' : 'realPet:vet.add');
  const submit = async () => {
    if (!isVetPhone(phone)) return setError('phone');
    setError(null);
    try {
      await save.mutateAsync({ vet_name: name.trim() || null, vet_phone: phone.trim() || null });
      setEditing(false);
    } catch (err) {
      setError(mapRealPetError(err));
    }
  };
  return (
    <View style={styles.card} testID="real-pet-vet">
      <Text style={styles.sectionTitle}>{t('realPet:vet.title')}</Text>
      {pet.vetName || pet.vetPhone ? (
        <Text style={styles.taskText} testID="real-pet-vet-current">
          {[pet.vetName, pet.vetPhone].filter(Boolean).join(' · ')}
        </Text>
      ) : (
        <Text style={styles.muted}>{t('realPet:vet.empty')}</Text>
      )}
      {url && (
        <Pressable
          style={({ pressed }) => [styles.secondary, styles.call, pressed && styles.pressed]}
          onPress={() => void Linking.openURL(url).catch(() => undefined)}
          accessibilityRole="button"
          testID="real-pet-vet-call"
        >
          <Phone color={C.accent} size={16} />
          <Text style={styles.secondaryText}>{t('realPet:vet.call', { vet: pet.vetName ?? pet.vetPhone })}</Text>
        </Pressable>
      )}
      <ExpandRow
        label={label}
        accessibilityLabel={label}
        expanded={editing}
        onToggle={() => {
          animateDisclosure(reduceMotion);
          setName(pet.vetName ?? '');
          setPhone(pet.vetPhone ?? '');
          setEditing((v) => !v);
        }}
        testID="real-pet-vet-edit"
      />
      {editing && (
        <View style={styles.sections}>
          <Field label={t('realPet:vet.name')} value={name} onChange={setName} placeholder={t('realPet:vet.namePlaceholder')} maxLength={80} testID="real-pet-vet-name" />
          <Field label={t('realPet:vet.phone')} value={phone} onChange={setPhone} keyboard="phone-pad" maxLength={32} testID="real-pet-vet-phone" />
          <PrimaryButton label={t('realPet:add.save')} onPress={() => void submit()} busy={save.isPending} testID="real-pet-vet-save" />
        </View>
      )}
      {error && <ErrorText text={message(error)} />}
    </View>
  );
}

function WeightSection({ pet }: { pet: RealPetDetail }) {
  const { i18n } = useTranslation();
  const add = useRealPetWrite((grams: number) => api.addRealPetEntry(pet.id, { type: 'weight', weight_grams: grams }));
  const [value, setValue] = useState('');
  const [error, setError] = useState<FormError | null>(null);
  const latest = pet.weights[0];
  const change = weightChange(pet.weights);
  return (
    <View style={styles.card} testID="real-pet-weight">
      <Text style={styles.sectionTitle}>{t('realPet:weight.title')}</Text>
      {latest?.weightGrams != null ? (
        <Text style={styles.taskText} testID="real-pet-weight-latest">
          {t('realPet:weight.latest', { kg: formatKg(latest.weightGrams, i18n.language), date: formatDay(latest.onDate) })}
          {change !== null && change !== 0 ? ` · ${t('realPet:weight.change', { sign: change > 0 ? '+' : '−', kg: formatKg(Math.abs(change), i18n.language) })}` : ''}
        </Text>
      ) : (
        <Text style={styles.muted}>{t('realPet:weight.empty')}</Text>
      )}
      <InlineAdd
        value={value}
        onChange={setValue}
        placeholder={t('realPet:weight.placeholder')}
        button={t('realPet:weight.add')}
        keyboard="decimal-pad"
        maxLength={7}
        busy={add.isPending}
        onAdd={async () => {
          const grams = parseKg(value);
          if (grams === null) return setError('number');
          setError(null);
          try {
            await add.mutateAsync(grams);
            setValue('');
          } catch (err) {
            setError(mapRealPetError(err));
          }
        }}
        testID="real-pet-weight-input"
      />
      {error && <ErrorText text={message(error)} />}
    </View>
  );
}

function WalksSection({ pet }: { pet: RealPetDetail }) {
  const add = useRealPetWrite((minutes: number) => api.addRealPetEntry(pet.id, { type: 'walk', minutes }));
  const [value, setValue] = useState('');
  const [error, setError] = useState<FormError | null>(null);
  return (
    <View style={styles.card} testID="real-pet-walks">
      <Text style={styles.sectionTitle}>{t('realPet:walks.title')}</Text>
      <Text style={styles.taskText} testID="real-pet-walks-week">
        {t('realPet:walks.week', { minutes: pet.walks.thisWeekMinutes, last: pet.walks.lastWeekMinutes })}
      </Text>
      <InlineAdd
        value={value}
        onChange={setValue}
        placeholder={t('realPet:walks.placeholder')}
        button={t('realPet:walks.add')}
        keyboard="number-pad"
        maxLength={3}
        busy={add.isPending}
        onAdd={async () => {
          const minutes = parseMinutes(value);
          if (minutes === null) return setError('number');
          setError(null);
          try {
            await add.mutateAsync(minutes);
            setValue('');
          } catch (err) {
            setError(mapRealPetError(err));
          }
        }}
        testID="real-pet-walk-input"
      />
      {error && <ErrorText text={message(error)} />}
    </View>
  );
}

/**
 * M6-P05: the »Moj pravi ljubljenček« subscription — shown only when the server's gate is on
 * (`access` ≠ preview): the store products to subscribe (read-only until then / after a lapse,
 * data kept) or, while subscribed, until when it runs. The server (webhook) is the truth.
 */
function SubscriptionCard({ list }: { list: RealPetList }) {
  const queryClient = useQueryClient();
  const locked = !canWriteRealPet(list);
  const products = useRealPetSubscriptionProducts(locked ? list.products : []);
  const subscribe = useRealPetSubscribe();
  const [result, setResult] = useState<RealPetSubscribeResult | null>(null);
  const [restored, setRestored] = useState<RestoreOutcome | null>(null);
  const [restoring, setRestoring] = useState(false);

  if (list.access === 'preview') return null;
  if (!locked) {
    const sub = list.subscription;
    if (!sub?.expiresAt) return null;
    return (
      <Text style={styles.small} testID="real-pet-subscription-until">
        {t(sub.willRenew ? 'realPet:subscription.until' : 'realPet:subscription.endsOn', { date: formatInstantDay(sub.expiresAt) })}
      </Text>
    );
  }

  const buy = async (product: NonNullable<typeof products.data>[number]) => {
    if (subscribe.isPending) return;
    setResult(null);
    try {
      setResult(await subscribe.mutateAsync(product));
    } catch {
      setResult({ status: 'network' });
    }
  };
  const restore = async () => {
    if (restoring) return;
    setRestoring(true);
    try {
      setRestored(await restorePurchases());
    } finally {
      setRestoring(false);
      void queryClient.invalidateQueries({ queryKey: ['parent', 'realPets'] });
    }
  };
  const available = products.data ?? [];
  const resultText =
    result === null || result.status === 'subscribed'
      ? null
      : result.status === 'waiting'
        ? t('realPet:subscription.waiting')
        : purchaseOutcomeMessage({ status: result.status });

  return (
    <View style={styles.card} testID="real-pet-subscription">
      <Text style={styles.sectionTitle}>{t('realPet:subscription.title')}</Text>
      <Text style={styles.body}>{t(list.access === 'lapsed' ? 'realPet:subscription.lapsed' : 'realPet:subscription.required')}</Text>
      {products.isLoading ? (
        <ActivityIndicator color={C.accent} />
      ) : available.length === 0 ? (
        <Text style={styles.muted} testID="real-pet-subscription-unavailable">
          {t('realPet:subscription.unavailable')}
        </Text>
      ) : (
        available.map((p) => (
          <PrimaryButton
            key={p.identifier}
            label={t('realPet:subscription.buy', { title: p.title, price: p.priceString })}
            onPress={() => void buy(p)}
            busy={subscribe.isPending}
            testID={`real-pet-subscribe-${p.identifier}`}
          />
        ))
      )}
      {/* App Store 3.1.2: what renews, how to cancel, terms and privacy — before the purchase. */}
      <Text style={styles.small} testID="real-pet-subscription-terms">
        {t('realPet:subscription.terms')}
      </Text>
      <View style={styles.chips}>
        <Pressable onPress={() => void Linking.openURL(termsUrl())} accessibilityRole="link" testID="real-pet-subscription-terms-link">
          <Text style={styles.link}>{t('realPet:subscription.termsLink')}</Text>
        </Pressable>
        <Pressable onPress={() => void Linking.openURL(privacyUrl())} accessibilityRole="link" testID="real-pet-subscription-privacy-link">
          <Text style={styles.link}>{t('realPet:subscription.privacyLink')}</Text>
        </Pressable>
      </View>
      <SecondaryButton label={t('realPet:subscription.restore')} onPress={() => void restore()} testID="real-pet-subscription-restore" />
      {resultText && <Text style={styles.muted}>{resultText}</Text>}
      {restored && <Text style={styles.muted}>{restoreOutcomeMessage(restored)}</Text>}
    </View>
  );
}

/** M6-P04: the parents' push reminders for this pet (health due today, streak) — on by default. */
function PushSection({ pet }: { pet: RealPetDetail }) {
  const update = useRealPetWrite((on: boolean) => api.updateRealPet(pet.id, { reminders_enabled: on }));
  const [error, setError] = useState<FormError | null>(null);
  const toggle = async (on: boolean) => {
    setError(null);
    try {
      await update.mutateAsync(on);
    } catch (err) {
      setError(mapRealPetError(err));
    }
  };
  return (
    <View style={styles.card} testID="real-pet-push">
      <View style={styles.taskRow}>
        <Text style={[styles.sectionTitle, styles.flex]}>{t('realPet:push.title')}</Text>
        <Switch
          value={pet.remindersEnabled}
          onValueChange={(on) => void toggle(on)}
          disabled={update.isPending}
          trackColor={{ false: C.track, true: palette.mintDeep }}
          accessibilityLabel={t('realPet:push.on')}
          testID="real-pet-push-switch"
        />
      </View>
      <Text style={styles.muted}>{pet.remindersEnabled ? t('realPet:push.body') : t('realPet:push.off')}</Text>
      {error && <ErrorText text={message(error)} />}
    </View>
  );
}

function DeleteSection({ pet, onDeleted }: { pet: RealPetDetail; onDeleted: () => void }) {
  const [confirming, setConfirming] = useState(false);
  const [error, setError] = useState<FormError | null>(null);
  const remove = useRealPetWrite(() => api.deleteRealPet(pet.id));
  return (
    <View style={styles.sections}>
      {confirming ? (
        <View style={styles.card} testID="real-pet-delete-confirm">
          <Text style={styles.body}>{t('realPet:delete.confirm', { name: pet.name })}</Text>
          <PrimaryButton
            label={t('realPet:delete.yes')}
            danger
            busy={remove.isPending}
            onPress={async () => {
              try {
                await remove.mutateAsync(undefined);
                onDeleted();
              } catch (err) {
                setError(mapRealPetError(err));
              }
            }}
            testID="real-pet-delete-yes"
          />
          <SecondaryButton label={t('realPet:delete.no')} onPress={() => setConfirming(false)} testID="real-pet-delete-no" />
          {error && <ErrorText text={message(error)} />}
        </View>
      ) : (
        <SecondaryButton label={t('realPet:delete.button', { name: pet.name })} onPress={() => setConfirming(true)} testID="real-pet-delete" />
      )}
    </View>
  );
}

function Field(props: { label: string; value: string; onChange: (v: string) => void; placeholder?: string; maxLength: number; keyboard?: 'default' | 'phone-pad'; testID: string }) {
  return (
    <View style={styles.field}>
      <Text style={styles.label}>{props.label}</Text>
      <TextInput
        style={styles.input}
        value={props.value}
        onChangeText={props.onChange}
        placeholder={props.placeholder}
        placeholderTextColor={light.inkFaint}
        accessibilityLabel={props.label}
        keyboardType={props.keyboard ?? 'default'}
        maxLength={props.maxLength}
        testID={props.testID}
      />
    </View>
  );
}

function InlineAdd(props: {
  value: string;
  onChange: (v: string) => void;
  placeholder: string;
  button: string;
  onAdd: () => Promise<unknown>;
  busy: boolean;
  maxLength: number;
  keyboard?: 'default' | 'number-pad' | 'decimal-pad';
  testID: string;
}) {
  return (
    <View style={styles.inline}>
      <TextInput
        style={[styles.input, styles.flex]}
        value={props.value}
        onChangeText={props.onChange}
        placeholder={props.placeholder}
        placeholderTextColor={light.inkFaint}
        accessibilityLabel={props.placeholder}
        keyboardType={props.keyboard ?? 'default'}
        maxLength={props.maxLength}
        testID={props.testID}
      />
      <Pressable
        onPress={() => void props.onAdd()}
        disabled={props.busy}
        style={[styles.smallButton, styles.addButton]}
        accessibilityRole="button"
        accessibilityState={{ disabled: props.busy, busy: props.busy }}
        testID={`${props.testID}-add`}
      >
        {props.busy ? <ActivityIndicator color={C.accent} /> : <Text style={styles.smallButtonText}>{props.button}</Text>}
      </Pressable>
    </View>
  );
}

function PrimaryButton({ label, onPress, busy = false, danger = false, testID }: { label: string; onPress: () => void; busy?: boolean; danger?: boolean; testID: string }) {
  return (
    <Pressable
      style={({ pressed }) => [styles.primary, danger && styles.danger, busy && styles.disabled, pressed && styles.pressed]}
      onPress={onPress}
      disabled={busy}
      accessibilityRole="button"
      accessibilityState={{ disabled: busy, busy }}
      testID={testID}
    >
      {busy ? <ActivityIndicator color={C.card} /> : <Text style={styles.primaryText}>{label}</Text>}
    </Pressable>
  );
}

function SecondaryButton({ label, onPress, testID }: { label: string; onPress: () => void; testID: string }) {
  return (
    <Pressable style={({ pressed }) => [styles.secondary, pressed && styles.pressed]} onPress={onPress} accessibilityRole="button" testID={testID}>
      <Text style={styles.secondaryText}>{label}</Text>
    </Pressable>
  );
}

function ErrorText({ text }: { text: string }) {
  return (
    <Text style={styles.error} accessibilityRole="alert" testID="real-pet-error">
      {text}
    </Text>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, backgroundColor: C.bg },
  flex: { flex: 1 },
  header: { flexDirection: 'row', alignItems: 'center', gap: 8, paddingHorizontal: 16, paddingTop: 56, paddingBottom: 12 },
  headerTitle: { flex: 1, fontSize: 20, color: C.text, fontFamily: fonts.display, letterSpacing: tightTracking(20) },
  content: { padding: 16, gap: 12, paddingBottom: 48 },
  loading: { marginTop: 32 },
  sections: { gap: 10 },
  card: { gap: 10, padding: 16, borderRadius: radius.card, borderWidth: 1, borderColor: C.border, backgroundColor: C.card },
  title: { fontSize: 20, color: C.text, fontFamily: fonts.display, letterSpacing: tightTracking(20) },
  sectionTitle: { fontSize: 16, fontWeight: '700', color: C.text },
  body: { fontSize: 15, lineHeight: 21, color: C.text },
  muted: { fontSize: 14, color: C.muted },
  small: { fontSize: 12, color: C.muted },
  link: { fontSize: 13, color: C.accent, textDecorationLine: 'underline' },
  label: { fontSize: 13, fontWeight: '600', color: C.muted },
  chips: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  chip: {
    minHeight: 36,
    paddingHorizontal: 12,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: C.border,
    backgroundColor: C.card,
    alignItems: 'center',
    justifyContent: 'center',
  },
  chipOn: { backgroundColor: C.accentSoft, borderColor: C.accentBorder },
  chipText: { fontSize: 14, fontWeight: '600', color: C.text },
  taskRow: { flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: MIN_TOUCH },
  taskText: { fontSize: 15, color: C.text },
  editRow: { flexDirection: 'row', alignItems: 'center', gap: 8, minHeight: 36 },
  reminderRow: { flexDirection: 'row', alignItems: 'center', gap: 8, minHeight: MIN_TOUCH },
  box: { width: 24, height: 24, borderRadius: 6, borderWidth: 2, borderColor: C.border, alignItems: 'center', justifyContent: 'center' },
  boxOn: { backgroundColor: C.green, borderColor: C.green },
  pill: { paddingHorizontal: 8, paddingVertical: 2, borderRadius: 999 },
  pillWarn: { backgroundColor: C.yellowSoft },
  pillDanger: { backgroundColor: C.redSoft },
  pillText: { fontSize: 11, fontWeight: '700', color: C.text },
  field: { gap: 4 },
  input: { minHeight: MIN_TOUCH, paddingHorizontal: 12, borderRadius: radius.input, borderWidth: 1, borderColor: C.border, color: C.text, fontSize: 15, backgroundColor: C.card },
  inline: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  smallButton: { minHeight: 36, paddingHorizontal: 12, borderRadius: 999, borderWidth: 1, borderColor: C.border, alignItems: 'center', justifyContent: 'center' },
  addButton: { minHeight: MIN_TOUCH },
  smallButtonText: { fontSize: 13, fontWeight: '700', color: C.accent },
  primary: { minHeight: MIN_TOUCH, borderRadius: radius.button, backgroundColor: C.accent, alignItems: 'center', justifyContent: 'center', paddingHorizontal: 16 },
  danger: { backgroundColor: C.red },
  primaryText: { color: C.card, fontSize: 15, fontWeight: '700' },
  secondary: { minHeight: MIN_TOUCH, borderRadius: radius.button, borderWidth: 1, borderColor: C.border, alignItems: 'center', justifyContent: 'center', paddingHorizontal: 16 },
  call: { flexDirection: 'row', gap: 8 },
  secondaryText: { color: C.accent, fontSize: 15, fontWeight: '600' },
  error: { color: C.red, fontSize: 13, fontWeight: '600' },
  disabled: { opacity: 0.6 },
  pressed: { opacity: 0.85 },
});
