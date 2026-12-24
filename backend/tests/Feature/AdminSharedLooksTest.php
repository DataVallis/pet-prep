<?php

use App\Filament\Resources\PetLookResource;
use App\Filament\Resources\PetLookResource\Pages\ListPetLooks;
use App\Filament\Resources\PetLookResource\Pages\ViewPetLook;
use App\Filament\Support\LookSummary;
use App\Jobs\SubmitPetStateVideo;
use App\Models\AppSettingChange;
use App\Models\Pet;
use App\Models\PetLook;
use App\Models\PetMedia;
use App\Models\User;
use App\Services\Media\FalGateway;
use App\Services\Media\LookClipRegenerator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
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

it('remakes one clip of a look: only clips an active pet shows, one paid submit, audited (David 2026-12-24)', function () {
    app()->setLocale('sl');
    Queue::fake();
    config(['services.fal_ai.key' => 'test-key', 'media.state_video_profile' => 'kling_v3_pro', 'media.budget.daily_usd' => 50.0, 'media.budget.monthly_usd' => 500.0]);
    Cache::forget(FalGateway::BALANCE_FLAG_KEY);

    $look = slLook(3);
    slFile($look, 'image', null);
    $hungry = slFile($look, 'video', 'hungry');
    $hungry->update(['quality' => 'shadow_failed', 'quality_reason' => 'a human hand places the bowl']);
    $unused = slFile($look, 'video', 'sick');
    $pet = Pet::factory()->create(['user_id' => slChild()->id, 'breed_type' => 'mutt', 'pet_look_id' => $look->id, 'is_active' => true]);
    $shown = PetMedia::create(['pet_id' => $pet->id, 'kind' => 'video', 'state' => 'hungry', 'life_stage' => 'puppy', 'status' => 'ready',
        'generation' => 1, 'storage_path' => $hungry->storage_path, 'mime' => 'video/mp4', 'look_media_id' => $hungry->id]);

    $service = app(LookClipRegenerator::class);
    expect($service->clipsOf($look)->pluck('id')->all())->toBe([$hungry->id])
        ->and($service->regenerate($look, $unused->id, $this->admin))->toBe(LookClipRegenerator::NOT_AVAILABLE);

    Livewire::test(ViewPetLook::class, ['record' => $look->getRouteKey()])
        ->callAction('regenerateClip', ['clip' => $hungry->id])
        ->assertHasNoActionErrors()
        ->assertNotified('Posnetek je v vrsti — nov bo čez nekaj minut');

    Queue::assertPushed(SubmitPetStateVideo::class, 1);
    Queue::assertPushed(SubmitPetStateVideo::class, fn ($job) => $job->petMediaId === $hungry->id);
    expect($hungry->fresh())->status->toBe('pending')->generation->toBe(2)
        // The pet keeps showing the old clip meanwhile.
        ->and($shown->fresh())->status->toBe('ready')->storage_path->toBe("looks/{$look->id}/video-hungry-puppy.bin")
        ->and(AppSettingChange::where('key', LookClipRegenerator::AUDIT_KEY)->sole())->user_id->toBe($this->admin->id)
        // A second click does nothing.
        ->and($service->regenerate($look, $hungry->id, $this->admin))->toBe(LookClipRegenerator::NOT_AVAILABLE);
});

it('one look clip is refused without budget or AI, the clip stays as it is', function () {
    Queue::fake();
    config(['services.fal_ai.key' => 'test-key', 'media.state_video_profile' => 'kling_v3_pro', 'media.budget.daily_usd' => 0.1, 'media.budget.monthly_usd' => 500.0]);
    Cache::forget(FalGateway::BALANCE_FLAG_KEY);
    $look = slLook(4);
    $clip = slFile($look, 'video', 'hungry');
    $pet = Pet::factory()->create(['user_id' => slChild()->id, 'breed_type' => 'mutt', 'pet_look_id' => $look->id, 'is_active' => true]);
    PetMedia::create(['pet_id' => $pet->id, 'kind' => 'video', 'state' => 'hungry', 'life_stage' => 'puppy', 'status' => 'ready', 'generation' => 1, 'storage_path' => $clip->storage_path, 'look_media_id' => $clip->id]);

    expect(app(LookClipRegenerator::class)->regenerate($look, $clip->id, $this->admin))->toBe(LookClipRegenerator::BUDGET);
    config(['services.fal_ai.key' => null]);
    expect(app(LookClipRegenerator::class)->regenerate($look, $clip->id, $this->admin))->toBe(LookClipRegenerator::AI_OFF)
        ->and($clip->fresh())->status->toBe('ready')->generation->toBe(1);
    Queue::assertNothingPushed();
});
