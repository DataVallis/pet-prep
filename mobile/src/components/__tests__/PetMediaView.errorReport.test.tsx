/**
 * 2026-11-24 `pet-media` reports: a failing player in PetMediaView reports what played
 * (state loop / bought toy), local vs remote, the stage of the retry chain and the player's
 * message — never the URL — once per label + stage per session.
 */
import { act, render } from '@testing-library/react-native';

import PetMediaView from '@/components/PetMediaView';
import { reportAppError } from '@/modules/errorReporting/reporter';
import { resetPetMediaReportsForTests } from '@/modules/petMedia/mediaErrorReport';
import { normalizePetMedia, FAILED_RETRY_MS, type PetMediaInfo } from '@/modules/petMedia/petMedia';
import type { PetMedia, PetState } from '@/types';
import { makeMedia } from '@/test-utils/fixtures';
import { mockVideoPlayers, resetMockVideoPlayers } from '@/test-utils/videoPlayers';

jest.mock('@/modules/errorReporting/reporter', () => ({ reportAppError: jest.fn(() => true) }));
const reportMock = reportAppError as jest.MockedFunction<typeof reportAppError>;

const NOW = Date.UTC(2026, 10, 24, 10, 0, 0);
const EXPIRES = Math.floor(NOW / 1000) + 12 * 60; // signature valid for 12 more min
const EXPIRED = Math.floor(NOW / 1000) - 53 * 60;
const url = (path: string, v: string, sig = 's1', expires = EXPIRES) =>
  `https://api.petprep.si/api/media/${path}?expires=${expires}&v=${v}&signature=${sig}`;
const IMG = url('1', 'img');
const IDLE = url('2', 'idle');
const PLAYING = url('5', 'play');
const TOY_IMG = url('items/61', 'toyimg');
const TOY_VID = url('items/62', 'toyvid');

function mediaWith(items: PetMedia['items'] = {}): PetMediaInfo {
  return normalizePetMedia(
    makeMedia({ status: 'ready', reference_image_url: IMG, videos: { idle: IDLE, playing: PLAYING }, states: ['idle', 'playing'], items }),
  );
}

function messages(): string[] {
  return reportMock.mock.calls.map(([, error]) => (error as Error).message);
}

beforeEach(() => {
  jest.useFakeTimers({ now: NOW });
  resetMockVideoPlayers();
  resetPetMediaReportsForTests();
  reportMock.mockClear();
});

afterEach(() => {
  jest.useRealTimers();
});

describe('PetMediaView → pet-media reports', () => {
  it('state loop: first error → refetch report with the player message, never the URL', () => {
    const onMediaExpired = jest.fn();
    render(<PetMediaView media={mediaWith()} petState={'idle' as PetState} breed="mutt" onMediaExpired={onMediaExpired} />);
    act(() => {
      jest.advanceTimersByTime(2_000);
      mockVideoPlayers[0]?.emit('statusChange', { status: 'error', error: { message: `HTTP 403 for ${IDLE}` } });
    });

    expect(onMediaExpired).toHaveBeenCalledTimes(1);
    expect(reportMock).toHaveBeenCalledTimes(1);
    expect(reportMock.mock.calls[0]?.[0]).toBe('pet-media');
    const [message] = messages();
    expect(message).toMatch(/^pet-media state:idle src=remote stage=refetch layer=2s link=\+11m player=HTTP 403 for /);
    expect(message).not.toMatch(/signature|s1|expires=/);
  });

  it('an expired link after hours in the background: refetched and played again without a report; a fresh link that fails is reported', () => {
    const onMediaExpired = jest.fn();
    const withIdle = (idle: string) =>
      normalizePetMedia(makeMedia({ status: 'ready', reference_image_url: IMG, videos: { idle }, states: ['idle'], items: {} }));
    const props = { petState: 'idle' as PetState, breed: 'mutt' as const, onMediaExpired };
    const fail = (index: number) =>
      act(() => {
        mockVideoPlayers[index]?.emit('statusChange', { status: 'error', error: { message: 'You do not have permission to access the requested resource.' } });
      });

    const view = render(<PetMediaView media={withIdle(url('2', 'idle', 's1', EXPIRED))} {...props} />);
    fail(0);
    expect(onMediaExpired).toHaveBeenCalledTimes(1);
    expect(reportMock).not.toHaveBeenCalled();

    // The refetched payload brings a fresh signature → a new player with that URL.
    view.rerender(<PetMediaView media={withIdle(url('2', 'idle', 's2'))} {...props} />);
    expect(mockVideoPlayers).toHaveLength(2);
    expect(mockVideoPlayers[1]?.play).toHaveBeenCalled();
    expect(reportMock).not.toHaveBeenCalled();

    fail(1);
    expect(messages()).toHaveLength(1);
    expect(messages()[0]).toMatch(/ src=remote stage=cooldown .*link=\+12m /);
  });

  it('bought toy: refetch → cooldown → given-up, each reported once; a remount does not repeat them', () => {
    const items: PetMedia['items'] = { toy_1: { image: TOY_IMG, video: TOY_VID, video_seconds: 3, loop: true } };
    const props = { petState: 'idle' as PetState, mood: 'playing' as const, toy: 'toy_1' as const, breed: 'mutt' as const, onMediaExpired: jest.fn() };
    const view = render(<PetMediaView media={mediaWith(items)} {...props} />);
    const fail = () =>
      act(() => {
        const live = mockVideoPlayers.filter((p) => !p.released);
        live[live.length - 1]?.emit('statusChange', { status: 'error' });
      });

    fail();
    // The re-signed URL fails too → cool-down.
    const resigned: PetMedia['items'] = { toy_1: { image: TOY_IMG, video: url('items/62', 'toyvid', 's2'), video_seconds: 3, loop: true } };
    view.rerender(<PetMediaView media={mediaWith(resigned)} {...props} />);
    fail();
    act(() => {
      jest.advanceTimersByTime(FAILED_RETRY_MS + 50);
    });
    fail();

    expect(messages().map((m) => m.split(' ').slice(0, 4).join(' '))).toEqual([
      'pet-media item:toy_1 src=remote stage=refetch',
      'pet-media item:toy_1 src=remote stage=cooldown',
      'pet-media item:toy_1 src=remote stage=given-up',
    ]);
    expect(messages().every((m) => m.endsWith('player=-'))).toBe(true);

    // A new mount (new error history) fails the same way: nothing new is reported this session.
    view.unmount();
    render(<PetMediaView media={mediaWith(items)} {...props} />);
    fail();
    expect(reportMock).toHaveBeenCalledTimes(3);
  });

  describe('stall watchdog (2026-11-27: home toy loop frozen after a play session)', () => {
    const items: PetMedia['items'] = { toy_1: { image: TOY_IMG, video: TOY_VID, video_seconds: 3, loop: true } };
    const props = { petState: 'idle' as PetState, mood: 'playing' as const, toy: 'toy_1' as const, breed: 'mutt' as const };

    function readyToy() {
      const view = render(<PetMediaView media={mediaWith(items)} {...props} />);
      const player = mockVideoPlayers[mockVideoPlayers.length - 1];
      if (player === undefined) throw new Error('no player');
      act(() => {
        player.emit('statusChange', { status: 'readyToPlay' });
      });
      return { view, player };
    }

    it('a loop stopped by the system (no error) is resumed after 3 s and reported once as stalled', () => {
      const { player } = readyToy();
      expect(player.play).toHaveBeenCalledTimes(1);
      // iOS stops the player (deactivated audio session): playing false, the time stands.
      act(() => {
        player.playing = false;
        player.currentTime = 1.4;
        jest.advanceTimersByTime(3_900);
      });
      expect(player.play).toHaveBeenCalledTimes(1);
      act(() => {
        jest.advanceTimersByTime(200);
      });
      expect(player.play).toHaveBeenCalledTimes(2);
      expect(messages()).toHaveLength(1);
      expect(messages()[0]).toMatch(/^pet-media item:toy_1 src=remote stage=stalled layer=4s link=\+11m player=paused$/);

      // Stopped again → kicked again, but reported only once per session.
      act(() => {
        player.playing = false;
        jest.advanceTimersByTime(4_100);
      });
      expect(player.play).toHaveBeenCalledTimes(3);
      expect(messages()).toHaveLength(1);
    });

    it('»playing« with the time standing still → replay()', () => {
      const { player } = readyToy();
      act(() => {
        player.currentTime = 0.8;
        jest.advanceTimersByTime(4_100);
      });
      expect(player.replay).toHaveBeenCalledTimes(1);
      expect(messages()[0]).toMatch(/stage=stalled .* player=not-advancing$/);
    });

    it('an advancing loop, a paused screen and a once clip are never kicked', () => {
      const { view, player } = readyToy();
      for (let i = 1; i <= 6; i += 1) {
        act(() => {
          player.currentTime = i * 0.9;
          jest.advanceTimersByTime(1_000);
        });
      }
      // Screen covered (a game / the album on top): paused on purpose.
      view.rerender(<PetMediaView media={mediaWith(items)} {...props} active={false} />);
      act(() => {
        jest.advanceTimersByTime(10_000);
      });
      expect(player.play).toHaveBeenCalledTimes(1);
      expect(player.replay).not.toHaveBeenCalled();
      expect(messages()).toEqual([]);
    });
  });
});

