/** M6-A02 AI assistant of the real pet: consent, asking, polling, emergency answer, quota, vet. */
import { Linking } from 'react-native';
import { act, fireEvent, screen } from '@testing-library/react-native';

import { ApiError, api } from '@/api/client';
import RealPetAssistantScreen from '@/screens/parent/RealPetAssistantScreen';
import RealPetScreen from '@/screens/parent/RealPetScreen';
import { ANSWER_POLL_MS } from '@/hooks/queries/useRealPetAssistant';
import { ASSISTANT_CONSENT_VERSION } from '@/modules/realPet/assistant';
import { renderWithQuery } from '@/test-utils/renderWithQuery';

jest.mock('@/api/client', () => {
  const actual = jest.requireActual<typeof import('@/api/client')>('@/api/client');
  const names = ['getRealPets', 'getRealPet', 'updateRealPet', 'getRealPetAssistant', 'askRealPetAssistant', 'clearRealPetAssistant', 'giveAssistantConsent', 'withdrawAssistantConsent'];
  return { ...actual, api: { ...actual.api, ...Object.fromEntries(names.map((n) => [n, jest.fn()])) } };
});

const m = api as unknown as Record<string, jest.Mock>;

async function flush(ms = 0) {
  for (let i = 0; i < 5; i += 1) {
    await act(async () => {
      await jest.advanceTimersByTimeAsync(i === 0 ? ms + 1 : 1);
    });
  }
}

const question = (id: number, text = 'Max kaslja', over = {}) => ({ id, role: 'parent', mine: true, status: 'sent', text, urgency: null, source: null, created_at: '2026-12-25T14:05:00+00:00', ...over });
const answer = (id: number, over = {}) => ({ id, role: 'assistant', mine: true, status: 'answered', text: 'Opazujte ga.', urgency: 'watch', source: 'ai', created_at: '2026-12-25T14:05:10+00:00', ...over });
const chat = (over: Record<string, unknown> = {}) => ({
  consent: { accepted: true, version: ASSISTANT_CONSENT_VERSION },
  quota: { limit: 100, used: 12, resets_on: '2027-01-01' },
  retention_days: 90,
  vet: { name: 'Ambulanta', phone: '01 234 56 78' },
  messages: [],
  ...over,
});
const open = (canAsk = true) => renderWithQuery(<RealPetAssistantScreen petId={7} petName="Max" canAsk={canAsk} onBack={jest.fn()} />);

beforeEach(() => {
  jest.useFakeTimers();
  Object.values(m).forEach((fn) => typeof fn?.mockReset === 'function' && fn.mockReset());
  jest.spyOn(Linking, 'openURL').mockResolvedValue(true);
});
afterEach(() => {
  jest.useRealTimers();
  jest.restoreAllMocks();
});

describe('RealPetAssistantScreen', () => {
  it('asks for consent first — the whole text visible — and only then shows the question field', async () => {
    m.getRealPetAssistant.mockResolvedValueOnce(chat({ consent: { accepted: false, version: ASSISTANT_CONSENT_VERSION } })).mockResolvedValue(chat());
    m.giveAssistantConsent.mockResolvedValue({ accepted: true });
    open();
    await flush();

    expect(screen.queryByTestId('assistant-input')).toBeNull();
    expect(screen.getByText(/fal, OpenRouter in Google/)).toBeTruthy();
    expect(screen.getByText(/ne pišite imen ljudi/)).toBeTruthy();
    expect(screen.getByText(/po 90 dneh/)).toBeTruthy();
    fireEvent.press(screen.getByTestId('assistant-accept'));
    await flush();
    expect(m.giveAssistantConsent).toHaveBeenCalledWith(ASSISTANT_CONSENT_VERSION);
    expect(screen.queryByTestId('assistant-consent')).toBeNull();
    expect(screen.getByTestId('assistant-input')).toBeTruthy();
  });

  it('never accepts a consent version whose text is not in this build', async () => {
    m.getRealPetAssistant.mockResolvedValue(chat({ consent: { accepted: false, version: '2030-01-01' } }));
    open();
    await flush();
    expect(screen.getByTestId('assistant-update-app')).toBeTruthy();
    expect(screen.queryByTestId('assistant-accept')).toBeNull();
  });

  it('sends a question, polls while the answer is pending and shows its urgency', async () => {
    m.getRealPetAssistant.mockResolvedValueOnce(chat()).mockResolvedValue(chat({ messages: [question(1), answer(2)] }));
    m.askRealPetAssistant.mockResolvedValue(chat({ quota: { limit: 100, used: 13 }, messages: [question(1), answer(2, { status: 'pending', text: null, urgency: null, source: null })] }));
    open();
    await flush();
    expect(screen.getByTestId('assistant-quota').props.children).toBe('Še 88 od 100 vprašanj ta mesec');

    fireEvent.changeText(screen.getByTestId('assistant-input'), ' ');
    fireEvent.press(screen.getByTestId('assistant-send'));
    expect(m.askRealPetAssistant).not.toHaveBeenCalled();

    fireEvent.changeText(screen.getByTestId('assistant-input'), ' Max kaslja ');
    fireEvent.press(screen.getByTestId('assistant-send'));
    await flush();
    expect(m.askRealPetAssistant).toHaveBeenCalledWith(7, { text: 'Max kaslja', not_emergency: false });
    expect(screen.getByTestId('assistant-input').props.value).toBe('');
    expect(screen.getByText('Asistent piše odgovor …')).toBeTruthy();

    fireEvent.changeText(screen.getByTestId('assistant-input'), 'Še nekaj');
    fireEvent.press(screen.getByTestId('assistant-send'));
    expect(m.askRealPetAssistant).toHaveBeenCalledTimes(1);

    await flush(ANSWER_POLL_MS);
    expect(screen.getByText('Opazujte doma')).toBeTruthy();
    expect(screen.queryByText('Asistent piše odgovor …')).toBeNull();
    const calls = m.getRealPetAssistant.mock.calls.length;
    await flush(ANSWER_POLL_MS * 3);
    expect(m.getRealPetAssistant).toHaveBeenCalledTimes(calls);
  });

  it('the fixed emergency answer calls the vet; »ni nujno« asks the AI with the same question', async () => {
    const messages = [question(1, 'Pojedel je čokolado'), answer(2, { source: 'rule', urgency: 'now', text: 'To je lahko nujno.' })];
    m.getRealPetAssistant.mockResolvedValue(chat({ messages }));
    m.askRealPetAssistant.mockResolvedValue(chat({ messages }));
    open();
    await flush();

    fireEvent.press(screen.getByTestId('assistant-call-vet-2'));
    expect(Linking.openURL).toHaveBeenCalledWith('tel:012345678');
    fireEvent.press(screen.getByTestId('assistant-not_emergency'));
    await flush();
    expect(m.askRealPetAssistant).toHaveBeenCalledWith(7, { text: 'Pojedel je čokolado', not_emergency: true });
  });

  it('keeps the draft and says why when the server refuses', async () => {
    m.getRealPetAssistant.mockResolvedValue(chat());
    m.askRealPetAssistant.mockRejectedValue(new ApiError('x', 422, { reason: 'assistant_answer_pending' }));
    open();
    await flush();
    fireEvent.changeText(screen.getByTestId('assistant-input'), 'Max kaslja');
    fireEvent.press(screen.getByTestId('assistant-send'));
    await flush();
    expect(screen.getByTestId('assistant-error').props.children).toBe('Asistent še odgovarja na prejšnje vprašanje.');
    expect(screen.getByTestId('assistant-input').props.value).toBe('Max kaslja');
  });

  it('no question field when the month is used up or the subscription is not running', async () => {
    m.getRealPetAssistant.mockResolvedValue(chat({ quota: { limit: 100, used: 100, resets_on: '2027-01-01' }, messages: [question(1), answer(2, { status: 'failed' })] }));
    const first = open();
    await flush();
    expect(screen.getByTestId('assistant-quota-reached').props.children).toContain('1. 1. 2027');
    expect(screen.queryByTestId('assistant-retry')).toBeNull();
    first.unmount();

    m.getRealPetAssistant.mockResolvedValue(chat({ messages: [question(1), answer(2)] }));
    open(false);
    await flush();
    expect(screen.getByTestId('assistant-read-only')).toBeTruthy();
    expect(screen.queryByTestId('assistant-input')).toBeNull();
    expect(screen.getByText('Opazujte ga.')).toBeTruthy();
  });

  it('deletes the chat after a confirmation and withdraws the consent', async () => {
    m.getRealPetAssistant.mockResolvedValue(chat({ messages: [question(1), answer(2)] }));
    m.clearRealPetAssistant.mockResolvedValue({ deleted: true });
    m.withdrawAssistantConsent.mockResolvedValue({ accepted: false });
    open();
    await flush();
    fireEvent.press(screen.getByTestId('assistant-privacy'));
    fireEvent.press(screen.getByTestId('assistant-clear'));
    expect(m.clearRealPetAssistant).not.toHaveBeenCalled();
    fireEvent.press(screen.getByTestId('assistant-clear-yes'));
    await flush();
    expect(m.clearRealPetAssistant).toHaveBeenCalledWith(7);
    fireEvent.press(screen.getByTestId('assistant-withdraw'));
    await flush();
    expect(m.withdrawAssistantConsent).toHaveBeenCalledTimes(1);
  });
});

describe('RealPetScreen: assistant entry and the vet', () => {
  const pet = (over = {}) => ({ pet: { id: 7, species: 'dog', name: 'Max', today: '2026-12-25', tasks: [], reminders: [], weights: [], walks: {}, health_log: [], ...over } });
  const list = (assistant?: boolean) => ({ enabled: true, assistant, pets: [{ id: 7, name: 'Max', species: 'dog' }] });

  it('is hidden while the switch is off (or the server is older)', async () => {
    m.getRealPets.mockResolvedValue(list());
    m.getRealPet.mockResolvedValue(pet());
    renderWithQuery(<RealPetScreen onBack={jest.fn()} />);
    await flush();
    expect(screen.queryByTestId('real-pet-assistant')).toBeNull();
  });

  it('opens the chat and comes back to the pet', async () => {
    const onBack = jest.fn();
    m.getRealPets.mockResolvedValue(list(true));
    m.getRealPet.mockResolvedValue(pet());
    m.getRealPetAssistant.mockResolvedValue(chat());
    renderWithQuery(<RealPetScreen onBack={onBack} />);
    await flush();
    fireEvent.press(screen.getByTestId('real-pet-assistant-open'));
    await flush();
    expect(m.getRealPetAssistant).toHaveBeenCalledWith(7);
    fireEvent.press(screen.getByTestId('assistant-back'));
    expect(screen.getByTestId('real-pet-assistant')).toBeTruthy();
    expect(onBack).not.toHaveBeenCalled();
  });

  it('saves the vet, refuses a phone that is not a number', async () => {
    m.getRealPets.mockResolvedValue(list());
    m.getRealPet.mockResolvedValue(pet());
    m.updateRealPet.mockResolvedValue(pet({ vet_name: 'Ambulanta', vet_phone: '01 234 56 78' }));
    renderWithQuery(<RealPetScreen onBack={jest.fn()} />);
    await flush();
    fireEvent.press(screen.getByTestId('real-pet-vet-edit'));
    fireEvent.changeText(screen.getByTestId('real-pet-vet-name'), ' Ambulanta ');
    fireEvent.changeText(screen.getByTestId('real-pet-vet-phone'), 'pokliči');
    fireEvent.press(screen.getByTestId('real-pet-vet-save'));
    expect(m.updateRealPet).not.toHaveBeenCalled();
    fireEvent.changeText(screen.getByTestId('real-pet-vet-phone'), '01 234 56 78');
    fireEvent.press(screen.getByTestId('real-pet-vet-save'));
    await flush();
    expect(m.updateRealPet).toHaveBeenCalledWith(7, { vet_name: 'Ambulanta', vet_phone: '01 234 56 78' });
    fireEvent.press(screen.getByTestId('real-pet-vet-call'));
    expect(Linking.openURL).toHaveBeenCalledWith('tel:012345678');
  });
});
