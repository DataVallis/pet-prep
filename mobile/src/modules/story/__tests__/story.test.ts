/** M6-C08: tolerant readers and rules of »Vajina zgodba«. */
import { ApiError } from '@/api/client';
import { i18n } from '@/i18n';
import { normalizeChildState } from '@/modules/childPet/childPetView';
import { normalizePet, petStatus } from '@/modules/family/family';
import { planMealReminders } from '@/modules/reminders/mealReminders';
import {
  certificateUrl,
  chapterTitle,
  mapStoryError,
  memoriesOfChild,
  readChildStories,
  readChildStory,
  readPetStory,
  readStoryPage,
  storyFacts,
  storyPeriod,
  storyStopsOffers,
  storyTitle,
} from '@/modules/story/story';
import { makeFamilyPet, makeLiveChildState, makeStory, makeStoryPage } from '@/test-utils/fixtures';

beforeEach(async () => {
  await i18n.changeLanguage('sl');
});

describe('readers', () => {
  it('an older server, junk or an unknown status = nothing to open', () => {
    for (const raw of [undefined, null, 'x', [], { status: 'later', auto_open: true, path: 'sold' }]) {
      expect(readPetStory(raw)).toEqual({ status: 'unavailable', autoOpen: false, path: null });
      expect(readStoryPage(raw).story).toBeNull();
      expect(readChildStories(raw)).toEqual([]);
      expect(readChildStory(raw)).toEqual({ available: false, inMemories: false, memoriesCount: 0, remindersOff: false });
    }
    expect(readPetStory({ status: 'finished', auto_open: true, path: 'finished' })).toEqual({ status: 'finished', autoOpen: false, path: 'finished' });
  });

  it('reads the page and drops broken chapters / certificates', () => {
    const page = readStoryPage(
      makeStoryPage({ unstarted_chapters: [2, 'x'], story: makeStory({ chapters: [{ chapter: 1, certificates: [{ id: 'x' }, { id: 5, generated: true, pdf_url: 'u' }] }, 'x'] }) }),
    );
    expect(page.unstartedChapters).toEqual([2]);
    expect(page.story).toMatchObject({ petId: 7, petName: 'Luna', startedOn: '2026-10-05', finishedOn: null, walks: 52, games: null });
    expect(page.story?.chapters).toEqual([{ chapter: 1, certificates: [{ id: 5, childId: null, childName: null, generated: true, pdfUrl: 'u' }] }]);
    expect(page.story?.growth.entries).toHaveLength(2);
    expect(certificateUrl([null, page.story], 5)).toBe('u');
    expect(certificateUrl([page.story], 6)).toBeNull();
  });
});

describe('texts', () => {
  it('counts in Slovenian; a zero is left out', () => {
    expect(storyFacts({ days: 87, walks: 52, games: null })).toEqual(['87 dni skupaj', '52 opravljenih sprehodov']);
    expect(storyFacts({ days: 2, walks: 0, games: null })).toEqual(['2 dneva skupaj']);
    expect(storyFacts({ days: 101, walks: null, games: 3 })).toEqual(['101 dan skupaj', '3 igre s peresom']);
  });

  it('period, title for one / several children, chapters', () => {
    expect(storyPeriod({ startedOn: '2026-10-05', finishedOn: null })).toMatch(/^Skupaj od 5\./);
    expect(storyPeriod({ startedOn: '2026-10-05', finishedOn: '2027-01-06' })).toMatch(/ do 6\./);
    expect(storyPeriod({ startedOn: null, finishedOn: null })).toBeNull();
    expect([storyTitle(1), storyTitle(2)]).toEqual(['Vajina zgodba', 'Vaša zgodba']);
    expect(chapterTitle(9)).toBeNull();
  });

  // CHAPTERS_SPEC §4a.4: the end of a story is never worded as a goodbye or a death.
  it.each(['sl', 'en', 'de'])('no goodbye / death words in %s', async (lang) => {
    await i18n.changeLanguage(lang);
    const texts = JSON.stringify(i18n.getResourceBundle(lang, 'story'));
    expect(texts).not.toMatch(/sloves|slovo|adijo|počiva|odšel|umr|smrt|goodbye|farewell|passed away|died|death|resting|abschied|gestorben|\btod\b/i);
  });
});

describe('rules', () => {
  it('maps the server refusals', () => {
    const api = (status: number, reason?: string) => new ApiError('x', status, { reason });
    expect(mapStoryError(new Error('network'))).toBe('offline');
    expect(mapStoryError(api(409, 'story_finished'))).toBe('story_finished');
    expect(mapStoryError(api(422, 'not_available'))).toBe('not_available');
    expect(mapStoryError(api(404, 'pet_not_found'))).toBe('not_available');
    expect(mapStoryError(api(500))).toBe('server');
  });

  it('only »real pet«, »enough« and »finished« stop the offers', () => {
    const brief = (path: string | null) => readPetStory({ status: 'available', path });
    expect([null, 'keep_practising', 'real_pet', 'enough', 'finished'].map((p) => storyStopsOffers(brief(p)))).toEqual([false, false, true, true, true]);
  });

  it('the memories of a child: finished pets it cared for, newest first, without the current one', () => {
    const pet = (id: number, status: 'finished' | 'available', childId: number) =>
      normalizePet(makeFamilyPet({ id, caretakers: [{ child_id: childId, contract_signed: true }], story: { status, auto_open: false, path: null, path_at: null } }));
    const pets = [pet(1, 'finished', 2), pet(3, 'finished', 2), pet(4, 'finished', 9), pet(5, 'available', 2), pet(6, 'finished', 2)];
    expect(memoriesOfChild(pets, 2, 6).map((p) => p.id)).toEqual([3, 1]);
    expect(petStatus(pets[0])).toBe('in_memories');
  });

  it('no phone reminders once the parent chose a calm path', () => {
    const now = Date.parse('2026-10-04T12:00:00+02:00');
    const view = normalizeChildState(makeLiveChildState());
    expect(planMealReminders(view, now).length).toBeGreaterThan(0);
    expect(planMealReminders({ ...view, story: { ...view.story, remindersOff: true } }, now)).toEqual([]);
  });
});
