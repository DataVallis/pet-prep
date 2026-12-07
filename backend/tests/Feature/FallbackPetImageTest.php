<?php

use App\Models\Pet;
use App\Models\PetMedia;
use App\Models\User;
use App\Services\Media\PetMediaPayload;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| M4-06 — fallback picture (David 2026-12-06, »Fotografija izbrane pasme in barve«)
|--------------------------------------------------------------------------
|
| While the pet's own reference image is missing (pending / failed / disabled),
| `media.fallback_image_url` is the public AI photo of its breed in its coat colour
| (the colour picker's photo, config/breed_colour_images.php). Gone as soon as the
| pet's own picture is stored. Free breeds / no colour / no photo → null.
*/

beforeEach(function () {
    seedBreedConfigs();
    Storage::fake('pet_media');
    config([
        'media.breed_portraits.public_base_url' => 'https://petprep.si/animals',
        'breed_colour_images.labrador_retriever.chocolate' => 'dogs/labrador-retriever--chocolate.webp',
    ]);
});

/** @return array{0: User, 1: Pet} */
function fallbackImagePet(array $attributes): array
{
    $parent = User::factory()->parent()->create();
    $child = User::factory()->child()->create(['parent_id' => $parent->id]);
    $pet = disableHygieneEvents(Pet::factory()->create(['user_id' => $child->id] + $attributes));

    return [$child, $pet];
}

it('serves the photo of the breed in the pet\'s colour while its own picture is pending or failed', function (string $mediaStatus, string $status) {
    [$child, $pet] = fallbackImagePet(['breed_type' => 'labrador_retriever', 'coat_colour' => 'chocolate', 'media_status' => $mediaStatus]);

    test()->actingAs($child, 'sanctum');
    test()->getJson('/api/child/pet')->assertOk()
        ->assertJsonPath('pet.media.status', $status)
        ->assertJsonPath('pet.media.reference_image_url', null)
        ->assertJsonPath('pet.media.fallback_image_url', 'https://petprep.si/animals/dogs/labrador-retriever--chocolate.webp');
})->with([
    'pending' => ['pending', 'pending'],
    'failed' => ['failed', 'failed'],
    'disabled' => ['disabled', 'disabled'],
]);

it('drops the fallback once the pet\'s own picture is stored', function () {
    [, $pet] = fallbackImagePet(['breed_type' => 'labrador_retriever', 'coat_colour' => 'chocolate', 'media_status' => 'ready']);
    Storage::disk('pet_media')->put("{$pet->id}/reference-g1.jpg", "\xFF\xD8\xFF\xE0jpeg");
    PetMedia::create([
        'pet_id' => $pet->id, 'kind' => 'image', 'state' => null, 'status' => 'ready', 'generation' => 1,
        'storage_path' => "{$pet->id}/reference-g1.jpg", 'mime' => 'image/jpeg', 'bytes' => 8, 'profile' => 'nano_banana_pro',
    ]);

    $media = PetMediaPayload::for($pet->refresh())->toArray();

    expect($media['reference_image_url'])->not->toBeNull()
        ->and($media['fallback_image_url'])->toBeNull();
});

it('has no fallback for free breeds, pets without a colour, or a colour without a photo', function (array $attributes) {
    [, $pet] = fallbackImagePet($attributes + ['media_status' => 'pending']);

    expect(PetMediaPayload::for($pet)->toArray()['fallback_image_url'])->toBeNull();
})->with([
    'mutt' => [['breed_type' => 'mutt', 'coat_colour' => null]],
    'paid breed, legacy pet without colour' => [['breed_type' => 'labrador_retriever', 'coat_colour' => null]],
    'colour without a photo' => [['breed_type' => 'labrador_retriever', 'coat_colour' => 'no-such-colour']],
]);
