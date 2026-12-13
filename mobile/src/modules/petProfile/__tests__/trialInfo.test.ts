import { i18n } from '@/i18n';
import { trialInfoText } from '@/modules/petProfile/picker';

/**
 * M6-T03 (TRIAL_SPEC §3 / T5 / T9, QA round): what a trial build's parent reads before the pet
 * is made, and what a child reads while the pet waits for the purchase.
 */
describe('M6-T03 trial texts', () => {
  afterAll(async () => {
    await i18n.changeLanguage('sl');
  });

  it.each(['sl', 'en'])('the picker box names the price only from the store, the one-trial-per-family rule, and cats get no school (%s)', async (lang) => {
    await i18n.changeLanguage(lang);
    const dog = trialInfoText('dog', '49,99 €');
    expect(dog.items).toHaveLength(3);
    expect(dog.items[2]).toContain('49,99 €');
    expect(dog.title).toMatch(/družini|family/);
    expect(dog.items[0]).toMatch(/porabila|already used/);
    expect(dog.items[0]).toMatch(/šola|school/);

    const noPrice = trialInfoText('dog', null);
    expect(noPrice.items[2]).not.toMatch(/€|\d/);
    expect(noPrice.items[2]).toMatch(/naročnine|subscription/);

    const cat = trialInfoText('cat', '49,99 €');
    expect(cat.items[0]).not.toMatch(/šola|school/);
    expect(cat.items[1]).toMatch(/muca|kitten/);
    expect(cat.items[1]).not.toMatch(/kuža|puppy/);
  });

  it.each(['sl', 'en'])('the child never reads a trial, a price or a purchase while the pet waits (T9, %s)', async (lang) => {
    await i18n.changeLanguage(lang);
    const keys = ['child:locked.payment_required.title', 'child:locked.payment_required.body', 'child:actions.locked.payment_required'];
    const tr = i18n.t as unknown as (key: string) => string;
    const texts = keys.flatMap((key) => [tr(key), tr(key.replace(/^child:/, 'cat:override.child.'))]);
    for (const text of texts) {
      expect(text).not.toMatch(/preizkus|trial|€|kup|buy|plač|pay/i);
      expect(text).toMatch(/spi|asleep/i);
    }
  });
});
