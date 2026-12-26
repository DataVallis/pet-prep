/** M6-C05 + M6-C04: the parent's »Naloge poglavja 2« card — vet check-up and holiday preparation. */
import { act, screen } from '@testing-library/react-native';

import { api } from '@/api/client';
import ChapterTasksCard from '@/components/parent/ChapterTasksCard';
import { i18n } from '@/i18n';
import { useAppStore } from '@/store/appStore';
import { renderWithQuery } from '@/test-utils/renderWithQuery';

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  return { ...actual, api: { ...actual.api, getPetChapters: jest.fn() } };
});
const getPetChapters = api.getPetChapters as jest.Mock;

const BASE = { chapter: 2, weeks_total: 8, ended: false, age_frozen: false, next: null, wish: null, reminders_enabled: true, ending: null };

async function flush() {
  for (let i = 0; i < 4; i += 1) {
    await act(async () => {
      await new Promise((resolve) => setTimeout(resolve, 0));
    });
  }
}

beforeEach(async () => {
  jest.clearAllMocks();
  await i18n.changeLanguage('sl');
  useAppStore.setState({ authToken: 'tok', bootStatus: 'ready', user: { id: 1, name: 'Starš', email: 'p@x.si', role: 'parent' } as never });
});

it('shows the stars of the vet check-up and the holiday preparation', async () => {
  getPetChapters.mockResolvedValue({ ...BASE, vet_checkup: { status: 'done', opens_at: '2027-01-31T10:00:00+00:00', stars: 2 }, holiday: { status: 'prepared', available: true, starts_on: '2027-02-08' } });
  renderWithQuery(<ChapterTasksCard petId={7} />);
  await flush();
  expect(screen.getByTestId('chapter-tasks-vet-done')).toHaveTextContent('Obisk pri veterinarju: Opravljen: 2 od 3 zvezdic.');
  expect(screen.getByTestId('chapter-tasks-holiday-prepared')).toHaveTextContent('Priprava na dopust: Otrok je pripravil varstvo.');
});

it('suggests announcing a holiday only when the parent can', async () => {
  getPetChapters.mockResolvedValue({ ...BASE, vet_checkup: { status: 'due', opens_at: '2027-01-31T10:00:00+00:00', stars: null }, holiday: { status: 'none', available: false, starts_on: null } });
  renderWithQuery(<ChapterTasksCard petId={7} />);
  await flush();
  expect(screen.getByTestId('chapter-tasks-vet-due')).toBeTruthy();
  expect(screen.queryByTestId('chapter-tasks-holiday-none')).toBeNull();
});

it('shows nothing outside chapter 2', async () => {
  getPetChapters.mockResolvedValue({ ...BASE, chapter: 1, vet_checkup: null, holiday: null });
  renderWithQuery(<ChapterTasksCard petId={7} />);
  await flush();
  expect(screen.queryByTestId('chapter-tasks-7')).toBeNull();
});

it('M6-C07b: chapter 3 shows the senior check-ups every two weeks', async () => {
  getPetChapters.mockResolvedValue({ ...BASE, chapter: 3, vet_checkup: { status: 'upcoming', opens_at: '2027-04-03T10:00:00+00:00', stars: 3, visits_done: 1, visits_total: 3 }, holiday: null });
  renderWithQuery(<ChapterTasksCard petId={7} />);
  await flush();
  expect(screen.getByText('Naloge poglavja 3')).toBeTruthy();
  expect(screen.getByTestId('chapter-tasks-vet-upcoming')).toHaveTextContent(/Opravljeni 1 od 3 \(vsaka dva tedna\)\. Naslednjega lahko otrok opravi od .+ naprej\./);
});
