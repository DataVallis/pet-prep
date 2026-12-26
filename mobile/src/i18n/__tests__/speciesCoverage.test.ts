/**
 * M5-R06_PLAN T8 / M5-R06-08c — species coverage of the translations.
 *
 * The dog texts stay where they are (byte-identical); a cat's text that differs lives in
 * `cat:override.<namespace>.<key>` (the child app reads it while its pet is a cat, a parent
 * screen through `tSpecies(key, pet.species)`), the picker's in `pet:picker.cat.*`.
 *
 * 1. Every key of the checked namespaces whose English or Slovenian text names a dog
 *    ("kuža", "pes", "pup", "dog" …) has a cat variant — or is in `DOG_ONLY` with a reason.
 * 2. No cat text names a dog.
 * 3. English and Slovenian have the same cat keys; every override replaces an existing dog
 *    key, with the same `{{placeholders}}` and the language's plural forms.
 */
import { NAMESPACES, resources } from '@/i18n/resources';
import i18n, { tPets, tSpecies } from '@/i18n';
import { BREED_SPECIES, isKnownBreed } from '@/modules/species/species';

type Tree = { [key: string]: string | Tree };
type Lang = 'en' | 'sl';
const LANGS: readonly Lang[] = ['en', 'sl'];

/** Dog nouns (sl declensions too), whole words, any case. "pesek" (litter) is not a dog. */
const DOG_WORD =
  /(?<![\p{L}\p{N}_])(kuža|kužek|kužka|kužku|kužkom|kužki|kužkov|kužke|kužko|kužo|pes|psa|psu|psom|psi|psov|psoma|psih|pse|mladiček|mladička|mladičku|mladičkom|mladiči|mladičev|kuži|kuže|kužu|kužkih|kužkoma|pup|pups|puppy|puppies|dog|dogs|doggy)(?![\p{L}\p{N}_])/iu;

/** Every namespace except `cat` itself (child-facing and parent texts alike, QA 08c n1). */
const CHECKED = NAMESPACES.filter((ns) => ns !== 'cat');

/**
 * Dog texts a cat never gets, or that name no single pet — with the reason. A key matches an
 * entry equal to it or below it (`training:child` covers `training:child.title`).
 */
const DOG_ONLY: Readonly<Record<string, string>> = {
  'realPet:row.subtitleEmpty': 'M6-P03 names both species (»psa ali muco« / »dog or cat«)',
  'realPet:intro.title': 'M6-P03 names both species (»psa ali muco« / »dog or cat«)',
  'realPet:add.dog': 'M6-P03 species choice label — `realPet:add.cat` is its pair',
  // ── Dog-only features: a cat never sees them ──
  'wishes:items.dog_bed': 'M6-W04 item names are per variant — a cat gets `wishes:items.cat_basket`',
  // David 2026-11-27: »what you get« texts are per variant too — a cat reads its own `cat_*` key.
  'wishes:about.dog_bed': 'per-variant item description — a cat gets `wishes:about.cat_basket`',
  'wishes:about.dog_bowls': 'per-variant item description — a cat gets `wishes:about.cat_bowls`',
  'wishes:about.dog_rope': 'per-variant item description — a cat gets `wishes:about.cat_mouse`',
  'wishes:about.dog_squeaky': 'per-variant item description — a cat gets `wishes:about.cat_feather`',
  'wishes:about.dog_collar': 'per-variant item description — a cat gets `wishes:about.cat_collar`',
  'wishes:about.dog_treats': 'per-variant item description — a cat gets `wishes:about.cat_treats`',
  'wishes:about.dog_bundle': 'per-species bundle description — a cat gets `wishes:about.cat_bundle`',
  // M6-C06: chapter 2 »Najstnik« is offered only for a dog (server `next.status = not_dog`; cats get their own spec first, CHAPTERS_SPEC §1).
  'certificate:chapters': 'M6-C06 chapter 2 offer — dogs only until the cat chapters are specified',
  'certificate:parent.chapter2': 'M6-C06 chapter 2 certificate texts — dogs only',
  'certificate:child.timeSkip': 'M6-C07d chapter 3 »Starost« moment — dogs only (server sends `time_skip: null` for a cat)',
  'extras:vet': 'M6-C05 vet check-up of chapter 2 »Najstnik« — dogs only (server sends `checkup: null` for a cat)',
  'extras:costs': 'M6-N01 cost counter — the source has no figure for cats, the server sends null',
  'child:walk': 'walk / steps — a cat plays with the feather wand instead (CAT_SPEC Q1)',
  'family:children.logWalk': 'M5-T12 parent-logged walk — only offered for a dog (a cat has no steps)',
  'child:grooming': "dog brushing (M5-R13) — a brushed cat reads its own `cat:chore.grooming` / `cat:hud.chips` texts",
  'contract:screen.bodyWithBrushing': "a brushed dog's contract (M5-R13) — a brushed cat has `cat:contract.bodyWithBrushing`",
  'child:actions.refused.needsTidying': 'chewed slipper — a cat scratches the sofa instead ("Najprej praskalnik")',
  'behaviour:child.takeOutNotNeeded': 'potty training (take out) — dogs only',
  'behaviour:child.takeOutIn': 'potty training (take out) — dogs only',
  'behaviour:child.takeOutAt': 'potty training (take out) — dogs only',
  'behaviour:child.takeOutNow': 'potty training (take out) — dogs only',
  'behaviour:child.takeOutShortNow': 'potty training (take out) — dogs only (collapsed HUD pill)',
  'behaviour:child.takeOutBeforeEvening': 'potty training (take out) — dogs only (evening window toast, David 2026-11-27)',
  'behaviour:child.takeOutBeforeEveningUnchanged': 'potty training (take out) — dogs only (evening window toast, David 2026-11-27)',
  'behaviour:child.grewUp': 'potty clock ends at the puppy → young boundary — dogs only (HUD card with the name: »Kuža {{name}} je zrasel!«, child review 2026-12-06)',
  'behaviour:child.grewUpShort': 'potty clock ends at the puppy → young boundary — dogs only (collapsed HUD pill with the name)',
  'behaviour:child.grewUpNoName': 'potty clock ends at the puppy → young boundary — dogs only (HUD card, David 2026-11-27)',
  'behaviour:child.grewUpShortNoName': 'potty clock ends at the puppy → young boundary — dogs only (collapsed HUD pill, David 2026-11-27)',
  'behaviour:child.success.take_out': 'potty training (take out) — dogs only',
  'behaviour:child.unchanged.take_out': 'potty training (take out) — dogs only',
  'behaviour:child.success.resolve_chewing': 'chewed slipper — dogs only',
  'behaviour:child.scene.accident': 'puppy puddle — a kitten has no accident (CAT_SPEC, R06-05)',
  'behaviour:child.scene.chewing': 'chewed slipper — dogs only',
  'behaviour:parent.takeOut': 'potty training (take out) — dogs only',
  'play:play': 'ball play — dogs only (no ball for a cat, David 2026-10-08)',
  'play:ball': 'ball game v2 (GAMES_SPEC §4.3) — dogs only, like `play:play` (no ball for a cat)',
  'play:fetch': 'fetch game (M5-R12, GAMES_SPEC §4.5) — dogs only, a cat never fetches (no ball game, `play.fetch` is null)',
  training: 'dog school — a cat gets `training_not_available` (M5-R06-04)',
  'careGuide:dog': 'care guide (M5-T05) — split by species inside the namespace: a cat reads `careGuide:cat.*`',
  'careGuide:parent.dog': "the parent's care guide (M5-T05b) — split by species: a cat reads `careGuide:parent.cat.*`",
  'preparation:dog': 'pet preparation (M5-T06) — split by species inside the namespace: a cat reads `preparation:cat.*`',
  'birthday:dog': 'first birthday (M5-T13) — split by species inside the namespace: a cat reads `birthday:cat.*`',
  socialisation: 'puppy socialisation (M5-R17) — dogs only: a cat never gets the weekly "new experience"',
  careTasks: 'breed care tasks (M5-R14 / R15 / R18 / R19 / R20) — dogs only: the tasks come from dog breed sources; a cat never gets them',
  'family:activities.took_out_pet': 'potty training (take out) — dogs only',
  'family:systemActivities.pet_accident': 'puppy puddle — dogs only',
  'family:systemActivities.pet_chewed': 'chewed slipper — dogs only',
  'pet:picker.breedHints.mutt': 'the mutt is a dog breed',
  'pet:picker.ageHints.mutt': 'the mutt is a dog breed',
  'pet:picker.ageHints.labrador_retriever': 'the Labrador Retriever is a dog breed (M5-R10)',
  'pet:picker.ageHints.french_bulldog': 'the French Bulldog is a dog breed (M5-R10-03)',
  'family:breeds.german_shepherd': 'the RKC breed name "German Shepherd Dog" contains "Dog" (M5-R10-04)',
  'pet:picker.ageHints.cavalier_king_charles_spaniel': 'the Cavalier King Charles Spaniel is a dog breed (M5-R10-05)',
  'pet:picker.ageHints.beagle': 'the Beagle is a dog breed (M5-R10-06)',
  'pet:picker.ageHints.standard_poodle': 'the Standard Poodle is a dog breed (M5-R10-07)',
  'pet:picker.ageHints.dachshund': 'the Dachshund is a dog breed (M5-R10-08)',
  'pet:picker.ageHints.havanese': 'the Havanese is a dog breed (M5-R10-10)',
  'pet:picker.ageHints.yorkshire_terrier': 'the Yorkshire Terrier is a dog breed (M5-R10-22)',
  'pet:picker.ageHints.pomeranian': 'the Pomeranian is a dog breed (M5-R10-30)',
  'pet:picker.ageHints.boston_terrier': 'the Boston Terrier is a dog breed (M5-R10-31)',
  'pet:picker.ageHints.miniature_american_shepherd': 'the Miniature American Shepherd is a dog breed (M5-R10-32)',
  'pet:picker.ageHints.chihuahua': 'the Chihuahua is a dog breed (M5-R10-33)',
  'pet:picker.ageHints.shetland_sheepdog': 'the Shetland Sheepdog is a dog breed (M5-R10-35)',
  'pet:picker.ageHints.west_highland_white_terrier': 'the West Highland White Terrier is a dog breed (M5-R10-11)',
  'pet:picker.ageHints.bernese_mountain_dog': 'the Bernese Mountain Dog is a dog breed (M5-R10-12)',
  'pet:picker.ageHints.bulldog': 'the Bulldog is a dog breed (M5-R10-20)',
  'pet:picker.ageHints.pembroke_welsh_corgi': 'the Pembroke Welsh Corgi is a dog breed (M5-R10-24)',
  'pet:picker.ageHints.miniature_schnauzer': 'the Miniature Schnauzer is a dog breed (M5-R10-27)',
  'pet:picker.ageHints.shih_tzu': 'the Shih Tzu is a dog breed (M5-R10-28)',
  'pet:picker.ageHints.basset_hound': 'the Basset Hound is a dog breed (M5-R10-39)',
  'pet:breedSuitability.consider.experienced_owner': 'chip of a dog breed only (Rottweiler, PDSA "powerful dog", M5-R10-19)',
  'pet:breedSuitability.consider.not_for_small_children': 'chip of a dog breed only (Cane Corso, PDSA "large dog", M5-R10-23)',
  'pet:breedSuitability.consider.older_children': 'chip of a dog breed only (Pomeranian, AKC "small dog", M5-R10-30)',
  'pet:breedSuitability.consider.sensitive_older_children': 'chip of a dog breed only (Whippet, PDSA / PetMD "sensitive" dog, M5-R10-54)',
  'pet:breedSuitability.consider.lively_older_children': 'chip of a dog breed only (Bull Terrier, PDSA "a bit excitable", M5-R10-76)',
  'pet:breedSuitability.consider.independent_older_children': 'chip of a dog breed only (Shar Pei, PDSA independent dogs — older children, M5-R10-87)',
  'family:breeds.bernese_mountain_dog': 'the breed name itself contains "Dog" / "pes" (M5-R10-12)',
  // ── Names the species on purpose ──
  'family:species.dog': 'the species name "Dog" / "Pes"',
  'family:breedUnknown.dog': 'the species name of an unknown dog breed',
  'pet:picker.speciesIntro': 'compares both species ("a dog goes for walks, a cat …")',
  'parent:addChild.newPetAnyHint': 'names both species ("a dog or a cat")',
  // ── Shown only while dogs are the only species; with cats on offer the "Any" key is used ──
  'parent:addChild.newPet': 'dog-only catalogue; with cats → `newPetAny`',
  'parent:addChild.newPetHint': 'dog-only catalogue; with cats → `newPetAnyHint`',
  'parent:addChild.petTitle': 'dog-only catalogue; with cats → `petTitleAny`',
  'parent:addChild.petsLoading': 'dog-only catalogue; with cats → `petsLoadingAny`',
  // The paywall and the paid-challenge texts have cat overrides + neutral `cat:mixed.*` since M5-R06-09.
  // The other family-level texts are neutral ("pet" / "ljubljenček") since M5-R06-08d (David 2026-10-09).
};

function flatten(tree: Tree, prefix = ''): Map<string, string> {
  const out = new Map<string, string>();
  for (const [key, value] of Object.entries(tree)) {
    const path = prefix ? `${prefix}.${key}` : key;
    if (typeof value === 'string') out.set(path, value);
    else for (const [k, v] of flatten(value, path)) out.set(k, v);
  }
  return out;
}

/** Whether a text names a dog (`{{placeholders}}` such as `{{dogs}}` are not text). */
const namesDog = (value: string) => DOG_WORD.test(value.replace(/\{\{[^}]*\}\}/g, ''));

const PLURAL = /_(zero|one|two|few|many|other)$/;
const base = (key: string) => key.replace(PLURAL, '');
const placeholders = (value: string) => [...value.matchAll(/\{\{\s*([\w.]+)[^}]*\}\}/g)].map((m) => m[1]).sort();

const tree = (lang: Lang, ns: string) => (resources[lang] as unknown as Record<string, Tree>)[ns];
const flat = (lang: Lang, ns: string) => flatten(tree(lang, ns));
const catFlat: Record<Lang, Map<string, string>> = { en: flat('en', 'cat'), sl: flat('sl', 'cat') };

/** `cat:override.<ns>.<key>` base keys of a language (`<ns>:<key>`). */
function overrideKeys(lang: Lang): Set<string> {
  const out = new Set<string>();
  for (const key of catFlat[lang].keys()) {
    if (key.startsWith('override.')) {
      const rest = base(key.slice('override.'.length));
      const dot = rest.indexOf('.');
      out.add(`${rest.slice(0, dot)}:${rest.slice(dot + 1)}`);
    }
  }
  return out;
}

/** The cat variant of a dog key, if any (an override, or the picker's `pet:picker.cat.*`). */
function hasCatVariant(lang: Lang, key: string): boolean {
  if (overrideKeys(lang).has(key)) return true;
  if (key.startsWith('pet:picker.')) {
    const picker = flat(lang, 'pet');
    const catKey = `picker.cat.${key.slice('pet:picker.'.length)}`;
    return [...picker.keys()].some((k) => base(k) === catKey);
  }
  return false;
}

/**
 * A dog breed's own texts (its picker hints, its name) are dog-only by rule — read from
 * BREED_SPECIES, so a new breed run never edits DOG_ONLY (David 2026-10-15).
 */
const DOG_BREED_KEY = /^(pet:picker\.ageHints|pet:picker\.breedHints|family:breeds)\.([a-z_]+)(\.|$)/;

function dogOnlyReason(key: string): string | undefined {
  const entry = Object.keys(DOG_ONLY).find((prefix) => key === prefix || key.startsWith(`${prefix}.`) || key.startsWith(`${prefix}:`));
  if (entry !== undefined) return DOG_ONLY[entry];
  const breed = DOG_BREED_KEY.exec(key)?.[2];
  return breed !== undefined && isKnownBreed(breed) && BREED_SPECIES[breed] === 'dog' ? 'a dog breed\'s own text (picker hint / breed name)' : undefined;
}

/** Every `<ns>:<baseKey>` of the checked namespaces whose text (any language, any plural form) names a dog. */
function dogKeys(): Set<string> {
  const out = new Set<string>();
  for (const ns of CHECKED) {
    for (const lang of LANGS) {
      for (const [key, value] of flat(lang, ns)) {
        if (ns === 'pet' && key.startsWith('picker.cat.')) continue; // the cat variants themselves
        if (namesDog(value)) out.add(`${ns}:${base(key)}`);
      }
    }
  }
  return out;
}

describe('T8 species coverage (M5-R06-08c)', () => {
  it('the dog-word check finds the known dog keys (sanity)', () => {
    const keys = dogKeys();
    expect(keys.has('child:hud.loading')).toBe(true); // "Fetching your pup …" / "Nalagam kužka …"
    expect(keys.has('family:petStatus.ill')).toBe(true); // "The dog is at the vet"
    expect(keys.has('parent:dashboard.counts.dogs')).toBe(true); // "1 kuža"
    expect(keys.has('push:push.channels.default')).toBe(true); // "Dog reminders"
    expect(DOG_WORD.test('Počisti pesek')).toBe(false);
    expect(DOG_WORD.test('Kuža je sit.')).toBe(true);
  });

  it.each(LANGS)('every dog text has a cat variant or a dog-only reason (%s)', (lang) => {
    const missing = [...dogKeys()].filter((key) => !hasCatVariant(lang, key) && dogOnlyReason(key) === undefined);
    expect(missing).toEqual([]);
  });

  it('the parent strings of 08c have a cat variant (not a dog-only entry)', () => {
    const required = [
      'parent:dashboard.counts.dogs',
      'account:counts.dogs',
      'family:petStatus.game_over',
      'family:petStatus.awaiting_contract',
      'family:petStatus.inactive',
      'family:petStatus.ill',
      'family:reasons.game_over',
      'family:reasons.phase3_alarm',
      'family:reasons.fell_ill_today',
      'family:activities.fed_pet',
      'parent:addChild.editDog',
      'parent:addChild.changeDog',
      'parent:childCard.pet',
      'parent:childCard.awaitingContract',
      'parent:childDetail.album',
      'pet:media.pendingParent',
      'pet:album.parentTitle',
      'pet:profile.stages.puppy',
      'pet:profile.stagesLower.young',
      'push:push.channels.default',
    ];
    for (const lang of LANGS) {
      for (const key of required) expect({ lang, key, cat: hasCatVariant(lang, key) }).toEqual({ lang, key, cat: true });
    }
  });

  it('every dog-only entry still matches a dog text (no stale entries)', () => {
    const keys = [...dogKeys()];
    const stale = Object.keys(DOG_ONLY).filter(
      (prefix) => !keys.some((key) => key === prefix || key.startsWith(`${prefix}.`) || key.startsWith(`${prefix}:`)),
    );
    expect(stale).toEqual([]);
  });

  it.each(LANGS)('no cat text names a dog (%s)', (lang) => {
    const catTexts = [...catFlat[lang]].concat([...flat(lang, 'pet')].filter(([k]) => k.startsWith('picker.cat.')));
    const dogWords = catTexts.filter(([, value]) => namesDog(value)).map(([key, value]) => `${key}: ${value}`);
    expect(dogWords).toEqual([]);
  });

  it('English and Slovenian have the same cat keys', () => {
    const keys = (lang: Lang) => [...new Set([...catFlat[lang].keys()].map(base))].sort();
    expect(keys('sl')).toEqual(keys('en'));
  });

  it.each(LANGS)('every override / mixed text replaces an existing dog key with the same placeholders (%s)', (lang) => {
    const problems: string[] = [];
    for (const [key, value] of catFlat[lang]) {
      const prefix = ['override.', 'mixed.'].find((p) => key.startsWith(p));
      if (prefix === undefined) continue;
      const rest = key.slice(prefix.length);
      const dot = rest.indexOf('.');
      const ns = rest.slice(0, dot);
      if (!(NAMESPACES as readonly string[]).includes(ns)) {
        problems.push(`${key}: unknown namespace`);
        continue;
      }
      const dog = flat(lang, ns);
      const dogKey = rest.slice(dot + 1);
      const original = dog.get(dogKey) ?? dog.get(`${base(dogKey)}_other`);
      if (original === undefined) {
        problems.push(`${key}: no dog key ${ns}:${dogKey}`);
        continue;
      }
      // `{{count}}` may be left out only in the "one"/"two" forms ("1 muca"), as in parity.test.ts.
      const strip = (vars: string[]) => (/_(one|two)$/.test(dogKey) ? vars.filter((p) => p !== 'count') : vars);
      if (strip(placeholders(value)).join() !== strip(placeholders(original)).join()) {
        problems.push(`${key}: {{${placeholders(value).join(',')}}} ≠ dog {{${placeholders(original).join(',')}}}`);
      }
    }
    expect(problems).toEqual([]);
  });

  it.each(LANGS)('a plural override carries the same plural forms as its dog key (%s)', (lang) => {
    const forms = (map: Map<string, string>, prefix: string, b: string) =>
      [...map.keys()].filter((k) => k.startsWith(prefix) && base(k.slice(prefix.length)) === b).map((k) => k.slice(prefix.length)).sort();
    for (const key of catFlat[lang].keys()) {
      const prefix = ['override.', 'mixed.'].find((p) => key.startsWith(p));
      if (prefix === undefined || !PLURAL.test(key)) continue;
      const rest = key.slice(prefix.length);
      const dot = rest.indexOf('.');
      const ns = rest.slice(0, dot);
      const b = base(rest.slice(dot + 1));
      expect({ key: b, forms: forms(catFlat[lang], `${prefix}${ns}.`, b) }).toEqual({ key: b, forms: forms(flat(lang, ns), '', b) });
    }
  });
});

describe('family-level texts are species-neutral (M5-R06-08d, David 2026-10-09)', () => {
  const NEUTRAL = [
    'family:children.noPet',
    'parent:childCard.noPet',
    'parent:childDetail.noPet',
    'family:children.deletePets',
    'family:children.keptPets',
    'family:join.hint',
    'family:join.errors.family_not_empty',
    'family:parents.inviteHint',
    'parent:controls.pets',
    'parent:quietHours.hint',
    'parent:notifications.status.on',
    'parent:notifications.status.off',
    'push:push.prePrompt.parent.title',
    'push:push.prePrompt.parent.message',
    'push:push.channels.shared',
    'account:card.exportHint',
    'account:card.lastParentLines.records',
    'account:card.otherParentStaysLines.family',
    'parent:addChild.errors.already_paired',
  ];

  it.each(LANGS)('names no dog and needs no cat override (%s)', (lang) => {
    for (const key of NEUTRAL) {
      const [ns, rest] = key.split(':');
      const texts = [...flat(lang, ns)].filter(([k]) => base(k) === rest).map(([, v]) => v);
      expect({ key, found: texts.length > 0 }).toEqual({ key, found: true });
      for (const text of texts) expect({ key, text, dog: namesDog(text) }).toEqual({ key, text, dog: false });
      expect({ key, override: overrideKeys(lang).has(key) }).toEqual({ key, override: false });
    }
  });

  it('uses the Slovenian forms of "ljubljenček"', async () => {
    await i18n.changeLanguage('sl');
    try {
      expect(i18n.t('family:children.noPet')).toBe('Še brez ljubljenčka');
      expect(i18n.t('parent:controls.pets')).toBe('Ljubljenčki');
      expect(i18n.t('family:children.deletePets', { count: 1 })).toMatch(/^Ljubljenček, za katerega/);
      expect(i18n.t('family:children.deletePets', { count: 2 })).toMatch(/^Ljubljenčka, za katera skrbi sam \(2\), se izbrišeta/);
      expect(i18n.t('family:children.keptPets', { count: 2 })).toMatch(/^Skupna ljubljenčka \(2\) ostaneta/);
      expect(i18n.t('family:children.keptPets', { count: 3 })).toMatch(/^Skupni ljubljenčki \(3\) ostanejo/);
      expect(i18n.t('push:push.channels.shared')).toBe('Opomniki za ljubljenčke');
      expect(i18n.t('parent:quietHours.hint')).toMatch(/^V tihih urah ljubljenčki skoraj ne postanejo lačni, ni neredov in ni obvestil\./);
    } finally {
      await i18n.changeLanguage('en');
    }
  });
});

describe('tSpecies (parent texts by the shown pet, M5-R06-08c)', () => {
  afterEach(async () => {
    await i18n.changeLanguage('en');
  });

  it('keeps exactly the dog text for a dog or an unknown species', async () => {
    await i18n.changeLanguage('sl');
    expect(tSpecies('family:petStatus.ill', 'dog')).toBe('Kuža je pri veterinarju');
    expect(tSpecies('family:petStatus.ill', null)).toBe('Kuža je pri veterinarju');
    expect(tSpecies('parent:dashboard.counts.dogs', undefined, { count: 3 })).toBe('3 kužki');
  });

  it('reads the cat override for a cat, plurals included', async () => {
    await i18n.changeLanguage('sl');
    expect(tSpecies('family:petStatus.ill', 'cat')).toBe('Muca je pri veterinarju');
    expect(tSpecies('parent:dashboard.counts.dogs', 'cat', { count: 1 })).toBe('1 muca');
    expect(tSpecies('parent:dashboard.counts.dogs', 'cat', { count: 2 })).toBe('2 muci');
    expect(tSpecies('parent:dashboard.counts.dogs', 'cat', { count: 3 })).toBe('3 muce');
    expect(tSpecies('parent:dashboard.counts.dogs', 'cat', { count: 5 })).toBe('5 muc');
    await i18n.changeLanguage('en');
    expect(tSpecies('pet:album.parentTitle', 'cat')).toBe("Cat's photos and videos");
  });

  it('falls back to the dog text when a cat has no override (species-neutral text)', () => {
    expect(tSpecies('family:petStatus.hard_stopped', 'cat')).toBe('Game paused (hard stop)');
  });
});

describe('payments for a cat (M5-R06-09: paywall, purchase entry, deletion ack)', () => {
  /** Texts about one pet: a cat variant. */
  const PER_PET = [
    'paywall:entry.buyA11y', 'paywall:challenge.unborn', 'paywall:challenge.paused', 'paywall:result.refused',
    // M6-U02: the day-7 reminder card (one pet).
    'paywall:upgradeReminder.body', 'paywall:upgradeReminder.bodyNoChild', 'paywall:upgradeReminder.bodyNoChildNoName',
    'paywall:upgradeReminder.bodyNoName', 'paywall:upgradeReminder.hint',
  ];
  /** Texts about a group of pets: a cat variant AND a neutral `cat:mixed.*` for dogs + cats. */
  const GROUP = [
    'paywall:banner.paymentRequired',
    'paywall:entry.rowWaiting',
    'paywall:entry.rowAllPaid',
    'paywall:challenge.intro',
    'paywall:challenge.includes.media',
    'paywall:challenge.honest',
    // Bug 2026-10-14: without a store price the honest text has no number.
    'paywall:challenge.honestNoPrice',
    // M6-T03: the same in a trial build (no free breed; the trial days count).
    'paywall:challenge.honestTrial',
    'paywall:challenge.honestTrialNoPrice',
    'paywall:challenge.petsTitle',
    'paywall:challenge.allPaid',
    'paywall:result.restoredNoCredit',
    'family:children.deleteErrors.paid_challenge',
    'account:card.deleteErrors.paid_challenge',
    'account:deletionForm.paidWarning',
  ];
  const mixedKeys = (lang: Lang) =>
    new Set([...catFlat[lang].keys()].filter((k) => k.startsWith('mixed.')).map((k) => {
      const rest = base(k.slice('mixed.'.length));
      const dot = rest.indexOf('.');
      return `${rest.slice(0, dot)}:${rest.slice(dot + 1)}`;
    }));

  it('no payment text is dog-only any more; every dog text of the paywall is listed here', () => {
    const paywallDogKeys = [...dogKeys()].filter((k) => k.startsWith('paywall:')).sort();
    expect(paywallDogKeys).toEqual([...PER_PET, ...GROUP].filter((k) => k.startsWith('paywall:')).sort());
    for (const key of [...PER_PET, ...GROUP]) expect({ key, dogOnly: dogOnlyReason(key) }).toEqual({ key, dogOnly: undefined });
  });

  it.each(LANGS)('every payment text has a cat variant, every group text a neutral mixed variant (%s)', (lang) => {
    for (const key of [...PER_PET, ...GROUP]) expect({ key, cat: hasCatVariant(lang, key) }).toEqual({ key, cat: true });
    const mixed = mixedKeys(lang);
    for (const key of GROUP) expect({ key, mixed: mixed.has(key) }).toEqual({ key, mixed: true });
    // Mixed variants only for group texts (a single pet always has one species).
    expect([...mixed].filter((k) => !GROUP.includes(k))).toEqual([]);
  });

  describe('tPets', () => {
    afterEach(async () => {
      await i18n.changeLanguage('en');
    });

    it('dog (or no cat) keeps the dog text byte for byte', async () => {
      for (const lang of LANGS) {
        await i18n.changeLanguage(lang);
        for (const key of GROUP) {
          for (const opts of [{ count: 1, names: 'Mia', price: '49,99 €' }, { count: 3, names: 'Mia', price: '49,99 €' }]) {
            const dog = (i18n.t as unknown as (k: string, o: unknown) => string)(key, opts);
            expect(tPets(key, 'dog', opts)).toBe(dog);
            expect(tPets(key, null, opts)).toBe(dog);
          }
        }
      }
      await i18n.changeLanguage('sl');
      expect(tPets('paywall:entry.rowWaiting', 'dog', { count: 2 })).toBe('2 psa čakata na nakup');
    });

    it('cat: "muca" / "cat" with the Slovenian plural forms; formal "vi" for parents', async () => {
      await i18n.changeLanguage('sl');
      expect(tPets('paywall:entry.rowWaiting', 'cat', { count: 1 })).toBe('1 muca čaka na nakup');
      expect(tPets('paywall:entry.rowWaiting', 'cat', { count: 2 })).toBe('2 muci čakata na nakup');
      expect(tPets('paywall:entry.rowWaiting', 'cat', { count: 3 })).toBe('3 muce čakajo na nakup');
      expect(tPets('paywall:entry.rowWaiting', 'cat', { count: 5 })).toBe('5 muc čaka na nakup');
      expect(tPets('paywall:challenge.honest', 'cat', { price: '49,99 €' })).toMatch(/^Enkratni nakup 49,99 € za eno muco\..*Domača mačka je brezplačna za vedno\.$/);
      expect(tPets('account:deletionForm.paidWarning', 'cat')).toMatch(/Če jo izbrišete/);
      expect(tSpecies('paywall:challenge.unborn', 'cat')).toMatch(/^Še ni rojena\./);
      await i18n.changeLanguage('en');
      expect(tSpecies('paywall:entry.buyA11y', 'cat', { name: 'Mia' })).toBe("Buy the 12-week challenge for Mia's cat");
      expect(tPets('paywall:challenge.petsTitle', 'cat')).toBe('Cats waiting for the challenge');
    });

    it('dogs and cats together: neutral "pet" / "ljubljenček"', async () => {
      await i18n.changeLanguage('sl');
      expect(tPets('paywall:entry.rowWaiting', 'mixed', { count: 2 })).toBe('2 ljubljenčka čakata na nakup');
      expect(tPets('paywall:entry.rowWaiting', 'mixed', { count: 3 })).toBe('3 ljubljenčki čakajo na nakup');
      expect(tPets('paywall:challenge.petsTitle', 'mixed')).toBe('Ljubljenčki, ki čakajo na izziv');
      await i18n.changeLanguage('en');
      expect(tPets('paywall:challenge.intro', 'mixed')).toBe(
        'Over 12 weeks the challenge shows whether your child is ready for a real pet. One purchase covers one pet.',
      );
      // A text without a mixed variant (no dog word) stays the dog text.
      expect(tPets('paywall:banner.pauseSoon', 'mixed', { names: 'Mia' })).toBe(i18n.t('paywall:banner.pauseSoon', { names: 'Mia' }));
    });
  });
});
