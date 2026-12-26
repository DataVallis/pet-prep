/**
 * Global application state using Zustand — session and UI only.
 * Manages: session (token, user, the session pet used for routing), WebSocket status,
 * lock overlay, overlay visibility. The child's live pet state (metrics, windows,
 * steps) is server state in TanStack Query (`useChildPet`, M1-13), not here.
 */

import { isPaymentRequired, readPetPlan } from '@/modules/plan/plan';
import { create } from 'zustand';
import type { Pet, PetUpdatedBroadcast } from '@/types';
import type { VideoState } from '@/modules/petMedia/petMedia';
import type { CatGameKind } from '@/modules/catCare/catCare';
import type { CareTaskKey } from '@/modules/careTasks/careTasks';
import type { SignInMethod } from '@/modules/session/signInMethod';
import { readAuthMethods, type AuthMethods } from '@/modules/session/authMethods';
import { isTimeFormat, saveTimeFormat } from '@/modules/time/clock';

export interface AppUser {
  id: number;
  name: string;
  /** null for a PIN-only child profile (M2-02). */
  email: string | null;
  role: 'parent' | 'child';
  /** M2-10c: server fields of the sign-in / `/api/user` payload (read into `authMethods`). */
  has_password?: boolean;
  linked_providers?: string[];
  /** M2-10b: the server's `email_verified` (missing = older server → never ask). */
  email_verified?: boolean;
}

/** Where a tapped push should lead (parent app): the pet it is about. */
export interface PushTarget {
  /** null only for `wish_created` (M6-W05: opens the wish list, not a child). */
  petId: number | null;
  /** The tapped push's type (M2-01d: `challenge_completed` opens the finished child). */
  type?: string;
}

export type PairingStatus = 'unpaired' | 'pairing' | 'paired' | 'error';

export type WebSocketStatus = 'disconnected' | 'connecting' | 'connected' | 'reconnecting';

export type LockState = 'none' | 'hard_stop' | 'payment_required' | 'illness' | 'game_over' | 'inactive';

/** Details for the lock overlay (e.g. "do 18:30" at the vet). */
export interface LockDetails {
  /** End of the lock (illness), ISO; null when open-ended. */
  until: string | null;
  /** Family IANA timezone for showing `until`. */
  timezone: string | null;
  /** M2-01d: this child's 12-week challenge has ended (a game-over pet shows a kind line). */
  challengeFinished?: boolean;
  /** M6-C08: the pet is in the memories — the child sees them instead of the lock. */
  inMemories?: boolean;
}

/**
 * App launch state (M1-12): `restoring` while the saved token is checked,
 * `offline` when the check could not reach the server (token kept, retry offered),
 * `ready` once routing can happen (signed in or showing login).
 */
export type BootStatus = 'restoring' | 'offline' | 'ready';

/** M5-R05: what the "Igra" overlay shows — the choice, the ball game or cuddles. */
export type PlayOverlayMode = 'pick' | 'play' | 'cuddle';

export interface SignInPayload {
  token: string;
  user: AppUser;
  pet: Pet | null;
  /**
   * Per-child contract flag from the server (`/api/user`, `/api/login`, pin-login).
   * When a boolean it wins over anything on the pet: a child who joined a shared,
   * already born pet must still sign (the pet's `born_at` says "born").
   */
  awaitingContract?: boolean | null;
  /**
   * Family IANA zone remembered on this device (child, session restore) — the lock
   * overlay shows the vet end time in it before the child state loads.
   */
  familyTimezone?: string | null;
  /**
   * M2-10c: how the parent signed in on this device (`signInMethod.ts`) — decides whether
   * a deletion asks for the password or a fresh Google / Apple sign-in. Missing → password.
   */
  signInMethod?: SignInMethod;
  /**
   * M2-11: a child session the parent opened on this phone with »Igraj kot« (stored in
   * `profiles.ts`). Its "Starš?" opens the parent login instead of the parental gate.
   */
  sharedSession?: boolean;
}

/** The session pet with the server's per-child contract flag applied (if any). */
export function petWithContractFlag(pet: Pet | null, awaitingContract?: boolean | null): Pet | null {
  if (!pet || typeof awaitingContract !== 'boolean') return pet;
  return { ...pet, awaiting_contract: awaitingContract };
}

/**
 * Lock state from a raw pet snapshot (login / session restore, M1-16), in the server's
 * priority: game over › inactive › hard stop › payment (M3-11) › illness. The HUD replaces it with the
 * per-child lock from `GET /api/child/pet` as soon as that arrives.
 */
export function lockStateFromPet(pet: Pet | null, now: number = Date.now()): LockState {
  if (!pet) return 'none';
  if (pet.is_game_over) return 'game_over';
  if (pet.is_active === false) return 'inactive';
  if (pet.is_hard_stopped === true) return 'hard_stop';
  if (isPaymentRequired(readPetPlan(pet.plan))) return 'payment_required';
  if (pet.illness_until && Date.parse(pet.illness_until) > now) return 'illness';
  return 'none';
}

/** Same priority for a `PetUpdated` broadcast (parent session pet). */
export function lockStateFromBroadcast(broadcast: PetUpdatedBroadcast): LockState {
  if (broadcast.is_game_over) return 'game_over';
  if (!broadcast.is_active) return 'inactive';
  if (broadcast.is_hard_stopped) return 'hard_stop';
  if (isPaymentRequired(readPetPlan(broadcast.plan))) return 'payment_required';
  if (broadcast.is_ill) return 'illness';
  return 'none';
}

/**
 * The child must sign the contract before the HUD (M1-07b / M2-02). The per-child
 * `awaiting_contract` wins when present — `signIn` copies the session flag from
 * `/api/user` / `/api/login` / pin-login onto the pet, child state and broadcasts set
 * it too; only a pet without the flag falls back to `born_at === null`.
 */
export function isAwaitingContract(pet: Pet | null): boolean {
  if (!pet) return false;
  return pet.awaiting_contract ?? pet.born_at === null;
}

interface AppStore {
  // Auth & pairing
  authToken: string | null;
  user: AppUser | null;
  /** M2-10c: how this parent signed in here — fallback for `authMethods` (older payloads). */
  signInMethod: SignInMethod;
  /** M2-11: the active child session was opened by a parent on this phone (»Igraj kot«). */
  sharedSession: boolean;
  /** M2-11: the parent login is shown over a shared child session (»Nazaj k staršu«). */
  parentLoginOpen: boolean;
  setParentLoginOpen: (open: boolean) => void;
  /** M2-10c (QA m1): the server's `has_password` / `linked_providers`; null = unknown. */
  authMethods: AuthMethods | null;
  setAuthMethods: (authMethods: AuthMethods | null) => void;
  pairingStatus: PairingStatus;
  pairingError: string | null;
  setAuthToken: (token: string | null) => void;
  setUser: (user: AppUser | null) => void;
  setPairingStatus: (status: PairingStatus, error?: string | null) => void;
  /** Apply a successful login or session restore in one update (routing by role follows). */
  signIn: (payload: SignInPayload) => void;

  // App launch
  bootStatus: BootStatus;
  setBootStatus: (status: BootStatus) => void;

  // Pet data
  pet: Pet | null;
  setPet: (pet: Pet | null) => void;
  /**
   * Route the child to the contract step (true) — the server's per-child state says
   * this child must sign (`awaiting_contract` / 423 `contract_required`).
   */
  setAwaitingContract: (awaiting: boolean) => void;
  /**
   * Parent dashboard only: map a broadcast onto the session pet. The child HUD writes
   * broadcasts into the TanStack cache instead (`applyBroadcastToCache`).
   */
  updatePetFromBroadcast: (broadcast: PetUpdatedBroadcast) => void;

  // WebSocket
  wsStatus: WebSocketStatus;
  setWsStatus: (status: WebSocketStatus) => void;

  // Lock state (hard stop, illness, game over)
  lockState: LockState;
  lockDetails: LockDetails;
  setLockState: (state: LockState, details?: LockDetails) => void;
  /**
   * State video the child HUD is showing (after fallbacks; null = image / placeholder /
   * unknown). The vet lock darkens its veil unless this is a real `sick` video.
   */
  hudVideoState: VideoState | null;
  setHudVideoState: (state: VideoState | null) => void;

  // UI state
  isWalkModalVisible: boolean;
  setWalkModalVisible: (visible: boolean) => void;
  isCleaningOverlayVisible: boolean;
  setCleaningOverlayVisible: (visible: boolean) => void;
  /** "Moj kuža" album over the HUD (the HUD video pauses while it is open). */
  isAlbumVisible: boolean;
  setAlbumVisible: (visible: boolean) => void;
  /** "Šola" training overlay over the HUD (M5-R03; the HUD video pauses while it is open). */
  isTrainingVisible: boolean;
  setTrainingVisible: (visible: boolean) => void;
  /**
   * M5-R05 "Igra" overlay over the HUD: `pick` (Žoga / Crkljanje), or one mini-game;
   * null = closed. The HUD video pauses while it is open.
   */
  playOverlay: PlayOverlayMode | null;
  setPlayOverlay: (mode: PlayOverlayMode | null) => void;
  /**
   * M5-R05 invitations hidden with "Mogoče kasneje" (ids) — session UI state: survives the
   * HUD remounting, cleared on sign-out; never sent to the server (an ignored invitation
   * has no consequence).
   */
  dismissedPlayInvitations: readonly number[];
  dismissPlayInvitation: (id: number) => void;
  /**
   * Parent: a tapped push (M3-02) asks the dashboard to open the detail of the child
   * caring for this pet; the dashboard clears it once handled.
   */
  pushTarget: PushTarget | null;
  setPushTarget: (target: PushTarget | null) => void;
  /** Child: a tapped `medicine_due` push asks the HUD to open »Okrevanje« of this pet; the HUD clears it. */
  recoveryPetId: number | null;
  setRecoveryPetId: (petId: number | null) => void;
  /**
   * M5-R06-08a: the cat mini-game overlay over the HUD (wand, scoop, weekly litter change,
   * grooming, scratching); null = closed. One game at a time: `openCatGame` refuses while
   * another one is open.
   */
  catOverlay: CatGameKind | null;
  /** Open a cat game; false (nothing changes) while a different one is open. */
  openCatGame: (kind: CatGameKind) => boolean;
  closeCatGame: () => void;
  /**
   * M5-R14 / R15 / R19 / R20: the breed care mini-game over the HUD (teeth, folds, ears,
   * nails); null = closed. One game at a time: refused while a cat game is open.
   */
  careTaskOverlay: CareTaskKey | null;
  openCareTask: (task: CareTaskKey) => boolean;
  closeCareTask: () => void;
  /** Session ids of cat games the child stopped (never resumed; session UI state, cleared on sign-out). */
  abandonedCatSessions: readonly string[];
  abandonCatSession: (id: string) => void;
  /**
   * M5-R09c »Ali si vedel?«: the fact shown in the child's sheet (id; null = closed), the
   * »Moja pasma« guide, the family day this device last asked the server to open the sheet by
   * itself, and the day a recorded card could not open any more (the chip keeps it). Session UI
   * state, cleared on sign-out.
   */
  factSheetId: number | null;
  openFactSheet: (id: number) => void;
  closeFactSheet: () => void;
  isBreedGuideVisible: boolean;
  setBreedGuideVisible: (visible: boolean) => void;
  factAutoAskedDay: string | null;
  setFactAutoAskedDay: (day: string) => void;
  factPendingDay: string | null;
  setFactPendingDay: (day: string) => void;

  // Logout / reset
  reset: () => void;
}

export const useAppStore = create<AppStore>((set, get) => ({
  // Auth & pairing
  authToken: null,
  user: null,
  signInMethod: 'password',
  sharedSession: false,
  parentLoginOpen: false,
  setParentLoginOpen: (parentLoginOpen) => set((state) => (state.parentLoginOpen === parentLoginOpen ? {} : { parentLoginOpen })),
  authMethods: null,
  setAuthMethods: (authMethods) => set({ authMethods }),
  pairingStatus: 'unpaired',
  pairingError: null,
  setAuthToken: (token) => set({ authToken: token }),
  setUser: (user) => set({ user }),
  setPairingStatus: (status, error = null) =>
    set({ pairingStatus: status, pairingError: error }),
  signIn: ({ token, user, pet, awaitingContract, familyTimezone, signInMethod, sharedSession }) => {
    const sessionPet = petWithContractFlag(pet, awaitingContract);
    // David 2026-11-16: the person's 12 / 24 h choice from the server (`GET /api/user`,
    // login) wins over this device's copy; missing (older server) → keep the device's.
    const timeFormat = (user as { time_format?: unknown }).time_format;
    if (isTimeFormat(timeFormat)) void saveTimeFormat(timeFormat);
    set({
      authToken: token,
      user: {
        id: user.id,
        name: user.name,
        email: user.email,
        role: user.role,
        ...(typeof user.email_verified === 'boolean' ? { email_verified: user.email_verified } : {}),
      },
      signInMethod: signInMethod ?? 'password',
      sharedSession: user.role === 'child' && sharedSession === true,
      parentLoginOpen: false,
      authMethods: readAuthMethods(user),
      pet: sessionPet,
      pairingStatus: sessionPet ? 'paired' : 'unpaired',
      pairingError: null,
      lockState: lockStateFromPet(sessionPet),
      lockDetails: { until: sessionPet?.illness_until ?? null, timezone: familyTimezone ?? null, inMemories: sessionPet?.in_memories === true },
      bootStatus: 'ready',
    });
  },

  // App launch
  bootStatus: 'restoring',
  setBootStatus: (bootStatus) => set({ bootStatus }),

  // Pet data
  pet: null,
  setPet: (pet) => set({ pet }),
  setAwaitingContract: (awaiting) =>
    set((state) => {
      if (!state.pet || state.pet.awaiting_contract === awaiting) return {};
      return { pet: { ...state.pet, awaiting_contract: awaiting } };
    }),
  updatePetFromBroadcast: (broadcast) =>
    set((state) => {
      if (!state.pet) return {};

      const updatedPet: Pet = {
        ...state.pet,
        hunger_level: broadcast.hunger_level,
        thirst_level: broadcast.thirst_level,
        energy_level: broadcast.energy_level,
        hygiene_level: broadcast.hygiene_level,
        is_active: broadcast.is_active,
        pet_state: broadcast.pet_state,
        escalation_level: broadcast.escalation_level,
        current_video_url: broadcast.current_video_url ?? state.pet.current_video_url,
        is_game_over: broadcast.is_game_over,
        is_hard_stopped: broadcast.is_hard_stopped,
        illness_until: broadcast.illness_until,
        awaiting_contract: broadcast.awaiting_contract ?? state.pet.awaiting_contract,
        born_at: broadcast.born_at !== undefined ? broadcast.born_at : state.pet.born_at,
      };

      return {
        pet: updatedPet,
        lockState: lockStateFromBroadcast(broadcast),
        lockDetails: { until: broadcast.illness_until, timezone: state.lockDetails.timezone },
      };
    }),

  // WebSocket
  wsStatus: 'disconnected',
  setWsStatus: (status) => set({ wsStatus: status }),

  // Lock state
  lockState: 'none',
  lockDetails: { until: null, timezone: null },
  setLockState: (lockState, details = { until: null, timezone: null }) =>
    set((state) =>
      state.lockState === lockState &&
      state.lockDetails.until === details.until &&
      state.lockDetails.timezone === details.timezone &&
      // M6-C08: the broadcast sets the lock first, the refetched state says why (memories / challenge over).
      (state.lockDetails.challengeFinished ?? false) === (details.challengeFinished ?? false) &&
      (state.lockDetails.inMemories ?? false) === (details.inMemories ?? false)
        ? {}
        : { lockState, lockDetails: details },
    ),
  hudVideoState: null,
  setHudVideoState: (hudVideoState) => set((state) => (state.hudVideoState === hudVideoState ? {} : { hudVideoState })),

  // UI state
  isWalkModalVisible: false,
  setWalkModalVisible: (isWalkModalVisible) => set({ isWalkModalVisible }),
  isCleaningOverlayVisible: false,
  setCleaningOverlayVisible: (isCleaningOverlayVisible) => set({ isCleaningOverlayVisible }),
  isAlbumVisible: false,
  setAlbumVisible: (isAlbumVisible) => set({ isAlbumVisible }),
  isTrainingVisible: false,
  setTrainingVisible: (isTrainingVisible) => set({ isTrainingVisible }),
  playOverlay: null,
  setPlayOverlay: (playOverlay) => set({ playOverlay }),
  dismissedPlayInvitations: [],
  dismissPlayInvitation: (id) =>
    set((state) =>
      state.dismissedPlayInvitations.includes(id)
        ? state
        // Bounded: an invitation id is only shown for up to 2 h; keep the newest few.
        : { dismissedPlayInvitations: [...state.dismissedPlayInvitations, id].slice(-20) },
    ),
  pushTarget: null,
  setPushTarget: (pushTarget) => set({ pushTarget }),
  recoveryPetId: null,
  setRecoveryPetId: (recoveryPetId) => set({ recoveryPetId }),
  catOverlay: null,
  openCatGame: (kind) => {
    const open = get().catOverlay;
    if (open !== null && open !== kind) return false;
    if (open !== kind) set({ catOverlay: kind });
    return true;
  },
  closeCatGame: () => set({ catOverlay: null }),
  careTaskOverlay: null,
  openCareTask: (task) => {
    const { careTaskOverlay, catOverlay } = get();
    if (catOverlay !== null || (careTaskOverlay !== null && careTaskOverlay !== task)) return false;
    if (careTaskOverlay !== task) set({ careTaskOverlay: task });
    return true;
  },
  closeCareTask: () => set({ careTaskOverlay: null }),
  abandonedCatSessions: [],
  abandonCatSession: (id) =>
    set((state) =>
      state.abandonedCatSessions.includes(id)
        ? state
        // Bounded: a session lives ≤ ~2 min; keep the newest few.
        : { abandonedCatSessions: [...state.abandonedCatSessions, id].slice(-20) },
    ),
  factSheetId: null,
  openFactSheet: (factSheetId) => set({ factSheetId }),
  closeFactSheet: () => set((state) => (state.factSheetId === null ? {} : { factSheetId: null })),
  isBreedGuideVisible: false,
  setBreedGuideVisible: (isBreedGuideVisible) =>
    set((state) => (state.isBreedGuideVisible === isBreedGuideVisible ? {} : { isBreedGuideVisible })),
  factAutoAskedDay: null,
  setFactAutoAskedDay: (factAutoAskedDay) => set({ factAutoAskedDay }),
  factPendingDay: null,
  setFactPendingDay: (factPendingDay) => set({ factPendingDay }),

  // Logout / reset — leaves the app on the login screen (bootStatus 'ready').
  reset: () =>
    set({
      bootStatus: 'ready',
      authToken: null,
      user: null,
      signInMethod: 'password',
      sharedSession: false,
      parentLoginOpen: false,
      authMethods: null,
      pairingStatus: 'unpaired',
      pairingError: null,
      pet: null,
      wsStatus: 'disconnected',
      lockState: 'none',
      lockDetails: { until: null, timezone: null },
      hudVideoState: null,
      isWalkModalVisible: false,
      isCleaningOverlayVisible: false,
      isAlbumVisible: false,
      isTrainingVisible: false,
      playOverlay: null,
      dismissedPlayInvitations: [],
      pushTarget: null,
      recoveryPetId: null,
      catOverlay: null,
      careTaskOverlay: null,
      abandonedCatSessions: [],
      factSheetId: null,
      isBreedGuideVisible: false,
      factAutoAskedDay: null,
      factPendingDay: null,
    }),
}));
