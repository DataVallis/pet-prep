/** M6-C08: the parent's closing screen — the story, four paths, the final step, opening from the dashboard. */
import { act, fireEvent, screen } from '@testing-library/react-native';

import { ApiError, api } from '@/api/client';
import { i18n } from '@/i18n';
import { familyFromDashboard, type FamilyChild } from '@/modules/family/family';
import ParentDashboardScreen from '@/screens/parent/ParentDashboardScreen';
import StoryScreen from '@/screens/parent/StoryScreen';
import { useAppStore } from '@/store/appStore';
import { makeFamilyPet, makeScoredChild, makeScoredDashboard, makeStory, makeStoryPage } from '@/test-utils/fixtures';
import { renderWithQuery } from '@/test-utils/renderWithQuery';

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  return {
    ...actual,
    api: {
      ...actual.api,
      getPetStory: jest.fn(),
      chooseStoryPath: jest.fn(),
      markStoryOpened: jest.fn(),
      getPetChapters: jest.fn(),
      getParentDashboard: jest.fn(),
      getChildReport: jest.fn(() => new Promise(() => undefined)),
      getPetActivities: jest.fn(() => new Promise(() => undefined)),
    },
  };
});
jest.mock('@/hooks/usePetChannels', () => ({ usePetChannels: jest.fn() }));

const getPetStory = api.getPetStory as jest.Mock;
const chooseStoryPath = api.chooseStoryPath as jest.Mock;
const markStoryOpened = api.markStoryOpened as jest.Mock;
const getPetChapters = api.getPetChapters as jest.Mock;
const getParentDashboard = api.getParentDashboard as jest.Mock;

jest.setTimeout(20_000);

async function flush(times = 6) {
  for (let i = 0; i < times; i += 1) {
    await act(async () => {
      await new Promise((resolve) => setTimeout(resolve, 0));
    });
  }
}

type Brief = ReturnType<typeof makeFamilyPet>['story'];
const brief = (o: Partial<Brief> = {}): Brief => ({ status: 'available', auto_open: false, path: null, path_at: null, ...o });
const MAJA = makeScoredChild({ id: 2, name: 'Maja', pet_id: 7 });
const LUKA = makeScoredChild({ id: 3, name: 'Luka', pet_id: 7 });

function dashboard(kids: FamilyChild[], story: Brief = brief()) {
  return makeScoredDashboard(kids, [makeFamilyPet({ id: 7, name: 'Luna', story, caretakers: kids.map((k) => ({ child_id: k.id, contract_signed: true })) })]);
}

async function renderStory(page: unknown = makeStoryPage(), kids: FamilyChild[] = [MAJA], props: Partial<React.ComponentProps<typeof StoryScreen>> = {}) {
  getPetStory.mockResolvedValue(page);
  const family = familyFromDashboard(dashboard(kids) as never)!;
  const handlers = { onBack: jest.fn(), onOpenRealPet: jest.fn(), onOpenChild: jest.fn(), onAddChild: jest.fn(), onNewPet: jest.fn() };
  renderWithQuery(<StoryScreen pet={family.pets[0]} family={family} {...handlers} {...props} />);
  await flush();
  return handlers;
}

beforeEach(async () => {
  jest.clearAllMocks();
  await i18n.changeLanguage('sl');
  useAppStore.setState(useAppStore.getInitialState(), true);
  useAppStore.setState({ authToken: 'tok', bootStatus: 'ready', user: { id: 1, name: 'Starš', email: 'p@x.si', role: 'parent' } as never });
  getPetChapters.mockResolvedValue({ chapter: 1, weeks_total: 12, ended: true, next: null });
  markStoryOpened.mockResolvedValue({});
});

describe('StoryScreen', () => {
  it('shows the story and saves a changeable path at once', async () => {
    const handlers = await renderStory();
    expect(screen.getByText('Vajina zgodba')).toBeTruthy();
    expect(screen.getByText('87 dni skupaj')).toBeTruthy();
    expect(screen.getByTestId('story-growth')).toBeTruthy();
    expect(screen.getByText('Certifikat: Maja')).toBeTruthy();
    expect(screen.queryByTestId('story-shared')).toBeNull();
    expect(markStoryOpened).not.toHaveBeenCalled();

    chooseStoryPath.mockResolvedValue(makeStoryPage({ path: 'real_pet' }));
    fireEvent.press(screen.getByTestId('story-path-real_pet'));
    await flush();
    expect(chooseStoryPath).toHaveBeenCalledWith(7, { path: 'real_pet', confirmed: false });
    expect(screen.getByTestId('story-path-real_pet-chosen')).toBeTruthy();
    fireEvent.press(screen.getByTestId('story-open-real-pet'));
    expect(handlers.onOpenRealPet).toHaveBeenCalled();
  });

  it('»Še vadimo« offers the next chapter (while the server does) and a sibling', async () => {
    getPetChapters.mockResolvedValue({ chapter: 1, weeks_total: 12, ended: true, next: { chapter: 2, status: 'available', product_id: 'petprep_chapter_2', weeks_total: 8 } });
    const handlers = await renderStory(makeStoryPage({ path: 'keep_practising' }));
    fireEvent.press(screen.getByTestId('story-next-chapter'));
    expect(handlers.onOpenChild).toHaveBeenCalledWith(2);
    fireEvent.press(screen.getByTestId('story-add-child'));
    expect(handlers.onAddChild).toHaveBeenCalled();
  });

  it('the final path: talk first, all children, paid chapters, the tick, then the memories', async () => {
    const handlers = await renderStory(makeStoryPage({ unstarted_chapters: [2, 3], story: makeStory({ children_count: 2 }) }), [MAJA, LUKA]);
    expect(screen.getByText('Vaša zgodba')).toBeTruthy();
    expect(screen.getByTestId('story-shared')).toHaveTextContent(/Maja, Luka/);

    fireEvent.press(screen.getByTestId('story-path-finished'));
    expect(chooseStoryPath).not.toHaveBeenCalled();
    expect(screen.getByTestId('story-finish-talk')).toHaveTextContent(/pogovorite z otroki/);
    expect(screen.getByText(/za vse otroke: Maja, Luka/)).toBeTruthy();
    expect(screen.getByText(/Plačani poglavji 2 \+ 3/)).toBeTruthy();
    fireEvent.press(screen.getByTestId('story-finish-confirm'));
    expect(chooseStoryPath).not.toHaveBeenCalled(); // needs the tick

    // »Not yet« goes back and forgets the tick.
    fireEvent.press(screen.getByTestId('story-finish-understand'));
    fireEvent.press(screen.getByTestId('story-finish-cancel'));
    fireEvent.press(screen.getByTestId('story-path-finished'));
    expect(screen.getByTestId('story-finish-understand').props.accessibilityState).toEqual({ checked: false });

    chooseStoryPath.mockResolvedValue(makeStoryPage({ status: 'finished', path: 'finished', story: makeStory({ in_memories: true, finished_at: '2027-01-06T10:00:00+01:00' }) }));
    fireEvent.press(screen.getByTestId('story-finish-understand'));
    fireEvent.press(screen.getByTestId('story-finish-confirm'));
    await flush();
    expect(chooseStoryPath).toHaveBeenCalledWith(7, { path: 'finished', confirmed: true });
    expect(screen.getByTestId('story-finished')).toBeTruthy();
    expect(screen.queryByTestId('story-paths')).toBeNull();
    fireEvent.press(screen.getByTestId('story-new-pet-2'));
    expect(handlers.onNewPet).toHaveBeenCalledWith(expect.objectContaining({ id: 2 }));
  });

  it('a refused choice says why and keeps the paths; no real-pet button without the area', async () => {
    await renderStory(makeStoryPage({ path: 'real_pet' }), [MAJA], { onOpenRealPet: undefined });
    expect(screen.queryByTestId('story-open-real-pet')).toBeNull();
    chooseStoryPath.mockRejectedValue(new ApiError('x', 422, { reason: 'not_available' }));
    fireEvent.press(screen.getByTestId('story-path-enough'));
    await flush();
    expect(screen.getByTestId('story-choose-error')).toHaveTextContent(/Osvežite pregled/);
    expect(screen.getByTestId('story-path-real_pet-chosen')).toBeTruthy();
  });

  it('load error → retry; switched off → a plain note', async () => {
    getPetStory.mockRejectedValueOnce(new Error('offline'));
    const family = familyFromDashboard(dashboard([MAJA]) as never)!;
    renderWithQuery(
      <StoryScreen pet={family.pets[0]} family={family} onBack={jest.fn()} onOpenChild={jest.fn()} onAddChild={jest.fn()} onNewPet={jest.fn()} />,
    );
    await flush();
    expect(screen.getByTestId('story-error')).toBeTruthy();
    getPetStory.mockResolvedValue(makeStoryPage({ status: 'unavailable', story: null }));
    fireEvent.press(screen.getByText(i18n.t('story:retry')));
    await flush();
    expect(screen.getByTestId('story-unavailable')).toBeTruthy();
  });
});

describe('ParentDashboardScreen — »Vajina zgodba«', () => {
  it('opens by itself once after the last chapter and tells the server', async () => {
    getParentDashboard.mockResolvedValue(dashboard([MAJA], brief({ auto_open: true })));
    getPetStory.mockResolvedValue(makeStoryPage({ auto_open: true }));
    markStoryOpened.mockRejectedValue(new Error('offline')); // even when the report fails
    renderWithQuery(<ParentDashboardScreen />);
    await flush();
    expect(screen.getByTestId('story-screen')).toBeTruthy();
    expect(markStoryOpened).toHaveBeenCalledTimes(1);
    fireEvent.press(screen.getByTestId('story-back'));
    await flush();
    expect(screen.queryByTestId('story-screen')).toBeNull();
    expect(screen.getByTestId('child-card-2')).toBeTruthy();
  });

  it('never by itself after chapter 1: the button is in the child detail', async () => {
    getParentDashboard.mockResolvedValue(dashboard([MAJA]));
    getPetStory.mockResolvedValue(makeStoryPage());
    renderWithQuery(<ParentDashboardScreen />);
    await flush();
    expect(screen.queryByTestId('story-screen')).toBeNull();
    fireEvent.press(screen.getByTestId('child-details-2'));
    await flush();
    expect(screen.getByText('Zaključi zgodbo')).toBeTruthy();
    fireEvent.press(screen.getByTestId('detail-story-open'));
    await flush();
    expect(screen.getByTestId('story-screen')).toBeTruthy();
    fireEvent.press(screen.getByTestId('story-back'));
    await flush();
    expect(screen.getByTestId('detail-story')).toBeTruthy(); // back to the child
  });

  it('a finished story: a calm card without a light, memories and a new pet', async () => {
    getParentDashboard.mockResolvedValue(dashboard([MAJA], brief({ status: 'finished', path: 'finished' })));
    getPetStory.mockResolvedValue(makeStoryPage({ status: 'finished', path: 'finished', story: makeStory({ in_memories: true }) }));
    renderWithQuery(<ParentDashboardScreen />);
    await flush();
    expect(screen.getByTestId('child-story-finished-2')).toBeTruthy();
    expect(screen.queryByTestId('child-score-2')).toBeNull();
    expect(screen.queryByTestId('child-light-2-green')).toBeNull();
    expect(screen.getByTestId('child-restart-button-2')).toBeTruthy();
    fireEvent.press(screen.getByTestId('child-story-open-2'));
    await flush();
    expect(screen.getByTestId('story-finished')).toBeTruthy();
  });
});
