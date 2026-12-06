/**
 * M5-R09d »Ali ste vedeli?« for the parent (DID_YOU_KNOW_SPEC §4): the calm card on the dashboard
 * (pedigree pets only, »Naslednja« marks it read and moves on), the »Vodnik po pasmi« with
 * »Za starše« / »Kar bere otrok«, sources, the health note, and »O pasmi« in a child's detail.
 */
import { act, fireEvent, screen } from '@testing-library/react-native';
import { Linking } from 'react-native';

import { api } from '@/api/client';
import { i18n } from '@/i18n';
import ParentDashboardScreen from '@/screens/parent/ParentDashboardScreen';
import { useAppStore } from '@/store/appStore';
import { makeBreedFact, makeBreedFacts, makeFamilyPet, makeScoredChild, makeScoredDashboard } from '@/test-utils/fixtures';
import { renderWithQuery } from '@/test-utils/renderWithQuery';

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  return {
    ...actual,
    api: {
      ...actual.api,
      getParentDashboard: jest.fn(),
      getBreedFacts: jest.fn(),
      markBreedFactRead: jest.fn(),
      getChildReport: jest.fn(),
    },
  };
});
jest.mock('@/hooks/usePetChannels', () => ({ usePetChannels: jest.fn() }));
jest.mock('@/modules/session/logout', () => ({ logout: jest.fn(() => Promise.resolve()) }));
jest.mock('@/modules/push/pushPrompt', () => ({ maybeAskForPush: jest.fn(() => Promise.resolve('skipped')) }));

const getParentDashboard = api.getParentDashboard as jest.Mock;
const getBreedFacts = api.getBreedFacts as jest.Mock;
const markBreedFactRead = api.markBreedFactRead as jest.Mock;

jest.setTimeout(20_000);

const COLLIE = makeFamilyPet({ id: 7, name: 'Luna', breed_type: 'border_collie', caretakers: [{ child_id: 2, contract_signed: true }] });
const MUTT = makeFamilyPet({ id: 7, breed_type: 'mutt', caretakers: [{ child_id: 2, contract_signed: true }] });

const FACTS = makeBreedFacts([
  makeBreedFact({ id: 11, title: 'Prva zanimivost', audience: 'child', read_by_children: [2] }),
  makeBreedFact({
    id: 12,
    title: 'Zdravstvena zanimivost',
    audience: 'parent',
    category: 'health',
    not_vet_reviewed: true,
    source_url: 'https://example.org/vir',
  }),
  makeBreedFact({ id: 13, title: 'Tretja zanimivost', audience: 'child' }),
]);

async function flush() {
  await act(async () => {
    await new Promise((resolve) => setTimeout(resolve, 20));
  });
}

beforeEach(async () => {
  jest.clearAllMocks();
  useAppStore.setState(useAppStore.getInitialState(), true);
  useAppStore.setState({ user: { id: 1, role: 'parent', name: 'Starš', email: 'p@example.com' } as never });
  await i18n.changeLanguage('sl');
  getBreedFacts.mockResolvedValue(FACTS);
  markBreedFactRead.mockResolvedValue({ status: 'read' });
  (api.getChildReport as jest.Mock).mockReturnValue(new Promise(() => undefined));
});

describe('ParentDashboardScreen — Ali ste vedeli?', () => {
  it('a mutt never gets a card (no request)', async () => {
    getParentDashboard.mockResolvedValue(makeScoredDashboard([makeScoredChild()], [MUTT]));
    renderWithQuery(<ParentDashboardScreen />);
    expect(await screen.findByTestId('child-card-2')).toBeTruthy();
    await flush();
    expect(screen.queryByTestId('parent-fact-card')).toBeNull();
    expect(getBreedFacts).not.toHaveBeenCalled();
  });

  it('no approved facts → no card', async () => {
    getParentDashboard.mockResolvedValue(makeScoredDashboard([makeScoredChild()], [COLLIE]));
    getBreedFacts.mockResolvedValue(makeBreedFacts([]));
    renderWithQuery(<ParentDashboardScreen />);
    expect(await screen.findByTestId('child-card-2')).toBeTruthy();
    await flush();
    expect(getBreedFacts).toHaveBeenCalledWith('border_collie', expect.anything());
    expect(screen.queryByTestId('parent-fact-card')).toBeNull();
  });

  it('shows the first unread fact; »Naslednja« marks it read and moves on', async () => {
    getParentDashboard.mockResolvedValue(makeScoredDashboard([makeScoredChild()], [COLLIE]));
    renderWithQuery(<ParentDashboardScreen />);
    expect(await screen.findByTestId('parent-fact-card')).toBeTruthy();
    expect(screen.getByText('ALI STE VEDELI?')).toBeTruthy();
    expect(screen.getByTestId('parent-fact-card-title')).toHaveTextContent('Prva zanimivost');
    fireEvent.press(screen.getByTestId('parent-fact-card-next'));
    await flush();
    expect(markBreedFactRead).toHaveBeenCalledWith(11);
    expect(screen.getByTestId('parent-fact-card-title')).toHaveTextContent('Zdravstvena zanimivost');
    // Health: the not-vet-reviewed note, and the source is a link for the parent.
    expect(screen.getByTestId('parent-fact-card-vet-note')).toBeTruthy();
    const open = jest.spyOn(Linking, 'openURL').mockResolvedValue(true);
    fireEvent.press(screen.getByTestId('parent-fact-card-source'));
    expect(open).toHaveBeenCalledWith('https://example.org/vir');
  });

  it('»Vodnik po pasmi« lists every fact; »Kar bere otrok« shows who read what', async () => {
    getParentDashboard.mockResolvedValue(makeScoredDashboard([makeScoredChild()], [COLLIE]));
    renderWithQuery(<ParentDashboardScreen />);
    fireEvent.press(await screen.findByTestId('parent-fact-card-guide'));
    expect(screen.getByTestId('parent-breed-guide')).toBeTruthy();
    expect(screen.getByTestId('parent-breed-guide-subtitle')).toHaveTextContent('Luna (Luka) · preverjenih zanimivosti: 3');
    expect(screen.getByTestId('parent-breed-guide-fact-12')).toBeTruthy();
    expect(screen.getByTestId('parent-breed-guide-vet-note-12')).toBeTruthy();
    expect(screen.getByTestId('parent-breed-guide-report')).toBeTruthy();

    fireEvent.press(screen.getByTestId('parent-breed-guide-view-child'));
    expect(screen.queryByTestId('parent-breed-guide-fact-12')).toBeNull();
    expect(screen.getByTestId('parent-breed-guide-readers-11')).toHaveTextContent('Prebral(a): Luka');
    expect(screen.getByTestId('parent-breed-guide-readers-13')).toHaveTextContent('Še ni prebrano');
    expect(screen.getByTestId('parent-breed-guide-child-summary')).toHaveTextContent('Otroci so prebrali 1 od 2');

    fireEvent.press(screen.getByTestId('parent-breed-guide-back'));
    expect(screen.queryByTestId('parent-breed-guide')).toBeNull();
    expect(screen.getByTestId('parent-fact-card')).toBeTruthy();
  });

  it('»O pasmi« in the child detail opens the guide and »Nazaj« returns to the detail', async () => {
    getParentDashboard.mockResolvedValue(makeScoredDashboard([makeScoredChild()], [COLLIE]));
    renderWithQuery(<ParentDashboardScreen />);
    fireEvent.press(await screen.findByTestId('child-details-2'));
    fireEvent.press(await screen.findByTestId('detail-breed-guide'));
    expect(screen.getByTestId('parent-breed-guide')).toBeTruthy();
    fireEvent.press(screen.getByTestId('parent-breed-guide-back'));
    expect(await screen.findByTestId('detail-breed-guide')).toBeTruthy();
  });

  it('the detail has no »O pasmi« for a mutt', async () => {
    getParentDashboard.mockResolvedValue(makeScoredDashboard([makeScoredChild()], [MUTT]));
    renderWithQuery(<ParentDashboardScreen />);
    fireEvent.press(await screen.findByTestId('child-details-2'));
    await flush();
    expect(screen.queryByTestId('detail-breed-guide')).toBeNull();
  });
});
