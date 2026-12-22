/**
 * What a PetPrep push carries (M3-02): `data = { type, pet_id }` only — no names,
 * nothing else (Expo / APNs / FCM are third parties). The types equal the server's
 * escalation event types (`PushType` / `PetUpdated.event_type`).
 */

export const PUSH_TYPES = [
  'soft_warning',
  'critical_alert',
  'walk_reminder',
  // M5-R02 morning rule (2026-11-08): the night ended, the puppy must go out soon (caretaker children);
  // since 2026-11-26 also the evening reminder before bed (same type, server metric `evening:<date>`).
  'take_out_reminder',
  'parent_intervention_alarm',
  'illness_triggered',
  'game_over_virtual_shelter',
  // M2-01d: a child's 12-week challenge ended (parents only, once per child).
  'challenge_completed',
  // M5-T06: the pet's preparation ended (caretaker children, once per pet).
  'pet_ready',
  // M5-T13: the pet's first birthday (caretaker children + parents, once per pet).
  'pet_birthday',
  // M5-R18 / R20: a groomer / bath period started (parents only, once per period).
  'care_reminder',
  // M6-W01: a child wished for an item (parents only; data `{type, wish_id}` — no pet id).
  'wish_created',
  // M6-W03: a bought item's content is ready (caretaker children; data `{type, pet_id}`).
  'item_ready',
  // M6-U02: a free pet's day-7 reminder »Je čas za pravi preizkus?« (parents only, once per pet).
  'upgrade_reminder',
  // David 2026-11-28: a child's dog learned a school command for the first time (parents; `{type, pet_id}`).
  'command_learned',
  // M6-V01: a recovery medicine dose is due (caretaker children, once per dose) — the tap opens »Okrevanje«.
  'medicine_due',
  // M6-C03: a child sent the wish for the next chapter (parents only; `{type, pet_id}`, never the child's name).
  'chapter_wish',
  // M6-P04 »Moj pravi ljubljenček«: a health reminder due today / the streak reminder of the family's
  // REAL pet (parents only; data `{type, real_pet_id}` — `petId` here is the REAL pet's id).
  'real_pet_reminder',
  // M3-03: a LOCAL meal reminder this phone scheduled itself (`modules/reminders`; never sent by the server).
  'meal_reminder',
] as const;

export type PushType = (typeof PUSH_TYPES)[number];

export interface PushData {
  type: PushType;
  /**
   * The pet the push is about; null only for `wish_created` (its data carries `wish_id`). For
   * `real_pet_reminder` (M6-P04) it is the REAL pet's id (or null) — never a game pet.
   */
  petId: number | null;
}

function positiveId(value: unknown): number | null {
  const id = typeof value === 'string' ? Number(value) : value;
  return typeof id === 'number' && Number.isInteger(id) && id > 0 ? id : null;
}

function isPushType(value: unknown): value is PushType {
  return typeof value === 'string' && (PUSH_TYPES as readonly string[]).includes(value);
}

/** Read a notification's `data`; anything that is not a PetPrep escalation push → null. */
export function parsePushData(data: unknown): PushData | null {
  if (typeof data !== 'object' || data === null) return null;
  const { type, pet_id: petId, wish_id: wishId, real_pet_id: realPetId } = data as { type?: unknown; pet_id?: unknown; wish_id?: unknown; real_pet_id?: unknown };
  if (!isPushType(type)) return null;
  const id = positiveId(petId);
  // M6-W01: the wish push names no pet (WISHES_API §6) — it opens the parent's wish list.
  if (type === 'wish_created') return positiveId(wishId) !== null || id !== null ? { type, petId: id } : null;
  // M6-P04: the real pet's push carries `real_pet_id` (it opens »Moj pravi ljubljenček«).
  if (type === 'real_pet_reminder') return { type, petId: positiveId(realPetId) };
  if (id === null) return null;
  return { type, petId: id };
}

/**
 * Phase 2 and above: sound in the foreground too (Android channel "alarm" on the server
 * side). The daily walk reminder is never urgent (PR #35), nor is the end of a challenge.
 */
export function isUrgentPush(type: PushType | null | undefined): boolean {
  return (
    type !== null &&
    type !== undefined &&
    type !== 'soft_warning' &&
    type !== 'walk_reminder' &&
    type !== 'take_out_reminder' &&
    // Good news / a reminder, never an alarm (M2-01d, M5-T06, M5-T13, M5-R18, command learned).
    type !== 'challenge_completed' &&
    type !== 'pet_ready' &&
    type !== 'pet_birthday' &&
    type !== 'care_reminder' &&
    type !== 'wish_created' &&
    type !== 'item_ready' &&
    type !== 'upgrade_reminder' &&
    type !== 'command_learned' &&
    type !== 'chapter_wish' &&
    type !== 'real_pet_reminder' &&
    type !== 'meal_reminder'
  );
}
