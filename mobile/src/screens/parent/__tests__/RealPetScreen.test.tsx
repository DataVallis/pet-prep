/** M6-P03 »Moj pravi ljubljenček«: intro → »Dobili smo …« → add; tick, reminder done, weight, walk; switch off. */
import { act, fireEvent, screen } from '@testing-library/react-native';

import { ApiError, api } from '@/api/client';
import RealPetScreen from '@/screens/parent/RealPetScreen';
import ChildRealPetSheet from '@/modules/realPet/ChildRealPetSheet';
import { renderWithQuery } from '@/test-utils/renderWithQuery';

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  return {
    ...actual,
    api: {
      ...actual.api,
      getRealPets: jest.fn(),
      getRealPet: jest.fn(),
      createRealPet: jest.fn(),
      setRealPetTask: jest.fn(),
      completeRealPetReminder: jest.fn(),
      addRealPetEntry: jest.fn(),
      updateRealPet: jest.fn(),
      getChildRealPets: jest.fn(),
      setChildRealPetTask: jest.fn(),
    },
  };
});

jest.mock('@/modules/purchases', () => {
  const actual = jest.requireActual<typeof import('@/modules/purchases')>('@/modules/purchases');
  return {
    ...actual,
    usePurchasesStatus: () => 'ready',
    fetchSubscriptionProducts: jest.fn(),
    purchaseStoreProduct: jest.fn(),
    restorePurchases: jest.fn(),
  };
});

const m = api as unknown as Record<string, jest.Mock>;
// eslint-disable-next-line @typescript-eslint/no-require-imports
const purchases = require('@/modules/purchases') as Record<string, jest.Mock>;
jest.setTimeout(20_000);

async function flush() {
  for (let i = 0; i < 4; i += 1) {
    await act(async () => {
      await new Promise((resolve) => setTimeout(resolve, 0));
    });
  }
}

const detail = (over: Record<string, unknown> = {}) => ({
  pet: {
    id: 7,
    species: 'dog',
    name: 'Max',
    today: '2026-12-14',
    tasks: [
      { id: 1, kind: 'walk_morning', title: null, done: false, done_by: null },
      { id: 2, kind: 'custom', title: 'Zobki', done: true, done_by: { id: 5, name: 'Maja', role: 'child' } },
    ],
    streak_days: 3,
    reminders: [{ id: 9, kind: 'vaccination', title: null, next_due_on: '2026-12-10', repeat_days: 365, note: null, status: 'overdue' }],
    weights: [],
    walks: { this_week_minutes: 40, last_week_minutes: 45, recent: [] },
    health_log: [],
    ...over,
  },
});

beforeEach(() => {
  Object.values(m).forEach((fn) => typeof fn?.mockReset === 'function' && fn.mockReset());
});

describe('RealPetScreen', () => {
  it('says the area is off for the family', async () => {
    m.getRealPets.mockResolvedValue({ enabled: false, pets: [] });
    renderWithQuery(<RealPetScreen onBack={jest.fn()} />);
    await flush();
    expect(screen.getByTestId('real-pet-unavailable')).toBeTruthy();
  });

  it('adds the first real pet after »Dobili smo …« and refuses a bad date', async () => {
    m.getRealPets.mockResolvedValueOnce({ enabled: true, pets: [] }).mockResolvedValue({ enabled: true, pets: [{ id: 7, name: 'Max', species: 'dog' }] });
    m.createRealPet.mockResolvedValue(detail());
    m.getRealPet.mockResolvedValue(detail());
    renderWithQuery(<RealPetScreen onBack={jest.fn()} />);
    await flush();

    expect(screen.getByTestId('real-pet-intro')).toBeTruthy();
    fireEvent.press(screen.getByTestId('real-pet-got'));
    fireEvent.press(screen.getByTestId('real-pet-species-cat'));
    fireEvent.changeText(screen.getByTestId('real-pet-name'), '  Mici ');
    fireEvent.changeText(screen.getByTestId('real-pet-birth'), '31. 2. 2026');
    fireEvent.press(screen.getByTestId('real-pet-save'));
    await flush();
    expect(m.createRealPet).not.toHaveBeenCalled();
    expect(screen.getByTestId('real-pet-error')).toBeTruthy();

    fireEvent.changeText(screen.getByTestId('real-pet-birth'), '1. 3. 2026');
    fireEvent.press(screen.getByTestId('real-pet-save'));
    await flush();
    expect(m.createRealPet).toHaveBeenCalledWith({ species: 'cat', name: 'Mici', breed_name: null, birth_date: '2026-03-01' });
    expect(screen.getByTestId('real-pet-detail-7')).toBeTruthy();
  });

  it('shows today, ticks a task, marks a reminder done and logs weight and a walk', async () => {
    m.getRealPets.mockResolvedValue({ enabled: true, pets: [{ id: 7, name: 'Max', species: 'dog' }] });
    m.getRealPet.mockResolvedValue(detail());
    m.setRealPetTask.mockResolvedValue(detail());
    m.completeRealPetReminder.mockResolvedValue(detail({ reminders: [] }));
    m.addRealPetEntry.mockResolvedValue(detail({ weights: [{ id: 3, type: 'weight', on_date: '2026-12-14', weight_grams: 12500 }] }));
    renderWithQuery(<RealPetScreen onBack={jest.fn()} />);
    await flush();

    expect(screen.getByText('Opravil/a: Maja')).toBeTruthy();
    expect(screen.getByTestId('real-pet-streak').props.children).toBe('3 dnevi zapored vse opravljeno');
    fireEvent.press(screen.getByTestId('real-pet-task-1'));
    await flush();
    expect(m.setRealPetTask).toHaveBeenCalledWith(7, 1, true);

    fireEvent.press(screen.getByTestId('real-pet-reminder-done-9'));
    await flush();
    expect(m.completeRealPetReminder).toHaveBeenCalledWith(7, 9);

    fireEvent.changeText(screen.getByTestId('real-pet-weight-input'), 'abc');
    fireEvent.press(screen.getByTestId('real-pet-weight-input-add'));
    expect(m.addRealPetEntry).not.toHaveBeenCalled();
    fireEvent.changeText(screen.getByTestId('real-pet-weight-input'), '12,5');
    fireEvent.press(screen.getByTestId('real-pet-weight-input-add'));
    await flush();
    expect(m.addRealPetEntry).toHaveBeenCalledWith(7, { type: 'weight', weight_grams: 12500 });

    fireEvent.changeText(screen.getByTestId('real-pet-walk-input'), '30');
    fireEvent.press(screen.getByTestId('real-pet-walk-input-add'));
    await flush();
    expect(m.addRealPetEntry).toHaveBeenLastCalledWith(7, { type: 'walk', minutes: 30 });
  });

  it('M6-P04: switches the phone reminders for the pet off', async () => {
    m.getRealPets.mockResolvedValue({ enabled: true, pets: [{ id: 7, name: 'Max', species: 'dog' }] });
    m.getRealPet.mockResolvedValue(detail());
    m.updateRealPet.mockResolvedValue(detail({ reminders_enabled: false }));
    renderWithQuery(<RealPetScreen onBack={jest.fn()} />);
    await flush();

    expect(screen.getByTestId('real-pet-push-switch').props.value).toBe(true);
    fireEvent(screen.getByTestId('real-pet-push-switch'), 'valueChange', false);
    await flush();
    expect(m.updateRealPet).toHaveBeenCalledWith(7, { reminders_enabled: false });
    expect(screen.getByTestId('real-pet-push-switch').props.value).toBe(false);
    expect(screen.getByText('Opomniki so izklopljeni')).toBeTruthy();
  });

  it('M6-P06: »Dobili smo …« at the certificate opens the form pre-filled from the virtual pet, once', async () => {
    m.getRealPets
      .mockResolvedValueOnce({ enabled: true, pets: [{ id: 3, name: 'Luna', species: 'dog' }] })
      .mockResolvedValue({ enabled: true, pets: [{ id: 3, name: 'Luna', species: 'dog' }, { id: 7, name: 'Max', species: 'cat', from_pet_id: 41 }] });
    m.createRealPet.mockResolvedValue(detail());
    m.getRealPet.mockResolvedValue(detail());
    renderWithQuery(<RealPetScreen onBack={jest.fn()} prefill={{ fromPetId: 41, species: 'cat', breedName: 'Maine Coon' }} />);
    await flush();

    expect(screen.queryByTestId('real-pet-intro')).toBeNull();
    expect(screen.getByTestId('real-pet-prefill')).toBeTruthy();
    expect(screen.getByTestId('real-pet-breed').props.value).toBe('Maine Coon');
    fireEvent.changeText(screen.getByTestId('real-pet-name'), 'Max');
    fireEvent.press(screen.getByTestId('real-pet-save'));
    await flush();
    expect(m.createRealPet).toHaveBeenCalledWith({ species: 'cat', name: 'Max', breed_name: 'Maine Coon', birth_date: null, from_pet_id: 41 });
    expect(screen.queryByTestId('real-pet-add')).toBeNull();
  });

  it('M6-P05: read-only without a subscription; buying waits for the server, then the data opens', async () => {
    const locked = { enabled: true, access: 'subscription_required', subscription: null, products: ['petprep_real_pet_monthly'], pets: [] };
    m.getRealPets
      .mockResolvedValueOnce(locked)
      .mockResolvedValue({ ...locked, access: 'subscribed', subscription: { product_id: 'petprep_real_pet_monthly', expires_at: '2027-01-14T09:00:00+00:00', will_renew: true, active: true } });
    // Google answers with `<subscription_id>:<base_plan_id>` — it still matches the server's plain id (M6-A05).
    purchases.fetchSubscriptionProducts.mockResolvedValue([{ identifier: 'petprep_real_pet_monthly:monthly', title: 'Mesečno', priceString: '5,99 €' }]);
    purchases.purchaseStoreProduct.mockResolvedValue({ status: 'success', transactionId: 'tx', productId: 'petprep_real_pet_monthly' });
    renderWithQuery(<RealPetScreen onBack={jest.fn()} />);
    await flush();

    expect(screen.getByTestId('real-pet-subscription')).toBeTruthy();
    expect(screen.queryByTestId('real-pet-intro')).toBeNull();
    expect(purchases.fetchSubscriptionProducts).toHaveBeenCalledWith(['petprep_real_pet_monthly']);
    fireEvent.press(screen.getByTestId('real-pet-subscribe-petprep_real_pet_monthly:monthly'));
    await flush();
    expect(purchases.purchaseStoreProduct).toHaveBeenCalled();
    expect(screen.queryByTestId('real-pet-subscription')).toBeNull();
    expect(screen.getByTestId('real-pet-subscription-until').props.children).toBe('Naročnina velja do 14. 1. 2027.');
    expect(screen.getByTestId('real-pet-intro')).toBeTruthy();
  });

  it('shows the server refusal', async () => {
    m.getRealPets.mockResolvedValue({ enabled: true, pets: [{ id: 7, name: 'Max', species: 'dog' }] });
    m.getRealPet.mockResolvedValue(detail());
    m.addRealPetEntry.mockRejectedValue(new ApiError('x', 422, { reason: 'too_many_entries' }));
    renderWithQuery(<RealPetScreen onBack={jest.fn()} />);
    await flush();
    fireEvent.changeText(screen.getByTestId('real-pet-walk-input'), '30');
    fireEvent.press(screen.getByTestId('real-pet-walk-input-add'));
    await flush();
    expect(screen.getByText('Za danes je vpisov dovolj.')).toBeTruthy();
  });
});

describe('ChildRealPetSheet', () => {
  it('lets the child tick a task and explains someone else\'s tick', async () => {
    const view = (done: boolean) => ({
      enabled: true,
      pets: [{ id: 7, name: 'Max', species: 'dog', streak_days: 0, tasks: [{ id: 1, kind: 'water', done, done_by_me: done }, { id: 2, kind: 'play', done: true, done_by_me: false }] }],
    });
    m.getChildRealPets.mockResolvedValue(view(false));
    m.setChildRealPetTask.mockResolvedValue(view(true));
    renderWithQuery(<ChildRealPetSheet visible onClose={jest.fn()} />);
    await flush();

    fireEvent.press(screen.getByTestId('child-real-pet-task-1'));
    await flush();
    expect(m.setChildRealPetTask).toHaveBeenCalledWith(7, 1, true);

    fireEvent.press(screen.getByTestId('child-real-pet-task-2'));
    expect(m.setChildRealPetTask).toHaveBeenCalledTimes(1);
    expect(screen.getByTestId('child-real-pet-error')).toBeTruthy();
  });

  it('M6-P05: says ticking is paused (never a word about buying) when the family\'s subscription is not running', async () => {
    m.getChildRealPets.mockResolvedValue({
      enabled: true,
      can_tick: false,
      pets: [{ id: 7, name: 'Max', species: 'dog', streak_days: 0, tasks: [{ id: 1, kind: 'water', done: false, done_by_me: false }] }],
    });
    renderWithQuery(<ChildRealPetSheet visible onClose={jest.fn()} />);
    await flush();

    expect(screen.getByTestId('child-real-pet-paused').props.children).toBe('Odkljukavanje je trenutno ustavljeno. Vprašaj starša.');
    fireEvent.press(screen.getByTestId('child-real-pet-task-1'));
    expect(m.setChildRealPetTask).not.toHaveBeenCalled();
  });
});
