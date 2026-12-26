/** M6-C05: the chapter-2 vet check-up — reader, scoring, the »just ate« wait and the child's visit. */
import { act, fireEvent, screen } from '@testing-library/react-native';

import { ApiError, api } from '@/api/client';
import { i18n } from '@/i18n';
import { readChapterSummary } from '@/modules/chapters/chapters';
import VetCheckupOverlay from '@/modules/vetCheckup/VetCheckupOverlay';
import { showVetCheckupNote } from '@/modules/vetCheckup/VetCheckupNote';
import { bagIsRight, minutesToWait, readVetCheckup, scoreOf, type VetCheckup } from '@/modules/vetCheckup/vetCheckup';
import { useAppStore } from '@/store/appStore';
import { renderWithQuery } from '@/test-utils/renderWithQuery';

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  return { ...actual, api: { ...actual.api, completeChildVetCheckup: jest.fn() } };
});
const completeChildVetCheckup = api.completeChildVetCheckup as jest.Mock;

const RAW = {
  status: 'due',
  opens_at: '2027-01-31T10:00:00+00:00',
  just_ate_until: null,
  stars: null,
  bag_options: ['leash', 'ball', 'booklet', 'blanket', 'treat', 'food_bowl'],
  bag: ['leash', 'booklet', 'treat'],
  steps: [
    { key: 'waiting', options: ['let_run', 'sit_close', 'meet_dogs'], right: 'sit_close' },
    { key: 'scale', options: ['push_on', 'skip', 'treat_lure'], right: 'treat_lure' },
    { key: 'ears_teeth', options: ['calm_voice', 'hold_down', 'scold'], right: 'calm_voice' },
    { key: 'vaccine', options: ['look_away', 'stroke_treat', 'leave_room'], right: 'stroke_treat' },
    { key: 'home', options: ['long_run', 'bath', 'rest_water'], right: 'rest_water' },
  ],
};
const checkup = readVetCheckup({ checkup: RAW }) as VetCheckup;

async function flush(times = 4) {
  for (let i = 0; i < times; i += 1) {
    await act(async () => {
      await new Promise((resolve) => setTimeout(resolve, 0));
    });
  }
}

beforeEach(async () => {
  jest.clearAllMocks();
  await i18n.changeLanguage('sl');
  useAppStore.setState({ authToken: 'tok', bootStatus: 'ready', user: { id: 5, name: 'Maja', email: null, role: 'child' } as never });
});

describe('vetCheckup helpers', () => {
  it('reads the card and refuses what it cannot show', () => {
    expect(checkup.steps).toHaveLength(5);
    expect(showVetCheckupNote(checkup)).toBe(true);
    expect(showVetCheckupNote(readVetCheckup({ checkup: { ...RAW, status: 'done', stars: 3 } }))).toBe(false);
    expect(readVetCheckup({ checkup: null })).toBeNull();
    expect(readVetCheckup({ checkup: { ...RAW, status: 'later' } })).toBeNull();
    expect(readVetCheckup({ checkup: { ...RAW, steps: [] } })).toBeNull();
  });

  it('scores like the server: bag + one point per step → stars', () => {
    const right = { waiting: 'sit_close', scale: 'treat_lure', ears_teeth: 'calm_voice', vaccine: 'stroke_treat', home: 'rest_water' };
    expect(bagIsRight(['treat', 'leash', 'booklet'], checkup.bag)).toBe(true);
    expect(bagIsRight(['treat', 'leash', 'booklet', 'ball'], checkup.bag)).toBe(false);
    expect(scoreOf(checkup, ['leash', 'booklet', 'treat'], right)).toEqual({ points: 6, stars: 3 });
    expect(scoreOf(checkup, ['leash'], { ...right, scale: 'skip' })).toEqual({ points: 4, stars: 2 });
    expect(scoreOf(checkup, ['leash'], { ...right, scale: 'skip', home: 'bath' })).toEqual({ points: 3, stars: 1 });
  });

  it('counts the »just ate« wait in whole minutes', () => {
    const now = Date.parse('2027-02-01T17:50:00Z');
    expect(minutesToWait('2027-02-01T18:20:00+00:00', now)).toBe(30);
    expect(minutesToWait('2027-02-01T17:50:30+00:00', now)).toBe(1);
    expect(minutesToWait('2027-02-01T17:40:00+00:00', now)).toBe(0);
    expect(minutesToWait(null, now)).toBe(0);
  });

  it('the parent summary carries the check-up', () => {
    const summary = readChapterSummary({ chapter: 2, vet_checkup: { status: 'done', opens_at: RAW.opens_at, stars: 2 } });
    expect(summary?.vet_checkup).toEqual({ status: 'done', opens_at: RAW.opens_at, stars: 2, visits_done: 1, visits_total: 1 });
    // M6-C07b: chapter 3 — three visits.
    const senior = readChapterSummary({ chapter: 3, vet_checkup: { status: 'upcoming', opens_at: RAW.opens_at, stars: 3, visits_done: 1, visits_total: 3 } });
    expect(senior?.vet_checkup).toMatchObject({ visits_done: 1, visits_total: 3 });
    expect(readChapterSummary({ chapter: 1 })?.vet_checkup).toBeNull();
  });
});

describe('VetCheckupOverlay', () => {
  it('teaches after the first pick and sends the first answers', async () => {
    completeChildVetCheckup.mockResolvedValue({ points: 5, checkup: { ...RAW, status: 'done', stars: 2 } });
    renderWithQuery(<VetCheckupOverlay checkup={checkup} onClose={jest.fn()} />);

    fireEvent.press(screen.getByTestId('vet-bag-leash'));
    fireEvent.press(screen.getByTestId('vet-bag-ball'));
    fireEvent.press(screen.getByTestId('vet-pack'));
    expect(screen.getByTestId('vet-bag-feedback')).toHaveTextContent('Skoraj. Potrebuješ povodec, potni list s cepljenji in priboljšek za pogum.');
    fireEvent.press(screen.getByTestId('vet-next'));
    expect(screen.getByTestId('vet-time-ok')).toHaveTextContent('Kuža v zadnji uri ni jedel. Zdaj je pravi čas.');
    fireEvent.press(screen.getByTestId('vet-go'));

    const picks = ['sit_close', 'skip', 'calm_voice', 'stroke_treat', 'rest_water'];
    checkup.steps.forEach((step, i) => {
      fireEvent.press(screen.getByTestId(`vet-${step.key}-${picks[i]}`));
      // A second pick changes nothing: the first one counts.
      fireEvent.press(screen.getByTestId(`vet-${step.key}-${step.options[0]}`));
      fireEvent.press(screen.getByTestId(i === checkup.steps.length - 1 ? 'vet-send' : 'vet-next'));
    });
    await flush();

    expect(completeChildVetCheckup).toHaveBeenCalledWith({
      packed: ['leash', 'ball'],
      answers: { waiting: 'sit_close', scale: 'skip', ears_teeth: 'calm_voice', vaccine: 'stroke_treat', home: 'rest_water' },
    });
    expect(screen.getByTestId('vet-done')).toHaveTextContent(/Pregled je končan!/);
    expect(screen.getByTestId('vet-stars').props.accessibilityLabel).toBe('2 od 3 zvezdic');
  });

  it('waits after a meal and says so when the server refuses', async () => {
    const until = new Date(Date.now() + 20 * 60_000).toISOString();
    renderWithQuery(<VetCheckupOverlay checkup={{ ...checkup, just_ate_until: until }} onClose={jest.fn()} />);
    fireEvent.press(screen.getByTestId('vet-bag-leash'));
    fireEvent.press(screen.getByTestId('vet-pack'));
    fireEvent.press(screen.getByTestId('vet-next'));
    expect(screen.getByTestId('vet-time-wait')).toHaveTextContent(/Kuža je pravkar jedel\. .* Pojdita čez 20 minut\./);
    expect(screen.getByTestId('vet-go')).toBeDisabled();
  });

  it('shows the refusal of the server', async () => {
    completeChildVetCheckup.mockRejectedValue(new ApiError('no', 422, { reason: 'pet_away', wait_until: null }));
    renderWithQuery(<VetCheckupOverlay checkup={checkup} onClose={jest.fn()} />);
    fireEvent.press(screen.getByTestId('vet-bag-leash'));
    fireEvent.press(screen.getByTestId('vet-pack'));
    fireEvent.press(screen.getByTestId('vet-next'));
    fireEvent.press(screen.getByTestId('vet-go'));
    checkup.steps.forEach((step, i) => {
      fireEvent.press(screen.getByTestId(`vet-${step.key}-${step.right}`));
      fireEvent.press(screen.getByTestId(i === checkup.steps.length - 1 ? 'vet-send' : 'vet-next'));
    });
    await flush();
    expect(screen.getByTestId('vet-error')).toHaveTextContent('Kuža zdaj ne more k veterinarju. Poskusi pozneje.');
  });

  it('M6-C07b: the senior check of chapter 3 has its own texts and no vaccination', () => {
    const senior = readVetCheckup({
      checkup: {
        ...RAW,
        chapter: 3,
        visit: 2,
        visits_total: 3,
        steps: [
          { key: 'waiting', options: ['let_run', 'sit_close', 'meet_dogs'], right: 'sit_close' },
          { key: 'senior_scale', options: ['jump_up', 'lift_gently', 'skip'], right: 'lift_gently' },
          { key: 'joints', options: ['calm_voice', 'pull_legs', 'scold'], right: 'calm_voice' },
          { key: 'ears_teeth', options: ['calm_voice', 'hold_down', 'scold'], right: 'calm_voice' },
          { key: 'senior_home', options: ['long_run', 'soft_bed', 'stairs_play'], right: 'soft_bed' },
        ],
      },
    }) as VetCheckup;
    expect(senior).toMatchObject({ chapter: 3, visit: 2, visits_total: 3 });
    expect(checkup).toMatchObject({ chapter: 2, visit: 1, visits_total: 1 });
    renderWithQuery(<VetCheckupOverlay checkup={senior} onClose={jest.fn()} />);
    expect(screen.getByText(/Starejši kuža gre k veterinarju vsaka dva tedna/)).toBeTruthy();
    fireEvent.press(screen.getByTestId('vet-bag-leash'));
    fireEvent.press(screen.getByTestId('vet-pack'));
    fireEvent.press(screen.getByTestId('vet-next'));
    fireEvent.press(screen.getByTestId('vet-go'));
    fireEvent.press(screen.getByTestId('vet-waiting-sit_close'));
    fireEvent.press(screen.getByTestId('vet-next'));
    expect(screen.getByText(/a starejšemu kužku skoki škodijo/)).toBeTruthy();
    expect(screen.getByTestId('vet-senior_scale-lift_gently')).toBeTruthy();
  });
});
