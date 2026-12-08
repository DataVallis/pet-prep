<?php

use App\Filament\Resources\ItemMediaResource\Pages\ListItemMedia;
use App\Filament\Resources\ItemMediaResource\Widgets\ItemMediaOverview;
use App\Filament\Support\ItemMediaStats;
use App\Models\AiSpendLedger;
use App\Models\ItemMedia;
use App\Models\Pet;
use App\Models\PetLook;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Livewire;

/*
| /admin → Item media overview (David 2026-12-08): how many files, their state,
| breeds covered, total cost and the average generation — following the table's
| filters.
*/

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-08 10:00:00', 'UTC'));
    $this->admin = User::factory()->create(['role' => 'parent', 'is_superadmin' => true]);
    $this->actingAs($this->admin);
});

function imoLook(string $breed): PetLook
{
    return PetLook::create([
        'breed_type' => $breed,
        'pool_index' => random_int(1, 30000),
        'trait_fingerprint' => Str::random(16),
        'dna' => ['seed' => 4242, 'traits' => ['coat_color' => 'black']],
        'colour_key' => 'black',
    ]);
}

function imoRow(array $attributes): ItemMedia
{
    return ItemMedia::create($attributes + [
        'scope' => 'look', 'item_key' => 'bed', 'design' => 'dog_bed_round_grey', 'kind' => 'image',
        'life_stage' => 'young', 'status' => 'ready', 'generation' => 1, 'cost_usd' => 0,
    ]);
}

/** Two looks of two breeds, one own-media pet of a third, a catalogue picture. */
function imoSeed(): array
{
    $collie = imoLook('border_collie');
    $lab = imoLook('labrador_retriever');
    $parent = User::factory()->parent()->create();
    $child = User::factory()->child()->create(['parent_id' => $parent->id]);
    $pet = Pet::factory()->create(['user_id' => $child->id, 'breed_type' => 'golden_retriever']);

    $rows = [
        imoRow(['scope' => 'catalogue', 'kind' => 'picture', 'life_stage' => null, 'cost_usd' => 0.15]),
        imoRow(['pet_look_id' => $collie->id, 'cost_usd' => 0.30, 'generation' => 3]),
        imoRow(['pet_look_id' => $collie->id, 'kind' => 'clip', 'cost_usd' => 0.70, 'generation' => 1]),
        imoRow(['pet_look_id' => $lab->id, 'item_key' => 'bowls', 'design' => 'dog_bowls_blue_ceramic', 'status' => 'running', 'generation' => 2]),
        imoRow(['pet_look_id' => $lab->id, 'item_key' => 'bowls', 'design' => 'dog_bowls_blue_ceramic', 'kind' => 'drink_clip',
            'status' => 'failed', 'error_reason' => 'quality_failed', 'candidate_path' => 'x/c.mp4', 'cost_usd' => 0.85]),
        imoRow(['scope' => 'pet', 'pet_id' => $pet->id, 'item_key' => 'treats', 'design' => 'dog_treats',
            'status' => 'failed', 'exhausted_at' => now(), 'error_reason' => 'http_error']),
    ];

    return [$rows, $collie, $lab, $pet];
}

it('counts files, states, breeds, cost and generations', function () {
    [$rows] = imoSeed();
    AiSpendLedger::create(['purpose' => 'item_media', 'profile' => 'kling_v3_pro', 'endpoint' => 'x/y', 'unit' => 'second', 'units' => 5,
        'cost_usd' => 0.70, 'status' => 'committed', 'item_media_id' => $rows[2]->id]);
    AiSpendLedger::create(['purpose' => 'item_media', 'profile' => 'kling_v3_pro', 'endpoint' => 'x/y', 'unit' => 'second', 'units' => 5,
        'cost_usd' => 9.00, 'status' => 'void', 'item_media_id' => $rows[2]->id]);

    $s = ItemMediaStats::for(ItemMedia::query()->orderByDesc('id'));

    expect($s['total'])->toBe(6)
        ->and($s['kinds'])->toMatchArray(['picture' => 1, 'image' => 3, 'clip' => 1, 'drink_clip' => 1])
        ->and($s['items'])->toMatchArray(['bed' => 3, 'bowls' => 2, 'treats' => 1])
        ->and($s['designs'])->toBe(3)
        ->and($s['ready'])->toBe(3)
        ->and($s['in_flight'])->toBe(1)
        ->and($s['failed'])->toBe(2)
        ->and($s['given_up'])->toBe(1)
        ->and($s['needs_review'])->toBe(1)
        ->and($s['breeds'])->toBe(3)
        ->and($s['looks'])->toBe(2)
        ->and($s['pets'])->toBe(1)
        ->and($s['cost_usd'])->toBe(2.0)
        ->and($s['cost_month_usd'])->toBe(0.7)
        ->and($s['cost_per_ready_usd'])->toBe(0.67)
        ->and($s['avg_generation'])->toBe(1.5)
        ->and($s['max_generation'])->toBe(3)
        ->and($s['regenerated'])->toBe(2);
});

it('is empty-safe', function () {
    $s = ItemMediaStats::for(ItemMedia::query());

    expect($s['total'])->toBe(0)
        ->and($s['avg_generation'])->toBeNull()
        ->and($s['cost_per_ready_usd'])->toBeNull()
        ->and($s['breeds'])->toBe(0);
});

it('shows the overview on the list and follows the table filters', function () {
    imoSeed();

    // The page hands the widget its whole filter state (as the browser does).
    $filters = Livewire::test(ListItemMedia::class)->assertOk()->assertSeeLivewire(ItemMediaOverview::class)
        ->filterTable('item_key', 'bowls')->get('tableFilters');

    Livewire::test(ItemMediaOverview::class, ['tableFilters' => $filters])
        ->assertOk()
        ->assertSee('Breeds covered')
        ->assertSee('$0.85')
        ->assertSee('needs review 1')
        ->assertDontSee('catalogue');
});

it('is hidden from a non-superadmin', function () {
    $this->actingAs(User::factory()->create(['role' => 'parent', 'is_superadmin' => false]));

    expect(ItemMediaOverview::canView())->toBeFalse();
});

it('filters »Given up« and »Needs review« without an error (closure took $q, Filament injects $query)', function () {
    [$rows] = imoSeed();

    Livewire::test(ListItemMedia::class)->filterTable('exhausted')
        ->assertCanSeeTableRecords([$rows[5]])->assertCanNotSeeTableRecords([$rows[1]]);
    Livewire::test(ListItemMedia::class)->filterTable('quality')
        ->assertCanSeeTableRecords([$rows[4]])->assertCanNotSeeTableRecords([$rows[1]]);
});
