import { ApiError } from '@/api/client';
import {
  canWriteRealPet,
  formatDay,
  formatKg,
  mapRealPetError,
  parseDay,
  parseKg,
  parseMinutes,
  readChildRealPets,
  readRealPetDetail,
  readRealPetList,
  rowSubtitle,
  taskLabel,
  weightChange,
} from '@/modules/realPet/realPet';

describe('realPet readers', () => {
  it('reads the list and treats anything unreadable as off', () => {
    expect(readRealPetList(undefined)).toEqual({ enabled: false, pets: [], access: 'preview', subscription: null, products: [], assistant: false });
    expect(readRealPetList({ enabled: false, assistant: true, pets: [{ id: 1 }] })).toEqual({ enabled: false, pets: [], access: 'preview', subscription: null, products: [], assistant: false });
    const list = readRealPetList({ enabled: true, pets: [{ id: 3, species: 'cat', name: 'Mici', tasks_total: 5, tasks_done_today: 2, streak_days: 4, reminders_due: 1 }, { nope: true }] });
    expect(list.pets).toEqual([{ id: 3, species: 'cat', name: 'Mici', breedName: null, fromPetId: null, tasksTotal: 5, tasksDoneToday: 2, streakDays: 4, remindersDue: 1 }]);
  });

  it('reads the detail defensively', () => {
    const detail = readRealPetDetail({
      pet: {
        id: 7,
        species: 'dog',
        name: 'Max',
        today: '2026-12-14',
        tasks: [{ id: 1, kind: 'walk_morning', title: null, done: true, done_by: { id: 5, name: 'Maja', role: 'child' } }],
        streak_days: 2,
        reminders: [{ id: 9, kind: 'vaccination', next_due_on: '2027-12-12', repeat_days: 365, status: 'later' }, { id: 10, kind: 'weird', status: 'bogus' }],
        weights: [{ id: 1, type: 'weight', on_date: '2026-12-14', weight_grams: 12500 }],
        walks: { this_week_minutes: 40, last_week_minutes: 45, recent: [] },
        health_log: [],
      },
    });
    expect(detail?.tasks[0]).toMatchObject({ done: true, doneBy: { name: 'Maja' } });
    expect(detail?.reminders[1]).toMatchObject({ kind: 'other', status: 'none' });
    expect(detail?.walks.thisWeekMinutes).toBe(40);
    expect(readRealPetDetail({})).toBeNull();
  });

  it('reads the child view', () => {
    const view = readChildRealPets({ enabled: true, pets: [{ id: 1, name: 'Max', species: 'dog', tasks: [{ id: 2, kind: 'water', done: true, done_by_me: true }], streak_days: 0 }] });
    expect(view.pets[0].tasks[0]).toMatchObject({ done: true, doneByMe: true });
  });
});

describe('realPet helpers', () => {
  it('labels tasks: own title, translated preset, unknown kind', () => {
    expect(taskLabel({ kind: 'custom', title: 'Zobki' })).toBe('Zobki');
    expect(taskLabel({ kind: 'walk_morning', title: null })).toBe('Jutranji sprehod');
    expect(taskLabel({ kind: 'mystery', title: null })).toBe('Naloga');
  });

  it('parses and formats days', () => {
    expect(parseDay('')).toBeUndefined();
    expect(parseDay('15. 3. 2026')).toBe('2026-03-15');
    expect(parseDay('1.12.2026')).toBe('2026-12-01');
    expect(parseDay('2026-03-15')).toBe('2026-03-15');
    expect(parseDay('31. 2. 2026')).toBeNull();
    expect(parseDay('jutri')).toBeNull();
    expect(formatDay('2026-03-05')).toBe('5. 3. 2026');
    expect(formatDay(null)).toBe('');
  });

  it('parses weights and minutes in range', () => {
    expect(parseKg('12,5')).toBe(12500);
    expect(parseKg('0.35')).toBe(350);
    expect(parseKg('151')).toBeNull();
    expect(parseKg('abc')).toBeNull();
    expect(parseMinutes('45')).toBe(45);
    expect(parseMinutes('0')).toBeNull();
    expect(parseMinutes('601')).toBeNull();
    expect(formatKg(12500, 'sl')).toBe('12,5');
    expect(formatKg(12000, 'en')).toBe('12');
  });

  it('computes the weight change and the row subtitle', () => {
    const w = (id: number, g: number) => ({ id, type: 'weight' as const, onDate: '', weightGrams: g, minutes: null, kind: null, title: null, note: null, by: null });
    expect(weightChange([w(2, 12500), w(1, 12000)])).toBe(500);
    expect(weightChange([w(1, 12000)])).toBeNull();
    expect(rowSubtitle([])).toBe('Dobili ste pravega psa ali muco? Vpišite ga tukaj.');
    expect(rowSubtitle([{ id: 1, species: 'dog', name: 'Max', breedName: null, fromPetId: null, tasksTotal: 5, tasksDoneToday: 3, streakDays: 0, remindersDue: 0 }])).toBe('Danes opravljeno 3 od 5');
  });

  it('maps server errors', () => {
    expect(mapRealPetError(new Error('network'))).toBe('offline');
    expect(mapRealPetError(new ApiError('x', 403, { reason: 'real_pet_unavailable' }))).toBe('unavailable');
    expect(mapRealPetError(new ApiError('x', 422, { reason: 'too_many_pets' }))).toBe('too_many_pets');
    expect(mapRealPetError(new ApiError('x', 500, {}))).toBe('failed');
  });
});

describe('M6-P05 subscription', () => {
  it('reads access, subscription and products; an older server is a preview', () => {
    expect(readRealPetList({ enabled: true, pets: [] })).toMatchObject({ access: 'preview', subscription: null, products: [] });
    const l = readRealPetList({
      enabled: true,
      access: 'lapsed',
      subscription: { product_id: 'm', expires_at: '2027-01-14T09:00:00+00:00', will_renew: false, active: false },
      products: ['m', 7, ''],
      pets: [],
    });
    expect(l).toMatchObject({ access: 'lapsed', subscription: { productId: 'm', willRenew: false, active: false }, products: ['m'] });
    expect(canWriteRealPet(l)).toBe(false);
    expect(canWriteRealPet({ access: 'subscribed' })).toBe(true);
    expect(mapRealPetError(new ApiError('x', 403, { reason: 'real_pet_subscription_required' }))).toBe('subscription_required');
  });
});

