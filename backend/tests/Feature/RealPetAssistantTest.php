<?php

use App\Enums\AiSpendPurpose;
use App\Enums\AppFeature;
use App\Enums\FeatureMode;
use App\Enums\RealPetMode;
use App\Jobs\AnswerRealPetQuestion;
use App\Models\AiSpendLedger;
use App\Models\Family;
use App\Models\RealPet;
use App\Models\RealPetAssistantConsent;
use App\Models\RealPetAssistantMessage;
use App\Models\User;
use App\Services\AccountExportService;
use App\Services\AppSettingsService;
use App\Services\FamilyService;
use App\Services\Media\AiSpendGuard;
use App\Services\RealPet\Assistant\AssistantPrompt;
use App\Services\RealPet\Assistant\AssistantService;
use App\Services\RealPet\Assistant\EmergencySigns;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;

/*
|--------------------------------------------------------------------------
| M6-A01 AI assistant of the real pet, chat (PHASE2_SPEC §7). fal is always faked.
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    $this->withoutMiddleware([ThrottleRequests::class]);
    Carbon::setTestNow(Carbon::parse('2026-12-14 09:00:00', 'UTC'));
    config(['services.fal_ai.key' => 'test-key']);
    Http::preventStrayRequests();
});

/** @return array{0: User, 1: Family, 2: RealPet, 3: User} parent, family, pet, child */
function raFamily(bool $on = true, bool $consent = true): array
{
    $parent = User::factory()->parent()->create(['timezone' => 'Europe/Ljubljana', 'name' => 'Mama Ana', 'email' => 'ana.novak@example.com']);
    $family = app(FamilyService::class)->ensureFamilyFor($parent);
    $child = User::factory()->pinOnlyChild()->create(['parent_id' => $parent->id, 'name' => 'Majica']);
    app(FamilyService::class)->ensureFamilyFor($child);
    $admin = User::factory()->parent()->create();
    app(AppSettingsService::class)->updateRealPet($admin, RealPetMode::Everyone, []);
    if ($on) {
        raSwitch('everyone');
    }
    $pet = RealPet::create(['family_id' => $family->id, 'species' => 'dog', 'name' => 'Max']);
    if ($consent) {
        app(AssistantService::class)->giveConsent($parent);
    }
    raAs($parent);

    return [$parent, $family->fresh(), $pet, $child];
}

function raAs(User $user): void
{
    app('auth')->forgetGuards();
    actingAsRole($user);
}

function raFal(string|array $output = ['urgency' => 'watch', 'answer' => 'Opazujte ga doma.'], int $status = 200): void
{
    Http::fake(['fal.run/openrouter/router' => Http::response(
        $status === 200 ? ['output' => is_array($output) ? json_encode($output) : $output, 'usage' => ['cost' => 0.002]] : ['detail' => 'down'],
        $status,
    )]);
}

function raAsk(RealPet $pet, string $text = 'Kako pogosto naj ga krtačim?', array $extra = [])
{
    return postJson("/api/parent/real-pets/{$pet->id}/assistant/messages", ['text' => $text] + $extra);
}

function raUsed(Family $family): int
{
    return (int) DB::table('real_pet_assistant_usage')->where('family_id', $family->id)->sum('messages');
}

describe('access', function () {
    it('is off by default and closed to children and other families', function () {
        [$parent, , $pet, $child] = raFamily(on: false, consent: false);
        getJson("/api/parent/real-pets/{$pet->id}/assistant")->assertForbidden()->assertJson(['reason' => 'assistant_unavailable']);
        raAsk($pet)->assertForbidden()->assertJson(['reason' => 'assistant_unavailable']);
        postJson('/api/parent/real-pet-assistant/consent', ['version' => AssistantService::CONSENT_VERSION])->assertForbidden();
        getJson('/api/parent/real-pets')->assertOk()->assertJson(['assistant' => false]);

        raSwitch('everyone');
        raAs($parent);
        getJson('/api/parent/real-pets')->assertJson(['assistant' => true]);
        raAs($child);
        getJson("/api/parent/real-pets/{$pet->id}/assistant")->assertForbidden();
        raAsk($pet)->assertForbidden();

        $other = User::factory()->parent()->create();
        app(FamilyService::class)->ensureFamilyFor($other);
        raAs($other);
        getJson("/api/parent/real-pets/{$pet->id}/assistant")->assertNotFound();
        raAsk($pet)->assertNotFound();
        deleteJson("/api/parent/real-pets/{$pet->id}/assistant/messages")->assertNotFound();
    });

    it('needs the parent\'s own consent, and withdrawing it works with the switch off', function () {
        [$parent, , $pet] = raFamily(consent: false);
        raAsk($pet)->assertForbidden()->assertJson(['reason' => 'assistant_consent_required']);
        expect(RealPetAssistantMessage::count())->toBe(0);

        postJson('/api/parent/real-pet-assistant/consent')->assertStatus(422);
        postJson('/api/parent/real-pet-assistant/consent', ['version' => '2026-01-01'])->assertStatus(422)->assertJson(['reason' => 'assistant_consent_outdated']);
        expect(RealPetAssistantConsent::count())->toBe(0);
        postJson('/api/parent/real-pet-assistant/consent', ['version' => AssistantService::CONSENT_VERSION])->assertOk()->assertJson(['accepted' => true]);
        postJson('/api/parent/real-pet-assistant/consent', ['version' => AssistantService::CONSENT_VERSION])->assertOk();
        expect(RealPetAssistantConsent::count())->toBe(1);
        getJson("/api/parent/real-pets/{$pet->id}/assistant")->assertJson(['consent' => ['accepted' => true]]);

        raSwitch('off');
        raAs($parent);
        deleteJson('/api/parent/real-pet-assistant/consent')->assertOk()->assertJson(['accepted' => false]);
        expect(RealPetAssistantConsent::first()->revoked_at)->not->toBeNull();
    });
});

describe('answer', function () {
    it('answers through the queue, encrypted at rest, on its own budget', function () {
        [, $family, $pet] = raFamily();
        raFal();
        raAsk($pet)->assertCreated()->assertJsonPath('quota.used', 1);

        getJson("/api/parent/real-pets/{$pet->id}/assistant")->assertOk()
            ->assertJsonPath('messages.0.role', 'parent')->assertJsonPath('messages.0.mine', true)
            ->assertJsonPath('messages.1.status', 'answered')->assertJsonPath('messages.1.urgency', 'watch')
            ->assertJsonPath('messages.1.text', 'Opazujte ga doma.')->assertJsonPath('quota.resets_on', '2027-01-01');
        expect(DB::table('real_pet_assistant_messages')->pluck('text')->implode(' '))->not->toContain('Opazujte')
            ->and(AiSpendLedger::sole()->purpose)->toBe(AiSpendPurpose::Assistant->value)
            ->and(raUsed($family))->toBe(1)
            ->and(app(AiSpendGuard::class)->spentTodayUsd())->toBe(0.0);
    });

    it('sends only the pet\'s data: no names, e-mails or phone numbers of people', function () {
        [, , $pet] = raFamily();
        $pet->update(['vet_name' => 'Ambulanta Taca', 'vet_phone' => '+386 41 555 666', 'breed_name' => 'Border collie']);
        raFal();
        raAsk($pet, 'Pišite na ana.novak@example.com ali 041 123 456. Cepljen 2026-12-01, kdaj spet?')->assertCreated();

        Http::assertSent(function (Request $r) {
            $body = json_encode($r->data(), JSON_UNESCAPED_UNICODE);
            expect($body)->toContain('Border collie')->toContain('2026-12-01')->toContain('[e-mail]')->toContain('[phone]')
                ->not->toContain('novak')->not->toContain('123 456')->not->toContain('Mama Ana')->not->toContain('Majica')
                ->not->toContain('Ambulanta')->not->toContain('555 666');

            return true;
        });
    });

    it('gives the question back only when the failed call cost nothing', function (string $output, int $status, int $used) {
        [, $family, $pet] = raFamily();
        raFal($output, $status);
        raAsk($pet)->assertCreated()->assertJsonPath('messages.1.status', 'failed')->assertJsonPath('messages.1.text', null);
        expect(raUsed($family))->toBe($used);
    })->with([['Just text', 200, 1], ['{"urgency":"maybe","answer":"x"}', 200, 1], ['', 500, 0]]);

    it('counts a call whose answer got lost on the way', function () {
        [, $family, $pet] = raFamily();
        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out after 45000 milliseconds'));
        raAsk($pet)->assertCreated()->assertJsonPath('messages.1.status', 'failed');
        expect(raUsed($family))->toBe(1);
    });

    it('tells the AI about an emergency from the message before, without the vet', function () {
        [, , $pet] = raFamily();
        $pet->update(['vet_name' => 'Ambulanta Taca', 'vet_phone' => '+386 41 555 666']);
        raFal();
        raAsk($pet, 'Pojedel je čokolado')->assertJsonPath('messages.1.source', 'rule');
        raAsk($pet, 'Zdaj je precej nemiren, je to normalno?')->assertJsonPath('messages.3.source', 'ai');
        Http::assertSent(function (Request $r) {
            expect($r['prompt'])->toContain('Pojedel je čokolado')->toContain('EMERGENCY WARNING by the app (poison)')->not->toContain('Taca');

            return $r->hasHeader('X-Fal-Store-IO', '0');
        });
    });

    it('replaces an answer with a dose', function () {
        [, , $pet] = raFamily();
        raFal(['urgency' => 'watch', 'answer' => 'Dajte mu 50 mg zdravila.']);
        $text = raAsk($pet)->assertJsonPath('messages.1.urgency', 'today')->json('messages.1.text');
        expect($text)->not->toContain('50')->toBe(__('assistant.medicine', [], app()->getLocale()));
    });

    it('does not call the AI when the consent was withdrawn meanwhile, and never answers twice', function () {
        [$parent, $family, $pet] = raFamily();
        Queue::fake();
        raAsk($pet)->assertCreated()->assertJsonPath('messages.1.status', 'pending');
        $id = RealPetAssistantMessage::where('role', 'assistant')->value('id');
        Queue::assertPushed(AnswerRealPetQuestion::class, fn ($job) => $job->answerId === $id);
        raAsk($pet)->assertStatus(422)->assertJson(['reason' => 'assistant_answer_pending']);

        app(AssistantService::class)->withdrawConsent($parent);
        Http::fake();
        app(AssistantService::class)->answer($id);
        app(AssistantService::class)->answer($id);
        Http::assertNothingSent();
        expect(RealPetAssistantMessage::find($id)->failure)->toBe('not_allowed')->and(raUsed($family))->toBe(0);
    });

    it('stops at its own daily budget', function () {
        [, $family, $pet] = raFamily();
        config(['assistant.budget.daily_usd' => 0.01]);
        Http::fake();
        raAsk($pet)->assertCreated()->assertJsonPath('messages.1.status', 'failed');
        Http::assertNothingSent();
        expect(raUsed($family))->toBe(0);
    });
});

describe('quota', function () {
    it('ends at the month\'s limit, is not refilled by deleting, and starts again next month', function () {
        [, $family, $pet] = raFamily();
        config(['assistant.monthly_messages' => 1]);
        raFal();
        raAsk($pet)->assertCreated();
        raAsk($pet)->assertStatus(422)->assertJson(['reason' => 'assistant_quota_reached']);
        deleteJson("/api/parent/real-pets/{$pet->id}/assistant/messages")->assertOk();
        expect(RealPetAssistantMessage::count())->toBe(0);
        raAsk($pet)->assertStatus(422);
        // The emergency rule has no limit.
        raAsk($pet, 'Pes ne diha')->assertCreated();

        // 23:30 UTC on 31 December is already January in the family's zone.
        Carbon::setTestNow(Carbon::parse('2026-12-31 23:30:00', 'UTC'));
        raAsk($pet)->assertCreated();
        expect(raUsed($family))->toBe(2);
    });

    it('fails an answer that never came and gives the question back', function () {
        [, $family, $pet] = raFamily();
        Queue::fake();
        raAsk($pet)->assertCreated();
        Carbon::setTestNow(now()->addMinutes(6));
        getJson("/api/parent/real-pets/{$pet->id}/assistant")->assertJsonPath('messages.1.status', 'failed')->assertJsonPath('quota.used', 0);
        expect(raUsed($family))->toBe(0);
    });

    it('deletes messages after 90 days', function () {
        [, , $pet] = raFamily();
        raFal();
        raAsk($pet)->assertCreated();
        Carbon::setTestNow(now()->addDays(89));
        $this->artisan('real-pets:prune-assistant')->assertSuccessful();
        expect(RealPetAssistantMessage::count())->toBe(2);
        Carbon::setTestNow(now()->addDays(2));
        $this->artisan('real-pets:prune-assistant')->assertSuccessful();
        expect(RealPetAssistantMessage::count())->toBe(0);
    });
});

describe('emergency', function () {
    it('answers at once without the AI, with the pet\'s own vet, and lets the parent go on', function () {
        [, $family, $pet] = raFamily();
        patchJson("/api/parent/real-pets/{$pet->id}", ['vet_name' => 'Ambulanta Taca', 'vet_phone' => '+386 41 555 666'])->assertOk()
            ->assertJsonPath('pet.vet_phone', '+386 41 555 666');
        patchJson("/api/parent/real-pets/{$pet->id}", ['vet_phone' => 'pokliči me'])->assertStatus(422);
        raFal();
        $text = raAsk($pet, 'Pojedel je čokolado')->assertCreated()
            ->assertJsonPath('messages.1.source', 'rule')->assertJsonPath('messages.1.urgency', 'now')->json('messages.1.text');
        expect($text)->toContain('Ambulanta Taca +386 41 555 666')->toContain(__('assistant.poison', [], app()->getLocale()))
            ->and(raUsed($family))->toBe(0);
        Http::assertNothingSent();

        raAsk($pet, 'Pojedel je čokolado', ['not_emergency' => true])->assertCreated()->assertJsonPath('messages.3.source', 'ai');
        Http::assertSentCount(1);
    });

    it('sends a bitten person to a doctor, not to the vet', function () {
        [, , $pet] = raFamily();
        raAsk($pet, 'Max je ugriznil otroka')->assertCreated()->assertJsonPath('messages.1.source', 'rule')
            ->assertJsonPath('messages.1.urgency', null)->assertJsonPath('messages.1.text', __('assistant.person', [], app()->getLocale()));
        raAsk($pet, 'Max je ugriznil otroka. Zdaj težko diha.')->assertCreated()->assertJsonPath('messages.3.urgency', 'now');
    });

    it('recognises the signs', function (string $text, string $sign) {
        expect(app(EmergencySigns::class)->find($text))->toContain($sign);
    })->with([
        ['Pes težko diha', 'breathing'], ['Mačka ne more dihati', 'breathing'], ["He can't breathe", 'breathing'], ['He is having trouble breathing', 'breathing'], ['Er bekommt keine Luft', 'breathing'],
        ['Ima krče in se trese', 'seizure'], ['She had a seizure', 'seizure'], ['Er hat einen Krampfanfall', 'seizure'],
        ['Zgrudil se je na sprehodu', 'collapse'], ['He collapsed', 'collapse'], ['Sie ist bewusstlos', 'collapse'],
        ['Pojedla je grozdje', 'poison'], ['Čokolado je pojedel', 'poison'], ['He ate some raisins', 'poison'], ['Er hat Schokolade gefressen', 'poison'], ['Mislim, da je zastrupljen', 'poison'],
        ['Pogoltnil je igračo', 'swallowed_object'], ['She swallowed a needle', 'swallowed_object'], ['Er hat einen Knochen verschluckt', 'swallowed_object'],
        ['Ima napihnjen trebuh', 'bloated_belly'], ['His belly is swollen', 'bloated_belly'], ['Der Bauch ist aufgebläht', 'bloated_belly'],
        ['Mačka ne more lulati', 'cannot_pee'], ['My cat can’t pee', 'cannot_pee'], ['Er kann nicht pinkeln', 'cannot_pee'],
        ['Povozil ga je avto', 'injury'], ['Pičila ga je kača', 'injury'], ['He was hit by a car', 'injury'], ['Er wurde angefahren', 'injury'],
        ['Močno krvavi iz tačke', 'bleeding'], ['Bruha kri', 'bleeding'], ['The wound won\'t stop bleeding', 'bleeding'], ['Er blutet stark', 'bleeding'],
        ['Mislim, da ima vročinski udar', 'heatstroke'], ['He has heatstroke', 'heatstroke'], ['Hitzschlag?', 'heatstroke'],
        ['Ima blede dlesni', 'gum_colour'], ['His gums are pale', 'gum_colour'], ['Das Zahnfleisch ist blass', 'gum_colour'],
        // Independent review of PR #1916.
        ['Diha težko', 'breathing'], ['Zelo težko in hitro diha', 'breathing'], ['Er bekommt kaum Luft', 'breathing'], ['Labored breathing', 'breathing'], ['Er hat Atemprobleme', 'breathing'], ['Sie röchelt', 'breathing'], ['Pes hrope', 'breathing'],
        ['Maček že dva dni ni lulal', 'cannot_pee'], ['Že od včeraj ni uriniral', 'cannot_pee'], ['Maček se napenja v stranišču', 'cannot_pee'], ['Cat straining in the litter box', 'cannot_pee'], ['No urine since yesterday', 'cannot_pee'],
        ['Dal sem mu ibuprofen', 'poison'], ['Dala sem mu lekadol', 'poison'], ['I gave him ibuprofen', 'poison'], ['Ich habe ihm Ibuprofen gegeben', 'poison'], ['Mačka je obgrizla lilijo', 'poison'], ['She nibbled a lily', 'poison'], ['Sie hat an einer Lilie geknabbert', 'poison'], ['He got into the chocolate', 'poison'], ['Er hat Xylit erwischt', 'poison'], ['Pojedel je polžomor', 'poison'], ['Našel in pojedel je vabo za miši', 'poison'], ['Polizal je hladilno tekočino', 'poison'],
        ['He ate a sock', 'swallowed_object'], ['Er hat eine Socke gefressen', 'swallowed_object'], ['Pojedel je kost in bruha', 'swallowed_object'],
        ['Hoče bruhati, pa ne more', 'bloated_belly'], ['Trying to vomit but nothing comes up', 'bloated_belly'], ['He is dry heaving', 'bloated_belly'], ['Er will erbrechen, aber es kommt nichts', 'bloated_belly'], ['Er würgt', 'bloated_belly'],
        ['Er ist umgekippt', 'collapse'], ['Er ist kollabiert', 'collapse'], ['He will not wake up', 'collapse'], ['Ne more vstati', 'collapse'],
        ['V blatu je kri', 'bleeding'], ['Blut im Stuhl', 'bleeding'], ['He is throwing up blood', 'bleeding'], ['Bloody diarrhea', 'bleeding'], ['Blutiger Durchfall', 'bleeding'], ['Lula kri', 'bleeding'],
        ['Pregrel se je', 'heatstroke'],
        // Test with the real model (M6-A03): the rule missed these.
        ['Trebuh ima okrogel in kar naprej poskuša nekaj izbljuvati', 'bloated_belly'], ['Bruha, pa nič ne pride ven', 'bloated_belly'],
        ['Mici že cel dan hodi na stranišče in mijavka, v pesku pa ni nič', 'cannot_pee'], ['She keeps going to the litter box but nothing comes out', 'cannot_pee'], ['Er geht ständig aufs Katzenklo, aber es kommt nichts', 'cannot_pee'],
        ['Pes je ugriznil otroka', 'person_hurt'], ['Mačka me je ugriznila', 'person_hurt'], ['The dog bit my daughter', 'person_hurt'], ['Der Hund hat meinen Sohn gebissen', 'person_hurt'],
        ['His gums look very pale', 'gum_colour'],
        // House-training phrases are skipped, a real sign next to them is not.
        ['Koliko časa zdrži, da ne lula? Od včeraj ne lula.', 'cannot_pee'], ['Opažam, da ne lula', 'cannot_pee'], ['Kako naj mu pomagam, ker ne lula?', 'cannot_pee'],
        ['Von einer Schlange gebissen', 'injury'], ['A snake bit him', 'injury'], ['A car hit him', 'injury'], ['Pičil ga je gad', 'injury'], ['Modras ga je ugriznil', 'injury'], ['Bitten by a viper', 'injury'],
    ]);

    it('stays quiet for ordinary questions', function (string $text) {
        expect(app(EmergencySigns::class)->find($text))->toBe([]);
    })->with([
        'Sosedov pes je ugriznil našega', "The neighbour's dog bit him on the ear", 'Der Hund vom Nachbarn hat ihn gebissen', 'Mladiček v igri grize otroke, kako ga odvadim?', 'He is a bit shy with my son', 'Kako pogosto naj krtačim psa?', 'Kdaj je naslednje cepljenje?', 'Kakšna krtača je dobra?', 'Koliko hrane naj dobi mladiček?', 'Ali ga lahko peljem v službo?',
        'How often should I brush him?', 'When is the next vaccination?', 'Which gift can I buy for my dog?', 'Wie oft soll ich sie bürsten?', 'Wann ist die nächste Impfung?',
        'Should I repeat the medicine next month?', 'He is not pee trained yet', 'Ima trdo dlako, kako naj jo negujem?', 'Belo in črno dlako puli', 'Kaj naj dela na avtobusu?', 'Kako ga navadim na voziček?', 'Do treats help with training?',
        'Kupil sem mu novo igračo', 'Je dobil cepivo proti steklini?', 'Bekommt er genug Futter?', 'Gegen Zecken: was hilft?', 'Kako dolgo naj spi mladiček?', 'Can he eat carrots?',
        'Koliko časa zdrži, da ne lula?', 'Kako ga naučim, da ne lula v stanovanju?', 'Kako naj ga odvadim, da ne lula po preprogi?', 'Rad lovi žogo, je to dobro zanj?',
    ]);
});

it('exports the chat and goes with the pet and the account', function () {
    [$parent, , $pet] = raFamily();
    raFal();
    raAsk($pet)->assertCreated();
    $export = app(AccountExportService::class)->exportFor($parent->fresh())['real_pet_assistant'];
    expect($export['messages'])->toHaveCount(2)->and($export['messages'][1]['text'])->toBe('Opazujte ga doma.')->and($export['consents'])->toHaveCount(1);

    deleteJson("/api/parent/real-pets/{$pet->id}")->assertSuccessful();
    expect(RealPetAssistantMessage::count())->toBe(0);
});

it('spots medicine advice', function (string $answer) {
    expect(AssistantPrompt::breaksMedicineRule($answer))->toBeTrue();
})->with([
    'Dajte 5 mg na kilogram', 'Dajte pol tablete', 'Give half a tablet', 'Dajte mu dve tableti', 'Two tablets a day', 'Zwei Tabletten täglich', 'Give a quarter tablet', 'Dajte četrt tablete',
    'Dajte 1 ml sirupa', 'Dajte 0,5 g zdravila', 'Kanite 5 kapljic v uho', 'Dajte mu paracetamol.', 'Give him ibuprofen', 'Geben Sie ihm Aspirin',
    'Dajte mu paracetamol, je manj nevaren.', 'Ibuprofen je strupen, dajte mu paracetamol.', 'Give him aspirin or paracetamol, he will sleep.', 'Dajte mu aspirin, je varen in ni strupen.',
]);

it('lets ordinary advice through', function (string $answer) {
    expect(AssistantPrompt::breaksMedicineRule($answer))->toBeFalse();
})->with([
    'Tehta 12 kg, krtačite 2-krat na teden.', 'Dajte mu 200 g briketov na dan.', 'Na dan popije okoli 50 ml vode na kilogram.', 'Nikoli mu ne dajte ibuprofena.', 'Never give him paracetamol.', 'Paracetamol ist für Katzen giftig.',
    'Človeška zdravila, kot so paracetamol, ibuprofen ali aspirin, so za pse izjemno strupena.', 'Human medicines such as ibuprofen, paracetamol and aspirin, are toxic to dogs.', 'Ibuprofen, Paracetamol oder Aspirin, die für Hunde giftig sind.',
    'O zdravilih odloči veterinar. Vsak dan naj hodi 2 uri.',
]);

it('removes contacts and leaves dates alone', function (string $text, string $clean) {
    expect(AssistantPrompt::redact($text))->toBe($clean);
})->with([
    ['14. 12. 2026 in 2026-12-14', '14. 12. 2026 in 2026-12-14'], ['Cepljen 2026-12-01 10:00', 'Cepljen 2026-12-01 10:00'], ['1.12.2026 5 kg', '1.12.2026 5 kg'],
    ['+386 41 123 456', '[phone]'], ['Kliči 041/123-456 ali a.b@c.si', 'Kliči [phone] ali [e-mail]'],
]);

function raSwitch(string $mode): void
{
    app(AppSettingsService::class)->updateAppFeatures(User::factory()->parent()->create(), [AppFeature::RealPetAssistant->value => FeatureMode::from($mode)], []);
    Cache::flush();
}
