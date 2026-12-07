<?php

use App\Enums\ActivityType;
use App\Filament\InvestorWidgets\InvestorCountries;
use App\Filament\InvestorWidgets\InvestorKpis;
use App\Filament\InvestorWidgets\InvestorRetention;
use App\Filament\Pages\InvestorStats;
use App\Filament\Resources\FamilyResource;
use App\Filament\Resources\FamilyResource\Pages\ListFamilies;
use App\Filament\Resources\FamilyResource\Pages\ViewFamily;
use App\Filament\Resources\PetResource;
use App\Filament\Resources\PetResource\Pages\ListPets;
use App\Filament\Resources\UserResource;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Models\Family;
use App\Models\Pet;
use App\Models\User;
use App\Services\Admin\InvestorMetrics;
use App\Support\FamilyLocation;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Livewire\Mechanisms\ComponentRegistry;

/*
| Admin families, locations and investor statistics (David 2026-12-07):
| users grouped by family with links to pets and back, country from the
| family time zone (no IP), and investor numbers without internal / test
| families or families with a superadmin.
*/

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-07 10:00:00', 'UTC'));
    $this->admin = User::factory()->create(['role' => 'parent', 'is_superadmin' => true]);
    $this->actingAs($this->admin);
});

/** A family with one parent, one child and one dog in `$timezone`. */
function afFamily(string $timezone = 'Europe/Ljubljana', string $childName = 'Lina'): array
{
    $parent = User::factory()->parent()->create(['timezone' => $timezone]);
    $child = User::factory()->child()->create(['parent_id' => $parent->id, 'name' => $childName]);
    $pet = Pet::factory()->create(['user_id' => $child->id, 'name' => 'Bafo']);
    $family = Family::findOrFail($pet->family_id);
    $family->forceFill(['timezone' => $timezone])->save();

    return [$family->fresh(), $parent, $child, $pet];
}

function afCare(Pet $pet, User $child, string $at, ActivityType $type = ActivityType::FedPet): void
{
    DB::table('activities_log')->insert([
        'pet_id' => $pet->id,
        'actor_user_id' => $child->id,
        'activity_type' => $type->value,
        'created_at' => Carbon::parse($at, 'UTC'),
    ]);
}

describe('location from the time zone', function () {
    it('derives country, flag and region from the IANA zone only', function () {
        expect(FamilyLocation::countryCode('Europe/Ljubljana'))->toBe('SI')
            ->and(FamilyLocation::countryCode('America/New_York'))->toBe('US')
            ->and(FamilyLocation::countryCode('UTC'))->toBeNull()
            ->and(FamilyLocation::countryCode('Not/AZone'))->toBeNull()
            ->and(FamilyLocation::flag('SI'))->toBe('🇸🇮')
            ->and(FamilyLocation::zoneCity('America/New_York'))->toBe('New York')
            ->and(FamilyLocation::label('Europe/Ljubljana'))->toContain('Slovenia')->toContain('Ljubljana')
            ->and(FamilyLocation::label('UTC'))->toBe('Unknown');
    });
});

describe('families page', function () {
    it('lists each family with its people and pets as links and the country', function () {
        [$family, $parent, $child, $pet] = afFamily('Europe/Vienna', 'Kelsi');

        Livewire::test(ListFamilies::class)
            ->assertCanSeeTableRecords([$family])
            ->assertSee('Austria')
            ->assertSee('Kelsi')
            ->assertSee('Bafo')
            ->assertSee(UserResource::getUrl('edit', ['record' => $child]), escape: false)
            ->assertSee(PetResource::getUrl('edit', ['record' => $pet]), escape: false);
    });

    it('filters by country and by counted / internal', function () {
        [$si] = afFamily('Europe/Ljubljana');
        [$us] = afFamily('America/Chicago');
        $adminFamily = Family::findOrFail($this->admin->familyMembership->family_id);

        Livewire::test(ListFamilies::class)
            ->filterTable('country', 'US')
            ->assertCanSeeTableRecords([$us])
            ->assertCanNotSeeTableRecords([$si]);

        Livewire::test(ListFamilies::class)
            ->filterTable('counted', false)
            ->assertCanSeeTableRecords([$adminFamily])
            ->assertCanNotSeeTableRecords([$si, $us]);
    });

    it('shows a family page and toggles the internal flag', function () {
        [$family, $parent, $child, $pet] = afFamily();

        Livewire::test(ViewFamily::class, ['record' => $family->getRouteKey()])
            ->assertOk()
            ->assertSee($parent->name)
            ->assertSee('Bafo')
            ->callAction('toggleInternal');

        expect($family->fresh()->is_internal)->toBeTrue()
            ->and(Family::counted()->whereKey($family->id)->exists())->toBeFalse();
    });

    it('is closed to non-superadmins', function () {
        $this->actingAs(User::factory()->parent()->create())
            ->get(FamilyResource::getUrl('index'))
            ->assertForbidden();
    });
});

describe('users and pets link to each other', function () {
    it('groups users by family and links each user to the family and its pets', function () {
        [$family, $parent, $child, $pet] = afFamily('Europe/Berlin');

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$parent, $child])
            ->assertSee('Family #'.$family->id)
            ->assertSee('Germany')
            ->assertSee(FamilyResource::getUrl('view', ['record' => $family]), escape: false)
            ->assertSee(PetResource::getUrl('edit', ['record' => $pet]), escape: false);
    });

    it('links each pet to its family and caretakers', function () {
        [$family, $parent, $child, $pet] = afFamily();

        Livewire::test(ListPets::class)
            ->assertCanSeeTableRecords([$pet])
            ->assertSee(FamilyResource::getUrl('view', ['record' => $family]), escape: false)
            ->assertSee(UserResource::getUrl('edit', ['record' => $child]), escape: false);
    });
});

describe('investor statistics', function () {
    it('counts only real families — never the superadmin family or one marked internal', function () {
        [$real, , $child, $pet] = afFamily('Europe/Ljubljana');
        [$test, , $testChild, $testPet] = afFamily('Europe/Ljubljana');
        $test->forceFill(['is_internal' => true])->save();
        afCare($pet, $child, '2026-12-07 08:00');
        afCare($testPet, $testChild, '2026-12-07 08:00');

        $t = app(InvestorMetrics::class)->totals();

        expect($t['families'])->toBe(1)
            ->and($t['children'])->toBe(1)
            ->and($t['parents'])->toBe(1)
            ->and($t['pets'])->toBe(1)
            ->and($t['care_total'])->toBe(1)
            ->and($t['dau'])->toBe(1)
            ->and($t['active_families_7d'])->toBe(1)
            ->and($t['countries'])->toBe(1);
    });

    it('does not count incidents as care actions', function () {
        [, , $child, $pet] = afFamily();
        afCare($pet, $child, '2026-12-06 08:00', ActivityType::PetAccident);
        afCare($pet, $child, '2026-12-06 09:00', ActivityType::WalkedPet);

        expect(app(InvestorMetrics::class)->totals()['care_total'])->toBe(1);
    });

    it('groups families by country, biggest first', function () {
        afFamily('Europe/Ljubljana');
        afFamily('Europe/Ljubljana');
        afFamily('America/New_York');

        $countries = app(InvestorMetrics::class)->countries();

        expect(array_column($countries, 'code'))->toBe(['SI', 'US'])
            ->and($countries[0]['families'])->toBe(2)
            ->and($countries[0]['children'])->toBe(2);
    });

    it('computes week-N retention per sign-up cohort', function () {
        // Two families join on Monday 2026-11-09 (Ljubljana); one is active in its week 1 and week 2.
        Carbon::setTestNow(Carbon::parse('2026-11-09 09:00:00', 'UTC'));
        [, , $child, $pet] = afFamily();
        afFamily();
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:00:00', 'UTC'));
        afCare($pet, $child, '2026-11-17 08:00'); // day 8 → week 1
        afCare($pet, $child, '2026-11-24 08:00'); // day 15 → week 2

        $cohorts = app(InvestorMetrics::class)->retentionCohorts(12);
        $cohort = collect($cohorts)->firstWhere('week', '2026-11-09');

        expect($cohort['size'])->toBe(2)
            ->and($cohort['cells'][1])->toEqual(50)
            ->and($cohort['cells'][2])->toEqual(50)
            ->and($cohort['cells'][4])->toEqual(0)
            ->and($cohort['cells'][8])->toBeNull();
    });

    it('builds weekly engagement and cumulative growth series', function () {
        [, , $child, $pet] = afFamily();
        afCare($pet, $child, '2026-12-07 08:00');
        afCare($pet, $child, '2026-12-07 09:00');

        $m = app(InvestorMetrics::class);
        $e = $m->weeklyEngagement(12);
        $g = $m->cumulativeGrowth(12);

        expect($e['weeks'])->toHaveCount(12)
            ->and(end($e['active_families']))->toBe(1)
            ->and(end($e['active_children']))->toBe(1)
            ->and(end($e['care_actions']))->toBe(2)
            ->and(end($g['families']))->toBe(1)
            ->and(end($g['pets']))->toBe(1);
    });

    it('renders the page and its widgets for a superadmin only', function () {
        [, , $child, $pet] = afFamily();
        afCare($pet, $child, '2026-12-07 08:00');

        $this->get(InvestorStats::getUrl())->assertOk()->assertSee(__('admin.investor.title'));
        Livewire::test(InvestorKpis::class)->assertOk()->assertSee(__('admin.investor.kpi.families'));
        Livewire::test(InvestorCountries::class)->assertOk()->assertSee('Slovenia');
        Livewire::test(InvestorRetention::class)->assertOk();

        // Lazy-loaded widgets need a Livewire name (registered in AdminPanelProvider, not as panel widgets).
        $registry = app(ComponentRegistry::class);
        foreach (InvestorStats::WIDGETS as $widget) {
            expect($registry->getClass($registry->getName($widget)))->toBe($widget)
                ->and(Filament::getWidgets())->not->toContain($widget);
        }

        $this->actingAs(User::factory()->parent()->create())->get(InvestorStats::getUrl())->assertForbidden();
    });
});
