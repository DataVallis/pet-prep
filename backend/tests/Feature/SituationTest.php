<?php

use App\Enums\AppFeature;
use App\Enums\BreedType;
use App\Enums\FeatureMode;
use App\Models\Pet;
use App\Models\PetSituation;
use App\Models\User;
use App\Services\AccountDeletionService;
use App\Services\AccountExportService;
use App\Services\AppSettingsService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

/* M6-N02 (PRODUCT_SPEC §14.2): surprise situations with a decision. Family zone Europe/Ljubljana. */

function siAt(string $local): void
{
    Carbon::setTestNow(Carbon::parse($local, 'Europe/Ljubljana')->utc());
}

function siSwitch(FeatureMode $mode): void
{
    app(AppSettingsService::class)->updateAppFeatures(User::factory()->parent()->create(), [AppFeature::Situations->value => $mode], []);
    Cache::flush();
}

/** @return array{0: User, 1: User, 2: Pet} born 2026-12-07 08:00, quiet hours 21:00–07:00, switch on */
function siFamily(array $pet = []): array
{
    seedBreedConfigs();
    siAt('2026-12-07 08:00');
    $parent = User::factory()->parent()->create(['timezone' => 'Europe/Ljubljana']);
    $child = User::factory()->child()->create(['parent_id' => $parent->id]);
    setQuietHours(['parent_id' => $parent->id, 'school_start' => null, 'school_end' => null, 'bedtime_start' => '21:00', 'bedtime_end' => '07:00', 'is_active' => true]);
    $model = disableHygieneEvents(Pet::factory()->mutt()->create(['user_id' => $child->id, ...$pet]));
    siSwitch(FeatureMode::Everyone);

    return [$parent, $child, $model];
}

/** @return array<string, mixed>|null */
function siGet(User $child, string $locale = 'en'): ?array
{
    app('auth')->forgetGuards();
    actingAsRole($child);

    return getJson('/api/child/pet/situation', ['Accept-Language' => $locale])->assertOk()->json('situation');
}

/** @param array<string, mixed> $situation */
function siAnswer(array $situation, bool $right = true): array
{
    $order = PetSituation::findOrFail($situation['id'])->option_order;
    $option = array_search($right ? 0 : 1, $order, true);

    return postJson('/api/child/pet/situation/answer', ['id' => $situation['id'], 'option' => $option])->assertOk()->json('result');
}

afterEach(fn () => Carbon::setTestNow());

it('has complete content in every language, with a source and a safe right answer', function () {
    foreach (config('situations.items') as $key => $item) {
        expect($key)->toStartWith($item['species'].'_')->and(strlen($key))->toBeLessThanOrEqual(40)
            ->and($item['source'])->toStartWith('https://')
            ->and($item['options'])->toHaveCount(3);
        foreach ([$item['q'], $item['explain'], ...$item['options']] as $text) {
            expect(array_keys($text))->toEqualCanonicalizing(['sl', 'en', 'de']);
            foreach ($text as $value) {
                expect(trim($value))->not->toBe('');
            }
        }
        if ($item['urgent']) {
            // Dangerous → the right answer always calls a grown-up.
            expect($item['options'][0]['en'])->toMatch('/grown-up/')
                ->and($item['options'][0]['sl'])->toMatch('/odrasle/')
                ->and($item['options'][0]['de'])->toMatch('/Erwachsenen/');
        }
    }
});

it('shows the first one after the gap, in the child\'s language, without the right answer', function () {
    [, $child] = siFamily();
    siAt('2026-12-10 12:00');
    expect(siGet($child))->toBeNull();

    siAt('2026-12-11 12:00');
    $situation = siGet($child, 'sl');
    $item = config('situations.items')[PetSituation::sole()->situation_key];
    expect($situation['question'])->toBe($item['q']['sl'])
        ->and($situation['options'])->toHaveCount(3)
        ->and($situation)->toHaveKeys(['id', 'urgent', 'question', 'options'])->not->toHaveKeys(['explanation', 'right_option', 'source_url']);

    // The same one stays open until it is answered.
    siAt('2026-12-13 12:00');
    expect(siGet($child)['id'])->toBe($situation['id'])->and(PetSituation::count())->toBe(1);
});

it('takes one answer, explains it and changes nothing on the pet', function () {
    [, $child, $pet] = siFamily();
    siAt('2026-12-11 12:00');
    $situation = siGet($child);
    $before = $pet->fresh()->getAttributes();

    $result = siAnswer($situation, right: false);
    $row = PetSituation::sole();
    expect($result['correct'])->toBeFalse()
        ->and($row->option_order[$result['right_option']])->toBe(0)
        ->and($result['explanation'])->not->toBe('')
        ->and($row->correct)->toBeFalse()
        ->and($pet->fresh()->getAttributes())->toBe($before);

    postJson('/api/child/pet/situation/answer', ['id' => $situation['id'], 'option' => 0])
        ->assertStatus(422)->assertJsonPath('reason', 'situation_not_open');
    expect(siGet($child))->toBeNull();
    siAt('2026-12-15 08:00');
    expect(siGet($child))->not->toBeNull();
});

it('repeats only the wrong ones after all were shown, then stops', function () {
    [, $child] = siFamily();
    $dogs = collect(config('situations.items'))->where('species', 'dog')->count();
    $day = Carbon::parse('2026-12-11 12:00', 'Europe/Ljubljana');
    $wrong = null;
    for ($i = 0; $i < $dogs; $i++) {
        siAt($day->copy()->addDays(4 * $i)->format('Y-m-d H:i'));
        $s = siGet($child);
        $wrong ??= PetSituation::findOrFail($s['id'])->situation_key;
        siAnswer($s, right: $i > 0);
    }
    expect(PetSituation::pluck('situation_key')->unique())->toHaveCount($dogs);

    siAt($day->copy()->addDays(4 * $dogs)->format('Y-m-d H:i'));
    $again = siGet($child);
    expect(PetSituation::findOrFail($again['id'])->situation_key)->toBe($wrong);
    siAnswer($again);
    siAt($day->copy()->addDays(4 * $dogs + 10)->format('Y-m-d H:i'));
    expect(siGet($child))->toBeNull();
});

it('shows nothing in quiet hours, while locked or switched off', function () {
    [, $child, $pet] = siFamily();
    siAt('2026-12-11 22:00');
    expect(siGet($child))->toBeNull();
    siAt('2026-12-12 12:00');
    $pet->forceFill(['is_hard_stopped' => true])->save();
    expect(siGet($child))->toBeNull();
    $pet->forceFill(['is_hard_stopped' => false])->save();
    siSwitch(FeatureMode::Off);
    expect(siGet($child))->toBeNull()->and(PetSituation::count())->toBe(0);
});

it('gives a cat only cat situations and never lets a child answer another child\'s', function () {
    [, $cat] = siFamily(['breed_type' => BreedType::DomesticCat]);
    siAt('2026-12-11 12:00');
    $situation = siGet($cat);
    expect(PetSituation::sole()->situation_key)->toStartWith('cat_');

    [, $other] = siFamily();
    siAt('2026-12-11 12:00');
    app('auth')->forgetGuards();
    actingAsRole($other);
    postJson('/api/child/pet/situation/answer', ['id' => $situation['id'], 'option' => 0])->assertStatus(422);
    expect(PetSituation::find($situation['id'])->answered_at)->toBeNull();
});

it('is in the family\'s data export and goes with the child', function () {
    [$parent, $child] = siFamily();
    siAt('2026-12-11 12:00');
    siAnswer(siGet($child));
    $export = app(AccountExportService::class)->exportFor($parent);
    expect($export['pets'][0]['situations'][0]['correct'])->toBeTrue()
        ->and($export['pets'][0]['situations'][0]['choice'])->toBe(PetSituation::sole()->choice);
    app(AccountDeletionService::class)->deleteChildProfile($parent, $child, acknowledgePaidChallenge: true);
    expect(PetSituation::count())->toBe(0);
});
