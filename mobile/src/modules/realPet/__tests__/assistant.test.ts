import { ApiError } from '@/api/client';
import { assistantErrorText, followUpOf, isAnswerPending, isVetPhone, mapAssistantError, questionText, readAssistantChat, telUrl, type AssistantMessage } from '@/modules/realPet/assistant';

const msg = (over: Partial<AssistantMessage>): AssistantMessage => ({ id: 1, role: 'parent', mine: true, status: 'sent', text: 'Kaslja', urgency: null, source: null, createdAt: null, ...over });

describe('real pet assistant', () => {
  it('reads the chat defensively', () => {
    expect(readAssistantChat(undefined)).toBeNull();
    expect(readAssistantChat({ enabled: true })).toBeNull();
    const chat = readAssistantChat({
      consent: { version: 'v' },
      messages: [{ id: 1, role: 'assistant', status: 'weird', urgency: 'bogus', source: 'x' }, { id: 'a' }, { id: 3, role: 'system' }],
    });
    expect(chat?.consent).toEqual({ accepted: false, version: 'v' });
    expect(chat?.quota).toEqual({ limit: 0, used: 0, resetsOn: null });
    expect(chat?.messages).toEqual([msg({ role: 'assistant', mine: false, status: 'failed', text: '' })]);
    expect(isAnswerPending(chat)).toBe(false);
  });

  it('offers a follow-up only for the last answer to the parent\'s own question', () => {
    const rule = msg({ id: 2, role: 'assistant', status: 'answered', source: 'rule', urgency: 'now' });
    expect(followUpOf([msg({}), rule])).toEqual({ kind: 'not_emergency', text: 'Kaslja' });
    expect(followUpOf([msg({}), msg({ id: 2, role: 'assistant', status: 'failed' })])).toEqual({ kind: 'retry', text: 'Kaslja' });
    expect(followUpOf([msg({ mine: false }), rule])).toBeNull();
    expect(followUpOf([msg({}), msg({ id: 2, role: 'assistant', status: 'answered', source: 'ai' })])).toBeNull();
    expect(followUpOf([msg({}), rule, msg({ id: 3 }), msg({ id: 4, role: 'assistant', status: 'pending' })])).toBeNull();
    expect(followUpOf([])).toBeNull();
  });

  it('checks the question and the phone like the server', () => {
    expect(questionText(' a ')).toBeNull();
    expect(questionText(' ok ')).toBe('ok');
    expect(questionText('x'.repeat(1001))).toBeNull();
    expect(isVetPhone('')).toBe(true);
    expect(isVetPhone('+386 (0)1/234-56')).toBe(true);
    expect(isVetPhone('dr. Novak')).toBe(false);
    expect(telUrl('+386 (0)1/234-56')).toBe('tel:+3860123456');
    expect(telUrl(null)).toBeNull();
  });

  it('explains the refusals', () => {
    expect(mapAssistantError(new ApiError('x', 422, { reason: 'assistant_quota_reached' }))).toBe('quota');
    expect(mapAssistantError(new ApiError('x', 403, { reason: 'real_pet_subscription_required' }))).toBe('subscription_required');
    expect(mapAssistantError(new ApiError('x', 422, { reason: 'toString' }))).toBe('failed');
    expect(assistantErrorText(mapAssistantError(new TypeError('net')))).toBe('Ni povezave. Poskusite znova.');
  });
});
