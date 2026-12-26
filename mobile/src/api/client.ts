/**
 * API client for PetPrep backend.
 * Uses fetch with auth token from SecureStore.
 */

import type { WishDesignChoice } from '@/modules/wishes/wishes';
import * as SecureStore from 'expo-secure-store';
import { ENV } from '@/config/env';
import { currentLanguageTag } from '@/i18n';
import type { components, operations } from '@/api/schema';
import type { Pet, QuietHours } from '@/types';
import { CAT_UI_READY } from '@/config/features';
import { isNetworkFailure, outageCauseForResponse, outageRetryAfterMs } from '@/modules/connectivity/serverOutage';
import { setReportingAllowed } from '@/modules/errorReporting/errorQueue';
import { useServerStatusStore } from '@/store/serverStatusStore';
import { withTimeout } from '@/utils/withTimeout';

/**
 * Authenticated user as returned (flat, no `data` wrapper) by `GET /api/user`
 * and inside `POST /api/login`. Declared here because the generated schema
 * types `role` as a plain string (backend enum `UserRole`: parent | child).
 */
export type UserRole = 'parent' | 'child';

export interface SessionUser {
  id: number;
  name: string;
  /** null for a PIN-only child profile (M2-02). */
  email: string | null;
  role: UserRole;
  /**
   * M2-10c: the account has a password (e-mail sign-up). Sent by `/api/login`,
   * `/api/register`, `/api/auth/social` and `GET /api/user`; missing from older servers —
   * read through `readAuthMethods`.
   */
  has_password?: boolean;
  /** M2-10c: Google / Apple identities linked to the account (`google` | `apple`). */
  linked_providers?: string[];
  /**
   * M2-10b: the account's e-mail is confirmed. false = a new e-mail account that hasn't
   * typed its code yet (or no e-mail); missing = an older server (then never ask).
   * Never blocks anything — the app only offers the code.
   */
  email_verified?: boolean;
}

/** `GET /api/user` response. */
export interface UserResponse extends SessionUser {
  pet: Pet | null;
  /**
   * Child: this child must sign the contract before acting — pet unborn, or the
   * child joined a shared, already born pet and hasn't signed yet (M2-02). Also
   * mirrored in `pet.awaiting_contract`. null for a parent.
   */
  awaiting_contract?: boolean | null;
  /**
   * M5-05 (QA #375 B1): may the app queue / send error reports (superadmin switch,
   * default off). Read by the api wrapper below → `modules/errorReporting`.
   */
  app_error_reports?: boolean;
  /**
   * M5-08 (validation plan §4.1): where the parent heard of PetPrep — `null` = not answered yet,
   * missing = an older server (then the app never asks). Always null for a child.
   */
  acquisition_source?: AuthUserBody['acquisition_source'];
  /**
   * M5-08 admin switch »Validation signals« (off / test families / all): may this parent's family see
   * the acquisition card, the fake door and send the H6 signal? Missing (older server) = off.
   */
  validation_signals?: AuthUserBody['validation_signals'];
  /** M6-P03: admin switch »Moj pravi ljubljenček« on for the user's family. Missing (older server) = off. */
  real_pet?: boolean;
  /** M6-S19: the parent wants PetPrep news by e-mail. Missing = an older server (then no switch). */
  news_consent?: AuthUserBody['news_consent'];
}

/** M6-P03 bodies of »Moj pravi ljubljenček« writes (PHASE2_SPEC §6). */
export interface RealPetCreateBody {
  species: 'dog' | 'cat';
  name: string;
  breed_name?: string | null;
  birth_date?: string | null;
  /** M6-P06: the virtual pet whose challenge led here (same family). */
  from_pet_id?: number;
}
export interface RealPetReminderBody {
  kind: string;
  title?: string | null;
  next_due_on?: string | null;
  repeat_days?: number | null;
}
export interface RealPetEntryBody {
  type: 'weight' | 'walk' | 'health';
  weight_grams?: number;
  minutes?: number;
}

/** `POST /api/login` response. */
export interface LoginResponse {
  token: string;
  user: SessionUser;
  pet: Pet | null;
  /** Same per-child flag as `UserResponse.awaiting_contract`. */
  awaiting_contract?: boolean | null;
}

/** `GET /api/user` 200 body as generated (only read for single fields; `UserResponse` stays the app's view). */
type AuthUserBody = operations['auth.user']['responses'][200]['content']['application/json'];

/** `PATCH /api/parent/settings` body (M5-08: the late acquisition answer; `timezone` optional). */
export type PatchParentSettingsRequest = components['schemas']['PatchParentSettingsRequest'];

/** M5-08 acquisition source: the answer to »Kje ste izvedeli za PetPrep?« (VALIDATION_PLAN §4.1). */
export type AcquisitionSource = NonNullable<PatchParentSettingsRequest['acquisition_source']>;

/**
 * M5-08: the two optional fields `POST /api/register`, `POST /api/auth/social` and
 * `PATCH /api/parent/settings` take. `acquisition_detail` (≤ 60 chars) only with `ad` / `other`.
 */
export type AcquisitionFields = Pick<PatchParentSettingsRequest, 'acquisition_source' | 'acquisition_detail'>;

/** `POST /api/register` body (M2-10a): parent self-registration (+ the optional M5-08 acquisition fields). */
export type RegisterParentRequest = components['schemas']['RegisterParentRequest'];

/**
 * `POST /api/register` 201 body — same shape as `LoginResponse` (parent token, `pet`
 * null). Errors: 422 `{ message, errors: { field: string[] } }` (e-mail taken, password
 * policy, terms), 429 with `Retry-After`.
 */
export type RegisterResponse = LoginResponse;

/** `POST /api/auth/social` body (M2-10c): parent sign-in / sign-up with a Google or Apple ID token. */
export type SocialSignInRequest = components['schemas']['SocialSignInRequest'];

/**
 * `POST /api/auth/social` 200 body — the `POST /api/login` shape + `created` (a new account
 * and family were made just now). Hand-typed like `LoginResponse` (Scramble types `role`
 * as a plain string).
 */
export interface SocialSignInResponse extends LoginResponse {
  created: boolean;
}

/**
 * Machine-readable `code` of a refused social sign-in (`{message, code}`): 401
 * `invalid_token`, 403 `not_a_parent` / `superadmin_protected`, 409 `email_in_use` /
 * `email_link_unavailable`, 422
 * `terms_required` (no account yet — retry with `terms_accepted: true`), 503
 * `provider_disabled` / `provider_unavailable`.
 */
export type SocialSignInErrorCode =
  | 'invalid_token'
  | 'not_a_parent'
  | 'superadmin_protected'
  | 'email_in_use'
  /** 409: the e-mail belongs to a password-less account that signs in with another provider identity. */
  | 'email_link_unavailable'
  | 'terms_required'
  | 'provider_disabled'
  | 'provider_unavailable';

/**
 * `POST /api/devices` body (M3-02): this install's Expo push token, plus the push language
 * (M1-18 review: the server stores it only from this explicit field — iOS adds its own
 * implicit `Accept-Language`).
 */
export type RegisterDeviceRequest = components['schemas']['RegisterDeviceRequest'];

/** `POST /api/devices` 200 body. The Expo token itself is never echoed. */
export type RegisterDeviceResponse =
  operations['device.store']['responses'][200]['content']['application/json'];

/** `POST /api/app-errors` body (M5-05). */
export type AppErrorReportBody = components['schemas']['ReportAppErrorRequest'];

/** Laravel validation error body (422). */
export interface ValidationErrorBody {
  message: string;
  errors?: Record<string, string[]>;
}

/** Machine-readable reason per field in a `POST /api/register` 422 (`codes`). */
export type RegisterErrorCode =
  | 'name_invalid'
  | 'email_invalid'
  | 'email_taken'
  | 'password_weak'
  | 'password_mismatch'
  | 'terms_required'
  | 'timezone_invalid'
  | 'device_name_invalid';

/**
 * M2-10b: machine-readable reasons of `POST /api/password/reset` and
 * `POST /api/parent/email/verify` 422 (`codes`).
 */
export type AccountCodeErrorCode = 'email_invalid' | 'code_invalid' | 'code_expired' | 'password_weak' | 'password_mismatch' | 'no_email';

/** M2-10b: `POST /api/password/reset` body. */
export interface ResetPasswordBody {
  email: string;
  /** 6 digits from the e-mail. */
  code: string;
  password: string;
  password_confirmation: string;
}

/** M2-10b: `POST /api/parent/email/verification` body (202 sent · 200 already_verified · 429 too_soon). */
export interface EmailVerificationSendResponse {
  status: 'sent' | 'already_verified' | 'too_soon' | 'no_email';
  /** Seconds until the next resend is allowed. */
  retry_after: number;
}

/**
 * M5-R08: machine-readable reason of a `PATCH /api/parent/pets/{pet}/name` 422
 * (`codes.name` and `reason`): more than 20 characters / characters other than letters,
 * space, hyphen, apostrophe (or no letter) / on the server's word filter.
 */
export type PetNameErrorCode = 'name_too_long' | 'name_invalid' | 'name_not_allowed';

/** `PATCH /api/parent/pets/{pet}/name` 422 body. */
export interface PetNameErrorBody extends ValidationErrorBody {
  codes?: { name?: PetNameErrorCode };
  reason?: PetNameErrorCode;
}

/** `PATCH /api/parent/pets/{pet}/name` 200 body: the name as stored (null = none). */
export type PetNameResponse = operations['petName.update']['responses'][200]['content']['application/json'];
/** PUT /api/parent/settings (family time zone, David 2026-11-08). */
export type UpdateFamilySettingsResponse =
  operations['parentSettings.update']['responses'][200]['content']['application/json'];
/** PUT /api/parent/pets/{pet}/timezone (time zone per pet, David 2026-11-09). */
export type UpdatePetTimezoneResponse =
  operations['petTimezone.update']['responses'][200]['content']['application/json'];
/** PUT /api/parent/pets/{pet}/quiet-hours (quiet hours per pet, David 2026-11-16). */
export type UpdatePetQuietHoursResponse =
  operations['petQuietHours.update']['responses'][200]['content']['application/json'];
/**
 * Body of PUT /api/parent/pets/{pet}/quiet-hours: own schedule (with optional `school_days`,
 * ISO weekdays 1..7 — SCHOOL_DAYS.md), or null = follow the family.
 */
export type UpdatePetQuietHoursRequest = components['schemas']['UpdatePetQuietHoursRequest'];
/** PUT /api/user/time-format (12 / 24 h, David 2026-11-16). */
export type UpdateTimeFormatResponse = operations['timeFormat.update']['responses'][200]['content']['application/json'];
/**
 * 422 body of PUT /api/parent/settings / PUT /api/parent/pets/{pet}/timezone when the family /
 * pet zone changed less than 24 h ago (FamilySettingsService / PetTimezoneService). Hand-typed:
 * Scramble doesn't infer this caught-exception body.
 */
export interface TimezoneChangeTooSoonBody {
  message: string;
  reason: 'timezone_change_too_soon';
  /** ISO 8601 in the current family zone. */
  next_allowed_at: string;
}

/** `GET /api/parent/certificates` 200 body (M2-01d). */
export type CertificatesResponse =
  operations['certificate.index']['responses'][200]['content']['application/json'];

/** `POST /api/parent/certificates/{id}/generate` body (M2-01d). */
export type GenerateCertificateBody = components['schemas']['GenerateCertificateRequest'];

/** `POST /api/register` 422 body: validation errors + `codes` {field: code}. */
export interface RegisterErrorBody extends ValidationErrorBody {
  codes?: Partial<Record<string, RegisterErrorCode>>;
}

/** `GET /api/child/wishes` 200 (M6-W01) — read through `readChildWishes`. */
export type ChildWishesResponse = operations['wish.childIndex']['responses'][200]['content']['application/json'];
/** `POST /api/child/wishes` 201. */
export type CreateWishResponse = operations['wish.store']['responses'][201]['content']['application/json'];
/** `POST /api/child/pet/treat` 200 — read through `readTreatResult`. */
export type GiveTreatResponse = operations['wish.treat']['responses'][200]['content']['application/json'];
/** `GET /api/parent/wishes` 200 — read through `readParentWishes`. */
export type ParentWishesResponse = operations['wish.parentIndex']['responses'][200]['content']['application/json'];
export type DeclineWishResponse = operations['wish.decline']['responses'][200]['content']['application/json'];
export type RedeemPetItemResponse = operations['wish.redeem']['responses'][200]['content']['application/json'];
/** M6-C06: `GET /api/parent/pets/{pet}/chapters` 200 — read through `readChapterSummary`. */
export type ChapterSummaryResponse = operations['chapter.show']['responses'][200]['content']['application/json'];
export type StartChapterResponse = operations['chapter.start']['responses'][200]['content']['application/json'];
/** M6-C08 »Vajina zgodba« — read through `modules/story/story.ts`. */
export type PetStoryResponse = operations['story.show']['responses'][200]['content']['application/json'];
export type ChildStoriesResponse = operations['story.child']['responses'][200]['content']['application/json'];
/** M6-C03: `GET /api/child/pet/chapter-wish` 200 — the child's card »new adventure« (never a price). */
export type ChildChapterWishResponse = operations['childChapterWish.show']['responses'][200]['content']['application/json'];
export type SendChapterWishResponse = operations['childChapterWish.send']['responses'][200]['content']['application/json'];
/** M6-N02: `GET /api/child/pet/situation` 200 — the open surprise situation or null. */
export type ChildSituationResponse = operations['childSituation.show']['responses'][200]['content']['application/json'];
export type AnswerSituationResponse = operations['childSituation.answer']['responses'][200]['content']['application/json'];
/** M6-N03: the holiday with a pet-sitter (parent card / child preparation). */
export type PetHolidayResponse = operations['parentHoliday.show']['responses'][200]['content']['application/json'];
export type ChildHolidayResponse = operations['childHoliday.show']['responses'][200]['content']['application/json'];
export type ChildVetCheckupResponse = operations['childVetCheckup.show']['responses'][200]['content']['application/json'];
export type CompleteVetCheckupResponse = operations['childVetCheckup.complete']['responses'][200]['content']['application/json'];

/** M5-08 H6: what brought the parent to the dashboard (`POST /api/parent/dashboard-opened`). */
export type DashboardOpenTrigger = NonNullable<components['schemas']['DashboardOpenedRequest']['trigger']>;

/** M5-08 H7: `POST /api/parent/phase2-interest` body (a withdrawal `{notify: false}` needs no price). */
export type Phase2InterestRequest = components['schemas']['Phase2InterestRequest'];

/** M5-08 H7: the fake door's price answer (D3 monthly). */
export type Phase2PriceChoice = NonNullable<Phase2InterestRequest['price_choice']>;

/** `POST /api/parent/phase2-interest` 200 body. */
export type Phase2InterestResponse =
  operations['parentValidation.phase2Submit']['responses'][200]['content']['application/json'];

/**
 * `GET /api/app-features` 200 body (public, M5-08 switch): `validation_signals_signup` = show
 * »Kje ste izvedeli za PetPrep?« at sign-up (true only in mode »Everyone«). Read through
 * `signupPickerVisible` — anything but `true` hides the picker.
 */
export type AppFeaturesResponse = operations['appFeatures.show']['responses'][200]['content']['application/json'];

/** `PATCH /api/parent/settings` 200 body. */
export type UpdateAcquisitionResponse = operations['parentSettings.patch']['responses'][200]['content']['application/json'];

/** `GET /api/parent/dashboard` 200 response (union: paired / no pet / no child). */
export type ParentDashboardResponse =
  operations['parentDashboard.dashboard']['responses'][200]['content']['application/json'];

/**
 * Child pet state (`ChildPetStateResource`): the body of `GET /api/child/pet` and the
 * `state` key of every child action response (M1-07).
 */
export type ChildPetState =
  operations['childPet.show']['responses'][200]['content']['application/json'];

/** `GET /api/child/pet/growth` and `/api/parent/pets/{pet}/growth` (same shape, M5-R04). */
export type PetGrowthResponse =
  operations['petGrowth.child']['responses'][200]['content']['application/json'];

/**
 * `POST /api/child/pet/{feed,water,clean}` 200 body (M1-07). Hand-declared: Scramble
 * types these responses as `unknown[] | string` (HANDOFF M1-07 debt 2). Refusals
 * (422 / 423) throw `ApiError` whose `data` also carries `state`.
 */
export interface ChildActionResponse {
  status: 'accepted' | 'unchanged';
  /** Feed only (M3-12): `emergency` = an emergency meal outside a window (not scored as on time). */
  feed_mode?: 'window' | 'emergency' | null;
  /**
   * Feed only (David 2026-10-20): the window ("HH:MM", family-local) an emergency meal also
   * counts for because it was given shortly before it; null / absent otherwise.
   */
  covers_window?: { start: string; end: string } | null;
  state: ChildPetState;
}

/** `POST /api/child/pet/steps` body (M1-04 / M1-07). */
export type SyncStepsRequest = components['schemas']['SyncStepsRequest'];
export type UpdateChildSettingsRequest = components['schemas']['UpdateChildSettingsRequest'];
export type UpdateChildSettingsResponse = { child_id: number; adapted_mode: boolean; media_display: 'video' | 'picture'; easy_gestures?: boolean; game_feedback?: boolean };
/** `PATCH /api/child/settings` body (M5-T11). */
export type UpdateChildDisplayRequest = components['schemas']['UpdateChildDisplayRequest'];
export type UpdateChildDisplayResponse = { media_display: 'video' | 'picture' };
export type LogParentWalkRequest = components['schemas']['LogParentWalkRequest'];
export interface ParentWalkEntry {
  id: number;
  entry_id: string;
  pet_id: number;
  child_id: number;
  local_date: string;
  minutes: number;
  steps: number;
  created_at: string | null;
}
export interface LogParentWalkResponse {
  status: 'accepted' | 'unchanged';
  entry: ParentWalkEntry;
  steps_today: number;
}

/** What the server did with a step sync — every one of them is a 200. */
export type StepSyncStatus = 'accepted' | 'capped' | 'rejected' | 'unchanged' | 'stale';

/** `POST /api/child/pet/steps` 200 body. */
export interface SyncStepsResponse {
  status: StepSyncStatus;
  accepted_steps: number;
  steps_today: number;
  energy_level: number;
  state: ChildPetState;
}

/** `POST /api/child/contract` body (M1-07b): SVG path data or base64 PNG. */
export type SignContractRequest = components['schemas']['SignContractRequest'];

/**
 * `POST /api/child/contract` 201 body. Declared here because the generated schema
 * types the success response as `string` (Scramble can't infer `actionResponse`).
 */
export interface SignContractResponse {
  status: 'accepted';
  state: ChildPetState;
}

/** Pet payload of `POST /api/child/pin-login` (`PairedPetResource`). */
export type PairedPet = components['schemas']['PairedPetResource'];

/** What a child PIN does (M2-02): first pairing, join a shared pet, or only sign in a new device. */
export type PinLoginMode = 'new_pet' | 'join_pet' | 'relogin';

/**
 * `POST /api/child/pin-login` 200 body. Declared here because the generated schema
 * types `joined_existing` / `family_id` as strings and unions the body with `string`.
 */
export interface PinLoginResponse {
  token: string;
  abilities: string[];
  /** Nickname only — a PIN-only child has no e-mail. */
  user: { id: number; name: string; role: UserRole };
  mode: PinLoginMode;
  joined_existing: boolean;
  family_id: number;
  pet: PairedPet;
  /** This child must sign the contract before acting (unborn pet or joined a shared pet). */
  awaiting_contract: boolean;
}

/**
 * Error body of `POST /api/child/pin-login` (422 / 429). Hand-typed: Scramble only
 * documents the validation shape (HANDOFF debt 5).
 */
export interface PinLoginErrorBody {
  message: string;
  reason?: 'invalid_pin' | 'pin_not_usable' | 'too_many_attempts' | 'app_update_required';
  retry_after?: number;
}

/** `POST /api/parent/children/{child}/device-session` body (M2-11). */
export type ChildDeviceSessionRequest = components['schemas']['ChildDeviceSessionRequest'];

/** `POST /api/parent/children` body / 201 response (M2-02). */
export type CreateChildRequest = components['schemas']['CreateChildRequest'];
export type CreateChildResponse =
  operations['childProfile.store']['responses'][201]['content']['application/json'];

/** Breed / origin / age at arrival of a new pet (M5-R01 contract, M5-R04 picker). */
/** Every breed the API knows (dogs + cats since M5-R06-01); the picker lists what `GET /api/breeds` returns. */
export type PetBreed = components['schemas']['BreedType'];
export type PetSpecies = components['schemas']['Species'];
export type PetOrigin = components['schemas']['PetOrigin'];
export type LifeStage = components['schemas']['LifeStage'];

/**
 * The parent's picker choice for a new pet. The server contract is **all or nothing**:
 * either the full set is sent or none of it (legacy pet).
 */
export interface NewPetProfile {
  /** M5-R06-02: dog | cat. The breed must belong to it (server 422 `breed_species_mismatch`). */
  species: PetSpecies;
  /** On the free plan: the species' free breed from the catalogue (mutt / domestic cat). */
  breed: PetBreed;
  origin: PetOrigin;
  age_stage: LifeStage;
  /**
   * M3-09: free plan or the 12-week challenge (starts with a purchase, M3-13). Free → the
   * species' free breed (the server refuses a paid one). Sent with the profile only.
   */
  plan: PetPlanType;
  /**
   * M5-R21: coat colour key of a paid breed (`colours[].key` of `GET /api/breeds`); omitted when
   * the breed offers none (free breed, older server) → the server samples it by weight.
   */
  colour?: string;
}

/** `POST /api/parent/generate-pin` body — always with `child_id` (the legacy call is deprecated). */
export interface GenerateChildPinRequest {
  child_id: number;
  /** Join this shared pet of the family; omit for a new pet (or a re-login). */
  pet_id?: number | null;
  /** New pet only (no `pet_id`): the full picker choice; ignored when joining a pet. */
  profile?: NewPetProfile | null;
}

/**
 * A UI feature this app build can show for a new pet (backend `ClientFeature`; the schema
 * types it as `string` because unknown values are dropped server-side, not refused).
 */
export type ClientFeature =
  | 'behaviour_events'
  | 'training'
  | 'species_cat'
  | 'dog_grooming'
  | 'socialisation'
  | 'care_tasks'
  | 'free_breed_challenge'
  | 'email_codes'
  | 'trial_v1';

/**
 * What a build declares: the behaviour events ("Pelji ven", luža, pregrizen copat — M5-R02,
 * PR #42), the training mini-game ("Šola" — M5-R03), dog brushing ("Počeši" — M5-R13), the puppy's weekly
 * "Nova izkušnja" (M5-R17) and — only once the cat HUD exists
 * (`CAT_UI_READY`, M5-R06-02 / T4) — cats (`species_cat`). A new pet gets a feature only
 * when BOTH the parent's generate-pin and the child's pin-login sent it — an older build on
 * either phone never gets something it can't show.
 */
export function clientFeatures(catUiReady: boolean = CAT_UI_READY): readonly ClientFeature[] {
  // M5-R13: this build brushes a dog ("Počeši" chip + the stroke mini-game) → `dog_grooming`.
  // M5-R17: it shows the puppy's weekly "Nova izkušnja" card → `socialisation`.
  // M5-R14 / R15 / R18 / R19 / R20: breed care mini-games, parent reminders, heat note → `care_tasks`.
  // M6-U02 (U4): the picker offers »mešanček + izziv« and the app can buy for such a pet → `free_breed_challenge`.
  // M2-10b: it can type the 6-digit e-mail code (confirmation card, forgotten password) → `email_codes`.
  // M6-T01 / T03 (TRIAL_SPEC): no free plan — every new pet is a puppy / kitten on the challenge with the family's 7-day trial → `trial_v1`.
  return catUiReady
    ? ['behaviour_events', 'training', 'species_cat', 'dog_grooming', 'socialisation', 'care_tasks', 'free_breed_challenge', 'email_codes', 'trial_v1']
    : ['behaviour_events', 'training', 'dog_grooming', 'socialisation', 'care_tasks', 'free_breed_challenge', 'email_codes', 'trial_v1'];
}

/** This build's features (see {@link clientFeatures}). */
export const CLIENT_FEATURES: readonly ClientFeature[] = clientFeatures();

/** M6-T03: this build offers the 7-day trial instead of the free plan (picker: challenge + puppy only). */
export const TRIAL_BUILD: boolean = CLIENT_FEATURES.includes('trial_v1');

/**
 * Header that carries {@link CLIENT_FEATURES} (comma separated) on every request
 * (backend `RecordClientFeatures`): an existing dog gets its breed care tasks only once
 * every caretaker child's app and a parent's app declare `care_tasks`.
 */
export const CLIENT_FEATURES_HEADER = 'X-PetPrep-Features';

/**
 * The JSON body of a generate-pin request: profile fields only for a new pet, always the
 * full set plus the plan (M3-09) and the species (M5-R06-02), together with `features`
 * (never with `pet_id`, never without the profile). The breed is sent as chosen — the
 * picker already put the species' free breed on the free plan (no hard-coded mutt).
 */
export function generatePinBody(
  body: GenerateChildPinRequest,
  features: readonly ClientFeature[] = CLIENT_FEATURES,
): Record<string, number | string | ClientFeature[]> {
  if (body.pet_id != null) return { child_id: body.child_id, pet_id: body.pet_id };
  if (body.profile) {
    const { species, breed, origin, age_stage, plan, colour } = body.profile;
    // M5-R21: `colour` only when chosen (an older server never offered one, so never gets one).
    return {
      child_id: body.child_id,
      species,
      breed,
      origin,
      age_stage,
      plan,
      ...(colour !== undefined ? { colour } : {}),
      features: [...features],
    };
  }
  return { child_id: body.child_id };
}

/** `GET /api/breeds/{breed}/facts` 200 body (M5-R09b »Ali si vedel?»). */
export type BreedFactsResponse = operations['breedFact.index']['responses'][200]['content']['application/json'];
/** One fact of a breed list (child: `audience=child`, `source_url: null`). */
export type BreedFact = BreedFactsResponse['facts'][number];
/** `POST /api/breed-facts/{fact}/read` 200 body. */
export type BreedFactReadResponse = operations['breedFact.read']['responses'][200]['content']['application/json'];
/** `GET /api/child/fact-of-the-day` 200 body. */
export type FactOfTheDayResponse = operations['breedFact.factOfTheDay']['responses'][200]['content']['application/json'];
/** `POST /api/child/fact-of-the-day/shown` 200 body (`recorded` | `already_shown`). */
export type FactShownResponse = operations['breedFact.shown']['responses'][200]['content']['application/json'];
/** `POST /api/child/fact-of-the-day/shown` 422 body — `refused` is an answer, not an error to show. */
export type FactShownRefusal = operations['breedFact.shown']['responses'][422]['content']['application/json'];

/** `GET /api/breeds` 200 body (M5-R06-01 picker catalogue) — read it through `readBreedCatalogue`. */
export type BreedCatalogueResponse =
  operations['breed.index']['responses'][200]['content']['application/json'];

/** Query string of `GET /api/breeds` (`features[]` repeated). */
export function breedCataloguePath(features: readonly ClientFeature[] = CLIENT_FEATURES, species?: PetSpecies): string {
  const params = [
    ...(species ? [`species=${encodeURIComponent(species)}`] : []),
    ...features.map((f) => `features[]=${encodeURIComponent(f)}`),
  ];
  return params.length > 0 ? `/api/breeds?${params.join('&')}` : '/api/breeds';
}

/** `POST /api/parent/generate-pin` 200 body for a request with `child_id`. */
export type ChildPinResponse = Extract<
  operations['pairing.generatePin']['responses'][200]['content']['application/json'],
  { child_id: number }
>;

/** `POST /api/parent/children/{child}/new-pet` 201 body (M2-07, new pet after game over). */
export type StartNewPetResponse = operations['petRestart.store']['responses'][201]['content']['application/json'];

/** `DELETE /api/parent/children/{child}/tokens` 200 body. */
export type RevokeChildTokensResponse =
  operations['childProfile.revokeTokens']['responses'][200]['content']['application/json'];

/**
 * Body of both irreversible deletions (M2-08): the parent's current password and an
 * explicit `confirm: true`. The app additionally makes the parent type the confirmation
 * word of the app language ("IZBRIŠI" / "DELETE") and sends it as `confirm_word`.
 */
export type ConfirmDeletionRequest = components['schemas']['ConfirmDeletionRequest'];

/**
 * `POST /api/parent/account/delete` 200 body (M2-08). Hand-typed: Scramble infers the
 * spread array loosely. `scope: family` = the last parent took the whole family with
 * them; `parent` = only this account, the family stays with the other parent.
 */
export interface DeleteAccountResponse {
  status: 'deleted';
  scope: 'family' | 'parent';
  family_deleted: boolean;
  parents_deleted: number;
  children_deleted: number;
  pets_deleted: number;
}

/** `DELETE /api/parent/children/{child}` 200 body (M2-08). */
export interface DeleteChildResponse {
  status: 'deleted';
  child_id: number;
  /** Pets only this child cared for (deleted with all their data). */
  pets_deleted: number;
  /** Shared pets that stay with the other caretakers. */
  pets_kept: number;
}

/**
 * M2-10c: a parent WITHOUT a password confirms a deletion with a fresh ID token (≤ 10 min)
 * of a provider linked to the account instead of the password (`ConfirmDeletionRequest`).
 */
export interface ProviderReauth {
  provider: 'google' | 'apple';
  id_token: string;
  /** Apple: the RAW nonce of that sign-in. */
  nonce?: string;
  /**
   * Apple: the one-time authorization code of that sign-in (reserved on the server for
   * revoking Apple tokens on account deletion). Secret-ish — never log it.
   */
  authorization_code?: string;
}

/** What proves the parent's identity for a deletion: the password, or a provider re-sign-in. */
export type DeletionProof = string | ProviderReauth;

/** Machine-readable `reason` of a refused deletion / export (M2-08, M2-10c). */
export type AccountDeletionReason =
  | 'invalid_password'
  | 'superadmin_protected'
  | 'child_not_found'
  | 'export_too_large'
  | 'reauth_required'
  | 'provider_disabled'
  | 'provider_unavailable';

/**
 * `GET /api/parent/account/export` 200 body (M2-08, GDPR art. 15 / 20) — the family's
 * data as one JSON document. The app never reads into it; it only hands it to the share
 * sheet, so only the envelope is typed.
 */
export interface FamilyExport {
  format: 'petprep.family-export';
  version: number;
  generated_at: string;
  [key: string]: unknown;
}

/** `POST /api/parent/hard-stop` 200 body (toggle for one pet of the family). */
export type HardStopResponse =
  operations['parentDashboard.toggleHardStop']['responses'][200]['content']['application/json'];

/** `POST /api/parent/invite-parent` 201 body: single-use 8-char code, valid 24 h. */
export type InviteParentResponse =
  operations['family.invite']['responses'][201]['content']['application/json'];

/**
 * `POST /api/parent/join-family` 200 body. Hand-typed: Scramble types `parents` as a
 * string and unions the body with `string`. Errors: 422 `invalid_code` / `code_expired`
 * / `code_used`, 409 `already_member` / `family_not_empty`, 429 `too_many_attempts`.
 */
export interface JoinFamilyResponse {
  message: string;
  family: {
    id: number;
    timezone: string;
    parents: { id: number; name: string }[];
    children_count: number;
    pets_count: number;
  };
}

/**
 * `GET /api/parent/activities?pet_id=&page=` 200 body. Items are read through
 * `readTimeline` (the schema types ids as strings); `meta` drives pagination.
 */
export interface PetActivitiesResponse {
  data: unknown[];
  meta: { current_page: number; last_page: number; total: number };
}

/**
 * Plan of one pet (M3-09 / M3-11, PAYMENTS_SPEC §2). Local types — **schema regen
 * pending**: the backend (`feat/M3-11-challenge-trial`) is built in parallel; replace with
 * `components['schemas'][…]` after `npm run generate-api-types`. Read every payload
 * through `readPetPlan` / `readBilling`, never directly.
 * - `free` — the mutt sandbox, free forever (no 12-week programme).
 * - `challenge` — the 12-week challenge, which starts with a purchase (M3-13, no free trial):
 *   `payment_required` (unborn: buy first; born: lock) → `paid`. `trial` only for a dog that
 *   still runs a pre-M3-13 7-day trial, or while the server's kill switch is off.
 */
export type PetPlanType = 'free' | 'challenge';
export type ChallengeStatus = 'trial' | 'payment_required' | 'paid';

/** `plan` on the child state, the parent dashboard pet and `pet.updated` (cleaned shape; raw types in schema.ts, read through the readers). */
export interface PetPlan {
  type: PetPlanType;
  status: ChallengeStatus | null;
  trial_ends_at: string | null;
  paid_at: string | null;
  /**
   * M5-F02: the plan a parent sees — `free` also for a mutt whose challenge nobody bought
   * (grandfathered by the M3-11 backfill / admin unlock), so a mutt is never "Plačano".
   * Display only: `type` / `status` stay the real plan (12-week programme, history).
   * Missing (older server) = `type`.
   */
  display_type?: PetPlanType;
  /**
   * M6-U01: when a purchase upgraded this free pet to the challenge — its 12 weeks, score and
   * certificate count from here; days before are »pred izzivom«. Null / missing for every other
   * pet (and from an older server).
   */
  challenge_started_at?: string | null;
  /**
   * M6-U03: present (true) only when the parent chose at the upgrade to keep the Care Score —
   * the score counts from the child's own start and no day is »pred izzivom«.
   */
  challenge_score_kept?: boolean;
  /**
   * M6-T03: present (true) only when the family's 7-day trial of this pet is over and it waits
   * for the purchase (TRIAL_SPEC §8) — the parent sees the end-of-trial card.
   */
  trial_ended?: boolean;
}

/** M6-U01: why a free pet can't be upgraded to the challenge (server `upgrade.reason`). */
export type PetUpgradeBlock = 'legacy_profile' | 'pet_not_born' | 'game_over' | 'pet_not_active' | 'free_plan';

/**
 * M6-U01: can this FREE pet be upgraded to the 12-week challenge (parent dashboard pet /
 * billing pet)? Null for a challenge pet and from an older server (= no upgrade offered).
 */
export interface PetUpgrade {
  available: boolean;
  reason: PetUpgradeBlock | null;
}

/** One pet of `GET /api/parent/billing` (cleaned shape; raw types in schema.ts, read through the readers). */
export interface BillingPet {
  pet_id: number;
  plan: PetPlanType;
  status: ChallengeStatus | null;
  trial_ends_at: string | null;
  paid_at: string | null;
  /** Deprecated (M3-13): true only for a dog whose pre-M3-13 trial ran; null for a free pet. Not shown. */
  trial_available: boolean | null;
  /** P5: deleting this pet loses a purchased, unfinished challenge. */
  deletion_loses_purchase: boolean;
  /** M6-U01: the purchase that upgraded a free pet (its 12 weeks start here); null otherwise. */
  challenge_started_at: string | null;
  /** M6-U01: free pets only — can it be upgraded (reason when not); null for a challenge pet / older server. */
  upgrade: PetUpgrade | null;
}

/** `GET /api/parent/billing` 200 body (cleaned shape; raw types in schema.ts, read through the readers). */
export interface BillingResponse {
  /** Purchased challenges not yet assigned to a pet. */
  credits_available: number;
  pets: BillingPet[];
}

/**
 * `POST /api/parent/pets/{pet}/challenge/activate` 200 body (cleaned shape; raw types in schema.ts, read through the readers).
 * 409 `{ reason: 'no_credit' }`, 422 (free plan / already paid).
 */
export interface ActivateChallengeResponse {
  pet_id: number;
  plan: PetPlan;
}

/** Response from POST /api/broadcasting/auth (Pusher protocol signature). */
export interface BroadcastAuthResponse {
  auth: string;
  channel_data?: string;
}

/** Exact backend message when the parent has no child profile yet. */
export const NO_CHILD_PAIRED_MESSAGE = 'No child profile paired yet.';

export const TOKEN_KEY = 'petprep_auth_token';

/**
 * Keychain access for session secrets (the auth token, stored child sessions): readable
 * after the first unlock since boot, also while the phone is locked. iOS launches the app
 * in the background (step sync, pushes) while the phone is locked; with the default
 * `WHEN_UNLOCKED` the token read failed there and the boot treated it as signed out — the
 * child landed on the login screen every few days (fix 2026-10-17).
 */
export const SESSION_SECURE_STORE_OPTIONS: SecureStore.SecureStoreOptions = {
  keychainAccessible: SecureStore.AFTER_FIRST_UNLOCK,
};

/**
 * Save the Sanctum auth token to secure storage. A new item gets {@link SESSION_SECURE_STORE_OPTIONS};
 * iOS keeps the access class of an existing item (only the value changes) — items from
 * older builds are moved once by `migrateSessionKeychain` at the next app start.
 */
export async function saveAuthToken(token: string): Promise<void> {
  await SecureStore.setItemAsync(TOKEN_KEY, token, SESSION_SECURE_STORE_OPTIONS);
}

/** Retrieve the saved auth token. Returns null if not set; throws when the Keychain is unavailable. */
export async function getAuthToken(): Promise<string | null> {
  return await SecureStore.getItemAsync(TOKEN_KEY);
}

/** Delete the auth token (logout). */
export async function clearAuthToken(): Promise<void> {
  await SecureStore.deleteItemAsync(TOKEN_KEY);
}

/** Check if a token exists in secure storage. */
export async function hasAuthToken(): Promise<boolean> {
  const token = await getAuthToken();
  return token !== null;
}

type UnauthorizedHandler = () => void;
let unauthorizedHandler: UnauthorizedHandler | null = null;

/**
 * Register what happens when an authenticated request comes back 401
 * (token revoked or expired). The session module uses it to log out locally.
 * Pass null to unregister.
 */
export function setUnauthorizedHandler(handler: UnauthorizedHandler | null): void {
  unauthorizedHandler = handler;
}

/** Parse a JSON body without throwing on empty / non-JSON responses (e.g. proxy errors). */
async function readJson(response: Response): Promise<unknown> {
  try {
    return await response.json();
  } catch {
    return null;
  }
}

function messageFrom(data: unknown): string | null {
  if (typeof data === 'object' && data !== null && 'message' in data) {
    const { message } = data as { message: unknown };
    if (typeof message === 'string' && message.length > 0) return message;
  }
  return null;
}

/** `Retry-After` header (seconds) — Laravel's throttle (429) and maintenance mode (`down --retry`, 503). */
function retryAfterFrom(response: Response): number | null {
  const raw = response.headers?.get?.('Retry-After');
  if (!raw) return null;
  const seconds = Number(raw);
  return Number.isFinite(seconds) && seconds >= 0 ? Math.ceil(seconds) : null;
}

/**
 * Deletion body (M2-08). `confirm_word` (M1-18) is `deleteConfirmWord()` — the canonical
 * confirmation word of the app language ("IZBRIŠI" / "DELETE"), sent once the parent's
 * input matched it; the server accepts the word of any supported language.
 */
function confirmBody(proof: DeletionProof, confirmWord?: string, acknowledgePaidChallenge = false): Record<string, unknown> {
  // M2-10c: a parent without a password sends `{provider, id_token, nonce?}` instead.
  const identity: ConfirmDeletionRequest =
    typeof proof === 'string'
      ? { password: proof, confirm: true }
      : {
          provider: proof.provider,
          id_token: proof.id_token,
          ...(proof.nonce ? { nonce: proof.nonce } : {}),
          ...(proof.provider === 'apple' && proof.authorization_code ? { authorization_code: proof.authorization_code } : {}),
          confirm: true,
        };
  return {
    ...identity,
    ...(confirmWord ? { confirm_word: confirmWord } : {}),
    // M3-11 P5: the parent confirmed that a purchased, unfinished challenge is lost.
    ...(acknowledgePaidChallenge ? { acknowledge_paid_challenge: true } : {}),
  };
}

interface RequestOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';
  body?: Record<string, unknown>;
  signal?: AbortSignal;
  /** Send no Bearer token (public endpoints such as the child PIN login). */
  anonymous?: boolean;
  /**
   * M2-11: send THIS token instead of the stored one (a token that is not the active
   * session). A 401 for it never triggers the unauthorized handler.
   */
  token?: string;
  /**
   * Boot-hang fix 2026-10-19: give up after this long (token read + fetch + body) with a
   * `TimeoutError`, aborting the fetch. expo/fetch sets no request timeout on iOS, so a
   * request whose connection never opens otherwise waits indefinitely.
   */
  timeoutMs?: number;
  /**
   * M5-05: a 401 never calls the unauthorized handler (error reports must never sign the
   * user out — the server ignores a bad token there anyway).
   */
  ignoreUnauthorized?: boolean;
  /**
   * M5-05 (QA #375 m2): this request's answer (or network failure) never feeds the
   * "Updating PetPrep" outage banner — background error reports must not raise or
   * clear it.
   */
  silentStatus?: boolean;
  /** Extra request headers (M6-W02: `Idempotency-Key` of a wish redeem). */
  headers?: Record<string, string>;
}

/** M5-05 (QA #375 B1): remember the server's error-report switch; never throws. */
function noteErrorReportSwitch(user: UserResponse): UserResponse {
  try {
    setReportingAllowed(user.app_error_reports === true);
  } catch {
    // never break the session restore
  }
  return user;
}

/** Type-safe wrapper around fetch with auth header and JSON handling. */
async function apiRequest<T>(path: string, options: RequestOptions = {}): Promise<T> {
  const { timeoutMs } = options;
  if (timeoutMs === undefined) return sendRequest<T>(path, options);
  const controller = new AbortController();
  const outer = options.signal;
  const forward = () => controller.abort();
  if (outer?.aborted) controller.abort();
  else outer?.addEventListener('abort', forward);
  try {
    return await withTimeout(
      sendRequest<T>(path, { ...options, signal: controller.signal }),
      timeoutMs,
      () => controller.abort(),
      `${options.method ?? 'GET'} ${path}`,
    );
  } finally {
    outer?.removeEventListener('abort', forward);
  }
}

async function sendRequest<T>(path: string, options: RequestOptions): Promise<T> {
  const token = options.anonymous ? null : options.token !== undefined ? options.token : await getAuthToken();
  const headers: Record<string, string> = {
    'Content-Type': 'application/json',
    Accept: 'application/json',
    // App language (M1-18): server texts; stored per device on push registration.
    'Accept-Language': currentLanguageTag(),
    // M5-R14 – R20 follow-up: what this build can show, on every request — the server
    // switches breed care tasks on for an existing dog only once its apps declare them.
    [CLIENT_FEATURES_HEADER]: CLIENT_FEATURES.join(','),
    ...options.headers,
  };

  if (token) {
    headers['Authorization'] = `Bearer ${token}`;
  }

  let response: Response;
  try {
    response = await fetch(`${ENV.API_BASE_URL}${path}`, {
      method: options.method ?? 'GET',
      headers,
      body: options.body ? JSON.stringify(options.body) : undefined,
      signal: options.signal,
    });
  } catch (error) {
    // M5-F13: connection refused / reset while the server restarts (or no network).
    if (isNetworkFailure(error) && !options.silentStatus) useServerStatusStore.getState().noteOutageFailure('network', null);
    throw error;
  }

  const data = await readJson(response);
  if (!options.silentStatus) reportServerAnswer(response, data);

  if (!response.ok) {
    // QA m2 (2026-10-19): a 401 that arrives after this request was aborted (its timeout ran
    // out, the caller gave up) is never acted on — the caller already moved on.
    if (response.status === 401 && token && unauthorizedHandler && !options.signal?.aborted && !options.ignoreUnauthorized) {
      // Only if the rejected token is still the session's token: a late 401 for an
      // old token (e.g. after logout + a new login) must not log the new user out.
      const current = await getAuthToken().catch(() => null);
      if (current === token && !options.signal?.aborted) unauthorizedHandler();
    }
    throw new ApiError(
      messageFrom(data) ?? 'An error occurred',
      response.status,
      data,
      retryAfterFrom(response),
    );
  }

  return data as T;
}

/**
 * M5-F13: tell the "Updating PetPrep" banner what the server said. A maintenance 503 /
 * gateway 502 / 504 counts as an outage; any other answer (also a 401 / 422 / 500) means
 * the server is up again.
 */
function reportServerAnswer(response: Response, data: unknown): void {
  const store = useServerStatusStore.getState();
  const cause = outageCauseForResponse(response.status, data);
  if (cause === null) {
    store.noteServerAnswered();
    return;
  }
  const seconds = retryAfterFrom(response);
  store.noteOutageFailure(cause, outageRetryAfterMs({ retryAfterSeconds: seconds }));
}

/**
 * M5-F13: is the API answering again? `GET /up` (Laravel's health route: no auth, no
 * throttle, 503 while in maintenance). Reports to the banner like every request; never throws.
 */
export async function probeServer(signal?: AbortSignal): Promise<boolean> {
  try {
    const response = await fetch(`${ENV.API_BASE_URL}/up`, { method: 'GET', headers: { Accept: 'application/json' }, signal });
    reportServerAnswer(response, null);
    return outageCauseForResponse(response.status, null) === null;
  } catch (error) {
    if (isNetworkFailure(error)) useServerStatusStore.getState().noteOutageFailure('network', null);
    return false;
  }
}

/** API error with status code and response body. */
export class ApiError extends Error {
  constructor(
    message: string,
    public readonly status: number,
    public readonly data?: unknown,
    /** Seconds until the request may be retried (`Retry-After`: 429 throttle, 503 maintenance). */
    public readonly retryAfterSeconds: number | null = null,
  ) {
    super(message);
    this.name = 'ApiError';
  }
}

// ──────────────────────────────────────────────────────────────
//  API endpoint functions
// ──────────────────────────────────────────────────────────────

export const api = {
  /** POST /api/login — Login with email + password, returns Sanctum token. */
  login: (email: string, password: string, deviceName: string = 'mobile-app') =>
    apiRequest<LoginResponse>('/api/login', {
      method: 'POST',
      body: { email, password, device_name: deviceName },
      // Public endpoint: never send the active session's token. M2-11 QA B1: over a shared
      // child session a wrong password (401) must not look like a rejected session token.
      anonymous: true,
    }),

  /**
   * POST /api/register (M2-10a, public) — parent sign-up with e-mail + password; creates
   * the parent's family (timezone from the device) and returns a parent token.
   */
  register: (body: RegisterParentRequest) =>
    apiRequest<RegisterResponse>('/api/register', {
      method: 'POST',
      body: { ...body },
      anonymous: true,
    }),

  /**
   * POST /api/auth/social (M2-10c, public) — parent sign-in / sign-up with the ID token of
   * the native Google / Apple SDK. Errors `{message, code}` (`SocialSignInErrorCode`);
   * 422 `terms_required` = no account yet: retry with the same token + `terms_accepted`.
   */
  socialSignIn: (body: SocialSignInRequest) =>
    apiRequest<SocialSignInResponse>('/api/auth/social', {
      method: 'POST',
      body: { ...body },
      anonymous: true,
    }),

  /**
   * POST /api/devices (M3-02, parent or child) — register / refresh this install for
   * escalation pushes. Upsert on the server: the token moves to the signed-in account.
   */
  registerDevice: (body: RegisterDeviceRequest) =>
    apiRequest<RegisterDeviceResponse>('/api/devices', {
      method: 'POST',
      body: {
        expo_push_token: body.expo_push_token,
        platform: body.platform,
        app_version: body.app_version ?? null,
        ...(body.locale !== undefined ? { locale: body.locale } : {}),
        // David 2026-11-16: the phone's own 12 h setting (what `auto` means for this install's pushes).
        ...(body.hour12 !== undefined ? { hour12: body.hour12 } : {}),
      },
    }),

  /**
   * POST /api/devices/unregister (M3-02, PR #35) — stop pushes to this install
   * (logout). 204, idempotent. The token travels in the body, never in the URL.
   */
  unregisterDevice: (expoPushToken: string, signal?: AbortSignal) =>
    apiRequest<null>('/api/devices/unregister', {
      method: 'POST',
      body: { expo_push_token: expoPushToken } satisfies components['schemas']['UnregisterDeviceRequest'],
      signal,
    }),

  /**
   * M2-11: revoke a token that is NOT the active session (the parent's when »Igraj kot«
   * starts, a stored shared child session). A 401 never triggers the unauthorized handler.
   */
  logoutToken: (token: string, signal?: AbortSignal) =>
    apiRequest<{ message: string }>('/api/logout', { method: 'POST', signal, token }),

  /**
   * POST /api/parent/children/{child}/device-session (M2-11, parent token) — open this
   * child's profile on the parent's phone without a PIN. 200 = the pin-login body
   * (`mode: relogin`); one shared session per parent and child (a new call replaces the
   * previous token). 404 `child_not_found`, 409 `no_pet`, 422 `app_update_required`, 429.
   */
  childDeviceSession: (childId: number, deviceName: string) =>
    apiRequest<PinLoginResponse>(`/api/parent/children/${childId}/device-session`, {
      method: 'POST',
      body: { device_name: deviceName, features: [...CLIENT_FEATURES] } satisfies ChildDeviceSessionRequest,
    }),

  /** M2-11: `GET /api/user` for a stored shared child session's token (checked before reuse). */
  getUserWithToken: (token: string) => apiRequest<UserResponse>('/api/user', { token }).then(noteErrorReportSwitch),

  /** POST /api/logout — Revoke the current token. Pass a signal to abort (offline logout). */
  logout: (signal?: AbortSignal) =>
    apiRequest<{ message: string }>('/api/logout', { method: 'POST', signal }),

  /**
   * POST /api/password/forgot (M2-10b, public) — e-mails a 6-digit code when the address has a
   * parent account with a password. Always 202 `{status: 'requested'}` (no enumeration);
   * 422 `codes.email = email_invalid`; 429 per IP.
   */
  forgotPassword: (email: string) =>
    apiRequest<{ status: 'requested' }>('/api/password/forgot', {
      method: 'POST',
      body: { email },
      anonymous: true,
    }),

  /**
   * POST /api/password/reset (M2-10b, public) — code + new password. 200 → every session of the
   * account is signed out; sign in with the new password. 422 `codes`: `code_invalid`,
   * `password_weak`, `password_mismatch`, `email_invalid`.
   */
  resetPassword: (body: ResetPasswordBody) =>
    apiRequest<{ status: 'password_reset' }>('/api/password/reset', {
      method: 'POST',
      body: { ...body },
      anonymous: true,
    }),

  /** POST /api/parent/email/verification (M2-10b) — (re)send the e-mail confirmation code. */
  sendEmailVerification: () =>
    apiRequest<EmailVerificationSendResponse>('/api/parent/email/verification', { method: 'POST' }),

  /** POST /api/parent/email/verify (M2-10b) — 200 `{email_verified: true}`; 422 `code_invalid` / `code_expired`. */
  verifyEmail: (code: string) =>
    apiRequest<{ email_verified: boolean }>('/api/parent/email/verify', {
      method: 'POST',
      body: { code },
    }),

  /**
   * POST /api/child/pin-login (M2-02, public) — the child's only way in: PIN from the
   * parent → child token. 422 `invalid_pin` / `pin_not_usable`, 429 with Retry-After.
   * Always declares this build's `features` (M5-R02: the child's device must show them too).
   * M5-R06-01: 422 `app_update_required` — the pet is a cat and this build can't show one
   * (no `species_cat`, see `CAT_UI_READY`); the PIN stays usable.
   */
  pinLogin: (pin: string, deviceName: string) =>
    apiRequest<PinLoginResponse>('/api/child/pin-login', {
      method: 'POST',
      body: { pin, device_name: deviceName, features: [...CLIENT_FEATURES] },
      anonymous: true,
    }),

  /** POST /api/parent/children (M2-02) — child profile: nickname + optional birth year, no e-mail. */
  createChild: (body: CreateChildRequest) =>
    apiRequest<CreateChildResponse>('/api/parent/children', {
      method: 'POST',
      body: { display_name: body.display_name, birth_year: body.birth_year ?? null },
    }),

  /**
   * POST /api/parent/generate-pin — one-time 6-digit PIN for a child profile (15 min).
   * `mode` new_pet | join_pet (with `pet_id`) | relogin (already paired child, new device).
   * A new pet carries the full `{breed, origin, age_stage}` (M5-R04); 422 `breed_locked`
   * for a premium breed.
   */
  generatePin: (body: GenerateChildPinRequest) =>
    apiRequest<ChildPinResponse>('/api/parent/generate-pin', {
      method: 'POST',
      body: generatePinBody(body),
    }),

  /**
   * POST /api/parent/children/{child}/new-pet (M2-07) — after game over: the child's new pet
   * (same picker body as generate-pin, without `child_id`) or `pet_id` to join an active pet.
   * No PIN: the child signs the new contract in the app they are signed in to.
   */
  startNewPet: (body: GenerateChildPinRequest) => {
    const { child_id: childId, ...rest } = generatePinBody(body);
    return apiRequest<StartNewPetResponse>(`/api/parent/children/${String(childId)}/new-pet`, {
      method: 'POST',
      body: rest,
    });
  },

  /**
   * GET /api/breeds (M5-R06-01, parent token) — the picker catalogue: available species and
   * their breeds (free first, then paid by `sort_order`). Cats only appear while the server
   * switch is on AND this build declares `species_cat` (`CAT_UI_READY`).
   */
  getBreedCatalogue: (features: readonly ClientFeature[] = CLIENT_FEATURES, signal?: AbortSignal) =>
    apiRequest<BreedCatalogueResponse>(breedCataloguePath(features), { signal }),

  /**
   * GET /api/breeds/{breed}/facts (M5-R09b, parent or child) — approved facts of a breed of the
   * caller's pets, localized (Accept-Language). Mutt / domestic cat → 200 with `facts: []`;
   * another breed → 404 `breed_not_found`.
   */
  getBreedFacts: (breed: string, signal?: AbortSignal) =>
    apiRequest<BreedFactsResponse>(`/api/breeds/${encodeURIComponent(breed)}/facts`, { signal }),

  /** POST /api/breed-facts/{fact}/read (M5-R09b) — idempotent; 404 `fact_not_found`. */
  markBreedFactRead: (factId: number) =>
    apiRequest<BreedFactReadResponse>(`/api/breed-facts/${factId}/read`, { method: 'POST' }),

  /** GET /api/child/fact-of-the-day (M5-R09b, child) — next unread fact + `may_auto_show`. */
  getFactOfTheDay: (signal?: AbortSignal) => apiRequest<FactOfTheDayResponse>('/api/child/fact-of-the-day', { signal }),

  /**
   * POST /api/child/fact-of-the-day/shown (M5-R09b, child) — record an automatic sheet.
   * 422 `{status: refused, reason, state}` when not allowed now (thrown as ApiError; read it
   * with `readShownRefusal`).
   */
  recordFactShown: () => apiRequest<FactShownResponse>('/api/child/fact-of-the-day/shown', { method: 'POST' }),

  /**
   * PATCH /api/child/settings (M5-T11) — the child's own »Prikaz: Video / Slika«.
   * 200 `{media_display}`; 422 for an unknown value.
   */
  updateChildDisplay: (body: UpdateChildDisplayRequest) =>
    apiRequest<UpdateChildDisplayResponse>('/api/child/settings', { method: 'PATCH', body }),

  /**
   * PATCH /api/parent/children/{child}/settings (M5-T12) — »Prilagojen način«: the child's walk
   * counts wheelchair pushes instead of steps. Only the boolean is sent — never a reason.
   * Also `media_display` (M5-T11), `easy_gestures` (M5-T17 »Lažje kretnje«) and `game_feedback`
   * (GAMES_SPEC §7.6 »Zvoki in vibracija v igrah«).
   */
  updateChildSettings: (childId: number, body: UpdateChildSettingsRequest) =>
    apiRequest<UpdateChildSettingsResponse>(`/api/parent/children/${childId}/settings`, { method: 'PATCH', body }),

  /**
   * POST /api/parent/children/{child}/walks (M5-T12) — the parent logs walk minutes for a child
   * in adapted mode (today / yesterday, 1–240 min; `entry_id` makes a retry harmless).
   * 422 `adapted_mode_off` / `date_not_allowed`, 423 locked, 404 `child_not_found` / `no_pet`.
   */
  logParentWalk: (childId: number, body: LogParentWalkRequest) =>
    apiRequest<LogParentWalkResponse>(`/api/parent/children/${childId}/walks`, { method: 'POST', body }),

  /** DELETE /api/parent/children/{child}/tokens — sign the child out on every device. */
  revokeChildTokens: (childId: number) =>
    apiRequest<RevokeChildTokensResponse>(`/api/parent/children/${childId}/tokens`, { method: 'DELETE' }),

  /**
   * DELETE /api/parent/children/{child} (M2-08) — delete a child profile, irreversibly.
   * A pet only this child cared for goes with it; a shared pet stays. 404
   * `child_not_found`, 422 `invalid_password` / `reauth_required` (M2-10c), 429 (5 per 15 min).
   * `proof` = the password, or a fresh provider sign-in for a parent without one.
   */
  deleteChild: (childId: number, proof: DeletionProof, confirmWord?: string, acknowledgePaidChallenge = false) =>
    apiRequest<DeleteChildResponse>(`/api/parent/children/${childId}`, {
      method: 'DELETE',
      body: confirmBody(proof, confirmWord, acknowledgePaidChallenge),
    }),

  /**
   * POST /api/parent/account/delete (M2-08) — delete the parent's own account; the last
   * parent deletes the whole family. Every token is revoked → the app must log out
   * locally afterwards. 422 `invalid_password` / `reauth_required` (M2-10c), 403
   * `superadmin_protected`, 429. `proof` as in `deleteChild`.
   */
  deleteAccount: (proof: DeletionProof, confirmWord?: string, acknowledgePaidChallenge = false) =>
    apiRequest<DeleteAccountResponse>('/api/parent/account/delete', {
      method: 'POST',
      body: confirmBody(proof, confirmWord, acknowledgePaidChallenge),
    }),

  /** GET /api/parent/account/export (M2-08) — the family's data as JSON. 413 too large, 429 (3/h). */
  exportFamilyData: () => apiRequest<FamilyExport>('/api/parent/account/export'),

  /**
   * POST /api/broadcasting/auth — sign a private channel subscription for
   * Reverb (M1-08). Called by the pusher-js authorizer (`modules/realtime`).
   * 403 = not this user's pet.
   */
  authorizeChannel: (socketId: string, channelName: string) =>
    apiRequest<BroadcastAuthResponse>('/api/broadcasting/auth', {
      method: 'POST',
      body: { socket_id: socketId, channel_name: channelName },
    }),

  /**
   * GET /api/user — the authenticated user (flat object) with the active pet. The launch
   * restore passes `timeoutMs` (it must never wait forever, fix 2026-10-19).
   */
  getUser: (options: { timeoutMs?: number } = {}) => apiRequest<UserResponse>('/api/user', options).then(noteErrorReportSwitch),

  /**
   * POST /api/app-errors (M5-05) — one crash / render-error report, 204. With the stored
   * token when there is one (the server reads only the role from it), anonymous otherwise;
   * a 401 never signs the user out. Only `modules/errorReporting` calls it.
   */
  reportAppError: (body: AppErrorReportBody, options: { token: string | null; timeoutMs: number }) =>
    apiRequest<null>('/api/app-errors', {
      method: 'POST',
      body: { ...body },
      ...(options.token ? { token: options.token } : { anonymous: true }),
      timeoutMs: options.timeoutMs,
      ignoreUnauthorized: true,
      silentStatus: true,
    }),

  /** GET /api/child/pet — the child's full pet state (read-only, also while locked / unborn). */
  getChildPet: () => apiRequest<ChildPetState>('/api/child/pet'),

  /** GET /api/child/pet/growth (M5-R04) — the pet's pictures per life stage, oldest first; 404 `no_pet` before pairing. */
  getChildPetGrowth: () => apiRequest<PetGrowthResponse>('/api/child/pet/growth'),

  /**
   * POST /api/child/pet/feed — hunger → 100 % inside a feed window, once per window, or an
   * emergency meal outside a window while hunger shows ≤ 20 % (M3-12, `feed_mode`).
   * 422 `outside_feed_window` / `already_fed_this_window` / `needs_cleaning`, 423 locked.
   */
  feedPet: () => apiRequest<ChildActionResponse>('/api/child/pet/feed', { method: 'POST' }),

  /** POST /api/child/pet/water — thirst → 100 %. 422 `water_daily_limit` / `water_too_soon` / `needs_cleaning`, 423 locked. */
  waterPet: () => apiRequest<ChildActionResponse>('/api/child/pet/water', { method: 'POST' }),

  /** POST /api/child/pet/clean — hygiene → 100 % (`unchanged` when already clean), 423 locked. */
  cleanPet: () => apiRequest<ChildActionResponse>('/api/child/pet/clean', { method: 'POST' }),

  /**
   * POST /api/child/pet/take-out — "Pelji ven" (M5-R02): the puppy's bladder clock restarts.
   * `unchanged` for a repeat within 60 s, 422 `take_out_not_needed` (not a puppy / legacy), 423 locked.
   * An accident that is already due is recorded first; the answer always carries `state`.
   */
  takeOutPet: () => apiRequest<ChildActionResponse>('/api/child/pet/take-out', { method: 'POST' }),

  /** POST /api/child/pet/resolve-chewing — "Pospravi in daj igračo" (M5-R02); `unchanged` when nothing is chewed. */
  resolveChewing: () => apiRequest<ChildActionResponse>('/api/child/pet/resolve-chewing', { method: 'POST' }),

  /**
   * POST /api/child/pet/socialisation {experience} — the puppy's weekly "new experience"
   * (M5-R17). 422 `socialisation_not_available` / `socialisation_week_done` /
   * `socialisation_quiet_hours` (+ `next_allowed_at`, `state`); 423 while locked.
   */
  socialisePet: (experience: components['schemas']['SocialiseRequest']['experience']) =>
    apiRequest<ChildActionResponse>('/api/child/pet/socialisation', {
      method: 'POST',
      body: { experience } satisfies components['schemas']['SocialiseRequest'],
    }),

  /**
   * POST /api/child/pet/training/start {command} (M5-R03) — the server's schedule for one
   * 50 s session. 200 untyped in `schema.ts` → read with `readStartResponse`. 422
   * `training_not_available` / `training_session_active` / `training_daily_budget_used` / `training_day_ending` (the session + TTL would cross the family midnight)
   * (+ `next_allowed_at`), 423 locked; refusals carry `state`.
   */
  startTraining: (command: components['schemas']['StartTrainingRequest']['command'], rules?: 2) =>
    apiRequest<unknown>('/api/child/pet/training/start', {
      method: 'POST',
      // GAMES_SPEC §7.2: `rules: 2` only from a binary with the game layer (school v2); without it v1.
      body: (rules === undefined ? { command } : { command, rules }) satisfies components['schemas']['StartTrainingRequest'],
    }),

  /**
   * POST /api/child/pet/training/finish {session_id, taps} (M5-R03) — the "Pohvali" taps as
   * whole ms since the app's local start (≤ 64, ≤ duration); the server scores them. A
   * repeat answers `unchanged` with the stored result. 200 untyped → `readFinishResponse`.
   * 422 `training_session_invalid|not_over|expired|invalid_taps|not_available|interrupted|round_two_started`, 423 locked.
   */
  finishTraining: (sessionId: string, taps: readonly number[], endedAfterRound?: 1) =>
    apiRequest<unknown>('/api/child/pet/training/finish', {
      method: 'POST',
      // Š3 (rules v2): `ended_after_round: 1` = »Končaj« after round 1 (422 training_round_two_started later).
      body: (endedAfterRound === undefined
        ? { session_id: sessionId, taps: [...taps] }
        : { session_id: sessionId, taps: [...taps], ended_after_round: endedAfterRound }) satisfies components['schemas']['FinishTrainingRequest'],
    }),

  /**
   * POST /api/child/pet/play {kind} (M5-R05) — the child finished a ball game (`play`) or a
   * cuddle (`cuddle`), free or from the dog's invitation. Mood only (30 min happy). 200
   * `accepted` {play: {kind, source}, state} / `unchanged` (repeat within 10 s); untyped in
   * `schema.ts` → read with `readPlayResponse`. 422 `play_not_available` (+ `next_allowed_at`
   * = end of quiet hours), 423 locked; refusals carry `state`.
   */
  playWithPet: (kind: components['schemas']['PlayRequest']['kind']) =>
    apiRequest<unknown>('/api/child/pet/play', {
      method: 'POST',
      body: { kind } satisfies components['schemas']['PlayRequest'],
    }),

  // ── M5-R06-08a cat care (server M5-R06-04 / 05). 200 bodies are untyped in `schema.ts`
  //    (the session shapes are mis-inferred) → read with `modules/catCare/catCare.ts`.
  //    Refusals 422 carry `reason` + `next_allowed_at` + `state`; locks 423 carry `state`.

  /**
   * POST /api/child/pet/wand/start — the cat's ~60 s feather wand game: `session` = the
   * server's schedule (pounces, catch). 422 `wand_not_available` / `needs_cleaning` /
   * `wand_quiet_hours` / `wand_too_soon` / `wand_session_active` / `care_session_active` /
   * `wand_day_ending`, 423 locked.
   */
  startWand: () => apiRequest<unknown>('/api/child/pet/wand/start', { method: 'POST' }),

  /**
   * POST /api/child/pet/wand/start {rules: 3} — the simple hunt (GAMES_SPEC §5.2, David 2026-11-08:
   * let go when the cat crouches): the session additionally carries `rules_version: 3`, `stalk_ms`,
   * `first_cue_ms`, `cue_window_ms`, `after_catch_ms`, `after_miss_ms`, `max_cues`,
   * `catches_needed`, `catch_clip_ms` (read with `wandV2/wandRules.ts#readWandHuntSession`). Only
   * the game-layer build sends it; an older build keeps `startWand()` (v1).
   */
  startWandHunt: () =>
    apiRequest<unknown>('/api/child/pet/wand/start', { method: 'POST', body: { rules: 3 } satisfies components['schemas']['StartWandRequest'] }),

  /**
   * POST /api/child/pet/wand/finish of a simple hunt: `releases` = the let-go moments (ms since the
   * local start), `moves` empty. The `result` has `stars`, `cues[]`, `hint` (read with
   * `readWandHuntResult`). `releases` is newer than the generated `schema.ts` (regenerate it with
   * the backend running — HANDOFF debt), hence the intersection type.
   */
  finishWandHunt: (sessionId: string, releases: readonly number[]) =>
    apiRequest<unknown>('/api/child/pet/wand/finish', {
      method: 'POST',
      body: {
        session_id: sessionId,
        moves: [],
        releases: [...releases],
      } satisfies components['schemas']['FinishWandRequest'] & { releases: number[] },
    }),

  /**
   * POST /api/child/pet/wand/finish {session_id, moves[{t, away}]} — the feather moves the
   * app saw (ms since its local start). 200 `accepted` (counts) / `rejected` (didn't, no
   * penalty) / `unchanged` (repeat) with `result`. 422 `wand_session_*` / `wand_invalid_moves`.
   */
  finishWand: (sessionId: string, moves: readonly { t: number; away: boolean }[]) =>
    apiRequest<unknown>('/api/child/pet/wand/finish', {
      method: 'POST',
      body: { session_id: sessionId, moves: moves.map((m) => ({ t: m.t, away: m.away })) } satisfies components['schemas']['FinishWandRequest'],
    }),

  /** POST /api/child/pet/litter/scoop — scoop every open litter use. `unchanged` when nothing to scoop; 422 `litter_not_available`. */
  scoopLitter: () => apiRequest<unknown>('/api/child/pet/litter/scoop', { method: 'POST' }),

  /**
   * POST /api/child/pet/{litter-change|grooming}/start — the 30 s stroke game (grooming 60 s
   * while matted). 422 `needs_cleaning`, `litter_change_done` / `litter_change_session_active`,
   * `grooming_*`, `care_session_active` (+ `next_allowed_at`), 423 locked.
   */
  startCareChore: (kind: 'grooming' | 'litter_change') =>
    apiRequest<unknown>(kind === 'grooming' ? '/api/child/pet/grooming/start' : '/api/child/pet/litter-change/start', { method: 'POST' }),

  /** POST /api/child/pet/{litter-change|grooming}/finish {session_id, strokes[{t}]}. 422 `care_session_*`. */
  finishCareChore: (kind: 'grooming' | 'litter_change', sessionId: string, strokes: readonly number[]) =>
    apiRequest<unknown>(kind === 'grooming' ? '/api/child/pet/grooming/finish' : '/api/child/pet/litter-change/finish', {
      method: 'POST',
      body: { session_id: sessionId, strokes: strokes.map((t) => ({ t })) } satisfies components['schemas']['FinishCareChoreRequest'],
    }),

  /**
   * POST /api/child/pet/care-task/start {task} (M5-R14 / R15 / R19 / R20) — a breed care
   * mini-game (teeth, folds, ears: brush strokes; nails: one tap per claw). 200 untyped →
   * read with `readCatStartResponse` + `readCareTaskSession`. 422 `care_task_*` /
   * `needs_cleaning` / `care_session_active` (+ `next_allowed_at`), 423 locked.
   */
  startCareTask: (task: components['schemas']['StartCareTaskRequest']['task']) =>
    apiRequest<unknown>('/api/child/pet/care-task/start', {
      method: 'POST',
      body: { task } satisfies components['schemas']['StartCareTaskRequest'],
    }),

  /** POST /api/child/pet/care-task/finish {task, session_id, strokes[{t}]}. 422 `care_session_*` / `care_task_not_available`. */
  finishCareTask: (task: components['schemas']['FinishCareTaskRequest']['task'], sessionId: string, strokes: readonly number[]) =>
    apiRequest<unknown>('/api/child/pet/care-task/finish', {
      method: 'POST',
      body: { task, session_id: sessionId, strokes: strokes.map((t) => ({ t })) } satisfies components['schemas']['FinishCareTaskRequest'],
    }),

  /**
   * M6-V02 — recovery after an illness (VET_RECOVERY_SPEC). All three answer `{status, …, state}`;
   * 422 `{status: refused, reason, next_allowed_at, state}`, 423 locked. Bodies untyped →
   * read with `modules/recovery`.
   * POST /api/child/pet/recovery/lesson/start → `{lesson: {attempt, max_attempts, questions[{question, options[]}]}}`.
   */
  startRecoveryLesson: () => apiRequest<unknown>('/api/child/pet/recovery/lesson/start', { method: 'POST' }),

  /** POST /api/child/pet/recovery/lesson/answer {answers: int[]} → `{result: {passed, correct, total, points, attempts_left, questions[]}}`. */
  answerRecoveryLesson: (answers: readonly number[]) =>
    apiRequest<unknown>('/api/child/pet/recovery/lesson/answer', {
      method: 'POST',
      body: { answers: [...answers] } satisfies components['schemas']['RecoveryLessonAnswerRequest'],
    }),

  /** POST /api/child/pet/recovery/dose {form} — the open dose was given (a spat-out tablet is never posted). 422 `medicine_not_due` / `medicine_wrong_form`. */
  giveRecoveryDose: (form: components['schemas']['RecoveryDoseRequest']['form']) =>
    apiRequest<unknown>('/api/child/pet/recovery/dose', {
      method: 'POST',
      body: { form } satisfies components['schemas']['RecoveryDoseRequest'],
    }),

  /** POST /api/child/pet/scratching/start — carry the cat to the scratcher (`land_at_ms`). 422 `scratching_not_needed` / `scratching_session_active` / `care_session_active`. */
  startScratching: () => apiRequest<unknown>('/api/child/pet/scratching/start', { method: 'POST' }),

  /** POST /api/child/pet/scratching/finish {session_id, praise_ms|null} — the praise (ms since the local start). 422 `care_session_*` / `scratching_not_needed`. */
  finishScratching: (sessionId: string, praiseMs: number | null) =>
    apiRequest<unknown>('/api/child/pet/scratching/finish', {
      method: 'POST',
      body: { session_id: sessionId, praise_ms: praiseMs } satisfies components['schemas']['FinishScratchingRequest'],
    }),

  /** POST /api/child/pet/steps — today's cumulative steps of this device (max wins on the server). */
  syncSteps: (body: SyncStepsRequest) =>
    apiRequest<SyncStepsResponse>('/api/child/pet/steps', {
      method: 'POST',
      // M5-T12: `unit: pushes` only in adapted mode (older servers ignore an absent key).
      body: { steps_today: body.steps_today, source: body.source, recorded_at: body.recorded_at, ...(body.unit ? { unit: body.unit } : {}) },
    }),

  /**
   * POST /api/child/contract — sign the responsibility contract (M1-07b). For an unborn
   * pet this is its birth. 201 → state; 409 `contract_already_signed`, 423 locked and
   * 422 validation all throw `ApiError` (409 / 423 bodies still carry `state`).
   */
  signContract: (body: SignContractRequest) =>
    apiRequest<SignContractResponse>('/api/child/contract', {
      method: 'POST',
      body: { signature_format: body.signature_format, signature: body.signature },
    }),

  /** GET /api/parent/dashboard — pet metrics, traffic light, quiet hours, activities. */
  getParentDashboard: () => apiRequest<ParentDashboardResponse>('/api/parent/dashboard'),

  /**
   * POST /api/parent/dashboard-opened {trigger} (M5-08 H6) — 204. Fire and forget: the caller
   * debounces (30 min, `modules/validation/dashboardOpened.ts`), the server keeps ≤ 1 row per
   * 30 min. Never touches the outage banner.
   */
  reportDashboardOpened: (trigger: DashboardOpenTrigger) =>
    apiRequest<null>('/api/parent/dashboard-opened', { method: 'POST', body: { trigger }, silentStatus: true }),

  /**
   * POST /api/parent/phase2-interest/viewed (M5-08 H7) — 204; a tap on »Dobili smo pravo žival«.
   * Fire and forget.
   */
  reportPhase2Viewed: () => apiRequest<null>('/api/parent/phase2-interest/viewed', { method: 'POST', silentStatus: true }),

  /**
   * POST /api/parent/phase2-interest (M5-08 H7) — upsert of the parent's answer, 200 `{status}`;
   * 422 `email_required` / `email_invalid` when `notify` is true without a usable e-mail. A parent who
   * already answered withdraws the consent with `{notify: false}` alone (the stored price stays).
   */
  submitPhase2Interest: (body: Phase2InterestRequest) =>
    apiRequest<Phase2InterestResponse>('/api/parent/phase2-interest', { method: 'POST', body: { ...body } }),

  // ── M6-P03 »Moj pravi ljubljenček« (PHASE2_SPEC §6). Payloads are loosely typed on the server
  //    (`array<string, mixed>`): read them only through `modules/realPet/realPet.ts`. ──

  /** GET /api/parent/real-pets — `{enabled, access, limits, pets}` (switch off → `enabled: false`). */
  getRealPets: () => apiRequest<unknown>('/api/parent/real-pets'),
  /** GET /api/parent/real-pets/{id} — `{pet}`. */
  getRealPet: (id: number) => apiRequest<unknown>(`/api/parent/real-pets/${id}`),
  /** POST /api/parent/real-pets → 201 `{pet}`. */
  createRealPet: (body: RealPetCreateBody) => apiRequest<unknown>('/api/parent/real-pets', { method: 'POST', body: { ...body } }),
  /** PATCH /api/parent/real-pets/{id} — only the sent fields change (M6-P04: `reminders_enabled`, M6-A01: the pet's vet); answers `{pet}`. */
  updateRealPet: (id: number, body: { reminders_enabled?: boolean; vet_name?: string | null; vet_phone?: string | null }) =>
    apiRequest<unknown>(`/api/parent/real-pets/${id}`, { method: 'PATCH', body: { ...body } }),
  /** DELETE /api/parent/real-pets/{id} — everything recorded goes with it. */
  deleteRealPet: (id: number) => apiRequest<unknown>(`/api/parent/real-pets/${id}`, { method: 'DELETE' }),
  addRealPetTask: (id: number, body: { kind: string; title?: string | null }) =>
    apiRequest<unknown>(`/api/parent/real-pets/${id}/tasks`, { method: 'POST', body: { ...body } }),
  deleteRealPetTask: (id: number, taskId: number) => apiRequest<unknown>(`/api/parent/real-pets/${id}/tasks/${taskId}`, { method: 'DELETE' }),
  /** Tick (`done` true) or untick today's task — the parent's own route; answers `{pet}`. */
  setRealPetTask: (id: number, taskId: number, done: boolean) =>
    apiRequest<unknown>(`/api/parent/real-pets/${id}/tasks/${taskId}/check`, { method: done ? 'POST' : 'DELETE' }),
  addRealPetReminder: (id: number, body: RealPetReminderBody) =>
    apiRequest<unknown>(`/api/parent/real-pets/${id}/reminders`, { method: 'POST', body: { ...body } }),
  deleteRealPetReminder: (id: number, reminderId: number) =>
    apiRequest<unknown>(`/api/parent/real-pets/${id}/reminders/${reminderId}`, { method: 'DELETE' }),
  completeRealPetReminder: (id: number, reminderId: number) =>
    apiRequest<unknown>(`/api/parent/real-pets/${id}/reminders/${reminderId}/done`, { method: 'POST', body: {} }),
  addRealPetEntry: (id: number, body: RealPetEntryBody) =>
    apiRequest<unknown>(`/api/parent/real-pets/${id}/entries`, { method: 'POST', body: { ...body } }),
  deleteRealPetEntry: (id: number, entryId: number) => apiRequest<unknown>(`/api/parent/real-pets/${id}/entries/${entryId}`, { method: 'DELETE' }),
  // M6-A01 AI assistant chat (parents only) — read through `modules/realPet/assistant.ts`.
  getRealPetAssistant: (id: number) => apiRequest<unknown>(`/api/parent/real-pets/${id}/assistant`),
  /** 201 = the chat with the new question. `not_emergency` = asked again after the fixed emergency answer. */
  askRealPetAssistant: (id: number, body: { text: string; not_emergency: boolean }) =>
    apiRequest<unknown>(`/api/parent/real-pets/${id}/assistant/messages`, { method: 'POST', body: { ...body } }),
  clearRealPetAssistant: (id: number) => apiRequest<unknown>(`/api/parent/real-pets/${id}/assistant/messages`, { method: 'DELETE' }),
  /** `version` = the consent text the parent saw. */
  giveAssistantConsent: (version: string) => apiRequest<unknown>('/api/parent/real-pet-assistant/consent', { method: 'POST', body: { version } }),
  withdrawAssistantConsent: () => apiRequest<unknown>('/api/parent/real-pet-assistant/consent', { method: 'DELETE' }),
  /** GET /api/child/real-pets — the child's view (today's tasks only). */
  getChildRealPets: () => apiRequest<unknown>('/api/child/real-pets'),
  /** The child ticks / unticks today's task (403 `not_your_check` for someone else's tick); answers the child view. */
  setChildRealPetTask: (id: number, taskId: number, done: boolean) =>
    apiRequest<unknown>(`/api/child/real-pets/${id}/tasks/${taskId}/check`, { method: done ? 'POST' : 'DELETE' }),

  /**
   * PATCH /api/parent/settings {acquisition_source, acquisition_detail?} (M5-08) — the late answer of
   * a parent who signed up before the question existed. The server takes it only while the stored
   * source is still null (else 200 and ignored). `timezone` is optional on PATCH (PUT is unchanged).
   */
  updateAcquisitionSource: (body: AcquisitionFields) =>
    apiRequest<UpdateAcquisitionResponse>('/api/parent/settings', { method: 'PATCH', body: { ...body } }),

  /** PATCH /api/parent/settings {news_consent} (M6-S19) — give or withdraw the consent to news by e-mail. */
  updateNewsConsent: (consent: boolean) =>
    apiRequest<UpdateAcquisitionResponse>('/api/parent/settings', { method: 'PATCH', body: { news_consent: consent } }),

  /**
   * GET /api/app-features (public, M5-08 switch) — `validation_signals_signup`. Anonymous, bounded (5 s),
   * never moves the outage banner; a failure just hides the sign-up picker.
   */
  getAppFeatures: () =>
    apiRequest<AppFeaturesResponse>('/api/app-features', { anonymous: true, timeoutMs: 5000, silentStatus: true }),

  /** GET /api/parent/quiet-hours — quiet hours config + the family zone they are read in. */
  getQuietHours: () =>
    apiRequest<{ quiet_hours: QuietHours | null; timezone?: string }>('/api/parent/quiet-hours'),

  /**
   * PUT /api/parent/settings {timezone} — change the family time zone (David 2026-11-08).
   * Same zone again = no-op; a change at most once per 24 h → 422 `timezone_change_too_soon`
   * (`TimezoneChangeTooSoonBody`), an invalid IANA name → 422 validation.
   */
  updateFamilyTimezone: (timezone: string) =>
    apiRequest<UpdateFamilySettingsResponse>('/api/parent/settings', {
      method: 'PUT',
      body: { timezone },
    }),

  /**
   * PUT /api/parent/pets/{pet}/timezone {timezone} — the pet's own zone, or null = follow the
   * family zone again (David 2026-11-09). Same as before = no-op; a move of the pet's clock at
   * most once per 24 h per pet → 422 `timezone_change_too_soon` (`TimezoneChangeTooSoonBody`).
   */
  updatePetTimezone: (petId: number, timezone: string | null) =>
    apiRequest<UpdatePetTimezoneResponse>(`/api/parent/pets/${petId}/timezone`, {
      method: 'PUT',
      body: { timezone },
    }),

  /**
   * PUT /api/parent/pets/{pet}/quiet-hours {quiet_hours} — the pet's own schedule, or null =
   * follow the family's quiet hours again (David 2026-11-16). Same value = no-op.
   */
  updatePetQuietHours: (petId: number, quietHours: UpdatePetQuietHoursRequest['quiet_hours']) =>
    apiRequest<UpdatePetQuietHoursResponse>(`/api/parent/pets/${petId}/quiet-hours`, {
      method: 'PUT',
      body: { quiet_hours: quietHours } satisfies UpdatePetQuietHoursRequest,
    }),

  /** PUT /api/user/time-format {time_format} — the signed-in person's 12 / 24 h choice (David 2026-11-16). */
  updateTimeFormat: (timeFormat: components['schemas']['TimeFormat']) =>
    apiRequest<UpdateTimeFormatResponse>('/api/user/time-format', {
      method: 'PUT',
      body: { time_format: timeFormat },
    }),

  /** PUT /api/parent/quiet-hours — Update quiet hours config. */
  updateQuietHours: (data: Partial<QuietHours>) =>
    apiRequest<{ message: string; quiet_hours: QuietHours }>('/api/parent/quiet-hours', {
      method: 'PUT',
      body: data as unknown as Record<string, unknown>,
    }),

  /**
   * POST /api/parent/hard-stop {pet_id, active} — SETS the hard stop of one family pet
   * to `active` (idempotent: a repeat or a lost-response retry changes nothing,
   * `changed: false`). Without `active` the server still toggles (deprecated; never
   * used by the app). → `{pet_id, is_hard_stopped, changed}`.
   */
  setHardStop: (petId: number, active: boolean) =>
    apiRequest<HardStopResponse>('/api/parent/hard-stop', {
      method: 'POST',
      body: { pet_id: petId, active },
    }),

  /**
   * PATCH /api/parent/pets/{pet}/name (M5-R08, parent only) — set (`"Luna"`) or clear
   * (`null`) the optional name of a family pet. The server normalises it (trim, collapsed
   * spaces, ’ → ', NFC) and answers `{pet_id, name}` as stored; 422 `PetNameErrorBody`,
   * 404 `pet_not_found` for a pet outside the family.
   */
  setPetName: (petId: number, name: string | null) =>
    apiRequest<PetNameResponse>(`/api/parent/pets/${petId}/name`, {
      method: 'PATCH',
      body: { name } satisfies components['schemas']['UpdatePetNameRequest'],
    }),

  /**
   * GET /api/parent/children/{child}/report?days=7|30|84 (M2-05) — the child's report.
   * Returned untyped (`schema.ts` says `unknown[]`); read it with `readChildReport`.
   */
  getChildReport: (childId: number, days: 7 | 30 | 84) =>
    apiRequest<unknown>(`/api/parent/children/${childId}/report?days=${days}`),

  /** GET /api/parent/pets/{pet}/growth (M5-R04) — growth album of a family pet; 404 `pet_not_found` otherwise. */
  getParentPetGrowth: (petId: number) => apiRequest<PetGrowthResponse>(`/api/parent/pets/${petId}/growth`),

  /** GET /api/parent/activities — one page of a family pet's activities, newest first. */
  getPetActivities: (petId: number, page: number, perPage: number = 20) =>
    apiRequest<PetActivitiesResponse>(
      `/api/parent/activities?pet_id=${petId}&per_page=${perPage}&page=${page}`,
    ),

  /**
   * GET /api/parent/billing (M3-09 / M3-11, parent only) — unassigned challenge credits and
   * the plan + challenge status of every family pet; the server is the source of truth
   * (RevenueCat webhook, payment lock, admin grants). Untyped until `schema.ts` is
   * regenerated → read with `readBilling`.
   */
  getBilling: () => apiRequest<unknown>('/api/parent/billing'),

  /**
   * POST /api/parent/pets/{pet}/challenge/activate (M3-11) — assign the family's oldest
   * unassigned challenge credit to this pet (idempotent: an already paid pet stays paid).
   * 409 `no_credit`, 422 free plan / already paid. Body read with `readPetPlan`.
   */
  /**
   * POST /api/parent/pets/{pet}/care-reminders {task} (M5-R18 / R20, parent only) — the parent
   * confirms the groomer visit / bath done for the current period (never scored). 200
   * `{status: accepted | unchanged, care_reminders}`; 422 `care_task_not_available`, 404 `pet_not_found`.
   */
  confirmCareReminder: (petId: number, task: components['schemas']['ConfirmCareReminderRequest']['task']) =>
    apiRequest<unknown>(`/api/parent/pets/${petId}/care-reminders`, {
      method: 'POST',
      body: { task } satisfies components['schemas']['ConfirmCareReminderRequest'],
    }),

  // ── Wishes »Želje« (M6-W01 / W02, docs/engineering/WISHES_API.md) ──
  // Bodies are read through `modules/wishes/wishes.ts` (loose: an older server has no routes → 404).

  /** GET /api/child/wishes — the pet's catalogue (no prices). 404 `no_pet`; 404 without reason = old server. */
  getChildWishes: () => apiRequest<ChildWishesResponse>('/api/child/wishes'),

  /** POST /api/child/wishes — ask a parent for an item. 422 / 423 `reason` (WISHES_API §3). */
  createWish: (itemKey: components['schemas']['CreateWishRequest']['item_key'], design: string | null = null) =>
    // M6-W03: `design` when the item has designs (422 `invalid_design` otherwise).
    apiRequest<CreateWishResponse>('/api/child/wishes', { method: 'POST', body: design === null ? { item_key: itemKey } : { item_key: itemKey, design } }),

  /** POST /api/child/pet/treat — give one treat. 422 no_treats / treat_limit_today / pet_sleeping, 423 lock. */
  giveTreat: () => apiRequest<GiveTreatResponse>('/api/child/pet/treat', { method: 'POST' }),

  /** GET /api/parent/wishes — open wishes, pets for a surprise purchase, unassigned credits. */
  getParentWishes: () => apiRequest<ParentWishesResponse>('/api/parent/wishes'),

  /** POST /api/parent/wishes/{wish}/decline — »Ne zdaj«. */
  declineWish: (wishId: number) =>
    apiRequest<DeclineWishResponse>(`/api/parent/wishes/${wishId}/decline`, { method: 'POST' }),

  /**
   * POST /api/parent/pets/{pet}/items/redeem — assign a landed wish purchase to the pet.
   * `Idempotency-Key` = the store transaction id when known. 409 `no_credit` = retry later.
   */
  redeemPetItem: (
    petId: number,
    body: components['schemas']['RedeemItemRequest'] & WishDesignChoice,
    idempotencyKey: string | null,
    options: { timeoutMs?: number } = {},
  ) =>
    apiRequest<RedeemPetItemResponse>(`/api/parent/pets/${petId}/items/redeem`, {
      method: 'POST',
      ...(options.timeoutMs !== undefined ? { timeoutMs: options.timeoutMs } : {}),
      body: {
        product_id: body.product_id,
        ...(body.wish_id != null ? { wish_id: body.wish_id } : {}),
        // M6-W03: the chosen design (one item) / designs (the welcome bundle).
        ...(body.design != null ? { design: body.design } : {}),
        ...(body.designs != null && Object.keys(body.designs).length > 0 ? { designs: body.designs } : {}),
      },
      ...(idempotencyKey ? { headers: { 'Idempotency-Key': idempotencyKey } } : {}),
    }),

  /** GET /api/parent/pets/{pet}/chapters (M6-C06) — the pet's chapter and whether the next one can be bought. */
  getPetChapters: (petId: number) => apiRequest<ChapterSummaryResponse>(`/api/parent/pets/${petId}/chapters`),
  /** M6-C08: the pet's story (pictures, chapters, certificates) and the chosen path. */
  getPetStory: (petId: number) => apiRequest<PetStoryResponse>(`/api/parent/pets/${petId}/story`),
  /** M6-C08: choose the path; `finished` is final and needs `confirmed: true`. */
  chooseStoryPath: (petId: number, body: components['schemas']['ChooseStoryPathRequest']) =>
    apiRequest<PetStoryResponse>(`/api/parent/pets/${petId}/story`, { method: 'PUT', body: { ...body } }),
  /** M6-C08: the screen opened by itself after the last chapter — it does so only once. */
  markStoryOpened: (petId: number) => apiRequest<unknown>(`/api/parent/pets/${petId}/story/opened`, { method: 'POST' }),
  /** M6-C08: the child's stories — the memories and the current pet once its chapter is over. */
  getChildStories: () => apiRequest<ChildStoriesResponse>('/api/child/stories'),
  /** M6-C03: the parent's »Ne zdaj« on the child's chapter wish (answers the chapter card). */
  declineChapterWish: (petId: number) =>
    apiRequest<ChapterSummaryResponse>(`/api/parent/pets/${petId}/chapters/wish/decline`, { method: 'POST' }),
  /** M6-C03: the switch »Opomniki za nova poglavja« (answers the chapter card). */
  setChapterReminders: (petId: number, enabled: boolean) =>
    apiRequest<ChapterSummaryResponse>(`/api/parent/pets/${petId}/chapters/reminders`, { method: 'PUT', body: { enabled } }),
  /** M6-C03: the child's card for the next chapter (`status` ask | wished | none). */
  getChildChapterWish: () => apiRequest<ChildChapterWishResponse>('/api/child/pet/chapter-wish'),
  sendChapterWish: () => apiRequest<SendChapterWishResponse>('/api/child/pet/chapter-wish', { method: 'POST' }),
  dismissChapterWish: () => apiRequest<ChildChapterWishResponse>('/api/child/pet/chapter-wish/dismiss', { method: 'POST' }),
  /** M6-N03: the pet's holiday with a sitter — parent: read, announce, cancel / end now; child: read, prepare. */
  getPetHoliday: (petId: number) => apiRequest<PetHolidayResponse>(`/api/parent/pets/${petId}/holiday`),
  planPetHoliday: (petId: number, body: { starts_on: string; ends_on: string }) =>
    apiRequest<PetHolidayResponse>(`/api/parent/pets/${petId}/holiday`, { method: 'POST', body }),
  cancelPetHoliday: (petId: number) => apiRequest<PetHolidayResponse>(`/api/parent/pets/${petId}/holiday`, { method: 'DELETE' }),
  getChildHoliday: () => apiRequest<ChildHolidayResponse>('/api/child/pet/holiday'),
  getChildVetCheckup: () => apiRequest<ChildVetCheckupResponse>('/api/child/pet/vet-checkup'),
  completeChildVetCheckup: (body: { packed: string[]; answers: Record<string, string> }) =>
    apiRequest<CompleteVetCheckupResponse>('/api/child/pet/vet-checkup', { method: 'POST', body }),
  prepareChildHoliday: (body: { sitter: string; packed: string[] }) =>
    apiRequest<ChildHolidayResponse>('/api/child/pet/holiday/prepare', { method: 'POST', body }),
  /** M6-N02: the child's surprise situation and its one final answer. */
  getChildSituation: () => apiRequest<ChildSituationResponse>('/api/child/pet/situation'),
  answerChildSituation: (body: { id: number; option: number }) =>
    apiRequest<AnswerSituationResponse>('/api/child/pet/situation/answer', { method: 'POST', body }),

  /**
   * POST /api/parent/pets/{pet}/chapters/start (M6-C06) — start the next chapter with the family's
   * chapter purchase. `Idempotency-Key` = the store transaction id when known. 409 `no_credit` =
   * the purchase has not reached the server yet (retry later).
   */
  startChapter: (petId: number, productId: string, idempotencyKey: string | null, options: { timeoutMs?: number } = {}) =>
    apiRequest<StartChapterResponse>(`/api/parent/pets/${petId}/chapters/start`, {
      method: 'POST',
      ...(options.timeoutMs !== undefined ? { timeoutMs: options.timeoutMs } : {}),
      body: { product_id: productId },
      ...(idempotencyKey ? { headers: { 'Idempotency-Key': idempotencyKey } } : {}),
    }),

  /** M6-U03: `keepScore` (upgrade of a free pet) — keep the Care Score so far (true) or start again (false). */
  activateChallenge: (petId: number, keepScore?: boolean) =>
    apiRequest<unknown>(`/api/parent/pets/${petId}/challenge/activate`, {
      method: 'POST',
      ...(keepScore !== undefined ? { body: { keep_score: keepScore } } : {}),
    }),

  /**
   * POST /api/parent/pets/{pet}/challenge/intent (M6-U01, FREE_PET_UPGRADE_SPEC §5.3) — tell the
   * server which pet the next store purchase is for, right BEFORE the store sheet opens (the
   * webhook then assigns the purchase to it; a free pet is upgraded). 201 `{intent_id, pet_id,
   * expires_at}`; 422 `already_paid` / `pet_not_active` / `game_over` / `pet_not_born` /
   * `legacy_profile` / `free_plan`; 404 `pet_not_found`. Never open the store sheet when it fails.
   * M6-U03: `keepScore` = the parent's choice for a free pet (keep the Care Score so far / start again).
   */
  createChallengeIntent: (petId: number, keepScore?: boolean) =>
    apiRequest<unknown>(`/api/parent/pets/${petId}/challenge/intent`, {
      method: 'POST',
      ...(keepScore !== undefined ? { body: { keep_score: keepScore } } : {}),
    }),

  /**
   * GET /api/parent/certificates (M2-01d, parent only) — every finished child challenge of
   * the family (certificates and reports, newest first). Read items with `readCertificate`.
   */
  getCertificates: () =>
    apiRequest<CertificatesResponse>('/api/parent/certificates'),

  /**
   * POST /api/parent/certificates/{id}/generate (M2-01d, parent only) — (re)generate the
   * PDF with a language and the printed names. 200 = `CertificatePayload` (Scramble types it
   * as `{}` → read with `readCertificate`); 422 `{codes: {field: code}}`, 409 `not_eligible`
   * (a report), 404 `certificate_not_found`.
   */
  generateCertificate: (certificateId: number, body: GenerateCertificateBody) =>
    apiRequest<unknown>(`/api/parent/certificates/${certificateId}/generate`, {
      method: 'POST',
      body,
    }),

  /** POST /api/parent/invite-parent — code for a second parent (revokes this parent's previous code). */
  inviteParent: () => apiRequest<InviteParentResponse>('/api/parent/invite-parent', { method: 'POST' }),

  /** POST /api/parent/join-family — join another parent's family with their code. */
  joinFamily: (code: string) =>
    apiRequest<JoinFamilyResponse>('/api/parent/join-family', { method: 'POST', body: { code } }),

  /** POST /api/webhooks/fal-ai — (Internal) fal.ai webhook endpoint. */
  falAiWebhook: (petId: number, payload: Record<string, unknown>) =>
    apiRequest(`/api/webhooks/fal-ai?pet_id=${petId}`, { method: 'POST', body: payload }),
};
