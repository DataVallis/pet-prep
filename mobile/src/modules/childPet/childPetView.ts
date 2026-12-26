/**
 * The child's pet state as the app keeps it in the TanStack cache (M1-13).
 *
 * Source: `GET /api/child/pet` and the `state` key of every child action response
 * (`ChildPetStateResource`). The generated schema types several of its fields loosely
 * (`can_feed: string`, water counters `string | 0`, `windows: unknown[]`), so the raw
 * object is normalised once here and the UI only sees proper types.
 *
 * Ordering: realtime snapshots (`PetUpdated`, `emitted_at` in ms) and HTTP snapshots
 * (`server_time`, whole seconds) can arrive out of order. The view remembers both
 * clocks; `applyBroadcast` drops an event older than what is shown, `mergePolledState`
 * keeps a newer broadcast over an older poll.
 */

import { readMediaDisplay, type MediaDisplay } from '@/modules/display/display';
import { readEasyGestures } from '@/modules/gestures/easyGestures';
import { readGameFeedback } from '@/modules/gameLayer/gameFeedback';
import { readCareGuide, type CareGuide } from '@/modules/careGuide/careGuide';
import { isPaymentRequired, readPetPlan, type PetPlan } from '@/modules/plan/plan';
import type { ChildPetState } from '@/api/client';
import { readBreed, readSpecies } from '@/modules/species/species';
import { readPetName } from '@/modules/petName/petName';
import { broadcastCatCare, readChildCatCare, type ChildCatCare } from '@/modules/catCare/catCare';
import type { PetState, PetUpdatedBroadcast, ShownBreed, Species } from '@/types';
import type { LockState } from '@/store/appStore';
import { familyCalendar, localParts } from '@/modules/childPet/familyTime';
import { normalizePetMedia, type PetMediaInfo } from '@/modules/petMedia/petMedia';
import { readPreparation, type PetPreparation } from '@/modules/preparation/preparation';
import { readBirthday, type PetBirthday } from '@/modules/birthday/birthday';
import { readPetProfile, type PetProfileInfo } from '@/modules/petProfile/petProfile';
import {
  afterClean,
  afterResolveChewing,
  afterTakeOut,
  hasOpenChewing,
  readChildBehaviour,
  readPetBehaviour,
  type ChildBehaviour,
} from '@/modules/behaviour/behaviour';
import { readChildTraining, readPetTraining, type ChildTraining } from '@/modules/training/training';
import { broadcastSocialisation, readChildSocialisation, type ChildSocialisation } from '@/modules/socialisation/socialisation';
import { readChildWishesState, type ChildWishesState } from '@/modules/wishes/wishes';
import { readChildStory, type ChildStoryState } from '@/modules/story/story';
import { readChildRecovery, type ChildRecovery } from '@/modules/recovery/recovery';
import { broadcastCareTasks, nextHeatChangeMs, readChildCareTasks, readWalkHeat, type ChildCareTask, type WalkHeat } from '@/modules/careTasks/careTasks';
import { broadcastPlay, readChildPlay, type ChildPlay } from '@/modules/play/play';
import { readQuietTimes, type QuietTimes } from '@/modules/quietHours/quietHours';
import { readChildCertificate, type ChildCertificate } from '@/modules/certificate/certificate';

/** M5-T02 `sleep` of the child state / `PetUpdated`. */

/** M6-U01: the child's own challenge week from the server's `challenge_progress` (null when absent / malformed). */
export function readChallengeWeek(raw: unknown): number | null {
  if (typeof raw !== 'object' || raw === null) return null;
  const week = (raw as { week?: unknown }).week;
  return typeof week === 'number' && Number.isFinite(week) ? Math.min(12, Math.max(1, Math.floor(week))) : null;
}

export interface PetSleep {
  asleep: boolean;
  until: string | null;
}

/** `sleep` of a state / broadcast; missing or malformed → derived from `pet_state` (older server). */
export function readSleep(raw: unknown, petStateValue: PetState): PetSleep {
  if (typeof raw === 'object' && raw !== null && !Array.isArray(raw)) {
    const r = raw as { asleep?: unknown; until?: unknown };
    if (typeof r.asleep === 'boolean') {
      const until = r.asleep && typeof r.until === 'string' && !Number.isNaN(Date.parse(r.until)) ? r.until : null;
      return { asleep: r.asleep, until };
    }
  }
  return { asleep: petStateValue === 'sleeping', until: null };
}

export type LockReason = 'game_over' | 'inactive' | 'hard_stopped' | 'payment_required' | 'contract_required' | 'ill';

export interface TimeWindow {
  start: string;
  end: string;
}

/** One of today's feed windows of the pet's stage (M5-R04): family-local "HH:MM", [start, end). */
export interface TodayFeedWindow extends TimeWindow {
  /** Falls into quiet hours (school / sleep): the parent feeds this meal. */
  parent_covered: boolean;
  /** A meal (child, or the parent's quiet-hours meal) was logged inside this window today. */
  fed: boolean;
}

/**
 * How a feed now would count (M3-12): `window` = inside an unused meal window (on time),
 * `emergency` = outside a window because hunger shows ≤ the server's threshold (the missed
 * window stays missed in the score).
 */
export type FeedMode = 'window' | 'emergency';

export interface ChildPetView {
  pet: {
    id: number;
    /** M5-R06-02: a breed this build doesn't know stays `unknown` (never the mutt). */
    breed_type: ShownBreed;
    /** M5-R06-01: dog | cat; null only for an unknown breed from a server without `species`. */
    species: Species | null;
    /** M5-R08: optional name set by a parent (null = none). A label only — never in a sentence. */
    name: string | null;
    born_at: string | null;
    /** This child must sign before acting (per child — M2-01). */
    awaiting_contract: boolean;
    caretakers_count: number;
    virtual_age_months: number;
    /**
     * M6-U01 (QA #978 e): THIS child's week of the 12-week challenge (1–12, from the server's
     * `challenge_progress` — their own start: contract, birth or an upgrade purchase); null for
     * a free / unborn pet or an older server (then the pet-level `virtual_age_months`).
     */
    challenge_week: number | null;
    hunger_level: number;
    thirst_level: number;
    energy_level: number;
    hygiene_level: number;
    pet_state: PetState;
    escalation_level: number;
    needs_cleaning: boolean;
    is_active: boolean;
    is_hard_stopped: boolean;
    is_ill: boolean;
    illness_until: string | null;
    is_game_over: boolean;
    certificate_eligible: boolean;
    current_video_url: string | null;
    reference_image_url: string | null;
    /** AI media (M4-03 / M4-05): state videos + reference image, signed URLs. */
    media: PetMediaInfo;
    /** M5-T06: is the pet ready / still being prepared (never says how). Older server → ready. */
    preparation: PetPreparation;
    /** M5-T13: the pet's first birthday (null: none in the simulation, or an older server). */
    birthday: PetBirthday | null;
    /** M5-R01 profile (stage, age, origin, next stage); null for a legacy pet. */
    profile: PetProfileInfo | null;
    /** M3-11 / M3-13: free mutt sandbox or the challenge (payment_required / paid; trial = a pre-M3-13 trial); legacy → paid. */
    plan: PetPlan;
  };
  lock: { is_locked: boolean; reason: LockReason | null; until: string | null };
  /** IANA zone of the family (all wall-clock rules). */
  timezone: string;
  /** Server clock of the last HTTP snapshot (ISO with family offset). */
  server_time: string;
  /**
   * M5-T02: the pet sleeps now (family quiet hours) and when it wakes (ISO, family offset).
   * Play and school are off while it sleeps (`actionRules.ts`). An older server sends no
   * `sleep` → `asleep` follows `pet_state === 'sleeping'`, `until` null.
   */
  sleep: PetSleep;
  /**
   * M3-03: the pet's effective quiet hours (own, else the family's; "HH:MM" on the pet's
   * clock) — only for the local meal reminders (`modules/reminders`), which must never ring
   * in quiet hours while the phone is offline. Null / absent from an older server or a
   * view built in a test.
   */
  quiet_hours?: QuietTimes | null;
  feeding: {
    /** Local "HH:MM" windows of the breed. */
    windows: TimeWindow[];
    current_window: TimeWindow | null;
    fed_in_current_window: boolean;
    can_feed: boolean;
    /** M3-12: how a feed now counts; null when feeding is not possible now. */
    mode: FeedMode | null;
    /**
     * M3-12 rule A: displayed hunger (%) at or below which the server allows an emergency
     * meal. The server sends it only while the last ended meal window was missed (nothing
     * fed since) and no window is open; null otherwise (and from an older server).
     */
    emergency_threshold: number | null;
    /** The current window while unused, otherwise the next one (ISO instants). */
    next_feed_window: TimeWindow | null;
    last_fed_at: string | null;
    /**
     * M5-R16: until this instant the HUD shows "wait with the walk — the dog is digesting"
     * (last meal + the breed's meal / exercise gap; Cane Corso, Dobermann, Boxer 60 min). Null for
     * every other pet, once the gap has passed, and from an older server. Only a warning.
     */
    digesting_until: string | null;
    /**
     * Today's windows of the pet's stage with who covers them (`pet.profile.today.feed_windows`,
     * also for a legacy pet); [] when the server sends none (older server).
     */
    today: TodayFeedWindow[];
  };
  water: {
    times_per_day: number;
    min_gap_minutes: number;
    used_today: number;
    remaining_today: number;
    last_watered_at: string | null;
    can_water: boolean;
    next_allowed_at: string | null;
    /**
     * Display time of the next refill (David 2026-10-25): `next_allowed_at`, or the pet's wake
     * time when that falls while it sleeps. Null with `next_allowed_at`, and from an older
     * server (the app then falls back to its own rule — `waterShownAt`).
     */
    shown_at: string | null;
  };
  /** `adapted_mode` (M5-T12): this child counts wheelchair pushes instead of steps (1 : 1). */
  /**
   * `adapted_mode` (M5-T12): this child counts wheelchair pushes instead of steps (1 : 1).
   * `my_device_steps_today` (M5-T12): `my_steps_today` without walk minutes a parent logged —
   * what the phone's own reading is compared with (display uses `my_steps_today`).
   */
  steps: { steps_today: number; my_steps_today: number; my_device_steps_today: number; goal: number; energy_level: number; adapted_mode: boolean };
  contract: { signed: boolean; signed_at: string | null };
  /**
   * M5-T11 settings of this child: `media_display` »Prikaz: Video / Slika« (`readMediaDisplay`;
   * an older server sends nothing → `video`).
   */
  settings: { media_display: MediaDisplay; easy_gestures: boolean; game_feedback: boolean };
  /**
   * M5-R02 behaviour events: puppy bladder clock, open messes, behaviour scene and what
   * the child may do. `EMPTY_BEHAVIOUR` for a legacy pet / an older server.
   */
  behaviour: ChildBehaviour;
  /**
   * M5-R03 training ("Šola"): progress per command, today's routine, the running session,
   * budget, `can_start`. `EMPTY_TRAINING` for a legacy pet / older app / older server.
   */
  training: ChildTraining;
  /**
   * M5-R05 play & cuddle: can the child play now, the dog's invitation, the 30-minute happy
   * scene. null for a pet without play (free mutt, legacy, unpaid) and from an older server.
   */
  play: ChildPlay | null;
  /**
   * M5-R06-08a cat care: wand play, litter tray (scoop + weekly change), brushed-cat
   * grooming, scratching — each block null for a dog; `EMPTY_CAT_CARE` for a dog / an
   * older server. Read with `readChildCatCare` (`modules/catCare/catCare.ts`).
   */
  cat: ChildCatCare;
  /**
   * M2-01d: this child's own 12-week challenge end on this pet (`readChildCertificate`);
   * null while it runs and from an older server. A report carries no score or reason.
   */
  certificate: ChildCertificate | null;
  /**
   * M5-R17 the puppy's weekly "new experience" (socialisation): null when this week has no task
   * (not a puppy week, a breed / pet without it, a cat) and from an older server.
   */
  socialisation: ChildSocialisation | null;
  /**
   * M5-R14 / R15 / R19 / R20 the dog's breed care mini-games (teeth, folds, ears, nails); [] when
   * the breed's source states no frequency, for a cat and from an older server.
   */
  careTasks: ChildCareTask[];
  /** M6-V01 / V02: recovery after an illness (lesson, vet's task, medicine); null when none runs or an older server. */
  recovery: ChildRecovery | null;
  /** M6-C08 »Vajina zgodba« / »Spomini«; everything off from an older server. */
  story: ChildStoryState;
  /** M6-W04: owned items + treats (`state.wishes`); null = older server → no »Želje«, no »Priboljšek«. */
  wishes: ChildWishesState | null;
  /** M5-R14 today's summer midday heat window (flat-faced breeds); null otherwise / older server. */
  walkHeat: WalkHeat | null;
  /**
   * M5-T05 care guide (»Kako skrbim za …»): the numbers of the simulation's own rules for
   * this pet (`modules/careGuide`); null from an older server (no »?« button).
   */
  care_guide: CareGuide | null;
  /** ms of `server_time` (whole seconds). */
  snapshotAtMs: number;
  /** ms of the newest applied broadcast `emitted_at`; 0 if none. */
  lastEmittedMs: number;
  /**
   * Server clock − device clock when this HTTP snapshot arrived (ms, ±1 s because
   * `server_time` has whole seconds). Time-based refreshes compare in server time.
   */
  clockSkewMs: number;
}

const PET_STATES: readonly PetState[] = ['idle', 'sleeping', 'low_energy', 'hungry', 'sick', 'playing'];
const LOCK_REASONS: readonly LockReason[] = ['game_over', 'inactive', 'hard_stopped', 'payment_required', 'contract_required', 'ill'];

function bool(value: unknown): boolean {
  return value === true || value === 'true' || value === 1 || value === '1';
}

function num(value: unknown): number {
  const n = typeof value === 'number' ? value : Number(value);
  return Number.isFinite(n) ? n : 0;
}

function isoOrNull(value: unknown): string | null {
  return typeof value === 'string' && value.length > 0 ? value : null;
}

function feedMode(value: unknown, canFeed: boolean): FeedMode | null {
  if (!canFeed) return null;
  // An older server sends no `feed_mode`: any allowed feed was a window meal.
  return value === 'emergency' ? 'emergency' : 'window';
}

function thresholdOrNull(value: unknown): number | null {
  const n = typeof value === 'number' ? value : typeof value === 'string' && value !== '' ? Number(value) : Number.NaN;
  return Number.isFinite(n) ? n : null;
}

/**
 * Feeding after a metric change the server hasn't re-evaluated yet (a `PetUpdated` tick).
 * No game rule lives here: whether a meal was missed is the server's decision
 * (`emergency_threshold` is null when not). The client only compares the live hunger with
 * the threshold the server sent, so the button turns into "Nujni obrok" the moment a tick
 * brings hunger there — never while locked or dirty.
 */
export function deriveFeeding(feeding: ChildPetView['feeding'], hungerLevel: number, blocked: boolean): ChildPetView['feeding'] {
  const windowOpen = feeding.can_feed && feeding.mode === 'window';
  const emergency = feeding.emergency_threshold !== null && hungerLevel <= feeding.emergency_threshold;
  const canFeed = !blocked && (windowOpen || emergency);
  return { ...feeding, can_feed: canFeed, mode: !canFeed ? null : windowOpen ? 'window' : 'emergency' };
}

function windowOrNull(value: unknown): TimeWindow | null {
  if (typeof value !== 'object' || value === null) return null;
  const { start, end } = value as Record<string, unknown>;
  return typeof start === 'string' && typeof end === 'string' ? { start, end } : null;
}

const HH_MM = /^\d{2}:\d{2}$/;

/** `pet.profile.today.feed_windows`, read loosely (any malformed entry is dropped). */
export function readTodayFeedWindows(profile: unknown): TodayFeedWindow[] {
  if (typeof profile !== 'object' || profile === null) return [];
  const today = (profile as Record<string, unknown>).today;
  if (typeof today !== 'object' || today === null) return [];
  const list = (today as Record<string, unknown>).feed_windows;
  if (!Array.isArray(list)) return [];
  return list.flatMap((entry: unknown): TodayFeedWindow[] => {
    if (typeof entry !== 'object' || entry === null) return [];
    const { start, end, parent_covered, fed } = entry as Record<string, unknown>;
    if (typeof start !== 'string' || typeof end !== 'string' || !HH_MM.test(start) || !HH_MM.test(end)) return [];
    return [{ start, end, parent_covered: parent_covered === true, fed: fed === true }];
  });
}

function lockReason(value: unknown): LockReason | null {
  return typeof value === 'string' && (LOCK_REASONS as readonly string[]).includes(value)
    ? (value as LockReason)
    : null;
}

function petState(value: string): PetState {
  return (PET_STATES as readonly string[]).includes(value) ? (value as PetState) : 'idle';
}

function msOf(iso: string | null): number {
  if (!iso) return 0;
  const ms = Date.parse(iso);
  return Number.isNaN(ms) ? 0 : ms;
}

/**
 * Normalise the server's child state (GET or action `state`). `receivedAtMs` = device
 * clock when it arrived (for the clock skew).
 */
/** `steps.my_device_steps_today`, else `my_steps_today` (older server). */
function deviceSteps(steps: { my_steps_today?: unknown; my_device_steps_today?: unknown }): number {
  const device = (steps as { my_device_steps_today?: unknown }).my_device_steps_today;
  return typeof device === 'number' && Number.isFinite(device) ? device : num(steps.my_steps_today);
}

export function normalizeChildState(raw: ChildPetState, lastEmittedMs = 0, receivedAtMs = Date.now()): ChildPetView {
  const p = raw.pet;
  const windows = Array.isArray(raw.feeding.windows)
    ? raw.feeding.windows.map(windowOrNull).filter((w): w is TimeWindow => w !== null)
    : [];

  return {
    pet: {
      id: p.id,
      breed_type: readBreed(p.breed_type),
      species: readSpecies(p.species, readBreed(p.breed_type)),
      name: readPetName(p.name),
      born_at: p.born_at,
      awaiting_contract: bool(p.awaiting_contract),
      caretakers_count: num(p.caretakers_count),
      virtual_age_months: num(p.virtual_age_months),
      challenge_week: readChallengeWeek((p as { challenge_progress?: unknown }).challenge_progress),
      hunger_level: num(p.hunger_level),
      thirst_level: num(p.thirst_level),
      energy_level: num(p.energy_level),
      hygiene_level: num(p.hygiene_level),
      pet_state: petState(p.pet_state),
      escalation_level: num(p.escalation_level),
      needs_cleaning: bool(p.needs_cleaning),
      is_active: bool(p.is_active),
      is_hard_stopped: bool(p.is_hard_stopped),
      is_ill: bool(p.is_ill),
      illness_until: isoOrNull(p.illness_until),
      is_game_over: bool(p.is_game_over),
      plan: readPetPlan(p.plan),
      certificate_eligible: bool(p.certificate_eligible),
      current_video_url: isoOrNull(p.current_video_url),
      reference_image_url: isoOrNull(p.reference_image_url),
      media: normalizePetMedia(p.media, {
        current_video_url: p.current_video_url,
        reference_image_url: p.reference_image_url,
        media_status: p.media_status,
      }),
      preparation: readPreparation((p as { preparation?: unknown }).preparation),
      birthday: readBirthday((p as { birthday?: unknown }).birthday),
      profile: readPetProfile(p.profile),
    },
    lock: {
      is_locked: bool(raw.lock.is_locked),
      reason: lockReason(raw.lock.reason),
      until: isoOrNull(raw.lock.until),
    },
    timezone: raw.timezone,
    // The schema allows null (a server always sends it); fall back to the device clock.
    server_time: raw.server_time ?? new Date().toISOString(),
    // M5-T02: an older server sends no `sleep` (typed as required by the current schema).
    sleep: readSleep((raw as { sleep?: unknown }).sleep, petState(p.pet_state)),
    quiet_hours: readQuietTimes((raw as { quiet_hours?: unknown }).quiet_hours ?? null),
    feeding: {
      windows,
      current_window: windowOrNull(raw.feeding.current_window),
      fed_in_current_window: bool(raw.feeding.fed_in_current_window),
      can_feed: bool(raw.feeding.can_feed),
      // Older servers send neither key (typed as required by the current schema).
      mode: feedMode((raw.feeding as { feed_mode?: unknown }).feed_mode, bool(raw.feeding.can_feed)),
      emergency_threshold: thresholdOrNull((raw.feeding as { emergency_threshold?: unknown }).emergency_threshold),
      next_feed_window: windowOrNull(raw.feeding.next_feed_window),
      last_fed_at: isoOrNull(raw.feeding.last_fed_at),
      // M5-R16: an older server sends no key (typed as required by the current schema).
      digesting_until: isoOrNull((raw.feeding as { digesting_until?: unknown }).digesting_until),
      today: readTodayFeedWindows((p as { profile?: unknown }).profile),
    },
    water: {
      times_per_day: num(raw.water.times_per_day),
      min_gap_minutes: num(raw.water.min_gap_minutes),
      used_today: num(raw.water.used_today),
      remaining_today: num(raw.water.remaining_today),
      last_watered_at: isoOrNull(raw.water.last_watered_at),
      can_water: bool(raw.water.can_water),
      next_allowed_at: isoOrNull(raw.water.next_allowed_at),
      shown_at: isoOrNull(raw.water.shown_at),
    },
    steps: {
      steps_today: num(raw.steps.steps_today),
      my_steps_today: num(raw.steps.my_steps_today),
      // M5-T12: older servers send nothing (no parent-logged walks) → the same as my_steps_today.
      my_device_steps_today: deviceSteps(raw.steps),
      goal: num(raw.steps.goal),
      energy_level: num(raw.steps.energy_level),
      // M5-T12: older servers send nothing → steps.
      adapted_mode: (raw.steps as { adapted_mode?: unknown }).adapted_mode === true,
    },
    contract: { signed: bool(raw.contract.signed), signed_at: isoOrNull(raw.contract.signed_at) },
    // M5-T11: older servers send no `settings` → video.
    // M5-T17: `easy_gestures` »Lažje kretnje« (parent switch per child); older servers → false.
    settings: {
      media_display: readMediaDisplay((raw as { settings?: { media_display?: unknown } }).settings?.media_display),
      easy_gestures: readEasyGestures((raw as { settings?: { easy_gestures?: unknown } }).settings?.easy_gestures),
      // GAMES_SPEC §7.6: »Zvoki in vibracija v igrah« (parent switch per child); older servers → on.
      game_feedback: readGameFeedback((raw as { settings?: { game_feedback?: unknown } }).settings?.game_feedback),
    },
    // Older servers send no `behaviour` (typed as required by the current schema).
    behaviour: readChildBehaviour((raw as { behaviour?: unknown }).behaviour),
    // Older servers send no `training` (typed as required by the current schema).
    training: readChildTraining((raw as { training?: unknown }).training),
    // Older servers send no `play` → null (no "Igra").
    play: readChildPlay((raw as { play?: unknown }).play),
    // M5-R06-08a: the four cat blocks (null / missing for a dog and an older server).
    cat: readChildCatCare(raw),
    // M2-01d: Scramble types it as a string → always through the reader.
    certificate: readChildCertificate((raw as { certificate?: unknown }).certificate),
    // M5-R17: older servers send no `socialisation` → null (no card).
    socialisation: readChildSocialisation((raw as { socialisation?: unknown }).socialisation),
    // M5-R14 / R15 / R19 / R20: older servers send no `care_tasks` / `walk_heat` → none.
    careTasks: readChildCareTasks((raw as { care_tasks?: unknown }).care_tasks),
    // M6-V02: Scramble types it as a string → always through the reader; older servers → null.
    recovery: readChildRecovery((raw as { recovery?: unknown }).recovery),
    // M6-C08: Scramble types it as a string → always through the reader.
    story: readChildStory((raw as { story?: unknown }).story),
    walkHeat: readWalkHeat((raw as { walk_heat?: unknown }).walk_heat),
    // M6-W04: older servers send no `wishes` → null.
    wishes: readChildWishesState((raw as { wishes?: unknown }).wishes),
    // M5-T05: older servers send no `care_guide` → null.
    care_guide: readCareGuide((raw as { care_guide?: unknown }).care_guide),
    snapshotAtMs: msOf(raw.server_time),
    lastEmittedMs,
    clockSkewMs: msOf(raw.server_time) > 0 ? msOf(raw.server_time) - receivedAtMs : 0,
  };
}

/**
 * Server lock priority (game over › inactive › hard stop › contract › illness) from pet
 * flags. A still-running illness keeps the server's `until` (family offset) over the
 * broadcast's UTC `illness_until`.
 */
export function lockFromFlags(pet: ChildPetView['pet'], previous?: ChildPetView['lock']): ChildPetView['lock'] {
  let reason: LockReason | null = null;
  if (pet.is_game_over) reason = 'game_over';
  else if (!pet.is_active) reason = 'inactive';
  else if (pet.is_hard_stopped) reason = 'hard_stopped';
  else if (isPaymentRequired(pet.plan)) reason = 'payment_required';
  else if (pet.awaiting_contract) reason = 'contract_required';
  else if (pet.is_ill) reason = 'ill';
  let until: string | null = null;
  if (reason === 'ill') {
    const sameEnd =
      previous?.reason === 'ill' &&
      previous.until !== null &&
      pet.illness_until !== null &&
      Date.parse(previous.until) === Date.parse(pet.illness_until);
    until = sameEnd ? previous.until : pet.illness_until;
  }
  return { is_locked: reason !== null, reason, until };
}

/**
 * Incoming cache value vs. what the cache shows (TanStack `structuralSharing`, which
 * runs for fetches *and* `setQueryData`). Only a value that hasn't seen the newest
 * broadcast (a poll / refetch — `lastEmittedMs` behind) is checked: `server_time` has
 * whole seconds, `emitted_at` ms, so it is dropped only when its snapshot is from an
 * earlier second than that broadcast. Broadcast, optimistic and action-response writes
 * carry the clock forward and always pass.
 */
export function mergePolledState(previous: ChildPetView | undefined, next: ChildPetView): ChildPetView {
  if (!previous) return next;
  // An HTTP snapshot older than the one shown (slow poll overtaken by a newer answer).
  if (next.snapshotAtMs < previous.snapshotAtMs) return previous;
  if (next.lastEmittedMs >= previous.lastEmittedMs) return next;
  const lastEmittedSecond = Math.floor(previous.lastEmittedMs / 1000) * 1000;
  if (next.snapshotAtMs < lastEmittedSecond) return previous;
  return { ...next, lastEmittedMs: previous.lastEmittedMs };
}

export interface BroadcastResult {
  view: ChildPetView;
  /**
   * Fetch the full state afterwards: a broadcast has no feed-window / water data and
   * only a pet-level contract flag, so after anything other than a plain metric tick
   * (an action by a sibling, hard stop, illness, birth …) or a lock change the
   * cached `can_*` / hints would be stale.
   */
  refetch: boolean;
}

/**
 * Apply a `PetUpdated` snapshot to the cached view. Returns null when the event is for
 * another pet or older than what the view already shows (out-of-order delivery).
 */
export function applyBroadcast(view: ChildPetView, b: PetUpdatedBroadcast): BroadcastResult | null {
  if (b.pet_id !== view.pet.id) return null;
  const emittedMs = msOf(b.emitted_at);
  if (emittedMs === 0) return null;
  if (emittedMs < view.lastEmittedMs || emittedMs < view.snapshotAtMs) return null;

  const pet: ChildPetView['pet'] = {
    ...view.pet,
    breed_type: readBreed(b.breed_type),
    species: readSpecies(b.species, readBreed(b.breed_type)) ?? view.pet.species,
    // M5-R08: every current broadcast carries the name (null = cleared); an older server's doesn't.
    name: b.name !== undefined ? readPetName(b.name) : view.pet.name,
    hunger_level: b.hunger_level,
    thirst_level: b.thirst_level,
    energy_level: b.energy_level,
    hygiene_level: b.hygiene_level,
    pet_state: petState(b.pet_state),
    escalation_level: b.escalation_level,
    needs_cleaning: b.hygiene_level <= 0,
    is_active: b.is_active,
    is_hard_stopped: b.is_hard_stopped,
    is_ill: b.is_ill,
    illness_until: b.illness_until,
    is_game_over: b.is_game_over,
    plan: b.plan !== undefined ? readPetPlan(b.plan) : view.pet.plan,
    virtual_age_months: b.virtual_age_months,
    born_at: b.born_at !== undefined ? b.born_at : view.pet.born_at,
    // The broadcast flag is pet-level: a child who joined a born pet still has to sign
    // even when it says false. Only "the pet is unborn" (true) is safe to take over.
    awaiting_contract: view.pet.awaiting_contract || b.awaiting_contract === true,
    current_video_url: b.current_video_url ?? view.pet.current_video_url,
    reference_image_url: b.reference_image_url ?? view.pet.reference_image_url,
    // Every broadcast since M4-05 carries the full `media` (freshly signed); an older
    // server's event without it keeps what the view has.
    media: b.media ? normalizePetMedia(b.media) : view.pet.media,
    // M5-T06: every current broadcast carries the summary; an older server's doesn't.
    preparation: b.preparation !== undefined ? readPreparation(b.preparation) : view.pet.preparation,
    // M5-T13: every current broadcast carries it (null = none); an older server's doesn't.
    birthday: b.birthday !== undefined ? readBirthday(b.birthday) : view.pet.birthday,
  };
  const lock = lockFromFlags(pet, view.lock);
  const blocked = lock.is_locked || pet.needs_cleaning;
  const behaviour = broadcastBehaviour(view.behaviour, b.behaviour, lock.is_locked);
  // M5-T02: the broadcast carries `sleep` (an older server's doesn't → follow pet_state, keep the time).
  const derived = readSleep(b.sleep, pet.pet_state);
  const sleep = b.sleep !== undefined || !derived.asleep ? derived : { asleep: true, until: view.sleep.until };
  const training = sleepTraining(broadcastTraining(view.training, b.training, lock.is_locked), sleep);
  // M5-R05: pet-level `can_play`; a lock (incl. this child's own contract) turns it off.
  const play = broadcastPlay(view.play, b.play, lock.is_locked);
  // M5-R06-08b: the cat's wand / litter / grooming / scratching (null blocks for a dog).
  const cat = broadcastCatCare(view.cat, b, lock.is_locked, isNewFamilyDay(view, b.emitted_at));
  // M5-R17: pet-level `can_record`; a lock turns it off.
  const socialisation = broadcastSocialisation(view.socialisation, b.socialisation, lock.is_locked);
  // M5-R14 / R15 / R19 / R20: pet-level `can_start`; a lock turns it off; the own session stays.
  const careTasks = broadcastCareTasks(view.careTasks, (b as { care_tasks?: unknown }).care_tasks, lock.is_locked);

  const next: ChildPetView = {
    ...view,
    pet,
    lock,
    sleep,
    feeding: deriveFeeding(view.feeding, pet.hunger_level, blocked),
    water: { ...view.water, can_water: view.water.can_water && !blocked },
    steps: { ...view.steps, energy_level: b.energy_level },
    behaviour,
    training,
    play,
    cat,
    socialisation,
    careTasks,
    lastEmittedMs: emittedMs,
  };

  const refetch =
    lock.reason !== view.lock.reason ||
    pet.needs_cleaning !== view.pet.needs_cleaning ||
    // M5-T02: falling asleep / waking changes what may start (school, play) — fetch the truth.
    sleep.asleep !== view.sleep.asleep ||
    // Energy only drops at the family midnight: a new step day → steps / windows / water reset.
    b.energy_level < view.pet.energy_level ||
    (b.event_type !== null && b.event_type !== 'metric_changed');

  return { view: next, refetch };
}

/**
 * M5-T02: no school while the pet sleeps — a broadcast that says it fell asleep turns
 * "Začni vajo" off at once with the server's reason and wake time (the refetch confirms).
 */
export function sleepTraining(training: ChildTraining, sleep: PetSleep): ChildTraining {
  if (!sleep.asleep || !training.enabled) return training;
  return { ...training, can_start: false, blocked_reason: 'training_pet_sleeping', next_allowed_at: sleep.until };
}

/**
 * The broadcast is from a later family-local day than the view's HTTP snapshot (midnight
 * passed since the last fetch) — per-child daily counts the broadcast can't carry are stale.
 */
export function isNewFamilyDay(view: Pick<ChildPetView, 'server_time' | 'timezone'>, emittedAt: string): boolean {
  const shown = localParts(view.server_time, view.timezone)?.date ?? null;
  const now = localParts(emittedAt, view.timezone)?.date ?? null;
  return shown !== null && now !== null && now > shown;
}

/**
 * `behaviour` after a `PetUpdated` (M5-R02). The broadcast carries the clock, the open
 * messes and the scene but not the child's `can_*` flags; they follow from the server's
 * own rules (a puppy with a clock may go out, an open chewing may be tidied up — never
 * while locked). A broadcast without `behaviour` (older server) keeps what the view has.
 */
export function broadcastBehaviour(current: ChildBehaviour, raw: unknown, locked: boolean): ChildBehaviour {
  if (raw === undefined || raw === null) {
    return locked ? { ...current, can_take_out: false, can_resolve_chewing: false } : current;
  }
  const next = readPetBehaviour(raw);
  return {
    ...next,
    can_take_out: next.take_out !== null && !locked,
    can_resolve_chewing: hasOpenChewing(next) && !locked,
  };
}

/**
 * `training` after a `PetUpdated` (M5-R03): the broadcast carries the summary (progress,
 * today's routine, whether a session runs) but not the budget or the running session's
 * details. A session that ended clears it; a newly started one (`training_started`, a
 * refetching event) arrives with the refetch. A lock or a running session disables
 * "Začni vajo" at once. Without `training` (older server) the view keeps what it has.
 */
export function broadcastTraining(current: ChildTraining, raw: unknown, locked: boolean): ChildTraining {
  if (raw === undefined || raw === null) return locked ? { ...current, can_start: false } : current;
  const summary = readPetTraining(raw);
  if (!summary.enabled || !current.enabled) return current;
  return {
    ...current,
    commands: summary.commands.length > 0 ? summary.commands : current.commands,
    today_done: summary.today_done,
    session: summary.session_active ? current.session : null,
    can_start: current.can_start && !locked && !summary.session_active,
  };
}

export type CareAction = 'feed' | 'water' | 'clean' | 'take_out' | 'resolve_chewing';

/**
 * What the HUD shows while the request is in flight (the response replaces it).
 * `nowMs` = server time now (device clock + skew), only used by "Pelji ven".
 */
export function optimisticView(view: ChildPetView, action: CareAction, nowMs: number = Date.now() + view.clockSkewMs): ChildPetView {
  switch (action) {
    case 'feed':
      return {
        ...view,
        pet: { ...view.pet, hunger_level: 100 },
        feeding: {
          ...view.feeding,
          can_feed: false,
          mode: null,
          // Any meal means "nothing missed since" (rule A) until the server says otherwise.
          emergency_threshold: null,
          // An emergency meal is outside every window: the current (if any) stays as it was.
          fed_in_current_window: view.feeding.mode === 'emergency' ? view.feeding.fed_in_current_window : true,
        },
      };
    case 'water':
      return { ...view, pet: { ...view.pet, thirst_level: 100 }, water: { ...view.water, can_water: false } };
    case 'clean': {
      // M5-R02: a chewed slipper is not scrubbed away — hygiene stays 0 until it's tidied up.
      const behaviour = afterClean(view.behaviour);
      if (hasOpenChewing(behaviour)) return { ...view, behaviour };
      return { ...view, pet: { ...view.pet, hygiene_level: 100, needs_cleaning: false }, behaviour };
    }
    case 'resolve_chewing': {
      const behaviour = afterResolveChewing(view.behaviour);
      // Something else still open (poop / accident) → still dirty.
      if (behaviour.active_events.length > 0 || view.behaviour.active_events.length === 0) return { ...view, behaviour };
      return { ...view, pet: { ...view.pet, hygiene_level: 100, needs_cleaning: false }, behaviour };
    }
    case 'take_out':
      return { ...view, behaviour: afterTakeOut(view.behaviour, nowMs) };
  }
}

/**
 * Undo an optimistic action that failed without a server answer (offline / 5xx / 429),
 * on top of what the cache shows NOW — a broadcast may have landed meanwhile. Only the
 * action's metric and flags are restored; the metric is kept when a newer broadcast
 * already brought the server's value. The caller refetches afterwards.
 */
export function revertOptimistic(current: ChildPetView, previous: ChildPetView, action: CareAction): ChildPetView {
  const broadcastSince = current.lastEmittedMs > previous.lastEmittedMs;
  switch (action) {
    case 'feed':
      return {
        ...current,
        pet: { ...current.pet, hunger_level: broadcastSince ? current.pet.hunger_level : previous.pet.hunger_level },
        feeding: {
          ...current.feeding,
          can_feed: previous.feeding.can_feed && !current.lock.is_locked && !current.pet.needs_cleaning,
          mode:
            previous.feeding.can_feed && !current.lock.is_locked && !current.pet.needs_cleaning
              ? previous.feeding.mode
              : null,
          fed_in_current_window: previous.feeding.fed_in_current_window,
          emergency_threshold: previous.feeding.emergency_threshold,
        },
      };
    case 'water':
      return {
        ...current,
        pet: { ...current.pet, thirst_level: broadcastSince ? current.pet.thirst_level : previous.pet.thirst_level },
        water: {
          ...current.water,
          can_water: previous.water.can_water && !current.lock.is_locked && !current.pet.needs_cleaning,
        },
      };
    case 'clean':
    case 'resolve_chewing': {
      const hygiene = broadcastSince ? current.pet.hygiene_level : previous.pet.hygiene_level;
      return {
        ...current,
        pet: { ...current.pet, hygiene_level: hygiene, needs_cleaning: hygiene <= 0 },
        behaviour: broadcastSince ? current.behaviour : previous.behaviour,
      };
    }
    case 'take_out':
      return { ...current, behaviour: broadcastSince ? current.behaviour : previous.behaviour };
  }
}

/** Retry interval while a boundary has passed but the server still says "not yet" (N2). */
export const BOUNDARY_RETRY_MS = 30_000;

/**
 * How long until the cached state goes stale by the clock alone (M3): a feed window
 * opens or closes, the water gap ends, a vet visit ends, or the family midnight resets
 * steps / water.
 * Boundaries are server instants, so they are compared in SERVER time (device clock +
 * `clockSkewMs`, N2) — a fast or slow phone clock doesn't shift the refresh. When a
 * boundary is already past but the state still blocks the action (a refetch raced the
 * boundary, or the clocks disagree by more than the margin), retry every 30 s.
 * Returns ms from now, or null.
 */
export function nextRefreshDelay(view: ChildPetView, deviceNowMs: number): number | null {
  const serverNow = deviceNowMs + view.clockSkewMs;
  const blocked = view.lock.is_locked || view.pet.needs_cleaning;
  const at = (iso: string | null | undefined): number => (iso ? Date.parse(iso) : Number.NaN);

  const nextWindow = at(view.feeding.next_feed_window?.start);
  const windowEnd = at(view.feeding.current_window?.end);
  const water = at(view.water.next_allowed_at);
  // M5-R02: the puppy's accident is due — fetch the state that shows it (the server
  // records it on its next tick; until the clock moves on, retry like other boundaries).
  // A lock freezes the clock.
  const accident = view.lock.is_locked ? Number.NaN : at(view.behaviour.take_out?.next_due_at);
  // Back from the vet: the lock ends at `lock.until` (hotfix 2026-10-06 — don't depend on
  // the recovery broadcast alone; repeated refetches are bounded by the backoff in useChildPet).
  const illnessEnd = view.lock.reason === 'ill' ? at(view.lock.until) : Number.NaN;
  // M5-R03: a running training session (a sibling's, or one this device lost) blocks
  // "Začni vajo" until it expires — fetch the state that frees it.
  const trainingEnd = at(view.training.session?.expires_at);
  // M5-R05: the dog's invitation ends (the HUD hides it by the clock too; this fetches the truth).
  const invitationEnd = at(view.play?.invitation?.expires_at);
  // M5-R06-08b: a cat's game becomes possible again (2 h gap, quiet hours, another child's
  // game) and the grooming block ends — no broadcast marks these moments.
  const wandAt = view.lock.is_locked ? Number.NaN : at(view.cat.wand?.next_allowed_at);
  const groomingAt = view.lock.is_locked ? Number.NaN : at(view.cat.grooming?.next_allowed_at);
  // M5-R17: the puppy's next week (a new "new experience") or the end of quiet hours.
  const socialisationAt = view.lock.is_locked ? Number.NaN : at(view.socialisation?.next_allowed_at ?? view.socialisation?.week_ends_at);
  // M5-T02: the pet wakes — play and school open again (no broadcast marks the moment by itself).
  const wakeAt = view.sleep.asleep ? at(view.sleep.until) : Number.NaN;
  // M5-R14 / R15 / R19 / R20: a care task opens again (next day / period, wake) — no broadcast marks it.
  const careTaskAt = view.lock.is_locked
    ? Number.NaN
    : Math.min(...view.careTasks.map((c) => at(c.next_allowed_at)).filter((ms) => Number.isFinite(ms)), Number.POSITIVE_INFINITY);
  // M5-R14: the heat warning turns on / off (the HUD re-renders by the clock; this keeps the state fresh).
  const heatAt = nextHeatChangeMs(view.walkHeat, serverNow) ?? Number.NaN;
  const future = [nextWindow, windowEnd, water, accident, illnessEnd, trainingEnd, invitationEnd, wandAt, groomingAt, socialisationAt, wakeAt, careTaskAt, heatAt].filter(
    (ms) => Number.isFinite(ms) && ms > serverNow,
  );
  future.push(familyCalendar(view.timezone, view.server_time).nextMidnight(serverNow));
  let delay = Math.min(...future) - serverNow;

  const stale =
    (Number.isFinite(nextWindow) && nextWindow <= serverNow && !view.feeding.can_feed && !blocked) ||
    (Number.isFinite(windowEnd) && windowEnd <= serverNow) ||
    (Number.isFinite(water) && water <= serverNow && !view.water.can_water && !blocked) ||
    (Number.isFinite(accident) && accident <= serverNow) ||
    (Number.isFinite(illnessEnd) && illnessEnd <= serverNow) ||
    (Number.isFinite(trainingEnd) && trainingEnd <= serverNow) ||
    (Number.isFinite(wakeAt) && wakeAt <= serverNow) ||
    (Number.isFinite(wandAt) && wandAt <= serverNow && view.cat.wand !== null && !view.cat.wand.can_start && !blocked);
  if (stale) delay = Math.min(delay, BOUNDARY_RETRY_MS);

  return Number.isFinite(delay) ? Math.max(0, delay) : null;
}

/** Session lock overlay state (M1-16) from the server's per-child lock. */
export function lockStateFromView(view: ChildPetView): LockState {
  switch (view.lock.reason) {
    case 'game_over':
      return 'game_over';
    case 'inactive':
      return 'inactive';
    case 'hard_stopped':
      return 'hard_stop';
    case 'payment_required':
      return 'payment_required';
    case 'ill':
      return 'illness';
    default:
      // contract_required is not an overlay: AppNavigator shows ContractScreen.
      return 'none';
  }
}
