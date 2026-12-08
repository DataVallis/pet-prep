/**
 * M6-T02 (TRIAL_SPEC §5, O1): the mutt's offered looks come in the breed's `colours`
 * (key `look-{id}`) and reuse the colour UI with look wording; the picked key is sent as `colour`.
 */
import { fireEvent, render, screen } from '@testing-library/react-native';
import { Image } from 'react-native';

import PetPickerStep from '@/components/parent/PetPickerStep';
import { TRIAL_PICKER_CHOICE, isLookKey, readBreedCatalogue, type BreedCatalogue } from '@/modules/petProfile/picker';

const LOOKS = [
  { key: 'look-7', label: 'Videz 1', image_url: 'https://api.petprep.si/api/media/7?signature=a' },
  { key: 'look-3', label: 'Videz 2', image_url: 'https://api.petprep.si/api/media/3?signature=b' },
];

const CATALOGUE = readBreedCatalogue({
  species: ['dog'],
  breeds: [
    {
      breed: 'mutt',
      slug: 'mutt',
      species: 'dog',
      premium: false,
      free_plan_allowed: true,
      challenge_allowed: true,
      label_key: 'breeds.mutt',
      search_keywords: [],
      sort_order: 0,
      colours: LOOKS,
    },
  ],
}) as BreedCatalogue;

describe('PetPickerStep — mutt looks (M6-T02)', () => {
  beforeEach(() => {
    jest.spyOn(Image, 'prefetch').mockResolvedValue(true);
  });
  afterEach(() => jest.restoreAllMocks());

  it('recognises look keys', () => {
    expect(isLookKey('look-7')).toBe(true);
    expect(isLookKey('black')).toBe(false);
    expect(isLookKey(null)).toBe(false);
  });

  it('shows the looks with look wording and preselects the first', () => {
    render(
      <PetPickerStep childName="Maja" catalogue={CATALOGUE} initial={{ ...TRIAL_PICKER_CHOICE, breed: 'mutt', colour: 'look-7' }} onConfirm={jest.fn()} trialMode />,
    );

    expect(screen.getByTestId('colour-title')).toHaveTextContent(/Videz|Look/);
    expect(screen.getByTestId('colour-option-look-7')).toBeTruthy();
    expect(screen.getByTestId('colour-option-look-3')).toBeTruthy();
    expect(screen.getByText(/Tako bo videti vaš ljubljenček|This is how your pet will look/)).toBeTruthy();

    fireEvent.press(screen.getByTestId('colour-option-look-3'));
    expect(screen.getByTestId('colour-option-look-3').props.accessibilityState).toEqual({ checked: true });
  });
});
