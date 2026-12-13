<?php

use App\Enums\RealPetMode;
use App\Models\Family;
use App\Models\Pet;
use App\Models\RealPet;
use App\Models\RealPetEntry;
use App\Models\RealPetTask;
use App\Models\RealPetTaskCheck;
use App\Models\User;
use App\Services\AppSettingsService;
use App\Services\FamilyService;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;

/*
|--------------------------------------------------------------------------
| M6-P02 »Moj pravi ljubljenček« (PHASE2_SPEC §6): the family's real pet.
|--------------------------------------------------------------------------
| Family zone Europe/Ljubljana (UTC+1 in December). Default "now": 2026-12-14 10:00 local.
*/

beforeEach(function () {
    $this->withoutMiddleware([ThrottleRequests::class]);
    rpAt('2026-12-14 09:00:00');
});

function rpAt(string $utc): void
{
    Carbon::setTestNow(Carbon::parse($utc, 'UTC'));
}

/** @return array{0: User, 1: User, 2: Family} */
function rpFamily(bool $enabled = true): array
{
    $parent = User::factory()->parent()->create(['timezone' => 'Europe/Ljubljana', 'name' => 'Mama Ana']);
    $family = app(FamilyService::class)->ensureFamilyFor($parent);
    $child = User::factory()->pinOnlyChild()->create(['parent_id' => $parent->id, 'name' => 'Maja']);
    app(FamilyService::class)->ensureFamilyFor($child);
    if ($enabled) {
        rpSwitch(RealPetMode::TestFamilies, [$parent->id]);
    }

    return [$parent, $child, $family];
}

/** @param list<int> $parents */
function rpSwitch(RealPetMode $mode, array $parents = []): void
{
    app(AppSettingsService::class)->updateRealPet(User::factory()->parent()->create(), $mode, $parents);
    Cache::flush();
}

function rpAs(User $user): void
{
    app('auth')->forgetGuards();
    actingAsRole($user);
}

/** @return array<string, mixed> the created pet (detail payload) */
function rpCreate(User $parent, array $body = []): array
{
    rpAs($parent);

    return postJson('/api/parent/real-pets', $body + ['species' => 'dog', 'name' => 'Max'])->assertCreated()->json('pet');
}

describe('switch', function () {
    it('is off by default: the list says enabled false, writes are refused, /api/user says real_pet false', function () {
        [$parent, $child] = rpFamily(enabled: false);
        rpAs($parent);

        getJson('/api/parent/real-pets')->assertOk()->assertJson(['enabled' => false, 'pets' => []]);
        postJson('/api/parent/real-pets', ['species' => 'dog', 'name' => 'Max'])
            ->assertForbidden()->assertJson(['reason' => 'real_pet_unavailable']);
        getJson('/api/user')->assertOk()->assertJson(['real_pet' => false]);

        rpAs($child);
        getJson('/api/child/real-pets')->assertOk()->assertJson(['enabled' => false, 'pets' => []]);
        expect(RealPet::count())->toBe(0);
    });

    it('is on only for test families (parent and child see it), and for everyone when set', function () {
        [$parent, $child] = rpFamily();
        [$other] = rpFamily(enabled: false);
        rpSwitch(RealPetMode::TestFamilies, [$parent->id]);

        rpAs($parent);
        getJson('/api/user')->assertJson(['real_pet' => true]);
        getJson('/api/parent/real-pets')->assertJson(['enabled' => true, 'access' => 'preview']);
        rpAs($child);
        getJson('/api/user')->assertJson(['real_pet' => true]);
        rpAs($other);
        getJson('/api/user')->assertJson(['real_pet' => false]);

        rpSwitch(RealPetMode::Everyone);
        rpAs($other);
        getJson('/api/user')->assertJson(['real_pet' => true]);
    });

    it('refuses test families that are not parents', function () {
        [, $child] = rpFamily(enabled: false);
        expect(fn () => app(AppSettingsService::class)->updateRealPet(User::factory()->parent()->create(), RealPetMode::TestFamilies, [$child->id]))
            ->toThrow(InvalidArgumentException::class);
    });
});

describe('profile', function () {
    it('creates a dog with the preset daily tasks and today as arrival', function () {
        [$parent] = rpFamily();
        $pet = rpCreate($parent, ['breed_slug' => 'labrador-retriever', 'sex' => 'male', 'birth_date' => '2026-09-01']);

        expect($pet['name'])->toBe('Max')
            ->and($pet['arrived_on'])->toBe('2026-12-14')
            ->and($pet['breed_slug'])->toBe('labrador-retriever')
            ->and(array_column($pet['tasks'], 'kind'))->toBe(['walk_morning', 'feed_morning', 'water', 'walk_evening', 'feed_evening'])
            ->and($pet['streak_days'])->toBe(0)
            ->and($pet['today'])->toBe('2026-12-14');
    });

    it('gives a cat the cat tasks', function () {
        [$parent] = rpFamily();
        $pet = rpCreate($parent, ['species' => 'cat', 'name' => 'Mici']);

        expect(array_column($pet['tasks'], 'kind'))->toBe(['feed_morning', 'water', 'litter', 'play', 'feed_evening']);
    });

    it('validates input and dates', function () {
        [$parent] = rpFamily();
        rpAs($parent);

        postJson('/api/parent/real-pets', ['species' => 'hamster', 'name' => ''])->assertUnprocessable()->assertJsonValidationErrors(['species', 'name']);
        postJson('/api/parent/real-pets', ['species' => 'dog', 'name' => 'Max', 'birth_date' => '2026-12-15'])
            ->assertUnprocessable()->assertJson(['reason' => 'invalid_date']);
        postJson('/api/parent/real-pets', ['species' => 'dog', 'name' => 'Max', 'breed_slug' => 'Not A Slug'])->assertUnprocessable();
    });

    it('links the virtual pet only from the same family', function () {
        [$parent, $child] = rpFamily();
        [$otherParent, $otherChild] = rpFamily(enabled: false);
        $own = Pet::factory()->create(['user_id' => $child->id]);
        $foreign = Pet::factory()->create(['user_id' => $otherChild->id]);

        expect(rpCreate($parent, ['from_pet_id' => $own->id])['from_pet_id'])->toBe($own->id);
        postJson('/api/parent/real-pets', ['species' => 'dog', 'name' => 'X', 'from_pet_id' => $foreign->id])
            ->assertUnprocessable()->assertJson(['reason' => 'pet_not_found']);
    });

    it('allows up to 5 pets per family', function () {
        [$parent] = rpFamily();
        foreach (range(1, 5) as $i) {
            rpCreate($parent, ['name' => "Pes {$i}"]);
        }
        postJson('/api/parent/real-pets', ['species' => 'dog', 'name' => 'Šesti'])->assertUnprocessable()->assertJson(['reason' => 'too_many_pets']);
    });

    it('updates and deletes the pet with everything logged', function () {
        [$parent] = rpFamily();
        $pet = rpCreate($parent);

        patchJson("/api/parent/real-pets/{$pet['id']}", ['name' => 'Maks', 'breed_name' => 'mešanček', 'sex' => null])
            ->assertOk()->assertJsonPath('pet.name', 'Maks')->assertJsonPath('pet.breed_name', 'mešanček');
        postJson("/api/parent/real-pets/{$pet['id']}/entries", ['type' => 'walk', 'minutes' => 30])->assertCreated();
        postJson("/api/parent/real-pets/{$pet['id']}/tasks/{$pet['tasks'][0]['id']}/check")->assertOk();

        deleteJson("/api/parent/real-pets/{$pet['id']}")->assertOk();
        expect(RealPet::count())->toBe(0)->and(RealPetTask::count())->toBe(0)
            ->and(RealPetTaskCheck::count())->toBe(0)->and(RealPetEntry::count())->toBe(0);
    });

    it('hides another family\'s pet (404) and keeps children out of parent endpoints', function () {
        [$parent, $child] = rpFamily();
        [$other] = rpFamily();
        rpSwitch(RealPetMode::Everyone);
        $pet = rpCreate($parent);

        rpAs($other);
        getJson("/api/parent/real-pets/{$pet['id']}")->assertNotFound()->assertJson(['reason' => 'not_found']);
        deleteJson("/api/parent/real-pets/{$pet['id']}")->assertNotFound();
        getJson('/api/parent/real-pets/abc')->assertNotFound();

        rpAs($child);
        postJson('/api/parent/real-pets', ['species' => 'dog', 'name' => 'X'])->assertForbidden();
        expect(RealPet::count())->toBe(1);
    });
});

describe('daily tasks', function () {
    it('lets the child tick a task once per family day; the parent sees who did it', function () {
        [$parent, $child] = rpFamily();
        $pet = rpCreate($parent);
        $task = $pet['tasks'][0]['id'];

        rpAs($child);
        $view = getJson('/api/child/real-pets')->assertOk()->json('pets.0');
        expect($view['tasks'][0])->toMatchArray(['done' => false, 'done_by_me' => false])
            ->and($view)->not->toHaveKey('reminders');

        postJson("/api/child/real-pets/{$pet['id']}/tasks/{$task}/check")->assertOk()
            ->assertJsonPath('pets.0.tasks.0.done', true)->assertJsonPath('pets.0.tasks.0.done_by_me', true);
        postJson("/api/child/real-pets/{$pet['id']}/tasks/{$task}/check")->assertOk(); // idempotent
        expect(RealPetTaskCheck::count())->toBe(1);

        rpAs($parent);
        getJson("/api/parent/real-pets/{$pet['id']}")->assertJsonPath('pet.tasks.0.done_by', ['id' => $child->id, 'name' => 'Maja', 'role' => 'child']);
    });

    it('counts a tick at 23:30 local for that family day and resets after midnight', function () {
        [$parent, $child] = rpFamily();
        $pet = rpCreate($parent);
        $task = $pet['tasks'][0]['id'];

        rpAt('2026-12-14 22:30:00'); // 23:30 Ljubljana
        rpAs($child);
        postJson("/api/child/real-pets/{$pet['id']}/tasks/{$task}/check")->assertOk();
        expect(RealPetTaskCheck::first()->local_date->toDateString())->toBe('2026-12-14');

        rpAt('2026-12-14 23:30:00'); // 00:30 next day
        getJson('/api/child/real-pets')->assertJsonPath('pets.0.today', '2026-12-15')->assertJsonPath('pets.0.tasks.0.done', false);
    });

    it('lets a child take back only its own tick; a parent may take back any', function () {
        [$parent, $child] = rpFamily();
        $pet = rpCreate($parent);
        $task = $pet['tasks'][0]['id'];

        postJson("/api/parent/real-pets/{$pet['id']}/tasks/{$task}/check")->assertOk();
        rpAs($child);
        deleteJson("/api/child/real-pets/{$pet['id']}/tasks/{$task}/check")->assertForbidden()->assertJson(['reason' => 'not_your_check']);
        rpAs($parent);
        deleteJson("/api/parent/real-pets/{$pet['id']}/tasks/{$task}/check")->assertOk()->assertJsonPath('pet.tasks.0.done', false);
    });

    it('counts the streak of complete days; today joins once complete', function () {
        [$parent, $child] = rpFamily();
        $pet = rpCreate($parent, ['arrived_on' => '2026-12-01']);
        // Keep one task so a day is complete with one tick.
        foreach (array_slice($pet['tasks'], 1) as $t) {
            deleteJson("/api/parent/real-pets/{$pet['id']}/tasks/{$t['id']}")->assertOk();
        }
        $task = $pet['tasks'][0]['id'];
        foreach (['2026-12-10', '2026-12-12', '2026-12-13'] as $day) {
            RealPetTaskCheck::create(['task_id' => $task, 'local_date' => $day, 'user_id' => $child->id, 'checked_at' => now()]);
        }

        getJson("/api/parent/real-pets/{$pet['id']}")->assertJsonPath('pet.streak_days', 2);
        rpAs($child);
        postJson("/api/child/real-pets/{$pet['id']}/tasks/{$task}/check")->assertJsonPath('pets.0.streak_days', 3);
    });

    it('adds, renames and removes tasks; custom ones need a title; at most 12', function () {
        [$parent] = rpFamily();
        $pet = rpCreate($parent);

        postJson("/api/parent/real-pets/{$pet['id']}/tasks", ['kind' => 'custom'])->assertUnprocessable()->assertJson(['reason' => 'title_required']);
        $after = postJson("/api/parent/real-pets/{$pet['id']}/tasks", ['kind' => 'custom', 'title' => 'Krtačenje zob'])->assertCreated()->json('pet.tasks');
        $new = end($after);
        expect($new['title'])->toBe('Krtačenje zob');
        patchJson("/api/parent/real-pets/{$pet['id']}/tasks/{$new['id']}", ['title' => 'Zobki'])->assertOk();
        patchJson("/api/parent/real-pets/{$pet['id']}/tasks/{$new['id']}", ['title' => null])->assertUnprocessable()->assertJson(['reason' => 'title_required']);
        patchJson("/api/parent/real-pets/{$pet['id']}/tasks/{$pet['tasks'][0]['id']}", ['title' => null])->assertOk();

        foreach (range(7, 12) as $i) {
            postJson("/api/parent/real-pets/{$pet['id']}/tasks", ['kind' => 'brush'])->assertCreated();
        }
        postJson("/api/parent/real-pets/{$pet['id']}/tasks", ['kind' => 'brush'])->assertUnprocessable()->assertJson(['reason' => 'too_many_tasks']);
    });
});

describe('health reminders', function () {
    it('moves a repeating reminder by repeat_days from the done date and logs it', function () {
        [$parent] = rpFamily();
        $pet = rpCreate($parent);

        $r = postJson("/api/parent/real-pets/{$pet['id']}/reminders", ['kind' => 'vaccination', 'next_due_on' => '2026-12-10', 'repeat_days' => 365])
            ->assertCreated()->json('pet.reminders.0');
        expect($r['status'])->toBe('overdue');

        $after = postJson("/api/parent/real-pets/{$pet['id']}/reminders/{$r['id']}/done", ['on_date' => '2026-12-12', 'note' => 'Ambulanta'])->assertOk()->json('pet');
        expect($after['reminders'][0]['next_due_on'])->toBe('2027-12-12')
            ->and($after['reminders'][0]['status'])->toBe('later')
            ->and($after['health_log'][0])->toMatchArray(['kind' => 'vaccination', 'on_date' => '2026-12-12', 'note' => 'Ambulanta']);
    });

    it('clears a one-off reminder when done and reports statuses', function () {
        [$parent] = rpFamily();
        $pet = rpCreate($parent);
        $base = "/api/parent/real-pets/{$pet['id']}/reminders";

        postJson($base, ['kind' => 'other'])->assertUnprocessable()->assertJson(['reason' => 'title_required']);
        postJson($base, ['kind' => 'parasites', 'next_due_on' => '2026-12-14'])->assertCreated();
        postJson($base, ['kind' => 'vet_check', 'next_due_on' => '2026-12-20'])->assertCreated();
        $list = postJson($base, ['kind' => 'medication', 'next_due_on' => '2026-12-16', 'title' => 'Tableta'])->assertCreated()->json('pet.reminders');
        expect(array_column($list, 'status'))->toBe(['due_today', 'due_soon', 'due_soon']);

        $once = $list[0]['id'];
        $after = postJson("{$base}/{$once}/done")->assertOk()->json('pet.reminders');
        $done = collect($after)->firstWhere('id', $once);
        expect($done['next_due_on'])->toBeNull()->and($done['status'])->toBe('none');

        patchJson("{$base}/{$once}", ['next_due_on' => '2027-03-01', 'repeat_days' => 90])->assertOk();
        deleteJson("{$base}/{$once}")->assertOk();
        getJson('/api/parent/real-pets')->assertJsonPath('pets.0.reminders_due', 0);
    });
});

describe('log', function () {
    it('logs weights and walks with week totals; refuses future dates', function () {
        [$parent] = rpFamily();
        $pet = rpCreate($parent, ['arrived_on' => '2026-11-01']);
        $base = "/api/parent/real-pets/{$pet['id']}/entries";

        // Monday 2026-12-14 → this week from 12-14, last week 12-07 … 12-13.
        postJson($base, ['type' => 'walk', 'minutes' => 40])->assertCreated();
        postJson($base, ['type' => 'walk', 'minutes' => 20, 'on_date' => '2026-12-13'])->assertCreated();
        postJson($base, ['type' => 'walk', 'minutes' => 25, 'on_date' => '2026-12-07'])->assertCreated();
        postJson($base, ['type' => 'walk', 'minutes' => 99, 'on_date' => '2026-12-06'])->assertCreated();
        $pet2 = postJson($base, ['type' => 'weight', 'weight_grams' => 12500, 'on_date' => '2026-12-01'])->assertCreated()->json('pet');

        expect($pet2['walks']['this_week_minutes'])->toBe(40)
            ->and($pet2['walks']['last_week_minutes'])->toBe(45)
            ->and($pet2['weights'][0]['weight_grams'])->toBe(12500);

        postJson($base, ['type' => 'walk', 'minutes' => 10, 'on_date' => '2026-12-15'])->assertUnprocessable()->assertJson(['reason' => 'invalid_date']);
        postJson($base, ['type' => 'weight'])->assertUnprocessable()->assertJsonValidationErrors(['weight_grams']);
        postJson($base, ['type' => 'walk', 'minutes' => 601])->assertUnprocessable();

        $id = $pet2['weights'][0]['id'];
        deleteJson("{$base}/{$id}")->assertOk()->assertJsonPath('pet.weights', []);
        deleteJson("{$base}/999999")->assertNotFound();
    });
});

describe('privacy', function () {
    it('exports the real pets with tasks, ticks, reminders and log', function () {
        [$parent] = rpFamily();
        $pet = rpCreate($parent);
        postJson("/api/parent/real-pets/{$pet['id']}/tasks/{$pet['tasks'][0]['id']}/check")->assertOk();
        postJson("/api/parent/real-pets/{$pet['id']}/entries", ['type' => 'weight', 'weight_grams' => 9000])->assertCreated();

        $export = getJson('/api/parent/account/export')->assertOk()->json();
        expect($export['real_pets'])->toHaveCount(1)
            ->and($export['real_pets'][0]['name'])->toBe('Max')
            ->and($export['real_pets'][0]['tasks'][0]['done_on'])->toHaveCount(1)
            ->and($export['real_pets'][0]['entries'][0]['weight_grams'])->toBe(9000);
    });

    it('deletes the real pets with the family', function () {
        [$parent] = rpFamily();
        $pet = rpCreate($parent);
        postJson("/api/parent/real-pets/{$pet['id']}/entries", ['type' => 'walk', 'minutes' => 30])->assertCreated();

        postJson('/api/parent/account/delete', ['password' => 'password', 'confirm' => true])->assertOk();
        expect(RealPet::count())->toBe(0)->and(RealPetEntry::count())->toBe(0)->and(RealPetTask::count())->toBe(0);
    });
});
