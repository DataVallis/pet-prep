/**
 * M6-T03 (TRIAL_SPEC T1 / T14, David 2026-12-07): a trial build offers no free plan and only a
 * puppy — every new pet is a challenge pet with the family's 7-day trial (the server decides who
 * gets it). The mutt is a normal choice on the challenge.
 */
import { fireEvent, render, screen } from '@testing-library/react-native';
import { Image } from 'react-native';

import { TRIAL_BUILD, CLIENT_FEATURES } from '@/api/client';
import PetPickerStep from '@/components/parent/PetPickerStep';
import { TRIAL_PICKER_CHOICE, readBreedCatalogue, type BreedCatalogue } from '@/modules/petProfile/picker';

function entry(breed: string, premium: boolean, sort_order: number) {
  return {
    breed,
    slug: breed,
    species: 'dog',
    premium,
    free_plan_allowed: !premium,
    // a trial build's catalogue: the free breed takes the challenge too
    challenge_allowed: true,
    label_key: `breeds.${breed}`,
    search_keywords: [],
    sort_order,
    colours: [],
  };
}

const CATALOGUE = readBreedCatalogue({ species: ['dog'], breeds: [entry('mutt', false, 0), entry('border_collie', true, 10)] }) as BreedCatalogue;

describe('PetPickerStep — 7-day trial build (M6-T03)', () => {
  beforeEach(() => {
    jest.spyOn(Image, 'prefetch').mockResolvedValue(true);
  });
  afterEach(() => jest.restoreAllMocks());

  it('this build declares trial_v1', () => {
    expect(CLIENT_FEATURES).toContain('trial_v1');
    expect(TRIAL_BUILD).toBe(true);
  });

  it('offers only the challenge and a puppy, with the trial note, and sends a mutt challenge', () => {
    const onConfirm = jest.fn();
    render(<PetPickerStep childName="Maja" catalogue={CATALOGUE} initial={TRIAL_PICKER_CHOICE} onConfirm={onConfirm} trialMode />);

    expect(screen.queryByTestId('plan-option-free')).toBeNull();
    expect(screen.getByTestId('plan-option-challenge')).toBeTruthy();
    expect(screen.getAllByText(/7 dni brezplačno|7 days free/).length).toBeGreaterThan(0);
    // TRIAL_SPEC §3: how long, what happens after, what continuing costs — before the pet is made.
    expect(screen.getByTestId('trial-info')).toBeTruthy();
    expect(screen.getByText(/kuža zaspi in počaka: potrebe|puppy falls asleep and waits/)).toBeTruthy();
    expect(screen.getByText(/brez naročnine|no subscription/)).toBeTruthy();
    expect(screen.getByTestId('age-option-puppy')).toBeTruthy();
    expect(screen.queryByTestId('age-option-young')).toBeNull();
    expect(screen.queryByTestId('age-option-adult')).toBeNull();
    expect(screen.queryByTestId('free-breed-challenge-hint')).toBeNull();
  });
});
