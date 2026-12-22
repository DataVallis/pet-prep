/**
 * Giving the medicine by hand (M6-V04, David 2026-12-22: »to sploh ni interaktivno«) — pure
 * rules of `MedicineGame`. All points are in the stage's own 320 × 300 units (the drawing's
 * viewBox), so nothing here depends on the phone's size.
 *
 * What the child learns per form (VET_RECOVERY_SPEC §6):
 * - tablet: into the mouth — bare it may be spat out, hidden in the treat it goes down;
 * - liquid: syringe to the side of the mouth, then a slow squeeze (letting go early = spat out);
 * - spot-on: part the fur between the shoulder blades, pipette there, squeeze it empty;
 * - ear drops: bottle to the ear, then rub the base of the ear;
 * - eye drops: dropper to the eye from above — from the front the pet turns away.
 */

import { SPOT_ON_TARGET, SYRINGE_MIN_MS, type EyeDropWay, type MedicineForm, type SpotOnZone } from '@/modules/recovery/recovery';

export interface Point {
  x: number;
  y: number;
}

export const STAGE = { width: 320, height: 300 } as const;

export type DoseStepKind = 'drop' | 'rub' | 'hold';
/** `key` also names the instruction text (`recovery:play.<form>.<key>`). */
export interface DoseGameStep {
  key: 'place' | 'part' | 'squeeze' | 'massage';
  kind: DoseStepKind;
}

export const DOSE_STEPS: Record<MedicineForm, readonly DoseGameStep[]> = {
  tablet: [{ key: 'place', kind: 'drop' }],
  liquid: [
    { key: 'place', kind: 'drop' },
    { key: 'squeeze', kind: 'hold' },
  ],
  spot_on: [
    { key: 'part', kind: 'rub' },
    { key: 'place', kind: 'drop' },
    { key: 'squeeze', kind: 'hold' },
  ],
  ear_drops: [
    { key: 'place', kind: 'drop' },
    { key: 'massage', kind: 'rub' },
  ],
  eye_drops: [{ key: 'place', kind: 'drop' }],
};

/** Where things are on the head drawing (facing left). */
export const HEAD_TARGETS = { mouth: { x: 108, y: 182 }, ear: { x: 232, y: 104 }, eye: { x: 158, y: 112 } } as const;
/** Where things are on the whole-body drawing (facing left). */
export const BODY_ZONES: Record<SpotOnZone, Point> = { head: { x: 84, y: 74 }, shoulders: { x: 142, y: 108 }, tail: { x: 250, y: 118 } };

export function doseTarget(form: MedicineForm): Point {
  if (form === 'spot_on') return BODY_ZONES[SPOT_ON_TARGET];
  if (form === 'ear_drops') return HEAD_TARGETS.ear;
  if (form === 'eye_drops') return HEAD_TARGETS.eye;
  return HEAD_TARGETS.mouth;
}

/** The medicine's place on the tray, and its tip measured from its middle. */
export const ITEM_HOME: Point = { x: 160, y: 262 };
export const TABLET_HOME: Point = { x: 100, y: 268 };
export const TREAT_HOME: Point = { x: 220, y: 268 };
export const ITEM_TIP: Record<MedicineForm, Point> = {
  tablet: { x: 0, y: 0 },
  liquid: { x: 44, y: 0 },
  spot_on: { x: 0, y: 30 },
  ear_drops: { x: 0, y: 30 },
  eye_drops: { x: 0, y: 30 },
};

/** How close is close enough, generous for small fingers. */
export const GRAB_RADIUS = 52;
export const DROP_RADIUS = 40;
export const RUB_RADIUS = 44;
/** Finger travel that parts the fur / spreads the ear drops. */
export const PART_DISTANCE = 160;
export const MASSAGE_DISTANCE = 320;
/** Squeezing: the syringe slowly, the small pipette quicker. */
export const HOLD_MS: Partial<Record<MedicineForm, number>> = { liquid: SYRINGE_MIN_MS + 500, spot_on: 1_200 };

export const distance = (a: Point, b: Point): number => Math.hypot(a.x - b.x, a.y - b.y);
export const add = (a: Point, b: Point): Point => ({ x: a.x + b.x, y: a.y + b.y });
export const near = (a: Point, b: Point, r: number): boolean => distance(a, b) <= r;

/** Touch → stage units: the drawing is fitted (never stretched) and centred in the view. */
export function stageFit(width: number, height: number): { scale: number; left: number; top: number } {
  if (!(width > 0) || !(height > 0)) return { scale: 1, left: 0, top: 0 };
  const scale = Math.min(width / STAGE.width, height / STAGE.height);
  return { scale, left: (width - STAGE.width * scale) / 2, top: (height - STAGE.height * scale) / 2 };
}

/** The part of the body under the finger, or null (the legs, the air …). */
export function zoneAt(p: Point): SpotOnZone | null {
  const hit = (Object.keys(BODY_ZONES) as SpotOnZone[]).filter((z) => near(p, BODY_ZONES[z], RUB_RADIUS));
  hit.sort((a, b) => distance(p, BODY_ZONES[a]) - distance(p, BODY_ZONES[b]));
  return hit[0] ?? null;
}

/** Which way the dropper reached the eye: `from` = its last tip position before it got close. */
export function eyeApproach(from: Point, eye: Point = HEAD_TARGETS.eye): EyeDropWay {
  const up = eye.y - from.y;
  return up > 0 && Math.abs(from.x - eye.x) <= up * 1.3 ? 'above' : 'front';
}
