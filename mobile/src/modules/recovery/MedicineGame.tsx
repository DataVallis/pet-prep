/**
 * The medicine given by hand (M6-V04): the child moves the drawn medicine with a finger — into
 * the mouth, to the ear or the eye, onto the parted fur — rubs and squeezes (`doseGame.ts`
 * holds the rules). Runs on RN's own responder, so every installed build has it (no game layer).
 * A wrong try only gives a hint; `onGiven` is called once, when the medicine is really in.
 *
 * »Lažje kretnje« / a screen reader never mount this: `RecoveryOverlay` keeps the buttons there.
 */

import { useCallback, useEffect, useRef, useState } from 'react';
import { StyleSheet, View, type GestureResponderEvent, type LayoutChangeEvent } from 'react-native';

import { Text } from '@/components/ui/Text';
import { styles as gameStyles } from '@/modules/catCare/CatGameParts';
import {
  DOSE_STEPS,
  DROP_RADIUS,
  GRAB_RADIUS,
  HOLD_MS,
  ITEM_HOME,
  ITEM_TIP,
  MASSAGE_DISTANCE,
  PART_DISTANCE,
  RUB_RADIUS,
  TABLET_HOME,
  TREAT_HOME,
  add,
  distance,
  doseTarget,
  eyeApproach,
  near,
  stageFit,
  zoneAt,
  type Point,
} from '@/modules/recovery/doseGame';
import { ITEM_SIZE, MedicineItem, PetBody, PetHead, TreatItem } from '@/modules/recovery/MedicineGraphics';
import { EYE_DROP_TARGET, SPOT_ON_TARGET, medicinePlayText, tabletSwallowed, type MedicineForm } from '@/modules/recovery/recovery';
import type { Species } from '@/modules/species/species';
import { alpha, palette } from '@/theme';

type Held = 'medicine' | 'treat';
const TICK_MS = 50;

export interface MedicineGameProps {
  form: MedicineForm;
  species: Species | null;
  onGiven: () => void;
  /** Injectable for tests: the bare tablet's spit-out roll. */
  random?: () => number;
}

export function MedicineGame({ form, species, onGiven, random }: MedicineGameProps) {
  const target = doseTarget(form);
  const home = form === 'tablet' ? TABLET_HOME : ITEM_HOME;
  const tip = ITEM_TIP[form];
  /** The medicine's middle when its tip sits on the target. */
  const placed: Point = { x: target.x - tip.x, y: target.y - tip.y };

  const [size, setSize] = useState({ width: 0, height: 0 });
  const [stepIndex, setStepIndex] = useState(0);
  const [progress, setProgress] = useState(0);
  const [item, setItem] = useState<Point>(home);
  const [treat, setTreat] = useState<Point>(TREAT_HOME);
  const [hidden, setHidden] = useState(false);
  const [hint, setHint] = useState<string | null>(null);
  const [away, setAway] = useState(false);

  const step = DOSE_STEPS[form][stepIndex];
  const fit = stageFit(size.width, size.height);

  // One finger's gesture; refs, because several moves can arrive before a render.
  const start = useRef<{ page: Point; local: Point } | null>(null);
  const held = useRef<Held | null>(null);
  const last = useRef<Point | null>(null);
  const rubbed = useRef(0);
  const holdSince = useRef<number | null>(null);
  const timer = useRef<ReturnType<typeof setInterval> | null>(null);
  const given = useRef(false);

  const stopTimer = useCallback(() => {
    if (timer.current !== null) clearInterval(timer.current);
    timer.current = null;
    holdSince.current = null;
  }, []);
  useEffect(() => stopTimer, [stopTimer]);

  const next = () => {
    held.current = null;
    rubbed.current = 0;
    stopTimer();
    setHint(null);
    setAway(false);
    if (stepIndex + 1 < DOSE_STEPS[form].length) {
      setProgress(0);
      setStepIndex(stepIndex + 1);
    } else if (!given.current) {
      given.current = true;
      onGiven();
    }
  };

  const toStage = (e: GestureResponderEvent): Point => {
    const n = e.nativeEvent;
    if (start.current === null) start.current = { page: { x: n.pageX, y: n.pageY }, local: { x: n.locationX, y: n.locationY } };
    const { page, local } = start.current;
    return { x: (local.x + n.pageX - page.x - fit.left) / fit.scale, y: (local.y + n.pageY - page.y - fit.top) / fit.scale };
  };

  const move = (what: Held, p: Point) => (what === 'treat' ? setTreat(p) : setItem(p));
  const sendHome = (what: Held) => move(what, what === 'treat' ? TREAT_HOME : home);

  const rub = (from: Point, to: Point) => {
    if (form === 'spot_on') {
      const zone = zoneAt(to);
      if (zone !== SPOT_ON_TARGET) {
        if (zone !== null) setHint(medicinePlayText('spot_on', 'wrong'));
        return;
      }
      setHint(null);
    } else if (!near(to, target, RUB_RADIUS)) return;
    rubbed.current += Math.min(distance(from, to), RUB_RADIUS);
    const goal = form === 'spot_on' ? PART_DISTANCE : MASSAGE_DISTANCE;
    if (rubbed.current >= goal) next();
    else setProgress(rubbed.current / goal);
  };

  const onGrant = (e: GestureResponderEvent) => {
    start.current = null;
    if (given.current) return;
    const p = toStage(e);
    last.current = p;
    if (step.kind === 'drop') {
      const canTakeTreat = form === 'tablet' && near(p, treat, GRAB_RADIUS);
      const canTakeItem = !hidden && near(p, item, GRAB_RADIUS);
      held.current = canTakeItem && (!canTakeTreat || distance(p, item) <= distance(p, treat)) ? 'medicine' : canTakeTreat ? 'treat' : null;
      if (held.current !== null) setAway(false);
    } else if (step.kind === 'rub') {
      rub(p, p);
    } else {
      const total = HOLD_MS[form] ?? 0;
      holdSince.current = Date.now();
      setHint(null);
      timer.current = setInterval(() => {
        const ms = Date.now() - (holdSince.current ?? Date.now());
        if (ms >= total) next();
        else setProgress(ms / total);
      }, TICK_MS);
    }
  };

  const onMove = (e: GestureResponderEvent) => {
    if (given.current || last.current === null) return;
    const p = toStage(e);
    const before = last.current;
    last.current = p;
    if (step.kind === 'rub') {
      rub(before, p);
      return;
    }
    if (step.kind !== 'drop' || held.current === null) return;
    move(held.current, p);
    // The eye is about the way there, not about letting go.
    if (form === 'eye_drops' && near(add(p, tip), target, DROP_RADIUS)) {
      if (eyeApproach(add(before, tip)) === EYE_DROP_TARGET) next();
      else {
        held.current = null;
        sendHome('medicine');
        setAway(true);
        setHint(medicinePlayText('eye_drops', 'wrong'));
      }
    }
  };

  const drop = (what: Held, p: Point) => {
    if (form === 'tablet') {
      if (what === 'medicine' && near(p, treat, DROP_RADIUS)) {
        setHidden(true);
        setHint(null);
        return;
      }
      if (near(p, target, DROP_RADIUS)) {
        if (what === 'treat' && !hidden) setHint(medicinePlayText('tablet', 'emptyTreat'));
        else if (tabletSwallowed(what === 'treat' ? 'treat' : 'bare', random)) {
          next();
          return;
        } else setHint(medicinePlayText('tablet', 'spat'));
      }
      sendHome(what);
      return;
    }
    if (near(add(p, tip), target, DROP_RADIUS)) {
      setItem(placed);
      next();
    } else {
      sendHome(what);
      setHint(medicinePlayText('miss'));
    }
  };

  const onEnd = (e: GestureResponderEvent, cancelled: boolean) => {
    if (!given.current && last.current !== null) {
      if (step.kind === 'drop' && held.current !== null) {
        if (cancelled) sendHome(held.current);
        else drop(held.current, toStage(e));
      }
      if (step.kind === 'hold' && holdSince.current !== null) {
        // The syringe has to be squeezed in one go; what was in the mouth is spat out.
        setProgress(0);
        setHint(medicinePlayText(form === 'liquid' ? 'tooFast' : 'keepHolding'));
      }
    }
    stopTimer();
    held.current = null;
    last.current = null;
    start.current = null;
  };

  const at = (p: Point, what: MedicineForm | 'treat') => ({
    left: fit.left + (p.x - ITEM_SIZE[what].width / 2) * fit.scale,
    top: fit.top + (p.y - ITEM_SIZE[what].height / 2) * fit.scale,
  });
  // The parting is a question (»where?«): its ring shows only after a wrong try.
  const showRing = step.key !== 'part' || hint !== null;
  const ringR = 30 * fit.scale;
  const text = form === 'tablet' && hidden ? medicinePlayText('tablet', 'treatReady') : medicinePlayText(form, step.key);

  return (
    <View style={gameStyles.running} testID={`recovery-play-${form}`}>
      <Text style={gameStyles.bodyStrong} accessibilityLiveRegion="polite" testID="recovery-play-text">
        {text}
      </Text>
      <View
        style={local.stage}
        testID="recovery-stage"
        onLayout={(e: LayoutChangeEvent) => setSize({ width: e.nativeEvent.layout.width, height: e.nativeEvent.layout.height })}
        onStartShouldSetResponder={() => true}
        onMoveShouldSetResponder={() => true}
        onResponderTerminationRequest={() => false}
        onResponderGrant={onGrant}
        onResponderMove={onMove}
        onResponderRelease={(e) => onEnd(e, false)}
        onResponderTerminate={(e) => onEnd(e, true)}
      >
        <View style={StyleSheet.absoluteFill} pointerEvents="none">
          {form === 'spot_on' ? (
            <PetBody species={species} parted={step.key === 'part' ? progress : 1} testID="recovery-pet-body" />
          ) : (
            <PetHead species={species} mood={away ? 'away' : 'calm'} testID="recovery-pet-head" />
          )}
          {showRing && step.kind !== 'hold' && (
            <View
              style={[local.ring, { width: ringR * 2, height: ringR * 2, borderRadius: ringR, left: fit.left + target.x * fit.scale - ringR, top: fit.top + target.y * fit.scale - ringR }]}
              testID="recovery-ring"
            />
          )}
          {form === 'tablet' && (
            <View style={[local.item, at(treat, 'treat')]} testID="recovery-item-treat">
              <TreatItem filled={hidden} scale={fit.scale} />
            </View>
          )}
          {!hidden && step.key !== 'part' && step.key !== 'massage' && (
            <View style={[local.item, at(item, form)]} testID="recovery-item">
              <MedicineItem form={form} left={step.kind === 'hold' ? 1 - progress : 1} scale={fit.scale} />
            </View>
          )}
        </View>
      </View>
      {step.kind !== 'drop' && (
        <View style={local.track} testID="recovery-progress">
          <View style={[local.fill, { width: `${Math.round(progress * 100)}%` }]} />
        </View>
      )}
      <View style={gameStyles.feedbackSlot}>
        {hint !== null && (
          <Text style={[gameStyles.feedback, gameStyles.feedbackTry]} accessibilityLiveRegion="polite" testID="recovery-dose-hint">
            {hint}
          </Text>
        )}
      </View>
    </View>
  );
}

const local = StyleSheet.create({
  stage: { flex: 1, minHeight: 240, borderRadius: 24, overflow: 'hidden', backgroundColor: alpha(palette.white, 0.06) },
  item: { position: 'absolute' },
  ring: { position: 'absolute', borderWidth: 3, borderStyle: 'dashed', borderColor: palette.mint },
  track: { height: 10, borderRadius: 5, overflow: 'hidden', backgroundColor: alpha(palette.white, 0.14) },
  fill: { height: 10, borderRadius: 5, backgroundColor: palette.mint },
});
