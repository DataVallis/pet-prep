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
        postJson('/api/parent/real-pet-assistant/consent')->assertForbidden();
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

        postJson('/api/parent/real-pet-assistant/consent')->assertOk()->assertJson(['accepted' => true]);
        postJson('/api/parent/real-pet-assistant/consent')->assertOk();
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

    it('gives the question back when the AI fails or breaks the format', function (string $output, int $status) {
        [, $family, $pet] = raFamily();
        raFal($output, $status);
        raAsk($pet)->assertCreated()->assertJsonPath('messages.1.status', 'failed')->assertJsonPath('messages.1.text', null);
        expect(raUsed($family))->toBe(0);
    })->with([['Just text', 200], ['{"urgency":"maybe","answer":"x"}', 200], ['', 500]]);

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
    ]);

    it('stays quiet for ordinary questions', function (string $text) {
        expect(app(EmergencySigns::class)->find($text))->toBe([]);
    })->with([
        'Kako pogosto naj krtačim psa?', 'Kdaj je naslednje cepljenje?', 'Kakšna krtača je dobra?', 'Koliko hrane naj dobi mladiček?', 'Ali ga lahko peljem v službo?',
        'How often should I brush him?', 'When is the next vaccination?', 'Which gift can I buy for my dog?', 'Wie oft soll ich sie bürsten?', 'Wann ist die nächste Impfung?',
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

it('spots doses and leaves dates alone', function () {
    expect(AssistantPrompt::hasDose('Dajte 5 mg na kilogram'))->toBeTrue()->and(AssistantPrompt::hasDose('Dajte pol tablete'))->toBeTrue()
        ->and(AssistantPrompt::hasDose('Give half a tablet'))->toBeTrue()->and(AssistantPrompt::hasDose('Tehta 12 kg, krtačite 2-krat na teden.'))->toBeFalse()
        ->and(AssistantPrompt::redact('14. 12. 2026 in 2026-12-14'))->toBe('14. 12. 2026 in 2026-12-14')
        ->and(AssistantPrompt::redact('+386 41 123 456'))->toBe('[phone]');
});

function raSwitch(string $mode): void
{
    app(AppSettingsService::class)->updateAppFeatures(User::factory()->parent()->create(), [AppFeature::RealPetAssistant->value => FeatureMode::from($mode)], []);
    Cache::flush();
}
