/** M6-C08: the child's »Vajina zgodba« / »Spomini« — over the HUD and instead of the lock. */
import { act, fireEvent, screen } from '@testing-library/react-native';
import { Linking } from 'react-native';

import { api } from '@/api/client';
import { i18n } from '@/i18n';
import ChildHudScreen from '@/screens/ChildHudScreen';
import ChildMemoriesScreen from '@/screens/ChildMemoriesScreen';
import LockedScreen, { LOCKED_STRINGS } from '@/screens/LockedScreen';
import { useAppStore } from '@/store/appStore';
import { makeLiveChildState, makePet, makeStory } from '@/test-utils/fixtures';
import { findHudSettingsRow, pressHudSettingsRow } from '@/test-utils/hudSettings';
import { renderWithQuery } from '@/test-utils/renderWithQuery';

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  return { ...actual, api: { ...actual.api, getChildPet: jest.fn(), getChildStories: jest.fn(), syncSteps: jest.fn(), logout: jest.fn() } };
});
jest.mock('@/hooks/usePetWebSocket', () => ({ usePetWebSocket: jest.fn() }));
jest.mock('@/modules/push/pushPrompt', () => ({ maybeAskForPush: jest.fn(() => Promise.resolve('skipped')) }));

jest.setTimeout(20_000);

const getChildPet = api.getChildPet as jest.Mock;
const getChildStories = api.getChildStories as jest.Mock;
const FINISHED = makeStory({ in_memories: true, finished_at: '2027-01-06T10:00:00+01:00' });

async function flush(times = 6) {
  for (let i = 0; i < times; i += 1) {
    await act(async () => {
      await new Promise((resolve) => setTimeout(resolve, 0));
    });
  }
}

beforeEach(async () => {
  jest.clearAllMocks();
  await i18n.changeLanguage('sl');
  useAppStore.setState(useAppStore.getInitialState(), true);
});

describe('ChildMemoriesScreen', () => {
  it('one finished story: the kind words, pictures, and never the choice, a price or a score', async () => {
    getChildStories.mockResolvedValue({ stories: [FINISHED] });
    renderWithQuery(<ChildMemoriesScreen timeZone="Europe/Ljubljana" />);
    await flush();
    expect(screen.getByText('Zgodba je zaključena. Bravo!')).toBeTruthy();
    expect(screen.getByText('Slike in videe svojega kužka najdeš med Spomini.')).toBeTruthy();
    expect(screen.queryByTestId('story-paths')).toBeNull();
    expect(screen.queryByTestId('child-memories-close')).toBeNull(); // nothing to go back to
    expect(screen.getByTestId('memories-parent-exit')).toBeTruthy();
    fireEvent.press(screen.getByTestId('story-album'));
    expect(screen.getByTestId('child-memories-album')).toBeTruthy();
  });

  it('a cat has its own words', async () => {
    getChildStories.mockResolvedValue({ stories: [{ ...FINISHED, pet: { id: 7, name: null, breed_type: 'maine_coon', species: 'cat' }, walks: null, games: 12 }] });
    renderWithQuery(<ChildMemoriesScreen timeZone={null} />);
    await flush();
    expect(screen.getByText('Slike in videe svoje muce najdeš med Spomini.')).toBeTruthy();
    expect(screen.getByText('Kako je muca rasla')).toBeTruthy();
    expect(screen.getByText('12 iger s peresom')).toBeTruthy();
  });

  it('several stories: a list, open one, back; the certificate opens only behind the parental gate', async () => {
    const openURL = jest.spyOn(Linking, 'openURL').mockResolvedValue(true);
    const current = makeStory({ pet: { id: 9, name: 'Muri', breed_type: 'mutt', species: 'dog' } });
    getChildStories.mockResolvedValue({ stories: [current, FINISHED] });
    renderWithQuery(<ChildMemoriesScreen timeZone="Europe/Ljubljana" onClose={jest.fn()} />);
    await flush();
    fireEvent.press(screen.getByTestId('child-memories-pet-9'));
    expect(screen.queryByTestId('child-memories-finished')).toBeNull(); // still cared for
    fireEvent.press(screen.getByTestId('child-memories-back'));
    fireEvent.press(screen.getByTestId('child-memories-pet-7'));
    expect(screen.getByTestId('child-memories-finished')).toBeTruthy();

    fireEvent.press(screen.getByTestId('story-certificate-31-open'));
    await flush(2);
    expect(openURL).not.toHaveBeenCalled();
    const [a, b] = (String(screen.getByTestId('parental-gate-question').props.children).match(/\d+/g) ?? []).map(Number);
    fireEvent.changeText(screen.getByTestId('parental-gate-input'), String(a * b));
    fireEvent.press(screen.getByTestId('parental-gate-submit'));
    await flush();
    expect(openURL).toHaveBeenCalledWith('https://api.petprep.si/c/31.pdf?s=1');
  });

  it('offline: retry', async () => {
    getChildStories.mockRejectedValueOnce(new Error('offline'));
    renderWithQuery(<ChildMemoriesScreen timeZone={null} />);
    await flush();
    getChildStories.mockResolvedValue({ stories: [FINISHED] });
    fireEvent.press(screen.getByTestId('child-memories-retry'));
    await flush();
    expect(screen.getByTestId('child-memories-finished')).toBeTruthy();
  });
});

describe('where it opens', () => {
  const signIn = (pet = makePet({ id: 7 })) =>
    useAppStore.getState().signIn({ token: 't', user: { id: 2, name: 'Maja', email: null, role: 'child' }, pet, awaitingContract: false });

  it('after a restart: a pet in the memories shows them at once, not the »game isn\'t on« lock', async () => {
    getChildStories.mockResolvedValue({ stories: [FINISHED] });
    signIn(makePet({ id: 7, is_active: false, in_memories: true }));
    renderWithQuery(<LockedScreen />);
    await flush();
    expect(screen.getByTestId('child-memories')).toBeTruthy();
    expect(screen.queryByText(LOCKED_STRINGS.inactive.title)).toBeNull();

    act(() => signIn(makePet({ id: 7, is_active: false })));
    expect(screen.getByText(LOCKED_STRINGS.inactive.title)).toBeTruthy();
  });

  it('the HUD hands the server flag to the lock and offers the story in the settings', async () => {
    const story = (o: Record<string, unknown>) => ({ available: false, in_memories: false, memories_count: 0, reminders_off: false, ...o });
    getChildStories.mockResolvedValue({ stories: [makeStory()] });
    signIn();
    getChildPet.mockResolvedValue({ ...makeLiveChildState(), story: story({ available: true }) });
    const first = renderWithQuery(<ChildHudScreen />);
    await screen.findByTestId('action-feed');
    pressHudSettingsRow('hud-story-open');
    await flush();
    expect(screen.getByTestId('child-memories')).toBeTruthy();
    fireEvent.press(screen.getByTestId('child-memories-close'));
    expect(screen.queryByTestId('child-memories')).toBeNull();
    first.unmount();

    getChildPet.mockResolvedValue(makeLiveChildState()); // older server
    const second = renderWithQuery(<ChildHudScreen />);
    await screen.findByTestId('action-feed');
    expect(findHudSettingsRow('hud-story-open')).toBeNull();
    second.unmount();

    getChildPet.mockResolvedValue({
      ...makeLiveChildState({ pet: { is_active: false }, lock: { is_locked: true, reason: 'inactive' } }),
      story: story({ in_memories: true, memories_count: 1 }),
    });
    renderWithQuery(<ChildHudScreen />);
    await flush();
    expect(useAppStore.getState().lockState).toBe('inactive');
    expect(useAppStore.getState().lockDetails.inMemories).toBe(true);
  });
});
