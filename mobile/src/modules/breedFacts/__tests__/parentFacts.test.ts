/** M5-R09d: the parent's »Ali ste vedeli?« rules (DID_YOU_KNOW_SPEC §4). */
import {
  FACTS_SUPPORT_EMAIL,
  cardFact,
  childReadCount,
  dayNumber,
  factPets,
  guideFacts,
  petForDay,
  readerNames,
  reportMistakeUrl,
} from '@/modules/breedFacts/parentFacts';
import { makeBreedFact } from '@/test-utils/fixtures';

const pet = (id: number, breed_type: string, live = true) =>
  ({ id, name: `P${id}`, breed_type, species: 'dog', is_active: live, is_game_over: false }) as Parameters<typeof factPets>[0][number];

describe('factPets', () => {
  it('only pedigree breeds — never the mutt or the domestic cat', () => {
    expect(factPets([pet(1, 'mutt'), pet(2, 'border_collie'), pet(3, 'domestic_cat'), pet(4, 'maine_coon')]).map((p) => p.id)).toEqual([2, 4]);
  });
  it('unknown breed (newer server) → none', () => {
    expect(factPets([pet(1, 'not_a_breed')])).toEqual([]);
  });
  it('active pets first', () => {
    expect(factPets([pet(1, 'beagle', false), pet(2, 'border_collie')]).map((p) => p.id)).toEqual([2, 1]);
  });
});

describe('petForDay', () => {
  it('alternates by family day', () => {
    const pets = ['a', 'b'];
    const d1 = petForDay(pets, '2026-12-06');
    const d2 = petForDay(pets, '2026-12-07');
    expect(d1).not.toBe(d2);
    expect(petForDay(pets, '2026-12-08')).toBe(d1);
  });
  it('none → null; bad day → day 0', () => {
    expect(petForDay([], '2026-12-06')).toBeNull();
    expect(dayNumber('nonsense')).toBe(0);
  });
});

describe('cardFact', () => {
  const facts = [makeBreedFact({ id: 1, read: true }), makeBreedFact({ id: 2 }), makeBreedFact({ id: 3 })];
  it('first unread in server order', () => {
    expect(cardFact(facts, [])?.id).toBe(2);
  });
  it('»Naslednja« skips to the next unread', () => {
    expect(cardFact(facts, [2])?.id).toBe(3);
  });
  it('everything read or skipped → cycles after the newest skip', () => {
    expect(cardFact(facts, [2, 3])?.id).toBe(1);
    expect(cardFact(facts.map((f) => ({ ...f, read: true })), [1])?.id).toBe(2);
    expect(cardFact(facts.map((f) => ({ ...f, read: true })), [])?.id).toBe(1);
  });
  it('empty list → null', () => {
    expect(cardFact([], [])).toBeNull();
  });
});

describe('guide views', () => {
  const facts = [
    makeBreedFact({ id: 1, audience: 'child', read_by_children: [5] }),
    makeBreedFact({ id: 2, audience: 'parent', category: 'health', not_vet_reviewed: true }),
    makeBreedFact({ id: 3, audience: 'child' }),
  ];
  it('»Za starše« = all, »Kar bere otrok« = child facts', () => {
    expect(guideFacts(facts, 'parent').map((f) => f.id)).toEqual([1, 2, 3]);
    expect(guideFacts(facts, 'child').map((f) => f.id)).toEqual([1, 3]);
  });
  it('child read count and reader names in family order', () => {
    expect(childReadCount(facts)).toBe(1);
    const kids = [
      { id: 5, name: 'Maja' },
      { id: 6, name: 'Luka' },
    ];
    expect(readerNames([6, 5, 99], kids)).toEqual(['Maja', 'Luka']);
  });
});

it('report mail goes to support with the breed in the subject', () => {
  const url = reportMistakeUrl('Border collie');
  expect(url.startsWith(`mailto:${FACTS_SUPPORT_EMAIL}?subject=`)).toBe(true);
  expect(decodeURIComponent(url.split('subject=')[1] ?? '')).toBe('PetPrep – Border collie');
});
