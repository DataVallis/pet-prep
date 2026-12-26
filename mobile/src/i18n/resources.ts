/**
 * Bundled translations (M1-18). One JSON file per namespace and language; English (`en`)
 * is the reference — every language has exactly the same keys (`__tests__/parity.test.ts`).
 * Add a language: copy `locales/en`, translate, register it here and in `language.ts`.
 */

import en_common from './locales/en/common.json';
import en_auth from './locales/en/auth.json';
import en_child from './locales/en/child.json';
import en_behaviour from './locales/en/behaviour.json';
import en_training from './locales/en/training.json';
import en_contract from './locales/en/contract.json';
import en_parent from './locales/en/parent.json';
import en_family from './locales/en/family.json';
import en_account from './locales/en/account.json';
import en_pet from './locales/en/pet.json';
import en_push from './locales/en/push.json';
import en_paywall from './locales/en/paywall.json';
import en_purchases from './locales/en/purchases.json';
import en_play from './locales/en/play.json';
import en_cat from './locales/en/cat.json';
import en_certificate from './locales/en/certificate.json';
import en_socialisation from './locales/en/socialisation.json';
import en_facts from './locales/en/facts.json';
import en_careGuide from './locales/en/careGuide.json';
import en_preparation from './locales/en/preparation.json';
import en_birthday from './locales/en/birthday.json';
import en_careTasks from './locales/en/careTasks.json';
import en_recovery from './locales/en/recovery.json';
import en_wishes from './locales/en/wishes.json';
import en_realPet from './locales/en/realPet.json';
import en_extras from './locales/en/extras.json';
import en_story from './locales/en/story.json';
import sl_common from './locales/sl/common.json';
import sl_auth from './locales/sl/auth.json';
import sl_child from './locales/sl/child.json';
import sl_behaviour from './locales/sl/behaviour.json';
import sl_training from './locales/sl/training.json';
import sl_contract from './locales/sl/contract.json';
import sl_parent from './locales/sl/parent.json';
import sl_family from './locales/sl/family.json';
import sl_account from './locales/sl/account.json';
import sl_pet from './locales/sl/pet.json';
import sl_push from './locales/sl/push.json';
import sl_paywall from './locales/sl/paywall.json';
import sl_purchases from './locales/sl/purchases.json';
import sl_play from './locales/sl/play.json';
import sl_cat from './locales/sl/cat.json';
import sl_certificate from './locales/sl/certificate.json';
import sl_socialisation from './locales/sl/socialisation.json';
import sl_facts from './locales/sl/facts.json';
import sl_careGuide from './locales/sl/careGuide.json';
import sl_preparation from './locales/sl/preparation.json';
import sl_birthday from './locales/sl/birthday.json';
import sl_careTasks from './locales/sl/careTasks.json';
import sl_recovery from './locales/sl/recovery.json';
import sl_wishes from './locales/sl/wishes.json';
import sl_realPet from './locales/sl/realPet.json';
import sl_extras from './locales/sl/extras.json';
import sl_story from './locales/sl/story.json';
import de_common from './locales/de/common.json';
import de_auth from './locales/de/auth.json';
import de_child from './locales/de/child.json';
import de_behaviour from './locales/de/behaviour.json';
import de_training from './locales/de/training.json';
import de_contract from './locales/de/contract.json';
import de_parent from './locales/de/parent.json';
import de_family from './locales/de/family.json';
import de_account from './locales/de/account.json';
import de_pet from './locales/de/pet.json';
import de_push from './locales/de/push.json';
import de_paywall from './locales/de/paywall.json';
import de_purchases from './locales/de/purchases.json';
import de_play from './locales/de/play.json';
import de_cat from './locales/de/cat.json';
import de_certificate from './locales/de/certificate.json';
import de_socialisation from './locales/de/socialisation.json';
import de_facts from './locales/de/facts.json';
import de_careGuide from './locales/de/careGuide.json';
import de_preparation from './locales/de/preparation.json';
import de_birthday from './locales/de/birthday.json';
import de_careTasks from './locales/de/careTasks.json';
import de_wishes from './locales/de/wishes.json';
import de_recovery from './locales/de/recovery.json';
import de_realPet from './locales/de/realPet.json';
import de_extras from './locales/de/extras.json';
import de_story from './locales/de/story.json';

export const NAMESPACES = ['common', 'auth', 'child', 'behaviour', 'training', 'contract', 'parent', 'family', 'account', 'pet', 'push', 'paywall', 'purchases', 'play', 'cat', 'certificate', 'socialisation', 'facts', 'careGuide', 'preparation', 'birthday', 'careTasks', 'wishes', 'recovery', 'realPet', 'extras', 'story'] as const;
export type Namespace = (typeof NAMESPACES)[number];

export const en = {
  common: en_common,
  auth: en_auth,
  child: en_child,
  behaviour: en_behaviour,
  training: en_training,
  contract: en_contract,
  parent: en_parent,
  family: en_family,
  account: en_account,
  pet: en_pet,
  push: en_push,
  paywall: en_paywall,
  purchases: en_purchases,
  play: en_play,
  cat: en_cat,
  certificate: en_certificate,
  socialisation: en_socialisation,
  facts: en_facts,
  careGuide: en_careGuide,
  preparation: en_preparation,
  birthday: en_birthday,
  careTasks: en_careTasks,
  recovery: en_recovery,
  wishes: en_wishes,
  realPet: en_realPet,
  extras: en_extras,
  story: en_story,
} as const;

/** Plural suffixes differ per language (sl: _one/_two/_few/_other), so key parity is a test, not a type. */
const sl = {
  common: sl_common,
  auth: sl_auth,
  child: sl_child,
  behaviour: sl_behaviour,
  training: sl_training,
  contract: sl_contract,
  parent: sl_parent,
  family: sl_family,
  account: sl_account,
  pet: sl_pet,
  push: sl_push,
  paywall: sl_paywall,
  purchases: sl_purchases,
  play: sl_play,
  cat: sl_cat,
  certificate: sl_certificate,
  socialisation: sl_socialisation,
  facts: sl_facts,
  careGuide: sl_careGuide,
  preparation: sl_preparation,
  birthday: sl_birthday,
  careTasks: sl_careTasks,
  recovery: sl_recovery,
  wishes: sl_wishes,
  realPet: sl_realPet,
  extras: sl_extras,
  story: sl_story,
};

/** German (Austria, 2026-12-13): plural suffixes _one/_other like English. */
const de = {
  common: de_common,
  auth: de_auth,
  child: de_child,
  behaviour: de_behaviour,
  training: de_training,
  contract: de_contract,
  parent: de_parent,
  family: de_family,
  account: de_account,
  pet: de_pet,
  push: de_push,
  paywall: de_paywall,
  purchases: de_purchases,
  play: de_play,
  cat: de_cat,
  certificate: de_certificate,
  socialisation: de_socialisation,
  facts: de_facts,
  careGuide: de_careGuide,
  preparation: de_preparation,
  birthday: de_birthday,
  careTasks: de_careTasks,
  wishes: de_wishes,
  recovery: de_recovery,
  realPet: de_realPet,
  extras: de_extras,
  story: de_story,
};

export const resources = { en, sl, de } as const;
export type Resources = typeof en;
