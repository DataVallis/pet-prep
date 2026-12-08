<?php

use App\Enums\LifeStage;
use App\Enums\PetStateEnum;
use App\Enums\Species;
use App\Services\Media\MediaVisionCheck;
use App\Services\Media\PetAppearancePrompt;

/*
| David 2026-12-08 (production: Bafo's bowls eating clip, look #1, grew a studded collar that was
| neither in its key image nor asked for): generated pets wear nothing. Every animal prompt says so
| and puts the gear into the negative prompt, the vision checks fail a collar — except the collar
| item (M6-W06) itself, whose own picture and clip must show exactly that collar.
*/

$traits = ['size' => 'medium-sized', 'coat_color' => 'black and tan'];

it('says »wears nothing« in state, item and drinking prompts and puts the gear into the negative prompts', function () use ($traits) {
    $p = app(PetAppearancePrompt::class);

    foreach ([
        $p->videoPrompt('mixed', PetStateEnum::Idle, $traits),
        $p->itemImagePrompt('mixed', 'bowls', 'two bowls on a bamboo stand', $traits, LifeStage::Adult),
        $p->itemClipPrompt('mixed', 'bowls', 'two bowls on a bamboo stand', $traits, LifeStage::Adult),
        $p->itemClipPrompt('mixed', 'toy_1', 'a rope toy', $traits, LifeStage::Adult, 1),
        $p->itemDrinkClipPrompt('mixed', 'two bowls on a bamboo stand', $traits, LifeStage::Adult),
    ] as $prompt) {
        expect($prompt)->toContain(PetAppearancePrompt::NO_GEAR);
    }

    expect($p->negativePrompt())->toContain('studded collar')
        ->and($p->videoNegativePrompt())->toContain('harness')
        ->and($p->itemClipNegativePrompt(Species::Dog, 'bowls'))->toContain('collar')
        ->and($p->itemDrinkClipNegativePrompt(Species::Dog))->toContain('collar');
});

it('keeps the collar in the collar item\'s own picture and clip', function () use ($traits) {
    $p = app(PetAppearancePrompt::class);

    $image = $p->itemImagePrompt('mixed', 'collar', 'a red nylon collar', $traits, LifeStage::Adult);
    $clip = $p->itemClipPrompt('mixed', 'collar', 'a red nylon collar', $traits, LifeStage::Adult);
    $negative = $p->itemClipNegativePrompt(Species::Dog, 'collar');

    expect($image)->not->toContain('wears nothing')->toContain('red nylon collar')
        ->and($clip)->not->toContain('wears nothing')->toContain('collar stays around')
        ->and($negative)->not->toContain('collar')->not->toContain('harness')->toContain('camera movement');
});

it('fails a collar in the vision checks, but not on the collar item', function () {
    $vision = app(MediaVisionCheck::class);

    expect($vision->stillPrompt(MediaVisionCheck::RUBRIC_ITEM, Species::Dog, 'standing at two bowls'))->toContain('wears nothing — no collar')
        ->and($vision->stillPrompt(MediaVisionCheck::RUBRIC_ANIMAL, Species::Dog, 'lying on the floor'))->toContain('wears nothing — no collar')
        ->and($vision->itemClipPrompt(Species::Dog, 'eating', 'at two bowls'))->toContain('no collar, harness, leash, name tag, bandana or clothes in any frame')
        ->and($vision->prompt(Species::Dog, 'sitting', false))->toContain('wears a collar, harness')
        ->and($vision->stillPrompt(MediaVisionCheck::RUBRIC_ITEM, Species::Dog, 'wearing a red collar', true))->not->toContain('wears nothing')
        ->and($vision->itemClipPrompt(Species::Dog, 'sitting', 'wearing a red collar', true))->not->toContain('wears nothing');
});
