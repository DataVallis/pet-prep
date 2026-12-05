#!/usr/bin/env node
/**
 * Publish finished PetPrep reels from Google Drive to YouTube Shorts (@petprep-si).
 * David 2026-12-05: »dej to morma narest da bo avtoamtsko na youtube objavljalo reelse«.
 * Runbook: docs/engineering/YOUTUBE_REELS.md · workflow: .github/workflows/youtube-reels.yml
 *
 * A reel is a Drive file `YYYY-MM-DD_reel-<slug>_vN.mp4` in one of the watched folders
 * (default CGP/videji/promo) with a sibling `.md` of the same name that has a
 * `## YouTube …` section (Naslov / Opis / Nastavitve — format: brand/marketing/VIDEO_PIPELINE
 * rules in MEDIA_DRIVE.md). Per run at most ONE reel is uploaded: the oldest one dated on or
 * after YT_SINCE whose slug is not yet in brand/marketing/youtube-uploads.json and not
 * already on the channel (same title). Only the highest vN of a slug counts; a slug that is
 * already uploaded is never uploaded again (a new version = a new slug).
 *
 *   node scripts/youtube-reels.mjs [--dry-run] [--only <file.mp4>] [--privacy private|unlisted|public] [--scheduled]
 *   (--fix <videoId> with --only <file.mp4>: (re)sets the cover of an uploaded reel and adds it to the
 *   playlist YT_PLAYLIST (default »PetPrep Reels«), as every upload does;
 *   every upload drops a dark lead-in and sets the cover from `Sličica: <s>` in the .md, else the
 *   middle of the longest bright, colourful stretch (pickCover);
 *   --test with --only: upload titled »[TEST] …« (private unless --privacy), not recorded, status re-read after processing — verifies the setup;
 *   --scheduled: the daily cron — only from 17:00 Europe/Ljubljana and only if no reel went up that day)
 *
 * Env: YT_CLIENT_ID, YT_CLIENT_SECRET, YT_REFRESH_TOKEN (channel; scopes youtube.upload +
 * youtube.readonly), YT_DRIVE_REFRESH_TOKEN (Drive owner; scope drive.readonly — falls back to
 * YT_REFRESH_TOKEN), YT_DRIVE_FOLDER_IDS (comma list), YT_PRIVACY (default private),
 * YT_SINCE (YYYY-MM-DD, default 2026-12-04).
 */
import { execFileSync } from 'node:child_process';
import { appendFileSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

export const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..');
export const STATE_FILE = 'brand/marketing/youtube-uploads.json';
export const PROMO_FOLDER_ID = '1MtYyanYgEvA_27BoHsnsIh2sX9HU5DDI'; // Drive PetPrep/CGP/videji/promo (MEDIA_DRIVE.md)
export const DEFAULT_SINCE = '2026-12-04';
export const MAX_BYTES = 2 * 1024 ** 3; // reels are 1–20 MB; refuse anything absurd
const PRIVACY = ['private', 'unlisted', 'public'];

// YouTube category ids (videoCategories.list, region SI/US).
export const CATEGORIES = {
  'film & animation': '1', 'pets & animals': '15', 'people & blogs': '22', comedy: '23',
  entertainment: '24', 'howto & style': '26', education: '27', 'science & technology': '28',
};
export const DEFAULT_CATEGORY = '23'; // Comedy — channel default in MEDIA_DRIVE.md »YouTube kanal«

const REEL_RE = /^(\d{4}-\d{2}-\d{2})_reel-([a-z0-9]+(?:-[a-z0-9]+)*)_v(\d+)\.mp4$/;

/** `2026-12-04_reel-suki-grew-up_v1.mp4` → { date, slug, version, base } or null. */
export function parseReelName(name) {
  const m = REEL_RE.exec(name);
  if (!m) return null;
  return { date: m[1], slug: m[2], version: Number(m[3]), base: name.slice(0, -4) };
}

/** Removes markdown escapes (`\#`, `\_`) and bold markers around a label. */
function clean(line) {
  return line.replace(/\\([\\`*_{}[\]()#+\-.!>])/g, '$1');
}

function label(line, names) {
  const m = new RegExp(`^\\s*(?:[-*]\\s+)?\\**\\s*(?:${names})\\s*\\**\\s*:\\s*\\**\\s*(.*)$`, 'i').exec(line);
  return m ? m[1].trim() : null;
}

/** Hashtags of a text → tags (no `#`, deduped, without `shorts`, ≤ 500 chars total). */
export function hashtagTags(text) {
  const tags = [];
  for (const m of text.matchAll(/(^|[^\w&])#([\p{L}\p{N}_]+)/gu)) {
    const t = m[2];
    if (t.toLowerCase() === 'shorts' || tags.some((x) => x.toLowerCase() === t.toLowerCase())) continue;
    if ([...tags, t].join(',').length > 500) break;
    tags.push(t);
  }
  return tags;
}

/**
 * The YouTube part of a reel's .md → upload metadata. Throws with a readable reason when the
 * section, title or description is missing or breaks a YouTube limit (title ≤ 100, description
 * ≤ 5000, no angle brackets).
 */
export function parseYouTubeSection(markdown) {
  const lines = markdown.replace(/\r\n?/g, '\n').split('\n').map(clean);
  const start = lines.findIndex((l) => /^#{2,3}\s+YouTube\b/i.test(l.trim()));
  if (start === -1) throw new Error('no "## YouTube Shorts" section');
  let end = lines.findIndex((l, i) => i > start && /^#{1,2}\s+\S/.test(l.trim()));
  if (end === -1) end = lines.length;
  const sec = lines.slice(start + 1, end);

  let title = null;
  let cover = null;
  let settings = '';
  const desc = [];
  let inDesc = false;
  for (let i = 0; i < sec.length; i++) {
    const l = sec[i];
    const t = label(l, 'Naslov|Title');
    const d = label(l, 'Opis|Description');
    const s = label(l, 'Nastavitve|Settings');
    const c = label(l, 'Sličica|Naslovnica|Thumbnail|Cover');
    if (c !== null && !inDesc) { const n = Number(c.replace(',', '.').replace(/\s*s$/, '')); if (Number.isFinite(n) && n >= 0) cover = n; continue; }
    if (s !== null) { settings = [s, ...sec.slice(i + 1)].join(' '); break; }
    if (t !== null && title === null && !inDesc) {
      title = t;
      if (!title) { // »Naslov:« alone on its line → the next non-empty line
        let j = i + 1;
        while (j < sec.length && !sec[j].trim()) j++;
        if (j < sec.length) { title = sec[j].trim(); i = j; }
      }
      continue;
    }
    if (d !== null && !inDesc) { inDesc = true; if (d) desc.push(d); continue; }
    if (inDesc) desc.push(l);
  }
  const description = desc.join('\n').replace(/^\n+|\s+$/g, '').replace(/[<>]/g, '');
  if (!title) throw new Error('YouTube section has no "Naslov:" (title)');
  if (!description) throw new Error('YouTube section has no "Opis:" (description)');
  if (/[<>]/.test(title)) throw new Error('title contains < or >');
  if ([...title].length > 100) throw new Error(`title is ${[...title].length} characters (YouTube max 100)`);
  if ([...description].length > 5000) throw new Error('description is over 5000 characters');

  const st = settings.toLowerCase();
  const madeForKids = /\bnot made for kids\b/.test(st) ? false : /made for kids\s*[=:]\s*(yes|da)\b/.test(st);
  const synthetic = !/altered content\s*[=:]\s*(no|ne)\b/.test(st); // AI-generated people / animals → Yes (MEDIA_DRIVE.md)
  const cat = /(?:kategorija|category)\s*[=:]?\s*([a-z &]+)/.exec(st);
  const categoryId = (cat && CATEGORIES[cat[1].trim().replace(/\s+/g, ' ')]) || DEFAULT_CATEGORY;

  const sc = /(?:sličica|naslovnica|thumbnail|cover)\s*[=:]\s*(\d+(?:[.,]\d+)?)/.exec(st);
  if (cover === null && sc) cover = Number(sc[1].replace(',', '.'));
  return { title, description, tags: hashtagTags(`${title}\n${description}`), madeForKids, synthetic, categoryId, language: 'en', cover };
}

/**
 * Drive files → reels to consider, oldest first. Each = the highest version of a slug that has a
 * sibling .md, is dated on/after `since` and whose slug is not in `state`.
 * Returns { queue, skipped: [{ name, reason }] }.
 */
export function planUploads(files, state, since, only = null) {
  const done = new Set((state.uploads ?? []).map((u) => u.slug));
  const mds = new Map(files.filter((f) => f.name.endsWith('.md')).map((f) => [f.name.slice(0, -3), f]));
  const latest = new Map();
  const skipped = [];
  for (const f of files) {
    const r = parseReelName(f.name);
    if (!r) continue;
    const prev = latest.get(r.slug);
    if (!prev || r.version > prev.reel.version) latest.set(r.slug, { file: f, reel: r });
  }
  const queue = [];
  for (const { file, reel } of latest.values()) {
    if (only && file.name !== only) continue;
    if (done.has(reel.slug)) { if (only) skipped.push({ name: file.name, reason: 'slug already uploaded' }); continue; }
    if (!only && reel.date < since) continue;
    const md = mds.get(reel.base);
    if (!md) { skipped.push({ name: file.name, reason: `no ${reel.base}.md next to it` }); continue; }
    queue.push({ video: file, md, ...reel });
  }
  queue.sort((a, b) => a.date.localeCompare(b.date) || a.slug.localeCompare(b.slug));
  return { queue, skipped };
}

/** YYYY-MM-DD of an instant in Europe/Ljubljana. */
export function ljubljanaDate(d) {
  return new Intl.DateTimeFormat('en-CA', { timeZone: 'Europe/Ljubljana', year: 'numeric', month: '2-digit', day: '2-digit' }).format(d);
}

/** True when a reel was already uploaded on the Ljubljana day of `now` (one per day, David 2026-12-05). */
export function uploadedToday(state, now) {
  const today = ljubljanaDate(now);
  return (state.uploads ?? []).some((u) => u.videoId && ljubljanaDate(new Date(u.uploadedAt)) === today);
}

export function readState() {
  try { return JSON.parse(readFileSync(resolve(ROOT, STATE_FILE), 'utf8')); } catch { return { uploads: [] }; }
}

// ---------------------------------------------------------------- Google APIs (fetch, no deps)

async function api(url, init = {}, what = url) {
  const res = await fetch(url, init);
  if (!res.ok) throw new Error(`${what}: HTTP ${res.status} ${(await res.text()).slice(0, 500)}`);
  return res;
}

export async function accessToken(clientId, clientSecret, refreshToken, what) {
  const body = new URLSearchParams({ client_id: clientId, client_secret: clientSecret, refresh_token: refreshToken, grant_type: 'refresh_token' });
  const res = await api('https://oauth2.googleapis.com/token', { method: 'POST', body }, `${what} token`);
  return (await res.json()).access_token;
}

async function driveList(token, folderId) {
  const files = [];
  let pageToken = '';
  do {
    const q = encodeURIComponent(`'${folderId}' in parents and trashed = false`);
    const url = `https://www.googleapis.com/drive/v3/files?q=${q}&pageSize=1000&fields=nextPageToken,files(id,name,mimeType,size)` +
      `&supportsAllDrives=true&includeItemsFromAllDrives=true${pageToken ? `&pageToken=${pageToken}` : ''}`;
    const j = await (await api(url, { headers: { Authorization: `Bearer ${token}` } }, `Drive list ${folderId}`)).json();
    files.push(...j.files.map((f) => ({ ...f, folderId })));
    pageToken = j.nextPageToken ?? '';
  } while (pageToken);
  return files;
}

async function driveDownload(token, file) {
  const url = `https://www.googleapis.com/drive/v3/files/${file.id}?alt=media&supportsAllDrives=true`;
  return Buffer.from(await (await api(url, { headers: { Authorization: `Bearer ${token}` } }, `Drive download ${file.name}`)).arrayBuffer());
}

/** Titles already on the channel (uploads playlist, newest 200) — guards against a lost state commit. */
async function channelTitles(token) {
  const auth = { headers: { Authorization: `Bearer ${token}` } };
  const ch = await (await api('https://www.googleapis.com/youtube/v3/channels?part=contentDetails,snippet&mine=true', auth, 'YouTube channel')).json();
  if (!ch.items?.length) throw new Error('the YouTube token has no channel — authorize as the @petprep-si channel');
  const uploads = ch.items[0].contentDetails.relatedPlaylists.uploads;
  const titles = new Set();
  let pageToken = '';
  for (let page = 0; page < 4; page++) {
    const url = `https://www.googleapis.com/youtube/v3/playlistItems?part=snippet&maxResults=50&playlistId=${uploads}${pageToken ? `&pageToken=${pageToken}` : ''}`;
    const j = await (await api(url, auth, 'YouTube uploads')).json();
    for (const it of j.items ?? []) titles.add(it.snippet.title);
    pageToken = j.nextPageToken ?? '';
    if (!pageToken) break;
  }
  return { channel: ch.items[0].snippet.title, titles };
}

/** Status of an uploaded video once YouTube has processed it (polls up to ~3 min). */
async function videoStatus(token, id) {
  let st = {};
  for (let i = 0; i < 18; i++) {
    const j = await (await api(`https://www.googleapis.com/youtube/v3/videos?part=status&id=${id}`, { headers: { Authorization: `Bearer ${token}` } }, 'YouTube video status')).json();
    st = j.items?.[0]?.status ?? {};
    if (st.uploadStatus && st.uploadStatus !== 'uploaded') break;
    await new Promise((r) => setTimeout(r, 10000));
  }
  return st;
}

// ---------------------------------------------------------------- cover (David 2026-12-05: »pazit da je cover slika ok … prvi frame črn«)

export const COVER_SCAN_SECONDS = 3;
export const COVER_SKIP_END = 3; // the endcard (MEDIA_DRIVE / VIDEO_PIPELINE: 3 s) is never the cover

/** ffmpeg signalstats metadata=print output → [{ t, y, sat }] (time, average luma and saturation). */
export function parseLuma(text) {
  const frames = [];
  let t = null;
  for (const line of text.split('\n')) {
    const m = /pts_time:([0-9.]+)/.exec(line);
    if (m) { t = Number(m[1]); continue; }
    const y = /lavfi\.signalstats\.YAVG=([0-9.]+)/.exec(line);
    if (y && t !== null) frames.push({ t, y: Number(y[1]), sat: 0 });
    const sat = /lavfi\.signalstats\.SATAVG=([0-9.]+)/.exec(line);
    if (sat && frames.length && frames[frames.length - 1].t === t) frames[frames.length - 1].sat = Number(sat[1]);
  }
  return frames;
}

/**
 * Start of the reel without its dark lead-in: the first frame whose luma reaches 60 % of the
 * brightest frame of the first seconds (at least 25). 0 when the reel starts bright.
 */
export function brightStart(frames) {
  if (!frames.length) return 0;
  const max = Math.max(...frames.map((f) => f.y));
  const need = Math.max(25, 0.6 * max);
  const first = frames.find((f) => f.y >= need);
  return first && first.t > 0.04 ? first.t : 0;
}

/**
 * Default cover time: among frames sampled across the reel (without the first 0.5 s and the
 * endcard), the brightest, most colourful ones (score ≥ 95 % of the best, score = luma + 4 ×
 * saturation) form runs; the cover is the middle of the longest run — a settled frame, not a
 * transition (the first auto-picked Suki cover was a dim cross-fade, David 2026-12-05).
 */
export function pickCover(frames, duration) {
  const pool = frames.filter((f) => f.t >= 0.5 && f.t <= Math.max(0.5, duration - COVER_SKIP_END));
  if (!pool.length) return 0.5;
  const score = (f) => f.y + 4 * f.sat;
  const best = Math.max(...pool.map(score));
  let run = [];
  let longest = [];
  for (const f of pool) {
    if (score(f) >= 0.95 * best) run.push(f);
    else run = [];
    if (run.length > longest.length) longest = [...run];
  }
  return longest[Math.floor((longest.length - 1) / 2)].t;
}

function ff(bin, argv) {
  return execFileSync(bin, argv, { encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'], maxBuffer: 64 * 1024 * 1024 });
}

/**
 * Drops a dark lead-in (fade from black) and grabs the cover frame. Returns { bytes, cover (JPEG
 * buffer), trimmed (seconds cut), coverAt }. Needs ffmpeg on PATH (the workflow installs it).
 */
export function prepareVideo(bytes, coverAt = null) {
  const dir = mkdtempSync(join(tmpdir(), 'reel-'));
  try {
    const src = join(dir, 'in.mp4');
    writeFileSync(src, bytes);
    const luma = parseLuma(ff('ffmpeg', ['-hide_banner', '-nostats', '-loglevel', 'error', '-t', String(COVER_SCAN_SECONDS), '-i', src, '-vf', 'signalstats,metadata=print:file=-', '-an', '-f', 'null', '-']));
    const start = brightStart(luma);
    let out = src;
    if (start > 0) {
      out = join(dir, 'trimmed.mp4');
      ff('ffmpeg', ['-hide_banner', '-loglevel', 'error', '-ss', start.toFixed(3), '-i', src, '-map', '0', '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '18', '-pix_fmt', 'yuv420p', '-c:a', 'copy', '-movflags', '+faststart', out]);
    }
    const duration = Number(ff('ffprobe', ['-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', out]).trim()) || 0;
    const sampled = parseLuma(ff('ffmpeg', ['-hide_banner', '-nostats', '-loglevel', 'error', '-i', out, '-vf', 'fps=2,signalstats,metadata=print:file=-', '-an', '-f', 'null', '-']));
    const at = coverAt ?? pickCover(sampled, duration);
    const jpg = join(dir, 'cover.jpg');
    ff('ffmpeg', ['-hide_banner', '-loglevel', 'error', '-ss', at.toFixed(3), '-i', out, '-frames:v', '1', '-q:v', '2', jpg]);
    return { bytes: readFileSync(out), cover: readFileSync(jpg), trimmed: start, coverAt: at };
  } finally {
    rmSync(dir, { recursive: true, force: true });
  }
}

/** thumbnails.set — custom cover (channel needs custom thumbnails enabled). */
async function setThumbnail(token, videoId, jpeg) {
  await api(`https://www.googleapis.com/upload/youtube/v3/thumbnails/set?videoId=${videoId}&uploadType=media`, {
    method: 'POST', headers: { Authorization: `Bearer ${token}`, 'Content-Type': 'image/jpeg', 'Content-Length': String(jpeg.length) }, body: jpeg,
  }, 'YouTube thumbnail');
}

async function coverStep(token, videoId, prepared) {
  try {
    await setThumbnail(token, videoId, prepared.cover);
    summary(`- 🖼 cover set from ${prepared.coverAt}s${prepared.trimmed ? ` (dark lead-in of ${prepared.trimmed.toFixed(2)}s cut)` : ''}`);
  } catch (e) {
    summary(`- ⚠️ cover not set: ${e.message.slice(0, 200)} — set it in YouTube Studio (YOUTUBE_REELS.md §1)`);
  }
}

// ---------------------------------------------------------------- playlist (David 2026-12-05: »ni pa dalo na petprep reels listo«)

export const DEFAULT_PLAYLIST = 'PetPrep Reels';
const playlistTitle = (env) => env.YT_PLAYLIST || DEFAULT_PLAYLIST;

/** Id of the channel's playlist with this exact title (playlists.list mine=true). */
async function findPlaylist(token, title) {
  let pageToken = '';
  for (let page = 0; page < 10; page++) {
    const url = `https://www.googleapis.com/youtube/v3/playlists?part=snippet&mine=true&maxResults=50${pageToken ? `&pageToken=${pageToken}` : ''}`;
    const j = await (await api(url, { headers: { Authorization: `Bearer ${token}` } }, 'YouTube playlists')).json();
    const hit = (j.items ?? []).find((p) => p.snippet.title.trim().toLowerCase() === title.trim().toLowerCase());
    if (hit) return hit.id;
    pageToken = j.nextPageToken ?? '';
    if (!pageToken) return null;
  }
  return null;
}

/** Adds the video to the playlist (needs the `youtube` scope); a failure only warns. */
async function playlistStep(token, videoId, env) {
  const title = playlistTitle(env);
  try {
    const id = await findPlaylist(token, title);
    if (!id) { summary(`- ⚠️ playlist »${title}« not found on the channel — not added`); return; }
    await api('https://www.googleapis.com/youtube/v3/playlistItems?part=snippet', {
      method: 'POST', headers: { Authorization: `Bearer ${token}`, 'Content-Type': 'application/json' },
      body: JSON.stringify({ snippet: { playlistId: id, resourceId: { kind: 'youtube#video', videoId } } }),
    }, 'YouTube playlist insert');
    summary(`- 📃 added to playlist »${title}«`);
  } catch (e) {
    summary(`- ⚠️ not added to »${title}«: ${e.message.slice(0, 200)} — the channel token needs the \`youtube\` scope (YOUTUBE_REELS.md §4 step 5)`);
  }
}

/** A test upload (--test): private, »[TEST]« title so it never matches the real reel's title. */
export function testMeta(meta) {
  return { ...meta, title: [...`[TEST] ${meta.title}`].slice(0, 100).join('') };
}

/** videos.insert body for a parsed .md. */
export function videoResource(meta, privacy) {
  return {
    snippet: { title: meta.title, description: meta.description, tags: meta.tags, categoryId: meta.categoryId, defaultLanguage: meta.language, defaultAudioLanguage: meta.language },
    status: { privacyStatus: privacy, selfDeclaredMadeForKids: meta.madeForKids, containsSyntheticMedia: meta.synthetic, embeddable: true },
  };
}

async function youtubeUpload(token, resource, bytes) {
  const init = await api('https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&part=snippet,status', {
    method: 'POST',
    headers: { Authorization: `Bearer ${token}`, 'Content-Type': 'application/json; charset=UTF-8', 'X-Upload-Content-Type': 'video/mp4', 'X-Upload-Content-Length': String(bytes.length) },
    body: JSON.stringify(resource),
  }, 'YouTube upload session');
  const location = init.headers.get('location');
  if (!location) throw new Error('YouTube upload session: no Location header');
  const res = await api(location, { method: 'PUT', headers: { 'Content-Type': 'video/mp4', 'Content-Length': String(bytes.length) }, body: bytes }, 'YouTube upload');
  return res.json();
}

// ---------------------------------------------------------------- main

function out(key, value) {
  if (process.env.GITHUB_OUTPUT) appendFileSync(process.env.GITHUB_OUTPUT, `${key}=${value}\n`);
}
function summary(line) {
  console.log(line);
  if (process.env.GITHUB_STEP_SUMMARY) appendFileSync(process.env.GITHUB_STEP_SUMMARY, `${line}\n`);
}

function args(argv) {
  const a = { dryRun: false, only: null, privacy: null, scheduled: false, test: false, fix: null };
  for (let i = 0; i < argv.length; i++) {
    if (argv[i] === '--dry-run') a.dryRun = true;
    else if (argv[i] === '--only') a.only = argv[++i] || null;
    else if (argv[i] === '--privacy') a.privacy = argv[++i] || null;
    else if (argv[i] === '--scheduled') a.scheduled = true;
    else if (argv[i] === '--test') a.test = true;
    else if (argv[i] === '--fix') a.fix = argv[++i] || null;
    else throw new Error(`unknown argument ${argv[i]}`);
  }
  return a;
}

async function main() {
  const a = args(process.argv.slice(2));
  const env = process.env;
  if (a.test && !a.only) throw new Error('--test needs --only <file.mp4>');
  if (a.fix && (!a.only || !/^[\w-]{11}$/.test(a.fix))) throw new Error('--fix needs a video id and --only <file.mp4>');
  const privacy = a.test ? a.privacy || 'private' : a.privacy || env.YT_PRIVACY || 'private';
  if (!PRIVACY.includes(privacy)) throw new Error(`privacy must be one of ${PRIVACY.join(', ')}`);
  const since = env.YT_SINCE || DEFAULT_SINCE;
  if (!/^\d{4}-\d{2}-\d{2}$/.test(since)) throw new Error('YT_SINCE must be YYYY-MM-DD');
  const folders = (env.YT_DRIVE_FOLDER_IDS || PROMO_FOLDER_ID).split(',').map((s) => s.trim()).filter(Boolean);
  for (const k of ['YT_CLIENT_ID', 'YT_CLIENT_SECRET', 'YT_REFRESH_TOKEN']) {
    if (!env[k]) throw new Error(`secret ${k} is not set — see docs/engineering/YOUTUBE_REELS.md`);
  }

  if (a.scheduled) {
    const hour = Number(new Intl.DateTimeFormat('en-GB', { timeZone: 'Europe/Ljubljana', hour: '2-digit', hourCycle: 'h23' }).format(new Date()));
    if (hour < 17) { summary(`Scheduled run before 17:00 Ljubljana (${hour}h) — nothing to do.`); return; }
    if (uploadedToday(readState(), new Date())) { summary('A reel was already published today (Ljubljana) — one per day.'); return; }
  }

  const driveToken = await accessToken(env.YT_CLIENT_ID, env.YT_CLIENT_SECRET, env.YT_DRIVE_REFRESH_TOKEN || env.YT_REFRESH_TOKEN, 'Drive');
  const files = (await Promise.all(folders.map((f) => driveList(driveToken, f)))).flat();
  const state = readState();
  if (a.fix) {
    const video = files.find((f) => f.name === a.only);
    const md = files.find((f) => f.name === `${a.only.replace(/\.mp4$/, '')}.md`);
    if (!video || !md) throw new Error(`${a.only} or its .md not found on Drive`);
    const meta = parseYouTubeSection((await driveDownload(driveToken, md)).toString('utf8'));
    const prepared = prepareVideo(await driveDownload(driveToken, video), meta.cover);
    const ytToken = await accessToken(env.YT_CLIENT_ID, env.YT_CLIENT_SECRET, env.YT_REFRESH_TOKEN, 'YouTube');
    summary(`### YouTube reels — fix cover + playlist of ${a.fix}`);
    if (a.dryRun) { summary(`- 🧪 would set the cover from ${prepared.coverAt}s and add it to »${playlistTitle(env)}«`); return; }
    await coverStep(ytToken, a.fix, prepared);
    await playlistStep(ytToken, a.fix, env);
    return;
  }
  const { queue, skipped } = planUploads(files, state, since, a.only);
  summary(`### YouTube reels — ${a.dryRun ? 'dry run' : privacy}`);
  summary(`Drive: ${files.length} file(s) in ${folders.length} folder(s); since ${since}; ${queue.length} candidate(s).`);
  for (const s of skipped) summary(`- ⚠️ skipped \`${s.name}\`: ${s.reason}`);

  const ytToken = await accessToken(env.YT_CLIENT_ID, env.YT_CLIENT_SECRET, env.YT_REFRESH_TOKEN, 'YouTube');
  const { channel, titles } = await channelTitles(ytToken);
  summary(`Channel: ${channel}`);

  for (const item of queue) {
    let meta;
    try {
      meta = parseYouTubeSection((await driveDownload(driveToken, item.md)).toString('utf8'));
    } catch (e) {
      summary(`- ⚠️ skipped \`${item.video.name}\`: ${item.md.name} — ${e.message}`);
      continue;
    }
    if (titles.has(meta.title)) {
      summary(`- ⏭ \`${item.video.name}\`: a video titled »${meta.title}« is already on the channel — recorded, not uploaded`);
      if (!a.dryRun) {
        state.uploads = [...(state.uploads ?? []), { slug: item.slug, file: item.video.name, driveFileId: item.video.id, videoId: null, privacy: null, title: meta.title, uploadedAt: new Date().toISOString(), note: 'already on the channel' }];
        writeFileSync(resolve(ROOT, STATE_FILE), `${JSON.stringify(state, null, 2)}\n`);
        out('recorded', item.slug);
      }
      continue;
    }
    if (a.test) meta = testMeta(meta);
    const resource = videoResource(meta, privacy);
    if (a.dryRun) {
      summary(`- 🧪 would upload \`${item.video.name}\` as **${privacy}**: »${meta.title}« (tags ${meta.tags.join(', ') || '–'}, category ${meta.categoryId}, made for kids ${meta.madeForKids}, altered ${meta.synthetic})`);
      return;
    }
    if (Number(item.video.size) > MAX_BYTES) throw new Error(`${item.video.name} is larger than ${MAX_BYTES} bytes`);
    const prepared = prepareVideo(await driveDownload(driveToken, item.video), meta.cover);
    const v = await youtubeUpload(ytToken, resource, prepared.bytes);
    await coverStep(ytToken, v.id, prepared);
    if (!a.test) await playlistStep(ytToken, v.id, env);
    const got = v.status?.privacyStatus ?? privacy;
    if (a.test) {
      summary(`- 🧪 test upload \`${item.video.name}\` → https://youtube.com/shorts/${v.id} (${got}) »${meta.title}« — not recorded; delete it in YouTube Studio when checked`);
      const st = await videoStatus(ytToken, v.id);
      summary(`- 🧪 after processing: privacy **${st.privacyStatus}**, upload ${st.uploadStatus}${st.rejectionReason ? `, rejected: ${st.rejectionReason}` : ''}${st.failureReason ? `, failed: ${st.failureReason}` : ''}${st.privacyStatus !== privacy ? ' ⚠️ not what was requested (locked?)' : ''}`);
      return;
    }
    state.uploads = [...(state.uploads ?? []), { slug: item.slug, file: item.video.name, driveFileId: item.video.id, videoId: v.id, privacy: got, title: meta.title, uploadedAt: new Date().toISOString() }];
    writeFileSync(resolve(ROOT, STATE_FILE), `${JSON.stringify(state, null, 2)}\n`);
    out('recorded', item.slug);
    out('video_id', v.id);
    summary(`- ✅ uploaded \`${item.video.name}\` → https://youtube.com/shorts/${v.id} (${got}) »${meta.title}«`);
    if (got !== privacy) summary(`- ⚠️ requested ${privacy}, YouTube set ${got} — check YouTube Studio (YOUTUBE_REELS.md §3)`);
    return; // one reel per run
  }
  summary('Nothing to upload.');
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
  main().catch((e) => { console.error(`youtube-reels: ${e.message}`); process.exit(1); });
}
