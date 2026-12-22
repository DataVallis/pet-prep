/**
 * »Okrevanje« (M6-V02, VET_RECOVERY_SPEC): one overlay for the recovery after an illness —
 *
 * - home: points back, the vet lesson, the vet's task and the medicine (status + what's next);
 * - lesson: the server's 5 questions one by one, then its verdict with »Kaj sem se naučil«;
 * - dose: the open dose, given by hand on a drawing (`MedicineGame`, no AI media): drag, rub
 *   and squeeze by its form. Only a finished give is posted. The dose stays on screen until the
 *   child goes back: the answer of a given dose already says »no open dose« (David 2026-12-22:
 *   »piše da ni čas za zdravila ko zaključiš«), so the form is remembered when it starts.
 *
 * Easy gestures / screen reader (`GestureMode` 'hold'): labelled buttons, one tap each.
 * A wrong try is never shaming and costs nothing — the child simply tries again.
 */

import { useCallback, useEffect, useRef, useState } from 'react';
import { Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { HeartPulse } from 'lucide-react-native';

import { Text } from '@/components/ui/Text';
import { useAnswerRecoveryLesson, useGiveRecoveryDose, useStartRecoveryLesson } from '@/hooks/queries/useRecovery';
import { Busy, CatOverlayFrame, PrimaryButton, SecondaryButton, styles as gameStyles } from '@/modules/catCare/CatGameParts';
import { classifyActionError } from '@/modules/childPet/actionMessages';
import type { ChildPetView } from '@/modules/childPet/childPetView';
import { familyClock, whenText } from '@/modules/childPet/familyTime';
import { useGestureMode, type GestureMode } from '@/modules/gestures/easyGestures';
import { MedicineGame } from '@/modules/recovery/MedicineGame';
import { MedicineItem, PetBody, PetHead } from '@/modules/recovery/MedicineGraphics';
import { dismissDeliveredPushes } from '@/modules/push/dismissDelivered';
import type { Species } from '@/modules/species/species';
import {
  EYE_DROP_TARGET,
  EYE_DROP_WAYS,
  RECOVERY_STRINGS as R,
  SPOT_ON_TARGET,
  SPOT_ON_ZONES,
  lessonCanStart,
  medicineName,
  medicineText,
  partStatusText,
  recoveryRefusalText,
  tabletSwallowed,
  taskText,
  type ChildRecovery,
  type LessonAttempt,
  type LessonResult,
  type MedicineForm,
  type SpotOnZone,
} from '@/modules/recovery/recovery';
import { t } from '@/i18n';
import { MIN_TOUCH, alpha, palette, radius } from '@/theme';

type Mode = 'home' | 'lesson' | 'dose';
type StartMode = Exclude<Mode, 'dose'>;

const tr = (key: string): string => (t as unknown as (k: string) => string)(key);

export interface RecoveryOverlayProps {
  view: ChildPetView;
  onClose: () => void;
  /** Open straight on the lesson (the vet screen's button). */
  startOn?: StartMode;
  /** Injectable for tests: the tablet's spit-out roll. */
  random?: () => number;
}

export default function RecoveryOverlay({ view, onClose, startOn = 'home', random }: RecoveryOverlayProps) {
  const recovery = view.recovery;
  const [mode, setMode] = useState<Mode>(startOn);
  const [doseForm, setDoseForm] = useState<MedicineForm | null>(null);
  const gestureMode = useGestureMode(view);

  if (recovery === null) return null;
  const openForm = recovery.medicine.open_dose?.form ?? null;
  return (
    <CatOverlayFrame title={mode === 'lesson' ? R.lessonTitle : R.title} icon={<HeartPulse color={palette.mint} size={22} />} onClose={onClose} testID="recovery">
      {mode === 'home' && (
        <RecoveryHome
          view={view}
          recovery={recovery}
          onLesson={() => setMode('lesson')}
          onDose={() => {
            if (openForm === null) return;
            setDoseForm(openForm);
            setMode('dose');
          }}
        />
      )}
      {mode === 'lesson' && <LessonFlow onDone={() => (startOn === 'lesson' ? onClose() : setMode('home'))} view={view} />}
      {mode === 'dose' && doseForm !== null && (
        <DoseFlow form={doseForm} petId={view.pet.id} species={view.pet.species} gestureMode={gestureMode} random={random} onDone={() => setMode('home')} />
      )}
    </CatOverlayFrame>
  );
}

// ── Home ─────────────────────────────────────────────────────────

function RecoveryHome({ view, recovery, onLesson, onDose }: { view: ChildPetView; recovery: ChildRecovery; onLesson: () => void; onDose: () => void }) {
  const max = recovery.points_per_part * 3;
  const { lesson, task, medicine } = recovery;
  const lessonNext = lesson.next_allowed_at !== null ? whenText(lesson.next_allowed_at, view.server_time, view.timezone) : null;
  const open = medicine.open_dose;
  const next = medicine.next_dose;
  const nextWhen = next !== null ? whenText(next.opens_at, view.server_time, view.timezone) : null;
  const openUntil = open !== null ? familyClock(open.closes_at, view.timezone) : null;
  return (
    <ScrollView contentContainerStyle={gameStyles.content} testID="recovery-home">
      <Text style={gameStyles.body}>{R.intro}</Text>
      <Text style={gameStyles.bodyStrong} testID="recovery-points">
        {R.points(recovery.points_back, max)}
      </Text>

      <Section title={R.lessonTitle} testID="recovery-lesson">
        {lesson.passed ? (
          <Text style={[gameStyles.body, gameStyles.doneText]}>{R.lessonPassed}</Text>
        ) : lesson.available || lesson.in_progress ? (
          <>
            <Text style={gameStyles.body}>{R.lessonIntro}</Text>
            <Text style={gameStyles.muted}>{R.attempts(lesson.attempts, lesson.max_attempts)}</Text>
            {lessonNext !== null && !lesson.in_progress && <Text style={gameStyles.muted} testID="recovery-lesson-next">{R.nextAttempt(lessonNext)}</Text>}
            <PrimaryButton
              label={lesson.in_progress ? R.lessonResume : R.lessonStart}
              onPress={onLesson}
              disabled={!lessonCanStart(recovery)}
              testID="recovery-lesson-start"
            />
          </>
        ) : (
          <Text style={gameStyles.muted}>{R.lessonClosed}</Text>
        )}
      </Section>

      <Section title={R.taskTitle} testID="recovery-task">
        <Text style={gameStyles.body}>{taskText(task.kind)}</Text>
        <Text style={[gameStyles.muted, task.status === 'passed' && gameStyles.doneText]} testID="recovery-task-status">
          {partStatusText(task.status)}
        </Text>
      </Section>

      <Section title={R.medicineTitle} testID="recovery-medicine">
        <Text style={[gameStyles.muted, medicine.status === 'passed' && gameStyles.doneText]} testID="recovery-medicine-status">
          {partStatusText(medicine.status)}
        </Text>
        {medicine.total > 0 && <Text style={gameStyles.body}>{R.medicineCount(medicine.given, medicine.total)}</Text>}
        {open !== null && (
          <>
            <Text style={gameStyles.bodyStrong}>
              {R.doseNow}: {medicineName(open.form)}
            </Text>
            {openUntil !== null && <Text style={gameStyles.muted}>{R.doseUntil(openUntil)}</Text>}
            <PrimaryButton label={R.giveDose} onPress={onDose} testID="recovery-dose-start" />
          </>
        )}
        {open === null && next !== null && nextWhen !== null && medicine.status !== 'failed' && (
          <Text style={gameStyles.muted} testID="recovery-dose-next">
            {R.nextDose(medicineName(next.form), nextWhen)}
          </Text>
        )}
      </Section>

      <Text style={gameStyles.muted}>{R.gameNote}</Text>
    </ScrollView>
  );
}

function Section({ title, children, testID }: { title: string; children: React.ReactNode; testID: string }) {
  return (
    <View style={local.section} testID={testID}>
      <Text style={local.sectionTitle} accessibilityRole="header">
        {title}
      </Text>
      {children}
    </View>
  );
}

// ── Lesson ───────────────────────────────────────────────────────

function LessonFlow({ view, onDone }: { view: ChildPetView; onDone: () => void }) {
  const start = useStartRecoveryLesson();
  const answer = useAnswerRecoveryLesson();
  const [attempt, setAttempt] = useState<LessonAttempt | null>(null);
  const [answers, setAnswers] = useState<number[]>([]);
  const [result, setResult] = useState<LessonResult | null>(null);
  const [error, setError] = useState<string | null>(null);
  const started = useRef(false);

  const fail = useCallback(
    (e: unknown) => {
      const f = classifyActionError(e);
      setError(f.kind === 'refused' ? recoveryRefusalText(f.reason) : recoveryRefusalText(null));
    },
    [],
  );

  useEffect(() => {
    if (started.current) return;
    started.current = true;
    start.mutate(undefined, { onSuccess: (r) => setAttempt(r.lesson), onError: fail });
  }, [start, fail]);

  if (error !== null) {
    return (
      <View style={gameStyles.centered} testID="recovery-lesson-error">
        <Text style={gameStyles.bodyCenter}>{error}</Text>
        <SecondaryButton label={R.back} onPress={onDone} testID="recovery-lesson-back" />
      </View>
    );
  }
  if (result !== null && attempt !== null) {
    return <LessonResultView attempt={attempt} answers={answers} result={result} onDone={onDone} />;
  }
  if (attempt === null || answer.isPending) return <Busy text={attempt === null ? R.loading : R.saving} testID="recovery-lesson-busy" />;

  const index = answers.length;
  const total = attempt.questions.length;
  const q = attempt.questions[Math.min(index, total - 1)];
  const pick = (option: number) => {
    const next = [...answers, option];
    setAnswers(next);
    if (next.length === total) answer.mutate(next, { onSuccess: (r) => setResult(r.result), onError: fail });
  };
  return (
    <ScrollView contentContainerStyle={gameStyles.content} testID="recovery-lesson-question">
      <Text style={gameStyles.muted}>{R.question(index + 1, total)}</Text>
      <Text style={local.question}>{q.question}</Text>
      {q.options.map((option, i) => (
        <Pressable
          key={`${index}-${i}`}
          accessibilityRole="button"
          onPress={() => pick(i)}
          style={({ pressed }) => [local.option, pressed && gameStyles.pressed]}
          testID={`recovery-option-${i}`}
        >
          <Text style={local.optionText}>{option}</Text>
        </Pressable>
      ))}
      {view.recovery !== null && <Text style={gameStyles.muted}>{R.attempts(view.recovery.lesson.attempts, view.recovery.lesson.max_attempts)}</Text>}
    </ScrollView>
  );
}

function LessonResultView({ attempt, answers, result, onDone }: { attempt: LessonAttempt; answers: number[]; result: LessonResult; onDone: () => void }) {
  return (
    <ScrollView contentContainerStyle={gameStyles.content} testID={result.passed ? 'recovery-lesson-passed' : 'recovery-lesson-failed'}>
      <Text style={gameStyles.resultTitle}>{result.passed ? R.passedTitle : R.failedTitle}</Text>
      <Text style={gameStyles.bodyStrong}>{R.score(result.correct, result.total)}</Text>
      <Text style={gameStyles.body}>{result.passed ? R.passedBody : result.attempts_left > 0 ? R.failedBody : R.failedNoTries}</Text>
      <Text style={local.sectionTitle}>{R.learned}</Text>
      {attempt.questions.map((q, i) => {
        const r = result.questions[i];
        if (r === undefined) return null;
        const right = r.correct_index !== null ? q.options[r.correct_index] : null;
        return (
          <View key={i} style={local.section} testID={`recovery-learned-${i}`}>
            <Text style={[gameStyles.bodyStrong, r.correct ? gameStyles.doneText : local.tryText]}>{r.correct ? R.right : R.wrong}</Text>
            <Text style={gameStyles.body}>{q.question}</Text>
            {right !== undefined && right !== null && answers[i] !== r.correct_index && <Text style={[gameStyles.body, gameStyles.doneText]}>→ {right}</Text>}
            {r.explanation !== '' && <Text style={gameStyles.muted}>{r.explanation}</Text>}
          </View>
        );
      })}
      <PrimaryButton label={R.back} onPress={onDone} testID="recovery-lesson-done" />
    </ScrollView>
  );
}

// ── Dose ─────────────────────────────────────────────────────────

type DoseStep = { kind: 'give' } | { kind: 'saving' } | { kind: 'done' } | { kind: 'error'; text: string };

interface DoseFlowProps {
  form: MedicineForm;
  petId: number;
  species: Species | null;
  gestureMode: GestureMode;
  random?: () => number;
  onDone: () => void;
}

function DoseFlow({ form, petId, species, gestureMode, random, onDone }: DoseFlowProps) {
  const give = useGiveRecoveryDose();
  const [step, setStep] = useState<DoseStep>({ kind: 'give' });

  const finish = () => {
    setStep({ kind: 'saving' });
    give.mutate(form, {
      onSuccess: () => {
        setStep({ kind: 'done' });
        void dismissDeliveredPushes('medicine_due', petId);
      },
      onError: (e) => {
        const f = classifyActionError(e);
        setStep({ kind: 'error', text: f.kind === 'refused' ? recoveryRefusalText(f.reason) : recoveryRefusalText(null) });
      },
    });
  };

  if (step.kind === 'saving') return <Busy text={R.saving} testID="recovery-dose-saving" />;
  if (step.kind === 'done' || step.kind === 'error') {
    return (
      <View style={gameStyles.centered} testID={step.kind === 'done' ? 'recovery-dose-done' : 'recovery-dose-error'}>
        <PetHead species={species} mood={step.kind === 'done' ? 'happy' : 'calm'} width={208} height={195} />
        <Text style={[gameStyles.bodyCenter, step.kind === 'done' && gameStyles.doneText]}>{step.kind === 'done' ? medicineText(form, 'done') : step.text}</Text>
        <PrimaryButton label={R.back} onPress={onDone} testID="recovery-dose-back" />
      </View>
    );
  }

  if (gestureMode === 'swipe') {
    return (
      <View style={local.play} testID={`recovery-dose-${form}`}>
        <Text style={local.question}>{capitalized(medicineName(form))}</Text>
        <MedicineGame form={form} species={species} random={random} onGiven={finish} />
      </View>
    );
  }
  return <DoseButtons form={form} species={species} random={random} onGiven={finish} />;
}

const capitalized = (text: string): string => text.charAt(0).toLocaleUpperCase() + text.slice(1);

/** »Lažje kretnje« / screen reader: the same choices as labelled buttons, one tap each. */
function DoseButtons({ form, species, random, onGiven }: { form: MedicineForm; species: Species | null; random?: () => number; onGiven: () => void }) {
  const [hint, setHint] = useState<string | null>(null);
  const [dripped, setDripped] = useState(false);
  return (
    <ScrollView contentContainerStyle={gameStyles.content} testID={`recovery-dose-${form}`}>
      <Text style={local.question}>{capitalized(medicineName(form))}</Text>
      <Text style={gameStyles.body}>{medicineText(form, 'how')}</Text>
      <View style={local.stage} accessible={false}>
        {form === 'spot_on' ? <PetBody species={species} width={170} height={160} /> : <PetHead species={species} width={170} height={160} />}
        <MedicineItem form={form} />
      </View>
      <View style={gameStyles.feedbackSlot}>
        {hint !== null && (
          <Text style={[gameStyles.feedback, gameStyles.feedbackTry]} accessibilityLiveRegion="polite" testID="recovery-dose-hint">
            {hint}
          </Text>
        )}
      </View>
      {form === 'tablet' && (
        <>
          <PrimaryButton
            label={medicineText(form, 'action')}
            onPress={() => (tabletSwallowed('bare', random) ? onGiven() : setHint(tr('recovery:forms.tablet.spat')))}
            testID="recovery-tablet-bare"
          />
          <SecondaryButton label={tr('recovery:forms.tablet.treat')} onPress={() => tabletSwallowed('treat') && onGiven()} testID="recovery-tablet-treat" />
        </>
      )}
      {form === 'liquid' && <PrimaryButton label={medicineText(form, 'action')} onPress={onGiven} testID="recovery-syringe" />}
      {form === 'spot_on' &&
        SPOT_ON_ZONES.map((zone: SpotOnZone) => (
          <SecondaryButton
            key={zone}
            label={tr(`recovery:forms.spot_on.${zone}`)}
            onPress={() => (zone === SPOT_ON_TARGET ? onGiven() : setHint(tr('recovery:forms.spot_on.wrong')))}
            testID={`recovery-spot-${zone}`}
          />
        ))}
      {form === 'ear_drops' &&
        (dripped ? (
          <PrimaryButton label={tr('recovery:forms.ear_drops.massage')} onPress={onGiven} testID="recovery-ear-massage" />
        ) : (
          <PrimaryButton label={tr('recovery:forms.ear_drops.drip')} onPress={() => setDripped(true)} testID="recovery-ear-drip" />
        ))}
      {form === 'eye_drops' &&
        EYE_DROP_WAYS.map((way) => (
          <SecondaryButton
            key={way}
            label={tr(`recovery:forms.eye_drops.${way}`)}
            onPress={() => (way === EYE_DROP_TARGET ? onGiven() : setHint(tr('recovery:forms.eye_drops.wrong')))}
            testID={`recovery-eye-${way}`}
          />
        ))}
    </ScrollView>
  );
}

const local = StyleSheet.create({
  section: {
    gap: 6,
    padding: 14,
    borderRadius: radius.card,
    backgroundColor: alpha(palette.white, 0.06),
    borderWidth: 1,
    borderColor: alpha(palette.white, 0.1),
  },
  sectionTitle: { color: palette.white, fontSize: 17, fontWeight: '800' },
  question: { color: palette.white, fontSize: 19, fontWeight: '800', lineHeight: 26 },
  option: {
    minHeight: MIN_TOUCH,
    justifyContent: 'center',
    paddingHorizontal: 16,
    paddingVertical: 12,
    borderRadius: radius.card,
    backgroundColor: alpha(palette.white, 0.08),
    borderWidth: 1,
    borderColor: alpha(palette.mint, 0.35),
  },
  optionText: { color: palette.white, fontSize: 16, lineHeight: 22 },
  tryText: { color: palette.warnDark },
  stage: {
    height: 160,
    borderRadius: 24,
    alignItems: 'center',
    justifyContent: 'center',
    flexDirection: 'row',
    gap: 16,
    backgroundColor: alpha(palette.white, 0.05),
  },
  play: { flex: 1, gap: 8 },
});
