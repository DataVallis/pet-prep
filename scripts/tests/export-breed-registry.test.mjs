// Tests for scripts/export-breed-registry.mjs (M5-R11, schema 2: species → breeds).
// Run: node --test scripts/tests/export-breed-registry.test.mjs
// PHP cross-checks run when `php` is on PATH (and, for the seeded game numbers,
// when backend/vendor/autoload.php exists); otherwise they are skipped.
import assert from 'node:assert/strict';
import { execFileSync, spawnSync } from 'node:child_process';
import { existsSync, mkdtempSync, readFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { test } from 'node:test';
import {
  DEFAULT_OUT,
  INPUTS,
  PORTRAIT_MANIFEST,
  PORTRAITS_DIR,
  RESERVED_SLUGS,
  ROOT,
  buildRegistry,
  parsePhpReturn,
  parseSourcesTable,
  portraitCopies,
  readInputs,
  readColourVariants,
  readPortraitManifest,
  renderRegistry,
  slugify,
  COLOUR_IMAGES_OUT,
  colourImages,
  renderColourImages,
} from '../export-breed-registry.mjs';
import { APP_RELEASE, breedsFromSpeciesTs, releasedBreeds } from '../record-app-release.mjs';

const hasPhp = spawnSync('php', ['-v']).status === 0;
const hasVendor = existsSync(resolve(ROOT, 'backend/vendor/autoload.php'));
const registry = JSON.parse(renderRegistry());
// Per-breed tests check availability against the recorded release (app-release.json), never a
// fixed value: every OTA / store release flips breeds from coming_soon to in_app (2026-10-25).
const releasedNow = releasedBreeds(JSON.parse(readFileSync(resolve(ROOT, APP_RELEASE), 'utf8')));
const expectedAvailability = (id) => (releasedNow.has(id) ? 'in_app' : 'coming_soon');
const data = {
  '': JSON.parse(readFileSync(resolve(ROOT, INPUTS.dog_data), 'utf8')),
  'cat-data:': JSON.parse(readFileSync(resolve(ROOT, INPUTS.cat_data), 'utf8')),
};
/** A data.json entry by an exported ref ("x.y" dog, "cat-data:x.y" cat; "a + b" = both). */
const entries = (ref) =>
  ref.split(' + ').map((r) => {
    const prefix = r.startsWith('cat-data:') ? 'cat-data:' : '';
    return r.slice(prefix.length).split('.').reduce((n, k) => n[k], data[prefix]);
  });

/** Every object below `node` that cites sources. */
function cited(node, path = '$', out = []) {
  if (Array.isArray(node)) node.forEach((x, i) => cited(x, `${path}[${i}]`, out));
  else if (node && typeof node === 'object') {
    if ('source_ids' in node || 'basis_source_ids' in node) out.push({ path, node });
    for (const [k, v] of Object.entries(node)) if (k !== 'source_ids' && k !== 'basis_source_ids') cited(v, `${path}.${k}`, out);
  }
  return out;
}

test('export is deterministic and the committed file is up to date', () => {
  const a = renderRegistry();
  assert.equal(a, renderRegistry());
  assert.doesNotMatch(a, /generated_at|"timestamp"/);
  assert.equal(readFileSync(resolve(ROOT, DEFAULT_OUT), 'utf8'), a, `${DEFAULT_OUT} is stale — run: node scripts/export-breed-registry.mjs`);
});

test('the app colour-picker photo config is generated and up to date (David 2026-11-16)', () => {
  assert.equal(readFileSync(resolve(ROOT, COLOUR_IMAGES_OUT), 'utf8'), renderColourImages(), `${COLOUR_IMAGES_OUT} is stale — run: node scripts/export-breed-registry.mjs`);
  const reg = {
    species: [{ id: 'dog', slug: { en: 'dogs' } }],
    breeds: [
      { id: 'a', species: 'dog', portrait: { file: 'a.webp', colours: [{ key: 'x', file: 'dog/a.webp', default: true }, { key: 'y', file: 'dog/a--y.webp' }] } },
      { id: 'b', species: 'dog', portrait: { file: 'b.webp' } },
      { id: 'c', species: 'dog', portrait: { file: 'c.webp' } },
      { id: 'd', species: 'dog', portrait: null },
    ],
  };
  assert.deepEqual(colourImages(reg, { b: [{ key: 'white' }], c: [{ key: 'p' }, { key: 'q' }], d: [{ key: 'z' }] }), {
    a: { x: 'dogs/a.webp', y: 'dogs/a--y.webp' },
    b: { white: 'dogs/b.webp' },
  });
});

test('i18n inputs: only the strings the export reads are hashed (an unrelated app string never makes the register stale)', () => {
  const texts = readInputs();
  const base = JSON.stringify(buildRegistry(texts));
  const edit = (key, fn) => {
    const json = JSON.parse(texts[key]);
    fn(json);
    return { ...texts, [key]: JSON.stringify(json, null, 4) };
  };

  // Unrelated keys and reformatting / key order change nothing.
  for (const key of ['labels_en', 'labels_sl', 'family_en', 'family_sl']) {
    assert.equal(JSON.stringify(buildRegistry(edit(key, (j) => (j.__unrelated_test_key = 'any new app text')))), base, key);
    assert.equal(registry.inputs[key].path, INPUTS[key]);
    assert.match(registry.inputs[key].covers, /\S/);
    assert.match(registry.inputs[key].sha256, /^[0-9a-f]{64}$/);
  }
  // A breed name of another app screen (not in the register) changes nothing either.
  assert.equal(JSON.stringify(buildRegistry(edit('family_en', (j) => (j.breeds.__not_a_breed = 'X')))), base);

  // A string the export reads changes the hash (and the exported value).
  const tag = registry.suitability_vocabulary ? Object.keys(registry.suitability_labels.en.tags)[0] : null;
  assert.ok(tag);
  const relabelled = buildRegistry(
    edit('labels_en', (j) => {
      for (const kind of Object.values(j.breedSuitability)) if (kind && typeof kind === 'object' && tag in kind) kind[tag] = 'Changed label';
    }),
  );
  assert.notEqual(relabelled.inputs.labels_en.sha256, registry.inputs.labels_en.sha256);
  assert.equal(relabelled.suitability_labels.en.tags[tag], 'Changed label');
  const renamed = buildRegistry(edit('family_sl', (j) => (j.breeds.beagle = 'Bigl (test)')));
  assert.notEqual(renamed.inputs.family_sl.sha256, registry.inputs.family_sl.sha256);
  // Data inputs keep the whole-file hash.
  assert.equal(registry.inputs.dog_data.covers, undefined);
});

test('species → breeds model: slugs, availability, groups', () => {
  assert.deepEqual(registry.species.map((s) => s.id), ['dog', 'cat']);
  for (const sp of registry.species) {
    const breeds = registry.breeds.filter((b) => b.species === sp.id);
    assert.equal(sp.breed_count, breeds.length);
    for (const l of ['en', 'sl']) {
      assert.match(sp.slug[l], /^[a-z0-9-]+$/);
      const slugs = breeds.map((b) => b.slug[l]);
      assert.equal(new Set(slugs).size, slugs.length, `${sp.id} ${l} slugs unique`);
      for (const s of slugs) assert.ok(!RESERVED_SLUGS.includes(s));
    }
    for (const b of breeds) {
      assert.ok(['in_app', 'coming_soon', 'info_only'].includes(b.availability));
      for (const f of b.facts) assert.ok(sp.fact_groups.includes(f.group), `${b.id} ${f.field} group`);
      for (const k of Object.keys(b.facets)) assert.ok(sp.facets.includes(k), `${b.id} facet ${k}`);
    }
  }
  const byId = Object.fromEntries(registry.breeds.map((b) => [b.id, b]));
  assert.equal(byId.labrador_retriever.slug.sl, 'labradorec');
  assert.equal(byId.golden_retriever.slug.sl, 'zlati-prinasalec');
  assert.deepEqual(byId.french_bulldog.slug, { en: 'french-bulldog', sl: 'francoski-buldog' });
  assert.deepEqual(byId.german_shepherd.slug, { en: 'german-shepherd-dog', sl: 'nemski-ovcar' }); // EN = RKC name
  assert.deepEqual(byId.cavalier_king_charles_spaniel.slug, { en: 'cavalier-king-charles-spaniel', sl: 'kavalir-king-charles-spanjel' });
  assert.deepEqual(byId.beagle.slug, { en: 'beagle', sl: 'bigl' });
  assert.deepEqual(byId.standard_poodle.slug, { en: 'poodle-standard', sl: 'veliki-koder' });
  assert.deepEqual(byId.dachshund.slug, { en: 'dachshund', sl: 'jazbecar' });
  assert.deepEqual(byId.australian_shepherd.slug, { en: 'australian-shepherd', sl: 'avstralski-ovcar' });
  assert.deepEqual(byId.havanese.slug, { en: 'havanese', sl: 'havanski-bison' });
  assert.deepEqual(byId.west_highland_white_terrier.slug, { en: 'west-highland-white-terrier', sl: 'zahodnoskotski-beli-terier' });
  assert.deepEqual(byId.bernese_mountain_dog.slug, { en: 'bernese-mountain-dog', sl: 'bernski-plansarski-pes' });
  assert.deepEqual(byId.siberian_husky.slug, { en: 'siberian-husky', sl: 'sibirski-haski' });
  assert.deepEqual(byId.rottweiler.slug, { en: 'rottweiler', sl: 'rotvajler' });
  assert.deepEqual(byId.bulldog.slug, { en: 'bulldog', sl: 'angleski-buldog' });
  assert.deepEqual(byId.german_shorthaired_pointer.slug, { en: 'german-shorthaired-pointer', sl: 'nemski-kratkodlaki-pticar' });
  assert.deepEqual(byId.yorkshire_terrier.slug, { en: 'yorkshire-terrier', sl: 'yorkshirski-terier' });
  assert.deepEqual(byId.cane_corso.slug, { en: 'cane-corso', sl: 'cane-corso' });
  assert.deepEqual(byId.pembroke_welsh_corgi.slug, { en: 'pembroke-welsh-corgi', sl: 'welsh-corgi-pembroke' });
  assert.deepEqual(byId.dobermann.slug, { en: 'dobermann', sl: 'doberman' });
  assert.deepEqual(byId.boxer.slug, { en: 'boxer', sl: 'boksar' });
  assert.deepEqual(byId.miniature_schnauzer.slug, { en: 'miniature-schnauzer', sl: 'pritlikavi-snavcer' });
  assert.deepEqual(byId.shih_tzu.slug, { en: 'shih-tzu', sl: 'shih-tzu' });
  assert.deepEqual(byId.great_dane.slug, { en: 'great-dane', sl: 'nemska-doga' });
  assert.deepEqual(byId.pomeranian.slug, { en: 'pomeranian', sl: 'pomeranec' });
  assert.deepEqual(byId.boston_terrier.slug, { en: 'boston-terrier', sl: 'bostonski-terier' });
  assert.deepEqual(byId.miniature_american_shepherd.slug, { en: 'miniature-american-shepherd', sl: 'mali-ameriski-ovcar' });
  assert.deepEqual(byId.chihuahua.slug, { en: 'chihuahua', sl: 'civava' });
  assert.deepEqual(byId.english_springer_spaniel.slug, { en: 'english-springer-spaniel', sl: 'angleski-springer-spanjel' });
  assert.deepEqual(byId.shetland_sheepdog.slug, { en: 'shetland-sheepdog', sl: 'setlandski-ovcar' });
  assert.deepEqual(byId.brittany.slug, { en: 'brittany', sl: 'bretonski-pticar' });
  assert.deepEqual(byId.american_cocker_spaniel.slug, { en: 'american-cocker-spaniel', sl: 'ameriski-koker-spanjel' });
  assert.deepEqual(byId.belgian_malinois.slug, { en: 'belgian-malinois', sl: 'belgijski-ovcar-malinois' });
  assert.deepEqual(byId.basset_hound.slug, { en: 'basset-hound', sl: 'baset' });
  assert.deepEqual(byId.hungarian_vizsla.slug, { en: 'hungarian-vizsla', sl: 'madzarski-kratkodlaki-pticar' });
  assert.deepEqual(byId.english_cocker_spaniel.slug, { en: 'english-cocker-spaniel', sl: 'angleski-koker-spanjel' });
  assert.deepEqual(byId.maltese.slug, { en: 'maltese', sl: 'maltezan' });
  assert.deepEqual(byId.pug.slug, { en: 'pug', sl: 'mops' });
  assert.deepEqual(byId.rough_collie.slug, { en: 'rough-collie', sl: 'dolgodlaki-skotski-ovcar' });
  assert.deepEqual(byId.mastiff.slug, { en: 'mastiff', sl: 'angleski-mastif' });
  assert.deepEqual(byId.shiba_inu.slug, { en: 'shiba-inu', sl: 'siba-inu' });
  assert.deepEqual(byId.rhodesian_ridgeback.slug, { en: 'rhodesian-ridgeback', sl: 'rodezijski-ridgeback' });
  assert.deepEqual(byId.papillon.slug, { en: 'papillon', sl: 'papijon' });
  assert.deepEqual(byId.portuguese_water_dog.slug, { en: 'portuguese-water-dog', sl: 'portugalski-vodni-pes' });
  assert.deepEqual(byId.bichon_frise.slug, { en: 'bichon-frise', sl: 'kodrasti-bison' });
  assert.deepEqual(byId.newfoundland.slug, { en: 'newfoundland', sl: 'novofundlandec' });
  assert.deepEqual(byId.dalmatian.slug, { en: 'dalmatian', sl: 'dalmatinec' });
  assert.deepEqual(byId.australian_cattle_dog.slug, { en: 'australian-cattle-dog', sl: 'avstralski-govedar' });
  assert.deepEqual(byId.whippet.slug, { en: 'whippet', sl: 'mali-angleski-hrt' });
  assert.deepEqual(byId.wirehaired_pointing_griffon.slug, { en: 'wirehaired-pointing-griffon', sl: 'francoski-ostrodlaki-pticar' });
  assert.deepEqual(byId.chesapeake_bay_retriever.slug, { en: 'chesapeake-bay-retriever', sl: 'chesapeake-bay-retriver' });
  assert.deepEqual(byId.samoyed.slug, { en: 'samoyed', sl: 'samojed' });
  assert.deepEqual(byId.scottish_terrier.slug, { en: 'scottish-terrier', sl: 'skotski-terier' });
  assert.deepEqual(byId.weimaraner.slug, { en: 'weimaraner', sl: 'weimarski-pticar' });
  assert.deepEqual(byId.italian_greyhound.slug, { en: 'italian-greyhound', sl: 'mali-italijanski-hrt' });
  assert.deepEqual(byId.giant_schnauzer.slug, { en: 'giant-schnauzer', sl: 'veliki-snavcer' });
  assert.deepEqual(byId.bloodhound.slug, { en: 'bloodhound', sl: 'bloodhound' });
  assert.deepEqual(byId.akita.slug, { en: 'akita', sl: 'ameriska-akita' });
  assert.deepEqual(byId.cardigan_welsh_corgi.slug, { en: 'cardigan-welsh-corgi', sl: 'welsh-corgi-cardigan' });
  assert.deepEqual(byId.german_wirehaired_pointer.slug, { en: 'german-wirehaired-pointer', sl: 'nemski-ostrodlaki-pticar' });
  assert.deepEqual(byId.saint_bernard.slug, { en: 'saint-bernard', sl: 'bernardinec' });
  assert.deepEqual(byId.staffordshire_bull_terrier.slug, { en: 'staffordshire-bull-terrier', sl: 'stafordsirski-bulterier' });
  assert.deepEqual(byId.airedale_terrier.slug, { en: 'airedale-terrier', sl: 'airedalski-terier' });
  assert.deepEqual(byId.russell_terrier.slug, { en: 'jack-russell-terrier', sl: 'jack-russell-terier' });
  assert.deepEqual(byId.bullmastiff.slug, { en: 'bullmastiff', sl: 'bulmastif' });
  assert.deepEqual(byId.chinese_crested.slug, { en: 'chinese-crested', sl: 'kitajski-goli-pes' });
  assert.deepEqual(byId.nova_scotia_duck_tolling_retriever.slug, { en: 'nova-scotia-duck-tolling-retriever', sl: 'novoskotski-prinasalec' });
  assert.deepEqual(byId.cairn_terrier.slug, { en: 'cairn-terrier', sl: 'cairn-terier' });
  assert.deepEqual(byId.bull_terrier.slug, { en: 'bull-terrier', sl: 'bulterier' });
  assert.deepEqual(byId.miniature_pinscher.slug, { en: 'miniature-pinscher', sl: 'pritlikavi-pinc' });
  assert.deepEqual(byId.pyrenean_mountain_dog.slug, { en: 'pyrenean-mountain-dog', sl: 'pirenejski-gorski-pes' });
  assert.deepEqual(byId.soft_coated_wheaten_terrier.slug, { en: 'soft-coated-wheaten-terrier', sl: 'irski-mehkodlaki-psenicni-terier' });
  assert.deepEqual(byId.irish_wolfhound.slug, { en: 'irish-wolfhound', sl: 'irski-volcji-hrt' });
  assert.deepEqual(byId.american_staffordshire_terrier.slug, { en: 'american-staffordshire-terrier', sl: 'ameriski-staffordshirski-terier' });
  assert.deepEqual(byId.lagotto_romagnolo.slug, { en: 'lagotto-romagnolo', sl: 'lagotto-romagnolo' });
  assert.deepEqual(byId.alaskan_malamute.slug, { en: 'alaskan-malamute', sl: 'aljaski-malamut' });
  assert.deepEqual(byId.basenji.slug, { en: 'basenji', sl: 'basenji' });
  assert.deepEqual(byId.rat_terrier.slug, { en: 'rat-terrier', sl: 'rat-terier' });
  assert.deepEqual(byId.greater_swiss_mountain_dog.slug, { en: 'greater-swiss-mountain-dog', sl: 'veliki-svicarski-plansarski-pes' });
  assert.deepEqual(byId.shar_pei.slug, { en: 'shar-pei', sl: 'sarpej' });
  assert.deepEqual(byId.brussels_griffon.slug, { en: 'brussels-griffon', sl: 'bruseljski-grifon' });
  assert.deepEqual(byId.irish_setter.slug, { en: 'irish-setter', sl: 'irski-seter' });
  assert.deepEqual(byId.anatolian_shepherd_dog.slug, { en: 'anatolian-shepherd-dog', sl: 'anatolski-ovcar' });
  assert.deepEqual(byId.pekingese.slug, { en: 'pekingese', sl: 'pekinezer' });
  assert.deepEqual(byId.chow_chow.slug, { en: 'chow-chow', sl: 'cau-cau' });
  assert.deepEqual(byId.old_english_sheepdog.slug, { en: 'old-english-sheepdog', sl: 'staroangleski-ovcar' });
  assert.deepEqual(byId.keeshond.slug, { en: 'keeshond', sl: 'keeshond' });
  assert.deepEqual(byId.standard_schnauzer.slug, { en: 'standard-schnauzer', sl: 'srednji-snavcer' });
  assert.deepEqual(byId.coton_de_tulear.slug, { en: 'coton-de-tulear', sl: 'coton-de-tulear' });
  assert.deepEqual(byId.english_setter.slug, { en: 'english-setter', sl: 'angleski-seter' });
  assert.deepEqual(byId.lhasa_apso.slug, { en: 'lhasa-apso', sl: 'lhasa-apso' });
  assert.deepEqual(byId.dogue_de_bordeaux.slug, { en: 'dogue-de-bordeaux', sl: 'bordojska-doga' });
  assert.deepEqual(byId.flat_coated_retriever.slug, { en: 'flat-coated-retriever', sl: 'ravnodlaki-prinasalec' });
  assert.deepEqual(byId.border_terrier.slug, { en: 'border-terrier', sl: 'borderski-terier' });
  assert.deepEqual(byId.leonberger.slug, { en: 'leonberger', sl: 'leonberger' });
  assert.deepEqual(byId.beauceron.slug, { en: 'beauceron', sl: 'beauceron' });
  assert.deepEqual(byId.bouvier_des_flandres.slug, { en: 'bouvier-des-flandres', sl: 'flandrijski-govedar' });
  assert.deepEqual(byId.borzoi.slug, { en: 'borzoi', sl: 'ruski-hrt' });
  assert.deepEqual(byId.japanese_chin.slug, { en: 'japanese-chin', sl: 'japonski-cin' });
  assert.deepEqual(byId.norwich_terrier.slug, { en: 'norwich-terrier', sl: 'norwich-terier' });
  assert.deepEqual(byId.miniature_bull_terrier.slug, { en: 'miniature-bull-terrier', sl: 'miniaturni-bulterier' });
  assert.deepEqual(byId.schipperke.slug, { en: 'schipperke', sl: 'schipperke' });
  assert.deepEqual(byId.belgian_tervuren.slug, { en: 'belgian-tervuren', sl: 'belgijski-ovcar-tervuren' });
  assert.deepEqual(byId.toy_fox_terrier.slug, { en: 'toy-fox-terrier', sl: 'toy-fox-terier' });
  assert.deepEqual(byId.gordon_setter.slug, { en: 'gordon-setter', sl: 'gordonski-seter' });
  assert.deepEqual(byId.afghan_hound.slug, { en: 'afghan-hound', sl: 'afganski-hrt' });
  assert.deepEqual(byId.australian_silky_terrier.slug, { en: 'australian-silky-terrier', sl: 'avstralski-svilnati-terier' });
  assert.deepEqual(byId.parson_russell_terrier.slug, { en: 'parson-russell-terrier', sl: 'parson-russell-terier' });
  assert.deepEqual(byId.wire_fox_terrier.slug, { en: 'wire-fox-terrier', sl: 'ostrodlaki-foksterier' });
  assert.deepEqual(byId.manchester_terrier.slug, { en: 'manchester-terrier', sl: 'manchesterski-terier' });
  assert.deepEqual(byId.tibetan_terrier.slug, { en: 'tibetan-terrier', sl: 'tibetanski-terier' });
  assert.deepEqual(byId.greyhound.slug, { en: 'greyhound', sl: 'angleski-hrt' });
  assert.deepEqual(byId.xoloitzcuintli.slug, { en: 'xoloitzcuintli', sl: 'mehiski-goli-pes' });
  assert.deepEqual(byId.spinone_italiano.slug, { en: 'spinone-italiano', sl: 'italijanski-ostrodlaki-pticar' });
  assert.deepEqual(byId.pointer.slug, { en: 'pointer', sl: 'angleski-pointer' });
  assert.deepEqual(byId.mudi.slug, { en: 'mudi', sl: 'mudi' });
  assert.deepEqual(byId.welsh_terrier.slug, { en: 'welsh-terrier', sl: 'valizanski-terier' });
  assert.deepEqual(byId.norwegian_elkhound.slug, { en: 'norwegian-elkhound', sl: 'norveski-losovec' });
  assert.deepEqual(byId.american_hairless_terrier.slug, { en: 'american-hairless-terrier', sl: 'ameriski-goli-terier' });
  assert.deepEqual(byId.tibetan_spaniel.slug, { en: 'tibetan-spaniel', sl: 'tibetanski-spanjel' });
  assert.deepEqual(byId.black_russian_terrier.slug, { en: 'black-russian-terrier', sl: 'ruski-crni-terier' });
  assert.deepEqual(byId.neapolitan_mastiff.slug, { en: 'neapolitan-mastiff', sl: 'napolitanski-mastif' });
  assert.deepEqual(byId.finnish_lapphund.slug, { en: 'finnish-lapphund', sl: 'finski-laponski-pes' });
  assert.deepEqual(byId.norfolk_terrier.slug, { en: 'norfolk-terrier', sl: 'norfolk-terier' });
  assert.deepEqual(byId.belgian_sheepdog.slug, { en: 'belgian-sheepdog', sl: 'belgijski-ovcar-groenendael' });
  assert.deepEqual(byId.bracco_italiano.slug, { en: 'bracco-italiano', sl: 'italijanski-pticar' });
  assert.deepEqual(byId.german_pinscher.slug, { en: 'german-pinscher', sl: 'nemski-pinc' });
  assert.deepEqual(byId.bedlington_terrier.slug, { en: 'bedlington-terrier', sl: 'bedlington-terier' });
  assert.deepEqual(byId.kerry_blue_terrier.slug, { en: 'kerry-blue-terrier', sl: 'kerry-blue-terier' });
  assert.deepEqual(byId.irish_terrier.slug, { en: 'irish-terrier', sl: 'irski-terier' });
  assert.deepEqual(byId.bluetick_coonhound.slug, { en: 'bluetick-coonhound', sl: 'bluetick-coonhound' });
  assert.deepEqual(byId.welsh_springer_spaniel.slug, { en: 'welsh-springer-spaniel', sl: 'velski-springer-spanjel' });
  assert.deepEqual(byId.smooth_fox_terrier.slug, { en: 'smooth-fox-terrier', sl: 'gladkodlaki-foksterier' });
  assert.deepEqual(byId.bearded_collie.slug, { en: 'bearded-collie', sl: 'bradati-koli' });
  assert.deepEqual(byId.saluki.slug, { en: 'saluki', sl: 'saluki' });
  assert.deepEqual(byId.barbet.slug, { en: 'barbet', sl: 'barbet' });
  assert.deepEqual(byId.icelandic_sheepdog.slug, { en: 'icelandic-sheepdog', sl: 'islandski-ovcar' });
  assert.deepEqual(byId.british_shorthair.slug, { en: 'british-shorthair', sl: 'britanska-kratkodlaka-macka' });
  assert.deepEqual(byId.ragdoll.slug, { en: 'ragdoll', sl: 'ragdoll' });
  // M5-R10-16: "Siberian cat" in EN, so the slug never reads as the Siberian Husky's.
  assert.deepEqual(byId.siberian_cat.slug, { en: 'siberian-cat', sl: 'sibirska-macka' });
  assert.notEqual(byId.siberian_cat.slug.en, byId.siberian_husky.slug.en);
  // M5-R10-17
  assert.deepEqual(byId.norwegian_forest_cat.slug, { en: 'norwegian-forest-cat', sl: 'norveska-gozdna-macka' });
  // M5-R10-18
  assert.deepEqual(byId.bengal.slug, { en: 'bengal', sl: 'bengalska-macka' });
  assert.equal(slugify('Zlati prinašalec'), 'zlati-prinasalec');
});

// David 2026-10-13: the site shows what users really have — availability follows app-release.json.
test('availability is derived from the recorded app release', () => {
  const release = JSON.parse(readFileSync(resolve(ROOT, APP_RELEASE), 'utf8'));
  const released = releasedBreeds(release);
  const built = new Set(breedsFromSpeciesTs(readFileSync(resolve(ROOT, 'mobile/src/modules/species/species.ts'), 'utf8')));
  for (const b of registry.breeds) {
    if (b.availability === 'info_only') continue;
    assert.equal(b.availability, released.has(b.id) ? 'in_app' : 'coming_soon', `${b.id}`);
    // A breed can only be released if it is still in the app on main (no stale "in app").
    if (b.availability === 'in_app') assert.ok(built.has(b.id), `${b.id} released but not in BREED_SPECIES`);
  }
  for (const sp of registry.species) {
    const ours = registry.breeds.filter((b) => b.species === sp.id);
    assert.equal(sp.status === 'available', ours.some((b) => b.availability === 'in_app'), sp.id);
  }
});

test('a newly built breed that is not released yet exports as coming_soon', () => {
  const texts = readInputs();
  const release = JSON.parse(texts.app_release);
  const before = buildRegistry(texts).breeds.find((b) => b.id === 'border_collie');
  assert.equal(before.availability, release.breeds.includes('border_collie') ? 'in_app' : 'coming_soon');
  const unreleased = { ...release, breeds: release.breeds.filter((id) => id !== 'border_collie') };
  const after = buildRegistry({ ...texts, app_release: JSON.stringify(unreleased) });
  assert.equal(after.breeds.find((b) => b.id === 'border_collie').availability, 'coming_soon');
  assert.equal(after.breeds.find((b) => b.id === 'border_collie').game !== null, true, 'coming_soon keeps its game rules');
});

test('app-release.json is validated', () => {
  const texts = readInputs();
  const release = JSON.parse(texts.app_release);
  for (const bad of [{ kind: 'beta' }, { commit: 'main' }, { date: '12.10.2026' }, { breeds: [] }, { breeds: ['mutt', 'mutt'] }]) {
    assert.throws(() => buildRegistry({ ...texts, app_release: JSON.stringify({ ...release, ...bad }) }), /app-release\.json/);
  }
});

test('BREED_SPECIES parser reads the app breed list', () => {
  const src = "export const BREED_SPECIES: Readonly<Record<BreedType, Species>> = {\n  mutt: 'dog',\n  boxer: 'dog',\n  bengal: 'cat',\n};\n";
  assert.deepEqual(breedsFromSpeciesTs(src), ['mutt', 'boxer', 'bengal']);
  assert.throws(() => breedsFromSpeciesTs('export const OTHER = {};'), /BREED_SPECIES not found/);
  assert.throws(() => breedsFromSpeciesTs("export const BREED_SPECIES = {\n  mutt: 'dog',\n  mutt: 'dog',\n};\n"), /duplicate/);
});

test('every fact, health item and tag has a known source; facts come from sourced entries', () => {
  const sources = new Map(registry.sources.map((s) => [s.id, s]));
  for (const s of registry.sources) {
    assert.match(s.url, /^https?:\/\//, `${s.id} url`);
    assert.ok(s.publisher && s.title, `${s.id} publisher/title`);
  }
  const factLists = [
    ...registry.breeds.map((b) => ({ id: b.id, items: [...b.facts, ...b.health], tags: [...b.suitability.suits, ...b.suitability.consider], all: b })),
    ...registry.species.map((s) => ({ id: s.id, items: s.general_facts, tags: [], all: null })),
  ];
  for (const { id, items, tags } of factLists) {
    for (const item of [...items, ...tags]) {
      assert.ok(item.source_ids.length > 0, `${id} ${item.field ?? item.key ?? item.tag} has sources`);
      for (const s of item.source_ids) assert.ok(sources.has(s), `${id} cites ${s}, not in sources[]`);
    }
    for (const item of items) {
      for (const e of entries(item.ref)) {
        assert.equal(typeof e.source_id, 'string', `${item.ref} is sourced`);
        assert.doesNotMatch(String(e.notes ?? ''), /^UNSOURCED/, `${item.ref} is not an UNSOURCED proposal`);
      }
    }
  }
  for (const b of registry.breeds) {
    for (const { node } of cited(b)) {
      for (const s of [...(node.source_ids ?? []), ...(node.basis_source_ids ?? [])]) assert.ok(b.source_ids.includes(s), `${b.id} source_ids misses ${s}`);
    }
    for (const s of cited(registry.species.find((x) => x.id === b.species).general_facts).flatMap(({ node }) => node.source_ids)) {
      assert.ok(b.source_ids.includes(s), `${b.id} source_ids misses species fact source ${s}`);
    }
  }
});

test('no quotes, no hypoallergenic, no statistics in health items', () => {
  const json = JSON.stringify(registry);
  assert.doesNotMatch(json, /"quote"/);
  assert.doesNotMatch(json.toLowerCase(), /hypoallergen/);
  for (const b of registry.breeds) for (const h of b.health) assert.deepEqual(Object.keys(h).sort(), ['confidence', 'key', 'ref', 'source_ids']);
});

test('game values carry a decision or a source; dog step goals = minutes × 100', () => {
  const expected = {
    border_collie: { adult: 12000, senior: 9000, seniorFrom: 118, learning: 2 },
    labrador_retriever: { adult: 9000, senior: 6800, seniorFrom: 118, learning: 1.8 },
    golden_retriever: { adult: 12000, senior: 9000, seniorFrom: 119, learning: 1.9 },
    french_bulldog: { adult: 6000, senior: 4500, seniorFrom: 88, learning: 0.7 },
    german_shepherd: { adult: 12000, senior: 9000, seniorFrom: 93, learning: 1.9 },
    cavalier_king_charles_spaniel: { adult: 6000, senior: 4500, seniorFrom: 90, learning: 1 },
    beagle: { adult: 6000, senior: 4500, seniorFrom: 102, learning: 0.5 },
    standard_poodle: { adult: 6000, senior: 4500, seniorFrom: 108, learning: 2 },
    dachshund: { adult: 6000, senior: 4500, seniorFrom: 108, learning: 1 },
    australian_shepherd: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1 },
    havanese: { adult: 3000, senior: 2300, seniorFrom: 108, learning: 1 },
    west_highland_white_terrier: { adult: 6000, senior: 4500, seniorFrom: 121, learning: 1 },
    bernese_mountain_dog: { adult: 6000, senior: 4500, seniorFrom: 76, learning: 1.5 },
    siberian_husky: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1 },
    rottweiler: { adult: 12000, senior: 9000, seniorFrom: 81, learning: 1.8 },
    bulldog: { adult: 6000, senior: 4500, seniorFrom: 88, learning: 0.5 },
    german_shorthaired_pointer: { adult: 12000, senior: 9000, seniorFrom: 121, learning: 1.5 },
    yorkshire_terrier: { adult: 3000, senior: 2300, seniorFrom: 122, learning: 1.2 },
    cane_corso: { adult: 12000, senior: 9000, seniorFrom: 84, learning: 1.0 },
    pembroke_welsh_corgi: { adult: 6000, senior: 4500, seniorFrom: 108, learning: 1.5 },
    dobermann: { adult: 12000, senior: 9000, seniorFrom: 83, learning: 1.9 },
    boxer: { adult: 12000, senior: 9000, seniorFrom: 102, learning: 1.0 },
    miniature_schnauzer: { adult: 6000, senior: 4500, seniorFrom: 104, learning: 1.5 },
    shih_tzu: { adult: 6000, senior: 4500, seniorFrom: 114, learning: 0.5 },
    great_dane: { adult: 12000, senior: 9000, seniorFrom: 54, learning: 1 },
    pomeranian: { adult: 3000, senior: 2300, seniorFrom: 108, learning: 1.5 },
    boston_terrier: { adult: 6000, senior: 4500, seniorFrom: 90, learning: 1 },
    miniature_american_shepherd: { adult: 6000, senior: 4500, seniorFrom: 108, learning: 1 },
    chihuahua: { adult: 3000, senior: 2300, seniorFrom: 108, learning: 0.7 },
    english_springer_spaniel: { adult: 12000, senior: 9000, seniorFrom: 122, learning: 1.5 },
    shetland_sheepdog: { adult: 6000, senior: 4500, seniorFrom: 90, learning: 1.8 },
    brittany: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1.5 },
    american_cocker_spaniel: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1.5 },
    belgian_malinois: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1.5 },
    basset_hound: { adult: 6000, senior: 4500, seniorFrom: 90, learning: 0.5 },
    hungarian_vizsla: { adult: 12000, senior: 9000, seniorFrom: 108, learning: 1.5 },
    english_cocker_spaniel: { adult: 6000, senior: 4500, seniorFrom: 103, learning: 1.5 },
    maltese: { adult: 3000, senior: 2300, seniorFrom: 108, learning: 0.7 },
    pug: { adult: 6000, senior: 4500, seniorFrom: 104, learning: 0.7 },
    rough_collie: { adult: 6000, senior: 4500, seniorFrom: 108, learning: 1.5 },
    mastiff: { adult: 6000, senior: 4500, seniorFrom: 81, learning: 0.5 },
    shiba_inu: { adult: 6000, senior: 4500, seniorFrom: 131, learning: 1 },
    rhodesian_ridgeback: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1 },
    papillon: { adult: 3000, senior: 2300, seniorFrom: 108, learning: 1.8 },
    portuguese_water_dog: { adult: 6000, senior: 4500, seniorFrom: 90, learning: 1 },
    bichon_frise: { adult: 3000, senior: 2300, seniorFrom: 108, learning: 1 },
    newfoundland: { adult: 6000, senior: 4500, seniorFrom: 99, learning: 1.2 },
    dalmatian: { adult: 12000, senior: 9000, seniorFrom: 119, learning: 1.2 },
    australian_cattle_dog: { adult: 12000, senior: 9000, seniorFrom: 126, learning: 1.8 },
    whippet: { adult: 6000, senior: 4500, seniorFrom: 121, learning: 1 },
    wirehaired_pointing_griffon: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1 },
    chesapeake_bay_retriever: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1.2 },
    samoyed: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1.2 },
    scottish_terrier: { adult: 6000, senior: 4500, seniorFrom: 90, learning: 0.7 },
    weimaraner: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1.5 },
    italian_greyhound: { adult: 6000, senior: 4500, seniorFrom: 108, learning: 0.7 },
    giant_schnauzer: { adult: 12000, senior: 9000, seniorFrom: 108, learning: 1.2 },
    bloodhound: { adult: 12000, senior: 9000, seniorFrom: 61, learning: 0.5 },
    akita: { adult: 12000, senior: 9000, seniorFrom: 89, learning: 1 },
    cardigan_welsh_corgi: { adult: 6000, senior: 4500, seniorFrom: 108, learning: 1.5 },
    german_wirehaired_pointer: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1 },
    saint_bernard: { adult: 6000, senior: 4500, seniorFrom: 63, learning: 0.7 },
    staffordshire_bull_terrier: { adult: 6000, senior: 4500, seniorFrom: 108, learning: 1 },
    airedale_terrier: { adult: 6000, senior: 4500, seniorFrom: 90, learning: 1.2 },
    russell_terrier: { adult: 6000, senior: 4500, seniorFrom: 120, learning: 1 },
    bullmastiff: { adult: 12000, senior: 9000, seniorFrom: 92, learning: 0.7 },
    chinese_crested: { adult: 3000, senior: 2300, seniorFrom: 121, learning: 0.7 },
    nova_scotia_duck_tolling_retriever: { adult: 6000, senior: 4500, seniorFrom: 119, learning: 1 },
    cairn_terrier: { adult: 6000, senior: 4500, seniorFrom: 126, learning: 1.2 },
    bull_terrier: { adult: 6000, senior: 4500, seniorFrom: 90, learning: 0.7 },
    miniature_pinscher: { adult: 3000, senior: 2300, seniorFrom: 108, learning: 1.2 },
    pyrenean_mountain_dog: { adult: 6000, senior: 4500, seniorFrom: 90, learning: 0.7 },
    soft_coated_wheaten_terrier: { adult: 6000, senior: 4500, seniorFrom: 123, learning: 1 },
    irish_wolfhound: { adult: 12000, senior: 9000, seniorFrom: 68, learning: 1 },
    american_staffordshire_terrier: { adult: 6000, senior: 4500, seniorFrom: 113, learning: 1.2 },
    lagotto_romagnolo: { adult: 12000, senior: 9000, seniorFrom: 108, learning: 1.0 },
    alaskan_malamute: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1.0 },
    basenji: { adult: 6000, senior: 4500, seniorFrom: 108, learning: 0.5 },
    rat_terrier: { adult: 3000, senior: 2300, seniorFrom: 108, learning: 1.0 },
    greater_swiss_mountain_dog: { adult: 6000, senior: 4500, seniorFrom: 90, learning: 1.0 },
    shar_pei: { adult: 6000, senior: 4500, seniorFrom: 66, learning: 1.0 },
    brussels_griffon: { adult: 3000, senior: 2300, seniorFrom: 108, learning: 0.7 },
    irish_setter: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1.2 },
    anatolian_shepherd_dog: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1.0 },
    pekingese: { adult: 3000, senior: 2300, seniorFrom: 108, learning: 0.5 },
    chow_chow: { adult: 6000, senior: 4500, seniorFrom: 90, learning: 0.5 },
    old_english_sheepdog: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 0.7 },
    keeshond: { adult: 6000, senior: 4500, seniorFrom: 90, learning: 1.5 },
    standard_schnauzer: { adult: 6000, senior: 4500, seniorFrom: 90, learning: 1.5 },
    coton_de_tulear: { adult: 3000, senior: 2300, seniorFrom: 108, learning: 1.0 },
    english_setter: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1.2 },
    lhasa_apso: { adult: 6000, senior: 4500, seniorFrom: 108, learning: 0.7 },
    dogue_de_bordeaux: { adult: 6000, senior: 4500, seniorFrom: 50, learning: 1.0 },
    flat_coated_retriever: { adult: 12000, senior: 9000, seniorFrom: 105, learning: 1.5 },
    border_terrier: { adult: 6000, senior: 4500, seniorFrom: 128, learning: 1.2 },
    leonberger: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1.0 },
    beauceron: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1.0 },
    bouvier_des_flandres: { adult: 6000, senior: 4500, seniorFrom: 102, learning: 1.2 },
    borzoi: { adult: 6000, senior: 4500, seniorFrom: 90, learning: 0.5 },
    japanese_chin: { adult: 3000, senior: 2300, seniorFrom: 113, learning: 0.7 },
    norwich_terrier: { adult: 6000, senior: 4500, seniorFrom: 90, learning: 1.2 },
    miniature_bull_terrier: { adult: 6000, senior: 4500, seniorFrom: 90, learning: 1 },
    schipperke: { adult: 6000, senior: 4500, seniorFrom: 128, learning: 1.5 },
    belgian_tervuren: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1.5 },
    toy_fox_terrier: { adult: 6000, senior: 4500, seniorFrom: 117, learning: 1 },
    gordon_setter: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1.2 },
    afghan_hound: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 0.5 },
    australian_silky_terrier: { adult: 3000, senior: 2300, seniorFrom: 108, learning: 1.2 },
    parson_russell_terrier: { adult: 6000, senior: 4500, seniorFrom: 108, learning: 1 },
    wire_fox_terrier: { adult: 6000, senior: 4500, seniorFrom: 108, learning: 1 },
    manchester_terrier: { adult: 6000, senior: 4500, seniorFrom: 108, learning: 1.2 },
    tibetan_terrier: { adult: 6000, senior: 4500, seniorFrom: 108, learning: 0.7 },
    greyhound: { adult: 6000, senior: 4500, seniorFrom: 103, learning: 1 },
    xoloitzcuintli: { adult: 2000, senior: 1500, seniorFrom: 117, learning: 1 },
    spinone_italiano: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1 },
    pointer: { adult: 12000, senior: 9000, seniorFrom: 108, learning: 1 },
    mudi: { adult: 6000, senior: 4500, seniorFrom: 90, learning: 1 },
    welsh_terrier: { adult: 6000, senior: 4500, seniorFrom: 108, learning: 1 },
    norwegian_elkhound: { adult: 6000, senior: 4500, seniorFrom: 108, learning: 1.2 },
    american_hairless_terrier: { adult: 2000, senior: 1500, seniorFrom: 126, learning: 1 },
    tibetan_spaniel: { adult: 6000, senior: 4500, seniorFrom: 137, learning: 1 },
    black_russian_terrier: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1 },
    neapolitan_mastiff: { adult: 6000, senior: 4500, seniorFrom: 74, learning: 1 },
    finnish_lapphund: { adult: 6000, senior: 4500, seniorFrom: 108, learning: 1 },
    norfolk_terrier: { adult: 6000, senior: 4500, seniorFrom: 90, learning: 0.7 },
    belgian_sheepdog: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1.5 },
    bracco_italiano: { adult: 12000, senior: 9000, seniorFrom: 99, learning: 1 },
    german_pinscher: { adult: 6000, senior: 4500, seniorFrom: 90, learning: 1 },
    bedlington_terrier: { adult: 6000, senior: 4500, seniorFrom: 123, learning: 1 },
    kerry_blue_terrier: { adult: 6000, senior: 4500, seniorFrom: 112, learning: 1.2 },
    irish_terrier: { adult: 6000, senior: 4500, seniorFrom: 108, learning: 1 },
    bluetick_coonhound: { adult: 4000, senior: 3000, seniorFrom: 99, learning: 1 },
    welsh_springer_spaniel: { adult: 12000, senior: 9000, seniorFrom: 126, learning: 1.2 },
    smooth_fox_terrier: { adult: 6000, senior: 4500, seniorFrom: 108, learning: 1 },
    bearded_collie: { adult: 6000, senior: 4500, seniorFrom: 125, learning: 1.2 },
    saluki: { adult: 12000, senior: 9000, seniorFrom: 90, learning: 1 },
    barbet: { adult: 6000, senior: 4500, seniorFrom: 90, learning: 1 },
    icelandic_sheepdog: { adult: 4000, senior: 3000, seniorFrom: 108, learning: 1 },
  };
  for (const b of registry.breeds) {
    const g = b.game;
    assert.ok(g, `${b.id} has game rules`);
    for (const v of g.values) assert.ok(v.decision || v.basis_source_ids.length > 0, `${b.id} ${v.ref}`);
    assert.deepEqual(g.stages.map((s) => s.stage), ['puppy', 'young', 'adult', 'senior']);
    const e = expected[b.id];
    if (!e) continue;
    assert.deepEqual(g.adult_activity, { kind: 'steps', value: e.adult });
    assert.equal(g.stages[3].activity.value, e.senior);
    assert.equal(g.stages[3].starts.month, e.seniorFrom);
    assert.equal(g.rules.find((r) => r.key === 'learning').params.multiplier, e.learning);
    assert.equal(g.stages[0].activity.cap, e.adult);
  }
  const mc = registry.breeds.find((b) => b.id === 'maine_coon').game;
  assert.deepEqual(mc.adult_activity, { kind: 'play_sessions', value: 2 });
  assert.equal(mc.stages[0].starts.arrival_months, 3);
  assert.equal(mc.rules.find((r) => r.key === 'grooming_rule').params.per_week, 3);
  assert.deepEqual(registry.species[0].free_plan.adult_activity, { kind: 'steps', value: 6000 });
});

test('French Bulldog (M5-R10-03): "up to 1 hour", origin France, puppy cap at 6 months, no statistics', () => {
  const fb = registry.breeds.find((b) => b.id === 'french_bulldog');
  const ex = fb.facts.find((f) => f.field === 'exercise');
  assert.deepEqual([ex.value, ex.qualifier, ex.source_ids], [60, 'up_to', ['S78']]);
  assert.equal(fb.facets.exercise, 'under_1h'); // "up to 1 hour" is not "1–2 hours"
  assert.equal(fb.facets.size, 'small');
  assert.deepEqual(fb.facts.find((f) => f.field === 'fci_standard').value, { number: 101, group: 9, section: 11, origin: 'FR' });
  assert.deepEqual(fb.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(fb.game.stages[1].activity, { kind: 'steps', value: 6000 });
  assert.deepEqual(fb.suitability.consider.map((t) => t.tag), ['brachycephalic_breathing', 'chases_small_pets']);
  assert.deepEqual(fb.health.map((h) => h.key), ['flat_face_breathing', 'heat_stroke_risk', 'skin_fold_ear_problems', 'merle_colour_risk']);
  // The median age at death of a very young 2013 population is not a lifespan; no odds ratio or % anywhere.
  const json = JSON.stringify(fb);
  assert.doesNotMatch(json, /vetcompass_2013_deaths|rfg_grades|boas_diagnosed_prevalence|30\.89|42\.14/);
  assert.deepEqual(fb.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value]), [['median', 9.8], ['more_than', 10]]);
});

test('German Shepherd (M5-R10-04): more than 2 hours, origin Germany, puppy cap at 12 months, no statistics', () => {
  const gs = registry.breeds.find((b) => b.id === 'german_shepherd');
  const ex = gs.facts.find((f) => f.field === 'exercise');
  assert.deepEqual([ex.value, ex.qualifier, ex.source_ids], [120, 'more_than', ['S97']]);
  assert.equal(gs.facets.exercise, 'over_2h');
  assert.equal(gs.facets.size, 'large');
  assert.deepEqual(gs.facts.find((f) => f.field === 'fci_standard').value, { number: 166, group: 1, section: 1, origin: 'DE' });
  assert.deepEqual(gs.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(gs.game.stages[2].activity, { kind: 'steps', value: 12000 });
  assert.ok(gs.suitability.consider.map((t) => t.tag).includes('hips_hind_legs'));
  assert.deepEqual(gs.health.map((h) => h.key), ['hind_leg_conformation', 'hip_elbow_dysplasia', 'degenerative_myelopathy']);
  const json = JSON.stringify(gs);
  assert.doesNotMatch(json, /causes_of_death|common_disorders|16\.3|14\.9|5\.18|4\.76/);
  assert.deepEqual(gs.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value]), [['median', 10.3], ['more_than', 10]]);
});

test('Cavalier King Charles Spaniel (M5-R10-05): up to 1 hour, origin Great Britain, heart / spine chip, no statistics', () => {
  const ck = registry.breeds.find((b) => b.id === 'cavalier_king_charles_spaniel');
  const ex = ck.facts.find((f) => f.field === 'exercise');
  assert.deepEqual([ex.value, ex.qualifier, ex.source_ids], [60, 'up_to', ['S105']]);
  assert.equal(ck.facets.exercise, 'under_1h'); // "up to 1 hour" — same facet as the French Bulldog
  assert.equal(ck.facets.size, 'small');
  assert.deepEqual(ck.facts.find((f) => f.field === 'fci_standard').value, { number: 136, group: 9, section: 7, origin: 'GB' });
  assert.deepEqual(ck.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(ck.game.stages[2].activity, { kind: 'steps', value: 6000 });
  assert.ok(ck.suitability.consider.map((t) => t.tag).includes('heart_and_spine'));
  assert.deepEqual(ck.suitability.suits.map((t) => t.tag), ['apartment', 'family_pet', 'children']);
  assert.deepEqual(ck.health.map((h) => h.key), ['heart_valve_disease', 'chiari_syringomyelia', 'eye_conditions']);
  const json = JSON.stringify(ck);
  assert.doesNotMatch(json, /common_disorders|uk_measured_median|30\.9|10\.5/);
  assert.deepEqual(ck.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value]), [['median', 9.99], ['more_than', 12]]);
});

test('Beagle (M5-R10-06): up to 1 hour (RKC), PDSA weight, FCI group 6, no statistics or measured weight', () => {
  const bg = registry.breeds.find((b) => b.id === 'beagle');
  const ex = bg.facts.filter((f) => f.field === 'exercise');
  assert.deepEqual(ex.map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S113']]]); // the PDSA 90 min stays research only
  assert.equal(bg.facets.exercise, 'under_1h');
  assert.equal(bg.facets.size, 'small');
  assert.deepEqual(bg.facts.find((f) => f.field === 'fci_standard').value, { number: 161, group: 6, section: 1, origin: 'GB' });
  assert.deepEqual(bg.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[[9, 11], ['S115']]]);
  assert.deepEqual(bg.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(bg.game.stages[3].activity, { kind: 'steps', value: 4500 });
  assert.deepEqual(bg.suitability.suits.map((t) => t.tag), ['family_pet']);
  assert.deepEqual(bg.suitability.consider.map((t) => t.tag), ['sheds', 'chews_when_bored']);
  assert.deepEqual(bg.health.map((h) => h.key), ['weight_gain', 'epilepsy', 'back_disc_disease']);
  const json = JSON.stringify(bg);
  assert.doesNotMatch(json, /common_disorders|uk_measured_median|24\.27|17\.78|18\.19|19\.70/);
  assert.deepEqual(bg.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value]), [['median', 11.28], ['more_than', 12]]);
});

test('Standard Poodle (M5-R10-07): up to 1 hour, PDSA weight by sex, FCI group 9 France, no pooled lifespan, never hypoallergenic', () => {
  const sp = registry.breeds.find((b) => b.id === 'standard_poodle');
  const ex = sp.facts.filter((f) => f.field === 'exercise');
  assert.deepEqual(ex.map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S120']]]);
  assert.deepEqual(sp.facets, { size: 'medium', exercise: 'under_1h', grooming: 'daily' }); // RKC "Every day" → daily
  assert.deepEqual(sp.facts.find((f) => f.field === 'fci_standard').value, { number: 172, group: 9, section: 2, origin: 'FR' });
  assert.deepEqual(sp.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [30, 35], female: [21, 32] }, ['S122']]]);
  assert.deepEqual(sp.facts.filter((f) => f.field === 'shedding').map((f) => f.value), ['no']);
  assert.deepEqual(sp.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(sp.game.stages[3].activity, { kind: 'steps', value: 4500 });
  assert.deepEqual(sp.suitability.suits.map((t) => t.tag), ['children', 'large_home', 'other_pets', 'low_shedding']);
  assert.deepEqual(sp.suitability.consider.map((t) => t.tag), ['frequent_grooming']);
  assert.deepEqual(sp.health.map((h) => h.key), ['pra_eye_disease', 'hip_dysplasia', 'bloat_gdv', 'epilepsy']);
  // Only the RKC lower bound — the pooled "Poodle" 14.0 y (all varieties, S123) is research only.
  assert.deepEqual(sp.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value]), [['more_than', 12]]);
  const json = JSON.stringify(sp);
  assert.doesNotMatch(json, /mcmillan_poodle_pooled|hypoallergenic/i);
});

test('every suitability tag has the app wording in EN and SL', () => {
  for (const locale of ['en', 'sl']) {
    for (const tag of Object.keys(registry.suitability_vocabulary)) assert.ok(registry.suitability_labels[locale].tags[tag], `${locale} ${tag}`);
  }
  assert.equal(registry.suitability_labels.sl.suits_title, 'Primerno za:');
  assert.equal(registry.suitability_labels.sl.consider_title, 'Upoštevajte:');
});

test('PHP literal parser: comments, nesting, lists and refusal of non-literals', () => {
  const v = parsePhpReturn(`<?php
    /* block */ return [
      'a' => 'x', // line
      # hash comment
      'b' => [1, 2.5, true, null, "q\\"t"],
      'c' => ['k' => 'it\\'s'],
    ];`);
  assert.deepEqual(v, { a: 'x', b: [1, 2.5, true, null, 'q"t'], c: { k: "it's" } });
  assert.throws(() => parsePhpReturn("<?php return ['a' => env('X')];"), /unsupported token/);
  assert.throws(() => parsePhpReturn("<?php return ['a' => 'x' . 'y'];"), /expected/);
  assert.throws(() => parsePhpReturn('<?php return ["a" => "$x"];'), /interpolation/);
  assert.throws(() => parsePhpReturn("<?php return ['a' => 1, 2];"), /mixed/);
});

test('sources table parser reads every row of both sources.md files', () => {
  for (const key of ['dog_sources', 'cat_sources']) {
    const md = readFileSync(resolve(ROOT, INPUTS[key]), 'utf8');
    const ids = [...md.matchAll(/^\| ([A-Z]\d+) \|/gm)].map((m) => m[1]);
    assert.deepEqual(Object.keys(parseSourcesTable(md)), ids);
  }
});

test('an UNSOURCED value can never become a fact', () => {
  const texts = readInputs();
  const dog = JSON.parse(texts.dog_data);
  dog.labrador_retriever.size_class.source_id = null;
  assert.throws(() => buildRegistry({ ...texts, dog_data: JSON.stringify(dog) }), /UNSOURCED/);
  const cat = JSON.parse(texts.cat_data);
  cat.maine_coon.lifespan.expectancy_at_birth.source_id = null;
  assert.throws(() => buildRegistry({ ...texts, cat_data: JSON.stringify(cat) }), /UNSOURCED/);
});

test('JS parse of breed_suitability.php and breed_colours.php equals PHP itself', { skip: !hasPhp && 'php not installed' }, () => {
  for (const key of ['suitability', 'breed_colours']) {
    const file = resolve(ROOT, INPUTS[key]);
    const viaPhp = JSON.parse(execFileSync('php', ['-r', 'echo json_encode(require $argv[1]);', file], { encoding: 'utf8' }));
    assert.deepEqual(parsePhpReturn(readFileSync(file, 'utf8')), viaPhp, key);
  }
});

test('game numbers equal the seeded breed_stage_params rows', { skip: !(hasPhp && hasVendor) && 'php or backend/vendor missing' }, () => {
  const code = `require $argv[1]; echo json_encode(Database\\Seeders\\BreedStageParamsSeeder::allRows());`;
  const rows = JSON.parse(execFileSync('php', ['-r', code, resolve(ROOT, 'backend/vendor/autoload.php')], { encoding: 'utf8', cwd: resolve(ROOT, 'backend'), maxBuffer: 64 * 1024 * 1024 }));
  const row = (id, stage, key, from = 0) => {
    // breed_configs slug = the register's EN slug (german_shepherd → german-shepherd-dog, M5-R10-04).
    const slug = registry.breeds.find((b) => b.id === id)?.slug.en ?? id.replaceAll('_', '-');
    const r = rows.find((x) => x.breed_slug === slug && x.stage === stage && x.key === key && x.age_from_months === from);
    assert.ok(r, `seeded row ${slug} ${stage} ${key} ${from}`);
    return r.value;
  };
  for (const b of registry.breeds) {
    const g = b.game;
    const [puppy, young, adult, senior] = g.stages;
    assert.equal(row(b.id, 'puppy', 'arrival_age_months'), puppy.starts.arrival_months, `${b.id} arrival`);
    assert.equal(row(b.id, 'young', 'starts_at_months'), young.starts.month, `${b.id} young`);
    assert.equal(row(b.id, 'adult', 'starts_at_months'), adult.starts.month, `${b.id} adult`);
    assert.equal(row(b.id, 'senior', 'starts_at_months'), senior.starts.month, `${b.id} senior`);
    assert.equal(row(b.id, 'young', 'meals_per_day'), young.meals[0].meals);
    assert.equal(row(b.id, 'adult', 'meals_per_day'), adult.meals[0].meals);
    assert.equal(row(b.id, 'senior', 'meals_per_day'), senior.meals[0].meals);
    for (const m of puppy.meals.slice(1)) assert.equal(row(b.id, 'puppy', 'meals_per_day', m.from_months), m.meals);
    if (b.species === 'dog') {
      assert.equal(row(b.id, 'adult', 'exercise_minutes_per_day') * row(b.id, 'all', 'steps_per_exercise_minute'), g.adult_activity.value, `${b.id} adult steps`);
      assert.equal(row(b.id, 'senior', 'exercise_minutes_per_day') * 100, senior.activity.value, `${b.id} senior steps`);
      assert.equal(row(b.id, 'all', 'training_learning_multiplier'), g.rules.find((r) => r.key === 'learning').params.multiplier);
      assert.equal(row(b.id, 'puppy', 'exercise_minutes_per_age_month') * 100, puppy.activity.per_month);
      // M5-R13: both ways for dogs too — a seeded grooming row always has a register rule.
      const dogGroom = g.rules.find((r) => r.key === 'grooming_rule');
      if (dogGroom) assert.equal(row(b.id, 'all', 'grooming_sessions_per_week'), dogGroom.params.per_week, `${b.id} grooming`);
      else assert.ok(!rows.some((x) => x.breed_slug === b.slug.en && x.key === 'grooming_sessions_per_week'), `${b.slug.en}: grooming row without a register rule`);
      // M5-R14 / R15 / R18 / R19 / R20: care tasks both ways (only sourced frequencies).
      const care = g.rules.filter((r) => r.key === 'care_task');
      for (const r of care) assert.deepEqual(row(b.id, 'all', `${r.params.task}_frequency`), [r.params.times, r.params.period_days], `${b.id} ${r.params.task}`);
      assert.equal(rows.filter((x) => x.breed_slug === b.slug.en && x.key.endsWith('_frequency')).length, care.length, `${b.slug.en}: care rows ≠ register rules`);
      assert.equal(rows.some((x) => x.breed_slug === b.slug.en && x.key === 'no_walk_in_heat'), g.rules.some((r) => r.key === 'no_walk_in_heat'), `${b.slug.en}: heat rule`);
    } else {
      assert.equal(row(b.id, 'puppy', 'play_sessions_per_day'), puppy.activity.value);
      assert.equal(row(b.id, 'adult', 'play_sessions_per_day'), adult.activity.value);
      const litter = g.rules.find((r) => r.key === 'litter_rule').params;
      assert.equal(row(b.id, 'adult', 'litter_uses_per_day'), litter.uses);
      assert.equal(row(b.id, 'all', 'litter_scoop_deadline_hours'), litter.scoop_hours);
      assert.equal(row(b.id, 'all', 'litter_full_change_days'), litter.change_days);
      assert.equal(row(b.id, 'all', 'play_min_gap_minutes'), g.rules.find((r) => r.key === 'play_instead_of_steps').params.gap_minutes);
      const groom = g.rules.find((r) => r.key === 'grooming_rule');
      // Both ways: a seeded grooming row always has a register rule (David 2026-10-11).
      if (groom) assert.equal(row(b.id, 'all', 'grooming_sessions_per_week'), groom.params.per_week);
      else {
        const slug = b.slug.en;
        assert.ok(!rows.some((x) => x.breed_slug === slug && x.key === 'grooming_sessions_per_week'), `${slug}: grooming row without a register rule`);
      }
    }
  }
  // Free plans (no page, but their numbers are shown).
  const mutt = rows.find((x) => x.breed_slug === 'mutt' && x.stage === 'adult' && x.key === 'exercise_minutes_per_day');
  assert.equal(mutt.value * 100, registry.species[0].free_plan.adult_activity.value);
  const cat = rows.find((x) => x.breed_slug === 'domestic-cat' && x.stage === 'adult' && x.key === 'play_sessions_per_day');
  assert.equal(cat.value, registry.species[1].free_plan.adult_activity.value);
});

test('the app\'s brushed-cat and brushed-dog lists equal the seeded grooming rows (David 2026-10-11 / 12: nothing forgotten)', { skip: !(hasPhp && hasVendor) && 'php or backend/vendor missing' }, () => {
  const code = `require $argv[1]; echo json_encode(Database\\Seeders\\BreedStageParamsSeeder::allRows());`;
  const rows = JSON.parse(execFileSync('php', ['-r', code, resolve(ROOT, 'backend/vendor/autoload.php')], { encoding: 'utf8', cwd: resolve(ROOT, 'backend'), maxBuffer: 64 * 1024 * 1024 }));
  // Seeded slugs → BreedType values (the German Shepherd's slug is german-shepherd-dog, the Poodle's poodle-standard,
  // the Russell Terrier's jack-russell-terrier — M5-R10-70).
  const slugToBreed = { 'german-shepherd-dog': 'german_shepherd', 'poodle-standard': 'standard_poodle', 'jack-russell-terrier': 'russell_terrier' };
  const seeded = [...new Set(rows.filter((x) => x.key === 'grooming_sessions_per_week').map((x) => slugToBreed[x.breed_slug] ?? x.breed_slug.replaceAll('-', '_')))].sort();
  const species = readFileSync(resolve(ROOT, 'mobile/src/modules/species/species.ts'), 'utf8');
  const list = (name) => {
    const m = new RegExp(`${name}: readonly BreedType\\[\\] = \\[([^\\]]*)\\]`).exec(species);
    assert.ok(m, `${name} not found in mobile species.ts`);
    return [...m[1].matchAll(/'([a-z_]+)'/g)].map((x) => x[1]);
  };
  const cats = list('GROOMING_CAT_BREEDS').sort();
  const dogs = list('GROOMING_DOG_BREEDS').sort();
  assert.deepEqual([...cats, ...dogs].sort(), seeded);
  assert.deepEqual(cats, ['bengal', 'british_shorthair', 'maine_coon', 'norwegian_forest_cat', 'ragdoll', 'siberian_cat']);
  // M5-R13: every dog breed of the app except the mutt, the Border Collie and the hairless Xoloitzcuintli (M5-R10-123) and
  // American Hairless Terrier (M5-R10-129) (no grooming frequency). Counted from BREED_SPECIES, so a new brushed dog breed needs
  // no edit here (was a fixed 92 that went stale).
  const unbrushed = ['mutt', 'border_collie', 'xoloitzcuintli', 'american_hairless_terrier'];
  const dogBreeds = [...species.matchAll(/^  ([a-z_]+): 'dog',$/gm)].map((x) => x[1]);
  assert.equal(dogs.length, dogBreeds.length - unbrushed.length);
  assert.ok(unbrushed.every((b) => dogBreeds.includes(b) && !dogs.includes(b)));
});

// ─── breed portraits (M5-R11, David 2026-10-10: AI photos, labelled) ───

const manifestOf = (portraits) => JSON.stringify({ schema_version: 1, label: 'AI-generated photo', portraits });
const portraitEntry = (over = {}) => ({
  breed: 'labrador_retriever',
  species: 'dog',
  file: 'dog/labrador-retriever.webp',
  width: 1024,
  height: 1024,
  kind: 'ai_photo',
  profile: 'nano_banana_pro',
  prompt_hash: 'sha256:abc',
  generated_at: '2026-10-10T12:00:00+00:00',
  cost_usd: 0.15,
  ...over,
});

test('portraits: every breed has a portrait key; the committed manifest (if any) points at existing files', () => {
  for (const b of registry.breeds) assert.ok('portrait' in b, `${b.id} has portrait`);
  const manifest = resolve(ROOT, PORTRAIT_MANIFEST);
  assert.equal(registry.inputs.portraits.path, PORTRAIT_MANIFEST);
  if (!existsSync(manifest)) {
    assert.equal(registry.inputs.portraits.sha256, null);
    for (const b of registry.breeds) assert.equal(b.portrait, null);
    return;
  }
  for (const [, p] of readPortraitManifest(readFileSync(manifest, 'utf8'))) {
    assert.ok(existsSync(resolve(ROOT, PORTRAITS_DIR, p.file)), `${p.file} exists`);
  }
  for (const [, byColour] of readColourVariants(readFileSync(manifest, 'utf8'))) {
    for (const [, v] of byColour) assert.ok(existsSync(resolve(ROOT, PORTRAITS_DIR, v.file)), `${v.file} exists`);
  }
});

// ─── colour variants (M5-R11-08, David 2026-10-26) — the website's contract ───

const variantEntry = (colour, over = {}) => ({
  breed: 'labrador_retriever',
  species: 'dog',
  colour,
  colour_value: colour,
  file: `dog/labrador-retriever--${colour}.webp`,
  reference: 'dog/labrador-retriever.webp',
  width: 1024,
  height: 1024,
  kind: 'ai_photo',
  profile: 'nano_banana_pro_edit',
  prompt_hash: 'sha256:abc',
  generated_at: '2026-10-26T06:00:00+00:00',
  cost_usd: 0.15,
  ...over,
});
const withVariants = (portraits, variants) => JSON.stringify({ schema_version: 1, label: 'AI-generated photo', portraits, colour_variants: variants });

test('colour variants: the committed Border Collie variants → portrait.colours in breed_colours order, default first', () => {
  const bc = registry.breeds.find((b) => b.id === 'border_collie');
  assert.deepEqual(bc.portrait.colours.map((c) => [c.key, c.file, c.default ?? false]), [
    ['black-white', 'dog/border-collie.webp', true],
    ['tricolour', 'dog/border-collie--tricolour.webp', false],
    ['red-white', 'dog/border-collie--red-white.webp', false],
    ['blue-white', 'dog/border-collie--blue-white.webp', false],
    ['blue-merle-white', 'dog/border-collie--blue-merle-white.webp', false],
    ['red-merle-white', 'dog/border-collie--red-merle-white.webp', false],
    ['sable-white', 'dog/border-collie--sable-white.webp', false],
  ]);
  assert.deepEqual(bc.portrait.colours[0], { key: 'black-white', label: { en: 'Black and white', sl: 'Črno-bel' }, file: 'dog/border-collie.webp', default: true });
  assert.deepEqual(Object.keys(bc.portrait.colours[1]), ['key', 'label', 'file']);
  for (const c of bc.portrait.colours) assert.ok(existsSync(resolve(ROOT, PORTRAITS_DIR, c.file)), `${c.file} exists`);
  // Breeds without committed variants have no `colours` key at all; breeds with variants list each of them.
  const manifest = JSON.parse(readFileSync(resolve(ROOT, PORTRAITS_DIR, 'manifest.json'), 'utf8'));
  const withCommitted = new Set(manifest.colour_variants.map((v) => v.breed));
  for (const b of registry.breeds.filter((x) => x.portrait && !withCommitted.has(x.id))) assert.ok(!('colours' in b.portrait), `${b.id} has no colours`);
  for (const b of registry.breeds.filter((x) => withCommitted.has(x.id))) {
    assert.equal(b.portrait.colours.length, 1 + manifest.colour_variants.filter((v) => v.breed === b.id).length, `${b.id} colours`);
  }
  assert.equal(registry.inputs.breed_colours.path, INPUTS.breed_colours);
});

test('colour variants: only committed colours + the default (manifest colour, else the first colour), labels from breed_colours.php', () => {
  const texts = readInputs();
  const lab = (portrait, variants) => buildRegistry({ ...texts, portraits: withVariants([portrait], variants) }).breeds.find((b) => b.id === 'labrador_retriever').portrait;

  const first = lab(portraitEntry(), [variantEntry('chocolate'), variantEntry('yellow')]);
  assert.deepEqual(first.colours, [
    { key: 'black', label: { en: 'Black', sl: 'Črn' }, file: 'dog/labrador-retriever.webp', default: true },
    { key: 'yellow', label: { en: 'Yellow', sl: 'Rumen' }, file: 'dog/labrador-retriever--yellow.webp' },
    { key: 'chocolate', label: { en: 'Chocolate', sl: 'Čokoladno rjav' }, file: 'dog/labrador-retriever--chocolate.webp' },
  ]);
  assert.deepEqual(lab(portraitEntry({ colour: 'yellow' }), [variantEntry('black')]).colours.map((c) => [c.key, c.default ?? false]), [['black', false], ['yellow', true]]);
  assert.ok(!('colours' in lab(portraitEntry(), [])));

  const reg = buildRegistry({ ...texts, portraits: withVariants([portraitEntry()], [variantEntry('chocolate')]) });
  assert.doesNotMatch(JSON.stringify(reg.breeds), /generated_at|prompt_hash|cost_usd|colour_value/);
  const copies = portraitCopies(reg, '/site/public').filter((c) => c.breed === 'labrador_retriever');
  assert.deepEqual(copies.map((c) => [c.colour ?? null, c.from, c.to]), [
    [null, resolve(ROOT, PORTRAITS_DIR, 'dog/labrador-retriever.webp'), '/site/public/animals/dogs/labrador-retriever.webp'],
    ['chocolate', resolve(ROOT, PORTRAITS_DIR, 'dog/labrador-retriever--chocolate.webp'), '/site/public/animals/dogs/labrador-retriever--chocolate.webp'],
  ]);
});

test('colour variants: a wrong variant fails loudly', () => {
  const texts = readInputs();
  const build = (portraits, variants) => () => buildRegistry({ ...texts, portraits: withVariants(portraits, variants) });
  assert.throws(build([portraitEntry()], [variantEntry('purple')]), /colour purple: not a colour of/);
  assert.throws(build([portraitEntry()], [variantEntry('black')]), /already shows this colour/);
  assert.throws(build([portraitEntry({ colour: 'purple' })], [variantEntry('yellow')]), /portrait colour purple/);
  assert.throws(build([], [variantEntry('yellow')]), /without a default portrait/);
  assert.throws(build([portraitEntry()], [variantEntry('yellow', { file: 'dog/labrador-retriever-yellow.webp' })]), /file must be dog\/labrador-retriever--yellow/);
  assert.throws(build([portraitEntry()], [variantEntry('yellow', { species: 'cat' })]), /species cat, expected dog/);
  assert.throws(build([portraitEntry()], [variantEntry('yellow'), variantEntry('yellow')]), /duplicate colour variant/);
  assert.throws(build([portraitEntry()], [variantEntry('yellow', { breed: 'poodle' })]), /poodle is not a breed of the register/);
  assert.throws(() => buildRegistry({ ...texts, breed_colours: '<?php return [];', portraits: withVariants([portraitEntry()], [variantEntry('yellow')]) }), /no colour list in backend\/config\/breed_colours\.php/);
});

test('portraits: manifest entries become { file, width, height, kind }, missing ones stay null', () => {
  const texts = readInputs();
  const reg = buildRegistry({ ...texts, portraits: manifestOf([portraitEntry(), portraitEntry({ breed: 'maine_coon', species: 'cat', file: 'cat/maine-coon.webp', width: 1200, height: 1200 })]) });
  const byId = Object.fromEntries(reg.breeds.map((b) => [b.id, b]));
  assert.deepEqual(byId.labrador_retriever.portrait, { file: 'labrador-retriever.webp', width: 1024, height: 1024, kind: 'ai_photo' });
  assert.deepEqual(byId.maine_coon.portrait, { file: 'maine-coon.webp', width: 1200, height: 1200, kind: 'ai_photo' });
  assert.equal(byId.border_collie.portrait, null);
  assert.match(reg.inputs.portraits.sha256, /^[0-9a-f]{64}$/);
  // Deterministic: no generated_at / prompt hash / cost leaks into the export.
  assert.doesNotMatch(JSON.stringify(reg.breeds), /generated_at|prompt_hash|cost_usd/);

  const copies = portraitCopies(reg, '/site/public');
  assert.deepEqual(copies.map((c) => [c.breed, c.from, c.to]), [
    ['labrador_retriever', resolve(ROOT, PORTRAITS_DIR, 'dog/labrador-retriever.webp'), '/site/public/animals/dogs/labrador-retriever.webp'],
    ['maine_coon', resolve(ROOT, PORTRAITS_DIR, 'cat/maine-coon.webp'), '/site/public/animals/cats/maine-coon.webp'],
  ]);
});

test('portraits: an older ai_illustration manifest entry is still read and passed through', () => {
  const texts = readInputs();
  const reg = buildRegistry({ ...texts, portraits: manifestOf([portraitEntry({ kind: 'ai_illustration' })]) });
  const lab = reg.breeds.find((b) => b.id === 'labrador_retriever');
  assert.equal(lab.portrait.kind, 'ai_illustration');
});

test('portraits: a wrong manifest fails loudly', () => {
  const texts = readInputs();
  const build = (entries) => () => buildRegistry({ ...texts, portraits: manifestOf(entries) });
  assert.throws(build([portraitEntry({ species: 'cat' })]), /species cat, expected dog/);
  assert.throws(build([portraitEntry({ file: 'dog/labrador.webp' })]), /file must be dog\/labrador-retriever/);
  assert.throws(build([portraitEntry({ file: 'cat/labrador-retriever.webp' })]), /file must be/);
  assert.throws(build([portraitEntry({ kind: 'photo' })]), /unknown kind photo/);
  assert.throws(build([portraitEntry({ width: 0 })]), /width must be a positive integer/);
  assert.throws(build([portraitEntry({ breed: 'poodle' })]), /poodle is not a breed of the register/);
  assert.throws(build([portraitEntry(), portraitEntry()]), /duplicate/);
  assert.throws(() => buildRegistry({ ...texts, portraits: '{"portraits": []}' }), /schema_version 1/);
});

test('portraits: --copy-portraits writes the registry and copies into <dir>/animals/<species slug>/', () => {
  const dir = mkdtempSync(join(tmpdir(), 'portraits-'));
  try {
    const out = join(dir, 'registry.json');
    const res = spawnSync(process.execPath, [resolve(ROOT, 'scripts/export-breed-registry.mjs'), '--out', out, '--copy-portraits', dir], { encoding: 'utf8' });
    assert.equal(res.status, 0, res.stderr);
    assert.equal(readFileSync(out, 'utf8'), renderRegistry());
    const n = portraitCopies(registry, dir).length;
    assert.match(res.stdout, new RegExp(`${n} portrait\\(s\\) copied`));
    assert.match(res.stdout, /copied border_collie blue-white → .*animals\/dogs\/border-collie--blue-white\.webp/);
    for (const c of portraitCopies(registry, dir)) assert.ok(existsSync(c.to), `${c.to} copied`);
    const missing = spawnSync(process.execPath, [resolve(ROOT, 'scripts/export-breed-registry.mjs'), '--out', out, '--copy-portraits', join(dir, 'nope')], { encoding: 'utf8' });
    assert.equal(missing.status, 1);
    assert.match(missing.stderr, /does not exist/);
  } finally {
    rmSync(dir, { recursive: true, force: true });
  }
});

test('Dachshund (M5-R10-08): up to 1 hour, RKC weight, FCI group 4 Germany without a section, back chip, no miniature lifespan', () => {
  const d = registry.breeds.find((b) => b.id === 'dachshund');
  const ex = d.facts.filter((f) => f.field === 'exercise');
  assert.deepEqual(ex.map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S125']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 148, group: 4, section: null, origin: 'DE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[[9, 12], ['S126']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'shedding').map((f) => f.value), ['yes']);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3].activity, { kind: 'steps', value: 4500 });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['back_spine', 'sheds', 'needs_mental_stimulation', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['back_disc_disease']);
  // Only the RKC lower bound — the Miniature Dachshund's 14.0 y (S130) is research only.
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value]), [['more_than', 12]]);
  const json = JSON.stringify(d);
  assert.doesNotMatch(json, /mcmillan_miniature|10-12 times|hypoallergenic/i);
});

test('Australian Shepherd (M5-R10-09): more than 2 hours, PDSA weight, FCI group 1 USA, herding chips, merle-breeding line, no welfare chip', () => {
  const d = registry.breeds.find((b) => b.id === 'australian_shepherd');
  const ex = d.facts.filter((f) => f.field === 'exercise');
  assert.deepEqual(ex.map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S133']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 342, group: 1, section: 1, origin: 'US' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[[18, 29], ['S134']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value]), [['more_than', 10]]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3].activity, { kind: 'steps', value: 9000 });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'needs_mental_stimulation', 'may_herd_children', 'chews_when_bored', 'sheds', 'frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_elbow_dysplasia', 'inherited_eye_disease', 'drug_sensitivity_mdr1', 'merle_to_merle_breeding']);
  const json = JSON.stringify(d);
  // Merle is standard here: never the "not a standard colour" line; no McMillan placeholder, no statistics.
  assert.doesNotMatch(json, /merle_colour_risk|mcmillan_2024|hypoallergenic|odds ratio/i);
});

test('Havanese (M5-R10-10): up to 30 minutes, PDSA weight, FCI group 9 Cuba, low shedding (never hypoallergenic), no Coren rank, no welfare chip', () => {
  const d = registry.breeds.find((b) => b.id === 'havanese');
  const ex = d.facts.filter((f) => f.field === 'exercise');
  assert.deepEqual(ex.map((f) => [f.value, f.qualifier, f.source_ids]), [[30, 'up_to', ['S138']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 250, group: 9, section: 1, origin: 'CU' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[[3, 6], ['S140']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value]), [['more_than', 12]]);
  // 10 min × age reaches the 30-minute cap at 3 months; senior 23 min (22.5 half up).
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 3000, cap_month: 3 });
  assert.deepEqual(d.game.stages[3].activity, { kind: 'steps', value: 2300 });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['apartment', 'family_pet', 'children', 'low_shedding']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['kneecap_luxation', 'pra_and_eyelashes', 'liver_shunt']);
  const json = JSON.stringify(d);
  assert.doesNotMatch(json, /merle|mcmillan_2024|hypoallergenic|odds ratio|23-28 kg/i);
});

test('every dog breed has a Coren rank fact except the explicitly unranked Havanese, Cane Corso, Miniature American Shepherd, Shiba Inu, Portuguese Water Dog, Nova Scotia Duck Tolling Retriever, Lagotto Romagnolo, Rat Terrier, Greater Swiss Mountain Dog, Anatolian Shepherd Dog, Coton de Tulear, Dogue de Bordeaux, Leonberger, Beauceron, Miniature Bull Terrier, Toy Fox Terrier, Parson Russell Terrier and Xoloitzcuintli', () => {
  const unranked = ['havanese', 'cane_corso', 'miniature_american_shepherd', 'shiba_inu', 'portuguese_water_dog', 'nova_scotia_duck_tolling_retriever', 'lagotto_romagnolo', 'rat_terrier', 'greater_swiss_mountain_dog', 'anatolian_shepherd_dog', 'coton_de_tulear', 'dogue_de_bordeaux', 'leonberger', 'beauceron', 'miniature_bull_terrier', 'toy_fox_terrier', 'parson_russell_terrier', 'xoloitzcuintli', 'spinone_italiano', 'mudi',
    // Welsh Terrier: S35 lists it under 'Average' without a readable rank number (M5-R10-127) → no rank fact.
    'welsh_terrier',
    // American Hairless Terrier: not in S35 (re-read 2026-11-20, M5-R10-129).
    'american_hairless_terrier',
    // Black Russian Terrier: unranked (S35 not re-read by name, M5-R10-131 — open for David).
    'black_russian_terrier',
    // Neapolitan Mastiff: not found in S35 (IPFS mirror 2026-11-21, M5-R10-132 — open for David).
    'neapolitan_mastiff',
    // Finnish Lapphund: unranked (S35 not re-read by name, M5-R10-133 — open for David).
    'finnish_lapphund',
    // Bracco Italiano: not ranked (S35 not reachable 2026-11-24; the 2026-11-18 reading had no Bracco, M5-R10-136 — open for David).
    'bracco_italiano',
    // German Pinscher: not in S35 (re-read 2026-11-24: Doberman Pinscher, Affenpinscher, Miniature Pinscher only, M5-R10-137).
    'german_pinscher',
    // Irish Terrier: S35 lists it under 'Average' without a readable rank number (M5-R10-140, Welsh Terrier precedent).
    'irish_terrier',
    // Bluetick Coonhound: not in S35 (only the Black and Tan Coonhound, re-read 2026-11-25, M5-R10-141).
    'bluetick_coonhound',
    // Welsh Springer Spaniel: S35 lists it under 'Above Average' without a readable rank number (M5-R10-142, Irish Terrier precedent).
    'welsh_springer_spaniel',
    // Saluki: S35 (IPFS mirror 2026-11-27) lists it under 'Average' without a readable rank number (M5-R10-145, Welsh Terrier precedent).
    'saluki',
    // Barbet: not in S35 (neither 'Barbet' nor 'French Water Dog', read 2026-11-28, M5-R10-146).
    'barbet',
    // Icelandic Sheepdog: not in S35 (neither 'Icelandic Sheepdog' nor 'Iceland Dog', read 2026-11-28, M5-R10-147).
    'icelandic_sheepdog'];
  for (const b of registry.breeds.filter((x) => x.species === 'dog')) {
    const has = b.facts.some((f) => f.field === 'coren_rank');
    assert.equal(has, !unranked.includes(b.id), `${b.id} coren_rank fact`);
  }
});

test('West Highland White Terrier (M5-R10-11): up to 1 hour, PDSA weight, FCI group 3 GB, VetCompass median, Coren 47, sensitive_skin chip, white only', () => {
  const d = registry.breeds.find((b) => b.id === 'west_highland_white_terrier');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S144']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 85, group: 3, section: 2, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[[6, 9], ['S147']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[[28, 28], ['S142']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 13.4, ['S148']], ['more_than', 12, ['S144']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 47);
  // 10 min × age reaches the 60-minute cap at 6 months; senior 45 min from 121 months.
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3].activity, { kind: 'steps', value: 4500 });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['apartment', 'family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['sensitive_skin', 'sheds', 'frequent_grooming', 'chews_when_bored', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['skin_allergies', 'westie_lung', 'jaw_bone_disorder', 'kneecap_luxation', 'dry_eye']);
  const json = JSON.stringify(d);
  // No VetCompass percentages / CIs, no McMillan placeholder, never "hypoallergenic".
  assert.doesNotMatch(json, /mcmillan_2024|hypoallergenic|odds ratio|95% CI|legg_perthes|wheaten/i);
});

test('Bernese Mountain Dog (M5-R10-12): up to 1 hour, PDSA weight by sex, FCI group 2 CH, RKC "under 10 years" only, Coren 22, shorter_lifespan chip', () => {
  const d = registry.breeds.find((b) => b.id === 'bernese_mountain_dog');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S152']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 45, group: 2, section: 3, origin: 'CH' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [48, 63], female: [42, 53] }, ['S154']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [64, 70], female: [58, 66] }, ['S150']]]);
  // New qualifier less_than (RKC "Lifespan: Under 10 years"); the Swiss median (S156) stays in research.
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['less_than', 10, ['S152']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [18, 24]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 22);
  assert.deepEqual(d.facets, { size: 'large', exercise: 'under_1h', grooming: 'several_weekly' });
  // 10 min × age reaches the 60-minute cap at 6 months; senior 45 min from 76 months.
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3].activity, { kind: 'steps', value: 4500 });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['shorter_lifespan', 'sheds', 'frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['cancer_risk', 'hip_elbow_dysplasia', 'bloat_gdv']);
  const json = JSON.stringify(d);
  // No study percentages, no tier-C McMillan value, never "hypoallergenic".
  assert.doesNotMatch(json, /mcmillan_2024|median_ch|hypoallergenic|odds ratio|95% CI|58\.3|10\.1|8\.4/i);
});

test('Siberian Husky (M5-R10-13): more than 2 hours, FCI weight by sex, FCI group 5 US, RKC "over 10 years", Coren 45, medium-large, secure_fencing chip', () => {
  const d = registry.breeds.find((b) => b.id === 'siberian_husky');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S160']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 270, group: 5, section: 1, origin: 'US' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [20.5, 28], female: [15.5, 23] }, ['S158']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [53.5, 60], female: [50.5, 56] }, ['S158']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S160']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [12, 15]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 45);
  // RKC "Size: Medium-Large" → a new size value.
  assert.deepEqual(d.facets, { size: 'medium_large', exercise: 'over_2h', grooming: 'several_weekly' });
  // 10 min × age reaches the 120-minute cap at 12 months; senior 90 min from 90 months.
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3].activity, { kind: 'steps', value: 9000 });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'secure_fencing', 'chews_when_bored', 'sheds', 'frequent_grooming', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia', 'inherited_eye_disease', 'epilepsy']);
  const json = JSON.stringify(d);
  // No Finnish average, no screening percentages, never "hypoallergenic", never merle.
  assert.doesNotMatch(json, /finland|9\.75|mcmillan_2024|hypoallergenic|odds ratio|merle|brindle|85-95/i);
});

test('British Shorthair (M5-R10-14): paid cat, kitten at 3 months, CFA weight by sex, growth 3–5 years, C14 "British" life expectancy, weekly comb, grooming 1× per week (David 2026-10-11)', () => {
  const bsh = registry.breeds.find((b) => b.id === 'british_shorthair');
  assert.equal(bsh.species, 'cat');
  const fact = (field) => bsh.facts.find((f) => f.field === field);
  assert.deepEqual([fact('weight').value, fact('weight').source_ids], [{ male: [4.1, 7.7], female: [3.2, 5.4] }, ['C27']]);
  assert.deepEqual([fact('growth_end').value, fact('growth_end').source_ids], [[36, 60], ['C27', 'C28']]);
  assert.deepEqual([fact('lifespan').value, fact('lifespan').qualifier, fact('lifespan').source_ids], [9.58, 'expectancy', ['C14']]);
  assert.deepEqual([fact('grooming_frequency').value, fact('grooming_frequency').source_ids], ['at_least_once_a_week', ['C28']]);
  assert.deepEqual(bsh.health, []);
  assert.deepEqual(bsh.suitability, { suits: [], consider: [] });
  // Game: the general cat rules, a pedigree kitten at 3 months, no grooming routine (CAT_SPEC Q8).
  assert.equal(bsh.game.stages[0].starts.arrival_months, 3);
  assert.deepEqual(bsh.game.stages.map((s) => s.starts.month ?? null), [null, 12, 84, 120]);
  assert.deepEqual(bsh.game.adult_activity, { kind: 'play_sessions', value: 2 });
  assert.equal(bsh.game.rules.find((r) => r.key === 'grooming_rule').params.per_week, 1); // David 2026-10-11
  assert.ok(bsh.game.values.some((v) => v.ref === 'cat-data:british_shorthair.arrival_age_kitten' && /pravilo runbooka, M5-R10-14/.test(v.decision)));
  // The cited sources are in the register (C26, the standard, feeds only the AI appearance).
  for (const id of ['C14', 'C27', 'C28']) assert.ok(registry.sources.some((s) => s.id === id), id);
});

// ─── breeder checklist (M5-R11-06) ───────────────────────────────────────────

const checklistData = () => JSON.parse(readFileSync(resolve(ROOT, INPUTS.checklist_data), 'utf8'));

test('checklist: every breed has a status, every species a general list, every K source is a K-id', () => {
  for (const b of registry.breeds) {
    assert.ok(['listed', 'none_recommended', 'not_found', 'not_checked'].includes(b.breeder_checklist.status), b.id);
    for (const t of b.breeder_checklist.tests) {
      assert.ok(['minimum', 'best_practice', 'other_scheme'].includes(t.level), `${b.id}.${t.key}`);
      for (const s of t.source_ids) assert.ok(b.source_ids.includes(s), `${b.id} lists ${s}`);
    }
  }
  for (const sp of registry.species) {
    assert.ok(sp.buyer_checklist.length > 0, sp.id);
    for (const it of sp.buyer_checklist) for (const s of it.source_ids) assert.ok(registry.sources.some((x) => x.id === s), s);
  }
  for (const id of Object.keys(parseSourcesTable(readFileSync(resolve(ROOT, INPUTS.checklist_sources), 'utf8')))) assert.match(id, /^K\d+$/);
});

test('checklist: known answers (vet feedback examples, Westie, British Shorthair)', () => {
  const byId = Object.fromEntries(registry.breeds.map((b) => [b.id, b.breeder_checklist]));
  const keys = (id, level) => byId[id].tests.filter((t) => t.level === level).map((t) => t.key);
  assert.deepEqual(keys('cavalier_king_charles_spaniel', 'minimum'), ['dna_cc_de', 'dna_ef', 'heart_scheme']);
  assert.deepEqual(keys('cavalier_king_charles_spaniel', 'other_scheme'), ['cm_sm_mri']);
  assert.deepEqual(keys('german_shepherd', 'minimum'), ['elbow_scheme', 'hip_scheme']);
  assert.equal(byId.west_highland_white_terrier.status, 'none_recommended');
  assert.deepEqual(byId.west_highland_white_terrier.basis_source_ids, ['S144']);
  assert.equal(byId.british_shorthair.status, 'not_found');
  // two quotes of one source = one source id (microchip by 8 weeks + report within 7 days, both K4)
  const dogGeneral = Object.fromEntries(registry.species.find((s) => s.id === 'dog').buyer_checklist.map((i) => [i.key, i.source_ids]));
  assert.deepEqual(dogGeneral.microchip_registration, ['K4']);
  // national rules carry their country; universal items carry none (M5-R11-06b, international site)
  const dogItems = registry.species.find((s) => s.id === 'dog').buyer_checklist;
  assert.deepEqual(dogItems.filter((i) => i.country === 'SI').map((i) => i.key), ['min_age_puppy_si', 'microchip_registration', 'vaccination_records', 'rabies_vaccination', 'kzs_member_si', 'parents_dna_profile']);
  assert.ok(dogItems.filter((i) => !i.country).every((i) => !i.source_ids.some((s) => ['K3', 'K4', 'K5', 'K6', 'K8', 'K19'].includes(s))), 'universal items cite no Slovenian source');
  const catItems = registry.species.find((s) => s.id === 'cat').buyer_checklist;
  assert.deepEqual(catItems.filter((i) => i.country === 'SI').map((i) => i.key), ['kitten_min_age_si', 'zfds_member_si']);
  assert.ok(catItems.filter((i) => !i.country).every((i) => !i.source_ids.some((s) => ['K3', 'K15'].includes(s))), 'universal cat items cite no Slovenian source');
  assert.deepEqual(dogGeneral.rabies_vaccination, ['K5', 'K19']);
  // minimum first, then best practice, then other schemes
  for (const [id, c] of Object.entries(byId)) {
    const order = c.tests.map((t) => ['minimum', 'best_practice', 'other_scheme'].indexOf(t.level));
    assert.deepEqual(order, [...order].sort((a, b) => a - b), id);
  }
});

test('checklist: a breed without an entry exports as not_checked (a breed run adds it)', () => {
  const texts = readInputs();
  const d = checklistData();
  delete d.breeds.beagle;
  const reg = buildRegistry({ ...texts, checklist_data: JSON.stringify(d) });
  assert.deepEqual(reg.breeds.find((b) => b.id === 'beagle').breeder_checklist, { status: 'not_checked', tests: [], basis_source_ids: [] });
});

test('checklist: wrong data fails loudly', () => {
  const texts = readInputs();
  const build = (mutate) => () => {
    const d = checklistData();
    mutate(d);
    return buildRegistry({ ...texts, checklist_data: JSON.stringify(d) });
  };
  assert.throws(build((d) => { d.breeds.poodle = d.breeds.beagle; }), /poodle is not a breed of the register/);
  assert.throws(build((d) => { d.breeds.beagle.tests[0].source_id = 'K999'; }), /unknown source K999/);
  assert.throws(build((d) => { d.breeds.beagle.tests[0].quote = ''; }), /no quote/);
  assert.throws(build((d) => { d.breeds.beagle.tests[0].level = 'required'; }), /bad level required/);
  assert.throws(build((d) => { d.breeds.beagle.tests.push({ ...d.breeds.beagle.tests[0] }); }), /twice/);
  assert.throws(build((d) => { d.breeds.beagle.tests = []; }), /listed but has no tests/);
  assert.throws(build((d) => { d.breeds.british_shorthair.notes = ''; }), /needs notes/);
  assert.throws(build((d) => { d.general.dog[0].quotes = []; }), /has no source/);
  assert.throws(build((d) => { d.general.dog[0].quotes[0].quote = ' '; }), /no quote/);
  assert.throws(build((d) => { d.general.dog[0].quotes.push({ ...d.general.dog[0].quotes[0] }); }), /repeats a quote/);
  assert.throws(build((d) => { d.general.cat[0].key = d.general.dog[0].key; }), /duplicate key/);
  assert.throws(build((d) => { d.meta.levels = ['minimum']; }), /meta.levels/);
  assert.throws(build((d) => { d.general.dog[0].country = 'Slovenia'; }), /ISO 3166-1/);
  assert.throws(() => buildRegistry({ ...texts, checklist_sources: '| S1 | A | X | Y | https://x.y | z |' }), /in two tables/);
});

test('Ragdoll (M5-R10-15): paid cat, kitten at 3 months, CFA weight by sex, full size at about 4 years, C14 life expectancy, combing once or twice a week, health keys only', () => {
  const rag = registry.breeds.find((b) => b.id === 'ragdoll');
  assert.equal(rag.species, 'cat');
  const fact = (field) => rag.facts.find((f) => f.field === field);
  assert.deepEqual([fact('weight').value, fact('weight').source_ids], [{ male: [6.8, 9.1], female: [4.5, 6.8] }, ['C30']]);
  assert.deepEqual([fact('growth_end').value, fact('growth_end').qualifier, fact('growth_end').source_ids], [48, 'about', ['C30']]);
  assert.deepEqual([fact('lifespan').value, fact('lifespan').qualifier, fact('lifespan').source_ids], [10.31, 'expectancy', ['C14']]);
  assert.deepEqual([fact('grooming_frequency').value, fact('grooming_frequency').source_ids], ['at_least_once_or_twice_a_week', ['C32']]);
  assert.deepEqual(rag.health.map((h) => [h.key, h.source_ids]), [['heart_hcm', ['C32']], ['dental_weight_nail_care', ['C31']]]);
  assert.ok(rag.health.every((h) => !('value' in h)));
  assert.deepEqual(rag.suitability, { suits: [], consider: [] });
  // Game: the general cat rules, a pedigree kitten at 3 months, no grooming routine (CAT_SPEC Q8).
  assert.equal(rag.game.stages[0].starts.arrival_months, 3);
  assert.deepEqual(rag.game.stages.map((s) => s.starts.month ?? null), [null, 12, 84, 120]);
  assert.deepEqual(rag.game.adult_activity, { kind: 'play_sessions', value: 2 });
  assert.equal(rag.game.rules.find((r) => r.key === 'grooming_rule').params.per_week, 2); // David 2026-10-11
  assert.ok(rag.game.values.some((v) => v.ref === 'cat-data:ragdoll.arrival_age_kitten' && /pravilo runbooka, M5-R10-15/.test(v.decision)));
  // No health statistics and no median age at death of the C31 study in the register.
  const json = JSON.stringify(rag);
  assert.doesNotMatch(json, /12\.85|periodontal|odds ratio|hypoallergenic|van pattern/i);
  assert.doesNotMatch(json, /\d+(\.\d+)?\s?%/);
  for (const id of ['C14', 'C30', 'C31', 'C32']) assert.ok(registry.sources.some((s) => s.id === id), id);
});

test('Siberian (M5-R10-16): paid cat, kitten at 3 months, GCCF weight by sex, growth 4–5 years, lifespan 12–15 years, combing at least once a week, health keys only, never hypoallergenic', () => {
  const sib = registry.breeds.find((b) => b.id === 'siberian_cat');
  assert.equal(sib.species, 'cat');
  const fact = (field) => sib.facts.find((f) => f.field === field);
  assert.deepEqual([fact('weight').value, fact('weight').source_ids], [{ male: [7.7, 11.8], female: [5.9, 7.7] }, ['C34']]);
  assert.deepEqual([fact('growth_end').value, fact('growth_end').qualifier, fact('growth_end').source_ids], [[48, 60], 'about', ['C34']]);
  assert.deepEqual([fact('lifespan').value, fact('lifespan').qualifier, fact('lifespan').source_ids], [[12, 15], 'span', ['C34']]);
  assert.deepEqual([fact('grooming_frequency').value, fact('grooming_frequency').source_ids], ['at_least_once_a_week', ['C35']]);
  assert.deepEqual(sib.health.map((h) => [h.key, h.source_ids]), [['heart_hcm', ['C34']], ['dental_weight_care', ['C35']]]);
  assert.ok(sib.health.every((h) => !('value' in h)));
  assert.deepEqual(sib.suitability, { suits: [], consider: [] });
  // Game: the general cat rules, a pedigree kitten at 3 months, brushing 1× a week (PetMD C35, runbook rule).
  assert.equal(sib.game.stages[0].starts.arrival_months, 3);
  assert.deepEqual(sib.game.stages.map((s) => s.starts.month ?? null), [null, 12, 84, 120]);
  assert.deepEqual(sib.game.adult_activity, { kind: 'play_sessions', value: 2 });
  assert.equal(sib.game.rules.find((r) => r.key === 'grooming_rule').params.per_week, 1);
  assert.ok(sib.game.values.some((v) => v.ref === 'cat-data:siberian_cat.arrival_age_kitten' && /pravilo runbooka, M5-R10-16/.test(v.decision)));
  assert.ok(sib.game.values.some((v) => v.ref === 'cat-data:siberian_cat.grooming.game_sessions_per_week' && /pravilo runbooka, M5-R10-16/.test(v.decision)));
  // No health statistics, no allergy promise.
  const json = JSON.stringify(sib);
  assert.doesNotMatch(json, /odds ratio|allerg|neva masquerade|colourpoint/i);
  assert.doesNotMatch(json, /\d+(\.\d+)?\s?%/);
  for (const id of ['C34', 'C35']) assert.ok(registry.sources.some((s) => s.id === id), id);
});

test('Norwegian Forest Cat (M5-R10-17): paid cat, kitten at 3 months, GCCF weight by sex, growth 4–5 years, lifespan 14–16 years, combing at least once a week, health keys only', () => {
  const nfo = registry.breeds.find((b) => b.id === 'norwegian_forest_cat');
  assert.equal(nfo.species, 'cat');
  const fact = (field) => nfo.facts.find((f) => f.field === field);
  assert.deepEqual([fact('weight').value, fact('weight').source_ids], [{ male: [5.4, 7.3], female: [4.1, 5.4] }, ['C37']]);
  assert.deepEqual([fact('growth_end').value, fact('growth_end').qualifier, fact('growth_end').source_ids], [[48, 60], 'about', ['C37']]);
  assert.deepEqual([fact('lifespan').value, fact('lifespan').qualifier, fact('lifespan').source_ids], [[14, 16], 'span', ['C37']]);
  assert.deepEqual([fact('grooming_frequency').value, fact('grooming_frequency').source_ids], ['at_least_once_a_week', ['C38']]);
  assert.deepEqual(nfo.health.map((h) => [h.key, h.source_ids]), [['gsd_iv', ['C37']], ['heart_hcm', ['C38']], ['hip_dysplasia_weight', ['C38']]]);
  assert.ok(nfo.health.every((h) => !('value' in h)));
  assert.deepEqual(nfo.suitability, { suits: [], consider: [] });
  // Game: the general cat rules, a pedigree kitten at 3 months, brushing 1× a week (PetMD C38 / GCCF C37, runbook rule).
  assert.equal(nfo.game.stages[0].starts.arrival_months, 3);
  assert.deepEqual(nfo.game.stages.map((s) => s.starts.month ?? null), [null, 12, 84, 120]);
  assert.deepEqual(nfo.game.adult_activity, { kind: 'play_sessions', value: 2 });
  assert.equal(nfo.game.rules.find((r) => r.key === 'grooming_rule').params.per_week, 1);
  assert.ok(nfo.game.values.some((v) => v.ref === 'cat-data:norwegian_forest_cat.arrival_age_kitten' && /pravilo runbooka, M5-R10-17/.test(v.decision)));
  assert.ok(nfo.game.values.some((v) => v.ref === 'cat-data:norwegian_forest_cat.grooming.game_sessions_per_week' && /pravilo runbooka, M5-R10-17/.test(v.decision)));
  // No health statistics, no allergy promise.
  const json = JSON.stringify(nfo);
  assert.doesNotMatch(json, /odds ratio|allerg|colourpoint/i);
  assert.doesNotMatch(json, /\d+(\.\d+)?\s?%/);
  for (const id of nfo.source_ids) assert.ok(registry.sources.some((s) => s.id === id), id);
});

test('Bengal (M5-R10-18): paid cat, kitten at 3 months, PDSA average weight, growth up to 2 years, C14 life expectancy, brushing once a week, health keys only', () => {
  const ben = registry.breeds.find((b) => b.id === 'bengal');
  assert.equal(ben.species, 'cat');
  const fact = (field) => ben.facts.find((f) => f.field === field);
  assert.deepEqual([fact('weight').value, fact('weight').qualifier, fact('weight').source_ids], [5.5, 'about', ['C44']]);
  assert.deepEqual([fact('growth_end').value, fact('growth_end').qualifier, fact('growth_end').source_ids], [24, 'up_to', ['C46']]);
  assert.deepEqual([fact('lifespan').value, fact('lifespan').qualifier, fact('lifespan').source_ids], [8.51, 'expectancy', ['C14']]);
  assert.deepEqual([fact('grooming_frequency').value, fact('grooming_frequency').source_ids], ['once_a_week', ['C44']]);
  assert.deepEqual(ben.health.map((h) => [h.key, h.source_ids]), [['pra_pk_def', ['C45']], ['heart_hcm', ['C45']], ['kneecap_luxation', ['C44']], ['cancer_risk', ['C45']]]);
  assert.ok(ben.health.every((h) => !('value' in h)));
  assert.deepEqual(ben.suitability, { suits: [], consider: [] });
  // Game: the general cat rules, a pedigree kitten at 3 months, brushing 1× a week (PDSA C44 / PetMD C45, runbook rule).
  assert.equal(ben.game.stages[0].starts.arrival_months, 3);
  assert.deepEqual(ben.game.stages.map((s) => s.starts.month ?? null), [null, 12, 84, 120]);
  assert.deepEqual(ben.game.adult_activity, { kind: 'play_sessions', value: 2 });
  assert.equal(ben.game.rules.find((r) => r.key === 'grooming_rule').params.per_week, 1);
  assert.ok(ben.game.values.some((v) => v.ref === 'cat-data:bengal.arrival_age_kitten' && /pravilo runbooka, M5-R10-18/.test(v.decision)));
  assert.ok(ben.game.values.some((v) => v.ref === 'cat-data:bengal.grooming.game_sessions_per_week' && /pravilo runbooka, M5-R10-18/.test(v.decision)));
  // No health statistics, no allergy promise, never a wild cat.
  const json = JSON.stringify(ben);
  assert.doesNotMatch(json, /odds ratio|allerg|leopard|hybrid/i);
  assert.doesNotMatch(json, /\d+(\.\d+)?\s?%/);
  for (const id of ['C44', 'C45', 'C46']) assert.ok(registry.sources.some((s) => s.id === id), id);
  // Breeder checklist: GCCF Active Register DNA tests (K22).
  assert.equal(ben.breeder_checklist.status, 'listed');
  assert.deepEqual(ben.breeder_checklist.tests.map((t) => [t.key, t.level, t.source_ids]), [['dna_pra_b', 'minimum', ['K22']], ['dna_pk_def', 'minimum', ['K22']]]);
});

test('Rottweiler (M5-R10-19): more than 2 hours, FCI weight by sex, FCI group 2 DE, VetCompass median + RKC "under 10 years", Coren 9, experienced_owner chip', () => {
  const d = registry.breeds.find((b) => b.id === 'rottweiler');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S168']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 147, group: 2, section: 2, origin: 'DE' });
  // FCI gives one weight per sex (dogs 50 kg, bitches about 42 kg).
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [50, 50], female: [42, 42] }, ['S166']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [61, 68], female: [56, 63] }, ['S166']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 9, ['S171']], ['less_than', 10, ['S168']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [18, 24]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 9);
  assert.deepEqual(d.facets, { size: 'large', exercise: 'over_2h', grooming: 'weekly' });
  // 10 min × age reaches the 120-minute cap at 12 months; senior 90 min from 81 months.
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3].activity, { kind: 'steps', value: 9000 });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'experienced_owner', 'hips_hind_legs', 'shorter_lifespan', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_elbow_dysplasia', 'laryngeal_paralysis_polyneuropathy', 'heart_sas', 'cancer_risk', 'inherited_eye_defects']);
  const json = JSON.stringify(d);
  // No VetCompass percentages, no conflicting PDSA band, never "hypoallergenic", never white markings.
  assert.doesNotMatch(json, /mcmillan_2024|lifespan\.pdsa|common_disorders|hypoallergenic|odds ratio|33\.0|7\.46|7\.06|white markings/i);
});

test('Bulldog (M5-R10-20): up to 1 hour, FCI weight by sex, FCI group 2 GB, McMillan median + RKC "under 10 years", Coren 77, flat-face and skin chips', () => {
  const d = registry.breeds.find((b) => b.id === 'bulldog');
  assert.deepEqual(d.name, { en: 'Bulldog', sl: 'Angleški buldog' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S177']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 149, group: 2, section: 2, origin: 'GB' });
  // FCI gives one weight per sex (males 25 kg, females 23 kg); no standard gives a height → PDSA average.
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [25, 25], female: [23, 23] }, ['S175']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[[31, 40], ['S180']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 9.8, ['S54']], ['less_than', 10, ['S177']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [12, 15]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 77);
  assert.deepEqual(d.facets, { size: 'medium', exercise: 'under_1h', grooming: 'weekly' });
  // 10 min × age reaches the 60-minute cap at 6 months; senior 45 min from 88 months.
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3].activity, { kind: 'steps', value: 4500 });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'other_pets']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['brachycephalic_breathing', 'sensitive_skin', 'shorter_lifespan', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['flat_face_breathing', 'heat_stroke_risk', 'skin_fold_infections', 'eyelid_eye_problems', 'hip_elbow_joint_disease']);
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['dna_huu', 'minimum'], ['inbreeding_coi', 'minimum'], ['boas_grading', 'other_scheme']]);
  const json = JSON.stringify(d);
  // No VetCompass percentages, no hazard ratio, no "x14", no 7.2-year death median, never "hypoallergenic", never merle.
  assert.doesNotMatch(json, /vetcompass_2013|common_disorders|hypoallergenic|odds ratio|x14|HR 1\.8|7\.2|merle/i);
});

test('German Shorthaired Pointer (M5-R10-21): more than 2 hours, AKC weight by sex, FCI group 7 DE, McMillan median + PDSA "over 10 years", Coren 17, no welfare chip', () => {
  const d = registry.breeds.find((b) => b.id === 'german_shorthaired_pointer');
  assert.deepEqual(d.name, { en: 'German Shorthaired Pointer', sl: 'Nemški kratkodlaki ptičar' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S187']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 119, group: 7, section: 1, origin: 'DE' });
  // FCI gives no weight → the AKC standard (lb → kg); height from the AKC standard (in → cm).
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [24.9, 31.8], female: [20.4, 27.2] }, ['S186']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [58.4, 63.5], female: [53.3, 58.4] }, ['S186']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 13.4, ['S123']], ['more_than', 10, ['S188']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [12, 15]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 17);
  assert.deepEqual(d.facets, { size: 'large', exercise: 'over_2h', grooming: 'weekly' });
  // 10 min × age reaches the 120-minute cap at 12 months; senior 90 min from 121 months.
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 121 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia_arthritis', 'bloat_gdv', 'bleeding_disorder_vwd', 'heart_muscle_disease', 'itchy_skin_allergy', 'entropion_cherry_eye']);
  // No A/B source names tests for the parents → the general dog checklist only.
  assert.equal(d.breeder_checklist.status, 'not_found');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a docked tail or a disqualifying colour, no CI / counts from the McMillan table.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|docked|lemon|3313|947|13\.3 - 13\.6/i);
});

test('Yorkshire Terrier (M5-R10-22): up to 30 minutes, FCI "up to 3.2 kg", FCI group 3 GB, VetCompass median + RKC "over 12 years", Coren 27, fragile_older_children chip', () => {
  const d = registry.breeds.find((b) => b.id === 'yorkshire_terrier');
  assert.deepEqual(d.name, { en: 'Yorkshire Terrier', sl: 'Yorkshirski terier' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[30, 'up_to', ['S192']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 86, group: 3, section: 4, origin: 'GB' });
  // FCI / RKC give only an upper limit → "up to 3.2 kg" (both sexes); no standard height → PDSA average 20 cm.
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.qualifier, f.source_ids]), [[[3.2, 3.2], 'up_to', ['S190']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[[20, 20], ['S194']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 13.56, ['S195']], ['more_than', 12, ['S192']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [8, 12]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 27);
  assert.deepEqual(d.facets, { size: 'small', exercise: 'under_1h', grooming: 'daily' });
  // 10 min × age reaches the 30-minute cap at 3 months; senior 23 min from 122 months.
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 3000, cap_month: 3 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 122 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 2300 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['apartment', 'low_shedding']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['fragile_older_children', 'frequent_grooming']);
  assert.equal(registry.suitability_labels.en.tags.fragile_older_children, 'fragile bones — better with older children');
  assert.equal(registry.suitability_labels.sl.tags.fragile_older_children, 'krhke kosti — bolje za starejše otroke');
  assert.deepEqual(d.health.map((h) => h.key), ['dental_disease_tooth_brushing', 'kneecap_luxation', 'windpipe_collapse', 'eye_problems_pra_lens_dry_eye', 'liver_shunt']);
  // RKC: "does not have any recommended pre-breeding health screening in place".
  assert.equal(d.breeder_checklist.status, 'none_recommended');
  // A source URL with parentheses must be percent-encoded (the sources.md parser stops at ')').
  assert.match(registry.sources.find((x) => x.id === 'S196').url, /%284%29\.pdf$/);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a docked tail or a non-standard colour, never the heavier pet-population weight.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|docked|merle|fawn|5\.06|11\.30/i);
});

test('Cane Corso (M5-R10-23): about 2 hours (PDSA, no RKC page), FCI weight by sex, FCI group 2 Italy, PDSA "under 10 years", unranked by Coren, not_for_small_children + drools chips', () => {
  const d = registry.breeds.find((b) => b.id === 'cane_corso');
  assert.deepEqual(d.name, { en: 'Cane Corso', sl: 'Cane corso' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'about', ['S199']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 343, group: 2, section: 2, origin: 'IT' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [45, 50], female: [40, 45] }, ['S197']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [64, 68], female: [60, 64] }, ['S197']]]);
  // Only the PDSA band — the international kennel / owner median (S201) stays background for the senior boundary.
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['less_than', 10, ['S199']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank'), undefined);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [18, 24]);
  assert.deepEqual(d.facets, { size: 'large', exercise: 'over_2h', grooming: 'weekly' });
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 84 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'not_for_small_children', 'experienced_owner', 'needs_mental_stimulation', 'shorter_lifespan', 'sheds', 'drools']);
  assert.equal(registry.suitability_labels.en.tags.not_for_small_children, 'large dog — not for homes with small children');
  assert.equal(registry.suitability_labels.sl.tags.not_for_small_children, 'velik pes — ni za dom z majhnimi otroki');
  assert.equal(registry.suitability_labels.en.tags.drools, 'drools — keep a cloth at hand');
  assert.equal(registry.suitability_labels.sl.tags.drools, 'se slini — imejte pri roki krpo');
  assert.deepEqual(d.health.map((h) => h.key), ['hip_elbow_dysplasia', 'bloat_gdv', 'eyelid_problems']);
  // No RKC list (breed not RKC-recognised): PDSA names the hip and elbow x-ray schemes → other_scheme.
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['hip_scheme', 'other_scheme'], ['elbow_scheme', 'other_scheme']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never cropped ears / a docked tail, never the kennel-data median or a percentage.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|docked|cropped|9\.29|6\.98|merle/i);
});

test('Pembroke Welsh Corgi (M5-R10-24): up to 1 hour (RKC), FCI weight by sex, FCI group 1 Great Britain, RKC "over 12 years", Coren 11, herding / shedding / brushing chips', () => {
  const d = registry.breeds.find((b) => b.id === 'pembroke_welsh_corgi');
  assert.deepEqual(d.name, { en: 'Pembroke Welsh Corgi', sl: 'Welsh corgi pembroke' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S204']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 39, group: 1, section: 2, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [10, 12], female: [9, 11] }, ['S202']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [25, 30], female: [25, 30] }, ['S202']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S204']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 11);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [9, 12]);
  assert.deepEqual(d.facets, { size: 'small', exercise: 'under_1h', grooming: 'several_weekly' });
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits, []);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['may_herd_children', 'sheds', 'frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia_arthritis', 'back_disc_disease', 'epilepsy', 'bleeding_disorder_vwd', 'cataracts_lens_luxation']);
  // RKC Best Practice: the BVA/KC hip scheme.
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['hip_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a docked tail or a non-standard colour, never a percentage.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|docked|merle|\d %\)/i);
});

test('Dobermann (M5-R10-25): more than 2 hours (RKC), FCI weight by sex, FCI group 2 Germany, RKC "over 10 years", Coren 5, family / large home / not for small children chips', () => {
  const d = registry.breeds.find((b) => b.id === 'dobermann');
  assert.deepEqual(d.name, { en: 'Dobermann', sl: 'Doberman' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S209']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 143, group: 2, section: 1, origin: 'DE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [40, 45], female: [32, 35] }, ['S207']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [68, 72], female: [63, 68] }, ['S207']]]);
  // Only the RKC band — never the small 2013 VetCompass median (basis of the provisional senior boundary).
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S209']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 5);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [15, 18]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 83 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'not_for_small_children', 'experienced_owner', 'needs_mental_stimulation', 'sheds', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia_arthritis', 'wobbler_syndrome', 'heart_muscle_disease', 'bleeding_disorder_vwd', 'eye_phpv', 'bloat_gdv', 'certain_cancers', 'hypothyroidism']);
  // RKC Good Practice (minimum) vWD1; Best Practice eye test, DINGS2, hips.
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['dna_vwd1', 'minimum'], ['eye_scheme', 'best_practice'], ['dna_dings2', 'best_practice'], ['hip_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // The 2013 median appears only in the senior-boundary decision text (game basis), never as a register fact.
  assert.equal(d.facts.some((f) => f.value === 9.2), false);
  // Never "hypoallergenic", never cropped ears / a docked tail or a non-standard colour, never a percentage.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|docked|cropped|merle|\d %\)/i);
});

test('Boxer (M5-R10-26): more than 2 hours (RKC), RKC standard weight by sex, FCI group 2 section 2 Germany, McMillan median + RKC band, Coren 48, short-face chip, needs_company, brushing 1x a week', () => {
  const d = registry.breeds.find((b) => b.id === 'boxer');
  assert.deepEqual(d.name, { en: 'Boxer', sl: 'Boksar' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S215']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 144, group: 2, section: 2, origin: 'DE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [30, 32], female: [25, 27] }, ['S217']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [57, 63], female: [53, 59] }, ['S217']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 11.3, ['S123']], ['more_than', 10, ['S215']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 48);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 102 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'short_muzzle_breathing', 'not_for_small_children', 'experienced_owner', 'needs_company', 'chews_when_bored', 'sheds', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['short_face_breathing', 'corneal_ulcers', 'skin_folds_allergies', 'heart_cardiomyopathy_aortic_stenosis', 'hip_dysplasia_arthritis', 'epilepsy', 'certain_cancers']);
  // RKC Best Practice only: elbow, eye and hip schemes.
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['elbow_scheme', 'best_practice'], ['eye_scheme', 'best_practice'], ['hip_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // The VetCompass 2023 median and the pet-population weights stay in research.
  assert.equal(d.facts.some((f) => f.value === 10.46), false);
  assert.doesNotMatch(json, /32\.99|27\.56|17\.74|10\.71/);
  // Never "hypoallergenic", never cropped ears / a docked tail or a non-standard colour, never a percentage.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|docked|cropped|merle|\d %\)/i);
});

test('Miniature Schnauzer (M5-R10-27): up to 1 hour (RKC), FCI weight and height for both sexes, FCI group 2 section 1 Germany, VetCompass median + RKC band, Coren 12, apartment / children / low shedding, brushing 3x a week', () => {
  const d = registry.breeds.find((b) => b.id === 'miniature_schnauzer');
  assert.deepEqual(d.name, { en: 'Miniature Schnauzer', sl: 'Pritlikavi šnavcer' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S223']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 183, group: 2, section: 1, origin: 'DE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [4, 8], female: [4, 8] }, ['S221']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [30, 35], female: [30, 35] }, ['S221']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 11.6, ['S227']], ['more_than', 10, ['S223']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 12);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 104 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['apartment', 'children', 'low_shedding']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['dental_disease_care', 'bladder_stones', 'eye_problems_pra_cataracts_dry_eye', 'skin_comedo_allergy']);
  // RKC Best Practice only: MAC DNA test and the eye scheme.
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['dna_mac', 'best_practice'], ['eye_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // The pet-population weights and the VetCompass percentages stay in research.
  assert.doesNotMatch(json, /10\.8 kg|9\.0 kg|17\.4|8\.3%/);
  // Never "hypoallergenic", never cropped ears / a docked tail or a non-standard colour, never a percentage.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|docked|cropped|merle|\d %\)/i);
});

test('Shih Tzu (M5-R10-28): up to 1 hour (RKC), FCI weight for both sexes, PDSA height, FCI group 9 section 5 Tibet (China), VetCompass median + RKC band, Coren 70, short-muzzle chip, brushing every day', () => {
  const d = registry.breeds.find((b) => b.id === 'shih_tzu');
  assert.deepEqual(d.name, { en: 'Shih Tzu', sl: 'Shih tzu' });
  // Colour variants (backfill 2026-11-17) are covered by the generic colour-variant test.
  const { colours: _colours, ...portrait } = d.portrait;
  assert.deepEqual(portrait, { file: 'shih-tzu.webp', width: 1024, height: 1024, kind: 'ai_photo' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S231']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 208, group: 9, section: 5, origin: 'CN-XZ' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [4.5, 8], female: [4.5, 8] }, ['S229']]]);
  // The FCI gives only an upper bound (not more than 27 cm) → the PDSA average is shown.
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[[27, 27], ['S233']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 12.7, ['S234']], ['more_than', 10, ['S231']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 70);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 114 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['apartment', 'family_pet', 'first_time_owner']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['frequent_grooming', 'short_muzzle_breathing']);
  assert.deepEqual(d.health.map((h) => h.key), ['shorter_face_boas', 'dental_disease_care', 'eye_problems_dry_eye_cataracts_pra_retina']);
  // RKC: no additional health screening schemes or DNA tests.
  // RKC "Sheds: No" vs PDSA seasonal shedding → no shedding fact.
  assert.equal(d.facts.some((f) => f.field === 'shedding'), false);
  assert.equal(d.breeder_checklist.status, 'none_recommended');
  assert.deepEqual(d.breeder_checklist.tests, []);
  const json = JSON.stringify(d);
  // The pet-population weight and the VetCompass percentages stay in research.
  assert.doesNotMatch(json, /7\.9 kg|11,082|9\.5%/);
  // Never "hypoallergenic", never merle, never a percentage.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|merle|\d %\)/i);
});

test('Great Dane (M5-R10-29): more than 2 hours (RKC), PDSA weight for both sexes, FCI height, FCI group 2 section 2 Germany, only the RKC lifespan band, Coren 48, welfare chips incl. the new eyelid_problems, brushing once a week', () => {
  const d = registry.breeds.find((b) => b.id === 'great_dane');
  assert.deepEqual(d.name, { en: 'Great Dane', sl: 'Nemška doga' });
  assert.equal(d.facets.size, 'giant');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S241']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 235, group: 2, section: 2, origin: 'DE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [46, 54], female: [46, 54] }, ['S243']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [80, 90], female: [72, 84] }, ['S239']]]);
  // The VetCompass median from only 23 deaths is not exported (Dobermann precedent) — only the RKC band.
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['less_than', 10, ['S241']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 48);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 54 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'not_for_small_children', 'shorter_lifespan', 'hips_hind_legs', 'eyelid_problems', 'chews_when_bored', 'sheds', 'drools', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['bloat_gdv', 'hip_elbow_dysplasia', 'eyelid_problems', 'heart_muscle_disease', 'wobbler_syndrome', 'certain_cancers']);
  // RKC Best Practice: the IMGD DNA test (new key) and the elbow, eye and hip schemes.
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['dna_imgd', 'best_practice'], ['elbow_scheme', 'best_practice'], ['eye_scheme', 'best_practice'], ['hip_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // The small-sample median is no lifespan fact (only the game decision names it) and its death count stays in research.
  assert.equal(d.facts.filter((f) => f.field === 'lifespan' && f.qualifier === 'median').length, 0);
  assert.doesNotMatch(json, /23 deaths/);
  // Never "hypoallergenic", never merle, never a percentage.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|merle|\d %\)/i);
});

test('Pomeranian (M5-R10-30): up to 30 minutes (RKC), RKC weight per sex, FCI height, FCI group 5 section 4 Germany, RKC lifespan band, Coren 23, new older_children chip, no welfare chip, brushing 3× a week', () => {
  const d = registry.breeds.find((b) => b.id === 'pomeranian');
  assert.deepEqual(d.name, { en: 'Pomeranian', sl: 'Pomeranec' });
  assert.equal(d.facets.size, 'small');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[30, 'up_to', ['S247']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 97, group: 5, section: 4, origin: 'DE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [1.8, 2], female: [2, 2.5] }, ['S249']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [18, 24], female: [18, 24] }, ['S246']]]);
  // No McMillan 2024 / VetCompass value reachable — only the RKC band (the 12.2 y via Wikipedia stays in research).
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S247']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 23);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 3000, cap_month: 3 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 2300 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['apartment', 'family_pet', 'other_pets']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['older_children', 'frequent_grooming', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['kneecap_luxation', 'windpipe_collapse_breathing', 'eye_problems_pra_cataracts_entropion', 'elbow_dysplasia_arthritis', 'cm_sm_screening', 'hypothyroidism']);
  // RKC Best Practice: CM/SM screening and the eye scheme (existing keys).
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['cm_sm_mri', 'best_practice'], ['eye_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  assert.doesNotMatch(json, /12\.2/);
  // Never "hypoallergenic", never merle, never a percentage.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|merle|\d %\)/i);
});

test('Boston Terrier (M5-R10-31): up to 1 hour (RKC), PDSA weight and height, FCI group 9 section 11 USA, RKC lifespan band, Coren 54, flat-faced welfare chip, no shedding fact, brushing 1× a week', () => {
  const d = registry.breeds.find((b) => b.id === 'boston_terrier');
  assert.deepEqual(d.name, { en: 'Boston Terrier', sl: 'Bostonski terier' });
  assert.equal(d.facets.size, 'small');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S255']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 140, group: 9, section: 11, origin: 'US' });
  // FCI / RKC give weight classes only (the lightest has no lower bound) → the PDSA average range.
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [7, 11], female: [7, 11] }, ['S259']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[[38, 43], ['S259']]]);
  // No McMillan 2024 / VetCompass value reachable — only the RKC band (the 11.8 y via Wikipedia stays in research).
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S255']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 54);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['apartment', 'family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['brachycephalic_breathing', 'needs_company']);
  // RKC "Sheds: Yes" and AKC "shed minimally" disagree → no shedding fact and no chip.
  assert.equal(d.facts.filter((f) => f.field === 'shedding').length, 0);
  assert.deepEqual(d.health.map((h) => h.key), ['flat_face_breathing', 'heat_stroke_risk', 'prominent_eyes_injury_dry_eye']);
  // The RKC lists no pre-breeding test for the breed → not_found (German Shorthaired Pointer precedent).
  assert.equal(d.breeder_checklist.status, 'not_found');
  const json = JSON.stringify(d);
  assert.doesNotMatch(json, /11\.8/);
  // Never "hypoallergenic", never merle, never a percentage.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|merle|\d %\)/i);
});

test('Miniature American Shepherd (M5-R10-32): at least 1 hour (PetMD, game value), AKC weight chart, FCI height and group 1 section 1 USA, PetMD lifespan range, not ranked by Coren, no welfare chip, no frequent_grooming chip (sources conflict), FCI size small, brushing 2× a week', () => {
  const d = registry.breeds.find((b) => b.id === 'miniature_american_shepherd');
  assert.deepEqual(d.name, { en: 'Miniature American Shepherd', sl: 'Mali ameriški ovčar' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'small');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'at_least', ['S269']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 367, group: 1, section: 1, origin: 'US' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [9.1, 18.1], female: [9.1, 18.1] }, ['S268']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [35.5, 46], female: [33, 43.5] }, ['S265']]]);
  // No McMillan 2024 / VetCompass / RKC value — the PetMD range (the senior boundary from it is Claude's suggestion).
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['span', [12, 13], ['S269']]]);
  assert.equal(d.facts.filter((f) => f.field === 'coren_rank').length, 0);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children', 'other_pets']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['needs_mental_stimulation', 'may_herd_children', 'needs_company', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['drug_sensitivity_mdr1', 'inherited_eye_disease', 'hip_dysplasia', 'kneecap_luxation']);
  // The RKC lists no test for the breed; PetMD names the parents' tests → other_scheme (Cane Corso precedent).
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['dna_mdr1', 'other_scheme'], ['eye_scheme', 'other_scheme'], ['hip_scheme', 'other_scheme'], ['patella_scheme', 'other_scheme']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage; the Wikipedia lifespan (tier C) stays in research.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|13–15/i);
});

test('Chihuahua (M5-R10-33): up to 30 minutes (RKC Smooth Coat), KC / PDSA weight, PDSA height, FCI group 9 section 6 Mexico, RKC "over 12 years" (never the young-population VetCompass median), Coren 67, no welfare chip, brushing 1× a week', () => {
  const d = registry.breeds.find((b) => b.id === 'chihuahua');
  assert.deepEqual(d.name, { en: 'Chihuahua', sl: 'Čivava' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'small');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[30, 'up_to', ['S275']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 218, group: 9, section: 6, origin: 'MX' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [1.8, 2.7], female: [1.8, 2.7] }, ['S274']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [12, 20], female: [12, 20] }, ['S277']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S275']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 67);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 3000, cap_month: 3 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 2300 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['apartment', 'other_pets']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['older_children', 'needs_company', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['kneecap_luxation', 'hip_dysplasia_arthritis', 'legg_perthes', 'hydrocephalus', 'eye_problems_dry_eye_entropion_lens_luxation', 'heart_valve_screening', 'windpipe_collapse_breathing', 'cm_sm_screening', 'dental_weight_problems']);
  // RKC best practice (CM/SM, eyes) + the PDSA's parent checks (hips, heart, kneecaps) as other_scheme.
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['cm_sm_mri', 'best_practice'], ['eye_scheme', 'best_practice'], ['hip_scheme', 'other_scheme'], ['heart_scheme', 'other_scheme'], ['patella_scheme', 'other_scheme']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage; the VetCompass median of a young population (8.2 y) stays in research.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|8\.2 y|"8\.2"/i);
  assert.ok(!d.facts.some((f) => f.field === 'lifespan' && f.value === 8.2));
});

test('English Springer Spaniel (M5-R10-34): more than 2 hours (RKC), PDSA weight, KC height, FCI group 8 section 2 Great Britain, McMillan 2024 median + RKC "over 10 years", Coren 13, no welfare chip, brushing 2× a week', () => {
  const d = registry.breeds.find((b) => b.id === 'english_springer_spaniel');
  assert.deepEqual(d.name, { en: 'English Springer Spaniel', sl: 'Angleški springer španjel' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'medium');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S284']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 125, group: 8, section: 2, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [18, 23], female: [18, 23] }, ['S285']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [51, 51], female: [51, 51] }, ['S282']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 13.5, ['S123']], ['more_than', 10, ['S284']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 13);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 122 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'children', 'other_pets']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'needs_company', 'sheds', 'frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_elbow_dysplasia', 'pra_eye_disease', 'ear_infections_long_ears']);
  // RKC Good Practice (elbows, eyes, hips) = minimum; five DNA tests = best practice.
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['elbow_scheme', 'minimum'], ['eye_scheme', 'minimum'], ['hip_scheme', 'minimum'], ['dna_ams', 'best_practice'], ['dna_dams', 'best_practice'], ['dna_fuco', 'best_practice'], ['dna_pfk', 'best_practice'], ['dna_pra_cord1', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage; the Teng 2022 life expectancy (11.9 y, a mean) stays in research.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|11\.9/i);
});

test('Shetland Sheepdog (M5-R10-35): up to 1 hour (RKC), AKC weight, FCI height, FCI group 1 section 1 Great Britain, RKC "over 10 years", Coren 6, no welfare chip, brushing every day', () => {
  const d = registry.breeds.find((b) => b.id === 'shetland_sheepdog');
  assert.deepEqual(d.name, { en: 'Shetland Sheepdog', sl: 'Šetlandski ovčar' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'small');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S291']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 88, group: 1, section: 1, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [6.8, 11.3], female: [6.8, 11.3] }, ['S294']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [37, 37], female: [35.5, 35.5] }, ['S290']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S291']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 6);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['needs_mental_stimulation', 'may_herd_children', 'frequent_grooming', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['collie_eye_pra', 'hip_dysplasia_arthritis', 'bleeding_disorder_vwd', 'drug_sensitivity_mdr1']);
  // RKC Good Practice (genetic diversity, eyes) = minimum; DNA tests, elbows and hips = best practice.
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum'], ['eye_scheme', 'minimum'], ['dna_cea', 'best_practice'], ['dna_mdr1', 'best_practice'], ['dna_bbs2_pra', 'best_practice'], ['dna_cnga1_pra', 'best_practice'], ['dna_vwd3', 'best_practice'], ['elbow_scheme', 'best_practice'], ['hip_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage; the McMillan figure via Wikipedia (13.4 y, tier C) stays in research.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|13\.4/i);
});

test('Brittany (M5-R10-36): more than 2 hours (RKC), AKC standard weight, RKC height, FCI group 7 France, RKC "over 10 years", Coren 19, no welfare chip, brushing 1× a week', () => {
  const d = registry.breeds.find((b) => b.id === 'brittany');
  assert.deepEqual(d.name, { en: 'Brittany', sl: 'Bretonski ptičar' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'medium');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S298']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 95, group: 7, section: 1, origin: 'FR' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [13.6, 18.1], female: [13.6, 18.1] }, ['S300']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [48, 51], female: [47, 50] }, ['S299']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S298']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 19);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'needs_mental_stimulation', 'needs_company', 'sheds', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia_arthritis', 'epilepsy', 'hypothyroidism', 'cataracts']);
  // The RKC lists no test for the Brittany (breed page and Health Standard) → nothing guessed.
  assert.equal(d.breeder_checklist.status, 'not_found');
  assert.deepEqual(d.breeder_checklist.tests, []);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage; the PetMD lifespan (12–14 y) stays in research.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|12–14/i);
});

test('American Cocker Spaniel (M5-R10-37): more than 2 hours (RKC), AKC article weight, AKC ideal height, FCI group 8 USA, RKC "over 10 years", Coren 20, no welfare chip, brushing every day', () => {
  const d = registry.breeds.find((b) => b.id === 'american_cocker_spaniel');
  assert.deepEqual(d.name, { en: 'American Cocker Spaniel', sl: 'Ameriški koker španjel' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'small');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S305']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 167, group: 8, section: 2, origin: 'US' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [9.1, 13.6], female: [9.1, 13.6] }, ['S308']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [38.1, 39.4], female: [35.6, 36.8] }, ['S307']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S305']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 20);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children', 'other_pets']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['frequent_grooming', 'food_motivated_weight', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['ear_infections_long_ears', 'hip_dysplasia_arthritis', 'bleeding_disorder_vwd', 'pra_eye_disease']);
  // RKC breed page: Good Practice genetic diversity + eye scheme, Best Practice DNA prcd-PRA + hip scheme.
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum'], ['eye_scheme', 'minimum'], ['dna_prcd_pra', 'best_practice'], ['hip_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage; the McMillan figure via Wikipedia (13.3 y, tier C) stays in research.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|13\.3/i);
});

test('Belgian Malinois (M5-R10-38): more than 2 hours (RKC), FCI weight and height, FCI group 1 Belgium, RKC "over 10 years", Coren 22, no welfare chip, no family chip', () => {
  const d = registry.breeds.find((b) => b.id === 'belgian_malinois');
  assert.deepEqual(d.name, { en: 'Belgian Malinois', sl: 'Belgijski ovčar malinois' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'medium_large');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S314']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 15, group: 1, section: 1, origin: 'BE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [25, 30], female: [20, 25] }, ['S313']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [60, 66], female: [56, 62] }, ['S313']], [{ male: [61, 66], female: [56, 61] }, ['S315']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S314']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 22);
  // RKC "Coat length: Medium" contradicts the standards' short coat → not exported.
  assert.equal(d.facts.find((f) => f.field === 'coat'), undefined);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'experienced_owner', 'not_for_small_children', 'may_herd_children', 'needs_mental_stimulation', 'needs_company', 'sheds', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_elbow_joint_disease', 'cataracts', 'pra_inherited_blindness']);
  // The RKC page shows no named test → the general dog checklist only.
  assert.equal(d.breeder_checklist.status, 'not_found');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage; the McMillan figure via Wikipedia (12 y, tier C) stays in research.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|life expectancy of 12/i);
});

test('Basset Hound (M5-R10-39): up to 1 hour (RKC), PDSA weight, FCI height, FCI group 6 Great Britain, RKC "over 10 years", Coren 71, welfare health keys, POAG DNA test', () => {
  const d = registry.breeds.find((b) => b.id === 'basset_hound');
  assert.deepEqual(d.name, { en: 'Basset Hound', sl: 'Baset' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'medium_large');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S321']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 163, group: 6, section: 1, origin: 'GB' });
  // FCI gives no weight → PDSA (one range for both sexes); FCI height only (the AKC article gives only an upper bound).
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [18, 27], female: [18, 27] }, ['S323']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [33, 38], female: [33, 38] }, ['S320']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S321']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 71);
  assert.equal(d.facts.find((f) => f.field === 'food_motivated').value, true);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['eyelid_problems', 'sensitive_skin', 'food_motivated_weight', 'needs_company', 'sheds', 'drools']);
  assert.deepEqual(d.health.map((h) => h.key), ['eyelids_turned', 'glaucoma_poag', 'skin_fold_dermatitis', 'bloat_gdv', 'back_disc_disease', 'ear_infections_long_ears', 'weight_gain']);
  // RKC POAG DNA testing scheme (K23) → other_scheme.
  assert.equal(d.breeder_checklist.status, 'listed');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage; the McMillan figure via Wikipedia (12.5 y, tier C) and the
  // glaucoma prevalence stay in research.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|life expectancy of 12|5\.44/i);
});

test('Hungarian Vizsla (M5-R10-40): more than 2 hours (RKC), PDSA weight, FCI + AKC height, FCI group 7 Hungary, RKC "over 12 years", Coren 25, no welfare chip, hip / elbow screening', () => {
  const d = registry.breeds.find((b) => b.id === 'hungarian_vizsla');
  assert.deepEqual(d.name, { en: 'Hungarian Vizsla', sl: 'Madžarski kratkodlaki ptičar' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'large');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S328']]]);
  // A new FCI origin (Hungary).
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 57, group: 7, section: 1, origin: 'HU' });
  // FCI / AKC give no weight → PDSA (one range for both sexes).
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [20, 30], female: [20, 30] }, ['S329']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => f.source_ids[0]), ['S327', 'S331']);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S328']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 25);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'experienced_owner', 'not_for_small_children', 'needs_company', 'sheds', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia_arthritis', 'entropion', 'epilepsy', 'autoimmune_conditions', 'certain_cancers', 'hypothyroidism', 'bloat_gdv', 'ear_infections_prone']);
  // RKC: hip and elbow screening are Assured Breeders Scheme requirements → other_scheme.
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['hip_scheme', 'other_scheme'], ['elbow_scheme', 'other_scheme']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage; the McMillan figure via Wikipedia (13.5 y, tier C) stays in research.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|life expectancy of 13/i);
});

test('English Cocker Spaniel (M5-R10-41): up to 1 hour (RKC), PDSA weight, FCI + AKC height, FCI group 8 Great Britain, VetCompass median, Coren 18, no welfare chip, RKC tests', () => {
  const d = registry.breeds.find((b) => b.id === 'english_cocker_spaniel');
  assert.deepEqual(d.name, { en: 'English Cocker Spaniel', sl: 'Angleški koker španjel' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'small');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S337']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 5, group: 8, section: 2, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [13, 14.5], female: [13, 14.5] }, ['S339']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => f.source_ids[0]), ['S336', 'S343']);
  // VetCompass breed median (Engdahl 2023, S342) first, then the RKC band.
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 11.44, ['S342']], ['more_than', 10, ['S337']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 18);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 103 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children', 'other_pets']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['frequent_grooming', 'food_motivated_weight', 'chews_when_bored', 'needs_company', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia_arthritis', 'itchy_skin_allergy', 'ear_infections_prone', 'pra_eye_disease', 'familial_nephropathy', 'autoimmune_conditions']);
  // RKC Good Practice (minimum) and Best Practice tests; new keys dna_aon and dna_fn.
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum'], ['dna_ams', 'minimum'], ['dna_prcd_pra', 'minimum'], ['hip_scheme', 'minimum'], ['dna_aon', 'best_practice'], ['dna_fn', 'best_practice'], ['eye_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage; the VetCompass prevalence figures stay in research.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|20\.97|9\.88/i);
});

test('Maltese (M5-R10-42): up to 30 minutes (RKC), FCI weight + height, FCI group 9 Italy, RKC "over 12 years", Coren 59, no welfare chip, never hypoallergenic, RKC eye scheme', () => {
  const d = registry.breeds.find((b) => b.id === 'maltese');
  assert.deepEqual(d.name, { en: 'Maltese', sl: 'Maltežan' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'small');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[30, 'up_to', ['S347']]]);
  // FCI patronage country Italy (origin: Central Mediterranean Area).
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 65, group: 9, section: 1, origin: 'IT' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [3, 4], female: [3, 4] }, ['S346']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => f.source_ids[0]), ['S346']);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S347']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 59);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 3000, cap_month: 3 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 2300 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['apartment', 'low_shedding']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['frequent_grooming', 'needs_company']);
  assert.deepEqual(d.health.map((h) => h.key), ['kneecap_luxation', 'liver_shunt', 'heart_disease_pda', 'chiari_malformation', 'hydrocephalus', 'cataracts_entropion', 'periodontal_daily_brushing']);
  // RKC Best Practice only: the eye scheme.
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['eye_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage; the McMillan figure via Wikipedia (13.1 y, tier C) stays in research.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|life expectancy of 13/i);
});

test('Pug (M5-R10-43): up to 1 hour (RKC), FCI weight, PDSA height, FCI group 9 Great Britain, McMillan 11.6 y + RKC "over 10 years", Coren 57, flat-face and skin chips, RKC breed club tests + RFGS', () => {
  const d = registry.breeds.find((b) => b.id === 'pug');
  assert.deepEqual(d.name, { en: 'Pug', sl: 'Mops' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'small');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S355']]]);
  // FCI patronage country Great Britain (origin: China).
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 253, group: 9, section: 11, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [6.3, 8.1], female: [6.3, 8.1] }, ['S354']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => f.source_ids[0]), ['S357']);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 11.6, ['S54']], ['more_than', 10, ['S355']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 57);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 104 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['apartment', 'children', 'other_pets']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['brachycephalic_breathing', 'sensitive_skin', 'food_motivated_weight', 'needs_company', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['flat_face_breathing', 'heat_stroke_risk', 'skin_fold_infections', 'eye_problems_shallow_sockets', 'kneecap_luxation', 'weight_gain']);
  // RKC 'Important' list (all breeders) = minimum; the Respiratory Function Grading Scheme from Cambridge (K24).
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [
    ['inbreeding_coi', 'minimum'], ['patella_scheme', 'minimum'], ['breed_health_scheme', 'minimum'], ['hemivertebrae_scheme', 'minimum'], ['boas_grading', 'other_scheme'],
  ]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage; the young-population figure (7.65 y via Wikipedia) stays out.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|7\.65/i);
});

test('Rough Collie (M5-R10-44): up to 1 hour (RKC), AKC weight, FCI height, FCI group 1 Great Britain, RKC "over 12 years", Coren 16, herding / brushing / company chips, RKC eye + hip schemes and four DNA tests', () => {
  const d = registry.breeds.find((b) => b.id === 'rough_collie');
  assert.deepEqual(d.name, { en: 'Rough Collie', sl: 'Dolgodlaki škotski ovčar' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'large');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S365']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 156, group: 1, section: 1, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [27.2, 34.0], female: [22.7, 29.5] }, ['S367']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [56, 61], female: [51, 56] }, ['S364']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S365']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 16);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['children', 'other_pets']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['may_herd_children', 'frequent_grooming', 'needs_company', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['collie_eye_pra', 'drug_sensitivity_mdr1', 'degenerative_myelopathy', 'hip_dysplasia_arthritis']);
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [
    ['eye_scheme', 'minimum'], ['hip_scheme', 'minimum'], ['dna_cea', 'best_practice'], ['dna_dm', 'best_practice'], ['dna_mdr1', 'best_practice'], ['dna_pra_rcd2', 'best_practice'],
  ]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage; the AKC-only white colour never appears as a fact.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)/i);
});

test('Mastiff (M5-R10-45): at least 1 hour (PDSA, RKC page not reachable), PDSA weight and height, FCI group 2 Great Britain, McMillan median + PDSA "under 10 years", Coren 72, Category 3 welfare chips, no RKC tests found', () => {
  const d = registry.breeds.find((b) => b.id === 'mastiff');
  assert.deepEqual(d.name, { en: 'Mastiff', sl: 'Angleški mastif' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'large');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'at_least', ['S370']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 264, group: 2, section: 2, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [80, 85], female: [80, 85] }, ['S370']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [71, 78], female: [71, 78] }, ['S370']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 9, ['S54']], ['less_than', 10, ['S370']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 72);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 81 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children', 'other_pets']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['not_for_small_children', 'shorter_lifespan', 'eyelid_problems', 'sensitive_skin', 'hips_hind_legs', 'sheds', 'drools']);
  assert.deepEqual(d.health.map((h) => h.key), ['bloat_gdv', 'eyelid_problems', 'skin_allergy_face_folds', 'hip_elbow_dysplasia', 'heart_muscle_disease', 'wobbler_syndrome']);
  assert.equal(d.breeder_checklist.status, 'not_found');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage or a hazard ratio.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|HR 2\.3/i);
});

test('Shiba Inu (M5-R10-46): up to 1 hour (RKC), AKC average weight, FCI height, FCI group 5 Japan, McMillan median + RKC "over 10 years", not ranked by Coren, new independent_experienced_owner chip, RKC best-practice hip scheme + GM1 / GM2 DNA tests', () => {
  const d = registry.breeds.find((b) => b.id === 'shiba_inu');
  assert.deepEqual(d.name, { en: 'Shiba Inu', sl: 'Šiba inu' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'small_medium');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S378']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 257, group: 5, section: 5, origin: 'JP' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.qualifier, f.source_ids]), [[{ male: [10.4, 10.4], female: [7.7, 7.7] }, 'about', ['S380']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [38, 41], female: [35, 38] }, ['S377']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 14.6, ['S376']], ['more_than', 10, ['S378']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank'), undefined);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 131 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), []);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['independent_experienced_owner', 'older_children', 'needs_mental_stimulation', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['skin_ear_allergies', 'kneecap_luxation', 'gum_disease_daily_brushing', 'hip_dysplasia']);
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['hip_scheme', 'best_practice'], ['dna_gm1', 'best_practice'], ['dna_gm2', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage or a hazard ratio.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|HR 0\.5/i);
});

test('Rhodesian Ridgeback (M5-R10-47): more than 2 hours (RKC), FCI weight + height, FCI group 6 South Africa, RKC "over 10 years", Coren 52, no welfare chip, dermoid sinus + hip / elbow + DNA JME / DM breeder checks', () => {
  const d = registry.breeds.find((b) => b.id === 'rhodesian_ridgeback');
  assert.deepEqual(d.name, { en: 'Rhodesian Ridgeback', sl: 'Rodezijski ridgeback' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'large');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S387']]]);
  // New FCI origin South Africa (ZA, FCI nomenclature S384 / standard S385).
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 146, group: 6, section: 3, origin: 'ZA' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.qualifier, f.source_ids]), [[{ male: [36.5, 36.5], female: [32, 32] }, 'about', ['S385']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [63, 69], female: [61, 66] }, ['S385']]]);
  // No McMillan 2024 / VetCompass median reachable → only the RKC band (the Wikipedia 12 y is never exported).
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S387']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'coren_rank').map((f) => [f.value, f.source_ids]), [[52, ['S35']]]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'experienced_owner', 'not_for_small_children', 'needs_company', 'sheds', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['dermoid_sinus', 'hip_elbow_dysplasia', 'bloat_gdv', 'hypothyroidism']);
  assert.deepEqual(d.breeder_checklist.tests.map((t) => t.key), ['dermoid_sinus_scheme', 'hip_scheme', 'elbow_scheme', 'dna_jme', 'dna_dm']);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, a prevalence or a hazard ratio; never the tier-C Wikipedia lifespan.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|prevalence|\d %\)|mcmillan_2024/i);
});

test('Papillon (M5-R10-48): up to 30 minutes (RKC), FCI weight span + height, FCI group 9 Belgium / France, RKC "over 12 years", Coren 8, no welfare chip, Pap-PRA1 / vWD1 / NAD breeder checks', () => {
  const d = registry.breeds.find((b) => b.id === 'papillon');
  assert.deepEqual(d.name, { en: 'Papillon', sl: 'Papijon' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'small');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[30, 'up_to', ['S397']]]);
  // New FCI origin: the nomenclature names Belgium and France (S395) → BE-FR.
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 77, group: 9, section: 9, origin: 'BE-FR' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [1.5, 4.5], female: [1.5, 5] }, ['S396']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [28, 28], female: [28, 28] }, ['S396']]]);
  // No McMillan 2024 / VetCompass median reachable → only the RKC band (the Wikipedia 14.5 y is never exported).
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S397']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'coren_rank').map((f) => [f.value, f.source_ids]), [[8, ['S35']]]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 3000, cap_month: 3 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 2300 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['apartment', 'family_pet', 'children', 'other_pets']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['frequent_grooming', 'needs_mental_stimulation', 'needs_company', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['kneecap_luxation', 'pra_inherited_blindness', 'bleeding_disorder_vwd', 'cataracts', 'open_fontanelle', 'collapsing_trachea', 'periodontal_daily_brushing']);
  assert.deepEqual(d.breeder_checklist.tests.map((t) => t.key), ['dna_pap_pra1', 'dna_vwd1', 'dna_nad']);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, a prevalence or a hazard ratio; never the tier-C Wikipedia lifespan.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|prevalence|\d %\)|mcmillan_2024/i);
});

test('Portuguese Water Dog (M5-R10-49): up to 1 hour (RKC), RKC standard weight + height, FCI group 8 Portugal, RKC "over 10 years", not ranked by Coren, no welfare chip, low shedding (never hypoallergenic), RKC breeder checks', () => {
  const d = registry.breeds.find((b) => b.id === 'portuguese_water_dog');
  assert.deepEqual(d.name, { en: 'Portuguese Water Dog', sl: 'Portugalski vodni pes' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'medium');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S404']]]);
  // New FCI origin: Portugal (S402) → PT.
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 37, group: 8, section: 3, origin: 'PT' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [19, 25], female: [16, 22] }, ['S403']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [50, 57], female: [43, 52] }, ['S403']]]);
  // No McMillan 2024 / VetCompass median found → only the RKC band.
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S404']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'coren_rank'), []);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children', 'large_home', 'other_pets', 'low_shedding']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia_arthritis', 'pra_inherited_blindness', 'gm1_gangliosidosis', 'bloat_gdv', 'hypothyroidism', 'addisons_disease', 'cataracts', 'periodontal_daily_brushing']);
  assert.deepEqual(d.breeder_checklist.tests.map((t) => t.key), ['inbreeding_coi', 'dna_prcd_pra', 'elbow_scheme', 'hip_scheme', 'dna_gm1', 'dna_eopra']);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, a prevalence or a hazard ratio.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|prevalence|\d %\)|mcmillan_2024/i);
});

test('Bichon Frise (M5-R10-50): up to 30 minutes (RKC), FCI height + PDSA weight, FCI group 9 Belgium / France, RKC "over 12 years", Coren 45, no welfare chip, low shedding (never hypoallergenic), RKC eye scheme + US club patella / hip checks', () => {
  const d = registry.breeds.find((b) => b.id === 'bichon_frise');
  assert.deepEqual(d.name, { en: 'Bichon Frise', sl: 'Kodrasti bišon' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'small');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[30, 'up_to', ['S411']]]);
  // FCI 215: Belgium and France (S409) → BE-FR, as the Papillon.
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 215, group: 9, section: 1, origin: 'BE-FR' });
  // The FCI gives only "Approximately 5 kg" → the PDSA range (S413) is the weight fact.
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [4, 7], female: [4, 7] }, ['S413']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [25, 30], female: [23, 29] }, ['S410']]]);
  // No McMillan 2024 / VetCompass median reachable → only the RKC band (the Wikipedia 12.5 y is never exported).
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S411']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'coren_rank').map((f) => [f.value, f.source_ids]), [[45, ['S35']]]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 3000, cap_month: 3 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 2300 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['apartment', 'family_pet', 'children', 'other_pets', 'low_shedding']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['frequent_grooming', 'needs_company']);
  assert.deepEqual(d.health.map((h) => h.key), ['kneecap_luxation', 'itchy_skin_allergy', 'cataracts', 'bladder_stones', 'liver_shunt', 'diabetes_mellitus', 'dental_disease_home_brushing']);
  assert.deepEqual(d.breeder_checklist.tests.map((t) => t.key), ['eye_scheme', 'patella_scheme', 'hip_scheme']);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, a prevalence or a ratio; never the tier-C Wikipedia lifespan.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|prevalence|times more likely|\d %\)|mcmillan_2024/i);
});

test('Newfoundland (M5-R10-51): at least 60 minutes (PDSA), PDSA height + weight, FCI group 2 Canada, McMillan 2024 median + PDSA "under 10 years", Coren 34, Category 2 eyelid chip, daily brushing, Kennel Club BHCP breeder tests', () => {
  const d = registry.breeds.find((b) => b.id === 'newfoundland');
  assert.deepEqual(d.name, { en: 'Newfoundland', sl: 'Novofundlandec' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'large');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'at_least', ['S423']]]);
  // FCI 50: Canada (S419) → CA, a new origin.
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 50, group: 2, section: 2, origin: 'CA' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [50, 69], female: [50, 69] }, ['S423']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [66, 71], female: [66, 71] }, ['S423']]]);
  // McMillan 2024 via the Dogs Trust table (S123) and the PDSA band.
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 11, ['S123']], ['less_than', 10, ['S423']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'coren_rank').map((f) => [f.value, f.source_ids]), [[34, ['S35']]]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 99 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children', 'other_pets']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['shorter_lifespan', 'eyelid_problems', 'needs_company', 'sheds', 'frequent_grooming', 'drools']);
  assert.deepEqual(d.health.map((h) => h.key), ['bloat_gdv', 'eyelids_turned', 'hip_elbow_dysplasia', 'heart_muscle_disease']);
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['dna_cu', 'minimum'], ['hip_scheme', 'minimum'], ['elbow_scheme', 'minimum'], ['heart_echo_scheme', 'other_scheme']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, a prevalence or a ratio; never gray (AKC only).
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|prevalence|times more likely|\d %\)|62%|gray/i);
});

test('Dalmatian (M5-R10-52): more than 2 hours (RKC), FCI height + PDSA weight, FCI group 6 Croatia, McMillan 2024 median + RKC "over 12 years", Coren 39, Category 1 (no welfare chip), weekly brushing, US breed club BAER + hip tests', () => {
  const d = registry.breeds.find((b) => b.id === 'dalmatian');
  assert.deepEqual(d.name, { en: 'Dalmatian', sl: 'Dalmatinec' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'large');
  assert.equal(d.facets.exercise, 'over_2h');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S429']]]);
  // FCI 153: Croatia (S427 / S428) → HR, a new origin.
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 153, group: 6, section: 3, origin: 'HR' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [18, 27], female: [18, 27] }, ['S430']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [56, 62], female: [54, 60] }, ['S428']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 13.2, ['S123']], ['more_than', 12, ['S429']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'coren_rank').map((f) => [f.value, f.source_ids]), [[39, ['S35']]]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 119 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'not_for_small_children', 'needs_company', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['deafness', 'bladder_stones', 'itchy_skin_allergy', 'epilepsy', 'hip_dysplasia']);
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['hearing_baer', 'other_scheme'], ['hip_scheme', 'other_scheme']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, a prevalence or a ratio; never a non-standard colour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|prevalence|times more likely|\d %\)|\d%|tricolou?r|brindle/i);
});

test('Australian Cattle Dog (M5-R10-53): more than 2 hours (RKC), KC height + PDSA weight, FCI group 1 Australia, McMillan 2024 median + RKC "over 10 years", Coren 10, Category 1 (no welfare chip), weekly brushing, RKC parents\' tests', () => {
  const d = registry.breeds.find((b) => b.id === 'australian_cattle_dog');
  assert.deepEqual(d.name, { en: 'Australian Cattle Dog', sl: 'Avstralski govedar' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'medium');
  assert.equal(d.facets.exercise, 'over_2h');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S437']]]);
  // FCI 287: Australia (S435) → AU, a new origin.
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 287, group: 1, section: 2, origin: 'AU' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [16, 20], female: [16, 20] }, ['S438']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [46, 51], female: [43, 48] }, ['S436']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 14, ['S123']], ['more_than', 10, ['S437']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'coren_rank').map((f) => [f.value, f.source_ids]), [[10, ['S35']]]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 126 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'needs_mental_stimulation', 'may_herd_children', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['deafness', 'pra_eye_disease', 'hip_elbow_dysplasia', 'itchy_skin_allergy', 'liver_shunt', 'kneecap_luxation', 'bladder_stones']);
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['dna_prcd_pra', 'minimum'], ['eye_scheme', 'minimum'], ['hip_scheme', 'minimum'], ['elbow_scheme', 'minimum'], ['hearing_baer', 'minimum'], ['inbreeding_coi', 'minimum']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, a prevalence or a ratio; never a non-standard colour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|prevalence|times more likely|\d %\)|\d%|merle|cream/i);
});

test('Whippet (M5-R10-54): at least 60 minutes (PDSA), KC height + PDSA weight, FCI group 10 Great Britain, McMillan 2024 median + PDSA "over 12 years", Coren 51, no welfare chip, new sensitive_older_children chip, weekly brushing, US breed club + Kennel Club heart advice for the parents\' tests', () => {
  const d = registry.breeds.find((b) => b.id === 'whippet');
  assert.deepEqual(d.name, { en: 'Whippet', sl: 'Mali angleški hrt' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.equal(d.facets.size, 'medium');
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'at_least', ['S444']]]);
  // FCI 162: Great Britain (S442) → GB.
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 162, group: 10, section: 3, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [11, 18], female: [11, 18] }, ['S444']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [47, 51], female: [44, 47] }, ['S443']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 13.4, ['S123']], ['more_than', 12, ['S444']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'coren_rank').map((f) => [f.value, f.source_ids]), [[51, ['S35']]]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 121 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['sensitive_older_children', 'needs_company', 'chases_small_pets']);
  assert.equal(registry.suitability_vocabulary.sensitive_older_children, 'consider');
  assert.equal(registry.suitability_labels.sl.tags.sensitive_older_children, 'občutljiv pes — bolje za starejše otroke');
  assert.deepEqual(d.health.map((h) => h.key), ['pra_eye_disease', 'mitral_valve_disease', 'autoimmune_conditions', 'bloat_gdv', 'bleeding_disorder_vwd', 'deafness']);
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['heart_scheme', 'other_scheme'], ['eye_scheme', 'other_scheme'], ['hearing_baer', 'other_scheme']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, a prevalence or a ratio; never merle.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|prevalence|times more likely|\d %\)|\d%|merle/i);
});

test('Wirehaired Pointing Griffon (M5-R10-55): more than 2 hours (RKC), FCI height + PetMD weight, FCI group 7 France, RKC "over 10 years" (no McMillan row), Coren 46, no welfare chip, weekly brushing (VCA), RKC hip / elbow schemes for the parents\' tests', () => {
  const d = registry.breeds.find((b) => b.id === 'wirehaired_pointing_griffon');
  assert.deepEqual(d.name, { en: 'Wirehaired Pointing Griffon', sl: 'Francoski ostrodlaki ptičar' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facets, { size: 'large', exercise: 'over_2h', grooming: 'several_weekly' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S450']]]);
  // FCI 107: France (S448) → FR.
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 107, group: 7, section: 1, origin: 'FR' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [16, 32], female: [16, 32] }, ['S453']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [55, 60], female: [50, 55] }, ['S449']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S450']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'coren_rank').map((f) => [f.value, f.source_ids]), [[46, ['S35']]]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'children', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia', 'pra_eye_disease', 'cataracts', 'bloat_gdv', 'eyelids_turned']);
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum'], ['elbow_scheme', 'best_practice'], ['hip_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, a prevalence or a ratio; never black.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|prevalence|times more likely|\d %\)|\d%|black/i);
});

test('Chesapeake Bay Retriever (M5-R10-56): more than 2 hours (RKC), FCI height + weight, FCI group 8 USA, RKC "over 10 years", Coren 27, Breed Watch Category 1 (no welfare chip), weekly brushing (RKC), new health key exercise_induced_collapse, RKC parents\' tests incl. DNA DM', () => {
  const d = registry.breeds.find((b) => b.id === 'chesapeake_bay_retriever');
  assert.deepEqual(d.name, { en: 'Chesapeake Bay Retriever', sl: 'Chesapeake Bay retriver' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facets, { size: 'large', exercise: 'over_2h', grooming: 'weekly' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S459']]]);
  // FCI 263: United States of America (S457) → US.
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 263, group: 8, section: 1, origin: 'US' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [29.5, 36.5], female: [25, 32] }, ['S458']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [58, 66], female: [53, 61] }, ['S458']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S459']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'coren_rank').map((f) => [f.value, f.source_ids]), [[27, ['S35']]]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'children', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'needs_company', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_elbow_dysplasia', 'degenerative_myelopathy', 'pra_eye_disease', 'cataracts', 'exercise_induced_collapse', 'bloat_gdv']);
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum'], ['elbow_scheme', 'minimum'], ['hip_scheme', 'minimum'], ['dna_dm', 'minimum'], ['dna_prcd_pra', 'best_practice'], ['eye_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, a prevalence or a ratio; never black.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|prevalence|times more likely|\d %\)|\d%|black/i);
});

test('Samoyed (M5-R10-57): at least 2 hours (PDSA), FCI height, PDSA weight, FCI group 5 Russia (new origin RU), PDSA "over 10 years", Coren 33, no welfare chip, daily brushing, new chip heat_sensitive, new health key hereditary_nephritis, parents\' tests from the breed club', () => {
  const d = registry.breeds.find((b) => b.id === 'samoyed');
  assert.deepEqual(d.name, { en: 'Samoyed', sl: 'Samojed' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facets, { size: 'medium', exercise: 'over_2h' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'at_least', ['S467']]]);
  // FCI 212: Northern Russia, Siberia (S463) → RU.
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 212, group: 5, section: 1, origin: 'RU' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [16, 29], female: [16, 29] }, ['S467']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [54, 60], female: [50, 56] }, ['S464']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S467']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'coren_rank').map((f) => [f.value, f.source_ids]), [[33, ['S35']]]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 7 });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'needs_mental_stimulation', 'needs_company', 'secure_fencing', 'may_herd_children', 'sheds', 'frequent_grooming', 'heat_sensitive', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia', 'cataracts', 'diabetes_mellitus', 'hereditary_nephritis', 'certain_cancers']);
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['hip_scheme', 'other_scheme'], ['eye_scheme', 'other_scheme'], ['cardiac_exam', 'other_scheme'], ['dna_rd_osd', 'other_scheme'], ['dna_xlpra1', 'other_scheme']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, a prevalence or a ratio; never beige or blue eyes.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|prevalence|times more likely|\d %\)|\d%|beige|blue eyes/i);
});

test('Scottish Terrier (M5-R10-58): 1 hour (PDSA), KC standard height + weight, FCI group 3 Great Britain, PDSA "over 10 years", Coren 65, no welfare chip, daily brushing, new health key scottie_cramp, parents\' tests from the breed club', () => {
  const d = registry.breeds.find((b) => b.id === 'scottish_terrier');
  assert.deepEqual(d.name, { en: 'Scottish Terrier', sl: 'Škotski terier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facets, { size: 'medium', exercise: 'h1_2' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'at_least', ['S474']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 73, group: 3, section: 2, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [8.5, 10.5], female: [8.5, 10.5] }, ['S473']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [25, 28], female: [25, 28] }, ['S473']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S474']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'coren_rank').map((f) => [f.value, f.source_ids]), [[65, ['S35']]]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 7 });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['frequent_grooming', 'needs_company']);
  assert.deepEqual(d.health.map((h) => h.key), ['bleeding_disorder_vwd', 'scottie_cramp', 'kneecap_luxation', 'heart_muscle_disease', 'cataracts_lens_luxation', 'itchy_skin_allergy', 'deafness']);
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['dna_vwd3', 'other_scheme'], ['patella_scheme', 'other_scheme'], ['dna_cmo', 'other_scheme']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, a prevalence or a ratio; never bladder cancer (tier C with a risk multiple).
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|prevalence|times more likely|\d %\)|\d%|bladder|white patch/i);
});

test('Weimaraner (M5-R10-59): more than 2 hours (RKC), FCI height + weight, FCI group 7 Germany, RKC "over 10 years", Coren 21, Breed Watch Category 1 (no welfare chip), weekly brushing (RKC), new health key extra_eyelashes, RKC Best Practice parents\' tests', () => {
  const d = registry.breeds.find((b) => b.id === 'weimaraner');
  assert.deepEqual(d.name, { en: 'Weimaraner', sl: 'Weimarski ptičar' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S479']]]);
  // FCI 99: Germany (S477) → DE.
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value.origin, 'DE');
  assert.equal(d.facts.find((f) => f.field === 'fci_standard').value.number, 99);
  assert.equal(d.facts.find((f) => f.field === 'fci_standard').value.group, 7);
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [30, 40], female: [25, 35] }, ['S478']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [59, 70], female: [57, 65] }, ['S478']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S479']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'coren_rank').map((f) => [f.value, f.source_ids]), [[21, ['S35']]]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'experienced_owner', 'not_for_small_children', 'needs_company', 'sheds', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia', 'bloat_gdv', 'certain_cancers', 'extra_eyelashes', 'entropion', 'hypothyroidism']);
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['elbow_scheme', 'best_practice'], ['eye_scheme', 'best_practice'], ['hip_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, a prevalence or a ratio.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|prevalence|times more likely|\d %\)|\d%/i);
});

test('Italian Greyhound (M5-R10-60): up to 1 hour (RKC), KC standard height + weight, FCI group 10 Italy, RKC "over 12 years", Coren 60, Breed Watch Category 1 (no welfare chip), weekly brushing (RKC), new chip cold_sensitive, new health key periodontal_disease, RKC Best Practice eye test', () => {
  const d = registry.breeds.find((b) => b.id === 'italian_greyhound');
  assert.deepEqual(d.name, { en: 'Italian Greyhound', sl: 'Mali italijanski hrt' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S486']]]);
  // FCI 200: Italy (S484) → IT.
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 200, group: 10, section: 3, origin: 'IT' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [3.6, 4.5], female: [3.6, 4.5] }, ['S485']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [32, 38], female: [32, 38] }, ['S485']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S486']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'coren_rank').map((f) => [f.value, f.source_ids]), [[60, ['S35']]]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['children', 'low_shedding']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['fragile_older_children', 'cold_sensitive']);
  assert.deepEqual(d.health.map((h) => h.key), ['periodontal_disease', 'epilepsy', 'kneecap_luxation', 'pra_eye_disease', 'autoimmune_conditions', 'legg_perthes', 'hypothyroidism']);
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['eye_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, a prevalence or a ratio.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|prevalence|times more likely|\d %\)|\d%/i);
});

test('Giant Schnauzer (M5-R10-61): more than 2 hours (RKC), RKC standard height + FCI weight, FCI group 2 Germany, RKC "over 12 years", Coren 28, Breed Watch Category 1 (no welfare chip), daily brushing (RKC), new health keys panosteitis / urinary_incontinence / osteochondritis, RKC minimum + Best Practice tests', () => {
  const d = registry.breeds.find((b) => b.id === 'giant_schnauzer');
  assert.deepEqual(d.name, { en: 'Giant Schnauzer', sl: 'Veliki šnavcer' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S495']]]);
  // FCI 181: Germany (S491) → DE.
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 181, group: 2, section: 1, origin: 'DE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [35, 47], female: [35, 47] }, ['S492']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [65, 70], female: [60, 65] }, ['S494']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S495']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'coren_rank').map((f) => [f.value, f.source_ids]), [[28, ['S35']]]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'large_home', 'low_shedding']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'experienced_owner', 'not_for_small_children', 'needs_company', 'frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia', 'bloat_gdv', 'heart_muscle_disease', 'hypothyroidism', 'panosteitis', 'urinary_incontinence', 'bladder_stones', 'osteochondritis', 'pra_eye_disease']);
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [
    ['inbreeding_coi', 'minimum'], ['elbow_scheme', 'minimum'], ['hip_scheme', 'minimum'], ['dna_prcd_pra', 'minimum'],
    ['dna_dcm', 'best_practice'], ['dna_pra5', 'best_practice'], ['eye_scheme', 'best_practice'], ['dna_huu', 'best_practice'],
  ]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, a prevalence or a ratio.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|prevalence|times more likely|\d %\)|\d%/i);
});

test('Bloodhound (M5-R10-62): more than 2 hours (RKC), FCI height + weight, FCI group 6 Belgium, RKC "under 10 years", Coren 74, Breed Watch Category 2 (eyelid chip), weekly brushing (RKC), senior 61 (provisional), RKC minimum + Best Practice tests', () => {
  const d = registry.breeds.find((b) => b.id === 'bloodhound');
  assert.deepEqual(d.name, { en: 'Bloodhound', sl: 'Bloodhound' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S502']]]);
  // FCI 84: Belgium (S500) → BE.
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 84, group: 6, section: 1, origin: 'BE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.qualifier, f.source_ids]), [[{ male: [46, 54], female: [40, 48] }, 'about', ['S501']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [64, 72], female: [58, 66] }, ['S501']]]);
  // Only the RKC band — the Kennel Club survey median (S505) is never exported as a fact.
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['less_than', 10, ['S502']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'coren_rank').map((f) => [f.value, f.source_ids]), [[74, ['S35']]]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 61 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'experienced_owner', 'not_for_small_children', 'sheds', 'drools', 'shorter_lifespan', 'eyelid_problems', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_elbow_dysplasia', 'bloat_gdv', 'eyelids_turned', 'itchy_skin_allergy', 'ear_infections_prone']);
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [
    ['inbreeding_coi', 'minimum'], ['elbow_scheme', 'minimum'], ['hip_scheme', 'minimum'], ['eye_scheme', 'best_practice'],
  ]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, a prevalence, a ratio or the survey median.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|prevalence|times more likely|\d %\)|\d%|6\.75|six years and nine months/i);
});

test('M5-R14 / R15 / R18 / R19 / R20: care tasks only where the source states a frequency', () => {
  const pug = registry.breeds.find((b) => b.id === 'pug');
  assert.deepEqual(
    pug.game.rules.filter((r) => r.key === 'care_task').map((r) => r.params),
    [
      { task: 'fold_cleaning', actor: 'child', times: 7, period_days: 7 },
      { task: 'tooth_brushing', actor: 'child', times: 7, period_days: 7 },
    ],
  );
  assert.deepEqual(pug.game.rules.find((r) => r.key === 'no_walk_in_heat').params, { months_north: [6, 7, 8], months_south: [12, 1, 2], from: '11:00', to: '16:00' });
  const pom = registry.breeds.find((b) => b.id === 'pomeranian');
  assert.deepEqual(pom.game.rules.find((r) => r.key === 'care_task').params, { task: 'groomer_visit', actor: 'parent', times: 1, period_days: 28 });
  // A sourced need without a frequency gets no rule (Chihuahua teeth / ears, Boston Terrier nails, Boxer folds / heat).
  for (const id of ['chihuahua', 'boston_terrier', 'boxer', 'shih_tzu']) {
    const b = registry.breeds.find((x) => x.id === id);
    const tasks = b.game.rules.filter((r) => r.key === 'care_task').map((r) => r.params.task);
    assert.ok(!tasks.includes('tooth_brushing') && !tasks.includes('nail_trim') && !tasks.includes('fold_cleaning'), `${id}: ${tasks}`);
  }
  assert.ok(!registry.breeds.find((b) => b.id === 'boxer').game.rules.some((r) => r.key === 'no_walk_in_heat'));
});

test('Akita (M5-R10-63): American type (FCI 344, Japan), PDSA minimum 2 hours, FCI height, PDSA weight, PDSA "under 10" and PetMD 10–14 years, Coren 54, weekly brushing, groomer every 12 weeks, senior 89 (provisional), no breeder tests reachable', () => {
  const d = registry.breeds.find((b) => b.id === 'akita');
  assert.deepEqual(d.name, { en: 'Akita', sl: 'Ameriška akita' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier]), [[120, 'at_least']]);
  // FCI 344: country of origin Japan (S506) → JP.
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 344, group: 5, section: 5, origin: 'JP' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[[31, 59], ['S508']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [66, 71], female: [61, 66] }, ['S507']]]);
  // Both bands (they disagree) — the Kennel Club / BSAVA survey median (S511) is never exported as a fact.
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['less_than', 10, ['S508']], ['span', [10, 14], ['S510']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'coren_rank').map((f) => [f.value, f.source_ids]), [[54, ['S35']]]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 89 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'experienced_owner', 'not_for_small_children', 'needs_company', 'sheds', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia_arthritis', 'bloat_gdv', 'eye_problems_pra_cataracts_entropion', 'autoimmune_conditions', 'hypothyroidism']);
  assert.equal(d.breeder_checklist.status, 'not_found');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, a prevalence, a ratio or the survey median.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|prevalence|times more likely|\d %\)|\d%|9\.9167|9 years and 11 months/i);
});

test('Cardigan Welsh Corgi (M5-R10-64): up to 1 hour (RKC), AKC weight and height by sex, FCI 38 group 1 Great Britain, RKC "over 12 years", Coren 26, herding / shedding / brushing chips, three RKC Best Practice tests', () => {
  const d = registry.breeds.find((b) => b.id === 'cardigan_welsh_corgi');
  assert.deepEqual(d.name, { en: 'Cardigan Welsh Corgi', sl: 'Welsh corgi cardigan' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S515']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 38, group: 1, section: 2, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [13.6, 17.2], female: [11.3, 15.4] }, ['S517']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [27, 32], female: [27, 32] }, ['S517']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S515']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 26);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [12, 15]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits, []);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['may_herd_children', 'sheds', 'frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia_arthritis', 'back_disc_disease', 'epilepsy', 'bleeding_disorder_vwd', 'cataracts_lens_luxation']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['dna_pra_rcd3', 'best_practice'], ['eye_scheme', 'best_practice'], ['hip_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a docked tail, never a percentage or the unverified McMillan value.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|docked|\d %\)|13\.1/i);
});

test('German Wirehaired Pointer (M5-R10-65): more than 2 hours (RKC), RKC standard weight and height by sex, FCI 98 group 7 Germany, RKC "over 10 years", Coren 44, monthly ear cleaning, four RKC Best Practice tests', () => {
  const d = registry.breeds.find((b) => b.id === 'german_wirehaired_pointer');
  assert.deepEqual(d.name, { en: 'German Wirehaired Pointer', sl: 'Nemški ostrodlaki ptičar' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S521']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 98, group: 7, section: 1, origin: 'DE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [25, 34], female: [20.5, 29] }, ['S522']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [60, 67], female: [56, 62] }, ['S522']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S521']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 44);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [15, 18]);
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'children', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'needs_mental_stimulation', 'needs_company', 'sheds', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia_arthritis', 'bloat_gdv', 'bleeding_disorder_vwd', 'heart_muscle_disease', 'itchy_skin_allergy', 'entropion_cherry_eye', 'hypothyroidism']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['dna_vwd2', 'best_practice'], ['elbow_scheme', 'best_practice'], ['eye_scheme', 'best_practice'], ['hip_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage or the unverified McMillan value.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|13 y|median longevity/i);
});

test('Saint Bernard (M5-R10-66): up to 1 hour (RKC), PDSA weight, FCI 61 group 2 Switzerland, RKC "under 10 years", Coren 65, ear cleaning every 2 weeks, three RKC minimum tests', () => {
  const d = registry.breeds.find((b) => b.id === 'saint_bernard');
  assert.deepEqual(d.name, { en: 'Saint Bernard', sl: 'Bernardinec' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S529']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 61, group: 2, section: 2, origin: 'CH' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [54, 81], female: [54, 81] }, ['S532']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [70, 90], female: [65, 80] }, ['S528']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['less_than', 10, ['S529']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 65);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [18, 24]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 63 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['shorter_lifespan', 'eyelid_problems', 'hips_hind_legs', 'heat_sensitive', 'needs_company', 'sheds', 'frequent_grooming', 'drools']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_elbow_dysplasia', 'bloat_gdv', 'eyelids_turned', 'heart_muscle_disease', 'certain_cancers']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['elbow_scheme', 'minimum'], ['eye_scheme', 'minimum'], ['hip_scheme', 'minimum']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, the survey median or the unverified McMillan value.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|9\.3|700700|14\.70/i);
});

test('Staffordshire Bull Terrier (M5-R10-67): up to 1 hour (RKC), FCI weight by sex and height, FCI 76 group 3 Great Britain, RKC "over 12 years", Coren 49, brushing once a week, RKC good-practice genetic diversity and four best-practice tests', () => {
  const d = registry.breeds.find((b) => b.id === 'staffordshire_bull_terrier');
  assert.deepEqual(d.name, { en: 'Staffordshire Bull Terrier', sl: 'Stafordširski bulterier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S538']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 76, group: 3, section: 3, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [12.7, 17], female: [11, 15.4] }, ['S537']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [35.5, 40.5], female: [35.5, 40.5] }, ['S537']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S538']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 49);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [12, 15]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['chews_when_bored', 'needs_company', 'sheds', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia_arthritis', 'itchy_skin_allergy', 'cataracts', 'l2hga_nervous_system', 'certain_cancers']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum'], ['dna_hsf4', 'best_practice'], ['dna_l2hga', 'best_practice'], ['elbow_scheme', 'best_practice'], ['eye_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, a relative risk or the unverified McMillan value.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|x2\.1|x1\.9|black and tan|liver/i);
});

test('Airedale Terrier (M5-R10-68): up to 1 hour (RKC), PetMD weight, FCI height by sex, FCI 7 group 3 Great Britain, RKC "over 10 years", Coren 29, brushing every day, ears weekly, groomer every 12 weeks, RKC best-practice hip and elbow', () => {
  const d = registry.breeds.find((b) => b.id === 'airedale_terrier');
  assert.deepEqual(d.name, { en: 'Airedale Terrier', sl: 'Airedalski terier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S547']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 7, group: 3, section: 1, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [18.1, 27.2], female: [18.1, 27.2] }, ['S549']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [58, 61], female: [56, 59] }, ['S546']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S547']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 29);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [12, 15]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children', 'large_home', 'low_shedding']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['needs_mental_stimulation', 'needs_company', 'frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia_arthritis', 'bloat_gdv', 'hypothyroidism']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['elbow_scheme', 'best_practice'], ['hip_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage or the unverified McMillan value.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|6\.22|brindle|wheaten/i);
});

test('Russell Terrier (M5-R10-70): FCI / RKC Jack Russell Terrier — up to 1 hour (RKC), FCI weight / height, FCI 345 group 3 Great Britain, McMillan median 13.3 + RKC "over 10 years", Coren 46, brushing once a week, teeth 3× a week, RKC PLL minimum + LOA / SCA / eye best practice', () => {
  const d = registry.breeds.find((b) => b.id === 'russell_terrier');
  assert.deepEqual(d.name, { en: 'Jack Russell Terrier', sl: 'Jack Russell terier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S559']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 345, group: 3, section: 2, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [5, 6], female: [5, 6] }, ['S558']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [25, 30], female: [25, 30] }, ['S558']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 13.3, ['S123']], ['more_than', 10, ['S559']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 46);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [8, 12]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 120 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'first_time_owner', 'apartment']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['older_children', 'sheds', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['kneecap_luxation', 'primary_lens_luxation', 'inherited_ataxia', 'legg_perthes', 'deafness', 'periodontal_disease']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['dna_pll', 'minimum'], ['dna_loa', 'best_practice'], ['dna_sca', 'best_practice'], ['eye_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage or the VetCompass life-expectancy alternative.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|12\.72|brindle|liver/i);
});

test('Bullmastiff (M5-R10-71): more than 2 hours (RKC), FCI weight / height by sex, FCI 157 group 2 Great Britain, McMillan median 10.2 + RKC "under 10 years", Coren 69, brushing once a week, face cleaning every day, RKC elbow / eye / hip minimum', () => {
  const d = registry.breeds.find((b) => b.id === 'bullmastiff');
  assert.deepEqual(d.name, { en: 'Bullmastiff', sl: 'Bulmastif' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S567']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 157, group: 2, section: 2, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [50, 59], female: [41, 50] }, ['S566']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [64, 69], female: [61, 66] }, ['S566']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 10.2, ['S123']], ['less_than', 10, ['S567']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 69);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [18, 24]);
  assert.equal(d.facts.filter((f) => f.field === 'shedding').length, 0);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 92 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'short_muzzle_breathing', 'not_for_small_children', 'experienced_owner', 'needs_company', 'shorter_lifespan', 'drools', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['shorter_face_boas', 'bloat_gdv', 'hip_elbow_dysplasia', 'eyelids_turned', 'certain_cancers']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['elbow_scheme', 'minimum'], ['eye_scheme', 'minimum'], ['hip_scheme', 'minimum']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage or the PetMD 7–9 years alternative.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|7–9|merle|liver/i);
});

test('Chinese Crested (M5-R10-72): up to 30 min (RKC), FCI height by sex, PetMD weight, FCI 288 group 9 section 4 China (new origin CN), McMillan median 13.4 + RKC "over 12 years", Coren 61, brushing once a week, nail trimming once a week, new sun_protection chip, RKC PLL / prcd-PRA best practice', () => {
  const d = registry.breeds.find((b) => b.id === 'chinese_crested');
  assert.deepEqual(d.name, { en: 'Chinese Crested', sl: 'Kitajski goli pes' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[30, 'up_to', ['S572']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 288, group: 9, section: 4, origin: 'CN' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [3.6, 5.4], female: [3.6, 5.4] }, ['S574']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [28, 33], female: [23, 30] }, ['S571']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 13.4, ['S123']], ['more_than', 12, ['S572']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 61);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [8, 12]);
  assert.equal(d.facts.filter((f) => f.field === 'shedding').length, 0);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 3000, cap_month: 3 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 121 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 2300 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children', 'apartment', 'other_pets']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['sun_protection', 'cold_sensitive']);
  assert.ok(registry.suitability_labels.en.tags.sun_protection && registry.suitability_labels.sl.tags.sun_protection);
  assert.deepEqual(d.health.map((h) => h.key), ['bare_skin_sun_cold', 'kneecap_luxation', 'primary_lens_luxation', 'pra_inherited_blindness']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['dna_pll', 'best_practice'], ['dna_prcd_pra', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never merle or the Powder Puff as the app's dog.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|merle/i);
});

test('Nova Scotia Duck Tolling Retriever (M5-R10-73): up to 1 hour (RKC), FCI weight / height by sex, FCI 312 group 8 section 1 Canada, McMillan median 13.2 + PetMD 12–14 (never the conflicting RKC "under 10"), unranked by Coren, brushing 2× a week, no care task, RKC DM / prcd-PRA minimum + DE / JADD best practice', () => {
  const d = registry.breeds.find((b) => b.id === 'nova_scotia_duck_tolling_retriever');
  assert.deepEqual(d.name, { en: 'Nova Scotia Duck Tolling Retriever', sl: 'Novoškotski prinašalec' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S578']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 312, group: 8, section: 1, origin: 'CA' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [20, 23], female: [17, 20] }, ['S577']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [48, 51], female: [45, 48] }, ['S577']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 13.2, ['S123']], ['span', [12, 14], ['S579']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank'), undefined);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [12, 15]);
  assert.equal(d.facts.filter((f) => f.field === 'shedding').length, 1);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 119 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'active_family', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['needs_mental_stimulation', 'sheds', 'frequent_grooming', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_elbow_dysplasia', 'pra_inherited_blindness', 'degenerative_myelopathy', 'addisons_disease']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['dna_dm', 'minimum'], ['dna_prcd_pra', 'minimum'], ['dna_cea', 'best_practice'], ['dna_de', 'best_practice'], ['dna_jadd', 'best_practice'], ['eye_scheme', 'best_practice'], ['elbow_scheme', 'best_practice'], ['hip_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never the conflicting RKC "under 10 years" band or a non-standard colour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|less_than|merle|silver/i);
});

test('Cairn Terrier (M5-R10-75): at least 1 hour (PDSA — RKC page not reachable), KC weight / height, FCI 4 group 3 section 2 Great Britain, McMillan median 14.0 + PetMD 13–15, Coren 35 → 1.2, brushing 2× a week, no care task, no prey-drive chip, AKC breed club tests', () => {
  const d = registry.breeds.find((b) => b.id === 'cairn_terrier');
  assert.deepEqual(d.name, { en: 'Cairn Terrier', sl: 'Cairn terier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'at_least', ['S585']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 4, group: 3, section: 2, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [6, 7.5], female: [6, 7.5] }, ['S584']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [28, 31], female: [28, 31] }, ['S584']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 14, ['S123']], ['span', [13, 15], ['S587']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 35);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [9, 12]);
  assert.equal(d.facts.filter((f) => f.field === 'shedding').length, 0);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 126 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 2 });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children', 'low_shedding']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['needs_mental_stimulation']);
  assert.deepEqual(d.health.map((h) => h.key), ['kneecap_luxation', 'glaucoma', 'cataracts', 'itchy_skin_allergy', 'liver_shunt', 'bleeding_disorder_vwd', 'legg_perthes']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['patella_scheme', 'other_scheme'], ['cardiac_exam', 'other_scheme'], ['kidney_scheme', 'other_scheme'], ['eye_scheme', 'other_scheme'], ['dna_gld', 'other_scheme'], ['liver_shunt_scheme', 'other_scheme']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never a non-standard colour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|merle|black and tan/i);
});

test('Bull Terrier (M5-R10-76): at least 1 hour (PDSA — RKC page not reachable), PDSA weight / height (no FCI limits), FCI 11 group 3 section 3 Great Britain, PDSA "over 10 years" + PetMD 12–13, Coren 66 → 0.7, brushing 1× a week, meal gap, new chip lively_older_children, AKC breed club tests', () => {
  const d = registry.breeds.find((b) => b.id === 'bull_terrier');
  assert.deepEqual(d.name, { en: 'Bull Terrier', sl: 'Bulterier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'at_least', ['S591']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 11, group: 3, section: 3, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [22, 31], female: [22, 31] }, ['S591']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [51, 61], female: [51, 61] }, ['S591']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S591']], ['span', [12, 13], ['S592']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 66);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [12, 15]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['lively_older_children', 'needs_company', 'chases_small_pets']);
  assert.ok(registry.suitability_labels.en.tags.lively_older_children && registry.suitability_labels.sl.tags.lively_older_children);
  assert.deepEqual(d.health.map((h) => h.key), ['deafness', 'lethal_acrodermatitis', 'kidney_disease_urine_screening', 'heart_valve_screening', 'kneecap_luxation', 'itchy_skin_allergy']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['patella_scheme', 'other_scheme'], ['cardiac_exam', 'other_scheme'], ['hearing_baer', 'other_scheme'], ['kidney_upc_scheme', 'other_scheme']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never a non-standard colour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|merle|liver colour/i);
});

test('Miniature Pinscher (M5-R10-77): at least 30 minutes (PDSA — RKC page not reachable), FCI weight / height 4–6 kg / 25–30 cm, FCI 185 group 2 section 1 Germany, PDSA "over 12 years" + PetMD 12–16, Coren 37 → 1.2, brushing 1× a week, no meal gap, chips family_pet / children / older_children / cold_sensitive, AKC breed club patella test', () => {
  const d = registry.breeds.find((b) => b.id === 'miniature_pinscher');
  assert.deepEqual(d.name, { en: 'Miniature Pinscher', sl: 'Pritlikavi pinč' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[30, 'at_least', ['S595']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 185, group: 2, section: 1, origin: 'DE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [4, 6], female: [4, 6] }, ['S594']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [25, 30], female: [25, 30] }, ['S594']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S595']], ['span', [12, 16], ['S596']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 37);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [8, 12]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 3000, cap_month: 3 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 2300 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.equal(d.game.rules.find((r) => r.key === 'meal_exercise_gap'), undefined);
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['older_children', 'cold_sensitive']);
  assert.deepEqual(d.health.map((h) => h.key), ['kneecap_luxation', 'legg_perthes', 'pra_inherited_blindness', 'cataracts', 'bladder_stones', 'epilepsy', 'weight_gain']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['patella_scheme', 'other_scheme']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never a non-standard colour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|merle|chocolate|isabella/i);
});

test('Pyrenean Mountain Dog (M5-R10-78): up to 1 hour (RKC), FCI 137 height by sex, PDSA weight 40–50 kg (no FCI weight), group 2 section 2 France, RKC "under 10 years", Coren 64 → 0.7, brushing 2× a week (proposal), weekly nail trim and ear cleaning, chips, no welfare chip', () => {
  const d = registry.breeds.find((b) => b.id === 'pyrenean_mountain_dog');
  assert.deepEqual(d.name, { en: 'Pyrenean Mountain Dog', sl: 'Pirenejski gorski pes' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Great Pyrenees'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S600']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 137, group: 2, section: 2, origin: 'FR' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [40, 50], female: [40, 50] }, ['S603']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [70, 80], female: [65, 75] }, ['S599']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['less_than', 10, ['S600']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 64);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [18, 24]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 2 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => r.params), [
    { task: 'nail_trim', actor: 'child', times: 1, period_days: 7 },
    { task: 'ear_cleaning', actor: 'child', times: 1, period_days: 7 },
  ]);
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['children', 'large_home', 'other_pets']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['not_for_small_children', 'sheds', 'frequent_grooming', 'shorter_lifespan']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia_arthritis', 'bloat_gdv', 'deafness', 'epilepsy', 'panosteitis', 'kneecap_luxation', 'entropion', 'certain_cancers']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum'], ['elbow_scheme', 'best_practice'], ['eye_scheme', 'best_practice'], ['hip_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never a non-standard colour, never the unverified McMillan median.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|merle|brindle|10\.9/i);
});

test('Soft Coated Wheaten Terrier (M5-R10-79): up to 1 hour (RKC), PDSA weight / height, FCI 40 group 3 section 1 Ireland, McMillan median 13.7 + PetMD 12–14, Coren 40 → 1.0, brushing every day, ear cleaning weekly, groomer + bath every 4 weeks, chips, RKC eye + hip schemes', () => {
  const d = registry.breeds.find((b) => b.id === 'soft_coated_wheaten_terrier');
  assert.deepEqual(d.name, { en: 'Soft Coated Wheaten Terrier', sl: 'Irski mehkodlaki pšenični terier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Wheaten Terrier'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S610']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 40, group: 3, section: 1, origin: 'IE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [16, 20.5], female: [16, 20.5] }, ['S612']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [46, 49], female: [46, 49] }, ['S612']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 13.7, ['S123']], ['span', [12, 14], ['S613']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 40);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [12, 15]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 123 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 7 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [
    ['ear_cleaning', 1, 7],
    ['groomer_visit', 1, 28],
    ['bath', 1, 28],
  ]);
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children', 'low_shedding']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['frequent_grooming', 'needs_company']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia', 'pra_eye_disease', 'protein_losing_disease', 'itchy_skin_allergy', 'addisons_disease']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum'], ['eye_scheme', 'best_practice'], ['hip_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never a non-standard colour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|merle|brindle|black and tan/i);
});

test('Irish Wolfhound (M5-R10-80): more than 2 hours (RKC), PDSA weight / height, FCI 160 group 10 section 2 Ireland, RKC under 10 years + PetMD 6–8, senior 68 (proposal), Coren 41 → 1.0, brushing 2× a week, ear cleaning every 2 weeks, chips, RKC genetic diversity + eye scheme', () => {
  const d = registry.breeds.find((b) => b.id === 'irish_wolfhound');
  assert.deepEqual(d.name, { en: 'Irish Wolfhound', sl: 'Irski volčji hrt' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Wolfhound'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S617']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 160, group: 10, section: 2, origin: 'IE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [40, 55], female: [40, 55] }, ['S619']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [71, 79], female: [71, 79] }, ['S619']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['less_than', 10, ['S617']], ['span', [6, 8], ['S620']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 41);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [18, 24]);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 68 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 2 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [['ear_cleaning', 1, 14]]);
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'shorter_lifespan', 'not_for_small_children', 'needs_company', 'frequent_grooming', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['bloat_gdv', 'heart_muscle_disease', 'certain_cancers', 'pra_eye_disease', 'liver_shunt']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum'], ['eye_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never a non-standard colour, never the Orleifson / McMillan medians.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|merle|parti|7\.5|9\.9|2720/i);
});

test('American Staffordshire Terrier (M5-R10-81): at least 60 min (PetMD), PetMD weight, FCI 286 height by sex, group 3 section 3 USA, McMillan median 12.5 + PetMD 12–16, Coren 34 → 1.2, brushing weekly, ear cleaning + bath every 4 weeks, chips, no RKC facts', () => {
  const d = registry.breeds.find((b) => b.id === 'american_staffordshire_terrier');
  assert.deepEqual(d.name, { en: 'American Staffordshire Terrier', sl: 'Ameriški staffordshirski terier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('AmStaff'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'at_least', ['S628']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 286, group: 3, section: 3, origin: 'US' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [18.1, 31.8], female: [18.1, 31.8] }, ['S628']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [46, 48], female: [43, 46] }, ['S626']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 12.5, ['S123']], ['span', [12, 16], ['S628']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 34);
  assert.deepEqual(d.facts.find((f) => f.field === 'growth_end').value, [12, 15]);
  // Not RKC-recognised: no coat / grooming / shedding key facts.
  assert.deepEqual(d.facts.filter((f) => ['coat_length', 'grooming_frequency', 'shedding'].includes(f.field)), []);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 113 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [
    ['ear_cleaning', 1, 28],
    ['bath', 1, 28],
  ]);
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['needs_company', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia', 'pra_eye_disease', 'itchy_skin_allergy']);
  assert.equal(d.breeder_checklist.status, 'not_found');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never a discouraged colour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|merle|black and tan|liver/i);
});

test('Lagotto Romagnolo (M5-R10-82): RKC more than 2 h, FCI 298 weight / height by sex, group 8 section 3 Italy, RKC over 12 + PetMD 15–17, not ranked → 1.0, brushing 2× a week (proposal), groomer every 6 weeks + bath every 4, chips, breeder DNA tests', () => {
  const d = registry.breeds.find((b) => b.id === 'lagotto_romagnolo');
  assert.deepEqual(d.name, { en: 'Lagotto Romagnolo', sl: 'Lagotto romagnolo' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Romagna Water Dog'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S632']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 298, group: 8, section: 3, origin: 'IT' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [13, 16], female: [11, 14] }, ['S631']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [43, 48], female: [41, 46] }, ['S631']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S632']], ['span', [15, 17], ['S635']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank'), undefined);
  assert.deepEqual(d.facts.find((f) => f.field === 'shedding').value, 'no');
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 2 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [
    ['groomer_visit', 1, 42],
    ['bath', 1, 28],
  ]);
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'low_shedding']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'needs_mental_stimulation', 'needs_company', 'frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['epilepsy', 'storage_disease', 'hip_elbow_dysplasia']);
  assert.equal(d.breeder_checklist.status, 'listed');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never a black dog.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|black coat/i);
});

test('Alaskan Malamute (M5-R10-83): PDSA at least 2 h, PDSA weight / height, FCI 243 group 5 section 1 USA, PDSA over 10 + PetMD 10–14, Coren 50 → 1.0, brushing every day, ears weekly + bath every 6 weeks, chips, breeder club tests', () => {
  const d = registry.breeds.find((b) => b.id === 'alaskan_malamute');
  assert.deepEqual(d.name, { en: 'Alaskan Malamute', sl: 'Aljaški malamut' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Malamute'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'at_least', ['S639']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 243, group: 5, section: 1, origin: 'US' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [34, 39], female: [34, 39] }, ['S639']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [58, 64], female: [58, 64] }, ['S639']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S639']], ['span', [10, 14], ['S640']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 50);
  assert.equal(d.facts.find((f) => f.field === 'shedding').value, 'yes');
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'every_day');
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 7 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [
    ['ear_cleaning', 1, 7],
    ['bath', 1, 42],
  ]);
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'experienced_owner', 'not_for_small_children', 'needs_company', 'sheds', 'frequent_grooming', 'heat_sensitive', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia', 'hypothyroidism', 'cataracts', 'chondrodysplasia', 'polyneuropathy']);
  assert.equal(d.breeder_checklist.status, 'listed');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never blue eyes or merle.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|merle|blue eyes|2 out of 5/i);
});

test('Basenji (M5-R10-84): PDSA at least 1 h, PDSA weight / height, FCI 43 group 5 section 6 Central Africa, PDSA over 12 + WebMD 13–14, Coren 78 → 0.5, brushing once a week, teeth 2× + ears 1× a week, chips, breeder club tests', () => {
  const d = registry.breeds.find((b) => b.id === 'basenji');
  assert.deepEqual(d.name, { en: 'Basenji', sl: 'Basenji' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('African Barkless Dog'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'at_least', ['S644']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 43, group: 5, section: 6, origin: 'AF-C' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [9, 11], female: [9, 11] }, ['S644']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [40, 43], female: [40, 43] }, ['S644']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S644']], ['span', [13, 14], ['S646']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 78);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'once_a_week');
  assert.equal(d.facts.find((f) => f.field === 'shedding'), undefined);
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 0.5 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [
    ['tooth_brushing', 2, 7],
    ['ear_cleaning', 1, 7],
  ]);
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), []);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['needs_mental_stimulation', 'secure_fencing']);
  assert.deepEqual(d.health.map((h) => h.key), ['fanconi_syndrome', 'pra_eye_disease', 'pyruvate_kinase_deficiency', 'kneecap_luxation', 'bladder_stones']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => t.key), ['dna_fanconi', 'dna_pra_bj1', 'eye_scheme', 'thyroid_scheme', 'hip_scheme', 'elbow_scheme']);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)/i);
});

test('Rat Terrier (M5-R10-85): RTCA at least 30 min, PetMD weight, AKC height, no FCI fact, VCA 12–16 + PetMD 12–18, unranked → 1.0, brushing once a week, nails weekly + bath every 4 weeks, chips, breeder club tests', () => {
  const d = registry.breeds.find((b) => b.id === 'rat_terrier');
  assert.deepEqual(d.name, { en: 'Rat Terrier', sl: 'Rat terier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Rattie'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[30, 'at_least', ['S650']]]);
  // An AKC-only breed: no FCI standard → no fci_standard fact (DOG_FACTS fci_standard: false), never a guessed number.
  assert.equal(d.facts.find((f) => f.field === 'fci_standard'), undefined);
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [4.5, 11.3], female: [4.5, 11.3] }, ['S648']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [25.4, 45.7], female: [25.4, 45.7] }, ['S650']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['span', [12, 16], ['S647']], ['span', [12, 18], ['S648']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank'), undefined);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'once_a_week');
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 3000, cap_month: 3 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 2300 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [
    ['nail_trim', 1, 7],
    ['bath', 1, 28],
  ]);
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['needs_mental_stimulation', 'needs_company', 'sheds', 'food_motivated_weight']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia', 'kneecap_luxation', 'legg_perthes', 'primary_lens_luxation', 'weight_gain', 'skin_allergies']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => t.key), ['cardiac_exam', 'hip_scheme', 'patella_scheme', 'dna_pll']);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never brindle or merle.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|merle|brindle/i);
});

test('Greater Swiss Mountain Dog (M5-R10-86): RKC up to 1 hour, FCI 58 height by sex, WebMD weight by sex (no standard weight), group 2 section 3 Switzerland, RKC "over 10 years" + PetMD 8–11, unranked → 1.0, brushing once a week, teeth daily + ears and nails weekly, chips, RKC breeder tests', () => {
  const d = registry.breeds.find((b) => b.id === 'greater_swiss_mountain_dog');
  assert.deepEqual(d.name, { en: 'Greater Swiss Mountain Dog', sl: 'Veliki švicarski planšarski pes' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Swissy'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S654']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 58, group: 2, section: 3, origin: 'CH' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [52, 64], female: [39, 50] }, ['S658']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [65, 72], female: [60, 68] }, ['S653']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S654']], ['span', [8, 11], ['S656']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank'), undefined);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'once_a_week');
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [
    ['tooth_brushing', 7, 7],
    ['ear_cleaning', 1, 7],
    ['nail_trim', 1, 7],
  ]);
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['needs_mental_stimulation', 'sheds', 'food_motivated_weight', 'heat_sensitive']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_elbow_dysplasia', 'bloat_gdv', 'splenic_torsion', 'epilepsy', 'eyelid_problems', 'urinary_incontinence']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => t.key), ['inbreeding_coi', 'elbow_scheme', 'hip_scheme']);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never the US club survey median, never a non-standard colour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|6\.75|merle|brindle/i);
});

test('Shar Pei (M5-R10-87): RKC up to 1 hour, RKC standard height, PDSA weight (no standard weight), group 2 section 2 China, VetCompass median 7.28 + RKC "over 10" + VCA 8–10, Coren 51 → 1.0, brushing once a week, no care task, welfare chips, new key independent_older_children, RKC breeder tests', () => {
  const d = registry.breeds.find((b) => b.id === 'shar_pei');
  assert.deepEqual(d.name, { en: 'Shar Pei', sl: 'Šarpej' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Chinese Shar-Pei'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S664']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 309, group: 2, section: 2, origin: 'CN' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [20, 27], female: [20, 27] }, ['S660']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [46, 51], female: [46, 51] }, ['S665']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 7.28, ['S667']], ['more_than', 10, ['S664']], ['span', [8, 10], ['S661']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 51);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'once_a_week');
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 66 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task'), []);
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['independent_older_children', 'sheds', 'short_muzzle_breathing', 'eyelid_problems', 'sensitive_skin', 'shorter_lifespan', 'chases_small_pets']);
  assert.ok(registry.suitability_labels.en.tags.independent_older_children && registry.suitability_labels.sl.tags.independent_older_children);
  assert.deepEqual(d.health.map((h) => h.key), ['entropion', 'skin_fold_ear_problems', 'itchy_skin_allergy', 'shorter_face_boas', 'shar_pei_fever', 'hip_elbow_dysplasia']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => t.key), ['eye_scheme', 'dna_poag_pll', 'elbow_scheme', 'hip_scheme']);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage or a disorder count, never a non-solid or white colour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|17\.88|16\.36|one in five|brindle|merle/i);
});

test('Brussels Griffon (M5-R10-88): RKC up to 30 minutes, PetMD height, FCI 80 weight, group 9 section 3 Belgium, RKC "over 12" + PetMD 12–15, Coren 59 → 0.7, brushing 2× a week (proposal), care tasks, summer walk warning, flat-face chip, RKC breeder tests', () => {
  const d = registry.breeds.find((b) => b.id === 'brussels_griffon');
  assert.deepEqual(d.name, { en: 'Brussels Griffon', sl: 'Bruseljski grifon' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Griffon Bruxellois'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[30, 'up_to', ['S670']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 80, group: 9, section: 3, origin: 'BE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [3.5, 6], female: [3.5, 6] }, ['S669']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [18, 25], female: [18, 25] }, ['S672']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S670']], ['span', [12, 15], ['S672']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 59);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'more_than_once_a_week');
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 3000, cap_month: 3 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 2300 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 0.7 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 2 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [['fold_cleaning', 1, 7], ['tooth_brushing', 7, 7], ['groomer_visit', 1, 28]]);
  assert.ok(d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['apartment', 'children', 'other_pets']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['brachycephalic_breathing', 'needs_company', 'sheds', 'frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['flat_face_breathing', 'heat_stroke_risk', 'dental_disease_tooth_brushing', 'eye_conditions', 'kneecap_luxation', 'hip_dysplasia']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => t.key), ['inbreeding_coi', 'eye_scheme', 'boas_grading']);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never the Wikipedia McMillan figure, never a non-standard colour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|13\.3|61\.7|merle|brindle|belge/i);
});

test('Irish Setter (M5-R10-89): RKC more than 2 hours, FCI 120 height, AKC weight, group 7 section 2 Ireland, RKC "over 10", Coren 35 → 1.2, brushing 3× a week (PDSA), ear / nail tasks, no welfare chip, RKC breeder tests', () => {
  const d = registry.breeds.find((b) => b.id === 'irish_setter');
  assert.deepEqual(d.name, { en: 'Irish Setter', sl: 'Irski seter' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Red Setter'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S676']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 120, group: 7, section: 2, origin: 'IE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [31.8, 31.8], female: [27.2, 27.2] }, ['S680']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [58, 67], female: [55, 62] }, ['S675']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S676']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 35);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'more_than_once_a_week');
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1.2 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 3 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [['ear_cleaning', 1, 7], ['nail_trim', 1, 28]]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'children', 'other_pets', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'needs_company', 'sheds', 'frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['bloat_gdv', 'hip_dysplasia', 'pra_eye_disease', 'itchy_skin_allergy', 'hypothyroidism', 'epilepsy', 'certain_cancers']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => t.key), ['inbreeding_coi', 'dna_rcd4_pra', 'dna_clad', 'dna_pra_rcd1', 'elbow_scheme', 'eye_scheme', 'hip_scheme']);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never the Wikipedia McMillan figure, never red and white or black.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|12\.9|red and white|merle|brindle/i);
});

test('Anatolian Shepherd Dog (M5-R10-90): RKC more than 2 hours, FCI 331 height, AKC weight, group 2 section 2 Turkey, RKC "over 10" + WebMD 11–13, not ranked by Coren → 1.0, brushing 1× a week (PetMD), daily teeth, meal gap, no welfare chip, RKC breeder tests', () => {
  const d = registry.breeds.find((b) => b.id === 'anatolian_shepherd_dog');
  assert.deepEqual(d.name, { en: 'Anatolian Shepherd Dog', sl: 'Anatolski ovčar' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Kangal Shepherd Dog'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S685']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 331, group: 2, section: 2, origin: 'TR' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [49.9, 68.0], female: [36.3, 54.4] }, ['S686']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [72, 78], female: [65, 73] }, ['S682']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.source_ids]), [['more_than', ['S685']], ['span', ['S688']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank'), undefined);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'more_than_once_a_week');
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1.0 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [['tooth_brushing', 7, 7]]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['other_pets', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'not_for_small_children', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['bloat_gdv', 'hip_elbow_dysplasia', 'entropion']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => t.key), ['inbreeding_coi', 'hip_scheme']);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never a non-standard colour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|merle|brindle|blue eyes/i);
});

test('Pekingese (M5-R10-91): PDSA minimum 30 min, FCI 207 upper limits + PDSA 5 kg, group 9 section 8 China, PDSA "over 12" + PetMD 12–14, Coren 73 → 0.5, brushing every day (PDSA), teeth / ears / groomer (PetMD), summer walk warning, flat-face chip, RFG breeder scheme', () => {
  const d = registry.breeds.find((b) => b.id === 'pekingese');
  assert.deepEqual(d.name, { en: 'Pekingese', sl: 'Pekinezer' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Peke'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[30, 'at_least', ['S693']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 207, group: 9, section: 8, origin: 'CN' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.qualifier ?? null, f.source_ids]), [
    [{ male: [5, 5], female: [5.4, 5.4] }, 'up_to', ['S690']],
    [{ male: [5, 5], female: [5, 5] }, null, ['S693']],
  ]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [15, 22], female: [15, 22] }, ['S693']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.source_ids]), [['more_than', ['S693']], ['span', ['S694']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 73);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'every_day');
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 2300 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 0.5 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 7 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [['tooth_brushing', 7, 7], ['ear_cleaning', 1, 7], ['groomer_visit', 1, 42]]);
  assert.ok(d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), []);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['brachycephalic_breathing', 'older_children', 'needs_company', 'eyelid_problems', 'sensitive_skin', 'sheds', 'frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['flat_face_breathing', 'heat_stroke_risk', 'eyelids_turned', 'corneal_ulcers', 'dry_eye', 'pra_inherited_blindness', 'kneecap_luxation', 'dental_disease_home_brushing']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['boas_grading', 'other_scheme']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage or BOAS grade figure, never the Wikipedia McMillan figure, never merle / albino / liver.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|10%|grade 0|13\.3|merle|albino|liver/i);
});

test('Chow Chow (M5-R10-92): PDSA minimum 1 hour, FCI 205 height + PDSA 20–30 kg, group 5 section 5 China, PDSA "under 10" + PetMD 8–12, Coren 76 → 0.5, brushing every day (PDSA), no care task, not flat-faced, breeder checklist not found', () => {
  const d = registry.breeds.find((b) => b.id === 'chow_chow');
  assert.deepEqual(d.name, { en: 'Chow Chow', sl: 'Čau čau' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Chow'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'at_least', ['S700']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 205, group: 5, section: 5, origin: 'CN' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.qualifier ?? null, f.source_ids]), [[{ male: [20, 30], female: [20, 30] }, null, ['S700']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [48, 56], female: [46, 51] }, ['S696']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.source_ids]), [['less_than', ['S700']], ['span', ['S701']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 76);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'every_day');
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 0.5 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 7 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task'), []);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), []);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['not_for_small_children', 'needs_company', 'needs_mental_stimulation', 'heat_sensitive', 'eyelid_problems', 'sensitive_skin', 'shorter_lifespan', 'sheds', 'frequent_grooming', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_elbow_dysplasia', 'bloat_gdv', 'entropion', 'skin_fold_infections', 'panosteitis', 'hypothyroidism']);
  assert.equal(d.breeder_checklist.status, 'not_found');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never the Wikipedia McMillan figure, never a non-standard colour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|48\.6|6\.44|12\.1|merle|parti-colou?r|brindle/i);
});

test('Old English Sheepdog (M5-R10-93): PDSA minimum 2 hours, 56–61 cm + 27–30 kg, FCI 16 group 1 section 1 Great Britain, PDSA "over 10" + PetMD 10–12, Coren 63 → 0.7, brushing every day, groomer every 6 weeks (PDSA), no shedding fact (sources conflict), breeder checklist from the AKC breed club list', () => {
  const d = registry.breeds.find((b) => b.id === 'old_english_sheepdog');
  assert.deepEqual(d.name, { en: 'Old English Sheepdog', sl: 'Staroangleški ovčar' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Bobtail'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'at_least', ['S705']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 16, group: 1, section: 1, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.qualifier ?? null, f.source_ids]), [[{ male: [27, 30], female: [27, 30] }, null, ['S705']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [56, 61], female: [56, 61] }, ['S705']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.source_ids]), [['more_than', ['S705']], ['span', ['S706']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 63);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'every_day');
  assert.equal(d.facts.find((f) => f.field === 'shedding'), undefined);
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 0.7 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 7 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => r.params), [{ task: 'groomer_visit', actor: 'parent', times: 1, period_days: 42 }]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'not_for_small_children', 'needs_company', 'frequent_grooming', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia', 'bloat_gdv', 'deafness', 'cataracts']);
  assert.equal(d.breeder_checklist.status, 'listed');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never the Wikipedia McMillan figure, never a non-standard colour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|12\.1|merle|brown/i);
});

test('Keeshond (M5-R10-94): PDSA up to 1 hour, FCI 97 height 43–55 cm + PDSA 16–20 kg, FCI group 5 section 4 Germany, PDSA "over 10" + VCA 12–14, Coren 16 → 1.5, brushing every day (PDSA), bath every 4 weeks (VCA), no shedding fact, breeder checklist not found', () => {
  const d = registry.breeds.find((b) => b.id === 'keeshond');
  assert.deepEqual(d.name, { en: 'Keeshond', sl: 'Keeshond' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Wolfsspitz'));
  assert.ok(d.synonyms.sl.includes('volčji špic'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S709']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 97, group: 5, section: 4, origin: 'DE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.qualifier ?? null, f.source_ids]), [[{ male: [16, 20], female: [16, 20] }, null, ['S709']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [43, 55], female: [43, 55] }, ['S246']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.source_ids]), [['more_than', ['S709']], ['span', ['S710']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 16);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'every_day');
  assert.equal(d.facts.find((f) => f.field === 'shedding'), undefined);
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1.5 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 7 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => r.params), [{ task: 'bath', actor: 'parent', times: 1, period_days: 28 }]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children', 'other_pets']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['frequent_grooming', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia', 'epilepsy', 'kneecap_luxation']);
  assert.equal(d.breeder_checklist.status, 'not_found');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never a non-standard colour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|merle|white markings|parti-colou?r/i);
});

test('Standard Schnauzer (M5-R10-95): RKC up to 1 hour, FCI 182 height 45–50 cm + 14–20 kg, FCI group 2 section 1 Germany, RKC "over 10" + VCA 12–14, Coren 18 → 1.5, brushing 3× a week (PDSA), PetMD nail trim + ear cleaning weekly, bath every 4 weeks, groomer every 12 weeks, no shedding fact, RKC breeder checklist', () => {
  const d = registry.breeds.find((b) => b.id === 'standard_schnauzer');
  assert.deepEqual(d.name, { en: 'Standard Schnauzer', sl: 'Srednji šnavcer' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Mittelschnauzer'));
  assert.ok(d.synonyms.sl.includes('srednji snavcer'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S714']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 182, group: 2, section: 1, origin: 'DE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.qualifier ?? null, f.source_ids]), [[{ male: [14, 20], female: [14, 20] }, null, ['S712']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [45, 50], female: [45, 50] }, ['S712']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.source_ids]), [['more_than', ['S714']], ['span', ['S716']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 18);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'more_than_once_a_week');
  assert.equal(d.facts.find((f) => f.field === 'shedding'), undefined);
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1.5 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 3 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => r.params), [
    { task: 'nail_trim', actor: 'child', times: 1, period_days: 7 },
    { task: 'ear_cleaning', actor: 'child', times: 1, period_days: 7 },
    { task: 'bath', actor: 'parent', times: 1, period_days: 28 },
    { task: 'groomer_visit', actor: 'parent', times: 1, period_days: 84 },
  ]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['needs_mental_stimulation', 'frequent_grooming']);
  // Only existing register health keys; pulmonic stenosis / haemophilia A have no key with website words → research only.
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia', 'heart_muscle_disease', 'skin_comedo_allergy', 'pra_inherited_blindness', 'hypothyroidism', 'bladder_stones']);
  assert.equal(d.breeder_checklist.status, 'listed');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never the Wikipedia McMillan figure, never a non-standard colour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|pulmonic|haemophilia|hemophilia|black and silver|merle|brown/i);
});

test('Coton de Tulear (M5-R10-96): RKC up to 30 min, FCI 283 height 26–28 / 23–25 cm + 4–6 / 3.5–5 kg, FCI group 9 section 1 Madagascar, RKC "over 12", not Coren-ranked → 1.0, brushing every day, PetMD ear care weekly + bath every 4 weeks, RKC "Sheds: No", RKC breeder checklist', () => {
  const d = registry.breeds.find((b) => b.id === 'coton_de_tulear');
  assert.deepEqual(d.name, { en: 'Coton de Tulear', sl: 'Coton de Tulear' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Coton'));
  assert.ok(d.synonyms.sl.includes('cotonček'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[30, 'up_to', ['S724']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 283, group: 9, section: 1, origin: 'MG' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.qualifier ?? null, f.source_ids]), [[{ male: [4, 6], female: [3.5, 5] }, null, ['S722']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [26, 28], female: [23, 25] }, ['S722']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.source_ids]), [['more_than', ['S724']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank'), undefined);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'every_day');
  assert.ok(d.facts.find((f) => f.field === 'shedding'));
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 2300 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 7 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => r.params), [
    { task: 'ear_cleaning', actor: 'child', times: 1, period_days: 7 },
    { task: 'bath', actor: 'parent', times: 1, period_days: 28 },
  ]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['apartment', 'family_pet', 'children', 'other_pets', 'low_shedding']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['frequent_grooming', 'needs_company']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia', 'bleeding_disorder_vwd', 'kneecap_luxation', 'pra_inherited_blindness']);
  assert.equal(d.breeder_checklist.status, 'listed');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never the Wikipedia McMillan figure, never a non-standard colour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|14\.2|myelopathy|tricolou?r|merle/i);
});

test('English Setter (M5-R10-97): RKC more than 2 hours, FCI 2 height, PDSA weight, group 7 section 2 Great Britain, RKC "over 10", Coren 37 → 1.2, brushing 3× a week (PDSA), bath / groomer reminders, no welfare chip, RKC breeder tests', () => {
  const d = registry.breeds.find((b) => b.id === 'english_setter');
  assert.deepEqual(d.name, { en: 'English Setter', sl: 'Angleški seter' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Laverack Setter'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S731']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 2, group: 7, section: 2, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [22, 29], female: [22, 29] }, ['S732']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [65, 68], female: [61, 65] }, ['S730']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S731']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 37);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'more_than_once_a_week');
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1.2 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 3 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [['bath', 1, 42], ['groomer_visit', 1, 28]]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'children', 'other_pets', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'needs_company', 'sheds', 'frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_elbow_dysplasia', 'deafness', 'ear_infections_long_ears', 'itchy_skin_allergy', 'eyelids_turned', 'hypothyroidism', 'certain_cancers']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => t.key), ['inbreeding_coi', 'hip_scheme', 'dna_ncl8', 'elbow_scheme', 'hearing_baer']);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never the Wikipedia McMillan figure, never merle / brindle.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|13\.1|merle|brindle/i);
});

test('Lhasa Apso (M5-R10-98): RKC up to 1 hour, VCA height / weight, group 9 section 5 Tibet, RKC "over 12", Coren 68 → 0.7, brushing every day, tooth / nail / bath tasks, no welfare chip, RKC breeder tests', () => {
  const d = registry.breeds.find((b) => b.id === 'lhasa_apso');
  assert.deepEqual(d.name, { en: 'Lhasa Apso', sl: 'Lhasa apso' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Lhasa'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S740']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 227, group: 9, section: 5, origin: 'CN-XZ' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [5.9, 6.8], female: [5.9, 6.8] }, ['S742']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [25, 28], female: [25, 28] }, ['S742']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S740']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 68);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'every_day');
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 0.7 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 7 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [['tooth_brushing', 7, 7], ['nail_trim', 1, 28], ['bath', 1, 14]]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['apartment', 'children', 'other_pets', 'low_shedding']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['kneecap_luxation', 'pra_inherited_blindness', 'cataracts', 'glaucoma', 'dry_eye', 'itchy_skin_allergy', 'back_disc_disease', 'hydrocephalus']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => t.key), ['dna_pra4', 'eye_scheme']);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never the Wikipedia McMillan figure, never merle / brachycephalic.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|merle|brachycephalic/i);
});

test('Dogue de Bordeaux (M5-R10-100): RKC up to 1 hour, FCI height / PetMD weight, group 2 section 2 France, PetMD 5–8 + RKC "over 10" (conflict shown), unranked → 1.0, brushing 1× a week, walk-in-heat warning, welfare chips, RKC breeder tests', () => {
  const d = registry.breeds.find((b) => b.id === 'dogue_de_bordeaux');
  assert.deepEqual(d.name, { en: 'Dogue de Bordeaux', sl: 'Bordojska doga' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Bordeaux Mastiff'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S756']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 116, group: 2, section: 2, origin: 'FR' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [49.9, 65.8], female: [44.9, 54.4] }, ['S759']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [60, 68], female: [58, 66] }, ['S755']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['span', [5, 8], ['S759']], ['more_than', 10, ['S756']]]);
  assert.ok(!d.facts.some((f) => f.field === 'coren_rank'));
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'once_a_week');
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 50 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1.0 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.ok(!d.game.rules.some((r) => r.key === 'care_task'));
  assert.ok(d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['short_muzzle_breathing', 'sensitive_skin', 'hips_hind_legs', 'not_for_small_children', 'experienced_owner', 'drools', 'sheds', 'chases_small_pets']);
  assert.ok(!d.suitability.consider.some((t) => t.tag === 'shorter_lifespan'));
  assert.deepEqual(d.health.map((h) => h.key), ['shorter_face_boas', 'bloat_gdv', 'hip_elbow_dysplasia', 'skin_fold_care']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => t.key), ['elbow_scheme', 'eye_scheme', 'hip_scheme']);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never brindle / merle; the small-sample VetCompass median is no fact.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|merle|brindle/i);
  assert.ok(!d.facts.some((f) => JSON.stringify(f.value).includes('5.5')));
});

test('Flat-Coated Retriever (M5-R10-101): RKC more than 2 hours, FCI height / weight, group 8 section 1 Great Britain, McMillan 11.7 + RKC "under 10" (both shown), Coren 18 → 1.5, brushing 2× a week, ear / nail / bath tasks, no heat warning, RKC breeder tests', () => {
  const d = registry.breeds.find((b) => b.id === 'flat_coated_retriever');
  assert.deepEqual(d.name, { en: 'Flat-Coated Retriever', sl: 'Ravnodlaki prinašalec' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Flatcoat'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S762']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 121, group: 8, section: 1, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [27, 36], female: [25, 32] }, ['S761']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [59, 61.5], female: [56.5, 59] }, ['S761']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 11.7, ['S123']], ['less_than', 10, ['S762']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 18);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'more_than_once_a_week');
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 105 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1.5 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 2 });
  assert.equal(d.game.rules.filter((r) => r.key === 'care_task').length, 3);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'children', 'other_pets', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['shorter_lifespan', 'long_daily_exercise', 'sheds', 'frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['certain_cancers', 'bloat_gdv', 'glaucoma', 'hip_elbow_dysplasia']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['eye_scheme', 'minimum'], ['elbow_scheme', 'best_practice'], ['hip_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never yellow / merle.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|yellow/i);
});

test('Border Terrier (M5-R10-102): RKC up to 1 hour, PDSA height / FCI weight, group 3 section 1 Great Britain, McMillan 14.2 + RKC "over 12", Coren 30 → 1.2, brushing 2× a week, no care task, new health keys, RKC SLEM test', () => {
  const d = registry.breeds.find((b) => b.id === 'border_terrier');
  assert.deepEqual(d.name, { en: 'Border Terrier', sl: 'Borderski terier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.sl.includes('border terier'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S769']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 10, group: 3, section: 1, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [5.9, 7.1], female: [5.1, 6.4] }, ['S768']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [25, 28], female: [25, 28] }, ['S770']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 14.2, ['S771']], ['more_than', 12, ['S769']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 30);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'more_than_once_a_week');
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 128 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1.2 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 2 });
  assert.equal(d.game.rules.filter((r) => r.key === 'care_task').length, 0);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['children', 'apartment']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['lively_older_children', 'needs_company', 'secure_fencing', 'sheds', 'frequent_grooming', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['kneecap_luxation', 'slem_shaking_puppy', 'cecs_cramping', 'gallbladder_mucocele', 'cataracts', 'ear_infections_prone']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['dna_slem', 'minimum']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never merle / brindle.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle/i);
});

test('Leonberger (M5-R10-103): RKC more than 2 hours, FCI height / PDSA weight, group 2 section 2 Germany, McMillan 10.0 + RKC "under 10" (both shown), not ranked by Coren → 1.0, brushing 3× a week, ear / bath tasks, RKC breeder tests with four new DNA keys', () => {
  const d = registry.breeds.find((b) => b.id === 'leonberger');
  assert.deepEqual(d.name, { en: 'Leonberger', sl: 'Leonberger' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Leonberg'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S780']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 145, group: 2, section: 2, origin: 'DE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [30, 50], female: [30, 50] }, ['S781']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [72, 80], female: [65, 75] }, ['S783']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 10, ['S123']], ['less_than', 10, ['S780']]]);
  assert.ok(!d.facts.some((f) => f.field === 'coren_rank'));
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'once_a_week');
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 3 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.period_days]), [['ear_cleaning', 14], ['bath', 14]]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'children', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['shorter_lifespan', 'long_daily_exercise', 'sheds', 'frequent_grooming', 'needs_company']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_elbow_dysplasia', 'bloat_gdv', 'heart_muscle_disease', 'polyneuropathy', 'certain_cancers']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [
    ['inbreeding_coi', 'minimum'], ['elbow_scheme', 'minimum'], ['eye_scheme', 'minimum'], ['hip_scheme', 'minimum'],
    ['dna_lppn3', 'best_practice'], ['dna_lpn1', 'best_practice'], ['dna_lpn2', 'best_practice'], ['dna_lemp', 'best_practice'],
  ]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never merle / brindle.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle/i);
});

test('Beauceron (M5-R10-104): RKC more than 2 hours, FCI height / AKC chart weight, group 1 section 1 France, RKC "over 10" + PetMD 10–12 y, not ranked by Coren → 1.0, brushing 1× a week, no care task, RKC breeder tests (no new key)', () => {
  const d = registry.breeds.find((b) => b.id === 'beauceron');
  assert.deepEqual(d.name, { en: 'Beauceron', sl: 'Beauceron' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Berger de Beauce'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S787']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 44, group: 1, section: 1, origin: 'FR' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [31.8, 49.9], female: [31.8, 49.9] }, ['S268']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [65, 70], female: [61, 68] }, ['S790']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S787']], ['span', [10, 12], ['S791']]]);
  assert.ok(!d.facts.some((f) => f.field === 'coren_rank'));
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.ok(!d.game.rules.some((r) => r.key === 'care_task'));
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'children', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'sheds', 'needs_company']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia', 'bloat_gdv', 'heart_muscle_disease']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum'], ['hip_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never merle / brindle.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle/i);
});

test('Bouvier des Flandres (M5-R10-105): RKC up to 1 hour, FCI height / weight by sex, group 1 section 2 Belgium / France, McMillan 11.3 y + RKC "over 10", Coren 29 → 1.2, brushing every day, ear cleaning every 2 weeks + nails every 4 weeks, RKC breeder tests (no new key)', () => {
  const d = registry.breeds.find((b) => b.id === 'bouvier_des_flandres');
  assert.deepEqual(d.name, { en: 'Bouvier des Flandres', sl: 'Flandrijski govedar' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Flanders Cattle Dog'));
  assert.ok(d.synonyms.sl.includes('flandrijski govedar'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S795']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 191, group: 1, section: 2, origin: 'BE-FR' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [35, 40], female: [27, 35] }, ['S797']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [62, 68], female: [59, 65] }, ['S797']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 11.3, ['S123']], ['more_than', 10, ['S795']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 29);
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 102 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1.2 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 7 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [['ear_cleaning', 1, 14], ['nail_trim', 1, 28]]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['children', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['frequent_grooming', 'needs_company', 'food_motivated_weight', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_elbow_dysplasia', 'bloat_gdv', 'heart_sas', 'hypothyroidism', 'eye_conditions', 'exercise_induced_collapse']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum'], ['elbow_scheme', 'best_practice'], ['eye_scheme', 'best_practice'], ['hip_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never merle / fawn.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|fawn/i);
});

test('Borzoi (M5-R10-106): PDSA minimum 1 hour, FCI height by sex / PDSA weight, group 10 section 1 Russia, PDSA "over 10" + PetMD 9–14 y, senior 90 (proposal), Coren 75 → 0.5, brushing 3× a week, no care task, DM DNA test (other_scheme)', () => {
  const d = registry.breeds.find((b) => b.id === 'borzoi');
  assert.deepEqual(d.name, { en: 'Borzoi', sl: 'Ruski hrt' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Russian Wolfhound'));
  assert.ok(d.synonyms.sl.includes('borzoj'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'at_least', ['S800']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 193, group: 10, section: 1, origin: 'RU' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [27, 47], female: [27, 47] }, ['S800']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [75, 85], female: [68, 78] }, ['S802']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S800']], ['span', [9, 14], ['S803']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 75);
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 0.5 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 3 });
  assert.ok(!d.game.rules.some((r) => r.key === 'care_task'));
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits, []);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['frequent_grooming', 'not_for_small_children', 'experienced_owner', 'needs_company', 'sheds', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['bloat_gdv', 'degenerative_myelopathy', 'hip_elbow_dysplasia', 'eye_conditions']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['dna_dm', 'other_scheme']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never merle / chocolate / lilac.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|chocolate|lilac/i);
});

test('Japanese Chin (M5-R10-107): RKC up to 30 minutes, RKC standard weight / PetMD height, group 9 section 8 Japan, McMillan 12.5 y + RKC "over 10" + PetMD 10–12 y, senior 113, Coren 62 → 0.7, brushing 2× a week, ear cleaning every 2 weeks + bath every 4 weeks, heat warning, eye + BOAS schemes', () => {
  const d = registry.breeds.find((b) => b.id === 'japanese_chin');
  assert.deepEqual(d.name, { en: 'Japanese Chin', sl: 'Japonski čin' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Japanese Spaniel'));
  assert.ok(d.synonyms.sl.includes('japonski cin'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[30, 'up_to', ['S805']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 206, group: 9, section: 8, origin: 'JP' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [1.8, 3.2], female: [1.8, 3.2] }, ['S806']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [20, 28], female: [20, 28] }, ['S809']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.source_ids]), [['median', ['S123']], ['more_than', ['S805']], ['span', ['S809']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 62);
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 113 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 2300 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 0.7 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 2 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [['ear_cleaning', 1, 14], ['bath', 1, 28]]);
  assert.ok(d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['apartment', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['brachycephalic_breathing', 'needs_company', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['flat_face_breathing', 'heat_stroke_risk', 'gm2_gangliosidosis', 'kneecap_luxation', 'cataracts', 'mitral_valve_disease']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum'], ['eye_scheme', 'best_practice'], ['boas_grading', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never merle / tricolour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|tricolou?r/i);
});

test('Norwich Terrier (M5-R10-108): RKC up to 1 hour, UKC standard weight / FCI height, group 3 section 2 Great Britain, RKC "over 10" + PetMD 12–15 y, senior 90, Coren 38 → 1.2, brushing 2× a week, teeth weekly + nails every 4 weeks + bath every 12 weeks, no heat warning, genetic diversity only', () => {
  const d = registry.breeds.find((b) => b.id === 'norwich_terrier');
  assert.deepEqual(d.name, { en: 'Norwich Terrier', sl: 'Norwich terier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Norwich'));
  assert.ok(d.synonyms.sl.includes('norwiški terier'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S813']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 72, group: 3, section: 2, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [5.4, 5.4], female: [5.4, 5.4] }, ['S815']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [25, 25], female: [25, 25] }, ['S812']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.source_ids]), [['more_than', ['S813']], ['span', ['S814']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 38);
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1.2 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 2 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [['tooth_brushing', 1, 7], ['nail_trim', 1, 28], ['bath', 1, 84]]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['apartment', 'family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['needs_mental_stimulation', 'secure_fencing', 'sheds', 'frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['kneecap_luxation', 'dental_disease_home_brushing', 'collapsing_trachea']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never merle / brindle.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle/i);
});

test('Miniature Bull Terrier (M5-R10-109): RKC up to 1 hour, PetMD weight / height (FCI: no weight limit), group 3 section 3 Great Britain, RKC "over 10" + PetMD 11–13 y, senior 90, unranked → 1.0, brushing 1× a week, no care task, no heat warning, RKC genetic diversity + PLL + eye scheme', () => {
  const d = registry.breeds.find((b) => b.id === 'miniature_bull_terrier');
  assert.deepEqual(d.name, { en: 'Miniature Bull Terrier', sl: 'Miniaturni bulterier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Mini Bull Terrier'));
  assert.ok(d.synonyms.sl.includes('mini bulterier'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S820']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 359, group: 3, section: 3, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [8.2, 12.7], female: [8.2, 12.7] }, ['S821']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [25, 36], female: [25, 36] }, ['S821']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.source_ids]), [['more_than', ['S820']], ['span', ['S821']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank'), undefined);
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task'), []);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['needs_mental_stimulation', 'needs_company', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['primary_lens_luxation', 'deafness', 'mitral_valve_disease', 'kneecap_luxation', 'hereditary_nephritis_pkd']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum'], ['dna_pll', 'best_practice'], ['eye_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never merle / blue / liver.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|\bblue\b|\bliver\b/i);
});

test('Schipperke (M5-R10-110): RKC up to 1 hour, FCI standard weight / PetMD height, group 1 section 1 Belgium, McMillan 14.2 y + RKC "over 12", senior 128, Coren 15 → 1.5, brushing 2× a week, teeth daily + ears every 2 weeks + bath every 4 weeks, no heat warning, RKC genetic diversity + MPS IIIB + T-box', () => {
  const d = registry.breeds.find((b) => b.id === 'schipperke');
  assert.deepEqual(d.name, { en: 'Schipperke', sl: 'Schipperke' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Little Captain'));
  assert.ok(d.synonyms.sl.includes('šiperke'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S826']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 83, group: 1, section: 1, origin: 'BE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [3, 9], female: [3, 9] }, ['S825']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [25, 33], female: [25, 33] }, ['S827']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.source_ids]), [['median', ['S771']], ['more_than', ['S826']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 15);
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 128 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1.5 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 2 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [['tooth_brushing', 7, 7], ['ear_cleaning', 1, 14], ['bath', 1, 28]]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['apartment', 'family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['needs_mental_stimulation', 'sheds', 'frequent_grooming', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['mucopolysaccharidosis_mps3b', 'kneecap_luxation', 'legg_perthes', 'pra_inherited_blindness', 'hypothyroidism', 'dental_disease_home_brushing']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum'], ['dna_mps3b', 'best_practice'], ['dna_tbox', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never merle / brindle.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle/i);
});

test('Belgian Tervuren (M5-R10-111): RKC more than 2 hours, FCI standard 15 weight / height, group 1 section 1 Belgium, RKC "over 10" → senior 90, Coren 14 → 1.5, brushing 1× a week, ears weekly + bath every 4 weeks, no heat warning, RKC genetic diversity + elbow / eye / hip schemes', () => {
  const d = registry.breeds.find((b) => b.id === 'belgian_tervuren');
  assert.deepEqual(d.name, { en: 'Belgian Tervuren', sl: 'Belgijski ovčar tervuren' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Tervueren'));
  assert.ok(d.synonyms.sl.includes('tervuren'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S830']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 15, group: 1, section: 1, origin: 'BE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [25, 30], female: [20, 25] }, ['S313']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [60, 66], female: [56, 62] }, ['S313']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.source_ids]), [['more_than', ['S830']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 14);
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1.5 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [['ear_cleaning', 1, 7], ['bath', 1, 28]]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'may_herd_children', 'needs_mental_stimulation', 'sheds', 'frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_elbow_dysplasia', 'pra_inherited_blindness', 'hypothyroidism', 'bleeding_disorder_vwd', 'bloat_gdv']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum'], ['elbow_scheme', 'best_practice'], ['eye_scheme', 'best_practice'], ['hip_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never merle / brindle.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle/i);
});

test('Toy Fox Terrier (M5-R10-112): PetMD at least an hour, PetMD weight, AKC height, no FCI fact, PetMD 13–15, unranked → 1.0, senior 117, brushing 2× a week, teeth daily + ears weekly + nails every 4 weeks, chips, breeder club tests', () => {
  const d = registry.breeds.find((b) => b.id === 'toy_fox_terrier');
  assert.deepEqual(d.name, { en: 'Toy Fox Terrier', sl: 'Toy fox terier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Amertoy'));
  assert.ok(d.synonyms.en.includes('American Toy Terrier'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'at_least', ['S833']]]);
  // An AKC-only breed: no FCI standard → no fci_standard fact, never a guessed number.
  assert.equal(d.facts.find((f) => f.field === 'fci_standard'), undefined);
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [1.8, 4.1], female: [1.8, 4.1] }, ['S833']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [21.5, 28], female: [21.5, 28] }, ['S835']]]);
  // PetMD span only — the WebMD span is the same fact; McMillan via Wikipedia (tier C) is never exported.
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['span', [13, 15], ['S833']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank'), undefined);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'once_a_week');
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 117 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 2 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [
    ['tooth_brushing', 7, 7],
    ['ear_cleaning', 1, 7],
    ['nail_trim', 1, 28],
  ]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), []);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['older_children', 'needs_company', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['kneecap_luxation', 'legg_perthes', 'bleeding_disorder_vwd', 'primary_lens_luxation', 'hypothyroidism']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['dna_pll', 'other_scheme'], ['patella_scheme', 'other_scheme'], ['dna_chg', 'other_scheme'], ['dna_sca', 'other_scheme']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never merle / brindle.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle/i);
});

test('Gordon Setter (M5-R10-113): RKC more than 2 h, FCI height / weight, RKC over 10 years, Coren 34 → 1.2, senior 90, brushing every day, teeth daily + bath every 4 weeks, chips, RKC tests', () => {
  const d = registry.breeds.find((b) => b.id === 'gordon_setter');
  assert.deepEqual(d.name, { en: 'Gordon Setter', sl: 'Gordonski seter' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Black and Tan Setter'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S842']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 6, group: 7, section: 2, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [29.5, 29.5], female: [25.5, 25.5] }, ['S841']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [66, 66], female: [62, 62] }, ['S841']]]);
  // RKC band only — McMillan via Wikipedia (tier C) is never exported.
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S842']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 34);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'more_than_once_a_week');
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1.2 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 7 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [
    ['tooth_brushing', 7, 7],
    ['bath', 1, 28],
  ]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'sheds', 'frequent_grooming', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_elbow_dysplasia', 'bloat_gdv', 'itchy_skin_allergy', 'hypothyroidism', 'pra_inherited_blindness']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum'], ['dna_rcd4_pra', 'minimum'], ['hip_scheme', 'minimum'], ['eye_scheme', 'best_practice'], ['elbow_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never merle / brindle / belton.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle|belton/i);
});

test('Afghan Hound (M5-R10-114): RKC more than 2 h, FCI height, AKC weight, RKC over 10 years, Coren 79 → 0.5, senior 90, brushing every day, teeth daily + bath every week, origin Afghanistan, chips, RKC tests', () => {
  const d = registry.breeds.find((b) => b.id === 'afghan_hound');
  assert.deepEqual(d.name, { en: 'Afghan Hound', sl: 'Afganski hrt' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Tazi'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S850']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 228, group: 10, section: 1, origin: 'AF' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.qualifier, f.source_ids]), [[{ male: [27.2, 27.2], female: [22.7, 22.7] }, 'about', ['S854']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [68, 74], female: [63, 69] }, ['S849']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S850']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 79);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'every_day');
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 0.5 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 7 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [
    ['tooth_brushing', 7, 7],
    ['bath', 1, 7],
  ]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'children', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'sheds', 'frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia', 'bloat_gdv', 'hypothyroidism', 'panosteitis']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum'], ['hip_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never merle.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle/i);
});

test('Australian Silky Terrier (M5-R10-115): RKC up to 30 min, FCI height, PetMD weight, RKC over 12 years, Coren 37 → 1.2, senior 108, brushing every day, teeth daily + ears every 2 weeks + bath every 4 weeks, origin Australia, chips, RKC tests', () => {
  const d = registry.breeds.find((b) => b.id === 'australian_silky_terrier');
  assert.deepEqual(d.name, { en: 'Australian Silky Terrier', sl: 'Avstralski svilnati terier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Silky Terrier'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[30, 'up_to', ['S856']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 236, group: 3, section: 4, origin: 'AU' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.qualifier, f.source_ids]), [[{ male: [4.5, 4.5], female: [4.5, 4.5] }, 'about', ['S857']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [23, 26], female: [23, 26] }, ['S855']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S856']], ['span', [13, 15], ['S857']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 37);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'every_day');
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 3000, cap_month: 3 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 2300 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1.2 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 7 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [
    ['tooth_brushing', 7, 7],
    ['ear_cleaning', 1, 14],
    ['bath', 1, 28],
  ]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['apartment', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['sheds', 'frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['kneecap_luxation', 'legg_perthes', 'liver_shunt', 'cataracts', 'pra_inherited_blindness', 'dental_disease_tooth_brushing']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never the Wikipedia McMillan number.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|13\.3/i);
});

test('Parson Russell Terrier (M5-R10-116): RKC up to 1 h, FCI ideal height, PDSA weight, RKC over 12 years, unranked → 1.0, senior 108, brushing once a week, teeth daily + ears and bath every 2 weeks, origin Great Britain, chips, RKC tests', () => {
  const d = registry.breeds.find((b) => b.id === 'parson_russell_terrier');
  assert.deepEqual(d.name, { en: 'Parson Russell Terrier', sl: 'Parson russell terier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Parson Jack Russell Terrier'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S865']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 339, group: 3, section: 1, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [6, 8], female: [6, 8] }, ['S866']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [36, 36], female: [33, 33] }, ['S864']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S865']], ['span', [13, 15], ['S868']]]);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'once_a_week');
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.times, r.params.period_days]), [
    ['tooth_brushing', 7, 7],
    ['ear_cleaning', 1, 14],
    ['bath', 1, 14],
  ]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['sheds', 'needs_company', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['kneecap_luxation', 'primary_lens_luxation', 'cataracts', 'glaucoma', 'inherited_ataxia', 'deafness', 'dental_disease_tooth_brushing']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum'], ['dna_loa', 'minimum'], ['dna_pll', 'minimum'], ['dna_sca', 'best_practice'], ['eye_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never the Wikipedia McMillan number.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|13\.8/i);
});

test('Wire Fox Terrier (M5-R10-117): RKC up to 1 h, FCI height limit, AKC weight, RKC over 12 years, Coren 51 → 1.0, senior 108, brushing twice a week, teeth daily + nails and bath every 4 weeks + groomer every 12 weeks, origin Great Britain, chips, RKC tests', () => {
  const d = registry.breeds.find((b) => b.id === 'wire_fox_terrier');
  assert.deepEqual(d.name, { en: 'Wire Fox Terrier', sl: 'Ostrodlaki foksterier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Fox Terrier (Wire)'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S872']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 169, group: 3, section: 1, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [7.7, 8.6], female: [6.8, 7.7] }, ['S876']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [39, 39], female: [39, 39] }, ['S871']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S872']], ['span', [12, 15], ['S874']]]);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'more_than_once_a_week');
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 51);
  // RKC 'Sheds: Yes' vs PetMD / WebMD minimal shedding → no shedding fact.
  assert.ok(!d.facts.some((f) => f.field === 'shedding'));
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 2 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.actor, r.params.times, r.params.period_days]), [
    ['tooth_brushing', 'child', 7, 7],
    ['nail_trim', 'child', 1, 28],
    ['groomer_visit', 'parent', 1, 84],
    ['bath', 'parent', 1, 28],
  ]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['primary_lens_luxation', 'legg_perthes', 'cataracts', 'itchy_skin_allergy', 'kneecap_luxation', 'glaucoma', 'dental_disease_tooth_brushing']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum'], ['eye_scheme', 'best_practice']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never the Wikipedia McMillan number.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle|13\.5/i);
});

test('Manchester Terrier (M5-R10-119): PDSA up to 1 h, FCI ideal height, CKC weight, PDSA over 12 years, Coren 32 → 1.2, senior 108, brushing once a week, teeth daily, origin Great Britain, chips, not checked breeder list', () => {
  const d = registry.breeds.find((b) => b.id === 'manchester_terrier');
  assert.deepEqual(d.name, { en: 'Manchester Terrier', sl: 'Manchesterski terier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.ok(d.synonyms.en.includes('Black and Tan Terrier'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S889']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 71, group: 3, section: 1, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [5.5, 10], female: [5.5, 10] }, ['S892']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [41, 41], female: [38, 38] }, ['S888']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S889']], ['span', [15, 17], ['S891']]]);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'once_a_week');
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 32);
  assert.ok(!d.facts.some((f) => f.field === 'shedding'));
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1.2 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.actor, r.params.times, r.params.period_days]), [['tooth_brushing', 'child', 7, 7]]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['cold_sensitive', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['bleeding_disorder_vwd', 'heart_muscle_disease', 'legg_perthes', 'hypothyroidism', 'primary_lens_luxation']);
  // The RKC health-testing section was not reachable → no breeder checklist entry.
  assert.equal(d.breeder_checklist.status, 'not_checked');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never the Wikipedia median.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle|12\.8/i);
});

test('Tibetan Terrier (M5-R10-121): PDSA about 1 h, PDSA height, CKC weight, PDSA over 12 years, Coren 62 → 0.7, senior 108, brushing every day, teeth daily, origin Tibet, chips, not checked breeder list', () => {
  const d = registry.breeds.find((b) => b.id === 'tibetan_terrier');
  assert.deepEqual(d.name, { en: 'Tibetan Terrier', sl: 'Tibetanski terier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'about', ['S905']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 209, group: 9, section: 5, origin: 'CN-XZ' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [8.25, 13.5], female: [8.25, 13.5] }, ['S909']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [36, 41], female: [36, 41] }, ['S905']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S905']], ['span', [15, 16], ['S907']]]);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'every_day');
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 62);
  assert.ok(!d.facts.some((f) => f.field === 'shedding'));
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 0.7 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 7 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.actor, r.params.times, r.params.period_days]), [['tooth_brushing', 'child', 7, 7]]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['frequent_grooming', 'needs_company']);
  assert.deepEqual(d.health.map((h) => h.key), ['kneecap_luxation', 'primary_lens_luxation', 'pra_inherited_blindness', 'extra_eyelashes', 'cataracts', 'hip_dysplasia', 'diabetes_mellitus']);
  // The RKC health-testing section was not reachable → no breeder checklist entry.
  assert.equal(d.breeder_checklist.status, 'not_checked');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never merle / chocolate / liver.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|chocolate|liver|brindle/i);
});

test('Greyhound (M5-R10-122): PDSA about 1 h, FCI ideal height, AKC weight, VetCompass median 11.4 → senior 103, Coren 46 → 1.0, brushing 1×/week, teeth daily, origin GB, chips, not checked breeder list', () => {
  const d = registry.breeds.find((b) => b.id === 'greyhound');
  assert.deepEqual(d.name, { en: 'Greyhound', sl: 'Angleški hrt' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'about', ['S914']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 158, group: 10, section: 3, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [29.5, 31.8], female: [27.2, 29.5] }, ['S918']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [71, 76], female: [68, 71] }, ['S913']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 11.4, ['S920']], ['more_than', 10, ['S914']], ['span', [10, 13], ['S917']]]);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'once_a_week');
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 46);
  assert.ok(!d.facts.some((f) => f.field === 'shedding'));
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 103 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.actor, r.params.times, r.params.period_days]), [['tooth_brushing', 'child', 7, 7]]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['bloat_gdv', 'periodontal_disease', 'pra_eye_disease', 'bleeding_disorder_vwd']);
  // The RKC health-testing section was not reachable → no breeder checklist entry.
  assert.equal(d.breeder_checklist.status, 'not_checked');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never merle, never the Wikipedia (McMillan) 11.5 y.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|11\.5/i);
});

test('Xoloitzcuintli (M5-R10-123): PetMD about 20 min, FCI 25–60 cm, WebMD 10–55 lb, PetMD 13–18 y → senior 117 (proposal), unranked → 1.0, no brushing, teeth 2×/week, origin MX, chips, not checked breeder list', () => {
  const d = registry.breeds.find((b) => b.id === 'xoloitzcuintli');
  assert.deepEqual(d.name, { en: 'Xoloitzcuintli', sl: 'Mehiški goli pes' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[20, 'about', ['S926']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 234, group: 5, section: 6, origin: 'MX' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [4.5, 24.9], female: [4.5, 24.9] }, ['S928']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [25, 60], female: [25, 60] }, ['S924']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['span', [13, 18], ['S926']]]);
  assert.equal(d.facts.find((f) => f.field === 'size').value, 'small_medium');
  assert.ok(!d.facts.some((f) => ['coren_rank', 'grooming_frequency', 'shedding', 'coat'].includes(f.field)));
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 2000, cap_month: 2 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 117 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 1500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.ok(!d.game.rules.some((r) => r.key === 'grooming_rule'));
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.actor, r.params.times, r.params.period_days]), [['tooth_brushing', 'child', 2, 7]]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['sun_protection', 'cold_sensitive', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['bare_skin_sun_cold', 'kneecap_luxation']);
  // The RKC health-testing section was not reachable → no breeder checklist entry.
  assert.equal(d.breeder_checklist.status, 'not_checked');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never merle / brindle / sable.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle|sable/i);
});

test('Spinone Italiano (M5-R10-124): PDSA more than 2 h, FCI height + weight, PDSA over 10 years → senior 90, not ranked → 1.0, brushing 3×/week, teeth daily, nails weekly, origin IT, chips, not checked breeder list', () => {
  const d = registry.breeds.find((b) => b.id === 'spinone_italiano');
  assert.deepEqual(d.name, { en: 'Spinone Italiano', sl: 'Italijanski ostrodlaki ptičar' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S936']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 165, group: 7, section: 1, origin: 'IT' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [32, 37], female: [28, 30] }, ['S935']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [60, 70], female: [58, 65] }, ['S935']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S936']], ['span', [10, 12], ['S937']]]);
  assert.ok(!d.facts.some((f) => f.field === 'coren_rank'));
  assert.ok(!d.facts.some((f) => f.field === 'shedding' || f.field === 'grooming_frequency'));
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 3 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.actor, r.params.times, r.params.period_days]), [['tooth_brushing', 'child', 7, 7], ['nail_trim', 'child', 1, 7]]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'needs_company']);
  assert.deepEqual(d.health.map((h) => h.key), ['bloat_gdv', 'hip_elbow_dysplasia', 'inherited_ataxia', 'eyelids_turned', 'hypothyroidism', 'itchy_skin_allergy', 'epilepsy', 'panosteitis']);
  // The RKC health-testing section was not reachable → no breeder checklist entry.
  assert.equal(d.breeder_checklist.status, 'not_checked');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never black / tricolour, never the tier-C KC survey 8.7 y.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|tricolou?r|8\.7/i);
});

test('Pointer (M5-R10-125): PDSA more than 2 h, FCI height, UKC weight, PDSA over 12 years → senior 108, Coren 43 → 1.0, brushing 1×/week, teeth daily, origin GB, chips, not checked breeder list', () => {
  const d = registry.breeds.find((b) => b.id === 'pointer');
  assert.deepEqual(d.name, { en: 'Pointer', sl: 'Angleški pointer' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S944']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 1, group: 7, section: 2, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [24.9, 34], female: [20, 29.5] }, ['S947']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [63, 69], female: [61, 66] }, ['S943']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S944']], ['span', [10, 12], ['S945']]]);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 43);
  assert.ok(!d.facts.some((f) => f.field === 'shedding'));
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.actor, r.params.times, r.params.period_days]), [['tooth_brushing', 'child', 7, 7]]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'not_for_small_children', 'secure_fencing']);
  assert.deepEqual(d.health.map((h) => h.key), ['bloat_gdv', 'hip_elbow_dysplasia', 'pra_inherited_blindness', 'eyelids_turned', 'cataracts', 'hypothyroidism']);
  // The RKC health-testing section was not reachable → no breeder checklist entry.
  assert.equal(d.breeder_checklist.status, 'not_checked');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never tricolour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|tricolou?r/i);
});

test('Mudi (M5-R10-126): RKC up to 1 h, FCI height, PetMD weight, RKC over 10 years → senior 90, unranked → 1.0, brushing 1×/week, no care task, origin HU, chips, no recommended health screening', () => {
  const d = registry.breeds.find((b) => b.id === 'mudi');
  assert.deepEqual(d.name, { en: 'Mudi', sl: 'Mudi' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S950']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 238, group: 1, section: 1, origin: 'HU' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [8.2, 13.2], female: [8.2, 13.2] }, ['S952']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [41, 47], female: [38, 44] }, ['S949']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S950']], ['span', [12, 14], ['S952']]]);
  assert.ok(!d.facts.some((f) => f.field === 'coren_rank' && f.value !== null));
  assert.ok(d.facts.some((f) => f.field === 'shedding'));
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.ok(!d.game.rules.some((r) => r.key === 'care_task'));
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['needs_mental_stimulation', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_elbow_dysplasia', 'epilepsy', 'cataracts', 'kneecap_luxation']);
  // RKC: no recommended pre-breeding health screening (S950).
  assert.equal(d.breeder_checklist.status, 'none_recommended');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never sable / tan points.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|sable/i);
});

test('Welsh Terrier (M5-R10-127): RKC up to 1 h, FCI height limit + weight, RKC over 12 years → senior 108, Coren Average → 1.0, brushing 3×/week, teeth daily + groomer and bath every 8 weeks, origin GB, chips incl. defensive_older_children, RKC PLL test', () => {
  const d = registry.breeds.find((b) => b.id === 'welsh_terrier');
  assert.deepEqual(d.name, { en: 'Welsh Terrier', sl: 'Valižanski terier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S956']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 78, group: 3, section: 1, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [9, 9.5], female: [9, 9.5] }, ['S955']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [39, 39], female: [39, 39] }, ['S955']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S956']], ['span', [12, 15], ['S958']]]);
  assert.ok(!d.facts.some((f) => f.field === 'coren_rank' && f.value !== null));
  assert.ok(d.facts.some((f) => f.field === 'shedding'));
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 3 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => r.params), [
    { task: 'tooth_brushing', actor: 'child', times: 7, period_days: 7 },
    { task: 'groomer_visit', actor: 'parent', times: 1, period_days: 56 },
    { task: 'bath', actor: 'parent', times: 1, period_days: 56 },
  ]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['defensive_older_children', 'secure_fencing', 'sheds', 'chases_small_pets']);
  assert.ok(registry.suitability_labels.en.tags.defensive_older_children && registry.suitability_labels.sl.tags.defensive_older_children);
  assert.deepEqual(d.health.map((h) => h.key), ['primary_lens_luxation', 'glaucoma', 'hip_dysplasia', 'itchy_skin_allergy', 'dry_eye', 'legg_perthes', 'kneecap_luxation', 'cataracts', 'epilepsy', 'addisons_disease']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.deepEqual(d.breeder_checklist.tests.map((t) => [t.key, t.level]), [['inbreeding_coi', 'minimum'], ['dna_pll', 'minimum']]);
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never a non-standard colour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle/i);
});

test('Norwegian Elkhound (M5-R10-128): PetMD 1 h, FCI ideal heights, AKC weight, PetMD 12–15 years → senior 108 (proposal), Coren 36 → 1.2, brushing every day, teeth daily, origin NO, chips incl. heat_sensitive, checklist not_found', () => {
  const d = registry.breeds.find((b) => b.id === 'norwegian_elkhound');
  assert.deepEqual(d.name, { en: 'Norwegian Elkhound', sl: 'Norveški losovec' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'about', ['S963']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 242, group: 5, section: 2, origin: 'NO' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [24.9, 24.9], female: [21.8, 21.8] }, ['S961']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [52, 52], female: [49, 49] }, ['S960']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['span', [12, 15], ['S963']]]);
  assert.ok(d.facts.some((f) => f.field === 'coren_rank' && f.value === 36));
  assert.ok(d.facts.some((f) => f.field === 'shedding'));
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1.2 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 7 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => r.params), [
    { task: 'tooth_brushing', actor: 'child', times: 7, period_days: 7 },
  ]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['needs_mental_stimulation', 'secure_fencing', 'frequent_grooming', 'sheds', 'heat_sensitive']);
  assert.deepEqual(d.health.map((h) => h.key), ['fanconi_kidney_disease', 'pra_inherited_blindness', 'hip_dysplasia', 'kneecap_luxation', 'hypothyroidism', 'weight_gain']);
  assert.equal(d.breeder_checklist.status, 'not_found');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never a non-grey colour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle|black and tan/i);
});

test('American Hairless Terrier (M5-R10-129): Dogs NSW 20 min, standard height, PetMD weight, PetMD 14–16 + Dogs Victoria 12–14 years → senior 126 (proposal), unranked → 1.0, no FCI fact, teeth daily, nails + bath weekly, sun / cold chips, checklist listed', () => {
  const d = registry.breeds.find((b) => b.id === 'american_hairless_terrier');
  assert.deepEqual(d.name, { en: 'American Hairless Terrier', sl: 'Ameriški goli terier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[20, 'about', ['S973']]]);
  // Not FCI-recognised, not ranked by Coren → neither fact, never a guessed number.
  assert.ok(!d.facts.some((f) => f.field === 'fci_standard'));
  assert.ok(!d.facts.some((f) => f.field === 'coren_rank'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [5.4, 12.7], female: [5.4, 12.7] }, ['S971']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [30.5, 40.6], female: [30.5, 40.6] }, ['S967']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['span', [14, 16], ['S971']], ['span', [12, 14], ['S974']]]);
  // Hairless: no coat / grooming / shedding fact, no brushing rule.
  assert.ok(!d.facts.some((f) => ['coat', 'grooming_frequency', 'shedding'].includes(f.field)));
  assert.ok(!d.game.rules.some((r) => r.key === 'grooming_rule'));
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 2000, cap_month: 2 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 126 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 1500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => r.params), [
    { task: 'tooth_brushing', actor: 'child', times: 7, period_days: 7 },
    { task: 'nail_trim', actor: 'child', times: 1, period_days: 7 },
    { task: 'bath', actor: 'parent', times: 1, period_days: 7 },
  ]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['sun_protection', 'cold_sensitive', 'needs_mental_stimulation', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['bare_skin_sun_cold', 'kneecap_luxation', 'legg_perthes', 'primary_lens_luxation', 'deafness']);
  assert.equal(d.breeder_checklist.status, 'listed');
  assert.ok(d.breeder_checklist.tests.some((t) => t.key === 'legg_perthes_scheme'));
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never a merle / albino colour.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|albino/i);
});

test('Tibetan Spaniel (M5-R10-130): PDSA about 1 h, FCI height + weight, McMillan 15.2 y → senior 137, Coren 46 → 1.0, brushing 2× a week, teeth / ears / nails / bath, origin Tibet, chips, not checked breeder list', () => {
  const d = registry.breeds.find((b) => b.id === 'tibetan_spaniel');
  assert.deepEqual(d.name, { en: 'Tibetan Spaniel', sl: 'Tibetanski španjel' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'about', ['S981']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 231, group: 9, section: 5, origin: 'CN-XZ' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [4.1, 6.8], female: [4.1, 6.8] }, ['S980']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [25.4, 25.4], female: [25.4, 25.4] }, ['S980']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['median', 15.2, ['S771']], ['more_than', 12, ['S981']]]);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'more_than_once_a_week');
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 46);
  assert.ok(!d.facts.some((f) => f.field === 'shedding'));
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 137 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 2 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.actor, r.params.times, r.params.period_days]), [
    ['tooth_brushing', 'child', 7, 7],
    ['ear_cleaning', 'child', 1, 7],
    ['nail_trim', 'child', 1, 28],
    ['bath', 'parent', 1, 28],
  ]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['needs_company', 'older_children', 'secure_fencing', 'heat_sensitive']);
  assert.equal(d.breeder_checklist.status, 'not_checked');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never merle, never the hazard ratio.
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|HR 0/i);
});

test('Black Russian Terrier (M5-R10-131): RKC more than 2 h, FCI height + weight, RKC over 10 y → senior 90, unranked → 1.0, brushing every day, ears / nails / groomer, origin Russia, chips, RKC breeder list', () => {
  const d = registry.breeds.find((b) => b.id === 'black_russian_terrier');
  assert.deepEqual(d.name, { en: 'Black Russian Terrier', sl: 'Ruski črni terier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S986']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 327, group: 2, section: 1, origin: 'RU' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [50, 60], female: [45, 50] }, ['S985']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [72, 76], female: [68, 72] }, ['S985']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 10, ['S986']]]);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'every_day');
  assert.equal(d.facts.find((f) => f.field === 'shedding').value, 'no');
  assert.ok(!d.facts.some((f) => f.field === 'coren_rank'));
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 12000, cap_month: 12 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 7 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.actor, r.params.times, r.params.period_days]), [
    ['ear_cleaning', 'child', 1, 7],
    ['nail_trim', 'child', 1, 7],
    ['groomer_visit', 'parent', 1, 42],
  ]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'children', 'large_home', 'low_shedding']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'frequent_grooming', 'not_for_small_children']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_elbow_dysplasia', 'pra_inherited_blindness', 'bladder_stones', 'laryngeal_paralysis_polyneuropathy', 'bloat_gdv']);
  assert.equal(d.breeder_checklist.status, 'listed');
  const json = JSON.stringify(d);
  // Never "hypoallergenic", never a percentage, never the Wikipedia 10.9 y (tier C).
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|10\.9/i);
});

test('Neapolitan Mastiff (M5-R10-132): RKC up to 1 h, FCI height + weight, RKC under 10 y, senior 74 (Claude), unranked → 1.0, brushing weekly, folds + bath, origin Italy, chips, RKC breeder list', () => {
  const d = registry.breeds.find((b) => b.id === 'neapolitan_mastiff');
  assert.deepEqual(d.name, { en: 'Neapolitan Mastiff', sl: 'Napolitanski mastif' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S994']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 197, group: 2, section: 2, origin: 'IT' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [60, 70], female: [50, 60] }, ['S993']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [65, 75], female: [60, 68] }, ['S993']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['less_than', 10, ['S994']]]);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'once_a_week');
  assert.equal(d.facts.find((f) => f.field === 'shedding').value, 'yes');
  assert.ok(!d.facts.some((f) => f.field === 'coren_rank'));
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 74 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.actor, r.params.times, r.params.period_days]), [
    ['fold_cleaning', 'child', 7, 7],
    ['bath', 'parent', 1, 28],
  ]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.ok(!d.game.rules.some((r) => r.key === 'meal_exercise_gap'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['not_for_small_children', 'shorter_lifespan', 'eyelid_problems', 'sheds', 'drools']);
  assert.deepEqual(d.health.map((h) => h.key), ['eyelid_problems', 'bloat_gdv', 'heart_muscle_disease', 'wobbler_syndrome', 'back_disc_disease', 'hip_elbow_dysplasia', 'hypothyroidism', 'epilepsy', 'certain_cancers']);
  assert.equal(d.breeder_checklist.status, 'listed');
  const json = JSON.stringify(d);
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|8\.17/i);
});

test('Finnish Lapphund (M5-R10-133): RKC up to 1 h, FCI height, PetMD weight, RKC over 12 y → senior 108, unranked → 1.0, brushing weekly, teeth + nails + bath, origin Finland, chips, RKC breeder list', () => {
  const d = registry.breeds.find((b) => b.id === 'finnish_lapphund');
  assert.deepEqual(d.name, { en: 'Finnish Lapphund', sl: 'Finski laponski pes' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S1004']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 189, group: 5, section: 3, origin: 'FI' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [15, 24], female: [15, 24] }, ['S1006']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [46, 52], female: [41, 47] }, ['S1003']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.value, f.source_ids]), [['more_than', 12, ['S1004']]]);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'once_a_week');
  assert.equal(d.facts.find((f) => f.field === 'shedding').value, 'yes');
  assert.ok(!d.facts.some((f) => f.field === 'coren_rank'));
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 6000, cap_month: 6 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.actor, r.params.times, r.params.period_days]), [
    ['tooth_brushing', 'child', 7, 7],
    ['nail_trim', 'child', 1, 28],
    ['bath', 'parent', 1, 28],
  ]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.ok(!d.game.rules.some((r) => r.key === 'meal_exercise_gap'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['needs_company', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_elbow_dysplasia', 'pra_eye_disease']);
  assert.equal(d.breeder_checklist.status, 'listed');
  const json = JSON.stringify(d);
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle/i);
});

test('Norfolk Terrier (M5-R10-134): RKC up to 1 h, FCI height, UKC weight, RKC over 10 y → senior 90, Coren 56 → 0.7, brushing 2×, teeth + ears + bath + groomer, chips, no RKC tests', () => {
  const d = registry.breeds.find((b) => b.id === 'norfolk_terrier');
  assert.deepEqual(d.name, { en: 'Norfolk Terrier', sl: 'Norfolk terier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S1011']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 272, group: 3, section: 2, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [5, 5.4], female: [5, 5.4] }, ['S1016']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [25, 25], female: [25, 25] }, ['S1010']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.source_ids]), [['more_than', ['S1011']], ['span', ['S1013']]]);
  assert.equal(d.facts.find((f) => f.field === 'shedding').value, 'yes');
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 56);
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 0.7 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 2 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.actor, r.params.times, r.params.period_days]), [
    ['tooth_brushing', 'child', 7, 7],
    ['ear_cleaning', 'child', 1, 7],
    ['bath', 'parent', 1, 28],
    ['groomer_visit', 'parent', 1, 84],
  ]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.ok(!d.game.rules.some((r) => r.key === 'meal_exercise_gap'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['apartment', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['needs_company', 'secure_fencing', 'frequent_grooming', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['kneecap_luxation', 'hip_dysplasia_arthritis', 'cataracts_lens_luxation', 'mitral_valve_disease', 'dental_disease_home_brushing']);
  assert.equal(d.breeder_checklist.status, 'none_recommended');
  const json = JSON.stringify(d);
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle/i);
});

test('Belgian Sheepdog (M5-R10-135): RKC more than 2 h, FCI height + weight, RKC over 10 y → senior 90, Coren 15 → 1.5, brushing 1×, teeth + ears + bath, chips, RKC schemes, one colour', () => {
  const d = registry.breeds.find((b) => b.id === 'belgian_sheepdog');
  assert.deepEqual(d.name, { en: 'Belgian Sheepdog', sl: 'Belgijski ovčar groenendael' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S1019']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 15, group: 1, section: 1, origin: 'BE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [25, 30], female: [20, 25] }, ['S313']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [60, 66], female: [56, 62] }, ['S313']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.value, f.qualifier, f.source_ids]), [[10, 'more_than', ['S1019']]]);
  assert.equal(d.facts.find((f) => f.field === 'shedding').value, 'yes');
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 15);
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1.5 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.actor, r.params.times, r.params.period_days]), [
    ['tooth_brushing', 'child', 7, 7],
    ['ear_cleaning', 'child', 1, 28],
    ['bath', 'parent', 1, 28],
  ]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.ok(!d.game.rules.some((r) => r.key === 'meal_exercise_gap'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'may_herd_children', 'needs_mental_stimulation', 'needs_company', 'sheds', 'frequent_grooming']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_elbow_dysplasia', 'pra_inherited_blindness', 'hypothyroidism', 'epilepsy']);
  assert.equal(d.breeder_checklist.status, 'listed');
  const json = JSON.stringify(d);
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle/i);
});

test('Bracco Italiano (M5-R10-136): RKC more than 2 h, FCI height + weight, RKC under 10 y (senior 99 = proposal), unranked → 1.0, brushing 1×, no care task, chips, RKC schemes', () => {
  const d = registry.breeds.find((b) => b.id === 'bracco_italiano');
  assert.deepEqual(d.name, { en: 'Bracco Italiano', sl: 'Italijanski ptičar' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S1024']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 202, group: 7, section: 1, origin: 'IT' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [25, 40], female: [25, 40] }, ['S1023']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [58, 67], female: [55, 62] }, ['S1023']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.value, f.qualifier, f.source_ids]), [[10, 'less_than', ['S1024']]]);
  assert.equal(d.facts.find((f) => f.field === 'shedding').value, 'yes');
  assert.ok(!d.facts.some((f) => f.field === 'coren_rank'));
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 99 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.ok(!d.game.rules.some((r) => r.key === 'care_task'));
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'children', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'needs_company', 'sheds', 'shorter_lifespan']);
  assert.deepEqual(d.health.map((h) => h.key), ['kidney_disease_urine_screening', 'hip_elbow_dysplasia', 'bloat_gdv', 'ear_infections_prone', 'pra_inherited_blindness', 'eyelids_turned', 'itchy_skin_allergy']);
  assert.equal(d.breeder_checklist.status, 'listed');
  const json = JSON.stringify(d);
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle|26\.6/i);
});

test('German Pinscher (M5-R10-137): RKC up to 1 h, FCI height + weight, RKC over 10 y → senior 90, unranked → 1.0, brushing 1×, ears + nails + bath, chips, RKC genetic diversity', () => {
  const d = registry.breeds.find((b) => b.id === 'german_pinscher');
  assert.deepEqual(d.name, { en: 'German Pinscher', sl: 'Nemški pinč' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S1031']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 184, group: 2, section: 1, origin: 'DE' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [14, 20], female: [14, 20] }, ['S1030']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [45, 50], female: [45, 50] }, ['S1030']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.source_ids]), [['more_than', ['S1031']], ['span', ['S1032']]]);
  assert.equal(d.facts.find((f) => f.field === 'shedding').value, 'yes');
  assert.ok(!d.facts.some((f) => f.field === 'coren_rank'));
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.actor, r.params.times, r.params.period_days]), [
    ['ear_cleaning', 'child', 1, 7],
    ['nail_trim', 'child', 1, 28],
    ['bath', 'parent', 1, 42],
  ]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.ok(!d.game.rules.some((r) => r.key === 'meal_exercise_gap'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['needs_mental_stimulation', 'sheds', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia', 'cataracts', 'bleeding_disorder_vwd']);
  assert.equal(d.breeder_checklist.status, 'listed');
  const json = JSON.stringify(d);
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle/i);
});

test('Bedlington Terrier (M5-R10-138): PDSA minimum 1 h, FCI height + weight, McMillan 13.7 y → senior 123, Coren 40 → 1.0, brushing 3×, teeth + groomer, chips, BTCA tests', () => {
  const d = registry.breeds.find((b) => b.id === 'bedlington_terrier');
  assert.deepEqual(d.name, { en: 'Bedlington Terrier', sl: 'Bedlington terier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier]), [[60, 'at_least']]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 9, group: 3, section: 1, origin: 'GB' });
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [8.2, 10.4], female: [8.2, 10.4] }, ['S1035']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [41, 41], female: [41, 41] }, ['S1035']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.qualifier, f.source_ids]), [['median', ['S123']], ['more_than', ['S1037']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'shedding').map((f) => f.source_ids), [['S1038']]);
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 123 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 3 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.actor, r.params.times, r.params.period_days]), [
    ['tooth_brushing', 'child', 7, 7],
    ['groomer_visit', 'parent', 1, 42],
  ]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.ok(!d.game.rules.some((r) => r.key === 'meal_exercise_gap'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'low_shedding']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['frequent_grooming', 'older_children', 'needs_company', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['copper_liver_disease', 'retinal_eye_conditions', 'kneecap_luxation']);
  assert.equal(d.breeder_checklist.status, 'listed');
  const json = JSON.stringify(d);
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle/i);
});

test('Kerry Blue Terrier (M5-R10-139): PetMD about 1 h, FCI height + weight, WebMD / VCA spans → senior 112 (proposal), Coren 35 → 1.2, brushing 4×, teeth + ears + groomer + bath, chips', () => {
  const d = registry.breeds.find((b) => b.id === 'kerry_blue_terrier');
  assert.deepEqual(d.name, { en: 'Kerry Blue Terrier', sl: 'Kerry blue terier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'about', ['S1046']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 3, group: 3, section: 1, origin: 'IE' });
  assert.deepEqual(d.facts.find((f) => f.field === 'coren_rank').value, 35);
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [15, 18], female: [15, 18] }, ['S1043']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [45.5, 49.5], female: [44.5, 48] }, ['S1043']]]);
  // No McMillan A/B copy: only the WebMD / VCA spans — never a median, never the tier-C Wikipedia value.
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.value, f.qualifier, f.source_ids]), [
    [[12, 15], 'span', ['S1047']],
    [[10, 12], 'span', ['S1048']],
  ]);
  assert.ok(!JSON.stringify(d.facts).includes('S1050'));
  // No RKC / PDSA key facts: no coat, grooming or shedding category (free text only).
  assert.deepEqual(d.facts.filter((f) => ['coat', 'grooming_frequency', 'grooming_level', 'shedding'].includes(f.field)), []);
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 112 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1.2 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 4 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.actor, r.params.times, r.params.period_days]), [
    ['tooth_brushing', 'child', 7, 7],
    ['ear_cleaning', 'child', 1, 14],
    ['groomer_visit', 'parent', 1, 42],
    ['bath', 'parent', 1, 28],
  ]);
  assert.ok(!d.game.rules.some((r) => r.key === 'nail_trim' || r.params?.task === 'nail_trim'));
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.ok(!d.game.rules.some((r) => r.key === 'meal_exercise_gap'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['family_pet', 'children', 'low_shedding']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['frequent_grooming', 'needs_company']);
  // The skin conditions (cysts, spiculosis) have no fitting register key → left out.
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia', 'dry_eye', 'bleeding_disorder_vwd', 'inherited_ataxia']);
  assert.equal(d.breeder_checklist.status, 'listed');
  const json = JSON.stringify(d);
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle/i);
});

test('Irish Terrier (M5-R10-140): RKC up to 1 h, FCI height + weight, RKC over 12 y → senior 108, Coren Average → 1.0, brushing 3×, teeth + ears + groomer, chips', () => {
  const d = registry.breeds.find((b) => b.id === 'irish_terrier');
  assert.deepEqual(d.name, { en: 'Irish Terrier', sl: 'Irski terier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S1053']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 139, group: 3, section: 1, origin: 'IE' });
  // Rank number not readable (only the 'Average' tier) → no coren_rank fact.
  assert.equal(d.facts.find((f) => f.field === 'coren_rank'), undefined);
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [12.25, 12.25], female: [11.4, 11.4] }, ['S1051']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [45.5, 45.5], female: [45.5, 45.5] }, ['S1051']]]);
  // The tier-C Wikipedia McMillan value is never exported.
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.value, f.qualifier, f.source_ids]), [
    [12, 'more_than', ['S1053']],
    [[13, 15], 'span', ['S1057']],
  ]);
  assert.ok(!JSON.stringify(d.facts).includes('S1059'));
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 3 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.actor, r.params.times, r.params.period_days]), [
    ['tooth_brushing', 'child', 7, 7],
    ['ear_cleaning', 'child', 1, 7],
    ['groomer_visit', 'parent', 1, 56],
  ]);
  assert.ok(!d.game.rules.some((r) => r.params?.task === 'nail_trim' || r.params?.task === 'bath'));
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.ok(!d.game.rules.some((r) => r.key === 'meal_exercise_gap'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['frequent_grooming', 'chases_small_pets']);
  // Hip dysplasia and the WebMD list are paraphrases only → left out; new key footpad_hyperkeratosis.
  assert.deepEqual(d.health.map((h) => h.key), ['footpad_hyperkeratosis', 'bladder_stones']);
  assert.equal(d.breeder_checklist.status, 'listed');
  const json = JSON.stringify(d);
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle/i);
});

test('Bluetick Coonhound (M5-R10-141): Dogs NSW 40 min, standard height + weight, PetMD 11–12 y → senior 99 (proposal), unranked → 1.0, brushing 1×, chips', () => {
  const d = registry.breeds.find((b) => b.id === 'bluetick_coonhound');
  assert.deepEqual(d.name, { en: 'Bluetick Coonhound', sl: 'Bluetick coonhound' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[40, 'about', ['S1061']]]);
  // Not FCI-recognised, not ranked by Coren → neither fact.
  assert.equal(d.facts.find((f) => f.field === 'fci_standard'), undefined);
  assert.equal(d.facts.find((f) => f.field === 'coren_rank'), undefined);
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [24.9, 36.3], female: [20.4, 29.5] }, ['S1061']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [55.9, 68.6], female: [53.3, 63.5] }, ['S1061']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.value, f.qualifier, f.source_ids]), [[[11, 12], 'span', ['S1060']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'grooming_frequency').map((f) => f.value), ['once_a_week']);
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 99 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 3000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.ok(!d.game.rules.some((r) => r.key === 'care_task'));
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.ok(!d.game.rules.some((r) => r.key === 'meal_exercise_gap'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), []);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['experienced_owner', 'needs_mental_stimulation', 'secure_fencing']);
  assert.deepEqual(d.health.map((h) => h.key), ['bloat_gdv', 'ear_infections_long_ears']);
  assert.equal(d.breeder_checklist.status, 'not_found');
  const json = JSON.stringify(d);
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle/i);
});

test('Welsh Springer Spaniel (M5-R10-142): RKC more than 2 h, FCI height + PetMD weight, McMillan 14.0 y → senior 126, Coren Above average → 1.2, brushing 2×, teeth + nails + bath, chips', () => {
  const d = registry.breeds.find((b) => b.id === 'welsh_springer_spaniel');
  assert.deepEqual(d.name, { en: 'Welsh Springer Spaniel', sl: 'Velški springer španjel' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'more_than', ['S1064']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 126, group: 8, section: 2, origin: 'GB' });
  // Rank number not readable (only the 'Above Average' tier) → no coren_rank fact.
  assert.equal(d.facts.find((f) => f.field === 'coren_rank'), undefined);
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [15.9, 24.9], female: [15.9, 24.9] }, ['S1065']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [48, 48], female: [46, 46] }, ['S1062']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.value, f.qualifier, f.source_ids]), [
    [14, 'median', ['S123']],
    [10, 'more_than', ['S1064']],
  ]);
  // The tier-C Wikipedia value is never exported.
  assert.ok(!JSON.stringify(d.facts).includes('S1068'));
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 126 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1.2 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 2 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.actor, r.params.times, r.params.period_days]), [
    ['tooth_brushing', 'child', 7, 7],
    ['nail_trim', 'child', 1, 28],
    ['bath', 'parent', 1, 28],
  ]);
  assert.ok(!d.game.rules.some((r) => r.params?.task === 'ear_cleaning' || r.params?.task === 'groomer_visit'));
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.ok(!d.game.rules.some((r) => r.key === 'meal_exercise_gap'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'frequent_grooming', 'sheds', 'secure_fencing', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['epilepsy', 'glaucoma', 'ear_infections_long_ears']);
  assert.equal(d.breeder_checklist.status, 'listed');
  const json = JSON.stringify(d);
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle|liver|tricolou?r/i);
});

test('Smooth Fox Terrier (M5-R10-143): PDSA at least 1 h, FCI height + weight, Dogs Trust 12+ y → senior 108, Coren 40 → 1.0, brushing 1×, teeth + ears, chips', () => {
  const d = registry.breeds.find((b) => b.id === 'smooth_fox_terrier');
  assert.deepEqual(d.name, { en: 'Smooth Fox Terrier', sl: 'Gladkodlaki foksterier' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'at_least', ['S873']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 12, group: 3, section: 1, origin: 'GB' });
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 40);
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [7.5, 8], female: [7, 7.5] }, ['S1070']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [39, 39], female: [39, 39] }, ['S1070']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.value, f.qualifier, f.source_ids]), [
    [12, 'more_than', ['S1075']],
    [[10, 13], 'span', ['S1071']],
  ]);
  assert.deepEqual(d.facts.find((f) => f.field === 'coat').value, ['short']);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'once_a_week');
  assert.equal(d.facts.find((f) => f.field === 'shedding'), undefined);
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => [r.params.task, r.params.actor, r.params.times, r.params.period_days]), [
    ['tooth_brushing', 'child', 7, 7],
    ['ear_cleaning', 'child', 1, 7],
  ]);
  assert.ok(!d.game.rules.some((r) => r.params?.task === 'nail_trim' || r.params?.task === 'bath' || r.params?.task === 'groomer_visit'));
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.ok(!d.game.rules.some((r) => r.key === 'meal_exercise_gap'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['sheds', 'chases_small_pets']);
  assert.deepEqual(d.health.map((h) => h.key), ['primary_lens_luxation', 'legg_perthes', 'kneecap_luxation', 'deafness', 'cataracts', 'glaucoma', 'itchy_skin_allergy', 'dental_disease_tooth_brushing']);
  assert.equal(d.breeder_checklist.status, 'not_found');
  const json = JSON.stringify(d);
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|brindle|liver/i);
});

test('Bearded Collie (M5-R10-144): RKC up to 1 h, FCI height + PDSA weight, McMillan 13.9 y → senior 125, Coren 34 → 1.2, brushing every day, chips', () => {
  const d = registry.breeds.find((b) => b.id === 'bearded_collie');
  assert.deepEqual(d.name, { en: 'Bearded Collie', sl: 'Bradati koli' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'up_to', ['S1078']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 271, group: 1, section: 1, origin: 'GB' });
  assert.equal(d.facts.find((f) => f.field === 'coren_rank').value, 34);
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [20, 25], female: [20, 25] }, ['S1079']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [53, 56], female: [51, 53] }, ['S1076']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.value, f.qualifier, f.source_ids]), [
    [13.9, 'median', ['S123']],
    [12, 'more_than', ['S1078']],
  ]);
  assert.deepEqual(d.facts.find((f) => f.field === 'coat').value, ['long']);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'every_day');
  assert.equal(d.facts.find((f) => f.field === 'shedding').value, 'yes');
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 125 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1.2 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 7 });
  assert.ok(!d.game.rules.some((r) => r.key === 'care_task'));
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.ok(!d.game.rules.some((r) => r.key === 'meal_exercise_gap'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'children', 'large_home']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['needs_mental_stimulation', 'may_herd_children', 'needs_company', 'frequent_grooming', 'sheds']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia_arthritis', 'addisons_disease', 'pra_inherited_blindness', 'itchy_skin_allergy', 'autoimmune_conditions', 'hypothyroidism']);
  assert.equal(d.breeder_checklist.status, 'not_found');
  const json = JSON.stringify(d);
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|dapple|brindle/i);
});

test('Saluki (M5-R10-145): PDSA 2 h minimum, FCI height + PDSA weight, PDSA over 10 y → senior 90, Coren tier only → 1.0, brushing 2×, daily teeth, chips', () => {
  const d = registry.breeds.find((b) => b.id === 'saluki');
  assert.deepEqual(d.name, { en: 'Saluki', sl: 'Saluki' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[120, 'at_least', ['S1086']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 269, group: 10, section: 1, origin: 'XME' });
  assert.ok(!d.facts.some((f) => f.field === 'coren_rank'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [16, 29.5], female: [16, 29.5] }, ['S1086']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [58, 71], female: [58, 71] }, ['S1085']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.value, f.qualifier, f.source_ids]), [[10, 'more_than', ['S1086']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'coat').value, ['short']);
  assert.ok(!d.facts.some((f) => f.field === 'grooming_frequency' || f.field === 'shedding'));
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 9000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 2 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => r.params), [{ task: 'tooth_brushing', actor: 'child', times: 7, period_days: 7 }]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.ok(!d.game.rules.some((r) => r.key === 'meal_exercise_gap'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['long_daily_exercise', 'needs_company']);
  assert.deepEqual(d.health.map((h) => h.key), ['heart_muscle_disease', 'bloat_gdv', 'certain_cancers', 'hypothyroidism']);
  assert.deepEqual(d.breeder_checklist.tests, [{ key: 'dna_ncl8', level: 'other_scheme', source_ids: ['K46'] }]);
  const json = JSON.stringify(d);
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|dapple|brindle/i);
});

test('Barbet (M5-R10-146): PetMD 1 h minimum, FCI height + WebMD weight, WebMD over 10 y → senior 90, unranked → 1.0, brushing 3×, daily teeth, chips', () => {
  const d = registry.breeds.find((b) => b.id === 'barbet');
  assert.deepEqual(d.name, { en: 'Barbet', sl: 'Barbet' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[60, 'at_least', ['S1095']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 105, group: 8, section: 3, origin: 'FR' });
  assert.ok(!d.facts.some((f) => f.field === 'coren_rank'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [18, 27], female: [13.5, 23] }, ['S1096']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [58, 65], female: [53, 61] }, ['S1094']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.value, f.qualifier, f.source_ids]), [[10, 'more_than', ['S1096']], [[12, 15], 'span', ['S1095']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'coat').value, ['long']);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'more_than_once_a_week');
  assert.equal(d.facts.find((f) => f.field === 'shedding').value, 'minimal');
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 90 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 4500 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 3 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => r.params), [{ task: 'tooth_brushing', actor: 'child', times: 7, period_days: 7 }]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.ok(!d.game.rules.some((r) => r.key === 'meal_exercise_gap'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'children', 'other_pets', 'low_shedding']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['frequent_grooming', 'needs_company', 'heat_sensitive']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia', 'pra_inherited_blindness', 'ear_infections_long_ears', 'itchy_skin_allergy', 'epilepsy']);
  assert.deepEqual(d.breeder_checklist.tests, [
    { key: 'hip_scheme', level: 'other_scheme', source_ids: ['K47'] },
    { key: 'elbow_scheme', level: 'other_scheme', source_ids: ['K47'] },
    { key: 'eye_scheme', level: 'other_scheme', source_ids: ['K47'] },
  ]);
  const json = JSON.stringify(d);
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|dapple|brindle/i);
});

test('Icelandic Sheepdog (M5-R10-147): Dogs NSW 40 min, FCI height + WebMD weight, WebMD 12–14 y → senior 108, unranked → 1.0, brushing 1×, teeth / ears / bath, Iceland origin, chips', () => {
  const d = registry.breeds.find((b) => b.id === 'icelandic_sheepdog');
  assert.deepEqual(d.name, { en: 'Icelandic Sheepdog', sl: 'Islandski ovčar' });
  assert.equal(d.availability, expectedAvailability(d.id));
  assert.deepEqual(d.facts.filter((f) => f.field === 'exercise').map((f) => [f.value, f.qualifier, f.source_ids]), [[40, 'about', ['S1104']]]);
  // Iceland is a new FCI origin (IS).
  assert.deepEqual(d.facts.find((f) => f.field === 'fci_standard').value, { number: 289, group: 5, section: 3, origin: 'IS' });
  assert.ok(!d.facts.some((f) => f.field === 'coren_rank'));
  assert.deepEqual(d.facts.filter((f) => f.field === 'weight').map((f) => [f.value, f.source_ids]), [[{ male: [11.3, 13.6], female: [11.3, 13.6] }, ['S1102']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'height').map((f) => [f.value, f.source_ids]), [[{ male: [46, 46], female: [42, 42] }, ['S1100']]]);
  assert.deepEqual(d.facts.filter((f) => f.field === 'lifespan').map((f) => [f.value, f.qualifier, f.source_ids]), [[[12, 14], 'span', ['S1102']], [[12, 14], 'span', ['S1101']]]);
  assert.deepEqual(d.facts.find((f) => f.field === 'coat').value, ['medium']);
  assert.equal(d.facts.find((f) => f.field === 'grooming_frequency').value, 'once_a_week');
  assert.equal(d.facts.find((f) => f.field === 'shedding').value, 'yes');
  assert.deepEqual(d.game.stages[0].activity, { kind: 'steps_growing', per_month: 1000, first: 2000, cap: 4000, cap_month: 4 });
  assert.deepEqual(d.game.stages[3], { stage: 'senior', starts: { month: 108 }, meals: [{ from_months: null, meals: 2 }], activity: { kind: 'steps', value: 3000 } });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'learning').params, { multiplier: 1 });
  assert.deepEqual(d.game.rules.find((r) => r.key === 'grooming_rule').params, { per_week: 1 });
  assert.deepEqual(d.game.rules.filter((r) => r.key === 'care_task').map((r) => r.params), [
    { task: 'tooth_brushing', actor: 'child', times: 7, period_days: 7 },
    { task: 'ear_cleaning', actor: 'child', times: 1, period_days: 28 },
    { task: 'bath', actor: 'parent', times: 1, period_days: 28 },
  ]);
  assert.ok(!d.game.rules.some((r) => r.key === 'no_walk_in_heat'));
  assert.ok(!d.game.rules.some((r) => r.key === 'meal_exercise_gap'));
  assert.deepEqual(d.suitability.suits.map((t) => t.tag), ['active_family', 'family_pet', 'children']);
  assert.deepEqual(d.suitability.consider.map((t) => t.tag), ['needs_company', 'sheds', 'secure_fencing']);
  assert.deepEqual(d.health.map((h) => h.key), ['hip_dysplasia', 'kneecap_luxation', 'eye_conditions']);
  assert.deepEqual(d.breeder_checklist.tests, [
    { key: 'eye_scheme', level: 'other_scheme', source_ids: ['K48'] },
    { key: 'hip_scheme', level: 'other_scheme', source_ids: ['K48'] },
  ]);
  const json = JSON.stringify(d);
  assert.doesNotMatch(json, /hypoallergenic|odds ratio|\d %\)|\d%|merle|dapple|brindle|saddle/i);
});

test('professional grooming: a sourced statement only where a source names a groomer, clipping or stripping (groomer listings spec §3)', () => {
  const pg = (id) => registry.breeds.find((b) => b.id === id).facts.filter((f) => f.field === 'professional_grooming');
  const [shih] = pg('shih_tzu');
  assert.deepEqual(shih.value, { kind: 'clip', every: { unit: 'weeks', min: 6, max: 8 } });
  assert.equal(shih.group, 'grooming');
  assert.equal(shih.kind, 'statement');
  assert.deepEqual(shih.source_ids, ['S233']);
  assert.deepEqual(pg('standard_poodle')[0].value, { kind: 'clip', every: null });
  for (const id of ['rottweiler', 'beagle', 'labrador_retriever', 'border_collie']) assert.equal(pg(id).length, 0, id);
  for (const b of registry.breeds) {
    for (const f of b.facts.filter((x) => x.field === 'professional_grooming')) {
      assert.ok(['clip', 'hand_strip', 'clip_or_strip', 'deshed', 'groom'].includes(f.value.kind), b.id);
      assert.ok(f.source_ids.length > 0, b.id);
    }
  }
});
