/**
 * M5-R12 fetch game (David 2026-12-06): reading `play.fetch` and the lines under a finished
 * ball round. The server decides everything; the app only shows it.
 */

import { i18n } from '@/i18n';
import { formatThousands } from '@/i18n/format';
import { fetchLines, readChildPlay, readFetch, type ChildFetch } from '@/modules/play/play';
import { makePlayState } from '@/test-utils/fixtures';

const TZ = 'Europe/Ljubljana';
const NOW = Date.parse('2026-12-06T09:05:00Z');

const learning = (over: Partial<ChildFetch> = {}): ChildFetch => ({
  progress: 40,
  learned: false,
  learn_rounds_left: 2,
  steps_today: 0,
  steps_max: 0,
  next_steps_at: null,
  ...over,
});

const learned = (over: Partial<ChildFetch> = {}): ChildFetch => ({
  progress: 100,
  learned: true,
  learn_rounds_left: 0,
  steps_today: 1200,
  steps_max: 4800,
  next_steps_at: null,
  ...over,
});

describe('readFetch', () => {
  it('null / missing / malformed → null (a cat, an older server)', () => {
    expect(readFetch(null)).toBeNull();
    expect(readFetch(undefined)).toBeNull();
    expect(readFetch('x')).toBeNull();
    expect(readChildPlay(makePlayState())?.fetch).toBeNull();
  });

  it('reads the payload; clamps progress and drops broken values', () => {
    expect(readFetch({ progress: 130, learned: true, learn_rounds_left: -1, steps_today: '5', steps_max: 4800, next_steps_at: 'soon' })).toEqual({
      progress: 100,
      learned: true,
      learn_rounds_left: 0,
      steps_today: 0,
      steps_max: 4800,
      next_steps_at: null,
    });
    expect(readChildPlay(makePlayState({ fetch: learning() }))?.fetch).toEqual(learning());
  });
});

describe('fetchLines', () => {
  beforeAll(async () => {
    await i18n.changeLanguage('sl');
  });
  afterAll(async () => {
    await i18n.changeLanguage('en');
  });

  it('nothing without fetch (a cat)', () => {
    expect(fetchLines(null, TZ, NOW, formatThousands)).toEqual([]);
  });

  it('learning: progress and the rounds left today, else tomorrow', () => {
    expect(fetchLines(learning(), TZ, NOW, formatThousands)).toEqual(['Kuža se uči prinašati: 40 %', 'Danes se uči še 2-krat.']);
    expect(fetchLines(learning({ learn_rounds_left: 0 }), TZ, NOW, formatThousands)[1]).toBe('Za danes se je naučil dovolj. Jutri vadita naprej.');
  });

  it('learned: today\'s fetch steps, when the next round counts, or that play is full', () => {
    const lines = fetchLines(learned({ next_steps_at: '2026-12-06T10:15:00+01:00' }), TZ, NOW, formatThousands);
    expect(lines[0]).toBe(`Igra danes: ${formatThousands(1200)} od ${formatThousands(4800)} korakov gibanja`);
    expect(lines[1]).toMatch(/^Naslednji krog šteje ob .*10.*15/);
    expect(fetchLines(learned(), TZ, NOW, formatThousands)).toHaveLength(1);
    expect(fetchLines(learned({ steps_today: 4800 }), TZ, NOW, formatThousands)[1]).toBe('Igra danes šteje že največ. Pojdita še na sprehod!');
    // A gap that already ended says nothing.
    expect(fetchLines(learned({ next_steps_at: '2026-12-06T09:00:00+01:00' }), TZ, NOW, formatThousands)).toHaveLength(1);
  });

  it('every fetch text exists in English too', async () => {
    await i18n.changeLanguage('en');
    expect(fetchLines(learning({ learn_rounds_left: 1 }), TZ, NOW, formatThousands)).toEqual([
      'Your pup is learning to fetch: 40%',
      '1 more practice round today.',
    ]);
    await i18n.changeLanguage('sl');
  });
});
