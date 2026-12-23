import { readSituation, readSituationResult } from '@/modules/situations/situations';

const OPEN = { id: 4, urgent: true, question: 'Kaj narediš?', options: ['A', 'B', 'C'] };

it('reads an open situation and refuses anything unreadable', () => {
  expect(readSituation({ situation: OPEN })).toEqual(OPEN);
  expect(readSituation({ situation: null })).toBeNull();
  expect(readSituation({ situation: { ...OPEN, options: ['A'] } })).toBeNull();
  expect(readSituation({ situation: { ...OPEN, id: 'x' } })).toBeNull();
  expect(readSituation(undefined)).toBeNull();
});

it('reads the verdict', () => {
  const result = { correct: false, right_option: 1, explanation: 'Zato.', urgent: true, source_url: 'https://example.org' };
  expect(readSituationResult({ result })).toEqual({ correct: false, right_option: 1, explanation: 'Zato.', urgent: true });
  expect(readSituationResult({ result: { correct: true } })).toBeNull();
  expect(readSituationResult({})).toBeNull();
});
