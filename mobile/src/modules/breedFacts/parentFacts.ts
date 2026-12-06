/**
 * M5-R09d »Ali ste vedeli?« — the parent's side of the breed facts (DID_YOU_KNOW_SPEC §4). Pure rules:
 *
 * - which family pets get a card / a guide (`factPets`: pedigree breeds only — never the mutt or the
 *   domestic cat; active pets first, one entry per pet);
 * - which pet the dashboard card shows today (`petForDay`: several pedigree pets alternate by day, §4.1);
 * - which fact the card shows (`cardFact`: the parent's first unread approved fact in the server's
 *   order, after the ones skipped with »Naslednja«; everything read → it keeps cycling);
 * - the guide's two views (`guideFacts`: »Za starše« = every fact the parent may read, »Kar bere
 *   otrok« = the child facts with who already read them, §4.2);
 * - the names of the children who read a fact (`readerNames`).
 *
 * The server decides what a parent may read (approved only, family breeds only, both audiences,
 * source links, `not_vet_reviewed` for health); nothing here widens that. No window, no push (§4.1).
 */

import type { BreedFact } from '@/api/client';
import { breedFactsBreed } from '@/modules/breedFacts/breedFacts';
import type { FamilyChild, FamilyPet } from '@/modules/family/family';
import type { BreedType } from '@/types';

/** Support address for »Ste našli napako? Sporočite nam.« (same as the shop's, `config/shop.php`). */
export const FACTS_SUPPORT_EMAIL = 'hello@petprep.si';

export interface FactPet {
  id: number;
  name: string | null;
  breed: BreedType;
  species: FamilyPet['species'];
}

/** Family pets that have a breed guide: pedigree breeds only, active pets first (server order kept). */
export function factPets(pets: readonly Pick<FamilyPet, 'id' | 'name' | 'breed_type' | 'species' | 'is_active' | 'is_game_over'>[]): FactPet[] {
  const live = (p: (typeof pets)[number]) => p.is_active && !p.is_game_over;
  const ordered = [...pets.filter(live), ...pets.filter((p) => !live(p))];
  return ordered.flatMap((p) => {
    const breed = breedFactsBreed(p.breed_type);
    return breed === null ? [] : [{ id: p.id, name: p.name, breed, species: p.species }];
  });
}

/** Whole days since 1970-01-01 of a `YYYY-MM-DD` family day (NaN-safe → 0). */
export function dayNumber(day: string): number {
  const ms = Date.parse(`${day}T00:00:00Z`);
  return Number.isFinite(ms) ? Math.floor(ms / 86_400_000) : 0;
}

/** Spec §4.1: several pedigree pets → the card alternates by (family-local) day. */
export function petForDay<T>(pets: readonly T[], day: string): T | null {
  if (pets.length === 0) return null;
  return pets[dayNumber(day) % pets.length] ?? null;
}

/**
 * The fact on the dashboard card: the first unread one (server order: sort, id) that was not
 * skipped with »Naslednja« in this session; when every fact is read or skipped, it cycles through
 * the whole list starting after the newest skip. Null only for an empty list.
 */
export function cardFact<T extends Pick<BreedFact, 'id' | 'read'>>(facts: readonly T[], skipped: readonly number[]): T | null {
  if (facts.length === 0) return null;
  const unread = facts.find((f) => !f.read && !skipped.includes(f.id));
  if (unread) return unread;
  const last = skipped.length > 0 ? skipped[skipped.length - 1] : undefined;
  const at = last === undefined ? -1 : facts.findIndex((f) => f.id === last);
  return facts[(at + 1) % facts.length] ?? null;
}

export type GuideView = 'parent' | 'child';

/** »Za starše« = everything the parent may read; »Kar bere otrok« = the child facts only. */
export function guideFacts<T extends Pick<BreedFact, 'audience'>>(facts: readonly T[], view: GuideView): T[] {
  return view === 'parent' ? [...facts] : facts.filter((f) => f.audience === 'child');
}

/** Nicknames of the family children who read a fact, in the family's order (unknown ids dropped). */
export function readerNames(readBy: readonly number[], children: readonly Pick<FamilyChild, 'id' | 'name'>[]): string[] {
  return children.filter((c) => readBy.includes(c.id)).map((c) => c.name);
}

/** The guide's sub-title count: child facts read by at least one child (»Kar bere otrok«). */
export function childReadCount(facts: readonly Pick<BreedFact, 'audience' | 'read_by_children'>[]): number {
  return facts.filter((f) => f.audience === 'child' && f.read_by_children.length > 0).length;
}

/** `mailto:` for a reported mistake, with the breed and fact in the subject (no child data). */
export function reportMistakeUrl(breedLabel: string, factKey: string | null = null): string {
  const subject = factKey === null ? `PetPrep – ${breedLabel}` : `PetPrep – ${breedLabel} – ${factKey}`;
  return `mailto:${FACTS_SUPPORT_EMAIL}?subject=${encodeURIComponent(subject)}`;
}
