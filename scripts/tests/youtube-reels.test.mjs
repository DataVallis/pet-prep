// Tests for scripts/youtube-reels.mjs (reels Drive → YouTube Shorts, David 2026-12-05).
// Run: node --test scripts/tests/youtube-reels.test.mjs
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { brightStart, DEFAULT_CATEGORY, hashtagTags, parseLuma, parseReelName, parseYouTubeSection, pickCover, planUploads, readState, videoResource } from '../youtube-reels.mjs';

// Shape of the real Drive file 2026-12-04_reel-suki-grew-up_v1.md (Drive export escapes # and _).
const SUKI = `\\# Reel »Suki grew up« — TikTok, Instagram, YouTube Shorts — 4. 12. 2026

Video: 2026-12-04\\_reel-suki-grew-up\\_v1.mp4 (1080×1920, 17 s)

\\#\\# TikTok

Your kid wants a puppy? 🐶 #walkyourpet #PetPrep #momtok

\\#\\# YouTube Shorts

Kanal: @petprep-si (https://www.youtube.com/@petprep-si)

Naslov: Puppies don't stay puppies 🐶 Suki grew up in 4 weeks | PetPrep \\#shorts

Opis:
In PetPrep one real week is one month of your pet's life.

The cute phase is short.

🐾 Walk your pet. \\#walkyourpet
PetPrep — a realistic AI pet that lets kids prove they're ready for a real one.
🌐 petprep.si · Instagram & TikTok: @petprep.si

Nastavitve: Not made for kids, Altered content = Yes, kategorija Pets & Animals, jezik English.

\\#\\# Opombe

notes that must not leak
`;

test('parses reel file names', () => {
  assert.deepEqual(parseReelName('2026-12-04_reel-suki-grew-up_v1.mp4'), { date: '2026-12-04', slug: 'suki-grew-up', version: 1, base: '2026-12-04_reel-suki-grew-up_v1' });
  assert.equal(parseReelName('2026-12-04_reel-suki-grew-up_v12.mp4').version, 12);
  for (const n of ['2026-12-04_reel-suki_v1.md', '2026-10-31_tamagotchi-reel_v2.mp4', 'PetPrep_promo_v3.mp4', '2026-12-04_reel-Suki_v1.mp4']) assert.equal(parseReelName(n), null, n);
});

test('reads title, description and settings of the YouTube section only', () => {
  const m = parseYouTubeSection(SUKI);
  assert.equal(m.title, "Puppies don't stay puppies 🐶 Suki grew up in 4 weeks | PetPrep #shorts");
  assert.match(m.description, /^In PetPrep one real week/);
  assert.match(m.description, /🌐 petprep\.si · Instagram & TikTok: @petprep\.si$/);
  assert.doesNotMatch(m.description, /Nastavitve|notes that must not leak|momtok/);
  assert.deepEqual(m.tags, ['walkyourpet']);
  assert.equal(m.madeForKids, false);
  assert.equal(m.synthetic, true);
  assert.equal(m.categoryId, '15');
  assert.equal(m.language, 'en');
});

test('title on the next line, bold labels, defaults when settings are missing', () => {
  const m = parseYouTubeSection('## YouTube Shorts\n\n**Naslov:**\nWeek 3 | 12 Weeks\n\n**Opis:** First line #dogtok #DogTok\nsecond <b>line</b>\n');
  assert.equal(m.title, 'Week 3 | 12 Weeks');
  assert.equal(m.description, 'First line #dogtok #DogTok\nsecond bline/b');
  assert.deepEqual(m.tags, ['dogtok']);
  assert.equal(m.categoryId, DEFAULT_CATEGORY);
  assert.equal(m.madeForKids, false);
  assert.equal(m.synthetic, true);
});

test('explicit settings: Altered content = No, Made for kids = Yes', () => {
  const m = parseYouTubeSection('## YouTube\nNaslov: T\nOpis: D\nNastavitve: Made for kids = Yes, Altered content = No');
  assert.equal(m.madeForKids, true);
  assert.equal(m.synthetic, false);
});

test('refuses a missing section, title or description and an over-long title', () => {
  assert.throws(() => parseYouTubeSection('## TikTok\nhello'), /no "## YouTube Shorts" section/);
  assert.throws(() => parseYouTubeSection('## YouTube Shorts\nOpis: x'), /no "Naslov:"/);
  assert.throws(() => parseYouTubeSection('## YouTube Shorts\nNaslov: x\n'), /no "Opis:"/);
  assert.throws(() => parseYouTubeSection(`## YouTube Shorts\nNaslov: ${'a'.repeat(101)}\nOpis: x`), /101 characters/);
  assert.throws(() => parseYouTubeSection('## YouTube Shorts\nNaslov: a <b>\nOpis: x'), /< or >/);
});

test('hashtag tags: dedupe case-insensitively, drop #shorts, ignore anchors in URLs, cap 500 chars', () => {
  assert.deepEqual(hashtagTags('#Shorts #PetPrep #petprep x&#39; a#b #walkyourpet'), ['PetPrep', 'walkyourpet']);
  const many = Array.from({ length: 80 }, (_, i) => `#tag${String(i).padStart(4, '0')}x`).join(' ');
  assert.ok(hashtagTags(many).join(',').length <= 500);
});

const f = (name, id = name) => ({ id, name, size: '100' });

test('plan: newest version per slug, needs its .md, respects since + state, oldest first', () => {
  const files = [
    f('2026-12-06_reel-b_v1.mp4'), f('2026-12-06_reel-b_v1.md'),
    f('2026-12-05_reel-a_v1.mp4'), f('2026-12-05_reel-a_v1.md'), f('2026-12-05_reel-a_v2.mp4'), f('2026-12-05_reel-a_v2.md'),
    f('2026-12-07_reel-c_v1.mp4'),
    f('2026-11-18_reel-old_v1.mp4'), f('2026-11-18_reel-old_v1.md'),
    f('2026-12-08_reel-done_v1.mp4'), f('2026-12-08_reel-done_v1.md'),
    f('notes.txt'),
  ];
  const { queue, skipped } = planUploads(files, { uploads: [{ slug: 'done' }] }, '2026-12-04');
  assert.deepEqual(queue.map((q) => q.video.name), ['2026-12-05_reel-a_v2.mp4', '2026-12-06_reel-b_v1.mp4']);
  assert.equal(queue[0].md.name, '2026-12-05_reel-a_v2.md');
  assert.deepEqual(skipped, [{ name: '2026-12-07_reel-c_v1.mp4', reason: 'no 2026-12-07_reel-c_v1.md next to it' }]);
});

test('plan --only: ignores since, still never re-uploads an uploaded slug', () => {
  const files = [f('2026-11-18_reel-old_v1.mp4'), f('2026-11-18_reel-old_v1.md')];
  assert.equal(planUploads(files, { uploads: [] }, '2026-12-04', '2026-11-18_reel-old_v1.mp4').queue.length, 1);
  const r = planUploads(files, { uploads: [{ slug: 'old' }] }, '2026-12-04', '2026-11-18_reel-old_v1.mp4');
  assert.equal(r.queue.length, 0);
  assert.equal(r.skipped[0].reason, 'slug already uploaded');
});

test('video resource: privacy, not for kids, AI disclosure, English', () => {
  const r = videoResource(parseYouTubeSection(SUKI), 'public');
  assert.equal(r.status.privacyStatus, 'public');
  assert.equal(r.status.selfDeclaredMadeForKids, false);
  assert.equal(r.status.containsSyntheticMedia, true);
  assert.equal(r.snippet.defaultLanguage, 'en');
  assert.equal(r.snippet.categoryId, '15');
});

test('committed state file is valid', () => {
  const s = readState();
  assert.ok(Array.isArray(s.uploads));
  const slugs = s.uploads.map((u) => u.slug);
  assert.equal(new Set(slugs).size, slugs.length, 'a slug is recorded twice');
  for (const u of s.uploads) assert.match(u.slug, /^[a-z0-9]+(-[a-z0-9]+)*$/);
});

test('one reel per Ljubljana day', async () => {
  const { uploadedToday, ljubljanaDate } = await import('../youtube-reels.mjs');
  assert.equal(ljubljanaDate(new Date('2026-12-05T23:30:00Z')), '2026-12-06'); // CET = UTC+1
  assert.equal(ljubljanaDate(new Date('2026-07-01T22:30:00Z')), '2026-07-02'); // CEST = UTC+2
  const state = { uploads: [{ slug: 'a', videoId: 'x', uploadedAt: '2026-12-05T16:00:00Z' }, { slug: 'b', videoId: null, uploadedAt: '2026-12-06T16:00:00Z' }] };
  assert.equal(uploadedToday(state, new Date('2026-12-05T17:00:00Z')), true);
  assert.equal(uploadedToday(state, new Date('2026-12-06T16:00:00Z')), false); // a recorded-only entry does not count
});

test('test uploads get a [TEST] title that never matches the real one, max 100 chars', async () => {
  const { testMeta } = await import('../youtube-reels.mjs');
  assert.equal(testMeta({ title: 'Hello' }).title, '[TEST] Hello');
  assert.equal([...testMeta({ title: 'é'.repeat(100) }).title].length, 100);
});

test('cover time from the .md: Sličica / Thumbnail label, decimal comma, invalid ignored', () => {
  const base = '## YouTube Shorts\n\nNaslov: A\n\nOpis: B\n';
  assert.equal(parseYouTubeSection(base).cover, null);
  assert.equal(parseYouTubeSection(base.replace('Opis', 'Sličica: 5,5 s\n\nOpis')).cover, 5.5);
  assert.equal(parseYouTubeSection(base.replace('Opis', '**Thumbnail:** 3\n\nOpis')).cover, 3);
  assert.equal(parseYouTubeSection(base.replace('Opis', 'Sličica: soon\n\nOpis')).cover, null);
});

const frame = (t, y, sat = 0) => `frame:0 pts:0 pts_time:${t}\nlavfi.signalstats.YAVG=${y}\nlavfi.signalstats.SATAVG=${sat}\n`;

test('parseLuma reads time, luma and saturation per frame', () => {
  assert.deepEqual(parseLuma(frame(0, 2.5, 1) + frame(0.04, 80, 20)), [{ t: 0, y: 2.5, sat: 1 }, { t: 0.04, y: 80, sat: 20 }]);
});

test('brightStart skips a dark lead-in, keeps a reel that starts bright', () => {
  const fade = [0, 0.2, 0.4, 0.6, 0.8].map((t, i) => ({ t, y: [3, 10, 30, 90, 100][i], sat: 0 }));
  assert.equal(brightStart(fade), 0.6);
  assert.equal(brightStart([{ t: 0, y: 70, sat: 0 }, { t: 0.04, y: 72, sat: 0 }]), 0);
  assert.equal(brightStart([]), 0);
});

test('pickCover: middle of the longest bright run, never the first 0.5 s or the endcard', () => {
  const frames = [];
  for (let t = 0; t <= 17; t += 0.5) frames.push({ t, y: t >= 4 && t <= 7 ? 120 : t === 9 ? 125 : t >= 15 ? 200 : 40, sat: 10 });
  assert.equal(pickCover(frames, 17), 5.5);
  assert.equal(pickCover([], 10), 0.5);
});

test('scheduled window: from 17:00 through the night until noon (late GitHub crons)', async () => {
  const { scheduledWindowOpen } = await import('../youtube-reels.mjs');
  assert.equal(scheduledWindowOpen(17), true);
  assert.equal(scheduledWindowOpen(23), true);
  assert.equal(scheduledWindowOpen(2), true); // 2026-12-09: cron started 01:46 UTC = 02:46 Ljubljana
  assert.equal(scheduledWindowOpen(11), true);
  assert.equal(scheduledWindowOpen(12), false);
  assert.equal(scheduledWindowOpen(16), false);
});
