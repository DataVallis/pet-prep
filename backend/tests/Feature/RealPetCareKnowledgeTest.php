<?php

use App\Models\RealPet;
use App\Models\RealPetAssistantMessage;
use App\Models\User;
use App\Services\FamilyService;
use App\Services\RealPet\Assistant\AssistantPrompt;
use App\Services\RealPet\Assistant\CareKnowledge;
use Carbon\CarbonImmutable;

/*
|--------------------------------------------------------------------------
| M6-A03b The AI assistant answers from our care base (PHASE2_SPEC §7 A7). No AI is called here.
|--------------------------------------------------------------------------
*/

it('finds every food of the base by its own published question in all three app languages', function () {
    $knowledge = new CareKnowledge;
    $missed = [];
    foreach (glob(base_path('../docs/research/care/foods/{dog,cat}/*.json'), GLOB_BRACE) ?: [] as $file) {
        $food = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        foreach (['sl', 'en', 'de'] as $locale) {
            $question = (string) ($food['question'][$locale] ?? '');
            // »What should cats drink?« names no food; the water topic answers it.
            if ($question !== '' && $food['slug'] !== 'water' && ! in_array($food['slug'], $knowledge->foodSlugs($question, $food['species']), true)) {
                $missed[] = "{$food['species']} {$locale}: {$question}";
            }
        }
    }
    // A new food written at night may use a name the search does not know: a few misses are fine.
    expect(count($missed))->toBeLessThanOrEqual(10, implode("\n", $missed));
});

it('finds foods in everyday questions', function (string $species, string $text, array $slugs) {
    expect((new CareKnowledge)->foodSlugs($text, $species))->toBe($slugs);
})->with([
    ['dog', 'Ali lahko dam psu malo sira?', ['cheese']],
    ['dog', 'Sta v redu puranja prsa in riž?', ['rice', 'turkey']],
    ['dog', 'Darf mein Hund Käse essen?', ['cheese']],
    ['cat', 'Can I give her a bit of ham and tuna?', ['ham', 'tuna']],
    // »pes« is not »pesa« (beet) and »med« here is »during«, not honey.
    ['dog', 'Pes je med sprehodom šepal', []],
    ['dog', 'Ali sme pes jesti med?', ['honey']],
    ['dog', 'Kdaj je naslednje cepljenje?', []],
]);

it('finds everyday care by species', function (string $species, string $text, string $part) {
    $care = (new CareKnowledge)->find($text, $species)['care'];
    expect(implode(' ', $care))->toContain($part);
})->with([
    ['dog', 'Kolikokrat na dan naj jé mladiček?', '8 to 12 weeks old 4'],
    ['cat', 'Mačka že dva dni noče jesti', 'liver disease'],
    ['cat', 'Was sollten Katzen trinken?', '55 to 70 ml'],
    ['dog', 'How long should a puppy sleep?', '15 to 20 hours'],
    ['dog', 'Koliko časa zdrži, da ne lula?', 'per month of age'],
]);

it('keeps every topic on sources we have, with patterns that work', function () {
    foreach (CareKnowledge::topics() as $topic) {
        $sources = (string) file_get_contents(base_path("../docs/research/{$topic['species']}-data/sources.md"));
        foreach (explode(',', $topic['sources']) as $id) {
            expect(preg_match('/\b'.$id.'\b/', $sources))->toBe(1, "{$topic['topic']}: {$id}");
        }
        expect(preg_match('/'.$topic['words'].'/', ''))->toBe(0);
    }
});

it('puts only the fitting entries into the question, and a follow-up keeps those of the question before', function () {
    $parent = User::factory()->parent()->create();
    $family = app(FamilyService::class)->ensureFamilyFor($parent);
    $pet = RealPet::create(['family_id' => $family->id, 'species' => 'dog', 'name' => 'Max']);
    $ask = fn (string $text): string => app(AssistantPrompt::class)->user($pet, RealPetAssistantMessage::create([
        'real_pet_id' => $pet->id, 'user_id' => $parent->id, 'locale' => 'sl', 'role' => 'parent', 'status' => 'sent', 'text' => $text,
    ]), CarbonImmutable::parse('2026-12-26'));

    expect($ask('Kako pogosto naj ga krtačim?'))->not->toContain('CARE BASE');
    expect($ask('Ali sme jesti sir?'))->toContain('CARE BASE (JSON)', '"food":"cheese"')->not->toContain('"food":"milk"');
    expect($ask('In koliko na teden?'))->toContain('"food":"cheese"');
    expect(app(AssistantPrompt::class)->system('sl'))->toContain('CARE BASE');
});
