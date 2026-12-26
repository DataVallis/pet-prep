/**
 * Core type definitions for the PetPrep mobile app.
 * These mirror the backend Eloquent models and broadcast payloads.
 */

import type { components, operations } from '@/api/schema';

/** Every breed this build knows (schema `BreedType`: dogs + cats since M5-R06-01). */
export type BreedType = components['schemas']['BreedType'];

/** Animal species (M5-R06, CAT_SPEC §1). */
export type Species = components['schemas']['Species'];

/**
 * A pet's breed as read from a loose payload (M5-R06-02): a known breed, or `unknown` — a
 * breed newer than this build. Never coerced to the mutt (`modules/species/species.ts`).
 */
export type ShownBreed = BreedType | 'unknown';

export type PetState = 'idle' | 'sleeping' | 'low_energy' | 'hungry' | 'sick' | 'playing';

export type UserRole = 'parent' | 'child';

/** Lifecycle of the pet's AI reference image (backend `pets.media_status`). */
export type MediaStatus = 'disabled' | 'pending' | 'ready' | 'failed';

export type ActivityType =
  | 'fed_pet'
  | 'watered_pet'
  | 'walked_pet'
  | 'cleaned_poop'
  | 'ignored_warning';

/** Pet DNA visual identity payload stored in pet_dna JSONB column. */
export interface PetDna {
  seed: number;
  /**
   * Trait name → value. v1 pets: color_scheme / eye_color / fur_texture / markings;
   * DNA v2 (M4-08): size, build, coat_length, coat_color, coat_pattern, markings,
   * ear_carriage, eye_color, tail — keys vary by version and breed.
   */
  visual_traits: Record<string, string>;
  prompt_anchor: string;
  reference_image_url: string | null;
}

/** Full Pet model as returned by the API. */
export interface Pet {
  id: number;
  user_id: number;
  /** M5-R06-02: an unknown breed stays `unknown` (never the mutt). */
  breed_type: ShownBreed;
  /** M5-R06-01: dog | cat; missing on payloads from an older server. */
  species?: Species | null;
  pet_dna: PetDna | null;
  current_video_url: string | null;
  hunger_level: number;
  thirst_level: number;
  energy_level: number;
  hygiene_level: number;
  daily_step_count: number;
  /** null until the child signs the contract (unborn pet, M1-07b). */
  born_at: string | null;
  /**
   * true while the pet waits for the contract (M1-07b). Present in child state and
   * broadcasts; the raw pet from `/api/login` / `/api/user` omits it → use `born_at`.
   */
  awaiting_contract?: boolean;
  is_active: boolean;
  pet_state: PetState;
  illness_until: string | null;
  escalation_level: number;
  is_game_over: boolean;
  /** Parent's pause (raw model column; M1-16 derives the lock from it on restore). */
  is_hard_stopped?: boolean;
  /** M3-11 plan (free / challenge + status); read with `readPetPlan`. */
  plan?: unknown;
  certificate_eligible: boolean;
  /**
   * M5-R13: the weekly brushing routine can apply (pairing / pin-login, raw pet): every profiled
   * cat, a dog whose apps declared `dog_grooming`. Missing on older payloads (→ no dog brushing line).
   */
  grooming_enabled?: boolean;
  /** M6-C08: the story is finished, the pet is in the child's memories (`GET /api/user` only). */
  in_memories?: boolean;
}

/**
 * `pet.updated` on `private-pet.{id}` (backend PetUpdated::payloadFor,
 * ARCHITECTURE §4). Pet state only — no child PII, no user id (M1-08).
 */
/**
 * AI media of a pet (M4-03 / M4-05) — same shape in GET /api/child/pet, the
 * parent dashboard, pairing and `pet.updated`. URLs are signed and expire at
 * `expires_at` (60–90 min); the server re-issues them with every state.
 */
export type PetMedia = components['schemas']['PairedPetResource']['media'];

/** `behaviour` of `pet.updated` / the parent dashboard as generated (M5-R02). */
export type PetBehaviourRaw = NonNullable<
  operations['parentDashboard.dashboard']['responses'][200]['content']['application/json']['family']
>['pets'][number]['behaviour'];

/** `training` of `pet.updated` / the parent dashboard as generated (M5-R03). */
export type PetTrainingRaw = NonNullable<
  operations['parentDashboard.dashboard']['responses'][200]['content']['application/json']['family']
>['pets'][number]['training'];

export interface PetUpdatedBroadcast {
  pet_id: number;
  breed_type: BreedType;
  /** M5-R06-01; missing from an older server. */
  species?: Species;
  /**
   * M5-R08: optional name set by a parent (null = none) — a label only. Every broadcast of a
   * current server carries it (`event_type: pet_renamed` after a change); missing from an older one.
   */
  name?: string | null;
  hunger_level: number;
  thirst_level: number;
  energy_level: number;
  hygiene_level: number;
  is_active: boolean;
  pet_state: PetState;
  escalation_level: number;
  is_ill: boolean;
  illness_until: string | null;
  is_game_over: boolean;
  is_hard_stopped: boolean;
  /** M3-11 plan (free / challenge + status); read with `readPetPlan`. Missing on older servers. */
  plan?: unknown;
  /** false once the contract is signed (birth arrives as event_type `signed_contract`, M1-07b). */
  awaiting_contract?: boolean;
  /** null until the contract is signed (M1-07b). */
  born_at?: string | null;
  virtual_age_months: number;
  /** Signed URL of the video for pet_state (fallback idle), our storage — M4-05. */
  current_video_url: string | null;
  media_status?: MediaStatus;
  /** Signed URL of our stored reference image — M4-05. */
  reference_image_url: string | null;
  /** AI media (M4-05); missing in broadcasts from servers before M4-05. */
  media?: PetMedia;
  /**
   * M5-R02 behaviour (bladder clock, open messes, scene) without the child's `can_*`
   * flags; missing in broadcasts from servers before M5-R02. Read via `readPetBehaviour`.
   */
  behaviour?: PetBehaviourRaw;
  /**
   * M5-R03 training summary (progress per command, today's routine, a session running);
   * missing in broadcasts from servers before M5-R03. Read via `readPetTraining`.
   */
  training?: PetTrainingRaw;
  /**
   * M5-R05 play & cuddle (pet level: `can_play`, the dog's invitation, the happy scene);
   * null for a pet without play, missing from servers before M5-R05. Read via `broadcastPlay`.
   */
  play?: unknown;
  /** M5-T02 `{asleep, until}` (the pet sleeps — family quiet hours); missing from older servers. Read via `readSleep`. */
  sleep?: unknown;
  /**
   * M5-R06-04 / 05 cat blocks (pet level: no own session, `my_sessions_today` null); null for
   * a dog, missing from older servers. Read via `broadcastCatCare` (`modules/catCare`).
   */
  wand?: unknown;
  litter?: unknown;
  grooming?: unknown;
  scratching?: unknown;
  /**
   * M5-R17 the puppy's weekly "new experience" (pet level `can_record`); null when this week has
   * no task, missing from older servers. Read via `broadcastSocialisation` (`modules/socialisation`).
   */
  socialisation?: unknown;
  /** M5-T06 `{ready, pending, preparing, running, ready_at}`; missing from older servers. Read via `readPreparation`. */
  preparation?: unknown;
  /** M5-T13 `{date, is_today, celebrated}` or null; missing from older servers. Read via `readBirthday`. */
  birthday?: unknown;
  event_type: string | null;
  updated_at: string | null;
  /** When the server emitted this snapshot (ms precision); newer wins. */
  emitted_at: string;
}

/** Quiet hours configuration. */
export interface QuietHours {
  /** null while the family has no stored row (the server's defaults apply, `saved: false`). */
  id: number | null;
  school_start: string | null;
  school_end: string | null;
  bedtime_start: string | null;
  bedtime_end: string | null;
  is_active: boolean;
  /** false = the server applies its defaults, no parent saved them yet; absent on older servers. */
  saved?: boolean;
  /**
   * ISO weekdays 1..7 the school window applies on (default Mon–Fri; SCHOOL_DAYS.md);
   * absent on older servers.
   */
  school_days?: number[];
}
