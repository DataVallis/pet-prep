<?php

use App\Models\Pet;
use App\Models\PetLook;
use App\Models\PetMedia;
use App\Models\User;
use App\Services\ChildProfileService;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

/*
|--------------------------------------------------------------------------
| M6-T02 — the parent picks the mutt's look (TRIAL_SPEC §5, O1: 8 looks)
|--------------------------------------------------------------------------
| Offered pool looks (`offered_order`) with a stored puppy picture are listed
| under the free breed's `colours` in GET /api/breeds for builds that may take
| the free breed into the challenge; generate-pin sends the key as `colour`.
*/

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-08 10:00:00', 'UTC'));
    seedBreedConfigs();
    seedLifeStageData();
    config([
        'app.url' => 'https://api.petprep.si',
        'media.look_pool.enabled' => true,
        'payments.enforced' => true,
        'payments.trial_enabled' => true,
    ]);
    Queue::fake();
    $this->withoutMiddleware([ThrottleRequests::class]);
});

afterEach(fn () => Carbon::setTestNow());

function mlpLook(int $n, ?int $offered, bool $puppyImage = true, string $breed = 'mutt'): PetLook
{
    $look = PetLook::create(['breed_type' => $breed, 'pool_index' => $n, 'trait_fingerprint' => "mlp-{$breed}-{$n}", 'offered_order' => $offered,
        'dna' => ['version' => 2, 'seed' => $n, 'traits' => ['coat_color' => 'black and tan', 'coat_length' => 'short smooth', 'ear_carriage' => 'floppy', 'coat_pattern' => 'solid']]]);
    if ($puppyImage) {
        PetMedia::create(['pet_look_id' => $look->id, 'kind' => 'image', 'state' => null, 'life_stage' => 'puppy', 'status' => 'ready',
            'generation' => 1, 'storage_path' => "looks/{$look->id}/image-puppy.jpg", 'mime' => 'image/jpeg', 'cost_usd' => 0.15]);
    }

    return $look;
}

/** @param array<string, mixed> $body */
function mlpPin(User $parent, array $body): TestResponse
{
    $child = app(ChildProfileService::class)->createChild($parent, 'Kid'.random_int(100, 999), null);
    app('auth')->forgetGuards();
    actingAsRole($parent);

    return postJson('/api/parent/generate-pin', array_merge(['child_id' => $child->id], $body));
}

const MLP_MUTT = ['plan' => 'challenge', 'breed' => 'mutt', 'origin' => 'adopted', 'age_stage' => 'puppy', 'features' => ['trial_v1']];

it('lists offered looks with a puppy picture under the mutt for new builds, in picker order', function () {
    $second = mlpLook(1, 2);
    $first = mlpLook(2, 1);
    mlpLook(3, null);                 // not offered
    mlpLook(4, 3, puppyImage: false); // offered, no picture yet

    actingAsRole(User::factory()->create(['role' => 'parent']));
    $mutt = collect(getJson('/api/breeds?features[]=free_breed_challenge&features[]=trial_v1')->assertOk()->json('breeds'))
        ->firstWhere('breed', 'mutt');

    expect(array_column($mutt['colours'], 'key'))->toBe(["look-{$first->id}", "look-{$second->id}"])
        ->and(array_column($mutt['colours'], 'label'))->toBe(['Look 1', 'Look 2'])
        ->and($mutt['colours'][0]['image_url'])->toStartWith('https://api.petprep.si/');
});

it('keeps the mutt without looks for old builds', function () {
    mlpLook(1, 1);

    actingAsRole(User::factory()->create(['role' => 'parent']));
    $mutt = collect(getJson('/api/breeds')->assertOk()->json('breeds'))->firstWhere('breed', 'mutt');

    expect($mutt['colours'])->toBe([]);
});

it('gives the new pet the look the parent picked', function () {
    mlpLook(1, 1);
    $picked = mlpLook(2, 2);
    $parent = User::factory()->create(['role' => 'parent']);

    $pin = mlpPin($parent, MLP_MUTT + ['colour' => "look-{$picked->id}"])->assertSuccessful()->json('pin');

    app('auth')->forgetGuards();
    test()->withHeaders(['Authorization' => '']);
    $petId = postJson('/api/child/pin-login', ['pin' => $pin, 'device_name' => 'Tablet'])->assertSuccessful()->json('pet.id');

    expect(Pet::findOrFail($petId)->pet_look_id)->toBe($picked->id);
});

it('refuses a look that is not offered or belongs to another breed', function () {
    $hidden = mlpLook(1, null);
    $cat = mlpLook(1, 1, breed: 'domestic_cat');
    $parent = User::factory()->create(['role' => 'parent']);

    mlpPin($parent, MLP_MUTT + ['colour' => "look-{$hidden->id}"])->assertStatus(422)->assertJsonPath('reason', 'colour_invalid');
    mlpPin($parent, MLP_MUTT + ['colour' => "look-{$cat->id}"])->assertStatus(422)->assertJsonPath('reason', 'colour_invalid');
    mlpPin($parent, MLP_MUTT + ['colour' => 'look-abc'])->assertStatus(422)->assertJsonPath('reason', 'colour_invalid');
});
