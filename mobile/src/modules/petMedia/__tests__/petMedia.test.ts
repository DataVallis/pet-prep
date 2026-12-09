/**
 * M4-03 app side: media payload normalisation, media identity of signed URLs, pet
 * state → video state, the fallback chain and the expired-URL recovery reducer.
 */
import {
  EMPTY_PET_MEDIA,
  FAILED_RETRY_MS,
  NO_VIDEO_ERRORS,
  PET_STATES,
  VIDEO_FALLBACKS,
  canPlayUrl,
  isMediaPending,
  isWaitingForUrl,
  mediaKey,
  nextFailedExpiry,
  normalizePetMedia,
  recordVideoError,
  STALE_ERROR_MS,
  recordVideoReady,
  sameMedia,
  selectMediaSource,
  toBreedType,
  videoChain,
  videoStateFor,
  type PetMediaInfo,
} from '@/modules/petMedia/petMedia';
import { makeMedia } from '@/test-utils/fixtures';

const BASE = 'https://api.petprep.si/api/media';
const signed = (id: number, v: string, expires = 1_000, sig = 'abc') =>
  `${BASE}/${id}?expires=${expires}&v=${v}&signature=${sig}`;

function info(overrides: Partial<PetMediaInfo> = {}): PetMediaInfo {
  return { ...EMPTY_PET_MEDIA, status: 'ready', ...overrides };
}

describe('mediaKey', () => {
  it('drops expires and signature, keeps path and the file hash v', () => {
    expect(mediaKey(signed(5, 'aa11'))).toBe(`${BASE}/5?v=aa11`);
    expect(mediaKey(`${BASE}/5?signature=x&v=aa11&expires=9`)).toBe(`${BASE}/5?v=aa11`);
  });

  it('a re-signed URL of the same file is the same media, a new file is not', () => {
    expect(sameMedia(signed(5, 'aa11', 1_000, 'a'), signed(5, 'aa11', 2_800, 'b'))).toBe(true);
    expect(sameMedia(signed(5, 'aa11'), signed(5, 'bb22'))).toBe(false);
    expect(sameMedia(signed(5, 'aa11'), signed(6, 'aa11'))).toBe(false);
    expect(sameMedia(null, null)).toBe(true);
    expect(sameMedia(signed(5, 'aa11'), null)).toBe(false);
  });

  it('URLs without a query or v keep the path only', () => {
    expect(mediaKey(`${BASE}/5`)).toBe(`${BASE}/5`);
    expect(mediaKey(`${BASE}/5?expires=1&signature=s`)).toBe(`${BASE}/5`);
    expect(mediaKey(`${BASE}/5?v=1#frag`)).toBe(`${BASE}/5?v=1`);
  });
});

describe('normalizePetMedia', () => {
  it('reads the M4-05 payload and ignores unknown states / empty URLs', () => {
    const media = normalizePetMedia(
      makeMedia({
        status: 'partial',
        reference_image_url: signed(1, 'img'),
        videos: { idle: signed(2, 'i'), sleeping: signed(3, 's'), flying: 'x', hungry: '' },
        current_video_url: signed(2, 'i'),
        states: ['idle', 'sleeping'],
        expires_at: '2026-10-05T12:00:00+00:00',
      }),
    );
    expect(media).toEqual({
      status: 'partial',
      referenceImageUrl: signed(1, 'img'),
      fallbackImageUrl: null,
      videos: { idle: signed(2, 'i'), sleeping: signed(3, 's') },
      currentVideoUrl: signed(2, 'i'),
      states: ['idle', 'sleeping'],
      expiresAt: '2026-10-05T12:00:00+00:00',
      keyframes: {},
      transitions: {},
      loops: [],
      stateMedia: false,
      // M5-T09 / T10: an M4-05 payload has no phase clips.
      poses: {},
      phases: {},
      phaseGroups: [],
      // David 2026-10-23: no phase_seconds → every phase clip is 3 s.
      phaseMs: {},
      // GAMES_SPEC §8.4: no phase_meta → the exit side is unknown.
      phaseMeta: { ballExitSide: null },
      // M6-W03: no `items` → every scene stays the normal one.
      items: {},
    });
  });

  it('falls back to the legacy top-level fields when media is missing', () => {
    expect(normalizePetMedia(undefined)).toBe(EMPTY_PET_MEDIA);
    expect(normalizePetMedia(null, { media_status: 'pending' }).status).toBe('pending');
    const legacy = normalizePetMedia(undefined, { current_video_url: 'https://x/v.mp4', reference_image_url: 'https://x/i.jpg' });
    expect(legacy).toMatchObject({ status: 'partial', currentVideoUrl: 'https://x/v.mp4', referenceImageUrl: 'https://x/i.jpg' });
  });

  it('a malformed media object never throws', () => {
    expect(normalizePetMedia({ status: 'weird', videos: [] })).toEqual({ ...EMPTY_PET_MEDIA });
    expect(normalizePetMedia(['nope'])).toBe(EMPTY_PET_MEDIA);
  });
});

describe('videoStateFor', () => {
  it('uses the server pet_state (quiet hours already arrive as sleeping)', () => {
    expect(videoStateFor('idle')).toBe('idle');
    expect(videoStateFor('sleeping')).toBe('sleeping');
    expect(videoStateFor('hungry')).toBe('hungry');
    expect(videoStateFor('low_energy')).toBe('low_energy');
    expect(videoStateFor('playing')).toBe('playing');
    expect(videoStateFor('sick')).toBe('sick');
  });

  it('locks override it: vet → sick, hard stop → sleeping, game over / inactive / unborn → no video', () => {
    expect(videoStateFor('playing', 'ill')).toBe('sick');
    expect(videoStateFor('playing', 'hard_stopped')).toBe('sleeping');
    expect(videoStateFor('idle', 'game_over')).toBeNull();
    expect(videoStateFor('idle', 'inactive')).toBeNull();
    expect(videoStateFor('idle', 'contract_required')).toBeNull();
  });
});

describe('selectMediaSource — fallback chain', () => {
  const all = info({
    referenceImageUrl: signed(1, 'img'),
    videos: { idle: signed(2, 'i'), sleeping: signed(3, 's'), hungry: signed(4, 'h') },
  });

  it('plays the video of the wanted state', () => {
    expect(selectMediaSource(all, 'hungry')).toEqual({
      kind: 'video',
      state: 'hungry',
      url: signed(4, 'h'),
      key: mediaKey(signed(4, 'h')),
    });
  });

  it('falls back to idle when the state has no calmer substitute (basic entitlement)', () => {
    expect(selectMediaSource(all, 'playing')).toMatchObject({ kind: 'video', state: 'idle', url: signed(2, 'i') });
    const noHungry = info({ videos: { idle: signed(2, 'i'), sleeping: signed(3, 's') } });
    expect(selectMediaSource(noHungry, 'hungry')).toMatchObject({ kind: 'video', state: 'idle' });
  });

  describe('2026-10-06: per-state substitutes (VIDEO_FALLBACKS)', () => {
    // Free mutt: basic set = idle + sleeping (backend config/media.php).
    const mutt = info({
      referenceImageUrl: signed(1, 'img'),
      videos: { idle: signed(2, 'i'), sleeping: signed(3, 's') },
      states: ['idle', 'sleeping'],
    });
    const premium = info({
      referenceImageUrl: signed(1, 'img'),
      videos: { idle: signed(2, 'i'), sleeping: signed(3, 's'), sick: signed(5, 'k'), low_energy: signed(6, 'l') },
    });

    it('the table is explicit and every chain ends with idle', () => {
      expect(VIDEO_FALLBACKS).toEqual({
        idle: [],
        sleeping: ['idle'],
        low_energy: ['sleeping', 'idle'],
        hungry: ['idle'],
        sick: ['sleeping', 'idle'],
        playing: ['idle'],
      });
      expect(videoChain('sick')).toEqual(['sick', 'sleeping', 'idle']);
      expect(videoChain('idle')).toEqual(['idle']);
      for (const s of PET_STATES) expect(videoChain(s).at(-1)).toBe('idle');
    });

    it('a free mutt at the vet plays the sleeping video, not the happy idle loop', () => {
      expect(selectMediaSource(mutt, videoStateFor('playing', 'ill'))).toMatchObject({
        kind: 'video',
        state: 'sleeping',
        url: signed(3, 's'),
      });
    });

    it('a premium dog at the vet plays its real sick video', () => {
      expect(selectMediaSource(premium, videoStateFor('idle', 'ill'))).toMatchObject({ kind: 'video', state: 'sick', url: signed(5, 'k') });
    });

    it('low_energy → sleeping for the mutt, its own video for premium', () => {
      expect(selectMediaSource(mutt, 'low_energy')).toMatchObject({ kind: 'video', state: 'sleeping' });
      expect(selectMediaSource(premium, 'low_energy')).toMatchObject({ kind: 'video', state: 'low_energy' });
    });

    it('sick with only idle (or a failed sleeping player) → idle, then the image', () => {
      const idleOnly = info({ referenceImageUrl: signed(1, 'img'), videos: { idle: signed(2, 'i') } });
      expect(selectMediaSource(idleOnly, 'sick')).toMatchObject({ kind: 'video', state: 'idle' });
      const sleepingFailed = (url: string) => mediaKey(url) !== mediaKey(signed(3, 's'));
      expect(selectMediaSource(mutt, 'sick', { canPlayVideo: sleepingFailed })).toMatchObject({ state: 'idle' });
      expect(selectMediaSource(mutt, 'sick', { canPlayVideo: () => false })).toMatchObject({ kind: 'image' });
    });

    it('legacy payloads (no videos map) still use the server current_video_url after the chain', () => {
      const legacy = info({ currentVideoUrl: 'https://x/legacy.mp4' });
      expect(selectMediaSource(legacy, 'sick')).toMatchObject({ kind: 'video', state: null, url: 'https://x/legacy.mp4' });
    });
  });

  it('uses the server current_video_url only when the payload has no videos map', () => {
    const legacy = info({ currentVideoUrl: 'https://x/legacy.mp4', referenceImageUrl: 'https://x/i.jpg' });
    expect(selectMediaSource(legacy, 'hungry')).toMatchObject({ kind: 'video', state: null, url: 'https://x/legacy.mp4' });
    // With a videos map the server pick is never used on top of it.
    const withMap = info({ videos: { sleeping: signed(3, 's') }, currentVideoUrl: 'https://x/other.mp4', referenceImageUrl: 'https://x/i.jpg' });
    expect(selectMediaSource(withMap, 'hungry')).toMatchObject({ kind: 'image', url: 'https://x/i.jpg' });
  });

  it('→ reference image → placeholder', () => {
    expect(selectMediaSource(info({ referenceImageUrl: signed(1, 'img') }), 'idle')).toMatchObject({ kind: 'image' });
    expect(selectMediaSource(info(), 'idle')).toEqual({ kind: 'placeholder' });
  });

  it('M4-06: the breed + colour photo stands in for a missing reference image, never for the own picture', () => {
    const photo = 'https://petprep.si/animals/dogs/labrador-retriever--chocolate.webp';
    expect(selectMediaSource(info({ status: 'pending', fallbackImageUrl: photo }), 'idle')).toEqual({ kind: 'image', url: photo, key: photo });
    expect(selectMediaSource(info({ status: 'failed', fallbackImageUrl: photo }), null)).toMatchObject({ kind: 'image', url: photo });
    expect(selectMediaSource(info({ referenceImageUrl: signed(1, 'img'), fallbackImageUrl: photo }), 'idle')).toMatchObject({ kind: 'image', url: signed(1, 'img') });
    expect(normalizePetMedia({ status: 'pending', fallback_image_url: photo }).fallbackImageUrl).toBe(photo);
    expect(normalizePetMedia({ status: 'pending' }).fallbackImageUrl).toBeNull(); // older server
  });

  it('no video while locked (wanted = null) — image instead', () => {
    expect(selectMediaSource(all, null)).toMatchObject({ kind: 'image', url: signed(1, 'img') });
  });

  it('skips videos the player may not load (failed / waiting for a re-signed URL)', () => {
    const blocked = new Set([mediaKey(signed(4, 'h'))]);
    const canPlayVideo = (url: string) => !blocked.has(mediaKey(url));
    expect(selectMediaSource(all, 'hungry', { canPlayVideo })).toMatchObject({ kind: 'video', state: 'idle' });
    blocked.add(mediaKey(signed(2, 'i')));
    expect(selectMediaSource(all, 'hungry', { canPlayVideo })).toMatchObject({ kind: 'image' });
  });
});

describe('video error recovery', () => {
  const first = signed(2, 'i', 1_000, 'old');
  const resigned = signed(2, 'i', 2_800, 'new');
  const T0 = 1_000_000;

  it('first error → refetch once and wait for a re-signed URL (same URL again only after the wait)', () => {
    const { state, refetch } = recordVideoError(NO_VIDEO_ERRORS, first, true, T0);
    expect(refetch).toBe(true);
    expect(isWaitingForUrl(state, mediaKey(first))).toBe(true);
    expect(canPlayUrl(state, first, T0 + 1_000)).toBe(false); // same URL: still waiting
    expect(canPlayUrl(state, resigned, T0 + 1_000)).toBe(true); // the refetch brought a new one
    expect(nextFailedExpiry(state, T0)).toBe(T0 + FAILED_RETRY_MS);
    expect(canPlayUrl(state, first, T0 + FAILED_RETRY_MS)).toBe(true); // no new URL came: try it once more
  });

  it('second error → failed for 60 s, then one more try, then for good', () => {
    const once = recordVideoError(NO_VIDEO_ERRORS, first, true, T0).state;
    const twice = recordVideoError(once, resigned, true, T0 + 2_000);
    expect(twice.refetch).toBe(false);
    expect(canPlayUrl(twice.state, resigned, T0 + 2_000)).toBe(false);
    expect(canPlayUrl(twice.state, signed(2, 'i', 9_999, 'newer'), T0 + 30_000)).toBe(false);
    expect(nextFailedExpiry(twice.state, T0 + 2_000)).toBe(T0 + 2_000 + FAILED_RETRY_MS);
    // Cool-down over → retry allowed.
    const later = T0 + 2_000 + FAILED_RETRY_MS;
    expect(canPlayUrl(twice.state, resigned, later)).toBe(true);
    // Fails again → for good.
    const third = recordVideoError(twice.state, resigned, true, later + 500);
    expect(third.refetch).toBe(false);
    expect(canPlayUrl(third.state, resigned, later + 10 * FAILED_RETRY_MS)).toBe(false);
    expect(nextFailedExpiry(third.state, later)).toBeNull();
    expect(recordVideoError(third.state, resigned, true, later + 1).state).toBe(third.state);
    // A different file (new generation) is a new chance.
    expect(canPlayUrl(third.state, signed(2, 'v2'), later)).toBe(true);
  });

  it('an error during the cool-down changes nothing', () => {
    const cooling = recordVideoError(NO_VIDEO_ERRORS, first, false, T0).state;
    expect(recordVideoError(cooling, first, true, T0 + 1).state).toBe(cooling);
  });

  it('without a refetch handler the first error starts the cool-down', () => {
    const { state, refetch } = recordVideoError(NO_VIDEO_ERRORS, first, false, T0);
    expect(refetch).toBe(false);
    expect(canPlayUrl(state, resigned, T0 + 1)).toBe(false);
    expect(canPlayUrl(state, resigned, T0 + FAILED_RETRY_MS)).toBe(true);
  });

  it('an error long after the last wait / cool-down starts again at 1 (refetch) — app back from the background', () => {
    // 2026-12-09: refetch spent at 16:18, expired URL played at 19:51 → went straight to the cool-down.
    const once = recordVideoError(NO_VIDEO_ERRORS, first, true, T0).state;
    const late = recordVideoError(once, first, true, T0 + STALE_ERROR_MS);
    expect(late.refetch).toBe(true);
    expect(late.state.failed).toEqual({});
    expect(late.state.retrying[mediaKey(first)]).toEqual({ url: first, since: T0 + STALE_ERROR_MS });
    // Just before the stale window it still counts as the second error.
    expect(recordVideoError(once, first, true, T0 + STALE_ERROR_MS - 1).refetch).toBe(false);
    // A cool-down that ended long ago does not turn the next error into »failed for good«.
    const cooling = recordVideoError(NO_VIDEO_ERRORS, first, false, T0).state;
    const afterCool = recordVideoError(cooling, first, true, T0 + FAILED_RETRY_MS + STALE_ERROR_MS);
    expect(afterCool.refetch).toBe(true);
    expect(canPlayUrl(afterCool.state, resigned, T0 + FAILED_RETRY_MS + STALE_ERROR_MS + 1)).toBe(true);
    // Failed for good stays failed.
    const later = T0 + 2_000 + FAILED_RETRY_MS;
    const twice = recordVideoError(once, resigned, true, T0 + 2_000).state;
    const forGood = recordVideoError(twice, resigned, true, later + 500).state;
    expect(recordVideoError(forGood, resigned, true, later + 100 * STALE_ERROR_MS).state).toBe(forGood);
  });

  it('a frame from the video clears its history (the next expiry refetches again)', () => {
    const once = recordVideoError(NO_VIDEO_ERRORS, first, true, T0).state;
    const ready = recordVideoReady(once, resigned);
    expect(ready).toEqual(NO_VIDEO_ERRORS);
    expect(recordVideoError(ready, resigned, true, T0 + 5).refetch).toBe(true);
    const cooled = recordVideoError(NO_VIDEO_ERRORS, first, false, T0).state;
    expect(recordVideoReady(cooled, first).failed).toEqual({});
    expect(recordVideoReady(NO_VIDEO_ERRORS, first)).toBe(NO_VIDEO_ERRORS);
  });
});

it('pending hint and breed narrowing', () => {
  expect(isMediaPending(info({ status: 'pending' }))).toBe(true);
  expect(isMediaPending(info({ status: 'failed' }))).toBe(false);
  expect(toBreedType('border_collie')).toBe('border_collie');
  // M5-R06-02: never coerced into the mutt.
  expect(toBreedType('maine_coon')).toBe('maine_coon');
  expect(toBreedType('poodle')).toBe('unknown');
  expect(toBreedType(null)).toBe('unknown');
});
