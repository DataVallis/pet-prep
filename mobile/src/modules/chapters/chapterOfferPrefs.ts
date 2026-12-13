/**
 * M6-C06 (CHAPTERS_SPEC §2.3 »brez ponavljajočega se pritiska«): the overview's chapter card
 * answered on this phone — »Ne zdaj« or »Dobili smo pravega psa«. Remembered per pet + chapter
 * (SecureStore, ids only, no personal data). The child detail keeps the offer reachable.
 * An unreadable store reads as "not answered".
 */

import * as SecureStore from 'expo-secure-store';

export const CHAPTER_OFFER_KEY = 'petprep.chapter_offer_answered';

export interface PrefsStore {
  getItemAsync(key: string): Promise<string | null>;
  setItemAsync(key: string, value: string): Promise<void>;
}

let store: PrefsStore = SecureStore;

export function setChapterOfferStoreForTests(next: PrefsStore | null): void {
  store = next ?? SecureStore;
}

const entry = (petId: number, chapter: number) => `${petId}:${chapter}`;

export async function answeredOffers(): Promise<string[]> {
  try {
    const raw = await store.getItemAsync(CHAPTER_OFFER_KEY);
    const parsed: unknown = raw ? JSON.parse(raw) : [];
    return Array.isArray(parsed) ? parsed.filter((v): v is string => typeof v === 'string') : [];
  } catch {
    return [];
  }
}

export function isAnswered(answered: readonly string[], petId: number, chapter: number): boolean {
  return answered.includes(entry(petId, chapter));
}

export async function markOfferAnswered(petId: number, chapter: number): Promise<void> {
  try {
    const all = await answeredOffers();
    if (!all.includes(entry(petId, chapter))) all.push(entry(petId, chapter));
    await store.setItemAsync(CHAPTER_OFFER_KEY, JSON.stringify(all.slice(-50)));
  } catch {
    // best effort
  }
}
