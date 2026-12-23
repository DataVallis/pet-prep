/** M6-N03 — the parent's holiday card: announce with two steppers, cancel, end now, hidden when not offered. */
import { fireEvent, screen, waitFor } from '@testing-library/react-native';

import { api } from '@/api/client';
import HolidayCard from '@/components/parent/HolidayCard';
import { renderWithQuery } from '@/test-utils/renderWithQuery';

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  return { ...actual, api: { ...actual.api, getPetHoliday: jest.fn(), planPetHoliday: jest.fn(), cancelPetHoliday: jest.fn() } };
});

const get = api.getPetHoliday as jest.Mock;
const plan = api.planPetHoliday as jest.Mock;
const cancel = api.cancelPetHoliday as jest.Mock;
const EMPTY = { available: true, days_left: 4, earliest: '2026-12-30', latest: '2027-02-27', max_days: 14, holiday: null };
const PLANNED = { ...EMPTY, days_left: 0, holiday: { starts_on: '2026-12-31', ends_on: '2027-01-03', days: 4, status: 'planned', sitter: null, prepared: false } };

beforeEach(() => jest.clearAllMocks());

const render = () => renderWithQuery(<HolidayCard petId={7} petName="Luna" enabled />);

it('announces a holiday within the allowed days and dates', async () => {
  get.mockResolvedValue(EMPTY);
  plan.mockResolvedValue(PLANNED);
  render();
  fireEvent.press(await screen.findByTestId('holiday-7-plan'));

  expect(screen.getByTestId('holiday-7-start-less').props.accessibilityState).toEqual({ disabled: true });
  fireEvent.press(screen.getByTestId('holiday-7-start-more'));
  fireEvent.press(screen.getByTestId('holiday-7-days-more'));
  expect(screen.getByTestId('holiday-7-days-value').props.children).toBe('4');
  expect(screen.getByTestId('holiday-7-days-more').props.accessibilityState).toEqual({ disabled: true });
  fireEvent.press(screen.getByTestId('holiday-7-save'));

  await screen.findByTestId('holiday-7-status');
  expect(plan).toHaveBeenCalledWith(7, { starts_on: '2026-12-31', ends_on: '2027-01-03' });
});

it('shows who looks after the pet and cancels', async () => {
  get.mockResolvedValue({ ...PLANNED, holiday: { ...PLANNED.holiday, prepared: true, sitter: 'grandparents' } });
  cancel.mockResolvedValue(EMPTY);
  render();
  expect((await screen.findByTestId('holiday-7-status')).props.children).toContain('Babica in dedek');
  fireEvent.press(screen.getByTestId('holiday-7-cancel'));
  await screen.findByTestId('holiday-7-plan');
  expect(cancel).toHaveBeenCalledWith(7);
});

it('says so when the server refuses', async () => {
  get.mockResolvedValue(EMPTY);
  plan.mockRejectedValue(new Error('offline'));
  render();
  fireEvent.press(await screen.findByTestId('holiday-7-plan'));
  fireEvent.press(screen.getByTestId('holiday-7-save'));
  expect(await screen.findByTestId('holiday-7-error')).toBeTruthy();
});

it('shows nothing when it is not offered', async () => {
  get.mockResolvedValue({ ...EMPTY, available: false });
  render();
  await waitFor(() => expect(get).toHaveBeenCalled());
  expect(screen.queryByTestId('holiday-7')).toBeNull();
});

it('says that a pet the parent stopped himself stays stopped after the holiday', async () => {
  get.mockResolvedValue({ ...PLANNED, holiday: { ...PLANNED.holiday, status: 'active', resumes: false } });
  render();
  expect(await screen.findByTestId('holiday-7-stays-stopped')).toBeTruthy();
});
