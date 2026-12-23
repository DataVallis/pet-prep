<?php

use App\Enums\AppFeature;
use App\Enums\BreedType;
use App\Enums\FeatureMode;
use App\Enums\Species;
use App\Filament\Pages\FeatureSwitches;
use App\Models\AppSettingChange;
use App\Models\Pet;
use App\Models\User;
use App\Services\AppSettingsService;
use App\Services\FamilyService;
use App\Services\PetCostPayload;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

use function Pest\Laravel\getJson;

/* M6-N01 (PRODUCT_SPEC §14.1): the parent's running cost counter + the small-features switch. */

beforeEach(fn () => Carbon::setTestNow(Carbon::parse('2026-12-23 10:00:00', 'UTC')));

/** @return array{0: User, 1: User, 2: Pet} */
function costFamily(BreedType $breed = BreedType::BorderCollie, array $pet = []): array
{
    $parent = User::factory()->parent()->create(['timezone' => 'Europe/Ljubljana']);
    $family = app(FamilyService::class)->ensureFamilyFor($parent);
    $child = User::factory()->pinOnlyChild()->create(['parent_id' => $parent->id]);
    app(FamilyService::class)->ensureFamilyFor($child);
    $pet = Pet::factory()->create(['user_id' => $child->id, 'family_id' => $family->id, 'breed_type' => $breed, 'born_at' => now()->subDays(30), ...$pet]);

    return [$parent, $child, $pet];
}

/** @param list<int> $parents */
function costSwitch(FeatureMode $mode, array $parents = []): void
{
    app(AppSettingsService::class)->updateAppFeatures(User::factory()->parent()->create(), [AppFeature::CostCounter->value => $mode], $parents);
    Cache::flush();
}

it('has a size for every dog breed and none for a cat', function () {
    foreach (BreedType::cases() as $breed) {
        $size = PetCostPayload::sizeOf($breed->value);
        expect($size === null)->toBe($breed->species() !== Species::Dog, $breed->value);
    }
});

it('counts the start-up costs plus the monthly costs of the days since the pet arrived', function () {
    [, , $pet] = costFamily();
    $costs = PetCostPayload::for($pet)?->toArray();

    // Medium: £531 + £83 × 30 / 30.4375 = £612.8 → at 0.83559 = 733 €.
    expect($costs)->toMatchArray(['currency' => 'EUR', 'days' => 30, 'so_far' => 733, 'setup' => 635, 'monthly' => 99, 'yearly' => 1192, 'minimum_of_large' => false, 'source' => 'PDSA']);
});

it('marks a giant dog as a floor and has nothing for an unborn pet', function () {
    [, , $giant] = costFamily(BreedType::GreatDane);
    expect(PetCostPayload::for($giant)?->toArray()['minimum_of_large'])->toBeTrue();
    $giant->born_at = null;
    expect(PetCostPayload::for($giant))->toBeNull();
});

it('is on the parent dashboard only while the switch is on for the family', function () {
    [$parent] = costFamily();
    $costs = function () use ($parent) {
        app('auth')->forgetGuards();
        actingAsRole($parent);

        return getJson('/api/parent/dashboard')->assertOk()->json('family.pets.0.costs');
    };

    expect($costs())->toBeNull();
    costSwitch(FeatureMode::TestFamilies, [User::factory()->parent()->create()->id]);
    expect($costs())->toBeNull();
    costSwitch(FeatureMode::TestFamilies, [$parent->id]);
    expect($costs()['so_far'])->toBe(733);
    costSwitch(FeatureMode::Everyone);
    expect($costs()['days'])->toBe(30);
});

it('tells the app about the store rating window only while its switch is on (M6-N05)', function () {
    [$parent] = costFamily();
    $flag = function () use ($parent) {
        app('auth')->forgetGuards();
        actingAsRole($parent);

        return getJson('/api/parent/dashboard')->assertOk()->json('family.store_review');
    };

    expect($flag())->toBeFalse();
    app(AppSettingsService::class)->updateAppFeatures(User::factory()->parent()->create(), [AppFeature::StoreReview->value => FeatureMode::TestFamilies], [$parent->id]);
    Cache::flush();
    expect($flag())->toBeTrue();
});

it('is never in the child state', function () {
    [, $child] = costFamily();
    costSwitch(FeatureMode::Everyone);
    actingAsRole($child);
    expect(getJson('/api/child/pet')->assertOk()->getContent())->not->toContain('so_far');
});

it('audits the switch and refuses a test family that is not a parent', function () {
    costSwitch(FeatureMode::Everyone);
    expect(AppSettingChange::where('key', AppSettingsService::APP_FEATURES_KEY)->count())->toBe(1);
    costSwitch(FeatureMode::TestFamilies, [User::factory()->child()->create()->id]);
})->throws(InvalidArgumentException::class);

it('saves a feature mode in /admin and writes nothing when nothing changed', function () {
    $admin = User::factory()->parent()->create(['is_superadmin' => true]);
    [$tester] = costFamily();
    $this->actingAs($admin);

    Livewire::test(FeatureSwitches::class)
        ->assertFormSet(['app_features.cost_counter' => 'off'])
        ->fillForm(['app_features.cost_counter' => 'test_families', 'app_features_test_parent_ids' => []])
        ->call('save')
        ->assertHasFormErrors(['app_features_test_parent_ids'])
        ->fillForm(['app_features_test_parent_ids' => [(string) $tester->id]])
        ->call('save')
        ->assertHasNoFormErrors();

    $stored = app(AppSettingsService::class)->storedAppFeatures(fresh: true);
    expect($stored['modes']['cost_counter'])->toBe(FeatureMode::TestFamilies)->and($stored['test_parent_ids'])->toBe([$tester->id]);

    Livewire::test(FeatureSwitches::class)->call('save')->assertHasNoFormErrors();
    expect(AppSettingChange::count())->toBe(1);
});
