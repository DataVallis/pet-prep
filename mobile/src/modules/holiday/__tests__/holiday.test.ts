import { addDays, readChildHoliday, readParentHoliday } from '@/modules/holiday/holiday';

it('reads the child’s holiday; unknown items, sitters and states never reach the screen', () => {
  const raw = { starts_on: '2026-12-30', ends_on: '2027-01-02', status: 'planned', sitter: 'alien', prepared: false, bag: ['food', 'rocket', 'toy'] };
  expect(readChildHoliday({ holiday: raw })).toEqual({ ...raw, sitter: null, bag: ['food', 'toy'] });
  expect(readChildHoliday({ holiday: { ...raw, status: 'cancelled' } })).toBeNull();
  expect(readChildHoliday({ holiday: null })).toBeNull();
  expect(readChildHoliday(undefined)).toBeNull();
});

it('reads the parent’s card', () => {
  const card = { available: true, days_left: 14, earliest: '2026-12-24', latest: '2027-02-21', max_days: 14, holiday: null };
  expect(readParentHoliday(card)).toEqual({ available: true, days_left: 14, earliest: '2026-12-24', latest: '2027-02-21', holiday: null });
  expect(readParentHoliday({ ...card, earliest: 'soon' })).toBeNull();
});

it('adds calendar days over a year and a clock change', () => {
  expect(addDays('2026-12-30', 3)).toBe('2027-01-02');
  expect(addDays('2027-03-27', 2)).toBe('2027-03-29');
  expect(addDays('2027-01-01', -1)).toBe('2026-12-31');
});
