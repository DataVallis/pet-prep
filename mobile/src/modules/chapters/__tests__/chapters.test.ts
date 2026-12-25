/** M6-C06: chapter summary reader, which pets show the offer, start-after-purchase retries. */
import { ApiError } from '@/api/client';
import {
  goodbyeStillPossible,
  offerableNext,
  showEndingChoice,
  petsWithFinishedChapter,
  readChapterSummary,
  readChildChapterWish,
  startChapterWithRetry,
  START_RETRIES,
} from '@/modules/chapters/chapters';

const SUMMARY = {
  chapter: 1,
  weeks_total: 12,
  started_at: '2026-09-01T10:00:00+02:00',
  ends_at: null,
  ended: true,
  age_frozen: true,
  next: { chapter: 2, status: 'available', product_id: 'petprep_chapter_2', weeks_total: 8 },
};

describe('readChapterSummary / offerableNext', () => {
  it('reads the server summary and offers an available next chapter', () => {
    const s = readChapterSummary(SUMMARY);
    expect(s).toEqual({ chapter: 1, weeks_total: 12, ended: true, age_frozen: true, next: { chapter: 2, status: 'available', product_id: 'petprep_chapter_2', weeks_total: 8 }, wish: null, reminders_enabled: true, ending: null, vet_checkup: null, holiday: null });
    expect(offerableNext(s)?.product_id).toBe('petprep_chapter_2');
  });

  it('offers nothing for another status, no product, no next or an unknown status', () => {
    expect(offerableNext(readChapterSummary({ ...SUMMARY, next: { ...SUMMARY.next, status: 'not_finished' } }))).toBeNull();
    expect(offerableNext(readChapterSummary({ ...SUMMARY, next: { ...SUMMARY.next, product_id: null } }))).toBeNull();
    expect(offerableNext(readChapterSummary({ ...SUMMARY, next: null }))).toBeNull();
    const unknown = readChapterSummary({ ...SUMMARY, next: { ...SUMMARY.next, status: 'something_new' } });
    expect(unknown?.next?.status).toBe('unavailable');
    expect(offerableNext(unknown)).toBeNull();
    expect(readChapterSummary('nope')).toBeNull();
    expect(offerableNext(null)).toBeNull();
  });
});

describe('petsWithFinishedChapter', () => {
  it('lists each pet once whose child has a finished row for that pet', () => {
    expect(
      petsWithFinishedChapter([
        { pet_id: 5, certificate: { pet_id: 5 } },
        { pet_id: 5, certificate: { pet_id: 5 } },
        { pet_id: 3, certificate: null },
        { pet_id: 9, certificate: { pet_id: 8 } },
        { pet_id: null, certificate: null },
        { pet_id: 2, certificate: { pet_id: 2 } },
      ]),
    ).toEqual([2, 5]);
  });
});

describe('startChapterWithRetry', () => {
  const sleep = jest.fn(async () => undefined);
  beforeEach(() => sleep.mockClear());

  it('started on the first answer, with the transaction id as key', async () => {
    const start = jest.fn(async () => ({ status: 'started' }));
    await expect(startChapterWithRetry({ petId: 7, productId: 'petprep_chapter_2', transactionId: 'tx-1' }, { start, sleep })).resolves.toEqual({ status: 'started' });
    expect(start).toHaveBeenCalledWith(7, 'petprep_chapter_2', 'tx-1');
  });

  it('409 no_credit is retried, then pending', async () => {
    const start = jest.fn(async () => {
      throw new ApiError('no credit', 409, { reason: 'no_credit' });
    });
    await expect(startChapterWithRetry({ petId: 7, productId: 'p', transactionId: 'tx' }, { start, sleep })).resolves.toEqual({ status: 'pending' });
    expect(start).toHaveBeenCalledTimes(START_RETRIES + 1);
    expect(sleep).toHaveBeenCalledTimes(START_RETRIES);
  });

  it('409 then success → started', async () => {
    const start = jest
      .fn()
      .mockRejectedValueOnce(new ApiError('no credit', 409, { reason: 'no_credit' }))
      .mockResolvedValueOnce({ status: 'started' });
    await expect(startChapterWithRetry({ petId: 7, productId: 'p', transactionId: null }, { start, sleep })).resolves.toEqual({ status: 'started' });
  });

  it('422 is final with its reason; a network error without a key is not retried', async () => {
    const refused = jest.fn(async () => {
      throw new ApiError('nope', 422, { reason: 'not_available' });
    });
    await expect(startChapterWithRetry({ petId: 7, productId: 'p', transactionId: 'tx' }, { start: refused, sleep })).resolves.toEqual({ status: 'refused', reason: 'not_available' });
    const offline = jest.fn(async () => {
      throw new TypeError('Network request failed');
    });
    await expect(startChapterWithRetry({ petId: 7, productId: 'p', transactionId: null }, { start: offline, sleep })).resolves.toEqual({ status: 'refused', reason: null });
    expect(offline).toHaveBeenCalledTimes(1);
  });
});

describe('M6-C03 readers', () => {
  it('summary: wish + reminders (older server → no wish, reminders on)', () => {
    expect(readChapterSummary(SUMMARY)).toMatchObject({ wish: null, reminders_enabled: true });
    expect(readChapterSummary({ ...SUMMARY, wish: { wished_at: '2027-01-09T11:00:00+01:00' }, reminders_enabled: false })).toMatchObject({
      wish: { wished_at: '2027-01-09T11:00:00+01:00' },
      reminders_enabled: false,
    });
  });

  it('child card: unknown / missing → none', () => {
    expect(readChildChapterWish({ status: 'ask', chapter: 2, weeks_total: 8 })).toEqual({ status: 'ask', chapter: 2, weeks_total: 8 });
    expect(readChildChapterWish({ status: 'later' })).toEqual({ status: 'none', chapter: null, weeks_total: null });
    expect(readChildChapterWish(null).status).toBe('none');
  });
});

describe('M6-C07 ending choice', () => {
  const withEnding = (ending: unknown) => readChapterSummary({ ...SUMMARY, chapter: 3, next: null, ending });

  it('reads the ending; an older server or chapter 1 has none', () => {
    expect(readChapterSummary(SUMMARY)?.ending).toBeNull();
    expect(withEnding({ choice: 'weird', goodbye_available: true, goodbye_until: null, changeable: true })?.ending).toEqual({
      choice: 'calm',
      goodbye_available: true,
      goodbye_until: null,
      changeable: true,
    });
    expect(readChapterSummary({ ...SUMMARY, next: { ...SUMMARY.next, status: 'no_stage_data' } })?.next?.status).toBe('no_stage_data');
  });

  it('shows the choice only while »Slovo« is open and the chapter is not over', () => {
    expect(showEndingChoice(withEnding({ choice: 'calm', goodbye_available: false, goodbye_until: null, changeable: true }))).toBe(false);
    expect(showEndingChoice(withEnding({ choice: 'calm', goodbye_available: true, goodbye_until: null, changeable: false }))).toBe(false);
    expect(showEndingChoice(withEnding({ choice: 'calm', goodbye_available: true, goodbye_until: null, changeable: true }))).toBe(true);
    // »Slovo« picked, then closed again: the card stays so the parent can switch back.
    expect(showEndingChoice(withEnding({ choice: 'goodbye', goodbye_available: false, goodbye_until: null, changeable: true }))).toBe(true);
  });

  it('»Slovo« only until day 35 of chapter 3', () => {
    const e = { choice: 'calm' as const, goodbye_available: true, goodbye_until: '2027-04-24T10:00:00+00:00', changeable: true };
    expect(goodbyeStillPossible(e, new Date('2027-04-24T09:00:00Z'))).toBe(true);
    expect(goodbyeStillPossible(e, new Date('2027-04-24T11:00:00Z'))).toBe(false);
    expect(goodbyeStillPossible({ ...e, goodbye_until: null }, new Date('2030-01-01T00:00:00Z'))).toBe(true);
  });
});
