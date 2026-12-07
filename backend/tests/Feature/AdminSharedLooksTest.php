<?php

use App\Filament\Resources\PetLookResource;
use App\Filament\Resources\PetLookResource\Pages\ListPetLooks;
use App\Filament\Resources\PetLookResource\Pages\ViewPetLook;
use App\Filament\Support\LookSummary;
use App\Models\Pet;
use App\Models\PetLook;
use App\Models\PetMedia;
use App\Models\User;
use Livewire\Livewire;

/*
| /admin → AI media → Shared looks, readable version (David 2026-12-07:
| »admin je ful nepregleden«): grouped by breed, picture, basic vs full set
| per life stage, files in progress / failed, AI spend, pets of the look.
*/

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'parent', 'is_superadmin' => true]);
    $this->actingAs($this->admin);
});

function slLook(int $n, string $breed = 'mutt', ?string $colour = null): PetLook
{
    return PetLook::create(['breed_type' => $breed, 'pool_index' => $n, 'trait_fingerprint' => "sl-{$breed}-{$n}", 'colour_key' => $colour,
        'dna' => ['seed' => $n, 'traits' => ['coat_color' => 'black and tan', 'coat_length' => 'short smooth', 'ear_carriage' => 'floppy', 'coat_pattern' => 'solid']]]);
}

function slFile(PetLook $look, string $kind, ?string $state, string $stage = 'puppy', string $status = 'ready', float $cost = 0.5): PetMedia
{
    return PetMedia::create(['pet_look_id' => $look->id, 'kind' => $kind, 'state' => $state, 'life_stage' => $stage, 'status' => $status,
        'generation' => 1, 'storage_path' => $status === 'ready' ? "looks/{$look->id}/{$kind}-{$state}-{$stage}.bin" : null,
        'mime' => $kind === 'image' ? 'image/jpeg' : 'video/mp4', 'cost_usd' => $cost, 'error_reason' => $status === 'failed' ? 'http_error' : null]);
}

function slChild(): User
{
    $parent = User::factory()->parent()->create();

    return User::factory()->child()->create(['parent_id' => $parent->id]);
}

/** Basic set of a stage: picture + idle + sleeping. */
function slBasic(PetLook $look, string $stage = 'puppy'): void
{
    slFile($look, 'image', null, $stage);
    slFile($look, 'video', 'idle', $stage);
    slFile($look, 'video', 'sleeping', $stage);
}

it('tells basic and full set apart per life stage', function () {
    $basic = slLook(14);
    slBasic($basic);

    $full = slLook(1);
    slBasic($full);
    slFile($full, 'video', 'hungry');
    slFile($full, 'keyframe', 'hungry');
    slBasic($full, 'young');

    $empty = slLook(2);
    slFile($empty, 'image', null, 'puppy', 'running');

    $stages = LookSummary::stages($full->load('media'));
    expect(array_keys($stages))->toBe(['puppy', 'young'])
        ->and($stages['puppy']['set'])->toBe(LookSummary::SET_FULL)
        ->and($stages['puppy']['ready'])->toBe(5)
        ->and($stages['young']['set'])->toBe(LookSummary::SET_BASIC)
        ->and(LookSummary::stages($basic->load('media'))['puppy']['set'])->toBe(LookSummary::SET_BASIC)
        ->and(LookSummary::stages($empty->load('media'))['puppy'])->toMatchArray(['set' => LookSummary::SET_NONE, 'pending' => 1]);

    Livewire::test(ListPetLooks::class)
        ->filterTable('set', LookSummary::SET_FULL)->assertCanSeeTableRecords([$full])->assertCanNotSeeTableRecords([$basic, $empty])
        ->filterTable('set', LookSummary::SET_BASIC)->assertCanSeeTableRecords([$basic])->assertCanNotSeeTableRecords([$full, $empty])
        ->filterTable('set', LookSummary::SET_NONE)->assertCanSeeTableRecords([$empty])->assertCanNotSeeTableRecords([$full, $basic]);
});

it('lists looks with human labels, pets, problems and cost', function () {
    app()->setLocale('sl');
    $look = slLook(14);
    slBasic($look);
    slFile($look, 'video', 'hungry', 'puppy', 'failed', 0.0);
    $other = slLook(3, 'staffordshire_bull_terrier', 'blue-white');
    slBasic($other);

    $pet = Pet::factory()->create(['user_id' => slChild()->id, 'name' => 'Bafo', 'breed_type' => 'mutt', 'pet_look_id' => $look->id]);

    Livewire::test(ListPetLooks::class)
        ->assertCanSeeTableRecords([$look, $other])
        ->assertSee('Mešanček · videz št. 14')
        ->assertSee('black and tan · short smooth · floppy ears')
        ->assertSee('Mladiček: osnovni nabor (3)')
        ->assertSee('1 ni uspelo')
        ->assertSee('Bafo')
        ->assertSee('1,50')
        ->filterTable('breed_type', 'mutt')->assertCanNotSeeTableRecords([$other])
        ->resetTableFilters()
        ->filterTable('used', false)->assertCanSeeTableRecords([$other])->assertCanNotSeeTableRecords([$look])
        ->resetTableFilters()
        ->filterTable('problems', true)->assertCanSeeTableRecords([$look])->assertCanNotSeeTableRecords([$other]);

    expect($pet->look->is($look))->toBeTrue();
});

it('opens one look with its stages, files and pets', function () {
    app()->setLocale('sl');
    $look = slLook(1);
    slBasic($look);
    slFile($look, 'transition', 'idle_to_sleeping');
    slFile($look, 'phase', 'ball_waiting', 'puppy', 'pending');
    Pet::factory()->create(['user_id' => slChild()->id, 'name' => 'Rex', 'breed_type' => 'mutt', 'pet_look_id' => $look->id]);

    Livewire::test(ViewPetLook::class, ['record' => $look->getKey()])
        ->assertOk()
        ->assertSee('Mešanček · videz št. 1')
        ->assertSee('poln nabor · datotek: 4')
        ->assertSee('Prehod · idle_to_sleeping')
        ->assertSee('Posnetek šole / igre · ball_waiting — v pripravi')
        ->assertSee('Rex');

    $this->get(PetLookResource::getUrl('view', ['record' => $look]))->assertOk();
    $this->actingAs(User::factory()->parent()->create())->get(PetLookResource::getUrl('view', ['record' => $look]))->assertForbidden();
});
