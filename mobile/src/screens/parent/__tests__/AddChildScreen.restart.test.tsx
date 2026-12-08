/**
 * M2-07 (PRODUCT_SPEC §7 »Po game overu«): after game over the parent picks a new pet for the
 * child (or a pet to join) and the app calls `POST /api/parent/children/{child}/new-pet` —
 * no PIN, the child is already signed in.
 */
import { act, fireEvent, screen } from '@testing-library/react-native';

import { ApiError, api } from '@/api/client';
import AddChildScreen, { ADD_CHILD_STRINGS as S } from '@/screens/parent/AddChildScreen';
import { useAppStore } from '@/store/appStore';
import { makeFamilyChild, makeFamilyDashboard, makeFamilyPet } from '@/test-utils/fixtures';
import { renderWithQuery } from '@/test-utils/renderWithQuery';
import { t } from '@/i18n';

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  return {
    ...actual,
    // The pre-trial picker; the M6-T03 trial picker: PetPickerStep.trial.test.tsx.
    TRIAL_BUILD: false,
    api: {
      ...actual.api,
      generatePin: jest.fn(),
      startNewPet: jest.fn(),
      getBreedCatalogue: jest.fn(),
      getParentDashboard: jest.fn(),
    },
  };
});

const startNewPet = api.startNewPet as jest.Mock;
const generatePin = api.generatePin as jest.Mock;
const getParentDashboard = api.getParentDashboard as jest.Mock;
const getBreedCatalogue = api.getBreedCatalogue as jest.Mock;

const DOG_CATALOGUE = {
  species: ['dog'],
  breeds: [
    { breed: 'mutt', slug: 'mutt', species: 'dog', premium: false, free_plan_allowed: true, challenge_allowed: false, label_key: 'breeds.mutt', search_keywords: ['mešanček'], sort_order: 0 },
    { breed: 'border_collie', slug: 'border-collie', species: 'dog', premium: true, free_plan_allowed: false, challenge_allowed: true, label_key: 'breeds.border_collie', search_keywords: ['border collie'], sort_order: 10 },
  ],
};

/** Luka's pet 7 went to the shelter; Ana's pet 8 is active. */
const LUKA = makeFamilyChild({ id: 2, name: 'Luka', pet_id: 7, devices: 1, contract_signed: true });
const ANA = makeFamilyChild({ id: 3, name: 'Ana', pet_id: 8, devices: 1, contract_signed: true });

async function flush() {
  await act(async () => {
    await jest.advanceTimersByTimeAsync(0);
  });
}

function renderRestart() {
  const onBack = jest.fn();
  renderWithQuery(<AddChildScreen onBack={onBack} child={LUKA} restart />);
  return onBack;
}

function newPetResponse(mode: 'new_pet' | 'join_pet', petId: number) {
  return { child_id: 2, mode, previous_pet_id: 7, pet: { id: petId } };
}

describe('AddChildScreen — new pet after game over (M2-07)', () => {
  beforeEach(() => {
    [startNewPet, generatePin, getParentDashboard, getBreedCatalogue].forEach((m) => m.mockReset());
    getBreedCatalogue.mockResolvedValue(DOG_CATALOGUE);
    jest.useFakeTimers();
    getParentDashboard.mockResolvedValue(
      makeFamilyDashboard(
        [LUKA, ANA],
        [
          makeFamilyPet({ id: 7, is_active: false, is_game_over: true, caretakers: [{ child_id: 2, contract_signed: true }] }),
          makeFamilyPet({ id: 8, caretakers: [{ child_id: 3, contract_signed: true }] }),
        ],
      ),
    );
    useAppStore.setState(useAppStore.getInitialState(), true);
  });

  afterEach(() => {
    jest.useRealTimers();
  });

  it('starts at the pet choice and creates the new pet without a PIN', async () => {
    startNewPet.mockResolvedValueOnce(newPetResponse('new_pet', 9));
    renderRestart();
    await flush();

    expect(screen.getByText(S.titleRestart)).toBeTruthy();
    fireEvent.press(screen.getByTestId('pet-option-new'));
    await flush();
    fireEvent.press(screen.getByTestId('plan-option-free'));
    fireEvent.press(screen.getByTestId('origin-option-adopted'));
    fireEvent.press(screen.getByTestId('age-option-puppy'));
    fireEvent.press(screen.getByTestId('dog-picker-confirm'));
    await flush();

    expect(startNewPet).toHaveBeenCalledWith({
      child_id: 2,
      pet_id: null,
      profile: { species: 'dog', breed: 'mutt', origin: 'adopted', age_stage: 'puppy', plan: 'free' },
    });
    expect(generatePin).not.toHaveBeenCalled();
    expect(screen.getByTestId('restart-done')).toBeTruthy();
    expect(screen.getByText(t('parent:addChild.restart.doneBody', { name: 'Luka' }))).toBeTruthy();
  });

  it('joins an active pet of the family', async () => {
    startNewPet.mockResolvedValueOnce(newPetResponse('join_pet', 8));
    renderRestart();
    await flush();

    expect(screen.queryByTestId('pet-option-7')).toBeNull(); // the shelter pet is not offered
    fireEvent.press(screen.getByTestId('pet-option-8'));
    await flush();

    expect(startNewPet).toHaveBeenCalledWith({ child_id: 2, pet_id: 8 });
    expect(screen.getByText(t('parent:addChild.restart.doneBodyJoin', { name: 'Luka' }))).toBeTruthy();
  });

  it('explains a refusal about the child and offers the way back', async () => {
    startNewPet.mockRejectedValueOnce(new ApiError('busy', 409, { reason: 'child_has_active_pet' }));
    const onBack = renderRestart();
    await flush();
    fireEvent.press(screen.getByTestId('pet-option-8'));
    await flush();

    expect(screen.getByTestId('restart-error')).toHaveTextContent(t('parent:addChild.restart.errors.child_has_active_pet', { name: 'Luka' }));
    fireEvent.press(screen.getByText(S.toDashboard));
    expect(onBack).toHaveBeenCalled();
  });

  it('retries after a server error', async () => {
    startNewPet.mockRejectedValueOnce(new ApiError('oops', 500, null)).mockResolvedValueOnce(newPetResponse('join_pet', 8));
    renderRestart();
    await flush();
    fireEvent.press(screen.getByTestId('pet-option-8'));
    await flush();

    expect(screen.getByTestId('restart-error')).toHaveTextContent(t('parent:addChild.restart.errors.server'));
    fireEvent.press(screen.getByTestId('restart-retry'));
    await flush();
    expect(startNewPet).toHaveBeenCalledTimes(2);
    expect(screen.getByTestId('restart-done')).toBeTruthy();
  });
});
