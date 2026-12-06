<?php

use App\Events\PetUpdated;
use App\Models\Pet;
use App\Models\PetCaretaker;
use App\Models\User;
use App\Services\ChildPinLoginService;
use App\Services\ChildProfileService;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Event;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

/*
|--------------------------------------------------------------------------
| M2-07 — a new pet for a child after game over (no PIN)
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    seedBreedConfigs();
    $this->withoutMiddleware([ThrottleRequests::class]);
});

const NP_PROFILE = ['breed' => 'mutt', 'origin' => 'adopted', 'age_stage' => 'puppy', 'plan' => 'free'];

/**
 * A parent and a child whose first pet (created through the real PIN login) went to the shelter.
 *
 * @return array{parent: User, child: User, pet: Pet}
 */
function npGameOverFamily(string $name = 'Maja'): array
{
    $parent = User::factory()->parent()->create();
    $child = app(ChildProfileService::class)->createChild($parent, $name, null);
    $pin = app(ChildPinLoginService::class)->generatePin($parent, $child->id, null)['pin'];
    app(ChildPinLoginService::class)->login($pin, 'Maja iPhone', '198.51.100.7');
    $pet = $child->fresh()->currentPet();
    Pet::whereKey($pet->id)->update(['is_game_over' => true, 'is_active' => false]);

    return ['parent' => $parent, 'child' => $child->fresh(), 'pet' => $pet->fresh()];
}

function npStart(User $parent, User|int $child, array $body = NP_PROFILE)
{
    app('auth')->forgetGuards();
    actingAs($parent, 'sanctum');

    return postJson('/api/parent/children/'.($child instanceof User ? $child->id : $child).'/new-pet', $body);
}

it('creates an unborn free mutt for the child after game over, without a PIN', function () {
    Event::fake([PetUpdated::class]);
    ['parent' => $parent, 'child' => $child, 'pet' => $old] = npGameOverFamily();

    $response = npStart($parent, $child)->assertCreated()
        ->assertJsonPath('mode', 'new_pet')
        ->assertJsonPath('child_id', $child->id)
        ->assertJsonPath('previous_pet_id', $old->id);

    $new = Pet::findOrFail($response->json('pet.id'));
    expect($new->id)->not->toBe($old->id)
        ->and($new->born_at)->toBeNull()
        ->and($new->is_active)->toBeTrue()
        ->and($new->plan->value)->toBe('free')
        ->and($new->breed_type->value)->toBe('mutt')
        ->and($child->fresh()->currentPet()->id)->toBe($new->id)
        // The game-over pet stays in the shelter, with the child in its history.
        ->and($old->fresh()->is_game_over)->toBeTrue()
        ->and(PetCaretaker::where('pet_id', $old->id)->where('user_id', $child->id)->exists())->toBeTrue();

    Event::assertDispatched(PetUpdated::class, fn (PetUpdated $e) => $e->petId === $old->id && $e->eventType === 'new_pet_started');
});

it('serves the new pet to the signed-in child, contract first', function () {
    ['parent' => $parent, 'child' => $child] = npGameOverFamily();
    $petId = npStart($parent, $child)->assertCreated()->json('pet.id');

    app('auth')->forgetGuards();
    actingAs($child, 'sanctum');
    getJson('/api/child/pet')->assertOk()
        ->assertJsonPath('pet.id', $petId)
        ->assertJsonPath('pet.awaiting_contract', true)
        ->assertJsonPath('pet.is_game_over', false);
});

it('makes a paid breed a new challenge that waits for a purchase (P7)', function () {
    ['parent' => $parent, 'child' => $child] = npGameOverFamily();

    $petId = npStart($parent, $child, ['breed' => 'border_collie', 'origin' => 'bought', 'age_stage' => 'puppy', 'plan' => 'challenge'])
        ->assertCreated()->json('pet.id');

    $pet = Pet::findOrFail($petId);
    expect($pet->plan->value)->toBe('challenge')
        ->and($pet->breed_type->value)->toBe('border_collie');
});

it('refuses a paid breed on the free plan like generate-pin', function () {
    ['parent' => $parent, 'child' => $child] = npGameOverFamily();

    npStart($parent, $child, ['breed' => 'border_collie', 'origin' => 'bought', 'age_stage' => 'puppy', 'plan' => 'free'])
        ->assertUnprocessable()->assertJsonPath('reason', 'breed_locked');
    expect(Pet::where('is_active', true)->count())->toBe(0);
});

it('lets the child join another active pet of the family', function () {
    ['parent' => $parent, 'child' => $child] = npGameOverFamily();
    $sibling = app(ChildProfileService::class)->createChild($parent, 'Bor', null);
    $pin = app(ChildPinLoginService::class)->generatePin($parent, $sibling->id, null)['pin'];
    app(ChildPinLoginService::class)->login($pin, 'Bor tablica', '198.51.100.8');
    $shared = $sibling->fresh()->currentPet();

    npStart($parent, $child, ['pet_id' => $shared->id])->assertCreated()
        ->assertJsonPath('mode', 'join_pet')
        ->assertJsonPath('pet.id', $shared->id);

    expect($child->fresh()->currentPet()->id)->toBe($shared->id)
        ->and(PetCaretaker::where('pet_id', $shared->id)->where('user_id', $child->id)->value('requires_contract'))->toBeTruthy();
});

it('refuses a pet to join that is not active', function () {
    ['parent' => $parent, 'child' => $child, 'pet' => $old] = npGameOverFamily();

    npStart($parent, $child, ['pet_id' => $old->id])->assertUnprocessable()->assertJsonPath('reason', 'pet_not_joinable');
});

it('refuses while the child still has an active pet, and once the new pet exists', function () {
    ['parent' => $parent, 'child' => $child] = npGameOverFamily();
    npStart($parent, $child)->assertCreated();

    npStart($parent, $child)->assertStatus(409)->assertJsonPath('reason', 'child_has_active_pet');
    expect(Pet::where('is_active', true)->count())->toBe(1);
});

it('refuses a child who never had a pet (a PIN pairs them) and one whose pet is fine', function () {
    $parent = User::factory()->parent()->create();
    $fresh = app(ChildProfileService::class)->createChild($parent, 'Ana', null);

    npStart($parent, $fresh)->assertStatus(409)->assertJsonPath('reason', 'no_game_over');
});

it('hides children of another family (404)', function () {
    ['child' => $child] = npGameOverFamily();
    $stranger = User::factory()->parent()->create();

    npStart($stranger, $child)->assertNotFound()->assertJsonPath('reason', 'child_not_found');
    npStart($stranger, 999999)->assertNotFound();
});

it('gives the new pet only the features both apps support', function () {
    seedLifeStageData();
    ['parent' => $parent, 'child' => $child] = npGameOverFamily();
    $child->forceFill(['client_features' => ['training']])->save();

    $petId = npStart($parent, $child, NP_PROFILE + ['features' => ['training', 'behaviour_events']])
        ->assertCreated()->json('pet.id');

    $pet = Pet::findOrFail($petId);
    expect($pet->training_enabled)->toBeTrue()
        ->and($pet->behaviour_events_enabled)->toBeFalse();
});

it('refuses a cat when the child\'s app cannot show one', function () {
    config(['petprep.cats_enabled' => true]);
    ['parent' => $parent, 'child' => $child] = npGameOverFamily();

    npStart($parent, $child, ['species' => 'cat', 'breed' => 'domestic_cat', 'origin' => 'adopted', 'age_stage' => 'young', 'plan' => 'free', 'features' => ['species_cat']])
        ->assertUnprocessable()->assertJsonPath('reason', 'app_update_required');
});

it('is for parents only', function () {
    ['child' => $child] = npGameOverFamily();

    app('auth')->forgetGuards();
    actingAs($child, 'sanctum');
    postJson('/api/parent/children/'.$child->id.'/new-pet', NP_PROFILE)->assertForbidden();
});
