/**
 * M6-C08 (CHAPTERS_SPEC §4a) — the closing screen »Vajina zgodba« and the memories: tolerant
 * readers of the server payloads and the small rules of the screens. Pure, no React.
 *
 *  - `story` of a pet in `GET /api/parent/dashboard` → `PetStoryBrief` (older server → unavailable);
 *  - `GET /api/parent/pets/{pet}/story` → `StoryPage`; `GET /api/child/stories` → `Story[]`;
 *  - `story` of the child state → `ChildStoryState`.
 *
 * The server decides everything (switch, chapter over, final choice). The child payload never
 * carries the choice, a price or a score.
 */

import { ApiError } from '@/api/client';
import { readGrowth, type GrowthAlbum } from '@/modules/petMedia/growth';
import { normalizePetMedia, type PetMediaInfo } from '@/modules/petMedia/petMedia';
import { formatProfileDate } from '@/modules/petProfile/petProfile';
import { readPetName } from '@/modules/petName/petName';
import { t } from '@/i18n';

export const STORY_PATHS = ['real_pet', 'keep_practising', 'enough', 'finished'] as const;
export type StoryPath = (typeof STORY_PATHS)[number];

export type StoryStatus = 'available' | 'finished' | 'not_finished' | 'not_challenge' | 'game_over' | 'unavailable';
const STATUSES: readonly StoryStatus[] = ['available', 'finished', 'not_finished', 'not_challenge', 'game_over', 'unavailable'];

export interface PetStoryBrief {
  status: StoryStatus;
  /** The screen opens by itself now (once, after the last chapter). */
  autoOpen: boolean;
  path: StoryPath | null;
}

export interface StoryCertificate {
  id: number;
  childId: number | null;
  /** The child's nickname (parent payload shows every child, the child only itself). */
  childName: string | null;
  generated: boolean;
  pdfUrl: string | null;
}

export interface StoryChapter {
  chapter: number;
  certificates: StoryCertificate[];
}

export interface Story {
  petId: number;
  petName: string | null;
  breedType: string;
  species: 'dog' | 'cat';
  inMemories: boolean;
  /** Pet-local calendar days (`YYYY-MM-DD`). */
  startedOn: string | null;
  finishedOn: string | null;
  days: number;
  childrenCount: number;
  chapters: StoryChapter[];
  /** Completed walks (dog) / wand games (cat); null = not for this species. */
  walks: number | null;
  games: number | null;
  growth: GrowthAlbum;
  media: PetMediaInfo;
}

export interface StoryPage extends PetStoryBrief {
  /** Paid chapters that can't be started with this pet any more after »Zaključimo zgodbo«. */
  unstartedChapters: number[];
  story: Story | null;
}

export interface ChildStoryState {
  /** The chapter is over: the child can open the story of the pet it cares for. */
  available: boolean;
  /** This pet is in the memories — the app shows them instead of the lock. */
  inMemories: boolean;
  memoriesCount: number;
  /** No phone reminders any more (the parent chose so). */
  remindersOff: boolean;
}

const record = (v: unknown): Record<string, unknown> => (typeof v === 'object' && v !== null && !Array.isArray(v) ? (v as Record<string, unknown>) : {});
const count = (v: unknown): number => (typeof v === 'number' && Number.isFinite(v) && v > 0 ? Math.floor(v) : 0);
const countOrNull = (v: unknown): number | null => (typeof v === 'number' && Number.isFinite(v) ? count(v) : null);
const list = (v: unknown): unknown[] => (Array.isArray(v) ? v : []);
const text = (v: unknown): string | null => (typeof v === 'string' && v.length > 0 ? v : null);
/** The wall-clock day of an ISO instant (the server sends the pet's own offset). */
const day = (v: unknown): string | null => (typeof v === 'string' && /^\d{4}-\d{2}-\d{2}/.test(v) ? v.slice(0, 10) : null);

export function readPetStory(raw: unknown): PetStoryBrief {
  const o = record(raw);
  const status = STATUSES.find((s) => s === o.status) ?? 'unavailable';
  return {
    status,
    autoOpen: status === 'available' && o.auto_open === true,
    path: STORY_PATHS.find((p) => p === o.path) ?? null,
  };
}

export function readChildStory(raw: unknown): ChildStoryState {
  const o = record(raw);
  return {
    available: o.available === true,
    inMemories: o.in_memories === true,
    memoriesCount: count(o.memories_count),
    remindersOff: o.reminders_off === true,
  };
}

export function readStory(raw: unknown): Story | null {
  const o = record(raw);
  const pet = record(o.pet);
  if (typeof pet.id !== 'number') return null;
  return {
    petId: pet.id,
    petName: readPetName(pet.name),
    breedType: text(pet.breed_type) ?? '',
    species: pet.species === 'cat' ? 'cat' : 'dog',
    inMemories: o.in_memories === true,
    startedOn: day(o.started_at),
    finishedOn: day(o.finished_at),
    days: count(o.days),
    childrenCount: count(o.children_count),
    chapters: list(o.chapters).flatMap((c) => {
      const ch = record(c);
      if (typeof ch.chapter !== 'number') return [];
      const certificates = list(ch.certificates).flatMap((x): StoryCertificate[] => {
        const cert = record(x);
        if (typeof cert.id !== 'number') return [];
        return [
          {
            id: cert.id,
            childId: typeof cert.child_id === 'number' ? cert.child_id : null,
            childName: text(cert.child_nickname),
            generated: cert.generated === true,
            pdfUrl: text(cert.pdf_url),
          },
        ];
      });
      return [{ chapter: ch.chapter, certificates }];
    }),
    walks: countOrNull(o.walks),
    games: countOrNull(o.games),
    growth: readGrowth({ pet_id: pet.id, growth: o.growth, expires_at: o.expires_at }),
    media: normalizePetMedia(o.media),
  };
}

export function readStoryPage(raw: unknown): StoryPage {
  const o = record(raw);
  return {
    ...readPetStory(raw),
    unstartedChapters: list(o.unstarted_chapters).filter((n): n is number => typeof n === 'number'),
    story: readStory(o.story),
  };
}

export function readChildStories(raw: unknown): Story[] {
  return list(record(raw).stories).flatMap((s) => {
    const story = readStory(s);
    return story === null ? [] : [story];
  });
}

/** The certificate's current (freshly signed) PDF address in a reloaded story. */
export function certificateUrl(stories: readonly (Story | null)[], certificateId: number): string | null {
  for (const story of stories) {
    for (const chapter of story?.chapters ?? []) {
      const found = chapter.certificates.find((c) => c.id === certificateId);
      if (found) return found.pdfUrl;
    }
  }
  return null;
}

/** Which chapters stay on the overview's offer: after »real pet« / »enough« nothing is offered there (§4a.4 rule 4). */
export function storyStopsOffers(story: PetStoryBrief): boolean {
  return story.path !== null && story.path !== 'keep_practising';
}

/** Finished pets a child cared for, newest first (the current one excluded — it has its own card). */
export function memoriesOfChild<P extends { id: number; story: PetStoryBrief; caretakers: readonly { child_id: number | null }[] }>(
  pets: readonly P[],
  childId: number,
  currentPetId: number | null,
): P[] {
  return pets
    .filter((p) => p.id !== currentPetId && p.story.status === 'finished' && p.caretakers.some((c) => c.child_id === childId))
    .sort((a, b) => b.id - a.id);
}

// ── Texts (read when rendering) ──

/** »Vajina« (child + pet) or »Vaša zgodba« (several children). */
export function storyTitle(childrenCount: number): string {
  return childrenCount > 1 ? t('story:titleMany') : t('story:title');
}

/** "Skupaj od 5. 10. 2026" / "… do 3. 1. 2027" once finished; null without a start. */
export function storyPeriod(story: Pick<Story, 'startedOn' | 'finishedOn'>): string | null {
  if (story.startedOn === null) return null;
  const from = formatProfileDate(story.startedOn);
  return story.finishedOn === null ? t('story:view.since', { from }) : t('story:view.period', { from, to: formatProfileDate(story.finishedOn) });
}

/** "87 dni skupaj", "52 opravljenih sprehodov"; a zero is left out, never shown as a failure. */
export function storyFacts(story: Pick<Story, 'days' | 'walks' | 'games'>): string[] {
  const facts: string[] = [];
  if (story.days > 0) facts.push(t('story:view.days', { count: story.days }));
  if (story.walks !== null && story.walks > 0) facts.push(t('story:view.walks', { count: story.walks }));
  if (story.games !== null && story.games > 0) facts.push(t('story:view.games', { count: story.games }));
  return facts;
}

export function chapterTitle(chapter: number): string | null {
  if (chapter === 1) return t('story:view.chapter1');
  if (chapter === 2) return t('story:view.chapter2');
  if (chapter === 3) return t('story:view.chapter3');
  return null;
}

export type StoryErrorCode = 'offline' | 'not_available' | 'story_finished' | 'server';

export function mapStoryError(error: unknown): StoryErrorCode {
  if (!(error instanceof ApiError)) return 'offline';
  const reason = record(error.data).reason;
  if (reason === 'story_finished') return 'story_finished';
  if (reason === 'not_available' || error.status === 404) return 'not_available';
  return 'server';
}
