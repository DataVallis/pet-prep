#!/usr/bin/env node
/**
 * Animal & breed registry export (M5-R11, David 2026-10-09 / 2026-10-10) — build-time data for
 * the register on the marketing website (repo DataVallis/pet-prep-website: /animals,
 * /animals/<species>, /animals/<species>/<breed>; SL /zivali/…).
 *
 * ONE source of truth: this script only READS research, game config and app strings and writes
 * one stable JSON file; nothing is typed in twice.
 *
 *   docs/research/dog-data/data.json, sources.md   dog facts (S…) + David's game decisions
 *   docs/research/cat-data/data.json, sources.md   cat facts (C…) + David's game decisions
 *   backend/config/breed_suitability.php           "Primerno za" / "Upoštevajte" tags
 *   mobile/src/i18n/locales/{en,sl}/pet.json       the app's wording of those tags
 *   mobile/src/i18n/locales/{en,sl}/family.json    the app's breed names (→ names + URL slugs)
 *
 * Model (schema 2, David 2026-10-10: "the register must scale to ~300 breeds and many species"):
 *   species[]  id, URL slug + names (EN/SL), status, free plan, which fact groups / filters /
 *              comparison rows it has, species-wide facts (meals, life stages, litter …)
 *   breeds[]   species, availability (in_app | coming_soon | info_only), names, slugs,
 *              synonyms, facets (filters), facts[] (generic items), compare map, health,
 *              suitability tags, game rules, source ids
 *   sources[]  every cited source (S… dogs, C… cats) with publisher, title and URL
 *
 * `availability` is DERIVED (David 2026-10-13: the site must show what users really have):
 *   in_app      the breed is in docs/research/app-release.json (the JS bundle of the last
 *               production store build / OTA update — scripts/record-app-release.mjs)
 *   coming_soon in the register and the game, but not released yet (merged on main only)
 *   info_only   `availability: 'info_only'` on the SPECIES entry (research only, not playable)
 * A SPECIES entry never says in_app / coming_soon itself. The website only renders it.
 *
 * Fact items are generic so the website can render any species without species-specific layout:
 *   { group, field, kind: quantity | category | statement, value, unit?, qualifier?, context?,
 *     note?, source_ids, ref, confidence }
 *
 * Rules (enforced here and in scripts/tests/export-breed-registry.test.mjs):
 *  - a FACT comes only from a data.json entry with a non-null source_id (UNSOURCED never);
 *  - quotes are never exported (breed standards are copyrighted; the site paraphrases);
 *  - health items carry a key + source, never the value text (no cancer percentages);
 *  - GAME values come from a recorded David decision (`decision`) or a sourced value; dog step
 *    goals are minutes × steps per minute and checked against data.json; the test compares
 *    every game number with BreedStageParamsSeeder::rows() / catRows() when PHP is available;
 *  - deterministic output: fixed order, no timestamps; `inputs` holds SHA-256 of every input —
 *    for the app's i18n files (pet.json / family.json) only of the part the export reads (`covers`),
 *    so an unrelated app string never makes the committed register stale (David 2026-10-15).
 *
 * Where each game number comes from (data.json paths):
 *  dogs  steps per minute ......... dog general_by_size.exercise.steps_conversion (S45)
 *        puppy minutes per month .. dog proposed_game_parameters.walk_minutes_puppy (decision)
 *        meals by stage ........... dog proposed_game_parameters.feed_windows (decision)
 *        stage starts / arrival ... dog proposed_game_parameters.arrival_age_months (+ per breed)
 *        per breed ................ see DOG_GAME below
 *  cats  stage starts / arrival ... cat general.arrival_age.* (+ <breed>.arrival_age_kitten for pedigree cats)
 *        meals by stage ........... cat general.meals_per_day.*
 *        play sessions ............ cat general.play.game_sessions_{kitten,adult}, game_min_gap
 *        litter ................... cat general.litter.game_uses_per_day_*, game_scoop_deadline,
 *                                   full_change
 *        grooming (pedigree cats) . cat <breed>.grooming.game_sessions_per_week (Maine Coon, British Shorthair, Ragdoll, Siberian, Norwegian Forest Cat, Bengal)
 *  dogs  grooming (M5-R13) ........ dog proposed_game_parameters.<breed>.grooming (every brushed dog breed; not the mutt / Border Collie)
 *  dogs  care tasks (M5-R14–R20) .. DOG_CARE_TASKS / DOG_NO_WALK_IN_HEAT (rules `care_task`, `no_walk_in_heat`; only sourced frequencies)
 *
 * Breed portraits (M5-R11, David 2026-10-10 — optional input):
 *   docs/research/breed-portraits/manifest.json      written by `php artisan breeds:portraits`
 *   docs/research/breed-portraits/<species>/<slug>.webp   AI-generated photos
 * Each breed gets `portrait: { file, width, height, kind }` (null when the manifest has none).
 * `kind` is "ai_photo" (David 2026-10-10: realistic photos): the website MUST label it "AI-generated photo".
 * The older "ai_illustration" (first portraits, same day) is still accepted and passed through; the
 * website labels it "AI-generated illustration".
 * `file` is the basename; the website serves it from public/animals/<species.slug.en>/<file>
 * (e.g. public/animals/dogs/border-collie.webp). Copy the files there with
 *   node scripts/export-breed-registry.mjs --copy-portraits ../pet-prep-website/public
 * (writes the registry as usual, then copies every portrait of the export into
 * <dir>/animals/<species slug>/). The registry JSON goes to src/content/registry/registry.json.
 *
 * Colour variants (M5-R11-08, David 2026-10-26 — `breeds:portraits --colours`, manifest
 * `colour_variants`, files <species>/<slug>--<colour key>.webp): a breed with at least one
 * committed variant gets `portrait.colours`, ordered like backend/config/breed_colours.php:
 *   { key, label: { en, sl }, file: "<species>/<slug>--<key>.webp" }   one per committed variant
 *   { key, label: { en, sl }, file: "<species>/<slug>.webp", default: true }   the default portrait
 * (labels = the app's colour-picker labels from breed_colours.php; the default portrait's colour
 * = its manifest `colour`, else the breed's first colour — as BreedPortraitService). `file` here
 * keeps the species folder of the manifest (unlike `portrait.file`); the website serves
 * basename(file) from public/animals/<species.slug.en>/. No variants → no `colours` key.
 * `--copy-portraits` copies the variant files too.
 *
 * Usage: node scripts/export-breed-registry.mjs [--out F | --check | --stdout] [--copy-portraits DIR]
 * No dependencies (Node ≥ 20).
 */
import { createHash } from 'node:crypto';
import { copyFileSync, existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { basename, dirname, isAbsolute, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { APP_RELEASE, releasedBreeds } from './record-app-release.mjs';

export const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..');
export const SCHEMA_VERSION = 2;
export const DEFAULT_OUT = 'docs/research/breed-registry.json';
export const INPUTS = {
  dog_data: 'docs/research/dog-data/data.json',
  dog_sources: 'docs/research/dog-data/sources.md',
  cat_data: 'docs/research/cat-data/data.json',
  cat_sources: 'docs/research/cat-data/sources.md',
  suitability: 'backend/config/breed_suitability.php',
  labels_en: 'mobile/src/i18n/locales/en/pet.json',
  labels_sl: 'mobile/src/i18n/locales/sl/pet.json',
  family_en: 'mobile/src/i18n/locales/en/family.json',
  family_sl: 'mobile/src/i18n/locales/sl/family.json',
  checklist_data: 'docs/research/breeder-checklist/data.json',
  checklist_sources: 'docs/research/breeder-checklist/sources.md',
  app_release: APP_RELEASE,
  breed_colours: 'backend/config/breed_colours.php',
};

/** Optional input: AI breed portraits (`php artisan breeds:portraits`); missing → every portrait null. */
export const PORTRAITS_DIR = 'docs/research/breed-portraits';
export const PORTRAIT_MANIFEST = `${PORTRAITS_DIR}/manifest.json`;
/** `ai_photo` = current; `ai_illustration` = older manifests, still read. */
export const PORTRAIT_KINDS = ['ai_photo', 'ai_illustration'];

/** URL words that a breed slug may never take (the comparison page lives next to the breeds). */
export const RESERVED_SLUGS = ['compare', 'primerjava'];


// ─── PHP literal parser ──────────────────────────────────────────────────────

/**
 * Parses `<?php … return <literal>;` where <literal> is built from arrays
 * (`[ … ]`), strings, numbers, true / false / null. Comments are skipped.
 * Anything else (function calls, constants, env(), concatenation) throws, so a
 * config change that this export cannot read safely fails loudly.
 * A PHP list becomes a JS array, an array with keys a plain object (key order kept).
 */
export function parsePhpReturn(source, name = 'breed_suitability.php') {
  let i = 0;
  const n = source.length;
  const fail = (msg) => {
    const line = source.slice(0, i).split('\n').length;
    throw new Error(`${name}: ${msg} (line ${line})`);
  };

  const skip = () => {
    for (;;) {
      while (i < n && /\s/.test(source[i])) i++;
      if (source.startsWith('//', i) || (source[i] === '#' && source[i + 1] !== '[')) {
        while (i < n && source[i] !== '\n') i++;
      } else if (source.startsWith('/*', i)) {
        const end = source.indexOf('*/', i + 2);
        if (end < 0) fail('unterminated comment');
        i = end + 2;
      } else {
        return;
      }
    }
  };

  const expect = (tok) => {
    skip();
    if (!source.startsWith(tok, i)) fail(`expected "${tok}"`);
    i += tok.length;
  };

  const parseString = () => {
    const quote = source[i++];
    let out = '';
    while (i < n && source[i] !== quote) {
      const c = source[i++];
      if (c === '\\') {
        const e = source[i++];
        if (quote === "'") {
          out += e === "'" || e === '\\' ? e : `\\${e}`;
        } else {
          const map = { n: '\n', t: '\t', r: '\r', '"': '"', '\\': '\\', $: '$' };
          if (!(e in map)) fail(`unsupported escape \\${e}`);
          out += map[e];
        }
      } else {
        if (quote === '"' && c === '$') fail('string interpolation is not supported');
        out += c;
      }
    }
    if (source[i] !== quote) fail('unterminated string');
    i++;
    return out;
  };

  const parseValue = () => {
    skip();
    const c = source[i];
    if (c === '[') return parseArray();
    if (c === "'" || c === '"') return parseString();
    const num = /^-?\d+(\.\d+)?/.exec(source.slice(i, i + 40));
    if (num) {
      i += num[0].length;
      return Number(num[0]);
    }
    for (const [word, value] of [['true', true], ['false', false], ['null', null]]) {
      if (source.slice(i, i + word.length).toLowerCase() === word && !/\w/.test(source[i + word.length] ?? '')) {
        i += word.length;
        return value;
      }
    }
    return fail(`unsupported token "${source.slice(i, i + 20)}"`);
  };

  const parseArray = () => {
    i++; // [
    const items = [];
    let keyed = null;
    for (;;) {
      skip();
      if (source[i] === ']') {
        i++;
        break;
      }
      const first = parseValue();
      skip();
      let entry;
      if (source.startsWith('=>', i)) {
        i += 2;
        if (typeof first !== 'string' && typeof first !== 'number') fail('array key must be a string or number');
        entry = { key: String(first), value: parseValue() };
        if (keyed === false) fail('mixed list / keyed array');
        keyed = true;
      } else {
        entry = { value: first };
        if (keyed === true) fail('mixed list / keyed array');
        keyed = false;
      }
      items.push(entry);
      skip();
      if (source[i] === ',') {
        i++;
      } else if (source[i] !== ']') {
        fail('expected "," or "]"');
      }
    }
    if (!keyed) return items.map((e) => e.value);
    const obj = {};
    for (const e of items) {
      if (Object.hasOwn(obj, e.key)) fail(`duplicate key "${e.key}"`);
      obj[e.key] = e.value;
    }
    return obj;
  };

  expect('<?php');
  expect('return');
  const value = parseValue();
  expect(';');
  skip();
  if (i !== n) fail('unexpected content after return statement');
  return value;
}

// ─── sources.md ──────────────────────────────────────────────────────────────

/** Rows `| S1 | A | Publisher | Title | URL … | Notes |` → { S1: {id, tier, publisher, title, url} }. */
export function parseSourcesTable(markdown) {
  const out = {};
  for (const line of markdown.split('\n')) {
    if (!/^\| [A-Z]\d+ \|/.test(line)) continue;
    const cells = line.split('|').slice(1, -1).map((c) => c.trim());
    if (cells.length !== 6) throw new Error(`sources.md: expected 6 columns, got ${cells.length}: ${line.slice(0, 60)}`);
    const [id, tier, publisher, title, urlCell] = cells;
    const url = /https?:\/\/[^\s)]+/.exec(urlCell)?.[0];
    if (!url) throw new Error(`sources.md: ${id} has no URL`);
    if (out[id]) throw new Error(`sources.md: duplicate ${id}`);
    out[id] = { id, tier, publisher, title, url };
  }
  return out;
}

// ─── helpers ─────────────────────────────────────────────────────────────────

function at(data, path, file) {
  let node = data;
  for (const seg of path.split('.')) {
    if (node === null || typeof node !== 'object' || !Object.hasOwn(node, seg)) {
      throw new Error(`${file}: missing ${path}`);
    }
    node = node[seg];
  }
  return node;
}

const splitIds = (s) => s.split(',').map((x) => x.trim()).filter(Boolean);

/** S2 < S10 < C1 < K1: dogs (S), cats (C), breeder checklist (K); numeric inside a prefix. */
const SOURCE_PREFIX_ORDER = { S: 0, C: 1, K: 2 };
export const bySourceId = (a, b) => {
  const pa = SOURCE_PREFIX_ORDER[a[0]] ?? 3;
  const pb = SOURCE_PREFIX_ORDER[b[0]] ?? 3;
  return pa - pb || Number(a.slice(1)) - Number(b.slice(1));
};

/** "12–15 months" → [12, 15]. */
function parseRange(text, ref) {
  const m = /(\d+(?:\.\d+)?)\s*[–-]\s*(\d+(?:\.\d+)?)/.exec(String(text));
  if (!m) throw new Error(`cannot read a range from ${ref}: ${text}`);
  return [Number(m[1]), Number(m[2])];
}
/** "≤ 60" → 60 (an "up to" value). */
function parseUpTo(text, ref) {
  const m = /^≤\s*(\d+(?:\.\d+)?)$/.exec(String(text).trim());
  if (!m) throw new Error(`expected "≤ N" in ${ref}: ${text}`);
  return Number(m[1]);
}
/** "< 10" → 10 (an "under N" value, M5-R10-12 RKC "Under 10 years"). */
function parseLessThan(text, ref) {
  const m = /^<\s*(\d+(?:\.\d+)?)$/.exec(String(text).trim());
  if (!m) throw new Error(`expected "< N" in ${ref}: ${text}`);
  return Number(m[1]);
}
/** "> 120" → 120. */
function parseMoreThan(text, ref) {
  const m = /^>\s*(\d+(?:\.\d+)?)$/.exec(String(text).trim());
  if (!m) throw new Error(`expected "> N" in ${ref}: ${text}`);
  return Number(m[1]);
}
const code = (s) => String(s).trim().toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '');

/** "Zlati prinašalec" → "zlati-prinasalec". */
export function slugify(name) {
  return name
    .normalize('NFD')
    .replace(/[̀-ͯ]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-|-$/g, '');
}

/**
 * Reader for one species' data.json: `fact()` turns a SOURCED entry into a generic fact item
 * (throws on UNSOURCED), `game()` reads a game value that has a decision or a source.
 */
function reader(data, file, prefix) {
  const entry = (ref) => at(data, ref, file);
  const sourced = (ref) => {
    const e = entry(ref);
    if (typeof e?.source_id !== 'string' || e.source_id === '') {
      throw new Error(`${file}: ${ref} has no source_id — an UNSOURCED value is never a fact`);
    }
    if (e.value === null || e.value === undefined) throw new Error(`${file}: ${ref} has no value`);
    return e;
  };
  const fact = (ref, item, transform = (v) => v) => {
    const e = sourced(ref);
    return {
      ...item,
      value: transform(e.value, ref),
      source_ids: splitIds(e.source_id),
      ref: `${prefix}${ref}`,
      confidence: e.confidence ?? null,
    };
  };
  const game = (ref, read = (e) => e.value) => {
    const e = entry(ref);
    const decision = typeof e?.decision === 'string' ? e.decision : null;
    const ids = typeof e?.source_id === 'string' ? splitIds(e.source_id) : [];
    if (!decision && ids.length === 0) throw new Error(`${file}: game value ${ref} has neither a decision nor a source`);
    const value = read(e, ref);
    const basis = [...new Set([...ids, ...(Array.isArray(e.derived_from) ? e.derived_from : [])])].sort(bySourceId);
    return { value, meta: { ref: `${prefix}${ref}`, basis_source_ids: basis, decision } };
  };
  return { entry, sourced, fact, game, data };
}

const GROOMING_KINDS = ['clip', 'hand_strip', 'clip_or_strip', 'deshed', 'groom'];
/** {kind, every: {unit: 'weeks'|'months', min, max} | null} — checked, never guessed. */
function professionalGrooming(v, ref) {
  if (!GROOMING_KINDS.includes(v?.kind)) throw new Error(`${ref}: kind must be one of ${GROOMING_KINDS.join(', ')}`);
  const e = v.every ?? null;
  if (e !== null && (!['weeks', 'months'].includes(e.unit) || !Number.isInteger(e.min) || !Number.isInteger(e.max) || e.min < 1 || e.max < e.min)) {
    throw new Error(`${ref}: every must be null or {unit: weeks|months, min, max} with 1 ≤ min ≤ max`);
  }
  return { kind: v.kind, every: e === null ? null : { unit: e.unit, min: e.min, max: e.max } };
}

/** {male:[a,b], female:[c,d]} / [a,b] / {male:53, female:"slightly less"} → quantity value. */
function sexValue(v, ref) {
  if (Array.isArray(v)) return v;
  const r = (x) => (Array.isArray(x) ? x : typeof x === 'number' ? [x, x] : null);
  const out = { male: r(v.male), female: r(v.female) };
  if (!out.male) throw new Error(`${ref}: no male value`);
  return out;
}

// ─── species and breeds in the register ──────────────────────────────────────

/**
 * The register. Order of `breeds` = PetPrep's order (the breeds of the app first, then the
 * rollout order of ROADMAP M5-R10). `availability` is derived from docs/research/app-release.json
 * (see the header); only a research-only breed carries `availability: 'info_only'`.
 */
const SPECIES = [
  {
    id: 'dog',
    slug: { en: 'dogs', sl: 'psi' },
    name: { en: { one: 'Dog', many: 'Dogs' }, sl: { one: 'Pes', many: 'Psi' } },
    free_plan: 'mutt',
    fact_groups: ['exercise', 'grooming', 'feeding', 'lifespan', 'stages', 'size', 'training'],
    facets: ['size', 'exercise', 'grooming'],
    compare_fields: ['size', 'weight', 'exercise', 'grooming_frequency', 'shedding', 'lifespan', 'game_activity'],
    breeds: [
      { id: 'border_collie', synonyms: { en: [], sl: [] } },
      { id: 'labrador_retriever', synonyms: { en: ['Labrador', 'Lab'], sl: ['labradorski prinašalec', 'labrador'] } },
      { id: 'golden_retriever', synonyms: { en: ['Golden'], sl: ['golden', 'golden retriver'] } },
      { id: 'french_bulldog', synonyms: { en: ['Frenchie'], sl: ['frenchie', 'francoski buldog', 'french bulldog'] } },
      { id: 'german_shepherd', synonyms: { en: ['Alsatian', 'GSD'], sl: ['nemški ovčar', 'nemski ovcar', 'german shepherd'] } },
      { id: 'cavalier_king_charles_spaniel', synonyms: { en: ['Cavalier', 'CKCS', 'Cavalier King Charles'], sl: ['kavalir king charles španjel', 'kavalir king charles spanjel', 'kavalir', 'cavalier'] } },
      { id: 'beagle', synonyms: { en: [], sl: ['bigl', 'beagle'] } },
      { id: 'standard_poodle', synonyms: { en: ['Standard Poodle', 'Poodle'], sl: ['koder', 'veliki pudelj', 'pudelj', 'standardni pudelj', 'poodle'] } },
      { id: 'dachshund', synonyms: { en: ['Sausage dog', 'Teckel', 'Standard Dachshund'], sl: ['jazbečar', 'jazbecar', 'dachshund', 'teckel'] } },
      { id: 'australian_shepherd', synonyms: { en: ['Aussie'], sl: ['avstralski ovčar', 'avstralski ovcar', 'aussie'] } },
      { id: 'havanese', synonyms: { en: ['Bichon Havanais'], sl: ['havanski bišon', 'havanski bison', 'havanez', 'bichon havanais'] } },
      { id: 'west_highland_white_terrier', synonyms: { en: ['Westie', 'West Highland Terrier'], sl: ['zahodnoškotski beli terier', 'zahodnoskotski beli terier', 'westie', 'west highland terier'] } },
      { id: 'bernese_mountain_dog', synonyms: { en: ['Berner', 'Berner Sennenhund', 'Bernese'], sl: ['bernski planšarski pes', 'bernski plansarski pes', 'bernski planšar', 'bernski plansar', 'berner'] } },
      { id: 'siberian_husky', synonyms: { en: ['Husky', 'Huskie'], sl: ['haski', 'sibirski husky', 'husky', 'sibirec'] } },
      { id: 'rottweiler', synonyms: { en: ['Rottie', 'Rotty', 'Rott'], sl: ['rottweiler', 'rotvajlerka', 'rottie'] } },
      { id: 'bulldog', synonyms: { en: ['English Bulldog', 'British Bulldog'], sl: ['buldog', 'angleski buldog', 'bulldog', 'english bulldog', 'british bulldog'] } },
      { id: 'german_shorthaired_pointer', synonyms: { en: ['GSP', 'German Pointer', 'Shorthair', 'Deutsch Kurzhaar', 'Kurzhaar'], sl: ['kratkodlaki ptičar', 'kratkodlaki pticar', 'nemski kratkodlaki pticar', 'kurzhaar', 'gsp'] } },
      { id: 'yorkshire_terrier', synonyms: { en: ['Yorkie', 'Yorkshire'], sl: ['jorkširski terier', 'jorksirski terier', 'yorkie', 'jorki'] } },
      { id: 'cane_corso', synonyms: { en: ['Cane Corso Italiano', 'Italian Cane Corso', 'Italian Corso Dog', 'Corso'], sl: ['italijanski cane corso', 'cane corso italiano', 'korzo', 'corso'] } },
      { id: 'pembroke_welsh_corgi', synonyms: { en: ['Welsh Corgi (Pembroke)', 'Welsh Corgi Pembroke', 'Pembroke', 'Corgi'], sl: ['welsh corgi', 'pembroke', 'korgi', 'valižanski korgi'] } },
      { id: 'dobermann', synonyms: { en: ['Doberman', 'Doberman Pinscher', 'Dobermann Pinscher'], sl: ['dobermann', 'doberman pinscher'] } },
      { id: 'boxer', synonyms: { en: ['German Boxer', 'Deutscher Boxer'], sl: ['nemški boksar', 'nemski boksar', 'boxer'] } },
      { id: 'miniature_schnauzer', synonyms: { en: ['Zwergschnauzer', 'Mini Schnauzer'], sl: ['mali šnavcer', 'pritlikavi snavcer', 'zwergschnauzer'] } },
      { id: 'shih_tzu', synonyms: { en: ['Shih-Tzu', 'Shihtzu'], sl: ['ši-cu', 'šicu', 'shih-tzu'] } },
      { id: 'great_dane', synonyms: { en: ['Deutsche Dogge'], sl: ['doga', 'deutsche dogge'] } },
      { id: 'pomeranian', synonyms: { en: ['Pom', 'German Toy Spitz', 'Zwergspitz'], sl: ['pom', 'nemški špic', 'nemski spic', 'zwergspitz'] } },
      { id: 'boston_terrier', synonyms: { en: ['Boston', 'American Gentleman'], sl: ['boston', 'boston terier'] } },
      { id: 'miniature_american_shepherd', synonyms: { en: ['Mini American', 'MAS', 'Miniature Australian Shepherd', 'Mini Aussie'], sl: ['mali ameriski ovcar', 'mini aussie'] } },
      { id: 'chihuahua', synonyms: { en: ['Chi', 'Chihuahueño', 'Smooth Coat Chihuahua'], sl: ['civava', 'chihuahua', 'čihuahua'] } },
      { id: 'english_springer_spaniel', synonyms: { en: ['Springer Spaniel', 'Springer', 'ESS'], sl: ['springer španjel', 'angleski springer spanjel', 'springer'] } },
      { id: 'shetland_sheepdog', synonyms: { en: ['Sheltie', 'Shetland Collie'], sl: ['sheltie', 'šeltie', 'setlandski ovcar'] } },
      { id: 'brittany', synonyms: { en: ['Brittany Spaniel', 'Epagneul Breton'], sl: ['epagneul breton', 'bretonski španjel', 'bretonski pticar'] } },
      { id: 'american_cocker_spaniel', synonyms: { en: ['American Cocker', 'Cocker Spaniel (USA)'], sl: ['ameriški koker', 'ameriski koker spanjel'] } },
      { id: 'belgian_malinois', synonyms: { en: ['Malinois', 'Belgian Shepherd Dog (Malinois)', 'Mal'], sl: ['malinois', 'belgijski ovcar malinois'] } },
      { id: 'basset_hound', synonyms: { en: ['Basset', 'Basset Hound dog'], sl: ['basset hound', 'baset hound', 'basset'] } },
      { id: 'hungarian_vizsla', synonyms: { en: ['Vizsla', 'Magyar Vizsla', 'Hungarian Pointer', 'Hungarian Short-haired Pointer'], sl: ['vižla', 'madžarska vižla', 'madžarski ptičar'] } },
      { id: 'english_cocker_spaniel', synonyms: { en: ['Cocker Spaniel', 'English Cocker', 'Cocker', 'Merry Cocker'], sl: ['koker španjel', 'angleški koker', 'koker'] } },
      { id: 'maltese', synonyms: { en: ['Maltese dog', 'Bichon Maltais', 'Maltese Terrier'], sl: ['malteški bišon', 'malteški psiček'] } },
      { id: 'pug', synonyms: { en: ['Pug dog', 'Carlin'], sl: ['mopsek', 'pug'] } },
      { id: 'rough_collie', synonyms: { en: ['Collie', 'Collie (Rough)', 'Long-haired Collie'], sl: ['škotski ovčar', 'collie'] } },
      { id: 'mastiff', synonyms: { en: ['English Mastiff', 'Old English Mastiff'], sl: ['mastif', 'mastiff'] } },
      { id: 'shiba_inu', synonyms: { en: ['Japanese Shiba Inu', 'Shiba', 'Shiba Ken'], sl: ['shiba inu', 'japonski šiba inu', 'šiba'] } },
      { id: 'rhodesian_ridgeback', synonyms: { en: ['Ridgeback', 'African Lion Dog'], sl: ['rodezijski', 'ridgeback'] } },
      { id: 'papillon', synonyms: { en: ['Continental Toy Spaniel', 'Phalène', 'Butterfly Dog'], sl: ['kontinentalni pritlikavi španjel', 'papillon', 'falen'] } },
      { id: 'portuguese_water_dog', synonyms: { en: ['Cão de Água Português', 'Portie', 'PWD', 'Algarvian Water Dog'], sl: ['portugalski vodni pes', 'vodni pes', 'portie'] } },
      { id: 'bichon_frise', synonyms: { en: ['Bichon à poil frisé', 'Bichon Frisé', 'Bichon Tenerife'], sl: ['kodrasti bišon', 'bišon frize', 'bichon frise'] } },
      { id: 'newfoundland', synonyms: { en: ['Newfie', 'Newf', 'Terra Nova'], sl: ['novofundlandski pes', 'njufi', 'newfoundland'] } },
      { id: 'dalmatian', synonyms: { en: ['Carriage Dog', 'Spotted Coach Dog', 'Firehouse Dog', 'Dalmatinski pas'], sl: ['dalmatinski pas', 'dalmatinka', 'dalmatin'] } },
      { id: 'australian_cattle_dog', synonyms: { en: ['Blue Heeler', 'Red Heeler', 'Queensland Heeler', 'Cattle Dog', 'ACD'], sl: ['avstralski govedarski pes', 'blue heeler', 'heeler'] } },
      { id: 'whippet', synonyms: { en: ['Snap dog'], sl: ['whippet', 'vipet', 'angleški hrt'] } },
      { id: 'wirehaired_pointing_griffon', synonyms: { en: ['Korthals Griffon', 'Wire-haired Pointing Griffon Korthals', 'Griff'], sl: ['korthalsov grifon', 'grifon', 'korthals'] } },
      { id: 'chesapeake_bay_retriever', synonyms: { en: ['Chessie', 'Chesapeake', 'Retriever (Chesapeake Bay)'], sl: ['chessie', 'chesapeake'] } },
      { id: 'samoyed', synonyms: { en: ['Sammy', 'Samoyede', 'Samoiedskaïa Sabaka'], sl: ['samojed', 'samojedski pes', 'sammy'] } },
      { id: 'scottish_terrier', synonyms: { en: ['Scottie', 'Aberdeen Terrier'], sl: ['scottie', 'škotski terier', 'skotski terier'] } },
      { id: 'weimaraner', synonyms: { en: ['Weimaraner Pointer', 'Weim'], sl: ['weimarski ptičar', 'weimarski pticar', 'vajmarski ptičar'] } },
      { id: 'italian_greyhound', synonyms: { en: ['Italian Sighthound', 'Piccolo Levriero Italiano', 'Iggy'], sl: ['italijanski hrt', 'italijanski hrtek', 'mali italijanski hrt'] } },
      { id: 'giant_schnauzer', synonyms: { en: ['Riesenschnauzer', 'Munich Schnauzer'], sl: ['veliki šnavcer', 'veliki snavcer', 'riesenschnauzer'] } },
      { id: 'bloodhound', synonyms: { en: ['St. Hubert Hound', 'Chien de Saint-Hubert', 'Sleuth Hound'], sl: ['pes svetega Huberta', 'pes sv. Huberta', 'chien de saint-hubert'] } },
      { id: 'akita', synonyms: { en: ['American Akita', 'Great Japanese Dog'], sl: ['ameriška akita', 'ameriska akita', 'akita'] } },
      { id: 'cardigan_welsh_corgi', synonyms: { en: ['Welsh Corgi (Cardigan)', 'Welsh Corgi Cardigan', 'Cardigan', 'Cardi', 'Corgi'], sl: ['welsh corgi', 'cardigan', 'korgi', 'valižanski korgi'] } },
      { id: 'german_wirehaired_pointer', synonyms: { en: ['Deutsch Drahthaar', 'Drahthaar', 'German Wire-haired Pointing Dog', 'GWP'], sl: ['nemski ostrodlaki pticar', 'drahthaar', 'drahtar'] } },
      { id: 'saint_bernard', synonyms: { en: ['St. Bernard', 'St Bernard', 'St. Bernhardshund', 'Bernhardiner', 'Alpine Mastiff'], sl: ['sveti bernard', 'pes svetega Bernarda', 'bernhardiner'] } },
      { id: 'staffordshire_bull_terrier', synonyms: { en: ['Staffie', 'Staffy', 'Stafford', 'SBT'], sl: ['stafordsirski bulterier', 'staffordshirski bulterier', 'staffie'] } },
      { id: 'airedale_terrier', synonyms: { en: ['Airedale', 'King of Terriers', 'Waterside Terrier', 'Bingley Terrier'], sl: ['airedalski terier', 'airedale terier', 'erdelterier'] } },
      { id: 'russell_terrier', synonyms: { en: ['Russell Terrier', 'Jack Russell', 'JRT'], sl: ['jack russell', 'jack rasel terier', 'džek rasel'] } },
      { id: 'bullmastiff', synonyms: { en: ['Bull Mastiff', "Gamekeeper's Night Dog"], sl: ['bulmastif', 'bul mastif'] } },
      { id: 'chinese_crested', synonyms: { en: ['Chinese Crested Dog', 'Crested', 'Hairless', 'Powder Puff'], sl: ['kitajski čopasti pes', 'kitajski copasti pes', 'kitajski goli pes'] } },
      { id: 'nova_scotia_duck_tolling_retriever', synonyms: { en: ['Toller', 'Nova Scotia Retriever', 'Duck Tolling Retriever', 'NSDTR'], sl: ['novoškotski prinašalec', 'novoskotski prinasalec', 'toller', 'novoškotski retriver'] } },
      { id: 'cairn_terrier', synonyms: { en: ['Cairn', 'Cairnie'], sl: ['cairn terier', 'cairn', 'kern terier'] } },
      { id: 'bull_terrier', synonyms: { en: ['English Bull Terrier', 'Bully'], sl: ['bulterier', 'bul terier'] } },
      { id: 'miniature_pinscher', synonyms: { en: ['Min Pin', 'Zwergpinscher'], sl: ['pritlikavi pinč', 'pritlikavi pinc', 'pinč', 'mini pinč'] } },
      { id: 'pyrenean_mountain_dog', synonyms: { en: ['Great Pyrenees', 'Pyrenees', 'Patou', 'Chien de Montagne des Pyrénées'], sl: ['pirenejski gorski pes', 'pirenejski pes', 'pirenejec', 'great pyrenees'] } },
      { id: 'soft_coated_wheaten_terrier', synonyms: { en: ['Wheaten Terrier', 'Wheaten', 'Irish Soft Coated Wheaten Terrier', 'SCWT'], sl: ['pšenični terier', 'irski pšenični terier', 'wheaten terier', 'irski mehkodlaki terier'] } },
      { id: 'irish_wolfhound', synonyms: { en: ['Wolfhound', 'Cú Faoil', 'Irish Wolf Hound'], sl: ['volčji hrt', 'irski hrt', 'irski volcji hrt'] } },
      { id: 'american_staffordshire_terrier', synonyms: { en: ['AmStaff', 'Am Staff', 'Staffordshire Terrier'], sl: ['amstaff', 'ameriški stafordširski terier'] } },
      { id: 'lagotto_romagnolo', synonyms: { en: ['Lagotto', 'Romagna Water Dog', 'Truffle dog'], sl: ['lagotto', 'romanjski vodni pes', 'pes za tartufe'] } },
      { id: 'alaskan_malamute', synonyms: { en: ['Malamute', 'Mal'], sl: ['malamut', 'aljaski malamut', 'malamute'] } },
      { id: 'basenji', synonyms: { en: ['African Barkless Dog', 'Congo Dog', 'barkless dog'], sl: ['basendži', 'basendzi', 'pes, ki ne laja'] } },
      { id: 'rat_terrier', synonyms: { en: ['Rattie', 'Ratty', 'American Rat Terrier'], sl: ['rattie', 'ameriški rat terier', 'terier za podgane'] } },
      { id: 'greater_swiss_mountain_dog', synonyms: { en: ['Great Swiss Mountain Dog', 'Swissy', 'Grosser Schweizer Sennenhund'], sl: ['švicarski planšar', 'veliki švicarski planšar', 'grosser schweizer sennenhund'] } },
      { id: 'shar_pei', synonyms: { en: ['Chinese Shar-Pei', 'Shar-Pei', 'Sharpei'], sl: ['šar pej', 'shar pei', 'kitajski šarpej'] } },
      { id: 'brussels_griffon', synonyms: { en: ['Griffon Bruxellois', 'Griffon', 'Belgium Griffon'], sl: ['grifon', 'griffon bruxellois', 'bruseljski grifon'] } },
      { id: 'irish_setter', synonyms: { en: ['Irish Red Setter', 'Red Setter'], sl: ['irski rdeči seter', 'rdeči seter', 'seter'] } },
      { id: 'anatolian_shepherd_dog', synonyms: { en: ['Anatolian Shepherd', 'Kangal Shepherd Dog', 'Karabash'], sl: ['anatolski pastirski pes', 'kangal', 'kangalski ovčar'] } },
      { id: 'pekingese', synonyms: { en: ['Peke', 'Pekinese', 'Lion Dog'], sl: ['pekinez', 'pekinški pes', 'peke'] } },
      { id: 'chow_chow', synonyms: { en: ['Chow', 'Chow-Chow'], sl: ['chow chow', 'čau-čau', 'čau'] } },
      { id: 'old_english_sheepdog', synonyms: { en: ['Bobtail', 'Bob-tail', 'OES', "Shepherd's Dog"], sl: ['bobtail', 'bobtejl', 'staroangleški ovčar bobtail'] } },
      { id: 'keeshond', synonyms: { en: ['Wolfsspitz', 'Wolfspitz', 'German Wolfspitz', 'Keeshonden'], sl: ['volčji špic', 'nemški volčji špic', 'wolfspitz'] } },
      { id: 'standard_schnauzer', synonyms: { en: ['Schnauzer', 'Mittelschnauzer', 'Wire-Haired Pinscher'], sl: ['srednji snavcer', 'šnavcer', 'mittelschnauzer'] } },
      { id: 'coton_de_tulear', synonyms: { en: ['Coton', 'Coton de Tuléar', 'Royal Dog of Madagascar'], sl: ['coton', 'cotonček', 'coton de tuléar'] } },
      { id: 'english_setter', synonyms: { en: ['Laverack Setter', 'Llewellin Setter', 'Setter'], sl: ['angleški seter', 'seter'] } },
      { id: 'lhasa_apso', synonyms: { en: ['Lhasa', 'Apso', 'Lhasa Apso dog'], sl: ['lhasa', 'lasa apso', 'tibetanski pes lhasa apso'] } },
      { id: 'dogue_de_bordeaux', synonyms: { en: ['Bordeaux Mastiff', 'French Mastiff', 'Bordeauxdogge', 'DDB'], sl: ['bordoška doga', 'bordoska doga', 'francoski mastif', 'dogue de bordeaux'] } },
      { id: 'flat_coated_retriever', synonyms: { en: ['Flatcoat', 'Flattie', 'Flat-coat', 'Flat Coated Retriever'], sl: ['ravnodlaki prinasalec', 'flat coated retriever', 'flatcoat'] } },
      { id: 'border_terrier', synonyms: { en: ['Border Terrier dog'], sl: ['border terier', 'border terrier'] } },
      { id: 'leonberger', synonyms: { en: ['Leonberg', 'Leo', 'Leonberger dog'], sl: ['leonberški pes', 'leonberski pes', 'leonberg'] } },
      { id: 'beauceron', synonyms: { en: ['Berger de Beauce', 'Beauce Sheepdog', 'Bas Rouge'], sl: ['berger de beauce'] } },
      { id: 'bouvier_des_flandres', synonyms: { en: ['Bouvier', 'Flanders Cattle Dog', 'Vlaamse Koehond'], sl: ['bouvier des flandres', 'bouvier', 'flandrijski govedar'] } },
      { id: 'borzoi', synonyms: { en: ['Russian Wolfhound', 'Russian Hunting Sighthound', 'Russkaya Psovaya Borzaya'], sl: ['borzoj', 'borzoi', 'ruski chrt'] } },
      { id: 'japanese_chin', synonyms: { en: ['Japanese Spaniel', 'Japan Chin', 'Chin'], sl: ['japonski cin', 'čin'] } },
      { id: 'norwich_terrier', synonyms: { en: ['Norwich'], sl: ['norwiški terier'] } },
      { id: 'miniature_bull_terrier', synonyms: { en: ['Bull Terrier (Miniature)', 'Mini Bull Terrier', 'Mini Bull'], sl: ['mini bulterier', 'miniaturni bul terier'] } },
      { id: 'schipperke', synonyms: { en: ['Little Captain', 'Little Black Devil', 'Spitzke'], sl: ['šiperke', 'siperke'] } },
      { id: 'belgian_tervuren', synonyms: { en: ['Tervuren', 'Tervueren', 'Belgian Shepherd Dog (Tervueren)', 'Terv'], sl: ['tervuren', 'belgijski ovcar tervuren'] } },
      { id: 'toy_fox_terrier', synonyms: { en: ['American Toy Terrier', 'Amertoy', 'TFT'], sl: ['toy fox terrier', 'amertoy'] } },
      { id: 'gordon_setter', synonyms: { en: ['Black and Tan Setter', 'Scottish Setter', 'Setter'], sl: ['gordon seter', 'škotski seter', 'seter'] } },
      { id: 'afghan_hound', synonyms: { en: ['Afghan', 'Tazi', 'Baluchi Hound'], sl: ['afganec', 'afgan', 'tazi'] } },
      { id: 'australian_silky_terrier', synonyms: { en: ['Silky Terrier', 'Silky'], sl: ['silky terier', 'svilnati terier'] } },
      { id: 'parson_russell_terrier', synonyms: { en: ['Parson Jack Russell Terrier', 'Parson Terrier', 'PRT'], sl: ['parson jack russell terier', 'parson terier'] } },
      { id: 'wire_fox_terrier', synonyms: { en: ['Fox Terrier (Wire)', 'Wire Hair Fox Terrier', 'Wirehaired Fox Terrier'], sl: ['foksterier', 'ostrodlaki fox terier', 'žimavi foksterier'] } },
      { id: 'manchester_terrier', synonyms: { en: ['Manchester Terrier (Standard)', 'Black and Tan Terrier'], sl: ['manchester terier', 'manchester'] } },
      { id: 'tibetan_terrier', synonyms: { en: ['Tibet Terrier'], sl: ['tibetan terier', 'tibet terier'] } },
      { id: 'greyhound', synonyms: { en: ['English Greyhound'], sl: ['greyhound', 'grejhaund'] } },
      { id: 'xoloitzcuintli', synonyms: { en: ['Xoloitzcuintle', 'Xolo', 'Mexican Hairless Dog', 'Mexican Hairless'], sl: ['xoloitzcuintli', 'xolo', 'mehiški goli', 'mehiski goli pes'] } },
      { id: 'spinone_italiano', synonyms: { en: ['Italian Spinone', 'Spinone', 'Italian Griffon', 'Italian Wire-haired Pointer'], sl: ['spinone', 'italijanski ostrodlaki pticar', 'italijanski spinone'] } },
      { id: 'pointer', synonyms: { en: ['English Pointer'], sl: ['pointer', 'angleski pointer'] } },
      { id: 'mudi', synonyms: { en: ['Hungarian Mudi'], sl: ['madžarski mudi', 'madzarski mudi'] } },
      { id: 'welsh_terrier', synonyms: { en: ['Welshie', 'Welsh'], sl: ['valizanski terier', 'velški terier', 'welsh terier'] } },
      { id: 'norwegian_elkhound', synonyms: { en: ['Elkhound', 'Elkie', 'Norwegian Elkhound Grey', 'Norsk Elghund Grå', 'Norwegian Moose Dog'], sl: ['norveski losovec', 'losovec', 'norveški elkhund'] } },
      { id: 'american_hairless_terrier', synonyms: { en: ['AHT', 'Hairless Terrier'], sl: ['ameriski goli terier', 'goli terier'] } },
      { id: 'tibetan_spaniel', synonyms: { en: ['Tibbie'], sl: ['tibetanski spanjel', 'tibetan španjel'] } },
      { id: 'black_russian_terrier', synonyms: { en: ['Russian Black Terrier', 'Russian Terrier', 'Tchiorny Terrier', 'BRT', 'RBT'], sl: ['ruski crni terier', 'črni ruski terier', 'ruski terier'] } },
      { id: 'neapolitan_mastiff', synonyms: { en: ['Mastino Napoletano', 'Neo', 'Neapolitan'], sl: ['napolitanski mastif', 'neapeljski mastif', 'mastino napoletano'] } },
      { id: 'finnish_lapphund', synonyms: { en: ['Finnish Lapponian Dog', 'Lapinkoira', 'Suomenlapinkoira', 'Lappie'], sl: ['finski laponski pes', 'laponski pes', 'finski lapphund'] } },
      { id: 'norfolk_terrier', synonyms: { en: ['Norfolk'], sl: ['norfolški terier', 'norfolk terrier'] } },
      { id: 'belgian_sheepdog', synonyms: { en: ['Groenendael', 'Belgian Shepherd Groenendael', 'Belgian Shepherd Dog (Groenendael)', 'Belgian Groenendael'], sl: ['groenendael', 'belgijski ovcar groenendael', 'belgijski ovčar'] } },
      { id: 'bracco_italiano', synonyms: { en: ['Italian Pointer', 'Italian Pointing Dog', 'Bracco'], sl: ['bracco italiano', 'italijanski pticar', 'bracco'] } },
      { id: 'german_pinscher', synonyms: { en: ['Deutscher Pinscher', 'Standard Pinscher', 'Pinscher'], sl: ['nemški pinč', 'srednji pinč', 'pinč'] } },
      { id: 'bedlington_terrier', synonyms: { en: ['Bedlington'], sl: ['bedlingtonski terier', 'bedlington terrier', 'bedlington'] } },
      { id: 'kerry_blue_terrier', synonyms: { en: ['Kerry Blue', 'Kerry'], sl: ['kerry blue terier', 'kerry'] } },
      { id: 'irish_terrier', synonyms: { en: [], sl: ['irski terier', 'irish terrier'] } },
      { id: 'bluetick_coonhound', synonyms: { en: ['Bluetick', 'Blue Tick Coonhound'], sl: ['bluetick coonhound', 'bluetick'] } },
      { id: 'welsh_springer_spaniel', synonyms: { en: ['Welsh Springer', 'Welshie', 'Welsh Starter'], sl: ['velški springer', 'welsh springer spaniel', 'welshie'] } },
      { id: 'smooth_fox_terrier', synonyms: { en: ['Fox Terrier (Smooth)', 'Smooth-coated Fox Terrier', 'Foxie'], sl: ['foksterier', 'gladkodlaki fox terier', 'kratkodlaki foksterier'] } },
      { id: 'bearded_collie', synonyms: { en: ['Beardie', 'Highland Collie', 'Hairy Mou\'ed Collie'], sl: ['bearded collie', 'beardie', 'bradati collie'] } },
      { id: 'saluki', synonyms: { en: ['Persian Greyhound', 'Gazelle Hound', 'Arabian Hound'], sl: ['perzijski hrt', 'saluki hrt'] } },
      { id: 'barbet', synonyms: { en: ['French Water Dog'], sl: ['francoski vodni pes'] } },
      { id: 'icelandic_sheepdog', synonyms: { en: ['Icelandic Spitz', 'Iceland Dog', 'Íslenskur Fjárhundur'], sl: ['islandski ovcar', 'islandski špic'] } },
    ],
  },
  {
    id: 'cat',
    slug: { en: 'cats', sl: 'macke' },
    name: { en: { one: 'Cat', many: 'Cats' }, sl: { one: 'Mačka', many: 'Mačke' } },
    free_plan: 'domestic_cat',
    fact_groups: ['play', 'litter', 'scratching', 'grooming', 'feeding', 'water', 'lifespan', 'stages', 'size'],
    facets: [],
    compare_fields: ['weight', 'grooming_sources_differ', 'lifespan', 'game_activity'],
    breeds: [
      { id: 'maine_coon', synonyms: { en: [], sl: [] } },
      { id: 'british_shorthair', synonyms: { en: ['British Blue', 'BSH'], sl: ['britanska kratkodlaka', 'britanska kratkodlaka macka', 'britanka', 'british shorthair'] } },
      { id: 'ragdoll', synonyms: { en: ['Rag doll'], sl: ['ragdoll mačka', 'ragdoll macka', 'ragdol'] } },
      { id: 'siberian_cat', synonyms: { en: ['Siberian Forest Cat'], sl: ['sibirska macka', 'sibirka', 'sibirska gozdna mačka'] } },
      { id: 'norwegian_forest_cat', synonyms: { en: ['Wegie', 'Skogkatt', 'Norwegian Forest'], sl: ['norveska gozdna macka', 'norveška mačka', 'skogkatt'] } },
      { id: 'bengal', synonyms: { en: ['Bengal cat'], sl: ['bengalska macka', 'bengalka', 'bengal'] } },
    ],
  },
];

// ─── dogs ────────────────────────────────────────────────────────────────────

/** FCI country of origin as written at the end of a breed's `identity` value → ISO code (the website words it). */
const FCI_ORIGINS = { 'Great Britain': 'GB', France: 'FR', Germany: 'DE', USA: 'US', Cuba: 'CU', Switzerland: 'CH', Italy: 'IT', 'Tibet (China)': 'CN-XZ', Mexico: 'MX', Belgium: 'BE', Hungary: 'HU', Japan: 'JP', 'South Africa': 'ZA', 'Belgium / France': 'BE-FR', China: 'CN', Portugal: 'PT', Canada: 'CA', Croatia: 'HR', Australia: 'AU', Russia: 'RU', Ireland: 'IE', 'Central Africa': 'AF-C', Turkey: 'TR', Madagascar: 'MG', Afghanistan: 'AF', Norway: 'NO', Finland: 'FI', 'Middle East': 'XME', Iceland: 'IS' };

/** Per-breed fact refs (dog data.json); only these are read, so nothing appears by accident. */
const DOG_FACTS = {
  border_collie: {
    height: ['height.fci_ideal', 'height.akc_range'],
    weight: [['adult_weight.akc', null], ['adult_weight.pdsa', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['appearance.coat_varieties'],
    grooming: [],
    shedding: [],
    food_motivation: null,
    health: [],
  },
  labrador_retriever: {
    height: ['height.fci_ideal', 'height.rkc_ideal', 'height.akc_range'],
    weight: [['adult_weight.akc', null], ['adult_weight.pdsa', null], ['adult_weight.uk_measured_mean', 'mean']],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.median_uk_vetcompass_2018', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than'], ['@proposed_game_parameters.labrador_retriever.exercise_minutes_adult', 'at_least']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency'], ['suitability.woodgreen_grooming', 'grooming_level']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: 'behaviour.food_motivation',
    health: [['weight_gain', 'behaviour.obesity_tendency']],
  },
  golden_retriever: {
    height: ['height.fci_range', 'height.rkc_range', 'height.akc_range'],
    weight: [['adult_weight.akc', null], ['adult_weight.pdsa', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.median_uk_vetcompass_2012', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than'], ['@proposed_game_parameters.golden_retriever.exercise_minutes_adult', 'at_least']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency'], ['suitability.woodgreen_grooming', 'grooming_level']],
    shedding: ['suitability.rkc_shedding', 'suitability.woodgreen_shedding'],
    food_motivation: 'behaviour.food_motivation',
    health: [
      ['hip_elbow_dysplasia_eye_conditions', 'health.joints_eyes'],
      ['cancer_risk', 'health.cancer'],
      ['weight_gain', 'behaviour.obesity_tendency'],
    ],
  },
  // M5-R10-03. Not exported: lifespan.vetcompass_2013_deaths (median age at death of a very young
  // population — not a life expectancy), any BOAS / heatstroke percentage or odds ratio (research only).
  french_bulldog: {
    height: ['height.fci_range'],
    weight: [['adult_weight.fci', null], ['adult_weight.rkc_ideal', 'ideal'], ['adult_weight.pdsa', null], ['adult_weight.uk_measured_mean', 'mean']],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency'], ['suitability.woodgreen_grooming', 'grooming_level']],
    shedding: ['suitability.rkc_shedding', 'suitability.woodgreen_shedding'],
    food_motivation: null,
    health: [
      ['flat_face_breathing', 'health.brachycephaly_boas'],
      ['heat_stroke_risk', 'health.heat_stroke'],
      ['skin_fold_ear_problems', 'health.other_conditions'],
      ['merle_colour_risk', 'health.merle_colour'],
    ],
  },
  // M5-R10-04. Not exported: causes-of-death / disorder percentages (VetCompass S101 / S102 — research only).
  german_shepherd: {
    height: ['height.fci_range'],
    weight: [['adult_weight.fci', null], ['adult_weight.pdsa', null], ['adult_weight.uk_measured_median', 'median']],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hind_leg_conformation', 'health.hind_conformation'],
      ['hip_elbow_dysplasia', 'health.hip_elbow_dysplasia'],
      ['degenerative_myelopathy', 'health.degenerative_myelopathy'],
    ],
  },
  // M5-R10-05. Not exported: adult_weight.uk_measured_median (10.5 kg, no sex split — would read as a
  // target weight), disorder percentages (Summers 2015, S109 — research only).
  cavalier_king_charles_spaniel: {
    height: ['height.pdsa_average'],
    weight: [['adult_weight.fci', null], ['adult_weight.rkc', null], ['adult_weight.pdsa', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['heart_valve_disease', 'health.heart_mvd'],
      ['chiari_syringomyelia', 'health.syringomyelia'],
      ['eye_conditions', 'health.eyes'],
    ],
  },
  // M5-R10-06. Not exported: adult_weight.uk_measured_median (18.19 kg, measured pet dogs with
  // much obesity — would read as a target weight), disorder percentages (O'Neill 2025, S116 —
  // research only), the PDSA 90-minute exercise alternative (S115, the RKC value is used).
  beagle: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['weight_gain', 'health.obesity'],
      ['epilepsy', 'health.epilepsy'],
      ['back_disc_disease', 'health.back_ivdd'],
    ],
  },
  // M5-R10-07. Not exported: height.rkc (minimum only, "> 38"), lifespan.pdsa (a range),
  // lifespan.mcmillan_poodle_pooled (14.0 y pools all Poodle varieties — would read as the
  // Standard's median). Never "hypoallergenic": shedding is the RKC "Sheds: No" field.
  standard_poodle: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['pra_eye_disease', 'health.eyes_pra'],
      ['hip_dysplasia', 'health.hips'],
      ['bloat_gdv', 'health.bloat_gdv'],
      ['epilepsy', 'health.epilepsy'],
    ],
  },
  // M5-R10-08 (standard size). Not exported: lifespan.mcmillan_miniature (14.0 y is the
  // Miniature Dachshund's — would read as the standard size's median), the BVA risk multiple /
  // onset ages (S128 — research only), health.eyes (PRA / heart are miniature-linked).
  dachshund: {
    height: ['height.pdsa'],
    weight: [['adult_weight.rkc', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['back_disc_disease', 'health.back_ivdd'],
    ],
  },
  // M5-R10-09. Not exported: lifespan.mcmillan_2024 (no value), adult_weight.salt_category (our
  // assignment), health.cobalamin_malabsorption / dna_tests (research only). Merle is a STANDARD
  // colour here — the health line is about merle-to-merle breeding, not the colour.
  australian_shepherd: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_elbow_dysplasia', 'health.hip_elbow_dysplasia'],
      ['inherited_eye_disease', 'health.eyes'],
      ['drug_sensitivity_mdr1', 'health.mdr1'],
      ['merle_to_merle_breeding', 'health.merle_to_merle'],
    ],
  },
  // M5-R10-10. Not exported: lifespan.mcmillan_2024 (no value), height.pdsa_average (page error),
  // height.rkc_standard / akc_standard (FCI is the register's standard), adult_weight.salt_category
  // (our assignment), health.elbow (screening only, research).
  havanese: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    // Not ranked by Coren (S35): no coren_rank fact (also the Cane Corso, M5-R10-23).
    coren_rank: false,
    health: [
      ['kneecap_luxation', 'health.luxating_patella'],
      ['pra_and_eyelashes', 'health.eyes'],
      ['liver_shunt', 'health.portosystemic_shunt'],
    ],
  },
  // M5-R10-11. Not exported: lifespan.mcmillan_2024 (no value), adult_weight.salt_category (our
  // assignment), health.legg_perthes / ears_and_teeth (research only), every VetCompass percentage
  // (S148 — research only). Height = the FCI "approximately 28 cm" (one value, both sexes).
  west_highland_white_terrier: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['skin_allergies', 'health.sensitive_skin'],
      ['westie_lung', 'health.westie_lung'],
      ['jaw_bone_disorder', 'health.jaw_bone'],
      ['kneecap_luxation', 'health.luxating_patella'],
      ['dry_eye', 'health.eyes'],
    ],
  },
  // M5-R10-12. Not exported: lifespan.median_ch (a Swiss population median — next to the UK
  // medians of the other breeds it would mislead), lifespan.mcmillan_2024 (tier C via Wikipedia —
  // alternative only), lifespan.senior_from (derived), adult_weight.salt_category (our assignment),
  // height.pdsa, health.degenerative_myelopathy (the website sentence promises a DNA test; the RKC
  // page S152 lists no breed-specific package), health.other_conditions (research only), every
  // Klopfenstein percentage (S156 — research only). Lifespan = the RKC band "Under 10 years" (less_than).
  bernese_mountain_dog: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.rkc', 'less_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['cancer_risk', 'health.cancer'],
      ['hip_elbow_dysplasia', 'health.hip_elbow_dysplasia'],
      ['bloat_gdv', 'health.gdv'],
    ],
  },
  // M5-R10-13. Not exported: lifespan.mcmillan_2024 (no value reachable), lifespan.finland_average
  // (a Finnish average next to UK values would mislead — alternative only), lifespan.senior_from
  // (derived), height.rkc / akc / pdsa_average and adult_weight.rkc / akc / pdsa (FCI is the
  // register's standard), health.breed_watch (show condition), health.heat (care advice),
  // health.other_conditions (no verbatim line), every IPFD screening percentage (S165 — research only).
  siberian_husky: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_dysplasia', 'health.hip_dysplasia'],
      ['inherited_eye_disease', 'health.eyes'],
      ['epilepsy', 'health.epilepsy'],
    ],
  },
  // M5-R10-19. Not exported: lifespan.pdsa ("More than 10 years" conflicts with RKC and VetCompass —
  // alternative only), lifespan.mcmillan_2024 (no value reachable), lifespan.senior_from (derived),
  // height.akc / pdsa_average and adult_weight.pdsa (FCI is the register's standard; FCI gives one
  // weight per sex), health.breed_watch (show points), health.common_disorders_2017 and every
  // percentage of S171 / S172 (research only), health.joints_other / lemp / skin (no chip, no website
  // sentence needed). Lifespan = the VetCompass median (S171) and the RKC band "Under 10 years".
  rottweiler: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'less_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_elbow_dysplasia', 'health.hip_elbow_dysplasia'],
      ['laryngeal_paralysis_polyneuropathy', 'health.jlpp'],
      ['heart_sas', 'health.heart'],
      ['cancer_risk', 'health.cancer'],
      ['inherited_eye_defects', 'health.eyes'],
    ],
  },
  // M5-R10-20. Not exported: lifespan.vetcompass_2013 (7.2 y, median age at death of a 2013 primary-care
  // population — alternative only), lifespan.pdsa (same band as RKC), lifespan.senior_from (derived),
  // adult_weight.rkc / akc / pdsa (FCI is the register's standard; RKC is identical), health.breed_watch
  // (show points), health.common_disorders_2013 and every percentage / hazard ratio / "x14" (research
  // only), health.tail / birth / huu (no website sentence needed; HUU is in the breeder checklist).
  // Height: no breed standard gives one → the PDSA average range. Lifespan = McMillan 2024 (S54) and the
  // RKC band "Under 10 years".
  bulldog: {
    height: ['height.pdsa_average'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'less_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['flat_face_breathing', 'health.brachycephaly_boas'],
      ['heat_stroke_risk', 'health.heat_stroke'],
      ['skin_fold_infections', 'health.skin_folds'],
      ['eyelid_eye_problems', 'health.eyes'],
      // Own key: the shared hip_elbow_dysplasia sentence says breeders test hips / elbows — the Bulldog's RKC page lists no such test.
      ['hip_elbow_joint_disease', 'health.joints'],
    ],
  },
  // M5-R10-21. Not exported: lifespan.dogs_trust (11+, same message as PDSA), lifespan.rkc (ambiguous
  // placement, null), lifespan.senior_from (derived), adult_weight.pdsa (AKC is the register's standard; FCI
  // gives no weight), height.fci (condensed by the fetch tool — paraphrase) and height.pdsa_average,
  // health.lymphoedema / hypothyroidism (no website sentence needed). Lifespan = McMillan 2024 via the Dogs
  // Trust table (S123) and the PDSA band "Over 10 years". Own health keys where the shared sentence names a
  // test or a judge the pointer's sources do not (hip_dysplasia, skin_allergies, eyelid_eye_problems).
  german_shorthaired_pointer: {
    height: ['height.akc'],
    weight: [['adult_weight.akc', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.pdsa', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.dogs_trust_shedding'],
    food_motivation: null,
    health: [
      ['hip_dysplasia_arthritis', 'health.hip_dysplasia'],
      ['bloat_gdv', 'health.gdv'],
      ['bleeding_disorder_vwd', 'health.von_willebrand'],
      ['heart_muscle_disease', 'health.heart'],
      ['itchy_skin_allergy', 'health.atopy'],
      ['entropion_cherry_eye', 'health.eyes'],
    ],
  },
  // M5-R10-22. Not exported: lifespan.mcmillan_2024 (no value), lifespan.senior_from (derived),
  // adult_weight.pdsa (same 3.2 kg as the FCI limit), adult_weight.uk_pet_population_median (the heavier
  // pet population, VetCompass S195 — would read as a target weight), adult_weight.salt_category (our
  // assignment), health.legg_perthes / other_pdsa (research only), every VetCompass percentage (S195 / S196).
  // Weight = the FCI upper limit "Up to 3,2 kgs" (one value, both sexes, qualifier up_to); height = the PDSA
  // average 20 cm (no standard gives a height).
  yorkshire_terrier: {
    height: ['height.pdsa_average'],
    weight: [['adult_weight.fci', 'up_to']],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['dental_disease_tooth_brushing', 'health.dental'],
      ['kneecap_luxation', 'health.luxating_patella'],
      ['windpipe_collapse', 'health.tracheal_collapse'],
      ['eye_problems_pra_lens_dry_eye', 'health.eyes'],
      ['liver_shunt', 'health.portosystemic_shunt'],
    ],
  },
  // M5-R10-23. Not exported: lifespan.median_international (Korec et al. 2017, S201 — kennel and owner
  // data from 25 countries collected by a breeder; next to the PDSA band it would read as a precise UK
  // figure, so it stays background for the senior boundary, like the Bernese Swiss median),
  // lifespan.mcmillan_2024 / rkc (no value), lifespan.senior_from (derived), height.akc / pdsa_average and
  // adult_weight.pdsa (FCI is the register's standard). No RKC page → coat / grooming / shedding from PDSA;
  // weekly brush read as 'once a week'. Exercise "around two hours" → about 120 min.
  cane_corso: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.pdsa', 'less_than']],
    exercise: [['exercise.adult', 'about']],
    coat: ['suitability.pdsa_coat_length'],
    grooming: [['suitability.pdsa_grooming', 'grooming_frequency']],
    shedding: ['suitability.pdsa_shedding'],
    food_motivation: null,
    // Not ranked by Coren (S35, checked 2026-10-12).
    coren_rank: false,
    health: [
      ['hip_elbow_dysplasia', 'health.hip_elbow_dysplasia'],
      ['bloat_gdv', 'health.gdv'],
      ['eyelid_problems', 'health.eyes'],
    ],
  },
  // M5-R10-24. Not exported: lifespan.mcmillan_2024 (no value), lifespan.senior_from (derived),
  // adult_weight.pdsa / salt_category (FCI is the register's standard; our assignment),
  // health.bladder_stones (research only). Lifespan = the RKC band 'Over 12 years' (S204).
  pembroke_welsh_corgi: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_dysplasia_arthritis', 'health.hip_dysplasia'],
      ['back_disc_disease', 'health.back_ivdd'],
      ['epilepsy', 'health.epilepsy'],
      ['bleeding_disorder_vwd', 'health.von_willebrand'],
      ['cataracts_lens_luxation', 'health.eyes'],
    ],
  },
  // M5-R10-25. Not exported: lifespan.median_uk as a fact (VetCompass 2013 median of only 37 deaths — appears only inside the senior-boundary decision string, basis of the
  // provisional senior boundary, not a register fact), lifespan.mcmillan_2024 (no value),
  // lifespan.senior_from (derived), adult_weight.pdsa / salt_category (FCI is the register's standard;
  // our assignment), health.dings2 (in the breeder checklist). Lifespan = the RKC band 'Over 10 years' (S209).
  dobermann: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_dysplasia_arthritis', 'health.hip_dysplasia'],
      ['wobbler_syndrome', 'health.wobbler'],
      ['heart_muscle_disease', 'health.heart_dcm'],
      ['bleeding_disorder_vwd', 'health.von_willebrand'],
      ['eye_phpv', 'health.eyes_phpv'],
      ['bloat_gdv', 'health.gdv'],
      ['certain_cancers', 'health.cancer'],
      ['hypothyroidism', 'health.hypothyroidism'],
    ],
  },
  // M5-R10-26. Not exported: lifespan.vetcompass_2023 (alternative to McMillan), lifespan.senior_from
  // (derived), adult_weight.pdsa (same as the RKC standard), adult_weight.vetcompass_mean (the pet
  // population — would read as a target weight), adult_weight.salt_category (our assignment),
  // health.skull_shape / breed_watch (behind the short-face key), every VetCompass percentage (S220).
  // Weight and height = the RKC standard (S217; FCI gives only "over 30 kg" / "about 25 kg");
  // lifespan = McMillan 2024 via the Dogs Trust table (S123) and the RKC band "Over 10 years" (S215).
  // Own health keys: the Boxer is only moderately short-faced (flat_face_breathing says "flat-faced"),
  // its skin-fold advice is "clean and dry" (skin_fold_infections says "daily cleaning").
  boxer: {
    height: ['height.rkc'],
    weight: [['adult_weight.rkc', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['short_face_breathing', 'health.brachycephaly_boas'],
      ['corneal_ulcers', 'health.eyes_corneal_ulcers'],
      ['skin_folds_allergies', 'health.skin_folds'],
      ['heart_cardiomyopathy_aortic_stenosis', 'health.heart'],
      ['hip_dysplasia_arthritis', 'health.hip_dysplasia'],
      ['epilepsy', 'health.epilepsy'],
      ['certain_cancers', 'health.cancer'],
    ],
  },
  // M5-R10-27. Not exported: lifespan.mcmillan_2024 (null), lifespan.senior_from (derived),
  // adult_weight.pdsa (average inside the FCI range), adult_weight.vetcompass_mean (the pet population —
  // would read as a target weight), health.breed_watch (no concern), health.weight (a VetCompass
  // percentage), health.mac (in the breeder checklist), health.other (a list without advice), every
  // VetCompass percentage (S227). Weight and height = FCI 183 (S221, one range for both sexes);
  // lifespan = the VetCompass median (S227, McMillan 2024 not reachable) and the RKC band (S223).
  miniature_schnauzer: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['dental_disease_care', 'health.dental'],
      ['bladder_stones', 'health.bladder_stones'],
      ['eye_problems_pra_cataracts_dry_eye', 'health.eyes'],
      ['skin_comedo_allergy', 'health.skin'],
    ],
  },
  // M5-R10-28. Not exported: height.fci (an upper bound only — the PDSA average is shown, Yorkshire
  // Terrier precedent), adult_weight.pdsa (the standard's ideal range), adult_weight.vetcompass_mean (the pet
  // population — would read as a target weight), lifespan.mcmillan_2024 (null), lifespan.senior_from (derived),
  // health.breed_watch (no concern), health.skull_shape (the BVA basis of the chip), health.face_care (an
  // unbuilt need — ROADMAP M5-R14), health.other (a list without advice), every VetCompass percentage (S234).
  // Weight = FCI 208 (S229, one range for both sexes); lifespan = the VetCompass median (S234, McMillan 2024
  // not reachable) and the RKC band (S231).
  shih_tzu: {
    height: ['height.pdsa_average'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    // RKC "Sheds: No" (S231) and PDSA seasonal shedding (S233) disagree → no shedding fact (no chip either).
    shedding: [],
    food_motivation: null,
    // Own health keys (M5-R10-28 portrait PR): the Boxer's `short_face_breathing` says "moderately
    // short-faced" and the Schnauzer's eye key promises eye testing (the RKC lists none for the Shih Tzu).
    health: [
      ['shorter_face_boas', 'health.brachycephaly_boas'],
      ['dental_disease_care', 'health.dental'],
      ['eye_problems_dry_eye_cataracts_pra_retina', 'health.eyes'],
    ],
  },
  // M5-R10-29. Not exported: adult_weight.rkc_minimum (minimums only — the PDSA range is shown),
  // lifespan.median_uk (VetCompass 2013, only 23 deaths — Dobermann precedent: a small-sample median would
  // mislead), lifespan.mcmillan_2024 (null), lifespan.senior_from (derived), health.breed_watch and
  // health.hind_conformation (the basis of the welfare chips), health.shorter_lifespan (the chip),
  // health.imgd (in the breeder checklist as dna_imgd). Weight = PDSA (S243, one range for both sexes;
  // the RKC standard's minimums are the same numbers); lifespan = the RKC band (S241).
  great_dane: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.rkc', 'less_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['bloat_gdv', 'health.gdv'],
      ['hip_elbow_dysplasia', 'health.hip_elbow_dysplasia'],
      ['eyelid_problems', 'health.eyelids'],
      ['heart_muscle_disease', 'health.heart_dcm'],
      ['wobbler_syndrome', 'health.wobbler'],
      ['certain_cancers', 'health.cancer'],
    ],
  },
  // M5-R10-30. Not exported: adult_weight.pdsa (the RKC standard's range is shown), adult_weight.salt_category
  // (our assignment), lifespan.mcmillan_2024 (null — its 12.2 y alternative is tier C, Wikipedia S252),
  // lifespan.senior_from (derived), health.other_pdsa (research only), suitability.rkc_breed_watch (Category 2
  // without returned points — no chip, open for David). Weight = the RKC standard (S249, per sex; FCI gives no
  // weight); height = FCI 97 (S246, 21 cm ± 3 cm, both sexes); lifespan = the RKC band (S247). Own health keys:
  // the Yorkshire Terrier's `windpipe_collapse` names weakness and collapse (PDSA S250 here: breathing), and no
  // shared eye / elbow / CM/SM sentence matches this breed's sources.
  pomeranian: {
    height: ['height.fci'],
    weight: [['adult_weight.rkc', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['kneecap_luxation', 'health.luxating_patella'],
      ['windpipe_collapse_breathing', 'health.tracheal_collapse'],
      ['eye_problems_pra_cataracts_entropion', 'health.eyes'],
      ['elbow_dysplasia_arthritis', 'health.elbow_dysplasia'],
      ['cm_sm_screening', 'health.syringomyelia'],
      ['hypothyroidism', 'health.hypothyroidism'],
    ],
  },
  // M5-R10-31. Not exported: adult_weight.fci / rkc (weight classes — the lightest has no lower bound, so the
  // PDSA average range is shown, Great Dane precedent), lifespan.pdsa (same band as RKC), lifespan.mcmillan_2024
  // (null — its 11.8 y alternative is tier C, Wikipedia S262), lifespan.senior_from (derived), health.breed_watch
  // (Category 2 without returned points), health.teeth / birth / welfare_advice_to_buyers (no website sentence
  // needed), health.spine_hemivertebrae / luxating_patella / skin_atopy / cushings (PDSA paraphrases without a
  // quote). Height: no breed standard gives one → the PDSA average range (Bulldog precedent). Shedding: RKC
  // "Sheds: Yes" (S255) and AKC "shed minimally" (S260) disagree → no shedding fact (Shih Tzu precedent).
  // Own eye key: the shared eye sentences promise eye testing, which the RKC lists none of for this breed.
  boston_terrier: {
    height: ['height.pdsa_average'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: [],
    food_motivation: null,
    health: [
      ['flat_face_breathing', 'health.brachycephaly_boas'],
      ['heat_stroke_risk', 'health.heat'],
      ['prominent_eyes_injury_dry_eye', 'health.eyes'],
    ],
  },
  // M5-R10-32. The RKC breed page could not be fetched and the breed has no PDSA page, so the register
  // shows the FCI height, the AKC weight chart (S268) and the PetMD lifespan range (S269, 'span') and
  // exercise minimum (the game value, 'at_least' — Labrador precedent). Not exported: lifespan.rkc /
  // mcmillan_2024 (null), lifespan.senior_from (derived), suitability.petmd_grooming / akc_grooming
  // (free text, no category word — the game's brushing rule is shown instead), akc_shedding /
  // petmd_shedding (free text; the app's `sheds` chip carries it), health.merle (background).
  // Coren: not ranked (S35) → coren_rank: false.
  miniature_american_shepherd: {
    height: ['height.fci'],
    weight: [['adult_weight.akc', null]],
    lifespan: [['lifespan.petmd', 'span']],
    exercise: [['@proposed_game_parameters.miniature_american_shepherd.exercise_minutes_adult', 'at_least']],
    coat: [],
    grooming: [],
    shedding: [],
    food_motivation: null,
    coren_rank: false,
    health: [
      ['drug_sensitivity_mdr1', 'health.mdr1'],
      ['inherited_eye_disease', 'health.eyes'],
      ['hip_dysplasia', 'health.hip_dysplasia'],
      ['kneecap_luxation', 'health.luxating_patella'],
    ],
  },
  // M5-R10-33 (Smooth Coat). Not exported: adult_weight.fci (the KC / PDSA range is shown; FCI ideal
  // 1.5–2.5 kg stays in research), adult_weight.salt_category (our assignment), lifespan.vetcompass
  // (8.2 y — the median age at death of a young population, biased downwards by its own authors' account;
  // never shown), lifespan.mcmillan_2024 (null), lifespan.senior_from (derived), health.dental (the RVC
  // sentence health.dental_weight is shown), health.merle / other_pdsa (background), suitability.rkc_breed_watch
  // (Category 2 without returned points — no chip, open for David). Height: no standard gives one → the PDSA
  // average range (Bulldog / Boston Terrier precedent). Own health keys: legg_perthes, hydrocephalus,
  // eye_problems_dry_eye_entropion_lens_luxation, heart_valve_screening and dental_weight_problems (no shared
  // sentence matches this breed's sources).
  chihuahua: {
    height: ['height.pdsa_average'],
    weight: [['adult_weight.rkc', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['kneecap_luxation', 'health.luxating_patella'],
      ['hip_dysplasia_arthritis', 'health.hip_dysplasia'],
      ['legg_perthes', 'health.legg_perthes'],
      ['hydrocephalus', 'health.hydrocephalus'],
      ['eye_problems_dry_eye_entropion_lens_luxation', 'health.eyes'],
      ['heart_valve_screening', 'health.heart'],
      ['windpipe_collapse_breathing', 'health.tracheal_collapse'],
      ['cm_sm_screening', 'health.syringomyelia'],
      ['dental_weight_problems', 'health.dental_weight'],
    ],
  },
  // M5-R10-34. Not exported: adult_weight.akc (approximate single figures — the PDSA range is shown),
  // adult_weight.salt_category (our assignment), height.akc (inches; the KC / PDSA 51 cm is shown),
  // lifespan.vetcompass_life_table (Teng 2022 mean life expectancy, alternative only), lifespan.senior_from
  // (derived), health.dna_tests (breeder checklist), suitability.rkc_breed_watch (Category 1, no points).
  // Lifespan = McMillan 2024 via the Dogs Trust table (S123) and the RKC band "Over 10 years". Own health key:
  // ear_infections_long_ears (no shared sentence names the long ears).
  english_springer_spaniel: {
    height: ['height.rkc'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_elbow_dysplasia', 'health.hip_elbow_dysplasia'],
      ['pra_eye_disease', 'health.pra'],
      ['ear_infections_long_ears', 'health.ear_infections'],
    ],
  },
  // M5-R10-35. Not exported: height.pdsa / height.akc (the FCI ideal heights are shown), adult_weight.pdsa
  // (one average, inside the AKC range shown), adult_weight.salt_category (our assignment),
  // lifespan.mcmillan_2024 (null — the Wikipedia figure is tier C), lifespan.senior_from (derived),
  // suitability.akc_grooming (free text; the RKC "Every day" is shown), suitability.rkc_breed_watch
  // (Category 2 without a named point), behaviour.barking (no category). Lifespan = the RKC band
  // "Over 10 years" (S291). Own health key: collie_eye_pra (CEA and PRA together).
  shetland_sheepdog: {
    height: ['height.fci'],
    weight: [['adult_weight.akc', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['collie_eye_pra', 'health.eye_conditions'],
      ['hip_dysplasia_arthritis', 'health.hip_dysplasia'],
      ['bleeding_disorder_vwd', 'health.von_willebrand'],
      ['drug_sensitivity_mdr1', 'health.mdr1'],
    ],
  },
  // M5-R10-36. Not exported: height.fci (French PDF, quote null — the RKC heights are the same and quoted),
  // height.akc (one range), adult_weight.salt_category (our assignment), lifespan.petmd (not in the runbook's
  // lifespan order), lifespan.mcmillan_2024 (null), lifespan.senior_from (derived), suitability.akc_grooming /
  // petmd_grooming (free text; the RKC "More than once a week" is shown), health.ears (care need, M5-R20),
  // behaviour.barking (no category). Lifespan = the RKC band "Over 10 years" (S298). Own health key: cataracts.
  brittany: {
    height: ['height.rkc'],
    weight: [['adult_weight.akc', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_dysplasia_arthritis', 'health.hip_dysplasia'],
      ['epilepsy', 'health.epilepsy'],
      ['hypothyroidism', 'health.hypothyroidism'],
      ['cataracts', 'health.cataracts'],
    ],
  },
  // M5-R10-37. Not exported: height.fci (French PDF, quote null — the AKC ideal heights are quoted),
  // adult_weight.vca (inside the AKC range), adult_weight.salt_category (our assignment), lifespan.petmd /
  // lifespan.vca (not in the runbook's lifespan order), lifespan.mcmillan_2024 (Wikipedia, tier C),
  // lifespan.senior_from (derived), suitability.vca_grooming / petmd_grooming / akc_grooming (free text; the
  // RKC "Every day" is shown), health.skin_infections (no register key; background), suitability.rkc_breed_watch
  // (Category 2 without a named point). Lifespan = the RKC band "Over 10 years" (S305). No new health key.
  american_cocker_spaniel: {
    height: ['height.akc'],
    weight: [['adult_weight.akc', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: 'behaviour.food_motivation',
    health: [
      ['ear_infections_long_ears', 'health.ear_infections'],
      ['hip_dysplasia_arthritis', 'health.hip_dysplasia'],
      ['bleeding_disorder_vwd', 'health.von_willebrand'],
      ['pra_eye_disease', 'health.prcd_pra'],
    ],
  },
  // M5-R10-38. Not exported: adult_weight.akc_article / adult_weight.petmd (wider / heavier than the FCI
  // standard), adult_weight.salt_category (our assignment), lifespan.petmd (not in the runbook's lifespan
  // order), lifespan.mcmillan_2024 (Wikipedia, tier C), lifespan.senior_from (derived), suitability.rkc_coat_length
  // (RKC "Medium" vs the standards' short coat), suitability.akc_grooming / petmd_grooming (free text "occasional";
  // the RKC "More than once a week" is shown), suitability.rkc_breed_watch (Category 1). Food motivation: no source.
  // Lifespan = the RKC band "Over 10 years" (S314). New health key pra_inherited_blindness (no test claim).
  belgian_malinois: {
    height: ['height.fci', 'height.akc'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: [],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_elbow_joint_disease', 'health.hip_elbow_dysplasia'],
      ['cataracts', 'health.cataracts'],
      ['pra_inherited_blindness', 'health.pra'],
    ],
  },
  // M5-R10-39. Not exported: height.akc_article (an upper bound only), adult_weight.akc_article (AKC article,
  // alternative), adult_weight.salt_category (our assignment), lifespan.pdsa (same band as the RKC),
  // lifespan.mcmillan_2024 (Wikipedia, tier C), lifespan.senior_from (derived), health.elbow_dysplasia (a PDSA
  // list item only), suitability.rkc_breed_watch (Category 3 — shown as the eyelid / skin-fold health keys).
  // Weight = PDSA (S323, one range for both sexes; the FCI standard gives no weight); height = FCI 163 (S320,
  // both sexes); lifespan = the RKC band "Over 10 years" (S321). Own health keys: eyelids_turned (no cherry
  // eye — eyelid_problems names it), glaucoma_poag, skin_fold_dermatitis (body folds, not only the face).
  basset_hound: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: 'behaviour.food_motivation',
    health: [
      ['eyelids_turned', 'health.breed_watch'],
      ['glaucoma_poag', 'health.eyes'],
      ['skin_fold_dermatitis', 'health.skin_folds'],
      ['bloat_gdv', 'health.gdv'],
      ['back_disc_disease', 'health.ivdd'],
      ['ear_infections_long_ears', 'health.ears'],
      ['weight_gain', 'health.weight'],
    ],
  },
  // M5-R10-40. Not exported: height.pdsa (one band, alternative), adult_weight.petmd (alternative),
  // adult_weight.salt_category (our assignment), lifespan.pdsa (same band as the RKC), lifespan.petmd (alternative),
  // lifespan.mcmillan_2024 (Wikipedia, tier C), lifespan.senior_from (derived), health.pra (a PetMD heading only),
  // suitability.rkc_breed_watch (Category 1 — nothing to show). Weight = PDSA (S329, one range for both sexes; the
  // FCI and AKC standards give no weight); height = FCI 57 (S327) and the AKC standard (S331); lifespan = the RKC
  // band "Over 12 years" (S328). New health keys: entropion (inward only — eyelids_turned also names outward),
  // autoimmune_conditions, ear_infections_prone (PetMD gives no cause — not the long-ears key).
  hungarian_vizsla: {
    height: ['height.fci', 'height.akc'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_dysplasia_arthritis', 'health.hip_dysplasia'],
      ['entropion', 'health.entropion'],
      ['epilepsy', 'health.epilepsy'],
      ['autoimmune_conditions', 'health.autoimmune'],
      ['certain_cancers', 'health.cancers'],
      ['hypothyroidism', 'health.hypothyroidism'],
      ['bloat_gdv', 'health.bloat'],
      ['ear_infections_prone', 'health.ears'],
    ],
  },
  // M5-R10-41. Not exported: height.pdsa (one band, alternative), adult_weight.akc (alternative),
  // adult_weight.vetcompass (measured pet medians, research only), adult_weight.salt_category (our assignment),
  // lifespan.vca (alternative), lifespan.senior_from (derived), health.acral_mutilation / adult_onset_neuropathy /
  // pancreatitis / thyroid / periodontal (background only), suitability.rkc_breed_watch (Category 1). Weight = PDSA
  // (S339, one range for both sexes); height = FCI 5 (S336, summary) and the AKC standard (S343); lifespan = the
  // VetCompass median 11.44 y (S342) and the RKC band "Over 10 years" (S337). New health key familial_nephropathy.
  english_cocker_spaniel: {
    height: ['height.fci', 'height.akc'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: 'behaviour.food_motivation',
    health: [
      ['hip_dysplasia_arthritis', 'health.hip_dysplasia'],
      ['itchy_skin_allergy', 'health.atopy_skin'],
      ['ear_infections_prone', 'health.ear_infections'],
      ['pra_eye_disease', 'health.prcd_pra'],
      ['familial_nephropathy', 'health.familial_nephropathy'],
      ['autoimmune_conditions', 'health.imha'],
    ],
  },
  // M5-R10-42. Not exported: height.pdsa (one value, alternative), height.akc (no height in the AKC standard),
  // adult_weight.pdsa / akc (agreeing value / alternative), adult_weight.salt_category (our assignment), lifespan.pdsa /
  // petmd (agree / alternative), lifespan.mcmillan_2024 (via Wikipedia, tier C — research only), lifespan.senior_from
  // (derived), health.tear_staining (a care need, ROADMAP M5-R14), suitability.rkc_breed_watch (Category 1). Weight = FCI
  // 65 (S346, one range for both sexes); height = FCI (S346); lifespan = the RKC band "Over 12 years" (S347). New health
  // keys heart_disease_pda, chiari_malformation, cataracts_entropion, periodontal_daily_brushing.
  maltese: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['kneecap_luxation', 'health.patella'],
      ['liver_shunt', 'health.liver_shunt'],
      ['heart_disease_pda', 'health.heart'],
      ['chiari_malformation', 'health.cm_sm'],
      ['hydrocephalus', 'health.hydrocephalus'],
      ['cataracts_entropion', 'health.eyes'],
      ['periodontal_daily_brushing', 'health.dental'],
    ],
  },
  // M5-R10-43. Not exported: height.petmd (agrees, alternative), adult_weight.pdsa / akc (agreeing value /
  // alternative), adult_weight.salt_category (our assignment), lifespan.pdsa / petmd (same band / US alternative),
  // lifespan.vetcompass_2016 (a young population, no longevity — research only), lifespan.senior_from (derived),
  // health.breed_watch (the basis of the welfare chips), health.pde / hemivertebrae (PDSA paraphrases without a
  // quote; hemivertebrae is in the breeder checklist), health.dental (care advice without a breed-specific
  // disease statement, ROADMAP M5-R15). Height: the FCI / AKC standards give none → the PDSA average range
  // (Bulldog precedent). Weight = FCI 253 (S354, ideal range for both sexes); lifespan = McMillan 2024 (S54) and
  // the RKC band "Over 10 years" (S355). Own eye key: the shared eye sentences name cherry eye or promise eye
  // testing, which no source does for the Pug.
  pug: {
    height: ['height.pdsa'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['flat_face_breathing', 'health.brachycephaly_boas'],
      ['heat_stroke_risk', 'exercise.heat_and_walk_timing'],
      ['skin_fold_infections', 'health.skin_folds'],
      ['eye_problems_shallow_sockets', 'health.eyes'],
      ['kneecap_luxation', 'health.patella'],
      ['weight_gain', 'behaviour.obesity_tendency'],
    ],
  },
  // M5-R10-44. Not exported: height.akc (the taller American type, alternative), adult_weight.petmd (agreeing
  // range), adult_weight.salt_category (our assignment), lifespan.petmd (US alternative), lifespan.mcmillan_2024
  // (null), lifespan.senior_from (derived), exercise.petmd (same number), health.dermatomyositis / other (PetMD
  // paraphrases without a quote), suitability.petmd_* care needs (M5-R18 / R19 / R20). Weight = AKC standard
  // (S367 — FCI / RKC give none); lifespan = the RKC band "Over 12 years" (S365).
  rough_collie: {
    height: ['height.fci'],
    weight: [['adult_weight.akc', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['collie_eye_pra', 'health.eye_conditions'],
      ['drug_sensitivity_mdr1', 'health.mdr1'],
      ['degenerative_myelopathy', 'health.degenerative_myelopathy'],
      ['hip_dysplasia_arthritis', 'health.hip_dysplasia'],
    ],
  },
  // M5-R10-45. The RKC breed page could not be fetched (2026-10-19), so the register shows the PDSA height and
  // weight (S370 — FCI / AKC give no weight), the McMillan 2024 median (S54) and the PDSA band "Under 10 years",
  // and the exercise minimum (the game value, 'at_least' — Miniature American Shepherd precedent). Not exported:
  // height.akc_minimum (minimums only), adult_weight.salt_category (our assignment), lifespan.senior_from
  // (derived), coat / grooming / shedding (no RKC category word — the game's weekly brushing and the `sheds` chip
  // carry it), health.breed_watch (via the chips), back / other_conditions (research only),
  // suitability.petmd_* care needs (M5-R14 / M5-R20). New health key: skin_allergy_face_folds (PDSA S370).
  mastiff: {
    height: ['height.pdsa'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.pdsa', 'less_than']],
    exercise: [['@proposed_game_parameters.mastiff.exercise_minutes_adult', 'at_least']],
    coat: [],
    grooming: [],
    shedding: [],
    food_motivation: null,
    health: [
      ['bloat_gdv', 'health.gdv'],
      ['eyelid_problems', 'health.eyelids'],
      ['skin_allergy_face_folds', 'health.skin'],
      ['hip_elbow_dysplasia', 'health.hip_elbow_dysplasia'],
      ['heart_muscle_disease', 'health.heart_dcm'],
      ['wobbler_syndrome', 'health.wobbler'],
    ],
  },
  // M5-R10-46. Height = FCI ideal ± tolerance (S377), weight = the AKC averages ('about', S380 — FCI gives none),
  // lifespan = the McMillan 2024 median (S376) and the RKC band "Over 10 years" (S378), exercise = RKC "Up to 1
  // hour" (S378). Not exported: adult_weight.petmd (same numbers as a range), adult_weight.salt_category (our
  // assignment), lifespan.petmd / dogs_trust (alternatives), lifespan.senior_from (derived), exercise.off_lead and
  // suitability.petmd_* care needs (open for David: M5-R15 / M5-R20 / new task), health.breed_watch (Category 1,
  // no chip), health.gangliosidosis (breeder checklist). New health keys: skin_ear_allergies, gum_disease_daily_brushing.
  shiba_inu: {
    height: ['height.fci'],
    weight: [['adult_weight.akc', 'about']],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    // Not ranked by Coren (S35) → no coren_rank fact.
    coren_rank: false,
    health: [
      ['skin_ear_allergies', 'health.allergies'],
      ['kneecap_luxation', 'health.patella'],
      ['gum_disease_daily_brushing', 'health.dental'],
      ['hip_dysplasia', 'health.hip_dysplasia'],
    ],
  },
  // M5-R10-47. Height = FCI 146 (S385), weight = the FCI values per sex ('about', S385), lifespan = the RKC band
  // "Over 10 years" (S387; no McMillan 2024 / VetCompass median reachable), exercise = RKC "More than 2 hours"
  // (S387). Not exported: adult_weight.akc / pdsa (alternatives), adult_weight.salt_category (our assignment),
  // lifespan.pdsa / petmd / woodgreen (alternatives), lifespan.mcmillan_2024 (Wikipedia, tier C),
  // lifespan.senior_from (derived), exercise.off_lead and suitability.woodgreen_ears_teeth / petmd_* care needs
  // (open for David: M5-R15 / M5-R20 / new task), health.breed_watch (Category 1, no chip),
  // health.juvenile_myoclonic_epilepsy / degenerative_myelopathy (breeder checklist), health.deafness_eyes
  // (partly a paraphrase), health.cancer (no quote). New health key: dermoid_sinus.
  rhodesian_ridgeback: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', 'about']],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['dermoid_sinus', 'health.dermoid_sinus'],
      ['hip_elbow_dysplasia', 'health.hip_elbow_dysplasia'],
      ['bloat_gdv', 'health.gdv'],
      ['hypothyroidism', 'health.hypothyroidism'],
    ],
  },
  // M5-R10-48. Height = FCI 77 (S396, 'about 28 cm'), weight = the FCI span of both weight categories (S396),
  // lifespan = the RKC band "Over 12 years" (S397; no McMillan 2024 / VetCompass median reachable), exercise =
  // RKC "Up to 30 minutes per day" (S397). New FCI origin 'Belgium / France' (BE-FR — the nomenclature names both,
  // S395). Not exported: height.akc / pdsa and adult_weight.pdsa / akc (alternatives), adult_weight.salt_category
  // (our assignment), lifespan.pdsa / petmd (same band / US alternative), lifespan.mcmillan_2024 (Wikipedia, tier C),
  // lifespan.senior_from (derived), suitability.petmd_teeth / petmd_ears / petmd_nails care needs (open for David:
  // M5-R15 / M5-R20 / M5-R19). New health keys: open_fontanelle, collapsing_trachea.
  papillon: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['kneecap_luxation', 'health.patella'],
      ['pra_inherited_blindness', 'health.pra'],
      ['bleeding_disorder_vwd', 'health.vwd'],
      ['cataracts', 'health.cataracts'],
      ['open_fontanelle', 'health.open_fontanelle'],
      ['collapsing_trachea', 'health.trachea'],
      ['periodontal_daily_brushing', 'health.dental'],
    ],
  },
  // M5-R10-49. Height + weight = the RKC breed standard (S403; the FCI 37 PDF was not reachable), lifespan = the RKC
  // band "Over 10 years" (S404; no McMillan 2024 / VetCompass median found), exercise = RKC "Up to 1 hour per day"
  // (S404). New FCI origin Portugal (PT, S402). Not exported: height.pdsa and adult_weight.pdsa / vca (alternatives),
  // adult_weight.salt_category (our assignment), lifespan.pdsa / vca (same band / alternative), lifespan.mcmillan_2024
  // (none found), lifespan.senior_from (derived), the care needs suitability.petmd_teeth / petmd_ears_baths / vca_nails /
  // professional_grooming (open for David: M5-R15 / M5-R20 / M5-R19 / M5-R18). New health keys: gm1_gangliosidosis,
  // addisons_disease.
  portuguese_water_dog: {
    height: ['height.rkc_standard'],
    weight: [['adult_weight.rkc_standard', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    // Not ranked by Coren (S35) → no coren_rank fact.
    coren_rank: false,
    health: [
      ['hip_dysplasia_arthritis', 'health.hip_dysplasia'],
      ['pra_inherited_blindness', 'health.pra'],
      ['gm1_gangliosidosis', 'health.gm1'],
      ['bloat_gdv', 'health.bloat'],
      ['hypothyroidism', 'health.hypothyroidism'],
      ['addisons_disease', 'health.addisons'],
      ['cataracts', 'health.cataracts'],
      ['periodontal_daily_brushing', 'health.dental'],
    ],
  },  // M5-R10-50. Height = FCI 215 (S410, 25–29 cm with the +1 / −2 cm tolerances), weight = PDSA 4–7 kg (S413; the FCI
  // gives only "Approximately 5 kg", the RKC standard none), lifespan = the RKC band "Over 12 years" (S411; no
  // McMillan 2024 / VetCompass median reachable), exercise = RKC "Up to 30 minutes per day" (S411). FCI origin
  // 'Belgium / France' (BE-FR, as the Papillon). Not exported: height.rkc_standard / pdsa and adult_weight.fci
  // (alternatives / one approximate number), adult_weight.salt_category (our assignment), lifespan.pdsa / vca
  // (same band / US alternative), lifespan.mcmillan_2024 (Wikipedia, tier C), lifespan.senior_from (derived), the care
  // needs suitability.professional_grooming / petmd_teeth / petmd_ears / vca_nails / vca_tear_staining (open for David:
  // M5-R18 / M5-R15 / M5-R20 / M5-R19 / M5-R14). New health keys: diabetes_mellitus, dental_disease_home_brushing.
  bichon_frise: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['kneecap_luxation', 'health.patella'],
      ['itchy_skin_allergy', 'health.allergies'],
      ['cataracts', 'health.cataracts'],
      ['bladder_stones', 'health.bladder_stones'],
      ['liver_shunt', 'health.liver_shunt'],
      ['diabetes_mellitus', 'health.diabetes'],
      ['dental_disease_home_brushing', 'health.dental'],
    ],
  },
  // M5-R10-51. Height = PDSA 66–71 cm (S423; FCI / AKC give averages only), weight = PDSA 50–69 kg (S423), lifespan =
  // the McMillan 2024 median 11.0 y (Dogs Trust table S123) and the PDSA band "Under 10 years" (S423), exercise = PDSA
  // "Minimum exercise (per day): 1 hour" (S423; the RKC page was not reachable). FCI origin Canada (CA, new). Not
  // exported: height.fci_average / adult_weight.akc / fci_average (averages / alternatives), adult_weight.salt_category
  // (our assignment), lifespan.senior_from (derived), exercise.swimming (background), health.breed_watch /
  // health.shorter_lifespan (the chips), health.other_conditions (a bundle), the care needs suitability.petmd_bathing /
  // petmd_ears / petmd_drooling (open for David: M5-R20 / new task). No new health key.
  newfoundland: {
    height: ['height.pdsa'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.pdsa', 'less_than']],
    exercise: [['@proposed_game_parameters.newfoundland.exercise_minutes_adult', 'at_least']],
    coat: [],
    grooming: [],
    shedding: [],
    food_motivation: null,
    health: [
      ['bloat_gdv', 'health.gdv'],
      // Loose eyelids (Breed Watch S425) — the turned-eyelid sentence, never the cherry-eye one (no source).
      ['eyelids_turned', 'health.eyelids'],
      ['hip_elbow_dysplasia', 'health.hip_elbow_dysplasia'],
      ['heart_muscle_disease', 'health.heart'],
    ],
  },
  // M5-R10-52. Height = FCI 153 (S428), weight = PDSA 18–27 kg (S430; the FCI standard gives none), lifespan = the
  // McMillan 2024 median 13.2 y (Dogs Trust table S123) and the RKC band "Over 12 years" (S429), exercise = RKC "More
  // than 2 hours per day" (S429). FCI origin Croatia (HR, new). Not exported: height.pdsa and the PetMD weight
  // (alternatives), adult_weight.salt_category (our assignment), lifespan.petmd (US alternative), lifespan.senior_from
  // (derived), exercise.walks (open for David: a new task), health.breed_watch (Category 1, no chip), the care needs
  // suitability.petmd_ears / petmd_nails_teeth / petmd_low_purine (open for David: M5-R20 / M5-R19 / M5-R15 / no task).
  // New health key: deafness.
  dalmatian: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['deafness', 'health.deafness'],
      ['bladder_stones', 'health.urinary_stones'],
      ['itchy_skin_allergy', 'health.atopy'],
      ['epilepsy', 'health.epilepsy'],
      ['hip_dysplasia', 'health.hip_dysplasia'],
    ],
  },
  // M5-R10-53. Height = Kennel Club standard (S436), weight = PDSA 16–20 kg (S438; the standards give none), lifespan =
  // the McMillan 2024 median 14.0 y (Dogs Trust table S123) and the RKC band "Over 10 years" (S437), exercise = RKC
  // "More than 2 hours per day" (S437). FCI origin Australia (AU, new). Not exported: height.pdsa and the PetMD weight
  // (alternatives), adult_weight.salt_category (our assignment), lifespan.senior_from (derived), health.breed_watch
  // (Category 1, no chip), the care needs suitability.petmd_ears_nails (open for David: M5-R20 / M5-R19). No new
  // health key.
  australian_cattle_dog: {
    height: ['height.kc_standard'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['deafness', 'health.deafness'],
      ['pra_eye_disease', 'health.pra'],
      ['hip_elbow_dysplasia', 'health.hip_elbow_dysplasia'],
      ['itchy_skin_allergy', 'health.eczema'],
      ['liver_shunt', 'health.portosystemic_shunt'],
      ['kneecap_luxation', 'health.patella'],
      ['bladder_stones', 'health.urinary_stones'],
    ],
  },
  // M5-R10-54. Height = Kennel Club standard (S443), weight = PDSA 11–18 kg (S444; the standard gives none), lifespan =
  // the McMillan 2024 median 13.4 y (Dogs Trust table S123) and the PDSA band "Over 12 years" (S444), exercise = PDSA
  // "Minimum exercise (per day): 1 hour" (S444; the RKC page was not reachable → no RKC coat / grooming / shedding
  // facts, Newfoundland precedent). FCI origin Great Britain (GB). Not exported: height.pdsa and the PetMD weight
  // (alternatives), adult_weight.salt_category (our assignment), lifespan.senior_from (derived), health.skin_injuries
  // (care background), the care needs suitability.pdsa_cold_coat and exercise.off_lead (open for David: a new task).
  // New health key: mitral_valve_disease (heart_valve_disease says "a big problem in this breed").
  whippet: {
    height: ['height.kc_standard'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.pdsa', 'more_than']],
    exercise: [['@proposed_game_parameters.whippet.exercise_minutes_adult', 'at_least']],
    coat: [],
    grooming: [],
    shedding: [],
    food_motivation: null,
    health: [
      ['pra_eye_disease', 'health.pra'],
      ['mitral_valve_disease', 'health.mitral_valve'],
      ['autoimmune_conditions', 'health.immune_mediated'],
      ['bloat_gdv', 'health.gdv'],
      ['bleeding_disorder_vwd', 'health.von_willebrand'],
      ['deafness', 'health.deafness'],
    ],
  },
  // M5-R10-55. Height = FCI standard (S449), weight = PetMD 35–70 lb ≈ 16–32 kg (S453; the FCI / AKC / UKC standards
  // give none), lifespan = the RKC band "Over 10 years" (S450; no McMillan 2024 row in S123), exercise = RKC "More than
  // 2 hours per day" (S450), coat / grooming / shedding = RKC key facts (S450). FCI origin France (FR). Not exported:
  // the VCA weight (alternative), adult_weight.salt_category (our assignment), lifespan.senior_from (derived), the care
  // needs bloat_feeding and hand_stripping (open for David: a new task). No new health key.
  wirehaired_pointing_griffon: {
    height: ['height.fci'],
    weight: [['adult_weight.petmd', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_dysplasia', 'health.hip_dysplasia'],
      ['pra_eye_disease', 'health.pra'],
      ['cataracts', 'health.cataracts'],
      ['bloat_gdv', 'health.gdv'],
      ['eyelids_turned', 'health.eyelids'],
    ],
  },
  // M5-R10-56. Height + weight = FCI standard No. 263 (S458, KUSA copy), lifespan = the RKC band "Over 10 years"
  // (S459; the McMillan 2024 table S123 could not be fetched), exercise = RKC "More than 2 hours per day" (S459),
  // coat / grooming / shedding = RKC key facts (S459). FCI origin USA (US). Not exported: adult_weight.salt_category
  // (our assignment), lifespan.senior_from (derived), the care need bloat_feeding (open for David: a new task).
  // New health key: exercise_induced_collapse.
  chesapeake_bay_retriever: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_elbow_dysplasia', 'health.hip_elbow'],
      ['degenerative_myelopathy', 'health.degenerative_myelopathy'],
      ['pra_eye_disease', 'health.pra'],
      ['cataracts', 'health.cataracts'],
      ['exercise_induced_collapse', 'health.eic'],
      ['bloat_gdv', 'health.gdv'],
    ],
  },
  // M5-R10-57. Height = FCI standard No. 212 (S464), weight = PDSA 16–29 kg (S467; no standard gives one), lifespan =
  // the PDSA band "Over 10 years" (S467; the McMillan 2024 table S123 and the RKC page could not be fetched), exercise =
  // PDSA "a minimum of two hours" (S467). FCI origin Northern Russia, Siberia (RU, new). Not exported: the PetMD /
  // Woodgreen weight + lifespan (alternatives), adult_weight.salt_category (our assignment), lifespan.senior_from
  // (derived), health.heart (fragment of a list) and health.skin (no quote), the care needs professional_grooming /
  // nails_ears_teeth / heat_care (open for David: M5-R18 / R19 / R20 / R15 / R14). New health key: hereditary_nephritis.
  samoyed: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.pdsa', 'more_than']],
    exercise: [['@proposed_game_parameters.samoyed.exercise_minutes_adult', 'at_least']],
    coat: [],
    grooming: [],
    shedding: [],
    food_motivation: null,
    health: [
      ['hip_dysplasia', 'health.hip_dysplasia'],
      ['cataracts', 'health.eye_problems'],
      ['diabetes_mellitus', 'health.diabetes'],
      ['hereditary_nephritis', 'health.kidney'],
      ['certain_cancers', 'health.cancer'],
    ],
  },
  // M5-R10-58. Height + weight = Kennel Club standard (S473, reprinted by KUSA), lifespan = the PDSA band "Over 10 years"
  // (S474; the McMillan 2024 table S123 and the RKC page could not be fetched), exercise = PDSA "Minimum exercise (per
  // day) 1 hour" (S474). FCI origin Great Britain. Not exported: the PetMD / Wikipedia alternatives,
  // adult_weight.salt_category (our assignment), lifespan.senior_from (derived), health.cushings (no quote),
  // health.whelping (breeding background only), the care need professional_grooming (open for David: M5-R18). Bladder
  // cancer is never recorded (tier C with a risk multiple). New health key: scottie_cramp.
  scottish_terrier: {
    height: ['height.kc_standard'],
    weight: [['adult_weight.kc_standard', null]],
    lifespan: [['lifespan.pdsa', 'more_than']],
    exercise: [['@proposed_game_parameters.scottish_terrier.exercise_minutes_adult', 'at_least']],
    coat: [],
    grooming: [],
    shedding: [],
    food_motivation: null,
    health: [
      ['bleeding_disorder_vwd', 'health.von_willebrand'],
      ['scottie_cramp', 'health.scottie_cramp'],
      ['kneecap_luxation', 'health.patella'],
      ['heart_muscle_disease', 'health.cardiomyopathy'],
      ['cataracts_lens_luxation', 'health.eyes'],
      ['itchy_skin_allergy', 'health.atopy'],
      ['deafness', 'health.deafness'],
    ],
  },
  // M5-R10-59. Height + weight = FCI standard No. 99 (S478), lifespan = the RKC band "Over 10 years" (S479; the McMillan
  // 2024 table S123 could not be fetched, 12.8 y only via Wikipedia), exercise = RKC "More than 2 hours per day" (S479),
  // coat / grooming / shedding = RKC key facts (S479). FCI origin Germany (DE). Not exported: the PDSA / PetMD
  // alternatives, adult_weight.salt_category (our assignment), lifespan.senior_from (derived), the care need
  // ear_care_bathing (open for David: M5-R20). New health key: extra_eyelashes.
  weimaraner: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_dysplasia', 'health.hip_dysplasia'],
      ['bloat_gdv', 'health.gdv'],
      ['certain_cancers', 'health.cancer'],
      ['extra_eyelashes', 'health.distichiasis'],
      ['entropion', 'health.entropion'],
      ['hypothyroidism', 'health.hypothyroidism'],
    ],
  },
  // M5-R10-60. Height + weight = Kennel Club standard (S485), lifespan = the RKC band "Over 12 years" (S486; the McMillan
  // 2024 table S123 could not be fetched, about 14 y only via Wikipedia), exercise = RKC "Up to 1 hour per day" (S486),
  // coat / grooming / shedding = RKC key facts (S486). FCI origin Italy (IT). Not exported: the PDSA / PetMD alternatives,
  // adult_weight.salt_category (our assignment), lifespan.senior_from (derived), the care needs cold_weather_coat /
  // confined_off_lead (new ROADMAP task, David) and ear_eye_nail_care (M5-R20 / R19 / R14). New health key:
  // periodontal_disease.
  italian_greyhound: {
    height: ['height.kc_standard'],
    weight: [['adult_weight.kc_standard', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['periodontal_disease', 'health.periodontal_disease'],
      ['epilepsy', 'health.epilepsy'],
      ['kneecap_luxation', 'health.patella'],
      ['pra_eye_disease', 'health.pra'],
      ['autoimmune_conditions', 'health.autoimmune'],
      ['legg_perthes', 'health.legg_calve_perthes'],
      ['hypothyroidism', 'health.hypothyroidism'],
    ],
  },
  // M5-R10-61. Height = Royal Kennel Club standard (S494, per sex), weight = FCI standard No. 181 (S492, the only standard
  // with a weight), lifespan = the RKC band "Over 12 years" (S495; the McMillan 2024 table S123 could not be fetched,
  // 12.1 y only via Wikipedia), exercise = RKC "More than 2 hours per day" (S495), coat / grooming / shedding = RKC key
  // facts (S495). FCI origin Germany (DE). Not exported: height.fci and the PDSA / PetMD alternatives,
  // adult_weight.salt_category (our assignment), lifespan.senior_from (derived), the care needs professional_grooming
  // (M5-R18) and ear_checks (M5-R20). New health keys: panosteitis, urinary_incontinence, osteochondritis.
  giant_schnauzer: {
    height: ['height.rkc_standard'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_dysplasia', 'health.hip_dysplasia'],
      ['bloat_gdv', 'health.gdv'],
      ['heart_muscle_disease', 'health.cardiomyopathy'],
      ['hypothyroidism', 'health.hypothyroidism'],
      ['panosteitis', 'health.panosteitis'],
      ['urinary_incontinence', 'health.urinary_incontinence'],
      ['bladder_stones', 'health.urolithiasis'],
      ['osteochondritis', 'health.osteochondritis_dissecans'],
      ['pra_eye_disease', 'health.pra'],
    ],
  },
  // M5-R10-62. Height = FCI ideal ± 4 cm (S501, per sex), weight = FCI 'about' (S501, per sex), lifespan = the RKC
  // band "Under 10 years" (S502; the Kennel Club 2004 survey median S505 is a small, older owner survey → not exported;
  // McMillan 2024 only via Wikipedia), exercise = RKC "More than 2 hours per day" (S502), coat / grooming / shedding =
  // RKC key facts (S502). FCI origin Belgium (BE). Not exported: the PDSA alternatives, adult_weight.salt_category (our
  // assignment), lifespan.median_kc_survey / senior_from (derived), the care needs skin_fold_care (M5-R14) and
  // ear_checks (M5-R20), health.breed_watch / shorter_lifespan (chips). No new health key.
  bloodhound: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', 'about']],
    lifespan: [['lifespan.rkc', 'less_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_elbow_dysplasia', 'health.hip_elbow_dysplasia'],
      ['bloat_gdv', 'health.gdv'],
      ['eyelids_turned', 'health.eyes'],
      ['itchy_skin_allergy', 'health.skin'],
      ['ear_infections_prone', 'health.ears'],
    ],
  },
  // M5-R10-63 (AKC Akita = FCI 344 American Akita). Height = FCI standard (S507, per sex), weight = PDSA 31–59 kg (S508;
  // the FCI / AKC standards give no weight), lifespan = the PDSA band "Under 10 years" (S508) and the PetMD range 10–14
  // years (S510) — both shown, they disagree (no shorter_lifespan chip); the Kennel Club / BSAVA 2004 survey median
  // (S511, 28 deaths) is never exported. Exercise = PDSA "Minimum exercise (per day): 2 hours" (S508; the RKC page was
  // not reachable). Coat / grooming / shedding = PDSA (no RKC key facts). FCI origin Japan (JP; developed in the USA).
  // Not exported: adult_weight.salt_category (our assignment), lifespan.senior_from (derived), exercise.heat (breed text),
  // health.skin (covered by the autoimmune / thyroid sentences), suitability.pdsa_professional_grooming (the groomer
  // reminder rule carries it), petmd_ears (no frequency). No new health key.
  akita: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.pdsa', 'less_than'], ['lifespan.petmd', 'span']],
    exercise: [['@proposed_game_parameters.akita.exercise_minutes_adult', 'at_least']],
    coat: ['suitability.pdsa_coat_length'],
    grooming: [['suitability.pdsa_grooming', 'grooming_frequency']],
    shedding: ['suitability.pdsa_shedding'],
    food_motivation: null,
    health: [
      ['hip_dysplasia_arthritis', 'health.hip_dysplasia'],
      ['bloat_gdv', 'health.gdv'],
      ['eye_problems_pra_cataracts_entropion', 'health.eyes'],
      ['autoimmune_conditions', 'health.autoimmune'],
      ['hypothyroidism', 'health.hypothyroidism'],
    ],
  },
  // M5-R10-64. Height = AKC standard (S517; FCI / RKC give only an ideal 30 cm), weight = AKC standard (S517; FCI / RKC
  // give no number — PDSA's 9–12 kg covers both corgis and is not exported), lifespan = the RKC band 'Over 12 years'
  // (S515), exercise = RKC 'Up to 1 hour per day' (S515). Not exported: height.fci (one ideal value), adult_weight.pdsa /
  // salt_category, lifespan.mcmillan_2024 (only via Wikipedia), lifespan.senior_from (derived). Health keys as the Pembroke.
  cardigan_welsh_corgi: {
    height: ['height.akc'],
    weight: [['adult_weight.akc', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_dysplasia_arthritis', 'health.hip_dysplasia'],
      ['back_disc_disease', 'health.back_ivdd'],
      ['epilepsy', 'health.epilepsy'],
      ['bleeding_disorder_vwd', 'health.von_willebrand'],
      ['cataracts_lens_luxation', 'health.eyes'],
    ],
  },
  // M5-R10-65. Height + weight = Royal Kennel Club standard (S522, per sex — the only standard with a weight; FCI S520
  // heights not exported), lifespan = the RKC band 'Over 10 years' (S521; the McMillan 2024 table S123 could not be
  // fetched, 13 y only via Wikipedia), exercise = RKC 'More than 2 hours per day' (S521), coat / grooming / shedding = RKC
  // key facts (S521). FCI origin Germany (DE). Not exported: height.fci, adult_weight.pdsa / salt_category,
  // lifespan.mcmillan_2024, lifespan.senior_from (derived), health.lymphoedema (research only, GSP precedent), the
  // care need hand_stripping (no program period — David). Health keys as the German Shorthaired Pointer + hypothyroidism.
  german_wirehaired_pointer: {
    height: ['height.rkc_standard'],
    weight: [['adult_weight.rkc_standard', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_dysplasia_arthritis', 'health.hip_dysplasia'],
      ['bloat_gdv', 'health.gdv'],
      ['bleeding_disorder_vwd', 'health.von_willebrand'],
      ['heart_muscle_disease', 'health.heart'],
      ['itchy_skin_allergy', 'health.atopy'],
      ['entropion_cherry_eye', 'health.eyes'],
      ['hypothyroidism', 'health.hypothyroidism'],
    ],
  },
  // M5-R10-66. Height = FCI 61 minimum–maximum per sex (S528, W.U.S.B. copy of the FCI standard), weight = PDSA 54–81 kg
  // (S532; no standard gives a weight), lifespan = the RKC band 'Under 10 years' (S529; the Adams 2010 survey median
  // 7.0 y, S534, and McMillan 2024 via Wikipedia are never exported), exercise = RKC 'Up to 1 hour per day' (S529),
  // coat / grooming / shedding = RKC key facts (S529). FCI origin Switzerland (CH). Not exported: height alternatives
  // (RKC / PDSA / PetMD), adult_weight.salt_category (our assignment), lifespan.pdsa / petmd / median_kc_survey /
  // senior_from, health.cruciate / wobbler / skin_ears (research only), the care fact eye_fold_care (no frequency → no
  // task). No new health key.
  saint_bernard: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.rkc', 'less_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_elbow_dysplasia', 'health.hip_elbow_dysplasia'],
      ['bloat_gdv', 'health.gdv'],
      ['eyelids_turned', 'health.eyelids'],
      ['heart_muscle_disease', 'health.heart'],
      ['certain_cancers', 'health.cancer'],
    ],
  },
  // M5-R10-67. Height = FCI 76 desirable 35.5–40.5 cm for both sexes (S537), weight = FCI 76 by sex (S537), lifespan = the
  // RKC band 'Over 12 years' (S538; McMillan 2024 via Wikipedia is never exported), exercise = RKC 'Up to 1 hour per day'
  // (S538), coat / grooming / shedding = RKC key facts (S538). FCI origin Great Britain (GB). Not exported: adult_weight.pdsa /
  // salt_category, lifespan.pdsa / petmd / mcmillan_2024 / vetcompass / senior_from, health.breed_watch (no point returned),
  // health.seizures / degenerative_myelopathy (research only). New health key l2hga_nervous_system.
  staffordshire_bull_terrier: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_dysplasia_arthritis', 'health.hip_dysplasia'],
      ['itchy_skin_allergy', 'health.skin'],
      ['cataracts', 'health.eyes'],
      ['l2hga_nervous_system', 'health.l2hga'],
      ['certain_cancers', 'health.cancer'],
    ],
  },
  // M5-R10-68. Height = FCI 7 by sex (S546), weight = PetMD 40–60 lb (S549; no standard gives a weight), lifespan = the
  // RKC band 'Over 10 years' (S547; McMillan 2024 via Wikipedia is never exported), exercise = RKC 'Up to 1 hour per day'
  // (S547), coat / grooming / shedding = RKC key facts (S547). FCI origin Great Britain (GB). Not exported: adult_weight.salt_category,
  // lifespan.petmd / vca / mcmillan_2024 / senior_from, health.breed_watch (Category 1, no point), health.other (research only).
  airedale_terrier: {
    height: ['height.fci'],
    weight: [['adult_weight.petmd', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_dysplasia_arthritis', 'health.hip_dysplasia'],
      ['bloat_gdv', 'health.gdv'],
      ['hypothyroidism', 'health.hypothyroidism'],
    ],
  },
  // M5-R10-70 (AKC Russell Terrier = FCI / RKC Jack Russell Terrier). Height = FCI 345 (S558), weight = FCI 1 kg per 5 cm
  // → 5–6 kg (S558), lifespan = McMillan 2024 median 13.3 y via the Dogs Trust table (S123) + the RKC band (S559), exercise
  // = RKC 'Up to 1 hour per day' (S559), coat / grooming / shedding = RKC key facts (S559). FCI origin Great Britain (GB).
  // Not exported: adult_weight.salt_category, lifespan.vetcompass_2022 / petmd / senior_from, health.breed_watch (Category 1).
  russell_terrier: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['kneecap_luxation', 'health.patellar_luxation'],
      ['primary_lens_luxation', 'health.primary_lens_luxation'],
      ['inherited_ataxia', 'health.ataxia'],
      ['legg_perthes', 'health.legg_perthes'],
      ['deafness', 'health.deafness'],
      ['periodontal_disease', 'health.periodontal_disease'],
    ],
  },
  // M5-R10-71. Height / weight = FCI 157 by sex (S566), lifespan = McMillan 2024 median 10.2 y via the Dogs Trust table
  // (S123) + the RKC band 'Under 10 years' (S567), exercise = RKC 'More than 2 hours per day' (S567), coat / grooming = RKC
  // key facts (S567). FCI origin Great Britain (GB). Not exported: adult_weight.salt_category, lifespan.pdsa / petmd /
  // senior_from, suitability.rkc_shedding (RKC 'Sheds: Yes' conflicts with PDSA 'they don't shed much'), health.breed_watch
  // (Category 2, no point returned), health.skin (research only).
  bullmastiff: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'less_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: [],
    food_motivation: null,
    health: [
      ['shorter_face_boas', 'health.brachycephaly_boas'],
      ['bloat_gdv', 'health.gdv'],
      ['hip_elbow_dysplasia', 'health.hip_elbow_dysplasia'],
      ['eyelids_turned', 'health.eyelids'],
      ['certain_cancers', 'health.cancer'],
    ],
  },  // M5-R10-72. Height = FCI 288 by sex (S571), weight = PetMD 8–12 lb (S574; the FCI standard gives none), lifespan =
  // McMillan 2024 median 13.4 y via the Dogs Trust table (S123) + the RKC band 'Over 12 years' (S572), exercise = RKC 'Up
  // to 30 minutes per day' (S572), coat / grooming = RKC key facts (S572). FCI origin China (CN, new). Not exported:
  // adult_weight.alternatives (RKC upper bound) / salt_category, lifespan.petmd / senior_from, suitability.rkc_shedding
  // (RKC 'Sheds: Yes' covers both varieties; the app shows the Hairless — open for David), health.breed_watch (Category 2,
  // no point returned), health.teeth (research only).
  chinese_crested: {
    height: ['height.fci'],
    weight: [['adult_weight.petmd', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: [],
    food_motivation: null,
    health: [
      ['bare_skin_sun_cold', 'health.bare_skin'],
      ['kneecap_luxation', 'health.patellar_luxation'],
      ['primary_lens_luxation', 'health.lens_luxation'],
      ['pra_inherited_blindness', 'health.pra'],
    ],
  },
  // M5-R10-73. Height + weight = FCI 312 by sex (S577), lifespan = McMillan 2024 median 13.2 y via the Dogs Trust table
  // (S123) + the PetMD span 12–14 y (S579), exercise = RKC 'Up to 1 hour per day' (S578), coat / grooming / shedding = RKC
  // key facts (S578). FCI origin Canada (CA). Not exported: lifespan.rkc ('Under 10 years' — conflicts with the McMillan
  // median and PetMD, would mislead; open for David), lifespan.senior_from (derived), adult_weight.alternatives (PetMD) /
  // salt_category (our assignment), health.breed_watch (Category 1, background), suitability.petmd_ears / akc_grooming
  // (care text, research only).
  nova_scotia_duck_tolling_retriever: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    // Not ranked by Coren (S35): no coren_rank fact.
    coren_rank: false,
    health: [
      ['hip_elbow_dysplasia', 'health.hip_elbow_dysplasia'],
      ['pra_inherited_blindness', 'health.pra'],
      ['degenerative_myelopathy', 'health.degenerative_myelopathy'],
      ['addisons_disease', 'health.addisons'],
    ],
  },
  // M5-R10-75. Height + weight = Kennel Club standard (S584, reprinted by KUSA), lifespan = McMillan 2024 median 14.0 y via
  // the Dogs Trust table (S123) + the PetMD span 13–15 y (S587), exercise = PDSA "Minimum exercise (per day): 1 hour"
  // (S585; the RKC page could not be fetched). FCI origin Great Britain. Not exported: lifespan.pdsa (band, the median is
  // better), lifespan.senior_from (derived), adult_weight.alternatives (PDSA / PetMD) / salt_category (our assignment),
  // health.hormonal (PetMD background), the suitability care texts (no RKC key facts → no coat / grooming / shedding fact).
  // New health key: glaucoma.
  cairn_terrier: {
    height: ['height.kc_standard'],
    weight: [['adult_weight.kc_standard', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.petmd', 'span']],
    exercise: [['@proposed_game_parameters.cairn_terrier.exercise_minutes_adult', 'at_least']],
    coat: [],
    grooming: [],
    shedding: [],
    food_motivation: null,
    health: [
      ['kneecap_luxation', 'health.patella'],
      ['glaucoma', 'health.glaucoma'],
      ['cataracts', 'health.eyes'],
      ['itchy_skin_allergy', 'health.atopy'],
      ['liver_shunt', 'health.liver_shunt'],
      ['bleeding_disorder_vwd', 'health.von_willebrand'],
      ['legg_perthes', 'health.legg_perthes'],
    ],
  },
  // M5-R10-76. Height + weight = PDSA key facts (S591; the FCI standard S590 sets no height or weight limits), lifespan =
  // the PDSA band "Over 10 years" (S591; the McMillan 2024 table S123 and the RKC page could not be fetched) + the PetMD
  // span 12–13 y (S592), exercise = PDSA "Minimum exercise (per day): 1 hour" (S591). FCI origin Great Britain. Not
  // exported: lifespan.mcmillan_2024 (unsourced, Wikipedia only) / senior_from (derived), adult_weight.alternatives
  // (PetMD) / salt_category (our assignment), health.other (PetMD names only, no quote), the suitability care texts (no RKC
  // key facts → no coat / grooming / shedding fact). New health keys: lethal_acrodermatitis, kidney_disease_urine_screening.
  bull_terrier: {
    height: ['height.pdsa'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.pdsa', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['@proposed_game_parameters.bull_terrier.exercise_minutes_adult', 'at_least']],
    coat: [],
    grooming: [],
    shedding: [],
    food_motivation: null,
    health: [
      ['deafness', 'health.deafness'],
      ['lethal_acrodermatitis', 'health.lethal_acrodermatitis'],
      ['kidney_disease_urine_screening', 'health.kidney'],
      ['heart_valve_screening', 'health.heart'],
      ['kneecap_luxation', 'health.patella'],
      ['itchy_skin_allergy', 'health.atopy'],
    ],
  },
  // M5-R10-77. Height + weight = FCI-Standard N° 185 (S594), lifespan = the PDSA band "Over 12 years" (S595; the McMillan
  // 2024 table S123 and the RKC page could not be fetched) + the PetMD span 12–16 y (S596), exercise = PDSA "Minimum
  // exercise (per day): 30 minutes" (S595). FCI origin Germany. Not exported: lifespan.mcmillan_2024 (unsourced, Wikipedia
  // only) / senior_from (derived), adult_weight.alternatives (PDSA / VCA) / salt_category (our assignment), health.heart /
  // hypoglycemia (no description / paraphrase only), the suitability care texts (no RKC key facts → no coat / grooming /
  // shedding fact). No new health key.
  miniature_pinscher: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.pdsa', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['@proposed_game_parameters.miniature_pinscher.exercise_minutes_adult', 'at_least']],
    coat: [],
    grooming: [],
    shedding: [],
    food_motivation: null,
    health: [
      ['kneecap_luxation', 'health.patella'],
      ['legg_perthes', 'health.legg_perthes'],
      ['pra_inherited_blindness', 'health.pra'],
      ['cataracts', 'health.cataracts'],
      ['bladder_stones', 'health.bladder_stones'],
      ['epilepsy', 'health.epilepsy'],
      ['weight_gain', 'health.obesity'],
    ],
  },
  // M5-R10-78 (AKC Great Pyrenees = FCI / RKC Pyrenean Mountain Dog). Height = FCI-Standard N° 137 by sex (S599), weight =
  // PDSA 40–50 kg (S603; the FCI standard gives no weight), lifespan = the RKC band 'Under 10 years' (S600; McMillan 2024 via
  // Wikipedia is never exported), exercise = RKC 'Up to 1 hour per day' (S600), coat / grooming / shedding = RKC key facts
  // (S600). FCI origin France (FR). Not exported: adult_weight.rkc_minimum / alternatives / salt_category, lifespan.pdsa /
  // petmd / mcmillan_2024 / senior_from, health.breed_watch (the two RKC pages disagree — open for David), health.other
  // (names only). No new health key.
  pyrenean_mountain_dog: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.rkc', 'less_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_dysplasia_arthritis', 'health.hip_dysplasia'],
      ['bloat_gdv', 'health.bloat'],
      ['deafness', 'health.deafness'],
      ['epilepsy', 'health.epilepsy'],
      ['panosteitis', 'health.panosteitis'],
      ['kneecap_luxation', 'health.patella'],
      ['entropion', 'health.entropion'],
      ['certain_cancers', 'health.bone_cancer'],
    ],
  },
  // M5-R10-79. Height + weight = PDSA key facts 46–49 cm / 16–20.5 kg for both sexes (S612; the FCI / RKC standards give only the
  // dog's range, bitches "somewhat less"), lifespan = McMillan 2024 median 13.7 y via the Dogs Trust table (S123) + the PetMD span
  // 12–14 y (S613), exercise = RKC 'Up to 1 hour per day' (S610), coat / grooming / shedding = RKC key facts (S610). FCI origin
  // Ireland (IE, new). Not exported: height / adult_weight alternatives (dog-only standard ranges) and salt_category, lifespan.rkc
  // (band — the median is better) / senior_from, health.breed_watch (Category 1), health.other (names only). New health key:
  // protein_losing_disease.
  soft_coated_wheaten_terrier: {
    height: ['height.pdsa'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_dysplasia', 'health.hip_dysplasia'],
      ['pra_eye_disease', 'health.pra'],
      ['protein_losing_disease', 'health.protein_losing'],
      ['itchy_skin_allergy', 'health.atopy'],
      ['addisons_disease', 'health.addisons'],
    ],
  },
  // M5-R10-80. Height + weight = PDSA key facts 71–79 cm / 40–55 kg for both sexes (S619; the FCI / RKC standards give minimums
  // only), lifespan = the RKC band 'Under 10 years' (S617) + the PetMD span 6–8 y (S620; the Orleifson 2017 median and McMillan 2024
  // via Wikipedia are never exported), exercise = RKC 'More than 2 hours per day' (S617), coat / grooming / shedding = RKC key facts
  // (S617). FCI origin Ireland (IE). Not exported: height.fci_minimum / adult_weight.rkc_minimum / salt_category, lifespan.pdsa /
  // median_peer_reviewed / mcmillan_2024 / senior_from, health.breed_watch (no point returned), health.hip_elbow_dysplasia /
  // shorter_lifespan (research only / the chip). No new health key.
  irish_wolfhound: {
    height: ['height.pdsa'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.rkc', 'less_than'], ['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['bloat_gdv', 'health.gdv'],
      ['heart_muscle_disease', 'health.heart'],
      ['certain_cancers', 'health.cancer'],
      ['pra_eye_disease', 'health.pra'],
      ['liver_shunt', 'health.liver_shunt'],
    ],
  },
  // M5-R10-81. Not RKC-recognised (no RKC / PDSA key facts) → coat / grooming / shedding not exported. Height = FCI-Standard
  // N° 286 by sex (S626); weight = PetMD 40–70 lb = 18.1–31.8 kg for both sexes (S628; the standards give none); lifespan =
  // McMillan 2024 median 12.5 y via the Dogs Trust table (S123) + the PetMD span 12–16 y (S628); exercise = PetMD 'at least 60
  // minutes' (S628, read through the game value like the Miniature American Shepherd). FCI origin USA. Not exported:
  // adult_weight alternatives and salt_category, senior_from, health.other (names only).
  american_staffordshire_terrier: {
    height: ['height.fci'],
    weight: [['adult_weight.petmd', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.petmd', 'span']],
    exercise: [['@proposed_game_parameters.american_staffordshire_terrier.exercise_minutes_adult', 'at_least']],
    coat: [],
    grooming: [],
    shedding: [],
    food_motivation: null,
    health: [
      ['hip_dysplasia', 'health.hip_dysplasia'],
      ['pra_eye_disease', 'health.pra'],
      ['itchy_skin_allergy', 'health.skin_allergy'],
    ],
  },
  // M5-R10-82. RKC key facts (S632): exercise 'More than 2 hours per day', coat 'Medium', grooming 'More than once a week',
  // sheds 'No', lifespan 'Over 12 years' (no McMillan 2024 row) + the PetMD span 15–17 y (S635). Height / weight = FCI-Standard
  // N° 298 by sex (S631). Not ranked by Coren. FCI origin Italy. Not exported: adult_weight alternatives and salt_category,
  // senior_from, health.eyes (no named condition), health.other (paraphrase only).
  lagotto_romagnolo: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    coren_rank: false,
    health: [
      ['epilepsy', 'health.juvenile_epilepsy'],
      ['storage_disease', 'health.storage_disease'],
      ['hip_elbow_dysplasia', 'health.hip_elbow'],
    ],
  },
  // M5-R10-83. RKC page not reachable → PDSA (S639): exercise 'a minimum of two hours' (at least), grooming 'daily brushing'
  // (Every day), sheds; lifespan PDSA 'Over 10 years' + the PetMD span 10–14 y (S640). Height / weight = the PDSA ranges
  // (S639; FCI-Standard N° 243 gives desirable freighting sizes only). Coren rank 50. FCI origin USA. Not exported:
  // adult_weight alternatives and salt_category, senior_from, mcmillan_2024 (null), health.day_blindness (paraphrase only),
  // suitability.vca_children (a rating, never a number in the register).
  alaskan_malamute: {
    height: ['height.pdsa'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.pdsa', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['@proposed_game_parameters.alaskan_malamute.exercise_minutes_adult', 'at_least']],
    coat: [],
    grooming: [['suitability.pdsa_grooming', 'grooming_frequency']],
    shedding: ['suitability.pdsa_shedding'],
    food_motivation: null,
    health: [
      ['hip_dysplasia', 'health.hip_dysplasia'],
      ['hypothyroidism', 'health.hypothyroidism'],
      ['cataracts', 'health.cataracts'],
      ['chondrodysplasia', 'health.chondrodysplasia'],
      ['polyneuropathy', 'health.polyneuropathy'],
    ],
  },
  // M5-R10-84. RKC page not reachable → PDSA (S644): exercise 'Minimum exercise (per day): 1 hour' (at least), grooming
  // 'brushing once a week' (Once a week); lifespan PDSA 'Over 12 years' + the WebMD span 13–14 y (S646). Height / weight =
  // the PDSA ranges (S644; FCI-Standard N° 43 / AKC give one ideal per sex). Coren rank 78. FCI origin Central Africa (new).
  // Not exported: adult_weight / height alternatives and salt_category, senior_from, mcmillan_2024 (null), no shedding
  // statement read.
  basenji: {
    height: ['height.pdsa'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.pdsa', 'more_than'], ['lifespan.webmd', 'span']],
    exercise: [['@proposed_game_parameters.basenji.exercise_minutes_adult', 'at_least']],
    coat: ['suitability.pdsa_coat_length'],
    grooming: [['suitability.pdsa_grooming', 'grooming_frequency']],
    shedding: [],
    food_motivation: null,
    health: [
      ['fanconi_syndrome', 'health.fanconi_syndrome'],
      ['pra_eye_disease', 'health.pra'],
      ['pyruvate_kinase_deficiency', 'health.pyruvate_kinase_deficiency'],
      ['kneecap_luxation', 'health.luxating_patella'],
      ['bladder_stones', 'health.urolithiasis'],
    ],
  },
  // M5-R10-85. An American breed: no RKC / PDSA page, no FCI standard → `fci_standard: false` (no FCI fact, never a guessed
  // number). Exercise = the Rat Terrier Club of America 'at least 30 minutes' (S650); grooming VCA 'Brushing once a week'
  // (S647, Once a week); coat 'Short' (AKC standard S650); lifespan spans VCA 12–16 y (S647) + PetMD 12–18 y (S648); weight
  // PetMD 10–25 lb (S648), height the AKC standard 10–18 in (S650, both size varieties). Not ranked by Coren.
  // Not exported: adult_weight / height alternatives and salt_category, lifespan webmd / rtca spans (the same facts twice),
  // senior_from, mcmillan_2024 (null), the shedding statement (no register shedding code for 'mildly').
  rat_terrier: {
    height: ['height.akc'],
    weight: [['adult_weight.petmd', null]],
    lifespan: [['lifespan.vca', 'span'], ['lifespan.petmd', 'span']],
    exercise: [['@proposed_game_parameters.rat_terrier.exercise_minutes_adult', 'at_least']],
    coat: ['suitability.rtca_coat_length'],
    grooming: [['suitability.vca_grooming', 'grooming_frequency']],
    shedding: [],
    food_motivation: 'behaviour.food_motivation',
    coren_rank: false,
    fci_standard: false,
    health: [
      ['hip_dysplasia', 'health.hip_dysplasia'],
      ['kneecap_luxation', 'health.luxating_patella'],
      ['legg_perthes', 'health.legg_perthes'],
      ['primary_lens_luxation', 'health.primary_lens_luxation'],
      ['weight_gain', 'health.obesity'],
      ['skin_allergies', 'health.skin_allergies'],
    ],
  },
  // M5-R10-86. Height = FCI 58 per sex (S653), weight = WebMD by sex (S658; no standard gives a weight), lifespan = the RKC band
  // 'Over 10 years' (S654) + the PetMD span 8–11 y (S656), exercise = RKC 'Up to 1 hour per day' (S654), coat / grooming /
  // shedding = RKC key facts (S654). Not ranked by Coren. FCI origin Switzerland (CH). Not exported: adult_weight alternatives
  // (PetMD / VCA) and salt_category, lifespan.mcmillan_2024 (null) / senior_from, health.hypothyroidism (one source, name only).
  // New health key: splenic_torsion.
  greater_swiss_mountain_dog: {
    height: ['height.fci'],
    weight: [['adult_weight.webmd', null]],
    lifespan: [['lifespan.rkc', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: 'behaviour.food_motivation',
    coren_rank: false,
    health: [
      ['hip_elbow_dysplasia', 'health.hip_elbow'],
      ['bloat_gdv', 'health.gdv'],
      ['splenic_torsion', 'health.splenic_torsion'],
      ['epilepsy', 'health.epilepsy'],
      ['eyelid_problems', 'health.eyelids'],
      ['urinary_incontinence', 'health.urinary_incontinence'],
    ],
  },
  // M5-R10-87. Height = RKC standard 46–51 cm (S665, one range for both sexes), weight = PDSA 20–27 kg (S660; no standard
  // gives a weight), lifespan = the VetCompass median 7.28 y (S667) + the RKC band 'Over 10 years' (S664) + the VCA span
  // 8–10 y (S661), exercise = RKC 'Up to 1 hour per day' (S664), coat / grooming / shedding = RKC key facts (S664). Coren
  // rank 51. FCI origin China (CN). Not exported: adult_weight alternatives / salt_category, lifespan.mcmillan_2024 (null) /
  // senior_from, health.breed_watch (chips), health.glaucoma_lens (breeder checklist), health.causes_of_death (percentages).
  // New health key: shar_pei_fever.
  shar_pei: {
    height: ['height.rkc'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than'], ['lifespan.vca', 'span']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['entropion', 'health.entropion'],
      ['skin_fold_ear_problems', 'health.skin_folds'],
      ['itchy_skin_allergy', 'health.atopy'],
      ['shorter_face_boas', 'health.boas'],
      ['shar_pei_fever', 'health.shar_pei_fever'],
      ['hip_elbow_dysplasia', 'health.hip_elbow'],
    ],
  },
  // M5-R10-88. Height = PetMD 7–10 in (S672; no standard gives a height), weight = FCI-Standard N° 80 3.5–6 kg (S669),
  // lifespan = the RKC band 'Over 12 years' (S670) + PetMD 12–15 y (S672), exercise = RKC 'Up to 30 minutes per day' (S670),
  // coat / grooming / shedding = RKC key facts (S670). Coren rank 59. FCI origin Belgium (BE). Not exported:
  // adult_weight.kc / petmd (alternatives), lifespan.mcmillan_2024 (null, 13.3 y only via Wikipedia) / senior_from,
  // health.breed_watch (chip), health.face_fold (care task). No new health key.
  brussels_griffon: {
    height: ['height.petmd'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['flat_face_breathing', 'health.brachycephaly'],
      ['heat_stroke_risk', 'exercise.heat_and_walk_timing'],
      ['dental_disease_tooth_brushing', 'health.dental'],
      ['eye_conditions', 'health.eyes'],
      ['kneecap_luxation', 'health.patella'],
      ['hip_dysplasia', 'health.hips'],
    ],
  },
  // M5-R10-89. Height = FCI-Standard N° 120 by sex (S675), weight = AKC standard dog about 70 lb / bitch 60 lb (S680; FCI and
  // RKC give none), lifespan = the RKC band 'Over 10 years' (S676), exercise = RKC 'More than 2 hours per day' (S676),
  // coat / grooming / shedding = RKC key facts (S676). Coren rank 35. FCI origin Ireland (IE). Not exported:
  // adult_weight.pdsa (alternative), lifespan.petmd ('around 14', no span), lifespan.mcmillan_2024 (null, 12.9 y only via
  // Wikipedia) / senior_from, health.breed_watch (Category 1), health.clad (breeder checklist). No new health key.
  irish_setter: {
    height: ['height.fci'],
    weight: [['adult_weight.akc', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['bloat_gdv', 'health.gdv'],
      ['hip_dysplasia', 'health.hips'],
      ['pra_eye_disease', 'health.eyes'],
      ['itchy_skin_allergy', 'health.skin'],
      ['hypothyroidism', 'health.thyroid'],
      ['epilepsy', 'health.epilepsy'],
      ['certain_cancers', 'health.bone_cancer'],
    ],
  },
  // M5-R10-90. Height = FCI-St. N°331 by sex (S682), weight = AKC standard 110–150 / 80–120 lb (S686; the breed as named),
  // lifespan = the RKC band 'Over 10 years' (S685) + the WebMD span 11–13 y (S688), exercise = RKC 'More than 2 hours per
  // day' (S685), coat / grooming / shedding = RKC key facts (S685). Not ranked by Coren. FCI origin Turkey (TR, new; FCI 331
  // Kangal Shepherd Dog via KUSA S684 — open for David). Not exported: height.akc / adult_weight.fci (alternatives),
  // lifespan.mcmillan_2024 (null) / senior_from, health.elbows (one PetMD list item, hips carry hip_elbow_dysplasia),
  // health.anaesthesia (background), health.breed_watch (Category 1). No new health key.
  anatolian_shepherd_dog: {
    height: ['height.fci'],
    weight: [['adult_weight.akc', null]],
    lifespan: [['lifespan.rkc', 'more_than'], ['lifespan.webmd', 'span']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    coren_rank: false,
    health: [
      ['bloat_gdv', 'health.gdv'],
      ['hip_elbow_dysplasia', 'health.hips'],
      ['entropion', 'health.eyes'],
    ],
  },
  // M5-R10-91. The RKC page was not reachable → PDSA (S693): height 15–22 cm, average weight 5 kg (+ FCI-Standard N° 207
  // upper limits per sex, S690, 'up_to'), lifespan 'Over 12 years' + PetMD 12–14 y (S694), exercise 'minimum 30 minutes'
  // (at_least), coat 'Long', grooming 'a daily brush' (Every day), shedding PDSA (S693). Coren rank 73. FCI origin China (CN).
  // Not exported: lifespan.mcmillan_2024 (null, 13.3 y only via Wikipedia) / senior_from, health.skin_folds (chip
  // sensitive_skin; no register sentence that does not add an unsourced daily check), health.ears (care task). No new health key.
  pekingese: {
    height: ['height.pdsa'],
    weight: [['adult_weight.fci', 'up_to'], ['adult_weight.pdsa', null]],
    lifespan: [['lifespan.pdsa', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['@proposed_game_parameters.pekingese.exercise_minutes_adult', 'at_least']],
    coat: ['suitability.pdsa_coat_length'],
    grooming: [['suitability.pdsa_grooming', 'grooming_frequency']],
    shedding: ['suitability.pdsa_shedding'],
    food_motivation: null,
    health: [
      ['flat_face_breathing', 'health.brachycephaly'],
      ['heat_stroke_risk', 'exercise.heat_and_walk_timing'],
      ['eyelids_turned', 'health.eyes'],
      ['corneal_ulcers', 'health.eyes'],
      ['dry_eye', 'health.dry_eye'],
      ['pra_inherited_blindness', 'health.pra'],
      ['kneecap_luxation', 'health.patella'],
      ['dental_disease_home_brushing', 'health.dental'],
    ],
  },
  // M5-R10-92. The RKC page was not reachable → PDSA (S700): average weight 20–30 kg, lifespan 'Under 10 years' + PetMD
  // eight to 12 years (S701), exercise 'minimum 1 hour' (at_least), coat 'Medium', grooming 'brushing every day' (Every day),
  // shedding PDSA. Height FCI-Standard N° 205 (S696). Coren rank 76. FCI origin China (CN).
  // Not exported: lifespan.mcmillan_2024 (null, 12.1 y only via Wikipedia) / senior_from, health.cruciate (name only). No new health key.
  chow_chow: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.pdsa', 'less_than'], ['lifespan.petmd', 'span']],
    exercise: [['@proposed_game_parameters.chow_chow.exercise_minutes_adult', 'at_least']],
    coat: ['suitability.pdsa_coat_length'],
    grooming: [['suitability.pdsa_grooming', 'grooming_frequency']],
    shedding: ['suitability.pdsa_shedding'],
    food_motivation: null,
    health: [
      ['hip_elbow_dysplasia', 'health.hips_elbows'],
      ['bloat_gdv', 'health.gdv'],
      ['entropion', 'health.entropion'],
      ['skin_fold_infections', 'health.skin_folds'],
      ['panosteitis', 'health.panosteitis'],
      ['hypothyroidism', 'health.hypothyroidism'],
    ],
  },
  // M5-R10-93. The RKC page was not reachable → PDSA (S705): height 56–61 cm, average weight 27–30 kg, lifespan 'Over 10 years'
  // + PetMD 10–12 y (S706), exercise 'minimum 2 hours' (at_least), coat 'Long', grooming 'a daily brush' (Every day). Shedding not
  // exported: PDSA 'shed surprisingly little' (if brushed) vs Dogs Trust 'shed heavily' (S707) conflict. Coren rank 63. FCI origin
  // Great Britain (GB). Not exported: lifespan.dogs_trust (same band), lifespan.mcmillan_2024 (null, 12.1 y only via Wikipedia) /
  // senior_from, health.pcd (no register key yet — a new key needs words in every website language), health.mdr1
  // (PetMD name only). No new health key.
  old_english_sheepdog: {
    height: ['height.pdsa'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.pdsa', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['@proposed_game_parameters.old_english_sheepdog.exercise_minutes_adult', 'at_least']],
    coat: ['suitability.pdsa_coat_length'],
    grooming: [['suitability.pdsa_grooming', 'grooming_frequency']],
    shedding: [],
    food_motivation: null,
    health: [
      ['hip_dysplasia', 'health.hips'],
      ['bloat_gdv', 'health.gdv'],
      ['deafness', 'health.deafness'],
      ['cataracts', 'health.eyes'],
    ],
  },
  // M5-R10-94. The RKC page was not reachable → FCI 97 height 43–55 cm (S246), PDSA (S709) average weight 16–20 kg, lifespan
  // 'Over 10 years' + VCA 12–14 y (S710), exercise '1 hour' (PDSA 'up to an hour' — the game's 60 min), coat 'Medium', grooming
  // 'Grooming is a daily requirement' (Every day). Coren rank 16. FCI origin Germany (DE). Not exported: shedding (VCA 'above
  // average' is no register category word — the sheds chip shows it), lifespan.mcmillan_2024 (null) / senior_from (derived),
  // behaviour.heat (VCA, kept in research). No new health key.
  keeshond: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.pdsa', 'more_than'], ['lifespan.vca', 'span']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.pdsa_coat_length'],
    grooming: [['suitability.pdsa_grooming', 'grooming_frequency']],
    shedding: [],
    food_motivation: null,
    health: [
      ['hip_dysplasia', 'health.hips'],
      ['epilepsy', 'health.epilepsy'],
      ['kneecap_luxation', 'health.patella'],
    ],
  },
  // M5-R10-95. RKC page (S714): exercise 'Up to 1 hour per day', coat 'Medium', grooming 'More than once a week', lifespan
  // 'Over 10 years' (+ VCA 12–14 y, S716); FCI 182 (S712) height 45–50 cm and weight 14–20 kg (both sexes). Coren rank 18.
  // FCI origin Germany (DE). Not exported: shedding (RKC 'Sheds: Yes' conflicts with VCA 'below average' / PetMD
  // 'minimal'), lifespan.petmd (13–16 y — kept in research), lifespan.mcmillan_2024 (null; 13 y only via Wikipedia, tier C)
  // / senior_from (derived), health.pulmonic_stenosis and health.haemophilia_a (no register key with website words — kept
  // in data.json). Eyes = pra_inherited_blindness (no test claim; PetMD lists headings only). No new health key.
  standard_schnauzer: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'more_than'], ['lifespan.vca', 'span']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: [],
    food_motivation: null,
    health: [
      ['hip_dysplasia', 'health.hip_dysplasia'],
      ['heart_muscle_disease', 'health.cardiomyopathy'],
      ['skin_comedo_allergy', 'health.skin'],
      ['pra_inherited_blindness', 'health.eyes'],
      ['hypothyroidism', 'health.hypothyroidism'],
      ['bladder_stones', 'health.bladder_stones'],
    ],
  },
  // M5-R10-96. RKC page (S724): exercise 'Up to 30 minutes per day', coat 'Long', grooming 'Every day', sheds 'No',
  // lifespan 'Over 12 years'; FCI 283 (S722) height males 26–28 / females 23–25 cm and weight males 4–6 / females 3.5–5 kg.
  // Not in Coren's ranking (no coren_rank fact). FCI origin Madagascar (MG, new). Not exported: lifespan.petmd (15–19 y,
  // citing a US breed club — research only), lifespan.mcmillan_2024 (null; 14.2 y only via Wikipedia, tier C) / senior_from
  // (derived), adult_weight.salt_category (our assignment), health.degenerative_myelopathy (the website sentence promises
  // a DNA test; the RKC page S724 lists no breed DNA package — Bernese precedent). Eyes = pra_inherited_blindness (no test
  // claim; PetMD lists a heading only). No new health key.
  coton_de_tulear: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    coren_rank: false,
    health: [
      ['hip_dysplasia', 'health.hip_dysplasia'],
      ['bleeding_disorder_vwd', 'health.von_willebrand'],
      ['kneecap_luxation', 'health.luxating_patella'],
      ['pra_inherited_blindness', 'health.eyes'],
    ],
  },
  // M5-R10-97. RKC page (S731): exercise 'More than 2 hours per day', coat 'Medium', grooming 'More than once a week',
  // sheds 'Yes', lifespan 'Over 10 years'; FCI N° 2 (S730) height males 65–68 / females 61–65 cm; weight PDSA 22–29 kg
  // (S732; the FCI standard gives none). Coren rank 37 (S735). FCI origin Great Britain (GB). Not exported:
  // lifespan.petmd / mcmillan_2024 (null; 13.1 y only via Wikipedia, tier C) / senior_from (derived), health.breed_watch
  // (Category 1), health.elbows (inside hip_elbow_dysplasia), health.ncl (breeder checklist). No new health key.
  english_setter: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_elbow_dysplasia', 'health.hips'],
      ['deafness', 'health.deafness'],
      ['ear_infections_long_ears', 'health.ears'],
      ['itchy_skin_allergy', 'health.skin'],
      ['eyelids_turned', 'health.eyes'],
      ['hypothyroidism', 'health.thyroid'],
      ['certain_cancers', 'health.cancer'],
    ],
  },
  // M5-R10-98. RKC page (S740): exercise 'Up to 1 hour per day', coat 'Long', grooming 'Every day', sheds 'No',
  // lifespan 'Over 12 years'; height VCA 10–11 in ≈ 25–28 cm (S742; FCI N° 227 S738 gives only the males' ideal 25 cm);
  // weight VCA 13–15 lb ≈ 5.9–6.8 kg (S742; no standard gives one). Coren rank 68 (S744). FCI origin Tibet (China).
  // Not exported: height.fci (males only), lifespan.pdsa / vca / mcmillan_2024 (null; 14 y only via Wikipedia, tier C) /
  // senior_from (derived), health.cherry_eye (no register key). No new health key.
  lhasa_apso: {
    height: ['height.vca'],
    weight: [['adult_weight.vca', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['kneecap_luxation', 'health.luxating_patella'],
      ['pra_inherited_blindness', 'health.pra'],
      ['cataracts', 'health.cataracts'],
      ['glaucoma', 'health.glaucoma'],
      ['dry_eye', 'health.dry_eye'],
      ['itchy_skin_allergy', 'health.skin'],
      ['back_disc_disease', 'health.ivdd'],
      ['hydrocephalus', 'health.hydrocephalus'],
    ],
  },
  // M5-R10-100. Height = FCI 116 by sex (S755), weight = PetMD 110–145 / 99–120 lb by sex (S759; FCI S755 and PDSA S757
  // give minimums only), lifespan = PetMD '5–8 years' (S759) + the RKC band 'Over 10 years' (S756) — the sources
  // conflict and both are shown; the VetCompass median 5.5 y (S212, 21 deaths of a 2013 sample) stays the game's basis
  // only (Great Dane precedent). Exercise = RKC 'Up to 1 hour per day' (S756), coat / grooming / sheds = RKC key facts
  // (S756). FCI origin France (FR). Coren: not ranked (S35). Not exported: adult_weight.fci_minimum / salt_category,
  // lifespan.median_uk / mcmillan_2024 / senior_from, health.breed_watch (Category 3, no point returned), health.eyelids /
  // footpads (no verbatim quote), health.brachycephalic (the BOAS key covers it). New health key: skin_fold_care.
  dogue_de_bordeaux: {
    height: ['height.fci'],
    weight: [['adult_weight.petmd', null]],
    lifespan: [['lifespan.petmd', 'span'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    // Not ranked by Coren (S35): no coren_rank fact (Havanese precedent).
    coren_rank: false,
    health: [
      ['shorter_face_boas', 'health.short_muzzle_airway'],
      ['bloat_gdv', 'health.gdv'],
      ['hip_elbow_dysplasia', 'health.hind_legs'],
      ['skin_fold_care', 'health.skin_folds'],
    ],
  },
  // M5-R10-101. Height = FCI 121 by sex (S761), weight = FCI preferred weight by sex (S761), lifespan = the McMillan 2024
  // median 11.7 y (Dogs Trust table S123) + the RKC band 'Under 10 years' (S762; Newfoundland precedent — both shown),
  // exercise = RKC 'More than 2 hours per day' (S762), coat / grooming / sheds = RKC key facts (S762). Coren rank 18
  // (S35). FCI origin Great Britain (GB). Not exported: lifespan.petmd (US alternative) / senior_from (derived),
  // health.breed_watch (Category 1), health.elbows (inside hip_elbow_dysplasia), health.ears (the ear-cleaning task).
  // No new health key.
  flat_coated_retriever: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'less_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['certain_cancers', 'health.cancer'],
      ['bloat_gdv', 'health.gdv'],
      ['glaucoma', 'health.eyes'],
      ['hip_elbow_dysplasia', 'health.hips'],
    ],
  },
  // M5-R10-102. Height = PDSA average 25–28 cm (S770; the FCI standard S768 gives none), weight = FCI by sex (S768), lifespan =
  // the McMillan 2024 median 14.2 y (S771) + the RKC band 'Over 12 years' (S769), exercise = RKC 'Up to 1 hour per day' (S769),
  // coat / grooming / sheds = RKC key facts (S769). Coren rank 30 (S35). FCI origin Great Britain (GB). Not exported:
  // lifespan.petmd (US alternative) / senior_from (derived), health.breed_watch (Category 1). New health keys:
  // slem_shaking_puppy, cecs_cramping, gallbladder_mucocele (website words).
  border_terrier: {
    height: ['height.pdsa'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['kneecap_luxation', 'health.patella'],
      ['slem_shaking_puppy', 'health.slem'],
      ['cecs_cramping', 'health.cecs'],
      ['gallbladder_mucocele', 'health.gallbladder'],
      ['cataracts', 'health.eyes'],
      ['ear_infections_prone', 'health.ears'],
    ],
  },
  // M5-R10-103. Height = FCI-Standard N° 145 by sex (S783), weight = PDSA average 30–50 kg (S781; FCI / AKC give none), lifespan =
  // the McMillan 2024 median 10.0 y (Dogs Trust table S123) + the RKC band 'Under 10 years' (S780; Newfoundland precedent — both
  // shown), exercise = RKC 'More than 2 hours per day' (S780), coat / grooming / sheds = RKC key facts (S780). Not ranked by
  // Coren (S35). FCI origin Germany (DE). Not exported: lifespan.pdsa / woodgreen (alternatives) / senior_from (derived),
  // health.breed_watch (Category 2 without points), health.cataracts / lemp (research only). No new health key.
  leonberger: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'less_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    // Not ranked by Coren (S35, checked 2026-11-11): no coren_rank fact.
    coren_rank: false,
    health: [
      ['hip_elbow_dysplasia', 'health.hips'],
      ['bloat_gdv', 'health.gdv'],
      ['heart_muscle_disease', 'health.heart'],
      ['polyneuropathy', 'health.polyneuropathy'],
      ['certain_cancers', 'health.cancer'],
    ],
  },
  // M5-R10-104. Height = FCI Standard N° 44 by sex (KUSA copy S790), weight = AKC weight chart 70–110 lb (S268; no standard gives
  // one), lifespan = RKC band 'Over 10 years' (S787; not in the McMillan 2024 table) + PetMD 10–12 y (S791), exercise = RKC 'More
  // than 2 hours per day' (S787), coat / grooming / sheds = RKC key facts (S787). Not ranked by Coren (S35). FCI origin France (FR).
  // Not exported: lifespan.hills (tier C) / mcmillan_2024 (null) / senior_from (derived), health.breed_watch (Category 1),
  // health.liver / allergies / tricolour_mating (research only). No new health key.
  beauceron: {
    height: ['height.fci'],
    weight: [['adult_weight.akc', null]],
    lifespan: [['lifespan.rkc', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    // Not ranked by Coren (S35, checked 2026-11-11): no coren_rank fact.
    coren_rank: false,
    health: [
      ['hip_dysplasia', 'health.hips'],
      ['bloat_gdv', 'health.gdv'],
      ['heart_muscle_disease', 'health.heart'],
    ],
  },
  // M5-R10-105. Height = FCI Standard No 191 by sex (KUSA copy S797), weight = FCI by sex (S797; AKC chart S268 not exported),
  // lifespan = the McMillan 2024 median 11.3 y (Dogs Trust table S123) + the RKC band 'Over 10 years' (S795), exercise = RKC
  // 'Up to 1 hour per day' (S795; PetMD 'at least two hours' not exported), coat / grooming / sheds = RKC key facts (S795).
  // Coren rank 29 (S35). FCI origin Belgium / France (BE-FR). Not exported: adult_weight.akc (alternative), senior_from
  // (derived), health.breed_watch (Category 1), health.other (research only). No new health key.
  bouvier_des_flandres: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: 'behaviour.food_motivation',
    health: [
      ['hip_elbow_dysplasia', 'health.hips_elbows'],
      ['bloat_gdv', 'health.gdv'],
      ['heart_sas', 'health.heart'],
      ['hypothyroidism', 'health.thyroid'],
      ['eye_conditions', 'health.eyes'],
      ['exercise_induced_collapse', 'health.exercise_collapse'],
    ],
  },
  // M5-R10-106. Height = FCI Standard No 193 by sex (S802), weight = PDSA key facts 27–47 kg (S800; the FCI standard gives
  // no weight; AKC chart S268 / PetMD S803 not exported), lifespan = the PDSA band 'Over 10 years' (S800; the McMillan 2024
  // table S123 and the RKC page could not be fetched) + the PetMD span 9–14 y (S803), exercise = PDSA 'Minimum exercise (per
  // day): 1 hour' (S800). Coren rank 75 (S35). FCI origin Russia (RU). Not exported: lifespan.mcmillan_2024 (unsourced,
  // Wikipedia only) / senior_from (derived), adult_weight alternatives / salt_category, health.breed_watch (Category 2 per
  // PDSA, points not verbatim), health.anaesthesia / health.other (research only), the PDSA / PetMD care texts (no RKC key
  // facts → no coat / grooming / shedding fact; the brushing rule comes from the game). No new health key.
  borzoi: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.pdsa', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['@proposed_game_parameters.borzoi.exercise_minutes_adult', 'at_least']],
    coat: [],
    grooming: [],
    shedding: [],
    food_motivation: null,
    health: [
      ['bloat_gdv', 'health.gdv'],
      ['degenerative_myelopathy', 'health.degenerative_myelopathy'],
      ['hip_elbow_dysplasia', 'health.hips_elbows'],
      ['eye_conditions', 'health.eyes'],
    ],
  },
  // M5-R10-107. Height = PetMD 8–11 in (S809; FCI S808 'approximately 25 cm' for males only), weight = RKC breed standard
  // 'Ideal weight 1.8-3.2 kgs' (S806; the FCI standard gives none), lifespan = McMillan 2024 median 12.5 y (S123) + RKC
  // 'Over 10 years' (S805) + PetMD 10–12 y (S809), exercise = RKC 'Up to 30 minutes per day' (S805), coat / grooming /
  // shedding = RKC key facts (S805). Coren rank 62 (S35). FCI origin Japan (JP). Not exported: senior_from (derived),
  // health.breed_watch (Category 1), the PetMD care texts (care tasks / grooming rule come from the game). New health key:
  // gm2_gangliosidosis.
  japanese_chin: {
    height: ['height.petmd'],
    weight: [['adult_weight.rkc', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['flat_face_breathing', 'health.brachycephaly'],
      ['heat_stroke_risk', 'health.heat'],
      ['gm2_gangliosidosis', 'health.gm2_gangliosidosis'],
      ['kneecap_luxation', 'health.patella'],
      ['cataracts', 'health.cataracts'],
      ['mitral_valve_disease', 'health.heart'],
    ],
  },  // M5-R10-108. Height = FCI 'Ideal height at the withers: 25 cm.' (S812), weight = UKC standard 'Ideal weight is approximately
  // 12 pounds' (S815; FCI / RKC give none), lifespan = RKC 'Over 10 years' (S813) + PetMD 12–15 y (S814) — no McMillan
  // value reachable (median_uk is null, not exported), exercise = RKC 'Up to 1 hour per day' (S813), coat / grooming /
  // shedding = RKC key facts (S813). Coren rank 38 (S35). FCI origin Great Britain (GB). Not exported: senior_from (derived),
  // health.breed_watch (Category 2 without points), the PetMD care texts (care tasks / grooming rule come from the game).
  // No new health key.
  norwich_terrier: {
    height: ['height.fci'],
    weight: [['adult_weight.ukc', null]],
    lifespan: [['lifespan.rkc', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['kneecap_luxation', 'health.patella'],
      ['dental_disease_home_brushing', 'health.dental'],
      ['collapsing_trachea', 'health.trachea'],
    ],
  },
  // M5-R10-109. Height = PetMD 10–14 in (S821; FCI only 'Height should not exceed 35,5 cm.'), weight = PetMD 18–28 lb (S821;
  // FCI 'There is no weight limit.'), lifespan = RKC 'Over 10 years' (S820) + PetMD 11–13 y (S821) — no McMillan value
  // reachable (median_uk is null, not exported), exercise = RKC 'Up to 1 hour per day' (S820), coat / grooming / shedding =
  // RKC key facts (S820). Not ranked by Coren. FCI origin Great Britain (GB). Not exported: senior_from (derived),
  // health.breed_watch (Category 2 without points), the PetMD care texts. New health key: hereditary_nephritis_pkd.
  miniature_bull_terrier: {
    height: ['height.petmd'],
    weight: [['adult_weight.petmd', null]],
    lifespan: [['lifespan.rkc', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    // Not ranked by Coren (S35) → no coren_rank fact.
    coren_rank: false,
    health: [
      ['primary_lens_luxation', 'health.lens_luxation'],
      ['deafness', 'health.deafness'],
      ['mitral_valve_disease', 'health.heart'],
      ['kneecap_luxation', 'health.patella'],
      ['hereditary_nephritis_pkd', 'health.kidney'],
    ],
  },
  // M5-R10-110. Height = PetMD 10–13 in (S827; FCI gives proportions only), weight = FCI 'Between 3 and 9 kg.' (S825),
  // lifespan = McMillan 2024 median 14.2 y (S771) + RKC 'Over 12 years' (S826), exercise = RKC 'Up to 1 hour per day'
  // (S826), coat / grooming / shedding = RKC key facts (S826). Coren rank 15 (S35). FCI origin Belgium (BE). Not exported:
  // senior_from (derived), health.breed_watch (Category 1), the PetMD care texts (care tasks / grooming rule come from the
  // game). New health key: mucopolysaccharidosis_mps3b.
  schipperke: {
    height: ['height.petmd'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['mucopolysaccharidosis_mps3b', 'health.mps_iiib'],
      ['kneecap_luxation', 'health.patella'],
      ['legg_perthes', 'health.legg_perthes'],
      ['pra_inherited_blindness', 'health.pra'],
      ['hypothyroidism', 'health.hypothyroidism'],
      ['dental_disease_home_brushing', 'health.dental'],
    ],
  },
  // M5-R10-111. Height = FCI standard 15 (S313; KUSA reprint S831), weight = FCI 'Males about 25-30 kg.' (S313),
  // lifespan = RKC 'Over 10 years' (S830; McMillan 2024 not reachable for the variety — Wikipedia S318 tier C not exported),
  // exercise = RKC 'More than 2 hours per day' (S830), grooming / shedding = RKC key facts (S830). Coren rank 14 (S35). FCI
  // origin Belgium (BE). Not exported: height.petmd / adult_weight.petmd / lifespan.petmd (alternatives), lifespan.mcmillan_2024
  // (tier C), senior_from (derived), health.breed_watch (Category 1). No new health key.
  belgian_tervuren: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_elbow_dysplasia', 'health.hip_dysplasia'],
      ['pra_inherited_blindness', 'health.pra'],
      ['hypothyroidism', 'health.hypothyroidism'],
      ['bleeding_disorder_vwd', 'health.vwd'],
      ['bloat_gdv', 'health.gdv'],
    ],
  },
  // M5-R10-112. Height = the AKC standard 21.5–28 cm (KUSA reprint S835), weight = PetMD 4–9 lb (S833; the AKC standard gives
  // none), lifespan = the PetMD span 13–15 y (S833; WebMD the same span — not exported twice; McMillan 2024 12.9 y only via
  // Wikipedia S837, tier C — not exported), exercise = PetMD 'at least an hour every day' (S833, at least 60), coat 'Short'
  // (UKC standard S838), grooming = WebMD weekly brushing (S834, Once a week). Not FCI-recognised, not ranked by Coren.
  // Not exported: adult_weight alternatives (UKC), senior_from (derived), health.demodectic_mange (no register key), the
  // shedding statement (no register shedding code for 'not a lot'). No new health key.
  toy_fox_terrier: {
    height: ['height.akc'],
    weight: [['adult_weight.petmd', null]],
    lifespan: [['lifespan.petmd', 'span']],
    exercise: [['@proposed_game_parameters.toy_fox_terrier.exercise_minutes_adult', 'at_least']],
    coat: ['suitability.ukc_coat_length'],
    grooming: [['suitability.webmd_grooming', 'grooming_frequency']],
    shedding: [],
    food_motivation: 'behaviour.food_motivation',
    coren_rank: false,
    fci_standard: false,
    health: [
      ['kneecap_luxation', 'health.luxating_patella'],
      ['legg_perthes', 'health.legg_perthes'],
      ['bleeding_disorder_vwd', 'health.vwd'],
      ['primary_lens_luxation', 'health.primary_lens_luxation'],
      ['hypothyroidism', 'health.hypothyroidism'],
    ],
  },
  // M5-R10-113. RKC page (S842): exercise 'More than 2 hours per day', coat 'Medium', grooming 'More than once a week',
  // sheds 'Yes', lifespan 'Over 10 years'; FCI N° 6 (S841) height males 66 / females 62 cm, weight males 29.5 / females
  // 25.5 kg (single values). Coren rank 34 (S35). FCI origin Great Britain (GB). Not exported: adult_weight.pdsa
  // (alternative), lifespan.petmd / mcmillan_2024 (null; 12.4 y only via Wikipedia, tier C) / senior_from (derived),
  // health.breed_watch (Category 2, points not returned), health.elbows (inside hip_elbow_dysplasia), health.ears
  // ('regularly'), health.other (WebMD list, paraphrase). No new health key.
  gordon_setter: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_elbow_dysplasia', 'health.hips'],
      ['bloat_gdv', 'health.gdv'],
      ['itchy_skin_allergy', 'health.skin'],
      ['hypothyroidism', 'health.thyroid'],
      ['pra_inherited_blindness', 'health.eyes'],
    ],
  },
  // M5-R10-114. RKC page (S850): exercise 'More than 2 hours per day', coat 'Long', grooming 'Every day', sheds 'Yes',
  // lifespan 'Over 10 years'; FCI N° 228 (S849) height males 68–74 / females 63–69 cm (no weight); AKC standard (S854)
  // weight dogs about 60 lb / bitches about 50 lb (single values, our conversion). Coren rank 79 (S35). FCI origin
  // Afghanistan (AF, new). Not exported: the PDSA weight alternative, lifespan.mcmillan_2024 (null) / senior_from
  // (derived), health.breed_watch (Category 1), health.other (necrotising myelopathy, laryngeal paralysis, chylothorax,
  // anaesthesia sensitivity — background, no register key). No new health key.
  afghan_hound: {
    height: ['height.fci'],
    weight: [['adult_weight.akc', 'about']],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_dysplasia', 'health.hips'],
      ['bloat_gdv', 'health.gdv'],
      ['hypothyroidism', 'health.thyroid'],
      ['panosteitis', 'health.panosteitis'],
    ],
  },
  // M5-R10-115. RKC page (S856): exercise 'Up to 30 minutes per day', coat 'Medium', grooming 'Every day', sheds 'Yes',
  // lifespan 'Over 12 years'; FCI N° 236 (S855) height males 23–26 cm (females 'slightly less' — stored as the same range);
  // PetMD (S857) weight around 10 lb (single value, our conversion — the standards give none); PetMD / WebMD 13–15 years.
  // Coren rank 37 (S35). FCI origin Australia (AU). Not exported: lifespan.mcmillan_2024 (Wikipedia, tier C) / senior_from
  // (derived), health.breed_watch (Category 1), health.other (background, no register key). No new health key.
  australian_silky_terrier: {
    height: ['height.fci'],
    weight: [['adult_weight.petmd', 'about']],
    lifespan: [['lifespan.rkc', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['kneecap_luxation', 'health.patella'],
      ['legg_perthes', 'health.legg_perthes'],
      ['liver_shunt', 'health.liver_shunt'],
      ['cataracts', 'health.cataracts'],
      ['pra_inherited_blindness', 'health.pra'],
      ['dental_disease_tooth_brushing', 'health.dental'],
    ],
  },
  // M5-R10-116. RKC page (S865): exercise 'Up to 1 hour per day', coat 'Short', grooming 'Once a week', sheds 'Yes',
  // lifespan 'Over 12 years'; FCI N° 339 (S864) ideal height males 36 / females 33 cm; PDSA (S866) weight 6–8 kg (FCI gives
  // none); WebMD 13–15 years. Not ranked by Coren (S35). FCI origin Great Britain (GB). Not exported: lifespan.mcmillan_2024
  // (Wikipedia, tier C) / senior_from (derived), health.breed_watch (Category 1), health.other (background, no register key).
  // No new health key.
  parson_russell_terrier: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.rkc', 'more_than'], ['lifespan.webmd', 'span']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    // Not ranked by Coren (S35): no coren_rank fact.
    coren_rank: false,
    health: [
      ['kneecap_luxation', 'health.patellar_luxation'],
      ['primary_lens_luxation', 'health.primary_lens_luxation'],
      ['cataracts', 'health.cataracts'],
      ['glaucoma', 'health.glaucoma'],
      ['inherited_ataxia', 'health.ataxia'],
      ['deafness', 'health.deafness'],
      ['dental_disease_tooth_brushing', 'health.dental'],
    ],
  },
  // M5-R10-117. RKC page (S872): exercise 'Up to 1 hour per day', coat 'Medium', grooming 'More than once a week',
  // lifespan 'Over 12 years'; FCI N° 169 (S871) height not exceeding 39 cm (females slightly less); AKC standard (S876)
  // weight dogs 17–19 lb / bitches 15–17 lb (our conversion); PetMD 12–15 years. Coren rank 51 (S35). FCI origin Great
  // Britain (GB). Shedding: RKC 'Yes' (S872) vs PetMD / WebMD minimal (S874, S875) → no shedding fact (conflict). Not
  // exported: adult_weight alternatives (FCI males only, PDSA), lifespan.mcmillan_2024 (Wikipedia, tier C) / senior_from
  // (derived), health.breed_watch (Category 1), health.other (WebMD list, background). No new health key.
  wire_fox_terrier: {
    height: ['height.fci'],
    weight: [['adult_weight.akc', null]],
    lifespan: [['lifespan.rkc', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: [],
    food_motivation: null,
    health: [
      ['primary_lens_luxation', 'health.primary_lens_luxation'],
      ['legg_perthes', 'health.legg_perthes'],
      ['cataracts', 'health.cataracts'],
      ['itchy_skin_allergy', 'health.atopy'],
      ['kneecap_luxation', 'health.patellar_luxation'],
      ['glaucoma', 'health.glaucoma'],
      ['dental_disease_tooth_brushing', 'health.dental'],
    ],
  },  // M5-R10-119. No RKC page reachable → PDSA (S889): exercise 'up to an hour of exercise per day', coat 'Short', brushing
  // 'once a week', lifespan 'Over 12 years' (Cane Corso pattern); FCI N° 71 (S888) ideal height 41 / 38 cm; CKC standard (S892)
  // weight 5.5–10 kg; WebMD 15–17 years. Coren rank 32 (S35). FCI origin Great Britain (GB). No shedding fact (no source).
  // Not exported: adult_weight / height alternatives (PDSA), lifespan.kc_survey_via_wikipedia (tier C) / senior_from
  // (derived), health.other (alopecia / SLE, background). No new health key.
  manchester_terrier: {
    height: ['height.fci'],
    weight: [['adult_weight.ckc', null]],
    lifespan: [['lifespan.pdsa', 'more_than'], ['lifespan.webmd', 'span']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.pdsa_coat_length'],
    grooming: [['suitability.pdsa_grooming', 'grooming_frequency']],
    shedding: [],
    food_motivation: null,
    health: [
      ['bleeding_disorder_vwd', 'health.von_willebrand'],
      ['heart_muscle_disease', 'health.cardiomyopathy'],
      ['legg_perthes', 'health.legg_perthes'],
      ['hypothyroidism', 'health.hypothyroidism'],
      ['primary_lens_luxation', 'health.primary_lens_luxation'],
    ],
  },
  // M5-R10-121. No RKC page reachable → PDSA (S905): exercise 'around an hour of exercise every day' (about 60), coat 'Long',
  // grooming 'a daily requirement' (Every day), lifespan 'Over 12 years' (Manchester Terrier pattern); height = PDSA average
  // 36–41 cm (FCI S904 gives a male range only); CKC standard (S909) weight 8.25–13.5 kg; PetMD 15–16 years. Coren rank 62
  // (S35). FCI origin Tibet (China). No shedding fact (Dogs Trust 'shed very little' vs WebMD 'a moderate amount').
  // Not exported: height.fci (male range only), adult_weight alternatives (PDSA), lifespan.senior_from (derived),
  // health.other (NCL / atopy / murmurs / cancer, background). No new health key.
  tibetan_terrier: {
    height: ['height.pdsa'],
    weight: [['adult_weight.ckc', null]],
    lifespan: [['lifespan.pdsa', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'about']],
    coat: ['suitability.pdsa_coat_length'],
    grooming: [['suitability.pdsa_grooming', 'grooming_frequency']],
    shedding: [],
    food_motivation: null,
    health: [
      ['kneecap_luxation', 'health.luxating_patella'],
      ['primary_lens_luxation', 'health.primary_lens_luxation'],
      ['pra_inherited_blindness', 'health.pra'],
      ['extra_eyelashes', 'health.distichiasis'],
      ['cataracts', 'health.cataracts'],
      ['hip_dysplasia', 'health.hip_dysplasia'],
      ['diabetes_mellitus', 'health.diabetes'],
    ],
  },
  // M5-R10-122. No RKC page reachable → PDSA (S914): exercise 'about an hour of exercise daily' (about 60), coat 'Short',
  // grooming 'weekly grooming' (Once a week), lifespan 'Over 10 years'; height = FCI ideal height (KUSA copy S913); AKC
  // standard (S918) weight dogs 65–70 lb / bitches 60–65 lb; VetCompass median 11.4 y (S920); WebMD 10–13 years. Coren rank
  // 46 (S35). FCI origin Great Britain. No shedding fact (WebMD 'shed infrequently' vs Dogs Trust 'moderate shedding').
  // Not exported: adult_weight alternatives (PDSA), lifespan.senior_from (derived), health.osteosarcoma / health.other
  // (background). No new health key.
  greyhound: {
    height: ['height.fci'],
    weight: [['adult_weight.akc', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.pdsa', 'more_than'], ['lifespan.webmd', 'span']],
    exercise: [['exercise.adult', 'about']],
    coat: ['suitability.pdsa_coat_length'],
    grooming: [['suitability.pdsa_grooming', 'grooming_frequency']],
    shedding: [],
    food_motivation: null,
    health: [
      ['bloat_gdv', 'health.gdv'],
      ['periodontal_disease', 'health.periodontal'],
      ['pra_eye_disease', 'health.pra'],
      ['bleeding_disorder_vwd', 'health.von_willebrand'],
    ],
  },
  // M5-R10-123. No RKC / PDSA page reachable → PetMD (S926): exercise 'about 20 minutes of exercise every day' (about 20),
  // lifespan '13–18 years' (span); height = FCI 25–60 cm over the three varieties (KUSA copy S924); weight = WebMD 10–55 lb
  // over the three varieties (S928). Not ranked by Coren (S35). FCI origin Mexico. Hairless: no coat / grooming / shedding
  // fact (no RKC key facts). Not exported: adult_weight alternatives (VCA, Hill's), lifespan.webmd (same span as PetMD) /
  // vca / mcmillan_2024 (null) / senior_from (derived), health.teeth (background). No new health key.
  xoloitzcuintli: {
    height: ['height.fci'],
    weight: [['adult_weight.webmd', null]],
    lifespan: [['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'about']],
    coat: [],
    grooming: [],
    shedding: [],
    food_motivation: null,
    coren_rank: false,
    health: [
      ['bare_skin_sun_cold', 'health.bare_skin'],
      ['kneecap_luxation', 'health.patellar_luxation'],
    ],
  },
  // M5-R10-124. No RKC page reachable → PDSA (S936): exercise 'ideally more than 2 hours per day' (more than 120), coat
  // 'Medium', lifespan 'Over 10 years'; PetMD 10–12 years (S937); height + weight = FCI-Standard N° 165 (S935). Not ranked by
  // Coren (S35). FCI origin Italy. No grooming fact (PDSA '2 or 3 times per week' vs WebMD 'weekly brushing' — the game rule
  // carries the brushing), no shedding fact (one WebMD statement only). Not exported: adult_weight alternatives (PDSA,
  // WebMD), lifespan.kc_survey_2004 (tier C), lifespan.senior_from (derived), health.screening. No new health key.
  spinone_italiano: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.pdsa', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.pdsa_coat_length'],
    grooming: [],
    shedding: [],
    food_motivation: null,
    coren_rank: false,
    health: [
      ['bloat_gdv', 'health.gdv'],
      ['hip_elbow_dysplasia', 'health.hip_elbow_dysplasia'],
      ['inherited_ataxia', 'health.cerebellar_ataxia'],
      ['eyelids_turned', 'health.eyelids'],
      ['hypothyroidism', 'health.hypothyroidism'],
      ['itchy_skin_allergy', 'health.atopy'],
      ['epilepsy', 'health.epilepsy'],
      ['panosteitis', 'health.panosteitis'],
    ],
  },
  // M5-R10-125. No RKC page reachable → PDSA (S944): exercise 'over 2 hours per day ideally' (more than 120), coat 'Short',
  // grooming 'just once a week' (Once a week), lifespan 'Over 12 years'; PetMD 10–12 years (S945); height = FCI-Standard N° 1
  // (S943); weight = UKC standard (S947, the FCI standard has none). Coren rank 43 (S35). FCI origin Great Britain. No
  // shedding fact (one PetMD statement only). Not exported: adult_weight alternatives (PDSA), lifespan.senior_from (derived).
  // No new health key.
  pointer: {
    height: ['height.fci'],
    weight: [['adult_weight.ukc', null]],
    lifespan: [['lifespan.pdsa', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.pdsa_coat_length'],
    grooming: [['suitability.pdsa_grooming', 'grooming_frequency']],
    shedding: [],
    food_motivation: null,
    health: [
      ['bloat_gdv', 'health.gdv'],
      ['hip_elbow_dysplasia', 'health.hip_elbow_dysplasia'],
      ['pra_inherited_blindness', 'health.pra'],
      ['eyelids_turned', 'health.eyelids_cataracts'],
      ['cataracts', 'health.eyelids_cataracts'],
      ['hypothyroidism', 'health.hypothyroidism'],
    ],
  },
  // M5-R10-126. RKC Breeds A–Z (S950): exercise 'Up to 1 hour per day', coat 'Medium', grooming 'Once a week', sheds 'Yes',
  // lifespan 'Over 10 years'; PetMD 12–14 years and 18–29 lb (S952 — the FCI standard has no weight); height = FCI-Standard
  // N° 238 (S949). Not ranked by Coren. FCI origin Hungary. Not exported: lifespan.senior_from (derived). No new health key.
  mudi: {
    height: ['height.fci'],
    weight: [['adult_weight.petmd', null]],
    lifespan: [['lifespan.rkc', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_sheds'],
    // Not ranked by Coren (S35) → no coren_rank fact.
    coren_rank: false,
    food_motivation: null,
    health: [
      ['hip_elbow_dysplasia', 'health.hip_elbow_dysplasia'],
      ['epilepsy', 'health.epilepsy'],
      ['cataracts', 'health.cataracts'],
      ['kneecap_luxation', 'health.patella'],
    ],
  },
  // M5-R10-127. RKC Breeds A–Z (S956): exercise 'Up to 1 hour per day', coat 'Medium', grooming 'More than once a week', sheds 'Yes',
  // lifespan 'Over 12 years'; PetMD 12–15 years (S958); height + weight = FCI-Standard N°78 (S955, 2009 text). Coren: 'Average' tier
  // without a readable rank number → no coren_rank fact. FCI origin Great Britain (GB). Not exported: weight / size alternatives
  // (PDSA), lifespan.senior_from (derived), health.breed_watch (Category 1, background). No new health key.
  welsh_terrier: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    // Rank number not readable (S35 lists the breed under 'Average' only) → no coren_rank fact.
    coren_rank: false,
    food_motivation: null,
    health: [
      ['primary_lens_luxation', 'health.primary_lens_luxation'],
      ['glaucoma', 'health.glaucoma'],
      ['hip_dysplasia', 'health.hip_dysplasia'],
      ['itchy_skin_allergy', 'health.atopy'],
      ['dry_eye', 'health.dry_eye'],
      ['legg_perthes', 'health.legg_perthes'],
      ['kneecap_luxation', 'health.patellar_luxation'],
      ['cataracts', 'health.cataracts'],
      ['epilepsy', 'health.epilepsy'],
      ['addisons_disease', 'health.addisons'],
    ],
  },
  // M5-R10-128. No RKC page reachable → PetMD (S963): exercise 'One hour of exercise a day' (about 60), lifespan '12–15 years'
  // (span); height = FCI-Standard N° 242 ideal heights (S960); weight = the AKC standard 'about 55 / 48 pounds' (S961 — FCI gives
  // none); coat 'Medium' (FCI hair 'Of medium length'), grooming = WebMD 'every day' (S964), sheds = PetMD 'a lot of shedding'
  // (S963). Coren rank 36 (S35). FCI origin Norway (NO, new). Not exported: adult_weight alternatives (PetMD), lifespan.webmd
  // (same span) / mcmillan_2024 (Wikipedia, tier C) / senior_from (derived), health.sebaceous_cysts / skin (background).
  // New health key fanconi_kidney_disease (the fanconi_syndrome text names a parents' DNA test no source gives for this breed).
  norwegian_elkhound: {
    height: ['height.fci'],
    weight: [['adult_weight.akc', 'about']],
    lifespan: [['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'about']],
    coat: ['suitability.fci_coat_length'],
    grooming: [['suitability.webmd_grooming', 'grooming_frequency']],
    shedding: ['suitability.petmd_shedding'],
    food_motivation: null,
    health: [
      ['fanconi_kidney_disease', 'health.fanconi_syndrome'],
      ['pra_inherited_blindness', 'health.pra'],
      ['hip_dysplasia', 'health.hip_dysplasia'],
      ['kneecap_luxation', 'health.patellar_luxation'],
      ['hypothyroidism', 'health.hypothyroidism'],
      ['weight_gain', 'health.obesity'],
    ],
  },
  // M5-R10-129. An American breed (AKC Terrier Group 2016, S969): no RKC / PDSA page, no FCI standard → `fci_standard: false`,
  // not ranked by Coren (S35) → `coren_rank: false`. Height = the Official Standard 12–16 in (S967), weight = PetMD 12–28 lb
  // (S971; the standards give none), lifespan = PetMD 14–16 y (S971; WebMD the same span — not exported twice) and Dogs Victoria
  // 12–14 y (S974), exercise = Dogs NSW '20 min/day' (S973, about 20). Hairless: no coat / grooming / shedding fact (Xoloitzcuintli
  // precedent). Not exported: adult_weight alternatives (WebMD), lifespan.mcmillan_2024 (null) / senior_from (derived),
  // health.heart (no exact register key — background, open for David). No new health key.
  american_hairless_terrier: {
    height: ['height.akc'],
    weight: [['adult_weight.petmd', null]],
    lifespan: [['lifespan.petmd', 'span'], ['lifespan.dogs_victoria', 'span']],
    exercise: [['exercise.adult', 'about']],
    coat: [],
    grooming: [],
    shedding: [],
    food_motivation: null,
    coren_rank: false,
    fci_standard: false,
    health: [
      ['bare_skin_sun_cold', 'health.bare_skin'],
      ['kneecap_luxation', 'health.patellar_luxation'],
      ['legg_perthes', 'health.legg_calve_perthes'],
      ['primary_lens_luxation', 'health.lens_luxation'],
      ['deafness', 'health.deafness'],
    ],
  },
  // M5-R10-130. No RKC page reachable → PDSA (S981): exercise 'around an hour of exercise every day' (about 60), coat 'Medium',
  // grooming 'a couple of times per week' (More than once a week), lifespan 'Over 12 years'; height + weight = FCI-Standard N° 231
  // (S980: about 25.4 cm, ideal 4.1–6.8 kg, both sexes); McMillan 2024 median 15.2 y (S771). Coren rank 46 (S35). FCI origin Tibet
  // (China). No shedding fact (no source). Not exported: height.pdsa / adult_weight alternatives (the same facts twice),
  // lifespan.webmd (span background), lifespan.senior_from (derived), health.other (background). No new health key.
  tibetan_spaniel: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.pdsa', 'more_than']],
    exercise: [['exercise.adult', 'about']],
    coat: ['suitability.pdsa_coat_length'],
    grooming: [['suitability.pdsa_grooming', 'grooming_frequency']],
    shedding: [],
    food_motivation: null,
    health: [
      ['kneecap_luxation', 'health.luxating_patella'],
      ['pra_inherited_blindness', 'health.pra'],
      ['hip_dysplasia', 'health.hip_dysplasia'],
      ['entropion', 'health.entropion'],
      ['extra_eyelashes', 'health.distichiasis'],
    ],
  },
  // M5-R10-131. RKC Breeds A–Z page reached (S986): exercise 'More than 2 hours per day', coat 'Medium', grooming 'Every day',
  // sheds 'No', lifespan 'Over 10 years'; height + weight = FCI-Standard N° 327 (S985: males 72–76 / females 68–72 cm,
  // males 50–60 / females 45–50 kg). No Coren rank (unranked). FCI origin Russia. Not exported: height.fci alternatives (RKC
  // standard, the same fact twice), lifespan.petmd (span background), lifespan.mcmillan_2024_wikipedia (tier C), senior_from
  // (derived), health.heart (no named condition). No new health key (hyperuricosuria → bladder_stones, Dalmatian precedent).
  black_russian_terrier: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    // Not ranked by Coren (S35, not re-read this run — open for David) → no coren_rank fact.
    coren_rank: false,
    health: [
      ['hip_elbow_dysplasia', 'health.hip_dysplasia'],
      ['pra_inherited_blindness', 'health.progressive_retinal_atrophy'],
      ['bladder_stones', 'health.hyperuricosuria'],
      ['laryngeal_paralysis_polyneuropathy', 'health.juvenile_laryngeal_paralysis'],
      ['bloat_gdv', 'health.bloat'],
    ],
  },
  // M5-R10-132. RKC Breeds A–Z page reached (S994): exercise 'Up to 1 hour per day', coat 'Short', grooming 'Once a week',
  // sheds 'Yes', lifespan 'Under 10 years'; height + weight = FCI-Standard N° 197 (S993: males 65–75 / females 60–68 cm,
  // males 60–70 / females 50–60 kg). Not found in Coren's ranking (S35 mirror — open for David). FCI origin Italy. Not exported:
  // height / weight alternatives (PDSA, the same facts twice), lifespan.pdsa (same band as the RKC), lifespan.bell_hesketh_2021
  // (an owner-survey mean — a number that would mislead), lifespan.petmd (span background), senior_from (derived),
  // health.cherry_eye (no own key). No new health key.
  neapolitan_mastiff: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'less_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    // Not found in Coren's ranking (S35 mirror, 2026-11-21 — open for David) → no coren_rank fact.
    coren_rank: false,
    health: [
      ['eyelid_problems', 'health.eyelids'],
      ['bloat_gdv', 'health.gdv'],
      ['heart_muscle_disease', 'health.heart_dcm'],
      ['wobbler_syndrome', 'health.wobbler'],
      ['back_disc_disease', 'health.back'],
      ['hip_elbow_dysplasia', 'health.hip_elbow_dysplasia'],
      ['hypothyroidism', 'health.hypothyroidism'],
      ['epilepsy', 'health.epilepsy'],
      ['certain_cancers', 'health.cancer'],
    ],
  },
  // M5-R10-133. RKC Breeds A–Z page reached (S1004): exercise 'Up to 1 hour per day', coat 'Medium', grooming 'Once a week',
  // sheds 'Yes', lifespan 'Over 12 years'; height = FCI-Standard N° 189 (S1003: ideal 49 / 44 cm ± 3 cm); weight = PetMD
  // (S1006: 33–53 lb, no standard weight). Unranked by Coren (S35 not re-read — open for David). FCI origin Finland. Not
  // exported: height / weight alternatives (AKC / WebMD), lifespan.petmd (span background), senior_from (derived),
  // health.gsd2 (no own key), health.elbow_dysplasia (covered by hip_elbow_dysplasia). No new health key.
  finnish_lapphund: {
    height: ['height.fci'],
    weight: [['adult_weight.petmd', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    // Not ranked by Coren as far as known (S35 not re-read by name, M5-R10-133 — open for David) → no coren_rank fact.
    coren_rank: false,
    health: [
      ['hip_elbow_dysplasia', 'health.hip_dysplasia'],
      ['pra_eye_disease', 'health.pra'],
    ],
  },
  // M5-R10-134. RKC Breeds A–Z page reached (S1011): exercise 'Up to 1 hour per day', coat 'Medium', grooming 'More than once
  // a week', sheds 'Yes' (Woodgreen / Dogs Trust say minimal — no chip, the RKC fact stays), lifespan 'Over 10 years'
  // + Woodgreen 12–15 y (S1013); height = FCI-Standard N° 272 'Ideal height at the withers: 25 cm.' (S1010); weight = UKC
  // standard 11–12 lb (S1016; FCI / RKC give none). Coren rank 56 (S35). FCI origin Great Britain (GB). Not exported:
  // lifespan.median_uk (null — McMillan only via Wikipedia), lifespan.petmd, senior_from (derived), health.breed_watch
  // (Category 1), health.skin (background), the PDSA / PetMD / WebMD care texts (care tasks / grooming rule come from the
  // game). No new health key.
  norfolk_terrier: {
    height: ['height.fci'],
    weight: [['adult_weight.ukc', null]],
    lifespan: [['lifespan.rkc', 'more_than'], ['lifespan.woodgreen', 'span']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['kneecap_luxation', 'health.patella'],
      ['hip_dysplasia_arthritis', 'health.hips'],
      ['cataracts_lens_luxation', 'health.eyes'],
      ['mitral_valve_disease', 'health.heart'],
      ['dental_disease_home_brushing', 'health.dental'],
    ],
  },
  // M5-R10-135. Height = FCI standard 15 (S313; shared by the four varieties), weight = FCI 'Males about 25-30 kg.' (S313),
  // lifespan = RKC 'Over 10 years' (S1019; no McMillan 2024 value for the Groenendael), exercise = RKC 'More than 2 hours per
  // day' (S1019), grooming / shedding / coat = RKC key facts (S1019). Coren rank 15 (S35). FCI origin Belgium (BE). Not
  // exported: height.petmd / adult_weight.petmd / lifespan.petmd (alternatives), lifespan.median_uk (null), senior_from
  // (derived), health.breed_watch (Category 1), health.anaesthesia (no register key), the PetMD / WebMD care texts (care
  // tasks / grooming rule come from the game). No new health key.
  belgian_sheepdog: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_elbow_dysplasia', 'health.hip_dysplasia'],
      ['pra_inherited_blindness', 'health.pra'],
      ['hypothyroidism', 'health.hypothyroidism'],
      ['epilepsy', 'health.epilepsy'],
    ],
  },
  // M5-R10-136. Height = FCI-Standard N° 202 preferred sizes (S1023), weight = FCI 'Between 25 and 40 kg depending on size.'
  // (S1023), lifespan = RKC 'Under 10 years' (S1024; the BICA median 11 y, S1028, is a breed-club survey and only the basis
  // of the senior boundary), exercise = RKC 'More than 2 hours per day' (S1024), grooming / shedding / coat = RKC key facts
  // (S1024). Not ranked by Coren (S35). FCI origin Italy (IT). Not exported: adult_weight alternatives (AKC / PetMD),
  // lifespan.petmd / bica_health_statement / senior_from, the PetMD care texts. No new health key.
  bracco_italiano: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'less_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_sheds'],
    food_motivation: null,
    // Not ranked by Coren (S35) → no coren_rank fact.
    coren_rank: false,
    health: [
      ['kidney_disease_urine_screening', 'health.kidney_disease'],
      ['hip_elbow_dysplasia', 'health.hip_elbow_dysplasia'],
      ['bloat_gdv', 'health.gdv'],
      ['ear_infections_prone', 'health.ear_infections'],
      ['pra_inherited_blindness', 'health.pra'],
      ['eyelids_turned', 'health.eyelids'],
      ['itchy_skin_allergy', 'health.skin_allergies'],
    ],
  },
  // M5-R10-137. RKC Breeds A–Z page reached (S1031): exercise 'Up to 1 hour per day', coat 'Short', grooming 'Once a week',
  // sheds 'Yes', lifespan 'Over 10 years' + PetMD 12–14 y (S1032); height / weight = FCI-Standard N° 184 (S1030). Not ranked
  // by Coren (S35). FCI origin Germany (DE). Not exported: lifespan.median_uk (null), senior_from (derived), health.breed_watch
  // (Category 1), the PetMD / WebMD care texts (care tasks / grooming rule come from the game). No new health key.
  german_pinscher: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    // Not ranked by Coren (S35) → no coren_rank fact.
    coren_rank: false,
    health: [
      ['hip_dysplasia', 'health.hips'],
      ['cataracts', 'health.eyes'],
      ['bleeding_disorder_vwd', 'health.von_willebrand'],
    ],
  },
  // M5-R10-138. The RKC page was not reachable → PDSA (S1037): exercise 'a minimum of an hour' (at_least, the game value),
  // coat 'Medium', lifespan 'Over 10 years'; shedding = Woodgreen 'Minimal'; grooming = Woodgreen 'two to three times a
  // week' (More than once a week, S1038); lifespan = McMillan 2024 via the Dogs Trust table (S123, 13.7 y); height / weight
  // = FCI-Standard N°9 (S1035). Coren rank 40 (S35). FCI origin Great Britain (GB). Not exported: adult_weight alternatives
  // (PDSA / Woodgreen), lifespan.woodgreen / petmd (spans next to the median), senior_from (derived), the WebMD / PDSA care
  // texts (care tasks / grooming rule come from the game). New health keys copper_liver_disease, retinal_eye_conditions.
  bedlington_terrier: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.pdsa', 'more_than']],
    exercise: [['@proposed_game_parameters.bedlington_terrier.exercise_minutes_adult', 'at_least']],
    coat: ['suitability.pdsa_coat_length'],
    grooming: [['suitability.woodgreen_grooming', 'grooming_frequency']],
    // Woodgreen 'Minimal' (S1038) — PDSA 'not huge shedders' would read as 'does not shed'.
    shedding: ['suitability.woodgreen_shedding'],
    food_motivation: null,
    health: [
      ['copper_liver_disease', 'health.copper_toxicosis'],
      ['retinal_eye_conditions', 'health.eyes'],
      ['kneecap_luxation', 'health.patella'],
    ],
  },
  // M5-R10-139. The RKC page was refused and no PDSA / Woodgreen / Dogs Trust page exists → PetMD (S1046): exercise 'about one
  // hour of exercise every day' (about, the game value); lifespan = WebMD 12–15 y (S1047) and VCA 10–12 y (S1048) as spans
  // (no McMillan A/B copy — median_uk null; the 12.4 y value is Wikipedia, tier C, only the basis of the senior proposal);
  // height / weight = FCI-Standard N° 3 (S1043; bitches 'proportionately less' → the breed-wide range). Coren rank 35 (S35).
  // FCI origin Ireland (IE). Not exported: coat / grooming / shedding (no RKC / PDSA key fact — PetMD / WebMD / VCA free text,
  // the game's brushing rule and the app's low_shedding chip carry it; Miniature American Shepherd precedent),
  // lifespan.mcmillan_2024_wikipedia (tier C), senior_from (derived), the PetMD / WebMD / VCA care texts (care tasks / grooming
  // rule come from the game), health.skin (cysts / spiculosis — no register key fits, itchy_skin_allergy is an allergy).
  // No new health key (PNA → inherited_ataxia, Spinone Italiano precedent).
  kerry_blue_terrier: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.webmd', 'span'], ['lifespan.vca', 'span']],
    exercise: [['exercise.adult', 'about']],
    coat: [],
    grooming: [],
    shedding: [],
    food_motivation: null,
    health: [
      ['hip_dysplasia', 'health.hips'],
      ['dry_eye', 'health.eyes'],
      ['bleeding_disorder_vwd', 'health.von_willebrand'],
      ['inherited_ataxia', 'health.pna'],
    ],
  },  irish_terrier: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.rkc', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    // Rank number not readable (S35 lists the breed under 'Average' only) → no coren_rank fact.
    coren_rank: false,
    food_motivation: null,
    // Hip dysplasia and the WebMD list are paraphrases only (no verbatim quote) → left out. New health key:
    // footpad_hyperkeratosis (RKC Breed Watch point of concern, PDSA S1055).
    health: [
      ['footpad_hyperkeratosis', 'health.footpad_hyperkeratosis'],
      ['bladder_stones', 'health.bladder_stones'],
    ],
  },
  // M5-R10-141. American breed, not FCI / RKC → Dogs NSW (S1061): exercise '40 min/day' (about 40), breed standard height
  // + weight (males 22–27 in / 55–80 lb, females 21–25 in / 45–65 lb, our conversion); PetMD (S1060): lifespan span
  // '11–12 years', 'once-a-week brushing'. Not ranked by Coren (S35). Not exported: suitability.petmd_shedding ('moderate',
  // single source), lifespan.senior_from (derived), lifespan.median_uk (null). No new health key.
  bluetick_coonhound: {
    height: ['height.standard'],
    weight: [['adult_weight.standard', null]],
    lifespan: [['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'about']],
    coat: [],
    grooming: [['suitability.petmd_grooming', 'grooming_frequency']],
    shedding: [],
    food_motivation: null,
    coren_rank: false,
    fci_standard: false,
    health: [
      ['bloat_gdv', 'health.bloat_gdv'],
      ['ear_infections_long_ears', 'health.ear_infections'],
    ],
  },
  // M5-R10-142. Height = the FCI approximate heights (S1062); weight = PetMD (S1065, neither standard gives one); lifespan =
  // McMillan 2024 median via the Dogs Trust table (S123) + the RKC band (S1064); exercise / coat / grooming / shedding = RKC
  // key facts (S1064). Rank number not readable (S35 lists the breed under 'Above Average' only) → no coren_rank fact. Not
  // exported: hips / other (paraphrases only), lifespan.wikipedia_2024_study (tier C). FCI origin Great Britain (GB).
  welsh_springer_spaniel: {
    height: ['height.fci'],
    weight: [['adult_weight.petmd', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'more_than']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    coren_rank: false,
    food_motivation: null,
    health: [
      ['epilepsy', 'health.epilepsy'],
      ['glaucoma', 'health.glaucoma'],
      ['ear_infections_long_ears', 'health.ear_infections'],
    ],
  },
  // M5-R10-143. RKC page not reachable → PDSA (S873): exercise 'Minimum exercise (per day): 1 hour' (at least); lifespan =
  // Dogs Trust 'typically 12+ years' (S1075, one page naming both coats) + the PetMD span 10–13 y (S1071); coat = Dogs Trust
  // 'Short' (S1075); grooming PetMD 'once a week' (S1071, Once a week); height + weight = FCI-Standard N° 12 (S1070). Coren
  // rank 40 (S35). FCI origin Great Britain (GB). No shedding fact ('moderate' has no register code). Not exported: weight
  // alternatives (KC / PDSA), lifespan.senior_from (derived), health.other (paraphrase). No new health key.
  smooth_fox_terrier: {
    height: ['height.fci'],
    weight: [['adult_weight.fci', null]],
    lifespan: [['lifespan.dogs_trust', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['@proposed_game_parameters.smooth_fox_terrier.exercise_minutes_adult', 'at_least']],
    coat: ['suitability.dogs_trust_coat_length'],
    grooming: [['suitability.petmd_grooming', 'grooming_frequency']],
    shedding: [],
    food_motivation: null,
    health: [
      ['primary_lens_luxation', 'health.primary_lens_luxation'],
      ['legg_perthes', 'health.legg_perthes'],
      ['kneecap_luxation', 'health.patellar_luxation'],
      ['deafness', 'health.deafness'],
      ['cataracts', 'health.cataracts'],
      ['glaucoma', 'health.glaucoma'],
      ['itchy_skin_allergy', 'health.atopy'],
      ['dental_disease_tooth_brushing', 'health.dental'],
    ],
  },
  // M5-R10-144. RKC key facts from the breed display page (S1078): exercise 'Up to 1 hour per day', lifespan 'Over 12 years',
  // coat 'Long', grooming 'Every day', sheds 'Yes'; lifespan median = McMillan 2024 13.9 y via the Dogs Trust table (S123);
  // height = FCI-Standard N° 271 (S1076); weight = PDSA '20-25kg' (S1079 — no standard gives a weight). Coren rank 34 (S35).
  // FCI origin Great Britain (GB). Not exported: weight alternatives (PetMD / WebMD), lifespan.petmd / webmd (background),
  // lifespan.senior_from (derived). No new health key.
  bearded_collie: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.median_uk', 'median'], ['lifespan.rkc', 'more_than']],
    exercise: [['exercise.adult', 'up_to']],
    coat: ['suitability.rkc_coat_length'],
    grooming: [['suitability.rkc_grooming', 'grooming_frequency']],
    shedding: ['suitability.rkc_shedding'],
    food_motivation: null,
    health: [
      ['hip_dysplasia_arthritis', 'health.hips'],
      ['addisons_disease', 'health.addisons'],
      ['pra_inherited_blindness', 'health.pra'],
      ['itchy_skin_allergy', 'health.allergies'],
      ['autoimmune_conditions', 'health.imha'],
      ['hypothyroidism', 'health.hypothyroidism'],
    ],
  },
  // M5-R10-145. RKC Breeds A–Z page not reachable → PDSA key facts (S1086): exercise '2 hours' (minimum per day — the game
  // value, 'at_least', Smooth Fox Terrier precedent), lifespan 'Over 10 years', weight '16kg-29.5kg' (no standard gives a
  // weight), coat 'Short'; height = FCI-Standard N° 269 (S1085, bitches 'proportionally smaller' — stored as the same range).
  // Coren: tier Average without a rank number (S35 mirror) → coren_rank: false (no rank fact). FCI origin Middle East
  // (XME, new — FCI patronage). Not exported: weight alternatives, lifespan.woodgreen / mcmillan_2024 (Wikipedia, tier C) /
  // webmd / senior_from (derived), health.hips (background — no source advises hip scoring), health.ncl8 (breeder
  // checklist), health.dental / other. No grooming / shedding fact (no RKC key facts). No new health key.
  saluki: {
    height: ['height.fci'],
    weight: [['adult_weight.pdsa', null]],
    lifespan: [['lifespan.pdsa', 'more_than']],
    exercise: [['@proposed_game_parameters.saluki.exercise_minutes_adult', 'at_least']],
    coat: ['suitability.pdsa_coat_length'],
    grooming: [],
    shedding: [],
    food_motivation: null,
    coren_rank: false,
    health: [
      ['heart_muscle_disease', 'health.heart'],
      ['bloat_gdv', 'health.gdv'],
      ['certain_cancers', 'health.cancer'],
      ['hypothyroidism', 'health.thyroid'],
    ],
  },
  // M5-R10-146. RKC Breeds A–Z page not reachable, no PDSA / Woodgreen / Dogs Trust page → PetMD (S1095): exercise 'at least
  // an hour' (the game value, 'at_least'), grooming 'More than once a week' (breed club two to three times), shedding
  // 'Minimal' (never hypoallergenic); lifespan WebMD 'over 10 years' (S1096) + the PetMD span 12–15 y; height = FCI-Standard
  // N° 105 (S1094); weight = WebMD per sex (S1096 — no standard gives a weight); coat FCI 'Long'. Not ranked by Coren (S35)
  // → coren_rank: false. FCI origin France (FR). Not exported: weight alternatives, lifespan.mcmillan_2024 (null) /
  // senior_from (derived). No new health key.
  barbet: {
    height: ['height.fci'],
    weight: [['adult_weight.webmd', null]],
    lifespan: [['lifespan.webmd', 'more_than'], ['lifespan.petmd', 'span']],
    exercise: [['@proposed_game_parameters.barbet.exercise_minutes_adult', 'at_least']],
    coat: ['suitability.fci_coat_length'],
    grooming: [['suitability.petmd_grooming', 'grooming_frequency']],
    shedding: ['suitability.petmd_shedding'],
    food_motivation: null,
    coren_rank: false,
    health: [
      ['hip_dysplasia', 'health.hips'],
      ['pra_inherited_blindness', 'health.pra'],
      ['ear_infections_long_ears', 'health.ears'],
      ['itchy_skin_allergy', 'health.allergies'],
      ['epilepsy', 'health.epilepsy'],
    ],
  },
  // M5-R10-147. RKC Breeds A–Z page not reachable, no PDSA / Woodgreen / Dogs Trust page → Dogs NSW (S1104): exercise
  // '40 min/day' (about 40, like the Bluetick Coonhound — the website's real-cost page needs a qualifier); grooming PetMD 'Once a week' (S1101), shedding PetMD 'Yes'; lifespan WebMD 12–14 y
  // (S1102) + PetMD (S1101) span; height = FCI-Standard N° 289 ideal heights (S1100); weight = WebMD 25–30 lb both sexes
  // (S1102 — no standard gives a weight); coat FCI 'Medium' (two varieties). Not ranked by Coren (S35) → coren_rank: false.
  // FCI origin Iceland (IS, new in FCI_ORIGINS). Not exported: weight alternatives, lifespan.mcmillan_2024 (null) /
  // senior_from (derived), VCA / Dogs Victoria spans. No new health key (elbow dysplasia is named next to the kneecap in
  // health.elbows_knees; the existing key kneecap_luxation is used).
  icelandic_sheepdog: {
    height: ['height.fci'],
    weight: [['adult_weight.webmd', null]],
    lifespan: [['lifespan.webmd', 'span'], ['lifespan.petmd', 'span']],
    exercise: [['exercise.adult', 'about']],
    coat: ['suitability.fci_coat_length'],
    grooming: [['suitability.petmd_grooming', 'grooming_frequency']],
    shedding: ['suitability.petmd_shedding'],
    food_motivation: null,
    coren_rank: false,
    health: [
      ['hip_dysplasia', 'health.hips'],
      ['kneecap_luxation', 'health.elbows_knees'],
      ['eye_conditions', 'health.eyes'],
    ],
  },





};

/** Per-breed game refs (dog data.json). */
/**
 * M5-R14 / R15 / R18 / R19 / R20 (David 2026-10-24): breed care tasks — ONLY where the breed's
 * source states a frequency. breed → [task, times, period_days, data.json ref]; the same table
 * as BreedStageParamsSeeder::DOG_CARE_TASKS (the export test compares both ways with PHP).
 * Child tasks (tooth_brushing, fold_cleaning, ear_cleaning, nail_trim) are mini-games; groomer_visit
 * and bath are reminders the parent confirms (never scored). A month = 4 program weeks (28 days).
 */
export const DOG_CARE_TASKS = {
  bulldog: [['fold_cleaning', 7, 7, 'proposed_game_parameters.bulldog.face_fold_cleaning']],
  yorkshire_terrier: [['tooth_brushing', 7, 7, 'proposed_game_parameters.yorkshire_terrier.tooth_brushing']],
  pomeranian: [['groomer_visit', 1, 28, 'proposed_game_parameters.pomeranian.professional_grooming']],
  english_springer_spaniel: [['groomer_visit', 1, 84, 'proposed_game_parameters.english_springer_spaniel.professional_grooming']],
  brittany: [['nail_trim', 1, 28, 'proposed_game_parameters.brittany.nail_trimming']],
  american_cocker_spaniel: [['ear_cleaning', 1, 7, 'proposed_game_parameters.american_cocker_spaniel.ear_care_bathing'], ['groomer_visit', 1, 28, 'proposed_game_parameters.american_cocker_spaniel.professional_grooming']],
  belgian_malinois: [['tooth_brushing', 7, 7, 'proposed_game_parameters.belgian_malinois.dental_care'], ['ear_cleaning', 1, 28, 'proposed_game_parameters.belgian_malinois.ear_care']],
  basset_hound: [['fold_cleaning', 7, 7, 'proposed_game_parameters.basset_hound.skin_fold_care']],
  english_cocker_spaniel: [['groomer_visit', 1, 84, 'proposed_game_parameters.english_cocker_spaniel.professional_grooming']],
  maltese: [['tooth_brushing', 7, 7, 'proposed_game_parameters.maltese.tooth_brushing']],
  pug: [['fold_cleaning', 7, 7, 'proposed_game_parameters.pug.face_fold_cleaning'], ['tooth_brushing', 7, 7, 'proposed_game_parameters.pug.tooth_brushing']],
  rough_collie: [['nail_trim', 1, 14, 'proposed_game_parameters.rough_collie.nail_care'], ['bath', 1, 28, 'rough_collie.suitability.petmd_grooming']],
  mastiff: [['fold_cleaning', 7, 7, 'proposed_game_parameters.mastiff.face_fold_cleaning']],
  shiba_inu: [['tooth_brushing', 7, 7, 'proposed_game_parameters.shiba_inu.tooth_brushing']],
  rhodesian_ridgeback: [['ear_cleaning', 1, 7, 'proposed_game_parameters.rhodesian_ridgeback.ear_care'], ['bath', 1, 28, 'rhodesian_ridgeback.suitability.petmd_grooming']],
  papillon: [['tooth_brushing', 7, 7, 'proposed_game_parameters.papillon.tooth_brushing'], ['ear_cleaning', 1, 7, 'proposed_game_parameters.papillon.ear_care'], ['nail_trim', 1, 28, 'proposed_game_parameters.papillon.nail_trimming']],
  portuguese_water_dog: [['tooth_brushing', 7, 7, 'proposed_game_parameters.portuguese_water_dog.tooth_brushing'], ['groomer_visit', 1, 28, 'portuguese_water_dog.suitability.petmd_grooming']],
  bichon_frise: [['ear_cleaning', 1, 28, 'proposed_game_parameters.bichon_frise.ear_care'], ['groomer_visit', 1, 56, 'proposed_game_parameters.bichon_frise.professional_grooming'], ['bath', 1, 28, 'bichon_frise.suitability.petmd_ears']],
  newfoundland: [['bath', 1, 28, 'proposed_game_parameters.newfoundland.ear_care']],
  dalmatian: [['nail_trim', 1, 28, 'proposed_game_parameters.dalmatian.nail_care']],
  samoyed: [['groomer_visit', 1, 42, 'proposed_game_parameters.samoyed.professional_grooming']],
  scottish_terrier: [['groomer_visit', 1, 56, 'proposed_game_parameters.scottish_terrier.professional_grooming']],
  weimaraner: [['ear_cleaning', 1, 28, 'proposed_game_parameters.weimaraner.ear_care_bathing'], ['bath', 1, 28, 'weimaraner.suitability.petmd_grooming']],
  giant_schnauzer: [['ear_cleaning', 1, 7, 'proposed_game_parameters.giant_schnauzer.ear_checks']],
  akita: [['groomer_visit', 1, 84, 'proposed_game_parameters.akita.professional_grooming']],
  german_wirehaired_pointer: [['ear_cleaning', 1, 28, 'proposed_game_parameters.german_wirehaired_pointer.ear_care']],
  saint_bernard: [['ear_cleaning', 1, 14, 'proposed_game_parameters.saint_bernard.ear_care']],
  airedale_terrier: [['ear_cleaning', 1, 7, 'proposed_game_parameters.airedale_terrier.ear_care'], ['groomer_visit', 1, 84, 'proposed_game_parameters.airedale_terrier.professional_grooming']],
  russell_terrier: [['tooth_brushing', 3, 7, 'proposed_game_parameters.russell_terrier.tooth_brushing']],
  bullmastiff: [['fold_cleaning', 7, 7, 'proposed_game_parameters.bullmastiff.face_fold_cleaning']],
  chinese_crested: [['nail_trim', 1, 7, 'proposed_game_parameters.chinese_crested.nail_trimming']],
  pyrenean_mountain_dog: [['nail_trim', 1, 7, 'proposed_game_parameters.pyrenean_mountain_dog.nail_trimming'], ['ear_cleaning', 1, 7, 'proposed_game_parameters.pyrenean_mountain_dog.ear_care']],
  soft_coated_wheaten_terrier: [['ear_cleaning', 1, 7, 'proposed_game_parameters.soft_coated_wheaten_terrier.ear_care'], ['groomer_visit', 1, 28, 'proposed_game_parameters.soft_coated_wheaten_terrier.professional_grooming'], ['bath', 1, 28, 'proposed_game_parameters.soft_coated_wheaten_terrier.bathing']],
  irish_wolfhound: [['ear_cleaning', 1, 14, 'proposed_game_parameters.irish_wolfhound.ear_care']],
  american_staffordshire_terrier: [['ear_cleaning', 1, 28, 'proposed_game_parameters.american_staffordshire_terrier.ear_care'], ['bath', 1, 28, 'proposed_game_parameters.american_staffordshire_terrier.bathing']],
  lagotto_romagnolo: [['groomer_visit', 1, 42, 'proposed_game_parameters.lagotto_romagnolo.professional_grooming'], ['bath', 1, 28, 'proposed_game_parameters.lagotto_romagnolo.bathing']],
  alaskan_malamute: [['ear_cleaning', 1, 7, 'proposed_game_parameters.alaskan_malamute.ear_care'], ['bath', 1, 42, 'proposed_game_parameters.alaskan_malamute.bathing']],
  basenji: [['tooth_brushing', 2, 7, 'proposed_game_parameters.basenji.tooth_brushing'], ['ear_cleaning', 1, 7, 'proposed_game_parameters.basenji.ear_care']],
  rat_terrier: [['nail_trim', 1, 7, 'proposed_game_parameters.rat_terrier.nail_trimming'], ['bath', 1, 28, 'proposed_game_parameters.rat_terrier.bathing']],
  greater_swiss_mountain_dog: [['tooth_brushing', 7, 7, 'proposed_game_parameters.greater_swiss_mountain_dog.tooth_brushing'], ['ear_cleaning', 1, 7, 'proposed_game_parameters.greater_swiss_mountain_dog.ear_care'], ['nail_trim', 1, 7, 'proposed_game_parameters.greater_swiss_mountain_dog.nail_trimming']],
  brussels_griffon: [['fold_cleaning', 1, 7, 'proposed_game_parameters.brussels_griffon.face_fold_cleaning'], ['tooth_brushing', 7, 7, 'proposed_game_parameters.brussels_griffon.tooth_brushing'], ['groomer_visit', 1, 28, 'proposed_game_parameters.brussels_griffon.professional_grooming']],
  irish_setter: [['ear_cleaning', 1, 7, 'proposed_game_parameters.irish_setter.ear_care'], ['nail_trim', 1, 28, 'proposed_game_parameters.irish_setter.nail_trimming']],
  anatolian_shepherd_dog: [['tooth_brushing', 7, 7, 'proposed_game_parameters.anatolian_shepherd_dog.tooth_brushing']],
  old_english_sheepdog: [['groomer_visit', 1, 42, 'proposed_game_parameters.old_english_sheepdog.professional_grooming']],
  keeshond: [['bath', 1, 28, 'keeshond.suitability.vca_bath']],
  standard_schnauzer: [['nail_trim', 1, 7, 'proposed_game_parameters.standard_schnauzer.nail_trimming'], ['ear_cleaning', 1, 7, 'proposed_game_parameters.standard_schnauzer.ear_care'], ['bath', 1, 28, 'proposed_game_parameters.standard_schnauzer.bathing'], ['groomer_visit', 1, 84, 'proposed_game_parameters.standard_schnauzer.professional_grooming']],
  coton_de_tulear: [['ear_cleaning', 1, 7, 'proposed_game_parameters.coton_de_tulear.ear_care'], ['bath', 1, 28, 'proposed_game_parameters.coton_de_tulear.bathing']],
  english_setter: [['bath', 1, 42, 'proposed_game_parameters.english_setter.bathing'], ['groomer_visit', 1, 28, 'proposed_game_parameters.english_setter.professional_grooming']],
  lhasa_apso: [['tooth_brushing', 7, 7, 'proposed_game_parameters.lhasa_apso.tooth_brushing'], ['nail_trim', 1, 28, 'proposed_game_parameters.lhasa_apso.nail_trimming'], ['bath', 1, 14, 'proposed_game_parameters.lhasa_apso.bathing']],
  flat_coated_retriever: [['ear_cleaning', 1, 7, 'proposed_game_parameters.flat_coated_retriever.ear_care'], ['nail_trim', 1, 28, 'proposed_game_parameters.flat_coated_retriever.nail_care'], ['bath', 1, 28, 'proposed_game_parameters.flat_coated_retriever.bathing']],
  leonberger: [['ear_cleaning', 1, 14, 'proposed_game_parameters.leonberger.ear_care'], ['bath', 1, 14, 'proposed_game_parameters.leonberger.bathing']],
  bouvier_des_flandres: [['ear_cleaning', 1, 14, 'proposed_game_parameters.bouvier_des_flandres.ear_care'], ['nail_trim', 1, 28, 'proposed_game_parameters.bouvier_des_flandres.nail_trimming']],
  pekingese: [['tooth_brushing', 7, 7, 'proposed_game_parameters.pekingese.tooth_brushing'], ['ear_cleaning', 1, 7, 'proposed_game_parameters.pekingese.ear_care'], ['groomer_visit', 1, 42, 'proposed_game_parameters.pekingese.professional_grooming']],
  japanese_chin: [['ear_cleaning', 1, 14, 'proposed_game_parameters.japanese_chin.ear_care'], ['bath', 1, 28, 'proposed_game_parameters.japanese_chin.bathing']],
  norwich_terrier: [['tooth_brushing', 1, 7, 'proposed_game_parameters.norwich_terrier.tooth_brushing'], ['nail_trim', 1, 28, 'proposed_game_parameters.norwich_terrier.nail_trimming'], ['bath', 1, 84, 'proposed_game_parameters.norwich_terrier.bathing']],
  schipperke: [['tooth_brushing', 7, 7, 'proposed_game_parameters.schipperke.tooth_brushing'], ['ear_cleaning', 1, 14, 'proposed_game_parameters.schipperke.ear_care'], ['bath', 1, 28, 'proposed_game_parameters.schipperke.bathing']],
  belgian_tervuren: [['ear_cleaning', 1, 7, 'proposed_game_parameters.belgian_tervuren.ear_care'], ['bath', 1, 28, 'proposed_game_parameters.belgian_tervuren.bathing']],
  toy_fox_terrier: [['tooth_brushing', 7, 7, 'proposed_game_parameters.toy_fox_terrier.tooth_brushing'], ['ear_cleaning', 1, 7, 'proposed_game_parameters.toy_fox_terrier.ear_care'], ['nail_trim', 1, 28, 'proposed_game_parameters.toy_fox_terrier.nail_trimming']],
  gordon_setter: [['tooth_brushing', 7, 7, 'proposed_game_parameters.gordon_setter.tooth_brushing'], ['bath', 1, 28, 'proposed_game_parameters.gordon_setter.bathing']],
  afghan_hound: [['tooth_brushing', 7, 7, 'proposed_game_parameters.afghan_hound.tooth_brushing'], ['bath', 1, 7, 'proposed_game_parameters.afghan_hound.bathing']],
  australian_silky_terrier: [['tooth_brushing', 7, 7, 'proposed_game_parameters.australian_silky_terrier.tooth_brushing'], ['ear_cleaning', 1, 14, 'proposed_game_parameters.australian_silky_terrier.ear_care'], ['bath', 1, 28, 'proposed_game_parameters.australian_silky_terrier.bathing']],
  parson_russell_terrier: [['tooth_brushing', 7, 7, 'proposed_game_parameters.parson_russell_terrier.tooth_brushing'], ['ear_cleaning', 1, 14, 'proposed_game_parameters.parson_russell_terrier.ear_care'], ['bath', 1, 14, 'proposed_game_parameters.parson_russell_terrier.bathing']],
  wire_fox_terrier: [['tooth_brushing', 7, 7, 'proposed_game_parameters.wire_fox_terrier.tooth_brushing'], ['nail_trim', 1, 28, 'proposed_game_parameters.wire_fox_terrier.nail_trimming'], ['groomer_visit', 1, 84, 'proposed_game_parameters.wire_fox_terrier.professional_grooming'], ['bath', 1, 28, 'proposed_game_parameters.wire_fox_terrier.bathing']],
  manchester_terrier: [['tooth_brushing', 7, 7, 'proposed_game_parameters.manchester_terrier.tooth_brushing']],
  tibetan_terrier: [['tooth_brushing', 7, 7, 'proposed_game_parameters.tibetan_terrier.tooth_brushing']],
  greyhound: [['tooth_brushing', 7, 7, 'proposed_game_parameters.greyhound.tooth_brushing']],
  xoloitzcuintli: [['tooth_brushing', 2, 7, 'proposed_game_parameters.xoloitzcuintli.tooth_brushing']],
  spinone_italiano: [['tooth_brushing', 7, 7, 'proposed_game_parameters.spinone_italiano.tooth_brushing'], ['nail_trim', 1, 7, 'proposed_game_parameters.spinone_italiano.nail_trimming']],
  pointer: [['tooth_brushing', 7, 7, 'proposed_game_parameters.pointer.tooth_brushing']],
  welsh_terrier: [['tooth_brushing', 7, 7, 'proposed_game_parameters.welsh_terrier.tooth_brushing'], ['groomer_visit', 1, 56, 'proposed_game_parameters.welsh_terrier.professional_grooming'], ['bath', 1, 56, 'proposed_game_parameters.welsh_terrier.bathing']],
  norwegian_elkhound: [['tooth_brushing', 7, 7, 'proposed_game_parameters.norwegian_elkhound.tooth_brushing']],
  american_hairless_terrier: [['tooth_brushing', 7, 7, 'proposed_game_parameters.american_hairless_terrier.tooth_brushing'], ['nail_trim', 1, 7, 'proposed_game_parameters.american_hairless_terrier.nail_trimming'], ['bath', 1, 7, 'proposed_game_parameters.american_hairless_terrier.bathing']],
  tibetan_spaniel: [['tooth_brushing', 7, 7, 'proposed_game_parameters.tibetan_spaniel.tooth_brushing'], ['ear_cleaning', 1, 7, 'proposed_game_parameters.tibetan_spaniel.ear_care'], ['nail_trim', 1, 28, 'proposed_game_parameters.tibetan_spaniel.nail_trimming'], ['bath', 1, 28, 'proposed_game_parameters.tibetan_spaniel.bathing']],
  black_russian_terrier: [['ear_cleaning', 1, 7, 'proposed_game_parameters.black_russian_terrier.ear_care'], ['nail_trim', 1, 7, 'proposed_game_parameters.black_russian_terrier.nail_trimming'], ['groomer_visit', 1, 42, 'proposed_game_parameters.black_russian_terrier.professional_grooming']],
  neapolitan_mastiff: [['fold_cleaning', 7, 7, 'proposed_game_parameters.neapolitan_mastiff.face_fold_cleaning'], ['bath', 1, 28, 'proposed_game_parameters.neapolitan_mastiff.bathing']],
  finnish_lapphund: [['tooth_brushing', 7, 7, 'proposed_game_parameters.finnish_lapphund.tooth_brushing'], ['nail_trim', 1, 28, 'proposed_game_parameters.finnish_lapphund.nail_trimming'], ['bath', 1, 28, 'proposed_game_parameters.finnish_lapphund.bathing']],
  norfolk_terrier: [['tooth_brushing', 7, 7, 'proposed_game_parameters.norfolk_terrier.tooth_brushing'], ['ear_cleaning', 1, 7, 'proposed_game_parameters.norfolk_terrier.ear_care'], ['bath', 1, 28, 'proposed_game_parameters.norfolk_terrier.bathing'], ['groomer_visit', 1, 84, 'proposed_game_parameters.norfolk_terrier.professional_grooming']],
  belgian_sheepdog: [['tooth_brushing', 7, 7, 'proposed_game_parameters.belgian_sheepdog.tooth_brushing'], ['ear_cleaning', 1, 28, 'proposed_game_parameters.belgian_sheepdog.ear_care'], ['bath', 1, 28, 'proposed_game_parameters.belgian_sheepdog.bathing']],
  german_pinscher: [['ear_cleaning', 1, 7, 'proposed_game_parameters.german_pinscher.ear_care'], ['nail_trim', 1, 28, 'proposed_game_parameters.german_pinscher.nail_trimming'], ['bath', 1, 42, 'proposed_game_parameters.german_pinscher.bathing']],
  bedlington_terrier: [['tooth_brushing', 7, 7, 'proposed_game_parameters.bedlington_terrier.tooth_brushing'], ['groomer_visit', 1, 42, 'proposed_game_parameters.bedlington_terrier.professional_grooming']],
  kerry_blue_terrier: [['tooth_brushing', 7, 7, 'proposed_game_parameters.kerry_blue_terrier.tooth_brushing'], ['ear_cleaning', 1, 14, 'proposed_game_parameters.kerry_blue_terrier.ear_care'], ['groomer_visit', 1, 42, 'proposed_game_parameters.kerry_blue_terrier.professional_grooming'], ['bath', 1, 28, 'proposed_game_parameters.kerry_blue_terrier.bathing']],
  irish_terrier: [['tooth_brushing', 7, 7, 'proposed_game_parameters.irish_terrier.tooth_brushing'], ['ear_cleaning', 1, 7, 'proposed_game_parameters.irish_terrier.ear_care'], ['groomer_visit', 1, 56, 'proposed_game_parameters.irish_terrier.professional_grooming']],
  welsh_springer_spaniel: [['tooth_brushing', 7, 7, 'proposed_game_parameters.welsh_springer_spaniel.tooth_brushing'], ['nail_trim', 1, 28, 'proposed_game_parameters.welsh_springer_spaniel.nail_trimming'], ['bath', 1, 28, 'proposed_game_parameters.welsh_springer_spaniel.bathing']],
  smooth_fox_terrier: [['tooth_brushing', 7, 7, 'proposed_game_parameters.smooth_fox_terrier.tooth_brushing'], ['ear_cleaning', 1, 7, 'proposed_game_parameters.smooth_fox_terrier.ear_cleaning']],
  saluki: [['tooth_brushing', 7, 7, 'proposed_game_parameters.saluki.tooth_brushing']],
  barbet: [['tooth_brushing', 7, 7, 'proposed_game_parameters.barbet.tooth_brushing']],
  icelandic_sheepdog: [['tooth_brushing', 7, 7, 'proposed_game_parameters.icelandic_sheepdog.tooth_brushing'], ['ear_cleaning', 1, 28, 'proposed_game_parameters.icelandic_sheepdog.ear_care'], ['bath', 1, 28, 'proposed_game_parameters.icelandic_sheepdog.bathing']],
};

/** M5-R14: flat-faced breeds whose source says not to exercise them in the heat → data.json ref. */
export const DOG_NO_WALK_IN_HEAT = {
  french_bulldog: 'french_bulldog.exercise.heat_and_walk_timing',
  bulldog: 'proposed_game_parameters.bulldog.no_exercise_in_heat',
  boston_terrier: 'proposed_game_parameters.boston_terrier.no_exercise_in_heat',
  pug: 'proposed_game_parameters.pug.no_exercise_in_heat',
  brussels_griffon: 'proposed_game_parameters.brussels_griffon.no_exercise_in_heat',
  pekingese: 'proposed_game_parameters.pekingese.no_exercise_in_heat',
  dogue_de_bordeaux: 'proposed_game_parameters.dogue_de_bordeaux.no_exercise_in_heat',
  japanese_chin: 'proposed_game_parameters.japanese_chin.no_exercise_in_heat',
};

/** M5-R14: the summer midday window of the heat warning (config/care_tasks.php heat; no weather data). */
const HEAT_WINDOW = { months_north: [6, 7, 8], months_south: [12, 1, 2], from: '11:00', to: '16:00' };

const CHILD_CARE_TASKS = new Set(['tooth_brushing', 'fold_cleaning', 'ear_cleaning', 'nail_trim']);

const DOG_GAME = {
  border_collie: {
    adult_minutes: ['border_collie.exercise.adult', (e, ref) => parseMoreThan(e.value, ref)],
    senior_minutes: ['proposed_game_parameters.senior_exercise_minutes', (e) => e.value.border_collie],
    senior_from: ['proposed_game_parameters.arrival_age_months', (e) => e.value.senior.border_collie],
    learning: ['border_collie.trainability.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.step_goal_border_collie_adult',
  },
  labrador_retriever: {
    adult_minutes: ['proposed_game_parameters.labrador_retriever.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.labrador_retriever.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.labrador_retriever.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.labrador_retriever.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.labrador_retriever.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.labrador_retriever.exercise_minutes_senior',
  },
  golden_retriever: {
    adult_minutes: ['proposed_game_parameters.golden_retriever.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.golden_retriever.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.golden_retriever.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.golden_retriever.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.golden_retriever.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.golden_retriever.exercise_minutes_senior',
  },
  french_bulldog: {
    adult_minutes: ['proposed_game_parameters.french_bulldog.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.french_bulldog.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.french_bulldog.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.french_bulldog.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.french_bulldog.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.french_bulldog.exercise_minutes_senior',
  },
  german_shepherd: {
    adult_minutes: ['proposed_game_parameters.german_shepherd.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.german_shepherd.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.german_shepherd.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.german_shepherd.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.german_shepherd.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.german_shepherd.exercise_minutes_senior',
  },
  cavalier_king_charles_spaniel: {
    adult_minutes: ['proposed_game_parameters.cavalier_king_charles_spaniel.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.cavalier_king_charles_spaniel.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.cavalier_king_charles_spaniel.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.cavalier_king_charles_spaniel.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.cavalier_king_charles_spaniel.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.cavalier_king_charles_spaniel.exercise_minutes_senior',
  },
  beagle: {
    adult_minutes: ['proposed_game_parameters.beagle.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.beagle.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.beagle.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.beagle.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.beagle.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.beagle.exercise_minutes_senior',
  },
  standard_poodle: {
    adult_minutes: ['proposed_game_parameters.standard_poodle.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.standard_poodle.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.standard_poodle.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.standard_poodle.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.standard_poodle.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.standard_poodle.exercise_minutes_senior',
  },
  dachshund: {
    adult_minutes: ['proposed_game_parameters.dachshund.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.dachshund.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.dachshund.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.dachshund.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.dachshund.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.dachshund.exercise_minutes_senior',
  },
  australian_shepherd: {
    adult_minutes: ['proposed_game_parameters.australian_shepherd.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.australian_shepherd.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.australian_shepherd.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.australian_shepherd.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.australian_shepherd.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.australian_shepherd.exercise_minutes_senior',
  },
  havanese: {
    adult_minutes: ['proposed_game_parameters.havanese.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.havanese.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.havanese.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.havanese.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.havanese.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.havanese.exercise_minutes_senior',
  },
  west_highland_white_terrier: {
    adult_minutes: ['proposed_game_parameters.west_highland_white_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.west_highland_white_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.west_highland_white_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.west_highland_white_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.west_highland_white_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.west_highland_white_terrier.exercise_minutes_senior',
  },
  bernese_mountain_dog: {
    adult_minutes: ['proposed_game_parameters.bernese_mountain_dog.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.bernese_mountain_dog.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.bernese_mountain_dog.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.bernese_mountain_dog.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.bernese_mountain_dog.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.bernese_mountain_dog.exercise_minutes_senior',
  },
  siberian_husky: {
    adult_minutes: ['proposed_game_parameters.siberian_husky.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.siberian_husky.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.siberian_husky.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.siberian_husky.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.siberian_husky.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.siberian_husky.exercise_minutes_senior',
  },
  rottweiler: {
    adult_minutes: ['proposed_game_parameters.rottweiler.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.rottweiler.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.rottweiler.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.rottweiler.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.rottweiler.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.rottweiler.exercise_minutes_senior',
  },
  bulldog: {
    adult_minutes: ['proposed_game_parameters.bulldog.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.bulldog.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.bulldog.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.bulldog.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.bulldog.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.bulldog.exercise_minutes_senior',
  },
  german_shorthaired_pointer: {
    adult_minutes: ['proposed_game_parameters.german_shorthaired_pointer.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.german_shorthaired_pointer.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.german_shorthaired_pointer.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.german_shorthaired_pointer.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.german_shorthaired_pointer.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.german_shorthaired_pointer.exercise_minutes_senior',
  },
  yorkshire_terrier: {
    adult_minutes: ['proposed_game_parameters.yorkshire_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.yorkshire_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.yorkshire_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.yorkshire_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.yorkshire_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.yorkshire_terrier.exercise_minutes_senior',
  },
  cane_corso: {
    adult_minutes: ['proposed_game_parameters.cane_corso.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.cane_corso.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.cane_corso.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.cane_corso.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.cane_corso.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.cane_corso.exercise_minutes_senior',
  },
  pembroke_welsh_corgi: {
    adult_minutes: ['proposed_game_parameters.pembroke_welsh_corgi.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.pembroke_welsh_corgi.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.pembroke_welsh_corgi.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.pembroke_welsh_corgi.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.pembroke_welsh_corgi.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.pembroke_welsh_corgi.exercise_minutes_senior',
  },
  dobermann: {
    adult_minutes: ['proposed_game_parameters.dobermann.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.dobermann.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.dobermann.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.dobermann.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.dobermann.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.dobermann.exercise_minutes_senior',
  },
  boxer: {
    adult_minutes: ['proposed_game_parameters.boxer.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.boxer.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.boxer.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.boxer.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.boxer.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.boxer.exercise_minutes_senior',
  },
  miniature_schnauzer: {
    adult_minutes: ['proposed_game_parameters.miniature_schnauzer.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.miniature_schnauzer.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.miniature_schnauzer.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.miniature_schnauzer.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.miniature_schnauzer.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.miniature_schnauzer.exercise_minutes_senior',
  },
  shih_tzu: {
    adult_minutes: ['proposed_game_parameters.shih_tzu.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.shih_tzu.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.shih_tzu.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.shih_tzu.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.shih_tzu.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.shih_tzu.exercise_minutes_senior',
  },
  mutt: {
    adult_minutes: ['medium_mixed_breed.exercise.adult_game_target'],
    senior_minutes: ['proposed_game_parameters.senior_exercise_minutes', (e) => e.value.medium_mixed_breed],
    senior_from: ['proposed_game_parameters.arrival_age_months', (e) => e.value.senior.medium_mixed_breed],
    learning: ['medium_mixed_breed.trainability.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.step_goal_mixed_adult',
  },
  great_dane: {
    adult_minutes: ['proposed_game_parameters.great_dane.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.great_dane.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.great_dane.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.great_dane.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.great_dane.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.great_dane.exercise_minutes_senior',
  },
  pomeranian: {
    adult_minutes: ['proposed_game_parameters.pomeranian.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.pomeranian.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.pomeranian.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.pomeranian.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.pomeranian.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.pomeranian.exercise_minutes_senior',
  },
  boston_terrier: {
    adult_minutes: ['proposed_game_parameters.boston_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.boston_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.boston_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.boston_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.boston_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.boston_terrier.exercise_minutes_senior',
  },
  miniature_american_shepherd: {
    adult_minutes: ['proposed_game_parameters.miniature_american_shepherd.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.miniature_american_shepherd.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.miniature_american_shepherd.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.miniature_american_shepherd.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.miniature_american_shepherd.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.miniature_american_shepherd.exercise_minutes_senior',
  },
  chihuahua: {
    adult_minutes: ['proposed_game_parameters.chihuahua.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.chihuahua.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.chihuahua.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.chihuahua.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.chihuahua.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.chihuahua.exercise_minutes_senior',
  },
  english_springer_spaniel: {
    adult_minutes: ['proposed_game_parameters.english_springer_spaniel.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.english_springer_spaniel.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.english_springer_spaniel.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.english_springer_spaniel.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.english_springer_spaniel.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.english_springer_spaniel.exercise_minutes_senior',
  },
  shetland_sheepdog: {
    adult_minutes: ['proposed_game_parameters.shetland_sheepdog.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.shetland_sheepdog.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.shetland_sheepdog.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.shetland_sheepdog.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.shetland_sheepdog.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.shetland_sheepdog.exercise_minutes_senior',
  },
  brittany: {
    adult_minutes: ['proposed_game_parameters.brittany.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.brittany.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.brittany.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.brittany.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.brittany.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.brittany.exercise_minutes_senior',
  },
  american_cocker_spaniel: {
    adult_minutes: ['proposed_game_parameters.american_cocker_spaniel.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.american_cocker_spaniel.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.american_cocker_spaniel.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.american_cocker_spaniel.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.american_cocker_spaniel.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.american_cocker_spaniel.exercise_minutes_senior',
  },
  belgian_malinois: {
    adult_minutes: ['proposed_game_parameters.belgian_malinois.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.belgian_malinois.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.belgian_malinois.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.belgian_malinois.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.belgian_malinois.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.belgian_malinois.exercise_minutes_senior',
  },
  basset_hound: {
    adult_minutes: ['proposed_game_parameters.basset_hound.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.basset_hound.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.basset_hound.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.basset_hound.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.basset_hound.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.basset_hound.exercise_minutes_senior',
  },
  hungarian_vizsla: {
    adult_minutes: ['proposed_game_parameters.hungarian_vizsla.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.hungarian_vizsla.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.hungarian_vizsla.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.hungarian_vizsla.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.hungarian_vizsla.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.hungarian_vizsla.exercise_minutes_senior',
  },
  english_cocker_spaniel: {
    adult_minutes: ['proposed_game_parameters.english_cocker_spaniel.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.english_cocker_spaniel.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.english_cocker_spaniel.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.english_cocker_spaniel.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.english_cocker_spaniel.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.english_cocker_spaniel.exercise_minutes_senior',
  },
  maltese: {
    adult_minutes: ['proposed_game_parameters.maltese.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.maltese.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.maltese.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.maltese.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.maltese.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.maltese.exercise_minutes_senior',
  },
  pug: {
    adult_minutes: ['proposed_game_parameters.pug.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.pug.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.pug.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.pug.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.pug.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.pug.exercise_minutes_senior',
  },
  rough_collie: {
    adult_minutes: ['proposed_game_parameters.rough_collie.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.rough_collie.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.rough_collie.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.rough_collie.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.rough_collie.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.rough_collie.exercise_minutes_senior',
  },
  mastiff: {
    adult_minutes: ['proposed_game_parameters.mastiff.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.mastiff.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.mastiff.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.mastiff.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.mastiff.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.mastiff.exercise_minutes_senior',
  },
  shiba_inu: {
    adult_minutes: ['proposed_game_parameters.shiba_inu.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.shiba_inu.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.shiba_inu.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.shiba_inu.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.shiba_inu.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.shiba_inu.exercise_minutes_senior',
  },
  rhodesian_ridgeback: {
    adult_minutes: ['proposed_game_parameters.rhodesian_ridgeback.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.rhodesian_ridgeback.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.rhodesian_ridgeback.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.rhodesian_ridgeback.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.rhodesian_ridgeback.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.rhodesian_ridgeback.exercise_minutes_senior',
  },
  papillon: {
    adult_minutes: ['proposed_game_parameters.papillon.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.papillon.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.papillon.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.papillon.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.papillon.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.papillon.exercise_minutes_senior',
  },
  portuguese_water_dog: {
    adult_minutes: ['proposed_game_parameters.portuguese_water_dog.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.portuguese_water_dog.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.portuguese_water_dog.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.portuguese_water_dog.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.portuguese_water_dog.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.portuguese_water_dog.exercise_minutes_senior',
  },  bichon_frise: {
    adult_minutes: ['proposed_game_parameters.bichon_frise.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.bichon_frise.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.bichon_frise.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.bichon_frise.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.bichon_frise.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.bichon_frise.exercise_minutes_senior',
  },
  newfoundland: {
    adult_minutes: ['proposed_game_parameters.newfoundland.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.newfoundland.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.newfoundland.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.newfoundland.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.newfoundland.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.newfoundland.exercise_minutes_senior',
  },
  dalmatian: {
    adult_minutes: ['proposed_game_parameters.dalmatian.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.dalmatian.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.dalmatian.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.dalmatian.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.dalmatian.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.dalmatian.exercise_minutes_senior',
  },
  australian_cattle_dog: {
    adult_minutes: ['proposed_game_parameters.australian_cattle_dog.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.australian_cattle_dog.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.australian_cattle_dog.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.australian_cattle_dog.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.australian_cattle_dog.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.australian_cattle_dog.exercise_minutes_senior',
  },
  whippet: {
    adult_minutes: ['proposed_game_parameters.whippet.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.whippet.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.whippet.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.whippet.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.whippet.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.whippet.exercise_minutes_senior',
  },
  wirehaired_pointing_griffon: {
    adult_minutes: ['proposed_game_parameters.wirehaired_pointing_griffon.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.wirehaired_pointing_griffon.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.wirehaired_pointing_griffon.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.wirehaired_pointing_griffon.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.wirehaired_pointing_griffon.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.wirehaired_pointing_griffon.exercise_minutes_senior',
  },
  chesapeake_bay_retriever: {
    adult_minutes: ['proposed_game_parameters.chesapeake_bay_retriever.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.chesapeake_bay_retriever.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.chesapeake_bay_retriever.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.chesapeake_bay_retriever.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.chesapeake_bay_retriever.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.chesapeake_bay_retriever.exercise_minutes_senior',
  },
  samoyed: {
    adult_minutes: ['proposed_game_parameters.samoyed.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.samoyed.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.samoyed.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.samoyed.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.samoyed.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.samoyed.exercise_minutes_senior',
  },
  scottish_terrier: {
    adult_minutes: ['proposed_game_parameters.scottish_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.scottish_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.scottish_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.scottish_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.scottish_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.scottish_terrier.exercise_minutes_senior',
  },
  weimaraner: {
    adult_minutes: ['proposed_game_parameters.weimaraner.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.weimaraner.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.weimaraner.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.weimaraner.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.weimaraner.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.weimaraner.exercise_minutes_senior',
  },
  italian_greyhound: {
    adult_minutes: ['proposed_game_parameters.italian_greyhound.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.italian_greyhound.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.italian_greyhound.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.italian_greyhound.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.italian_greyhound.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.italian_greyhound.exercise_minutes_senior',
  },
  giant_schnauzer: {
    adult_minutes: ['proposed_game_parameters.giant_schnauzer.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.giant_schnauzer.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.giant_schnauzer.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.giant_schnauzer.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.giant_schnauzer.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.giant_schnauzer.exercise_minutes_senior',
  },
  bloodhound: {
    adult_minutes: ['proposed_game_parameters.bloodhound.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.bloodhound.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.bloodhound.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.bloodhound.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.bloodhound.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.bloodhound.exercise_minutes_senior',
  },
  akita: {
    adult_minutes: ['proposed_game_parameters.akita.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.akita.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.akita.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.akita.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.akita.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.akita.exercise_minutes_senior',
  },
  cardigan_welsh_corgi: {
    adult_minutes: ['proposed_game_parameters.cardigan_welsh_corgi.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.cardigan_welsh_corgi.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.cardigan_welsh_corgi.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.cardigan_welsh_corgi.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.cardigan_welsh_corgi.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.cardigan_welsh_corgi.exercise_minutes_senior',
  },
  german_wirehaired_pointer: {
    adult_minutes: ['proposed_game_parameters.german_wirehaired_pointer.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.german_wirehaired_pointer.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.german_wirehaired_pointer.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.german_wirehaired_pointer.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.german_wirehaired_pointer.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.german_wirehaired_pointer.exercise_minutes_senior',
  },
  saint_bernard: {
    adult_minutes: ['proposed_game_parameters.saint_bernard.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.saint_bernard.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.saint_bernard.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.saint_bernard.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.saint_bernard.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.saint_bernard.exercise_minutes_senior',
  },
  staffordshire_bull_terrier: {
    adult_minutes: ['proposed_game_parameters.staffordshire_bull_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.staffordshire_bull_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.staffordshire_bull_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.staffordshire_bull_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.staffordshire_bull_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.staffordshire_bull_terrier.exercise_minutes_senior',
  },
  airedale_terrier: {
    adult_minutes: ['proposed_game_parameters.airedale_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.airedale_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.airedale_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.airedale_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.airedale_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.airedale_terrier.exercise_minutes_senior',
  },
  russell_terrier: {
    adult_minutes: ['proposed_game_parameters.russell_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.russell_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.russell_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.russell_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.russell_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.russell_terrier.exercise_minutes_senior',
  },
  bullmastiff: {
    adult_minutes: ['proposed_game_parameters.bullmastiff.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.bullmastiff.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.bullmastiff.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.bullmastiff.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.bullmastiff.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.bullmastiff.exercise_minutes_senior',
  },  chinese_crested: {
    adult_minutes: ['proposed_game_parameters.chinese_crested.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.chinese_crested.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.chinese_crested.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.chinese_crested.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.chinese_crested.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.chinese_crested.exercise_minutes_senior',
  },
  nova_scotia_duck_tolling_retriever: {
    adult_minutes: ['proposed_game_parameters.nova_scotia_duck_tolling_retriever.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.nova_scotia_duck_tolling_retriever.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.nova_scotia_duck_tolling_retriever.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.nova_scotia_duck_tolling_retriever.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.nova_scotia_duck_tolling_retriever.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.nova_scotia_duck_tolling_retriever.exercise_minutes_senior',
  },
  cairn_terrier: {
    adult_minutes: ['proposed_game_parameters.cairn_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.cairn_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.cairn_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.cairn_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.cairn_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.cairn_terrier.exercise_minutes_senior',
  },
  bull_terrier: {
    adult_minutes: ['proposed_game_parameters.bull_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.bull_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.bull_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.bull_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.bull_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.bull_terrier.exercise_minutes_senior',
  },
  miniature_pinscher: {
    adult_minutes: ['proposed_game_parameters.miniature_pinscher.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.miniature_pinscher.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.miniature_pinscher.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.miniature_pinscher.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.miniature_pinscher.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.miniature_pinscher.exercise_minutes_senior',
  },
  pyrenean_mountain_dog: {
    adult_minutes: ['proposed_game_parameters.pyrenean_mountain_dog.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.pyrenean_mountain_dog.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.pyrenean_mountain_dog.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.pyrenean_mountain_dog.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.pyrenean_mountain_dog.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.pyrenean_mountain_dog.exercise_minutes_senior',
  },
  soft_coated_wheaten_terrier: {
    adult_minutes: ['proposed_game_parameters.soft_coated_wheaten_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.soft_coated_wheaten_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.soft_coated_wheaten_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.soft_coated_wheaten_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.soft_coated_wheaten_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.soft_coated_wheaten_terrier.exercise_minutes_senior',
  },
  irish_wolfhound: {
    adult_minutes: ['proposed_game_parameters.irish_wolfhound.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.irish_wolfhound.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.irish_wolfhound.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.irish_wolfhound.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.irish_wolfhound.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.irish_wolfhound.exercise_minutes_senior',
  },
  american_staffordshire_terrier: {
    adult_minutes: ['proposed_game_parameters.american_staffordshire_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.american_staffordshire_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.american_staffordshire_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.american_staffordshire_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.american_staffordshire_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.american_staffordshire_terrier.exercise_minutes_senior',
  },
  lagotto_romagnolo: {
    adult_minutes: ['proposed_game_parameters.lagotto_romagnolo.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.lagotto_romagnolo.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.lagotto_romagnolo.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.lagotto_romagnolo.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.lagotto_romagnolo.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.lagotto_romagnolo.exercise_minutes_senior',
  },
  alaskan_malamute: {
    adult_minutes: ['proposed_game_parameters.alaskan_malamute.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.alaskan_malamute.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.alaskan_malamute.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.alaskan_malamute.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.alaskan_malamute.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.alaskan_malamute.exercise_minutes_senior',
  },
  basenji: {
    adult_minutes: ['proposed_game_parameters.basenji.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.basenji.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.basenji.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.basenji.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.basenji.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.basenji.exercise_minutes_senior',
  },
  rat_terrier: {
    adult_minutes: ['proposed_game_parameters.rat_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.rat_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.rat_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.rat_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.rat_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.rat_terrier.exercise_minutes_senior',
  },
  greater_swiss_mountain_dog: {
    adult_minutes: ['proposed_game_parameters.greater_swiss_mountain_dog.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.greater_swiss_mountain_dog.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.greater_swiss_mountain_dog.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.greater_swiss_mountain_dog.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.greater_swiss_mountain_dog.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.greater_swiss_mountain_dog.exercise_minutes_senior',
  },
  shar_pei: {
    adult_minutes: ['proposed_game_parameters.shar_pei.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.shar_pei.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.shar_pei.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.shar_pei.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.shar_pei.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.shar_pei.exercise_minutes_senior',
  },
  brussels_griffon: {
    adult_minutes: ['proposed_game_parameters.brussels_griffon.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.brussels_griffon.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.brussels_griffon.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.brussels_griffon.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.brussels_griffon.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.brussels_griffon.exercise_minutes_senior',
  },
  irish_setter: {
    adult_minutes: ['proposed_game_parameters.irish_setter.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.irish_setter.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.irish_setter.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.irish_setter.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.irish_setter.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.irish_setter.exercise_minutes_senior',
  },
  anatolian_shepherd_dog: {
    adult_minutes: ['proposed_game_parameters.anatolian_shepherd_dog.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.anatolian_shepherd_dog.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.anatolian_shepherd_dog.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.anatolian_shepherd_dog.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.anatolian_shepherd_dog.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.anatolian_shepherd_dog.exercise_minutes_senior',
  },
  pekingese: {
    adult_minutes: ['proposed_game_parameters.pekingese.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.pekingese.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.pekingese.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.pekingese.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.pekingese.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.pekingese.exercise_minutes_senior',
  },
  chow_chow: {
    adult_minutes: ['proposed_game_parameters.chow_chow.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.chow_chow.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.chow_chow.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.chow_chow.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.chow_chow.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.chow_chow.exercise_minutes_senior',
  },
  old_english_sheepdog: {
    adult_minutes: ['proposed_game_parameters.old_english_sheepdog.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.old_english_sheepdog.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.old_english_sheepdog.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.old_english_sheepdog.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.old_english_sheepdog.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.old_english_sheepdog.exercise_minutes_senior',
  },
  keeshond: {
    adult_minutes: ['proposed_game_parameters.keeshond.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.keeshond.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.keeshond.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.keeshond.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.keeshond.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.keeshond.exercise_minutes_senior',
  },
  standard_schnauzer: {
    adult_minutes: ['proposed_game_parameters.standard_schnauzer.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.standard_schnauzer.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.standard_schnauzer.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.standard_schnauzer.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.standard_schnauzer.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.standard_schnauzer.exercise_minutes_senior',
  },
  coton_de_tulear: {
    adult_minutes: ['proposed_game_parameters.coton_de_tulear.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.coton_de_tulear.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.coton_de_tulear.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.coton_de_tulear.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.coton_de_tulear.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.coton_de_tulear.exercise_minutes_senior',
  },
  english_setter: {
    adult_minutes: ['proposed_game_parameters.english_setter.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.english_setter.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.english_setter.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.english_setter.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.english_setter.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.english_setter.exercise_minutes_senior',
  },
  lhasa_apso: {
    adult_minutes: ['proposed_game_parameters.lhasa_apso.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.lhasa_apso.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.lhasa_apso.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.lhasa_apso.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.lhasa_apso.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.lhasa_apso.exercise_minutes_senior',
  },
  dogue_de_bordeaux: {
    adult_minutes: ['proposed_game_parameters.dogue_de_bordeaux.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.dogue_de_bordeaux.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.dogue_de_bordeaux.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.dogue_de_bordeaux.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.dogue_de_bordeaux.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.dogue_de_bordeaux.exercise_minutes_senior',
  },
  flat_coated_retriever: {
    adult_minutes: ['proposed_game_parameters.flat_coated_retriever.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.flat_coated_retriever.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.flat_coated_retriever.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.flat_coated_retriever.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.flat_coated_retriever.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.flat_coated_retriever.exercise_minutes_senior',
  },
  border_terrier: {
    adult_minutes: ['proposed_game_parameters.border_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.border_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.border_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.border_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.border_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.border_terrier.exercise_minutes_senior',
  },
  leonberger: {
    adult_minutes: ['proposed_game_parameters.leonberger.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.leonberger.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.leonberger.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.leonberger.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.leonberger.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.leonberger.exercise_minutes_senior',
  },
  beauceron: {
    adult_minutes: ['proposed_game_parameters.beauceron.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.beauceron.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.beauceron.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.beauceron.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.beauceron.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.beauceron.exercise_minutes_senior',
  },
  bouvier_des_flandres: {
    adult_minutes: ['proposed_game_parameters.bouvier_des_flandres.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.bouvier_des_flandres.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.bouvier_des_flandres.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.bouvier_des_flandres.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.bouvier_des_flandres.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.bouvier_des_flandres.exercise_minutes_senior',
  },
  borzoi: {
    adult_minutes: ['proposed_game_parameters.borzoi.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.borzoi.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.borzoi.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.borzoi.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.borzoi.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.borzoi.exercise_minutes_senior',
  },
  japanese_chin: {
    adult_minutes: ['proposed_game_parameters.japanese_chin.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.japanese_chin.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.japanese_chin.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.japanese_chin.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.japanese_chin.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.japanese_chin.exercise_minutes_senior',
  },  norwich_terrier: {
    adult_minutes: ['proposed_game_parameters.norwich_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.norwich_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.norwich_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.norwich_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.norwich_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.norwich_terrier.exercise_minutes_senior',
  },
  miniature_bull_terrier: {
    adult_minutes: ['proposed_game_parameters.miniature_bull_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.miniature_bull_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.miniature_bull_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.miniature_bull_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.miniature_bull_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.miniature_bull_terrier.exercise_minutes_senior',
  },
  schipperke: {
    adult_minutes: ['proposed_game_parameters.schipperke.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.schipperke.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.schipperke.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.schipperke.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.schipperke.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.schipperke.exercise_minutes_senior',
  },
  belgian_tervuren: {
    adult_minutes: ['proposed_game_parameters.belgian_tervuren.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.belgian_tervuren.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.belgian_tervuren.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.belgian_tervuren.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.belgian_tervuren.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.belgian_tervuren.exercise_minutes_senior',
  },
  toy_fox_terrier: {
    adult_minutes: ['proposed_game_parameters.toy_fox_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.toy_fox_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.toy_fox_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.toy_fox_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.toy_fox_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.toy_fox_terrier.exercise_minutes_senior',
  },
  gordon_setter: {
    adult_minutes: ['proposed_game_parameters.gordon_setter.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.gordon_setter.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.gordon_setter.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.gordon_setter.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.gordon_setter.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.gordon_setter.exercise_minutes_senior',
  },
  afghan_hound: {
    adult_minutes: ['proposed_game_parameters.afghan_hound.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.afghan_hound.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.afghan_hound.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.afghan_hound.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.afghan_hound.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.afghan_hound.exercise_minutes_senior',
  },
  australian_silky_terrier: {
    adult_minutes: ['proposed_game_parameters.australian_silky_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.australian_silky_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.australian_silky_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.australian_silky_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.australian_silky_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.australian_silky_terrier.exercise_minutes_senior',
  },
  parson_russell_terrier: {
    adult_minutes: ['proposed_game_parameters.parson_russell_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.parson_russell_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.parson_russell_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.parson_russell_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.parson_russell_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.parson_russell_terrier.exercise_minutes_senior',
  },
  wire_fox_terrier: {
    adult_minutes: ['proposed_game_parameters.wire_fox_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.wire_fox_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.wire_fox_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.wire_fox_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.wire_fox_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.wire_fox_terrier.exercise_minutes_senior',
  },
  manchester_terrier: {
    adult_minutes: ['proposed_game_parameters.manchester_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.manchester_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.manchester_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.manchester_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.manchester_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.manchester_terrier.exercise_minutes_senior',
  },
  tibetan_terrier: {
    adult_minutes: ['proposed_game_parameters.tibetan_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.tibetan_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.tibetan_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.tibetan_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.tibetan_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.tibetan_terrier.exercise_minutes_senior',
  },
  greyhound: {
    adult_minutes: ['proposed_game_parameters.greyhound.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.greyhound.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.greyhound.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.greyhound.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.greyhound.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.greyhound.exercise_minutes_senior',
  },
  xoloitzcuintli: {
    adult_minutes: ['proposed_game_parameters.xoloitzcuintli.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.xoloitzcuintli.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.xoloitzcuintli.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.xoloitzcuintli.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.xoloitzcuintli.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.xoloitzcuintli.exercise_minutes_senior',
  },
  spinone_italiano: {
    adult_minutes: ['proposed_game_parameters.spinone_italiano.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.spinone_italiano.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.spinone_italiano.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.spinone_italiano.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.spinone_italiano.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.spinone_italiano.exercise_minutes_senior',
  },
  pointer: {
    adult_minutes: ['proposed_game_parameters.pointer.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.pointer.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.pointer.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.pointer.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.pointer.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.pointer.exercise_minutes_senior',
  },
  mudi: {
    adult_minutes: ['proposed_game_parameters.mudi.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.mudi.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.mudi.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.mudi.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.mudi.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.mudi.exercise_minutes_senior',
  },
  welsh_terrier: {
    adult_minutes: ['proposed_game_parameters.welsh_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.welsh_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.welsh_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.welsh_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.welsh_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.welsh_terrier.exercise_minutes_senior',
  },
  norwegian_elkhound: {
    adult_minutes: ['proposed_game_parameters.norwegian_elkhound.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.norwegian_elkhound.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.norwegian_elkhound.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.norwegian_elkhound.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.norwegian_elkhound.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.norwegian_elkhound.exercise_minutes_senior',
  },
  american_hairless_terrier: {
    adult_minutes: ['proposed_game_parameters.american_hairless_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.american_hairless_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.american_hairless_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.american_hairless_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.american_hairless_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.american_hairless_terrier.exercise_minutes_senior',
  },
  tibetan_spaniel: {
    adult_minutes: ['proposed_game_parameters.tibetan_spaniel.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.tibetan_spaniel.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.tibetan_spaniel.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.tibetan_spaniel.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.tibetan_spaniel.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.tibetan_spaniel.exercise_minutes_senior',
  },
  black_russian_terrier: {
    adult_minutes: ['proposed_game_parameters.black_russian_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.black_russian_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.black_russian_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.black_russian_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.black_russian_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.black_russian_terrier.exercise_minutes_senior',
  },
  neapolitan_mastiff: {
    adult_minutes: ['proposed_game_parameters.neapolitan_mastiff.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.neapolitan_mastiff.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.neapolitan_mastiff.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.neapolitan_mastiff.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.neapolitan_mastiff.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.neapolitan_mastiff.exercise_minutes_senior',
  },
  finnish_lapphund: {
    adult_minutes: ['proposed_game_parameters.finnish_lapphund.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.finnish_lapphund.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.finnish_lapphund.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.finnish_lapphund.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.finnish_lapphund.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.finnish_lapphund.exercise_minutes_senior',
  },
  norfolk_terrier: {
    adult_minutes: ['proposed_game_parameters.norfolk_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.norfolk_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.norfolk_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.norfolk_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.norfolk_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.norfolk_terrier.exercise_minutes_senior',
  },
  belgian_sheepdog: {
    adult_minutes: ['proposed_game_parameters.belgian_sheepdog.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.belgian_sheepdog.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.belgian_sheepdog.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.belgian_sheepdog.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.belgian_sheepdog.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.belgian_sheepdog.exercise_minutes_senior',
  },
  bracco_italiano: {
    adult_minutes: ['proposed_game_parameters.bracco_italiano.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.bracco_italiano.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.bracco_italiano.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.bracco_italiano.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.bracco_italiano.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.bracco_italiano.exercise_minutes_senior',
  },
  german_pinscher: {
    adult_minutes: ['proposed_game_parameters.german_pinscher.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.german_pinscher.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.german_pinscher.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.german_pinscher.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.german_pinscher.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.german_pinscher.exercise_minutes_senior',
  },
  bedlington_terrier: {
    adult_minutes: ['proposed_game_parameters.bedlington_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.bedlington_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.bedlington_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.bedlington_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.bedlington_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.bedlington_terrier.exercise_minutes_senior',
  },
  kerry_blue_terrier: {
    adult_minutes: ['proposed_game_parameters.kerry_blue_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.kerry_blue_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.kerry_blue_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.kerry_blue_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.kerry_blue_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.kerry_blue_terrier.exercise_minutes_senior',
  },  irish_terrier: {
    adult_minutes: ['proposed_game_parameters.irish_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.irish_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.irish_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.irish_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.irish_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.irish_terrier.exercise_minutes_senior',
  },
  bluetick_coonhound: {
    adult_minutes: ['proposed_game_parameters.bluetick_coonhound.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.bluetick_coonhound.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.bluetick_coonhound.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.bluetick_coonhound.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.bluetick_coonhound.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.bluetick_coonhound.exercise_minutes_senior',
  },
  welsh_springer_spaniel: {
    adult_minutes: ['proposed_game_parameters.welsh_springer_spaniel.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.welsh_springer_spaniel.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.welsh_springer_spaniel.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.welsh_springer_spaniel.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.welsh_springer_spaniel.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.welsh_springer_spaniel.exercise_minutes_senior',
  },
  smooth_fox_terrier: {
    adult_minutes: ['proposed_game_parameters.smooth_fox_terrier.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.smooth_fox_terrier.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.smooth_fox_terrier.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.smooth_fox_terrier.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.smooth_fox_terrier.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.smooth_fox_terrier.exercise_minutes_senior',
  },
  bearded_collie: {
    adult_minutes: ['proposed_game_parameters.bearded_collie.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.bearded_collie.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.bearded_collie.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.bearded_collie.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.bearded_collie.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.bearded_collie.exercise_minutes_senior',
  },
  saluki: {
    adult_minutes: ['proposed_game_parameters.saluki.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.saluki.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.saluki.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.saluki.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.saluki.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.saluki.exercise_minutes_senior',
  },
  barbet: {
    adult_minutes: ['proposed_game_parameters.barbet.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.barbet.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.barbet.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.barbet.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.barbet.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.barbet.exercise_minutes_senior',
  },
  icelandic_sheepdog: {
    adult_minutes: ['proposed_game_parameters.icelandic_sheepdog.exercise_minutes_adult'],
    senior_minutes: ['proposed_game_parameters.icelandic_sheepdog.exercise_minutes_senior'],
    senior_from: ['proposed_game_parameters.icelandic_sheepdog.stage_boundaries_months', (e) => e.value.senior],
    learning: ['proposed_game_parameters.icelandic_sheepdog.learning_multiplier'],
    step_goal_check: 'proposed_game_parameters.icelandic_sheepdog.step_goal_adult',
    senior_steps_check: 'proposed_game_parameters.icelandic_sheepdog.exercise_minutes_senior',
  },




};

function dogBreedFacts(R, id) {
  const spec = DOG_FACTS[id];
  if (!spec) throw new Error(`no DOG_FACTS for ${id}`);
  const p = (rel) => (rel.startsWith('@') ? rel.slice(1) : `${id}.${rel}`);
  const facts = [];

  facts.push(R.fact(p('size_class'), { group: 'size', field: 'size', kind: 'category' }, (v) => code(v)));
  for (const rel of spec.height) facts.push(R.fact(p(rel), { group: 'size', field: 'height', kind: 'quantity', unit: 'cm' }, sexValue));
  for (const [rel, q] of spec.weight) {
    facts.push(R.fact(p(rel), { group: 'size', field: 'weight', kind: 'quantity', unit: 'kg', ...(q ? { qualifier: q } : {}) }, (v, ref) => (typeof v.male === 'number' ? { male: [v.male, v.male], female: [v.female, v.female] } : sexValue(v, ref))));
  }
  facts.push(R.fact(p('growth.adult_weight_reached'), { group: 'stages', field: 'growth_end', kind: 'quantity', unit: 'months', qualifier: 'about', note: 'size_class_guidance' }, parseRange));
  for (const [rel, q] of spec.lifespan) {
    facts.push(R.fact(p(rel), { group: 'lifespan', field: 'lifespan', kind: 'quantity', unit: 'years', qualifier: q }, (v, ref) => (q === 'more_than' ? parseMoreThan(v, ref) : q === 'less_than' ? parseLessThan(v, ref) : q === 'span' ? parseRange(v, ref) : Number(v))));
  }
  for (const [rel, q] of spec.exercise) {
    facts.push(R.fact(p(rel), { group: 'exercise', field: 'exercise', kind: 'quantity', unit: 'min_per_day', qualifier: q }, (v, ref) => (q === 'more_than' ? parseMoreThan(v, ref) : q === 'up_to' ? parseUpTo(v, ref) : Number(v))));
  }
  for (const rel of spec.coat) {
    facts.push(R.fact(p(rel), { group: 'grooming', field: 'coat', kind: 'category' }, (v) => (Array.isArray(v) ? v : [v]).map(code)));
  }
  for (const [rel, field] of spec.grooming) facts.push(R.fact(p(rel), { group: 'grooming', field, kind: 'category' }, code));
  for (const rel of spec.shedding) facts.push(R.fact(p(rel), { group: 'grooming', field: 'shedding', kind: 'category' }, code));
  // Professional grooming (groomer listings spec §3, 2026-12-13): only breeds whose sources name a groomer,
  // clipping or stripping carry <breed>.professional_grooming; the website shows it in its "Coat care" section.
  if (Object.hasOwn(R.data[id] ?? {}, 'professional_grooming')) {
    facts.push(R.fact(p('professional_grooming'), { group: 'grooming', field: 'professional_grooming', kind: 'statement' }, professionalGrooming));
  }
  if (spec.food_motivation) facts.push(R.fact(p(spec.food_motivation), { group: 'feeding', field: 'food_motivated', kind: 'statement' }, () => true));
  // A breed Coren did not rank opts out explicitly (`coren_rank: false` — Havanese, M5-R10-10, S35):
  // no rank fact, never a 0 or a guess. Every other breed still fails loudly on a missing rank.
  if (spec.coren_rank !== false) {
    facts.push(R.fact(p('trainability.coren_rank'), { group: 'training', field: 'coren_rank', kind: 'statement' }, Number));
  } else if (R.entry(p('trainability.coren_rank'))?.value != null) {
    throw new Error(`${id}: coren_rank: false in DOG_FACTS but data.json has a rank — remove the opt-out`);
  }
  // A breed without an FCI standard opts out explicitly (`fci_standard: false` — Rat Terrier, M5-R10-85, an AKC-only breed):
  // no fci_standard fact, never a guessed number. Every other breed still fails loudly on an unreadable identity.
  if (spec.fci_standard === false) {
    if (/FCI No\. \d/.test(String(R.entry(p('identity'))?.value ?? ''))) throw new Error(`${id}: fci_standard: false in DOG_FACTS but data.json has an FCI number — remove the opt-out`);
  } else {
    facts.push(
      R.fact(p('identity'), { group: 'training', field: 'fci_standard', kind: 'statement' }, (v, ref) => {
        const s = String(v);
        const num = (re) => {
          const m = re.exec(s);
          if (!m) throw new Error(`cannot read ${re} from ${ref}`);
          return Number(m[1]);
        };
        const origin = Object.entries(FCI_ORIGINS).find(([name]) => s.endsWith(`, ${name}`))?.[1];
        if (!origin) throw new Error(`unknown origin in ${ref} (add it to FCI_ORIGINS)`);
        // FCI group 4 (Dachshunds, M5-R10-08) has no numbered section → section null.
        const section = /Section \d/.test(s) ? num(/Section (\d+)/) : null;
        return { number: num(/FCI No\. (\d+)/), group: num(/Group (\d+)/), section, origin };
      }),
    );
  }
  const health = spec.health.map(([key, rel]) => {
    const f = R.fact(p(rel), { key }, () => null);
    delete f.value;
    return f;
  });
  return { facts, health };
}

/** Species-wide dog facts (shown on every dog page in their group). */
function dogGeneralFacts(R) {
  const meals = [
    ['8_12_weeks', 'puppy_8_12_weeks', 'exact'],
    ['3_6_months', 'puppy_3_6_months', 'exact'],
    ['6_12_months', 'puppy_6_12_months', 'exact'],
    ['adult', 'adult', 'at_least'],
    ['senior', 'senior', 'smaller_meals'],
  ].map(([key, context, qualifier]) =>
    R.fact(`general_by_size.feeding_meals_per_day.${key}`, { group: 'feeding', field: 'meals', kind: 'quantity', unit: 'meals_per_day', qualifier, context }, (v, ref) => (typeof v === 'number' ? v : parseRange(v, ref))),
  );
  const stages = [
    R.fact('general_by_size.life_stages.puppy', { group: 'stages', field: 'stage', kind: 'quantity', unit: 'months', qualifier: 'until_about', context: 'puppy' }, parseRange),
    R.fact('general_by_size.life_stages.young_adult', { group: 'stages', field: 'stage', kind: 'quantity', unit: 'years', qualifier: 'until', context: 'young_adult' }, (v, ref) => {
      const m = /(\d+)\s*[–-]\s*(\d+)\s*years/.exec(String(v));
      if (!m) throw new Error(`cannot read the young-adult end from ${ref}`);
      return [Number(m[1]), Number(m[2])];
    }),
    R.fact('general_by_size.life_stages.senior', { group: 'stages', field: 'stage', kind: 'quantity', unit: 'share_of_lifespan', qualifier: 'last', context: 'senior' }, (v, ref) => {
      const m = /last (\d+)%/.exec(String(v));
      if (!m) throw new Error(`cannot read the senior share from ${ref}`);
      return Number(m[1]) / 100;
    }),
  ];
  return [...meals, ...stages];
}

/** Meal steps of the game from the arrival month on: [{from_months|null, meals}]. */
function mealSteps(table, arrival) {
  const sorted = [...table].sort((a, b) => a.from - b.from);
  let active = sorted.filter((t) => t.from <= arrival).at(-1);
  if (!active) throw new Error(`no meal rule at arrival month ${arrival}`);
  const out = [{ from_months: null, meals: active.meals }];
  for (const t of sorted) if (t.from > arrival && t.meals !== out.at(-1).meals) out.push({ from_months: t.from, meals: t.meals });
  return out;
}

function dogGame(R) {
  const conv = String(R.entry('meta.conventions.game_time'));
  if (!/^1 real week = 1 month of dog age/.test(conv)) throw new Error('dog data.json: game_time convention changed');
  const spm = R.game('general_by_size.exercise.steps_conversion');
  if (!Number.isInteger(spm.value)) throw new Error('steps_conversion is not an integer');
  const walk = R.game('proposed_game_parameters.walk_minutes_puppy');
  const perMonth = [...new Set(Object.entries(walk.value).map(([m, min]) => min / Number(m)))];
  if (perMonth.length !== 1 || !Number.isInteger(perMonth[0])) throw new Error('walk_minutes_puppy is not "N minutes × age in months"');
  const feed = R.game('proposed_game_parameters.feed_windows');
  const arrival = R.game('proposed_game_parameters.arrival_age_months');
  const fv = feed.value;
  const general = {
    steps_per_exercise_minute: { value: spm.value, ...spm.meta },
    puppy_exercise_minutes_per_age_month: { value: perMonth[0], ...walk.meta },
    meals: { value: { puppy: [{ from: 0, meals: fv['2_3_months'] }, { from: 3, meals: fv['3_6_months'] }, { from: 6, meals: fv['6_plus_months'] }], young: fv['6_plus_months'], adult: fv['6_plus_months'], senior: fv.senior }, ...feed.meta },
    arrival: { value: { puppy: arrival.value.puppy, young: arrival.value.young, adult: arrival.value.adult }, ...arrival.meta },
  };
  for (const v of [general.meals.value.puppy.map((x) => x.meals), general.meals.value.young, general.meals.value.senior].flat()) {
    if (!Number.isInteger(v)) throw new Error('feed_windows: meal count missing');
  }

  const forBreed = (id) => {
    const g = DOG_GAME[id];
    const read = ([ref, fn]) => {
      const r = R.game(ref, fn);
      if (typeof r.value !== 'number' || !Number.isFinite(r.value)) throw new Error(`game value ${ref} for ${id} is not a number`);
      return r;
    };
    const adult = read(g.adult_minutes);
    const senior = read(g.senior_minutes);
    const seniorFrom = read(g.senior_from);
    const learning = read(g.learning);
    const adultSteps = adult.value * spm.value;
    const seniorSteps = senior.value * spm.value;
    const goal = R.entry(g.step_goal_check).value;
    if (goal !== adultSteps) throw new Error(`${g.step_goal_check} = ${goal}, but ${adult.value} min × ${spm.value} = ${adultSteps}`);
    if (g.senior_steps_check && R.entry(g.senior_steps_check).steps !== seniorSteps) throw new Error(`${g.senior_steps_check}.steps ≠ ${seniorSteps}`);
    const stepsPerMonth = perMonth[0] * spm.value;
    const capMonth = Math.ceil(adult.value / perMonth[0]);
    const a = general.arrival.value;
    const youngSteps = Math.min(a.young * stepsPerMonth, adultSteps);
    const values = [general.steps_per_exercise_minute, general.puppy_exercise_minutes_per_age_month, general.meals, general.arrival].map(({ value, ...m }) => m);
    values.push(adult.meta, senior.meta, seniorFrom.meta, learning.meta);
    // M5-R13 (David 2026-10-12, "kot pri mački"): every dog breed whose data.json has a grooming
    // game value brushes N× per program week; the export test checks it against the seeder and
    // the app list (the mutt / Border Collie have no grooming statement → no rule).
    const extraRules = [];
    if (R.entry('proposed_game_parameters')[id]?.grooming !== undefined) {
      const groom = read([`proposed_game_parameters.${id}.grooming`]);
      values.push(groom.meta);
      extraRules.push({ key: 'grooming_rule', params: { per_week: groom.value } });
    }
    // M5-R14 / R15 / R18 / R19 / R20: the sourced care tasks (child mini-game / parent reminder).
    for (const [task, times, periodDays, ref] of DOG_CARE_TASKS[id] ?? []) {
      values.push(R.game(ref).meta);
      extraRules.push({ key: 'care_task', params: { task, actor: CHILD_CARE_TASKS.has(task) ? 'child' : 'parent', times, period_days: periodDays } });
    }
    if (DOG_NO_WALK_IN_HEAT[id]) {
      values.push(R.game(DOG_NO_WALK_IN_HEAT[id]).meta);
      extraRules.push({ key: 'no_walk_in_heat', params: { ...HEAT_WINDOW } });
    }
    return {
      stages: [
        { stage: 'puppy', starts: { arrival_months: a.puppy }, meals: mealSteps(general.meals.value.puppy, a.puppy), activity: { kind: 'steps_growing', per_month: stepsPerMonth, first: Math.min(a.puppy * stepsPerMonth, adultSteps), cap: adultSteps, cap_month: capMonth } },
        { stage: 'young', starts: { month: a.young }, meals: [{ from_months: null, meals: general.meals.value.young }], activity: youngSteps === adultSteps ? { kind: 'steps', value: adultSteps } : { kind: 'steps_range', from: youngSteps, to: adultSteps } },
        { stage: 'adult', starts: { month: a.adult }, meals: [{ from_months: null, meals: general.meals.value.adult }], activity: { kind: 'steps', value: adultSteps } },
        { stage: 'senior', starts: { month: seniorFrom.value }, meals: [{ from_months: null, meals: general.meals.value.senior }], activity: { kind: 'steps', value: seniorSteps } },
      ],
      adult_activity: { kind: 'steps', value: adultSteps },
      rules: [
        { key: 'steps_rule', params: { minutes: adult.value, steps: adultSteps, per_minute: spm.value } },
        { key: 'learning', params: { multiplier: learning.value } },
        { key: 'senior_share', params: { months: seniorFrom.value } },
        { key: 'walk_sensor', params: {} },
        ...extraRules,
      ],
      values,
      basis_source_ids: [...new Set(values.flatMap((v) => v.basis_source_ids))].sort(bySourceId),
    };
  };
  return { forBreed };
}

function dogFacets(facts) {
  const first = (field) => facts.find((f) => f.field === field);
  const facets = {};
  const size = first('size');
  if (size) facets.size = size.value;
  const ex = first('exercise');
  // "up to N" (≤ N) falls into the bucket below N: up to 1 hour → under_1h ("Up to 1 hour").
  const atOrAbove = (n) => (ex.qualifier === 'up_to' ? ex.value > n : ex.value >= n);
  if (ex) facets.exercise = atOrAbove(120) ? 'over_2h' : atOrAbove(60) ? 'h1_2' : 'under_1h';
  const gr = first('grooming_frequency');
  if (gr) facets.grooming = { once_a_week: 'weekly', more_than_once_a_week: 'several_weekly', daily: 'daily', every_day: 'daily' }[gr.value] ?? 'other';
  return facets;
}

// ─── cats ────────────────────────────────────────────────────────────────────

function catGeneralFacts(R) {
  const meals = [
    ['kitten_6_12_weeks', 'kitten_6_12_weeks'],
    ['kitten_3_6_months', 'kitten_3_6_months'],
    ['kitten_6_12_months', 'kitten_6_12_months'],
    ['adult', 'adult'],
    ['senior', 'senior'],
  ].map(([key, context]) => R.fact(`general.meals_per_day.${key}`, { group: 'feeding', field: 'meals', kind: 'quantity', unit: 'meals_per_day', qualifier: 'exact', context }, Number));
  const stage = (key, context, unit, qualifier, fn) => R.fact(`general.life_stages.${key}`, { group: 'stages', field: 'stage', kind: 'quantity', unit, qualifier, context }, fn);
  return [
    R.fact('general.play.sessions', { group: 'play', field: 'play_sessions', kind: 'statement' }, (v, ref) => {
      const m = /(\d+)\s*[–-]\s*(\d+)\s*×\s*(\d+)\s*[–-]\s*(\d+)\s*min/.exec(String(v));
      if (!m) throw new Error(`cannot read play sessions from ${ref}`);
      return { sessions: [Number(m[1]), Number(m[2])], minutes: [Number(m[3]), Number(m[4])] };
    }),
    R.fact('general.play.kittens_more', { group: 'play', field: 'kittens_play_more', kind: 'statement' }, () => true),
    R.fact('general.litter.scoop_frequency', { group: 'litter', field: 'litter_scoop', kind: 'quantity', unit: 'times_per_day' }, parseRange),
    R.fact('general.litter.full_change', { group: 'litter', field: 'litter_full_change', kind: 'quantity', unit: 'days', qualifier: 'every' }, Number),
    R.fact('general.litter.adult_pee', { group: 'litter', field: 'litter_pee', kind: 'quantity', unit: 'times_per_day', context: 'adult' }, parseRange),
    R.fact('general.litter.adult_poo', { group: 'litter', field: 'litter_poo', kind: 'quantity', unit: 'times_per_day', context: 'adult' }, parseRange),
    R.fact('general.scratching.natural', { group: 'scratching', field: 'scratching_natural', kind: 'statement' }, () => true),
    R.fact('general.water.fresh_daily', { group: 'water', field: 'water_fresh', kind: 'statement' }, () => true),
    R.fact('general.water.need', { group: 'water', field: 'water_need', kind: 'quantity', unit: 'ml_per_kg_day' }, parseRange),
    ...meals,
    stage('kitten', 'kitten', 'months', 'until', (v, ref) => {
      const m = /(\d+)\s*months/.exec(String(v));
      if (!m) throw new Error(`cannot read ${ref}`);
      return Number(m[1]);
    }),
    stage('young_adult', 'young_adult', 'years', 'span', parseRange),
    stage('mature_adult', 'mature_adult', 'years', 'span', parseRange),
    stage('senior', 'senior', 'years', 'from', (v, ref) => {
      const m = /^(\d+)\s*years/.exec(String(v));
      if (!m) throw new Error(`cannot read ${ref}`);
      return Number(m[1]);
    }),
    R.fact('general.sleep.adult', { group: 'stages', field: 'sleep', kind: 'quantity', unit: 'hours_per_day', context: 'adult' }, parseRange),
  ];
}

function catBreedFacts(R, id) {
  if (id === 'british_shorthair') return britishShorthairFacts(R);
  if (id === 'ragdoll') return ragdollFacts(R);
  if (id === 'siberian_cat') return siberianCatFacts(R);
  if (id === 'norwegian_forest_cat') return norwegianForestCatFacts(R);
  if (id === 'bengal') return bengalFacts(R);
  if (id !== 'maine_coon') throw new Error(`no cat fact spec for ${id}`);
  const male = R.fact('maine_coon.adult_weight.tica_male', {}, parseRange);
  const female = R.fact('maine_coon.adult_weight.tica_female', {}, parseRange);
  if (male.source_ids.join() !== female.source_ids.join()) throw new Error('Maine Coon weights cite different sources');
  return {
    facts: [
      { group: 'size', field: 'weight', kind: 'quantity', unit: 'kg', value: { male: male.value, female: female.value }, source_ids: male.source_ids, ref: `${male.ref} + ${female.ref}`, confidence: male.confidence },
      R.fact('maine_coon.growth_end', { group: 'stages', field: 'growth_end', kind: 'quantity', unit: 'months', qualifier: 'about' }, parseRange),
      R.fact('maine_coon.lifespan.expectancy_at_birth', { group: 'lifespan', field: 'lifespan', kind: 'quantity', unit: 'years', qualifier: 'expectancy' }, Number),
      R.fact('maine_coon.grooming.range', { group: 'grooming', field: 'grooming_sources_differ', kind: 'statement' }, () => ({ from: 'daily', to: 'weekly' })),
    ],
    health: [],
  };
}

/** M5-R10-14: CFA weight (C27), growth 3–5 years (C27 / C28), C14 "British" life expectancy, VCA grooming (C28). */
function britishShorthairFacts(R) {
  const male = R.fact('british_shorthair.adult_weight.cfa_male', {}, parseRange);
  const female = R.fact('british_shorthair.adult_weight.cfa_female', {}, parseRange);
  if (male.source_ids.join() !== female.source_ids.join()) throw new Error('British Shorthair weights cite different sources');
  return {
    facts: [
      { group: 'size', field: 'weight', kind: 'quantity', unit: 'kg', value: { male: male.value, female: female.value }, source_ids: male.source_ids, ref: `${male.ref} + ${female.ref}`, confidence: male.confidence },
      R.fact('british_shorthair.growth_end', { group: 'stages', field: 'growth_end', kind: 'quantity', unit: 'months', qualifier: 'about' }, parseRange),
      R.fact('british_shorthair.lifespan.expectancy_at_birth', { group: 'lifespan', field: 'lifespan', kind: 'quantity', unit: 'years', qualifier: 'expectancy' }, Number),
      R.fact('british_shorthair.grooming.range', { group: 'grooming', field: 'grooming_frequency', kind: 'category' }, code),
    ],
    health: [],
  };
}

/** M5-R10-15: CFA weight (C30), full size at about 4 years (C30), C14 Ragdoll life expectancy, PetMD combing (C32), health keys only (C31 / C32 — no percentages). */
function ragdollFacts(R) {
  const male = R.fact('ragdoll.adult_weight.cfa_male', {}, parseRange);
  const female = R.fact('ragdoll.adult_weight.cfa_female', {}, parseRange);
  if (male.source_ids.join() !== female.source_ids.join()) throw new Error('Ragdoll weights cite different sources');
  const health = [
    ['heart_hcm', 'ragdoll.health.hcm'],
    ['dental_weight_nail_care', 'ragdoll.health.common_care'],
  ].map(([key, ref]) => {
    const f = R.fact(ref, { key }, () => null);
    delete f.value;
    return f;
  });
  return {
    facts: [
      { group: 'size', field: 'weight', kind: 'quantity', unit: 'kg', value: { male: male.value, female: female.value }, source_ids: male.source_ids, ref: `${male.ref} + ${female.ref}`, confidence: male.confidence },
      R.fact('ragdoll.growth_end', { group: 'stages', field: 'growth_end', kind: 'quantity', unit: 'months', qualifier: 'about' }, Number),
      R.fact('ragdoll.lifespan.expectancy_at_birth', { group: 'lifespan', field: 'lifespan', kind: 'quantity', unit: 'years', qualifier: 'expectancy' }, Number),
      R.fact('ragdoll.grooming.range', { group: 'grooming', field: 'grooming_frequency', kind: 'category' }, code),
    ],
    health,
  };
}

/** M5-R10-16: GCCF weight, growth 4–5 years and lifespan range (C34), PetMD combing (C35), health keys only (C34 / C35 — no percentages). */
function siberianCatFacts(R) {
  const male = R.fact('siberian_cat.adult_weight.gccf_male', {}, parseRange);
  const female = R.fact('siberian_cat.adult_weight.gccf_female', {}, parseRange);
  if (male.source_ids.join() !== female.source_ids.join()) throw new Error('Siberian weights cite different sources');
  const health = [
    ['heart_hcm', 'siberian_cat.health.hcm'],
    ['dental_weight_care', 'siberian_cat.health.common_care'],
  ].map(([key, ref]) => {
    const f = R.fact(ref, { key }, () => null);
    delete f.value;
    return f;
  });
  return {
    facts: [
      { group: 'size', field: 'weight', kind: 'quantity', unit: 'kg', value: { male: male.value, female: female.value }, source_ids: male.source_ids, ref: `${male.ref} + ${female.ref}`, confidence: male.confidence },
      R.fact('siberian_cat.growth_end', { group: 'stages', field: 'growth_end', kind: 'quantity', unit: 'months', qualifier: 'about' }, parseRange),
      R.fact('siberian_cat.lifespan.gccf_range', { group: 'lifespan', field: 'lifespan', kind: 'quantity', unit: 'years', qualifier: 'span' }, parseRange),
      R.fact('siberian_cat.grooming.range', { group: 'grooming', field: 'grooming_frequency', kind: 'category' }, code),
    ],
    health,
  };
}

/** M5-R10-17: GCCF weight, growth 4–5 years and lifespan range (C37), PetMD combing (C38), health keys only (C37 / C38 — no percentages). */
function norwegianForestCatFacts(R) {
  const male = R.fact('norwegian_forest_cat.adult_weight.gccf_male', {}, parseRange);
  const female = R.fact('norwegian_forest_cat.adult_weight.gccf_female', {}, parseRange);
  if (male.source_ids.join() !== female.source_ids.join()) throw new Error('Norwegian Forest Cat weights cite different sources');
  const health = [
    ['gsd_iv', 'norwegian_forest_cat.health.gsd_iv'],
    ['heart_hcm', 'norwegian_forest_cat.health.hcm'],
    ['hip_dysplasia_weight', 'norwegian_forest_cat.health.hip_dysplasia'],
  ].map(([key, ref]) => {
    const f = R.fact(ref, { key }, () => null);
    delete f.value;
    return f;
  });
  return {
    facts: [
      { group: 'size', field: 'weight', kind: 'quantity', unit: 'kg', value: { male: male.value, female: female.value }, source_ids: male.source_ids, ref: `${male.ref} + ${female.ref}`, confidence: male.confidence },
      R.fact('norwegian_forest_cat.growth_end', { group: 'stages', field: 'growth_end', kind: 'quantity', unit: 'months', qualifier: 'about' }, parseRange),
      R.fact('norwegian_forest_cat.lifespan.gccf_range', { group: 'lifespan', field: 'lifespan', kind: 'quantity', unit: 'years', qualifier: 'span' }, parseRange),
      R.fact('norwegian_forest_cat.grooming.range', { group: 'grooming', field: 'grooming_frequency', kind: 'category' }, code),
    ],
    health,
  };
}

/**
 * M5-R10-18: PDSA average weight (C44, one number — no source split by sex), VCA growth "up to two
 * years" (C46), C14 life expectancy, PDSA brushing (C44), health keys only (C44 / C45 — no numbers).
 */
function bengalFacts(R) {
  const health = [
    ['pra_pk_def', 'bengal.health.pra_pk_def'],
    ['heart_hcm', 'bengal.health.hcm'],
    ['kneecap_luxation', 'bengal.health.patellar_luxation'],
    ['cancer_risk', 'bengal.health.lymphoma'],
  ].map(([key, ref]) => {
    const f = R.fact(ref, { key }, () => null);
    delete f.value;
    return f;
  });
  return {
    facts: [
      R.fact('bengal.adult_weight.pdsa_average', { group: 'size', field: 'weight', kind: 'quantity', unit: 'kg', qualifier: 'about' }, Number),
      R.fact('bengal.growth_end', { group: 'stages', field: 'growth_end', kind: 'quantity', unit: 'months', qualifier: 'up_to' }, Number),
      R.fact('bengal.lifespan.expectancy_at_birth', { group: 'lifespan', field: 'lifespan', kind: 'quantity', unit: 'years', qualifier: 'expectancy' }, Number),
      R.fact('bengal.grooming.range', { group: 'grooming', field: 'grooming_frequency', kind: 'category' }, code),
    ],
    health,
  };
}

function catGame(R) {
  const conv = String(R.entry('meta.conventions.game_time'));
  if (!/^1 real week = 1 month of cat age/.test(conv)) throw new Error('cat data.json: game_time convention changed');
  const n = (ref) => {
    const r = R.game(ref);
    if (typeof r.value !== 'number') throw new Error(`cat game value ${ref} is not a number`);
    return r;
  };
  const meal = (k) => n(`general.meals_per_day.${k}`);
  const m4 = meal('kitten_6_12_weeks');
  const m3 = meal('kitten_3_6_months');
  const m2 = meal('kitten_6_12_months');
  const mA = meal('adult');
  const mS = meal('senior');
  const young = n('general.arrival_age.young');
  const adult = n('general.arrival_age.adult');
  const senior = n('general.arrival_age.senior');
  const playK = n('general.play.game_sessions_kitten');
  const playA = n('general.play.game_sessions_adult');
  const gap = n('general.play.game_min_gap');
  const usesA = n('general.litter.game_uses_per_day_adult');
  const scoop = n('general.litter.game_scoop_deadline');
  const change = n('general.litter.full_change');
  const kittenTable = [{ from: 0, meals: m4.value }, { from: 3, meals: m3.value }, { from: 6, meals: m2.value }];
  const shared = [m4, m3, m2, mA, mS, young, adult, senior, playK, playA, gap, usesA, scoop, change];

  const forBreed = (id) => {
    // Pedigree kittens arrive at 3 months (CAT_SPEC Q4; British Shorthair M5-R10-14, Ragdoll M5-R10-15, Siberian M5-R10-16, Norwegian Forest Cat M5-R10-17, Bengal M5-R10-18), the domestic cat at 2.
    const arrival = id === 'domestic_cat' ? n('general.arrival_age.kitten_min') : n(`${id}.arrival_age_kitten`);
    const extra = [];
    const rules = [
      { key: 'play_instead_of_steps', params: { sessions: playA.value, gap_minutes: gap.value } },
      { key: 'litter_rule', params: { uses: usesA.value, scoop_hours: scoop.value, change_days: change.value } },
      { key: 'scratching_after_missed_play', params: {} },
    ];
    // Every cat whose data.json entry has a grooming game value (David 2026-10-11: every sourced
    // need is built in the app); the export test checks it against the seeder and the app list.
    if (R.entry(id)?.grooming?.game_sessions_per_week !== undefined) {
      const groom = n(`${id}.grooming.game_sessions_per_week`);
      extra.push(groom);
      rules.push({ key: 'grooming_rule', params: { per_week: groom.value } });
    }
    const values = [...shared, arrival, ...extra].map((r) => r.meta);
    return {
      stages: [
        { stage: 'puppy', starts: { arrival_months: arrival.value }, meals: mealSteps(kittenTable, arrival.value), activity: { kind: 'play_sessions', value: playK.value } },
        { stage: 'young', starts: { month: young.value }, meals: [{ from_months: null, meals: mA.value }], activity: { kind: 'play_sessions', value: playA.value } },
        { stage: 'adult', starts: { month: adult.value }, meals: [{ from_months: null, meals: mA.value }], activity: { kind: 'play_sessions', value: playA.value } },
        { stage: 'senior', starts: { month: senior.value }, meals: [{ from_months: null, meals: mS.value }], activity: { kind: 'play_sessions', value: playA.value } },
      ],
      adult_activity: { kind: 'play_sessions', value: playA.value },
      rules,
      values,
      basis_source_ids: [...new Set(values.flatMap((v) => v.basis_source_ids))].sort(bySourceId),
    };
  };
  return { forBreed };
}

// ─── shared parts ────────────────────────────────────────────────────────────

function readInput(root, rel) {
  return readFileSync(resolve(root, rel), 'utf8');
}

/** JSON with object keys sorted (stable hash of the data the export reads, whatever the file's key order). */
export function stableJson(value) {
  if (Array.isArray(value)) return `[${value.map(stableJson).join(',')}]`;
  if (value && typeof value === 'object') {
    return `{${Object.keys(value)
      .sort()
      .map((k) => `${JSON.stringify(k)}:${stableJson(value[k])}`)
      .join(',')}}`;
  }
  return JSON.stringify(value);
}

function sha256(text) {
  return createHash('sha256').update(text).digest('hex');
}

function exportSuitability(php, readers, sources, breedIds) {
  if (!php || typeof php.vocabulary !== 'object' || typeof php.breeds !== 'object') {
    throw new Error('breed_suitability.php: expected vocabulary + breeds');
  }
  const vocabulary = {};
  for (const tag of Object.keys(php.vocabulary).sort()) {
    const kind = php.vocabulary[tag];
    if (kind !== 'suits' && kind !== 'consider') throw new Error(`breed_suitability.php: tag ${tag} has kind ${kind}`);
    vocabulary[tag] = kind;
  }
  const perBreed = {};
  for (const id of breedIds) {
    const b = php.breeds[id] ?? { suits: [], consider: [] };
    const out = {};
    for (const kind of ['suits', 'consider']) {
      out[kind] = (b[kind] ?? []).map((t) => {
        if (vocabulary[t.tag] !== kind) throw new Error(`breed_suitability.php: ${id} ${kind} tag ${t.tag} is not a ${kind} tag`);
        const ids = [...t.source_ids].sort(bySourceId);
        for (const s of ids) if (!sources[s]) throw new Error(`breed_suitability.php: ${id} ${t.tag} cites unknown ${s}`);
        for (const ref of t.refs) {
          if (typeof readers.dog.entry(ref)?.source_id !== 'string') throw new Error(`breed_suitability.php: ${id} ${t.tag} ref ${ref} is unsourced`);
        }
        return { tag: t.tag, source_ids: ids, refs: [...t.refs] };
      });
    }
    perBreed[id] = out;
  }
  return { vocabulary, breeds: perBreed };
}

// ─── breeder checklist (M5-R11-06) ──────────────────────────────────────────

export const CHECKLIST_LEVELS = ['minimum', 'best_practice', 'other_scheme'];
export const CHECKLIST_STATUSES = ['listed', 'none_recommended', 'not_found', 'not_checked'];
const KEY_RE = /^[a-z][a-z0-9_]*$/;

/**
 * breeder-checklist/data.json → { species: { dog: [{key, source_ids, country?}], cat: [...] }, breeds: { id: {status, tests, basis_source_ids} } }.
 * Every quote must be present; a register breed without an entry exports as `not_checked` (a breed run adds it later).
 */
export function exportChecklist(data, sources, breedsBySpecies) {
  const where = 'breeder-checklist/data.json';
  if (JSON.stringify(data?.meta?.levels) !== JSON.stringify(CHECKLIST_LEVELS)) throw new Error(`${where}: meta.levels must be ${CHECKLIST_LEVELS.join(', ')}`);
  const cite = (ctx, id, quote) => {
    if (!sources[id]) throw new Error(`${where}: ${ctx} cites unknown source ${id}`);
    if (typeof quote !== 'string' || quote.trim() === '') throw new Error(`${where}: ${ctx} has no quote for ${id}`);
  };
  const species = {};
  // One key space for all species: the website has one word map for the general items.
  const seen = new Set();
  for (const sp of Object.keys(breedsBySpecies)) {
    const items = data.general?.[sp];
    if (!Array.isArray(items) || items.length === 0) throw new Error(`${where}: general.${sp} is missing`);
    species[sp] = items.map((it) => {
      if (!KEY_RE.test(it.key ?? '') || seen.has(it.key)) throw new Error(`${where}: general.${sp} bad or duplicate key ${it.key}`);
      seen.add(it.key);
      if (!Array.isArray(it.quotes) || it.quotes.length === 0) throw new Error(`${where}: general.${sp}.${it.key} has no source`);
      const pairs = new Set();
      for (const q of it.quotes) {
        cite(`general.${sp}.${it.key}`, q.source_id, q.quote);
        const pair = `${q.source_id}\u0000${q.quote}`;
        if (pairs.has(pair)) throw new Error(`${where}: general.${sp}.${it.key} repeats a quote of ${q.source_id}`);
        pairs.add(pair);
      }
      if (it.country !== undefined && !/^[A-Z]{2}$/.test(it.country)) throw new Error(`${where}: general.${sp}.${it.key} country must be ISO 3166-1 alpha-2, got ${it.country}`);
      const out = { key: it.key, source_ids: [...new Set(it.quotes.map((q) => q.source_id))].sort(bySourceId) };
      // national rule (e.g. Slovenian law): the website shows it only to that country's readers
      if (it.country) out.country = it.country;
      return out;
    });
  }
  const all = Object.values(breedsBySpecies).flat();
  for (const id of Object.keys(data.breeds ?? {})) if (!all.includes(id)) throw new Error(`${where}: ${id} is not a breed of the register`);
  const breeds = {};
  for (const id of all) {
    const b = data.breeds?.[id];
    if (!b) {
      breeds[id] = { status: 'not_checked', tests: [], basis_source_ids: [] };
      continue;
    }
    if (!CHECKLIST_STATUSES.includes(b.status) || b.status === 'not_checked') throw new Error(`${where}: ${id} has bad status ${b.status}`);
    const tests = b.tests ?? [];
    if (b.status === 'listed' && tests.length === 0) throw new Error(`${where}: ${id} is listed but has no tests`);
    if (b.status !== 'listed' && tests.length > 0) throw new Error(`${where}: ${id} is ${b.status} but has tests`);
    if (b.status === 'not_found' && !b.notes) throw new Error(`${where}: ${id} not_found needs notes (what was tried)`);
    const basis = [];
    if (b.basis) {
      cite(`${id}.basis`, b.basis.source_id, b.basis.quote ?? Object.values(b.basis.level_quotes ?? {})[0]);
      basis.push(b.basis.source_id);
    } else if (b.status !== 'not_found') {
      throw new Error(`${where}: ${id} needs a basis source`);
    }
    const seen = new Set();
    const out = tests.map((t) => {
      if (!KEY_RE.test(t.key ?? '')) throw new Error(`${where}: ${id} bad test key ${t.key}`);
      if (!CHECKLIST_LEVELS.includes(t.level)) throw new Error(`${where}: ${id}.${t.key} bad level ${t.level}`);
      if (seen.has(t.key)) throw new Error(`${where}: ${id} lists ${t.key} twice`);
      seen.add(t.key);
      cite(`${id}.${t.key}`, t.source_id, t.quote);
      return { key: t.key, level: t.level, source_ids: [t.source_id] };
    });
    out.sort((a, c) => CHECKLIST_LEVELS.indexOf(a.level) - CHECKLIST_LEVELS.indexOf(c.level));
    breeds[id] = { status: b.status, tests: out, basis_source_ids: basis };
  }
  return { species, breeds };
}

function exportLabels(json, locale, vocabulary) {
  const s = json.breedSuitability;
  if (!s) throw new Error(`pet.json (${locale}): no breedSuitability`);
  const labels = { suits_title: s.suitsTitle, consider_title: s.considerTitle, tags: {} };
  for (const tag of Object.keys(vocabulary)) {
    const text = s[vocabulary[tag]]?.[tag];
    if (typeof text !== 'string' || text === '') throw new Error(`pet.json (${locale}): no label for ${tag}`);
    labels.tags[tag] = text;
  }
  return labels;
}

/** Collects every source id cited anywhere below `node`. */
function collectSourceIds(node, into = new Set()) {
  if (Array.isArray(node)) {
    node.forEach((x) => collectSourceIds(x, into));
  } else if (node && typeof node === 'object') {
    for (const [k, v] of Object.entries(node)) {
      if ((k === 'source_ids' || k === 'basis_source_ids') && Array.isArray(v)) v.forEach((s) => into.add(s));
      else collectSourceIds(v, into);
    }
  }
  return into;
}

/** Builds the registry object from the input texts (pure; used by the test). */
export function buildRegistry(texts) {
  const dogData = JSON.parse(texts.dog_data);
  const catData = JSON.parse(texts.cat_data);
  const readers = { dog: reader(dogData, 'dog-data/data.json', ''), cat: reader(catData, 'cat-data/data.json', 'cat-data:') };
  const dogSources = parseSourcesTable(texts.dog_sources);
  const catSources = parseSourcesTable(texts.cat_sources);
  const checklistSources = parseSourcesTable(texts.checklist_sources);
  for (const id of Object.keys(catSources)) if (dogSources[id]) throw new Error(`source id ${id} in both tables`);
  for (const id of Object.keys(checklistSources)) {
    if (dogSources[id] || catSources[id]) throw new Error(`source id ${id} in two tables`);
    if (id[0] !== 'K') throw new Error(`breeder-checklist/sources.md: ${id} must be a K-id`);
  }
  const sources = { ...dogSources, ...catSources, ...checklistSources };
  const names = { en: JSON.parse(texts.family_en).breeds, sl: JSON.parse(texts.family_sl).breeds };
  const allBreedIds = SPECIES.flatMap((s) => s.breeds.map((b) => b.id));
  const released = releasedBreeds(JSON.parse(texts.app_release));
  const suitability = exportSuitability(parsePhpReturn(texts.suitability), readers, sources, allBreedIds);
  const game = { dog: dogGame(readers.dog), cat: catGame(readers.cat) };
  const general = { dog: dogGeneralFacts(readers.dog), cat: catGeneralFacts(readers.cat) };
  const checklist = exportChecklist(
    JSON.parse(texts.checklist_data),
    sources,
    Object.fromEntries(SPECIES.map((s) => [s.id, s.breeds.map((b) => b.id)])),
  );

  const nameOf = (id) => {
    const n = { en: names.en?.[id], sl: names.sl?.[id] };
    if (!n.en || !n.sl) throw new Error(`family.json: no breed name for ${id} (en/sl)`);
    return n;
  };

  const portraits = readPortraitManifest(texts.portraits ?? null);
  const variants = readColourVariants(texts.portraits ?? null);
  const breedColours = parsePhpReturn(texts.breed_colours, 'breed_colours.php');

  const breeds = [];
  const species = SPECIES.map((sp) => {
    const seen = { en: new Set(), sl: new Set() };
    sp.breeds.forEach((spec, order) => {
      const { facts, health } = sp.id === 'dog' ? dogBreedFacts(readers.dog, spec.id) : catBreedFacts(readers.cat, spec.id);
      for (const f of facts) if (!sp.fact_groups.includes(f.group)) throw new Error(`${spec.id}: fact group ${f.group} is not a ${sp.id} group`);
      const name = nameOf(spec.id);
      const slug = { en: slugify(name.en), sl: slugify(name.sl) };
      for (const l of ['en', 'sl']) {
        if (seen[l].has(slug[l]) || RESERVED_SLUGS.includes(slug[l])) throw new Error(`${spec.id}: slug "${slug[l]}" (${l}) is taken or reserved`);
        seen[l].add(slug[l]);
      }
      if (spec.availability !== undefined && spec.availability !== 'info_only') {
        throw new Error(`${spec.id}: availability is derived from ${APP_RELEASE} — only 'info_only' may be set by hand`);
      }
      const availability = spec.availability === 'info_only' ? 'info_only' : released.has(spec.id) ? 'in_app' : 'coming_soon';
      const compare = {};
      for (const field of sp.compare_fields) {
        if (field === 'game_activity') continue;
        const f = facts.find((x) => x.field === field);
        if (f) compare[field] = facts.indexOf(f);
      }
      const g = availability === 'info_only' ? null : game[sp.id].forBreed(spec.id);
      const entry = {
        id: spec.id,
        species: sp.id,
        order,
        availability,
        name,
        slug,
        synonyms: spec.synonyms,
        facets: sp.id === 'dog' ? dogFacets(facts) : {},
        facts,
        compare,
        health,
        suitability: suitability.breeds[spec.id],
        game: g,
        portrait: portraitFor(portraits, sp.id, spec.id, slug.en, variants.get(spec.id), breedColours[spec.id]),
        breeder_checklist: checklist.breeds[spec.id],
      };
      entry.source_ids = [...collectSourceIds([entry, general[sp.id], checklist.species[sp.id]])].sort(bySourceId);
      breeds.push(entry);
    });
    const ours = breeds.filter((b) => b.species === sp.id);
    const status = ours.some((b) => b.availability === 'in_app') ? 'available' : ours.some((b) => b.availability === 'coming_soon') ? 'coming_soon' : 'info_only';
    const free = game[sp.id].forBreed(sp.free_plan);
    return {
      id: sp.id,
      slug: sp.slug,
      name: sp.name,
      status,
      breed_count: ours.length,
      fact_groups: sp.fact_groups,
      facets: sp.facets,
      compare_fields: sp.compare_fields,
      general_facts: general[sp.id],
      buyer_checklist: checklist.species[sp.id],
      free_plan: { id: sp.free_plan, name: nameOf(sp.free_plan), adult_activity: free.adult_activity, basis_source_ids: free.basis_source_ids },
    };
  });

  for (const id of new Set([...portraits.keys(), ...variants.keys()])) {
    if (!breeds.some((b) => b.id === id)) throw new Error(`${PORTRAIT_MANIFEST}: ${id} is not a breed of the register`);
  }

  const used = [...collectSourceIds([breeds, species])].sort(bySourceId);
  const sourceList = used.map((id) => {
    if (!sources[id]) throw new Error(`unknown source ${id}`);
    return sources[id];
  });

  // i18n inputs: hash only the part the export reads (David 2026-10-15) — an unrelated app
  // string change must not make the committed register stale.
  const labels = {
    en: exportLabels(JSON.parse(texts.labels_en), 'en', suitability.vocabulary),
    sl: exportLabels(JSON.parse(texts.labels_sl), 'sl', suitability.vocabulary),
  };
  const usedNames = (locale) => Object.fromEntries(allBreedIds.map((id) => [id, nameOf(id)[locale]]));
  const scoped = {
    labels_en: { covers: 'breedSuitability: suitsTitle, considerTitle and the label of every vocabulary tag', data: labels.en },
    labels_sl: { covers: 'breedSuitability: suitsTitle, considerTitle and the label of every vocabulary tag', data: labels.sl },
    family_en: { covers: 'breeds.<id> of every register breed', data: usedNames('en') },
    family_sl: { covers: 'breeds.<id> of every register breed', data: usedNames('sl') },
  };
  const inputs = {};
  for (const [k, rel] of Object.entries(INPUTS)) {
    inputs[k] = scoped[k]
      ? { path: rel, covers: scoped[k].covers, sha256: sha256(stableJson(scoped[k].data)) }
      : { path: rel, sha256: sha256(texts[k]) };
  }
  inputs.portraits = { path: PORTRAIT_MANIFEST, sha256: texts.portraits == null ? null : sha256(texts.portraits) };

  return {
    schema_version: SCHEMA_VERSION,
    generator: 'scripts/export-breed-registry.mjs (DataVallis/pet-prep)',
    note: 'Facts carry source_ids (sources[]); game.* values are PetPrep game rules (David decisions), not veterinary advice. Health items are for information only, not vet-reviewed. Do not edit by hand — re-run the export.',
    data_compiled: { dog: dogData.meta.compiled, cat: catData.meta.compiled },
    inputs,
    suitability_vocabulary: suitability.vocabulary,
    suitability_labels: labels,
    species,
    breeds,
    sources: sourceList,
  };
}

export function readInputs(root = ROOT) {
  const texts = {};
  for (const [k, rel] of Object.entries(INPUTS)) texts[k] = readInput(root, rel);
  texts.portraits = existsSync(resolve(root, PORTRAIT_MANIFEST)) ? readInput(root, PORTRAIT_MANIFEST) : null;
  return texts;
}

// ─── breed portraits ─────────────────────────────────────────────────────────

/** manifest.json (backend BreedPortraitService) → Map(breed id → entry); null text → empty. */
export function readPortraitManifest(text) {
  const out = new Map();
  if (text == null) return out;
  const m = JSON.parse(text);
  if (m?.schema_version !== 1 || !Array.isArray(m.portraits)) throw new Error(`${PORTRAIT_MANIFEST}: expected schema_version 1 with portraits[]`);
  for (const p of m.portraits) {
    if (typeof p?.breed !== 'string' || out.has(p.breed)) throw new Error(`${PORTRAIT_MANIFEST}: bad or duplicate breed ${p?.breed}`);
    out.set(p.breed, p);
  }
  return out;
}

/** manifest.json `colour_variants` → Map(breed id → Map(colour key → entry)); null text / none → empty. */
export function readColourVariants(text) {
  const out = new Map();
  if (text == null) return out;
  const list = JSON.parse(text).colour_variants ?? [];
  if (!Array.isArray(list)) throw new Error(`${PORTRAIT_MANIFEST}: colour_variants must be a list`);
  for (const v of list) {
    if (typeof v?.breed !== 'string' || typeof v?.colour !== 'string') throw new Error(`${PORTRAIT_MANIFEST}: colour variant without breed / colour`);
    if (!out.has(v.breed)) out.set(v.breed, new Map());
    if (out.get(v.breed).has(v.colour)) throw new Error(`${PORTRAIT_MANIFEST}: duplicate colour variant ${v.breed} ${v.colour}`);
    out.get(v.breed).set(v.colour, v);
  }
  return out;
}

function checkImageEntry(p, where, speciesId, slugEn, suffix) {
  if (p.species !== speciesId) throw new Error(`${where}: species ${p.species}, expected ${speciesId}`);
  if (!PORTRAIT_KINDS.includes(p.kind)) throw new Error(`${where}: unknown kind ${p.kind}`);
  const m = /^([a-z]+)\/([a-z0-9-]+)\.(webp|png|jpg)$/.exec(String(p.file));
  if (!m || m[1] !== speciesId || m[2] !== slugEn + suffix) throw new Error(`${where}: file must be ${speciesId}/${slugEn}${suffix}.<webp|png|jpg>, got ${p.file}`);
  for (const k of ['width', 'height']) {
    if (!Number.isInteger(p[k]) || p[k] <= 0) throw new Error(`${where}: ${k} must be a positive integer`);
  }
}

/**
 * The export's `portrait` for one breed: { file (basename), width, height, kind } or null,
 * plus `colours` when the breed has committed colour variants (see the header).
 */
function portraitFor(portraits, speciesId, breedId, slugEn, variants, colourList) {
  const p = portraits.get(breedId);
  const where = `${PORTRAIT_MANIFEST} ${breedId}`;
  if (!p) {
    if (variants?.size) throw new Error(`${where}: colour variants without a default portrait`);
    return null;
  }
  checkImageEntry(p, where, speciesId, slugEn, '');
  const portrait = { file: basename(p.file), width: p.width, height: p.height, kind: p.kind };
  if (!variants?.size) return portrait;

  if (!Array.isArray(colourList) || colourList.length === 0) throw new Error(`${where}: colour variants but no colour list in ${INPUTS.breed_colours}`);
  const keys = colourList.map((c) => c.key);
  if (p.colour != null && !keys.includes(p.colour)) throw new Error(`${where}: portrait colour ${p.colour} is not in ${INPUTS.breed_colours}`);
  const defaultKey = p.colour ?? keys[0];
  for (const [key, v] of variants) {
    const at = `${where} colour ${key}`;
    if (!keys.includes(key)) throw new Error(`${at}: not a colour of ${INPUTS.breed_colours}`);
    if (key === defaultKey) throw new Error(`${at}: the default portrait already shows this colour`);
    checkImageEntry(v, at, speciesId, slugEn, `--${key}`);
  }
  portrait.colours = colourList
    .filter((c) => c.key === defaultKey || variants.has(c.key))
    .map((c) => {
      const label = { en: c.en, sl: c.sl };
      if (typeof label.en !== 'string' || typeof label.sl !== 'string') throw new Error(`${where} colour ${c.key}: label en / sl missing in ${INPUTS.breed_colours}`);
      return c.key === defaultKey ? { key: c.key, label, file: p.file, default: true } : { key: c.key, label, file: variants.get(c.key).file };
    });
  return portrait;
}

/**
 * Copies for `--copy-portraits DIR`: every breed with a portrait →
 * from docs/research/breed-portraits/<species>/<file> to DIR/animals/<species slug en>/<file>.
 */
export function portraitCopies(registry, publicDir, root = ROOT) {
  const slugOf = Object.fromEntries(registry.species.map((s) => [s.id, s.slug.en]));
  return registry.breeds
    .filter((b) => b.portrait)
    .flatMap((b) => [
      {
        breed: b.id,
        from: resolve(root, PORTRAITS_DIR, b.species, b.portrait.file),
        to: resolve(publicDir, 'animals', slugOf[b.species], b.portrait.file),
      },
      // Colour variants (the default colour is the portrait above).
      ...(b.portrait.colours ?? [])
        .filter((c) => !c.default)
        .map((c) => ({
          breed: b.id,
          colour: c.key,
          from: resolve(root, PORTRAITS_DIR, c.file),
          to: resolve(publicDir, 'animals', slugOf[b.species], basename(c.file)),
        })),
    ]);
}

/** Generated for the app's colour picker (`GET /api/breeds` `colours[].image_url`, David 2026-11-16). */
export const COLOUR_IMAGES_OUT = 'backend/config/breed_colour_images.php';

/**
 * breed id → { colour key → "<species slug en>/<file>" } — the website path under /animals/
 * (https://petprep.si/animals/dogs/border-collie--red-white.webp). A breed with committed colour
 * variants lists every colour that has a photo (default portrait + variants); a breed with a
 * portrait and exactly ONE standard colour lists that colour with its portrait. Every other breed
 * is absent (no photo in the picker). Ordered like the registry (stable diffs).
 */
export function colourImages(registry, colourLists) {
  const slugOf = Object.fromEntries(registry.species.map((s) => [s.id, s.slug.en]));
  const out = {};
  for (const b of registry.breeds) {
    if (!b.portrait) continue;
    const dir = slugOf[b.species];
    if (b.portrait.colours?.length) {
      out[b.id] = Object.fromEntries(b.portrait.colours.map((c) => [c.key, `${dir}/${basename(c.file)}`]));
    } else {
      const list = colourLists?.[b.id];
      if (Array.isArray(list) && list.length === 1) out[b.id] = { [list[0].key]: `${dir}/${b.portrait.file}` };
    }
  }
  return out;
}

const phpString = (v) => `'${String(v).replace(/\\/g, '\\\\').replace(/'/g, "\\'")}'`;

/** backend/config/breed_colour_images.php (generated, plain PHP literal). */
export function renderColourImages(root = ROOT) {
  const inputs = readInputs(root);
  const registry = buildRegistry(inputs);
  const lists = parsePhpReturn(inputs.breed_colours, 'breed_colours.php');
  const map = colourImages(registry, lists);
  const lines = [
    '<?php',
    '',
    '/*',
    '| GENERATED by scripts/export-breed-registry.mjs — do not edit (run the script after',
    '| committing breed portraits / colour variants). Breed key → colour key (config/breed_colours.php)',
    '| → the photo\'s path under media.breed_portraits.public_base_url (the website\'s /animals/).',
    '| Used by the app\'s colour picker (GET /api/breeds colours[].image_url, David 2026-11-16).',
    '*/',
    '',
    'return [',
  ];
  for (const [breed, colours] of Object.entries(map)) {
    lines.push(`    ${phpString(breed)} => [`);
    for (const [key, path] of Object.entries(colours)) lines.push(`        ${phpString(key)} => ${phpString(path)},`);
    lines.push('    ],');
  }
  lines.push('];', '');
  return lines.join('\n');
}

/** Serialised registry: 2-space JSON + trailing newline (stable diffs). */
export function renderRegistry(root = ROOT) {
  return `${JSON.stringify(buildRegistry(readInputs(root)), null, 2)}\n`;
}

function main(argv) {
  const args = argv.slice(2);
  const outIdx = args.indexOf('--out');
  const outRel = outIdx >= 0 ? args[outIdx + 1] : DEFAULT_OUT;
  if (outIdx >= 0 && !outRel) throw new Error('--out needs a path');
  const out = isAbsolute(outRel) ? outRel : resolve(ROOT, outRel);
  const json = renderRegistry();
  if (args.includes('--stdout')) {
    process.stdout.write(json);
    return 0;
  }
  if (args.includes('--check')) {
    let current = '';
    try {
      current = readFileSync(out, 'utf8');
    } catch {
      // missing → stale
    }
    if (current !== json) {
      console.error(`export-breed-registry: ${outRel} is stale — run: node scripts/export-breed-registry.mjs`);
      return 1;
    }
    let php = '';
    try {
      php = readFileSync(resolve(ROOT, COLOUR_IMAGES_OUT), 'utf8');
    } catch {
      // missing → stale
    }
    if (php !== renderColourImages()) {
      console.error(`export-breed-registry: ${COLOUR_IMAGES_OUT} is stale — run: node scripts/export-breed-registry.mjs`);
      return 1;
    }
    console.log(`export-breed-registry: ${outRel} is up to date`);
    return 0;
  }
  writeFileSync(out, json);
  writeFileSync(resolve(ROOT, COLOUR_IMAGES_OUT), renderColourImages());
  const reg = JSON.parse(json);
  const withPortrait = reg.breeds.filter((b) => b.portrait).length;
  const variantCount = reg.breeds.reduce((n, b) => n + (b.portrait?.colours ?? []).filter((c) => !c.default).length, 0);
  console.log(`export-breed-registry: wrote ${outRel} (${reg.species.length} species, ${reg.breeds.length} breeds, ${reg.sources.length} sources, ${withPortrait} portraits, ${variantCount} colour variants)`);
  const copyIdx = args.indexOf('--copy-portraits');
  if (copyIdx >= 0) {
    const dir = args[copyIdx + 1];
    if (!dir || dir.startsWith('--')) throw new Error('--copy-portraits needs the website public/ directory');
    const publicDir = isAbsolute(dir) ? dir : resolve(process.cwd(), dir);
    if (!existsSync(publicDir)) throw new Error(`--copy-portraits: ${publicDir} does not exist`);
    const copies = portraitCopies(reg, publicDir);
    for (const c of copies) {
      if (!existsSync(c.from)) throw new Error(`portrait file missing: ${c.from}`);
      mkdirSync(dirname(c.to), { recursive: true });
      copyFileSync(c.from, c.to);
      console.log(`export-breed-registry: copied ${c.breed}${c.colour ? ` ${c.colour}` : ''} → ${c.to}`);
    }
    console.log(`export-breed-registry: ${copies.length} portrait(s) copied (label them "AI-generated photo" on the site)`);
  }
  return 0;
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
  try {
    process.exitCode = main(process.argv);
  } catch (err) {
    console.error(`export-breed-registry: ${err.message}`);
    process.exitCode = 1;
  }
}
