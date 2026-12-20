<?php

use App\Enums\RealPetMode;
use App\Jobs\SendRealPetPush;
use App\Models\DevicePushToken;
use App\Models\Family;
use App\Models\RealPet;
use App\Models\RealPetReminder;
use App\Models\RealPetTask;
use App\Models\RealPetTaskCheck;
use App\Models\User;
use App\Services\AppSettingsService;
use App\Services\FamilyService;
use App\Services\Push\ExpoPushClient;
use App\Services\Push\PushCopy;
use App\Services\RealPet\RealPetAccess;
use App\Services\RealPet\RealPetPushService;
use App\Services\RealPet\RealPetService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

use function Pest\Laravel\patchJson;

/*
|--------------------------------------------------------------------------
| M6-P04 »Moj pravi ljubljenček« push reminders (PHASE2_SPEC §6 P9).
|--------------------------------------------------------------------------
| Family zone Europe/Ljubljana (UTC+1 in December). Parents only, once per pet + kind + family day.
*/

beforeEach(function () {
    config(['push.enabled' => true]);
    rppAt('2026-12-14 09:00:00'); // 10:00 local
});

function rppAt(string $utc): void
{
    Carbon::setTestNow(Carbon::parse($utc, 'UTC'));
}

/** @return array{0: User, 1: User, 2: Family, 3: RealPet} */
function rppFamily(bool $enabled = true): array
{
    $parent = User::factory()->parent()->create(['timezone' => 'Europe/Ljubljana']);
    $family = app(FamilyService::class)->ensureFamilyFor($parent);
    $child = User::factory()->pinOnlyChild()->create(['parent_id' => $parent->id]);
    app(FamilyService::class)->ensureFamilyFor($child);
    app(AppSettingsService::class)->updateRealPet(User::factory()->parent()->create(), $enabled ? RealPetMode::TestFamilies : RealPetMode::Off, [$parent->id]);
    Cache::flush();
    $pet = app(RealPetService::class)->create($family->fresh(), ['species' => 'dog', 'name' => 'Max']);

    return [$parent, $child, $family->fresh(), $pet->fresh()];
}

function rppDevice(User $user, string $locale = 'sl'): DevicePushToken
{
    return DevicePushToken::create([
        'user_id' => $user->id,
        'expo_push_token' => 'ExponentPushToken['.Str::random(22).']',
        'platform' => 'ios',
        'app_version' => '1.0.0',
        'locale' => $locale,
        'last_seen_at' => now(),
    ]);
}

function rppReminder(RealPet $pet, string $due, string $kind = 'vaccination'): RealPetReminder
{
    return RealPetReminder::create(['real_pet_id' => $pet->id, 'kind' => $kind, 'next_due_on' => $due]);
}

/** Tick every task of the pet on these family days. */
function rppComplete(RealPet $pet, array $days): void
{
    foreach (RealPetTask::where('real_pet_id', $pet->id)->get() as $task) {
        foreach ($days as $day) {
            RealPetTaskCheck::create(['task_id' => $task->id, 'local_date' => $day, 'checked_at' => now()]);
        }
    }
}

function rppTick(): array
{
    return app(RealPetPushService::class)->processDue();
}

/** Fake Expo; the messages sent land in $GLOBALS['rppSent']. */
function rppFakeExpo(): void
{
    Http::fake([
        'https://exp.host/--/api/v2/push/send' => function ($request) {
            foreach ($request->data() as $message) {
                $GLOBALS['rppSent'][] = $message;
            }

            return Http::response(['data' => array_map(fn () => ['status' => 'ok', 'id' => 'ticket-'.Str::random(8)], $request->data())]);
        },
    ]);
    $GLOBALS['rppSent'] = [];
}

describe('health reminder push', function () {
    it('pushes the parents once on the due day (title = the real pet, data {type, real_pet_id}), never a child', function () {
        [$parent, $child, , $pet] = rppFamily();
        rppDevice($parent);
        rppDevice($child);
        rppReminder($pet, '2026-12-14');
        rppFakeExpo();

        expect(rppTick())->toMatchArray(['health' => 1]);
        expect(rppTick())->toMatchArray(['health' => 0]); // once per day

        $sent = $GLOBALS['rppSent'];
        expect($sent)->toHaveCount(1)
            ->and($sent[0]['title'])->toBe('Max')
            ->and($sent[0]['body'])->toBe(PushCopy::realPet('health', 'sl', 1, 'vaccination'))
            ->and($sent[0]['body'])->toContain('cepljenje')
            ->and($sent[0]['data'])->toBe(['type' => 'real_pet_reminder', 'real_pet_id' => $pet->id]);
        expect($pet->fresh()->health_push_on->toDateString())->toBe('2026-12-14');
    });

    it('several reminders due today → one message with the count; the parent\'s own title is never sent', function () {
        [$parent, , , $pet] = rppFamily();
        rppDevice($parent, 'en');
        RealPetReminder::create(['real_pet_id' => $pet->id, 'kind' => 'other', 'title' => 'Secret note', 'next_due_on' => '2026-12-14']);
        rppReminder($pet, '2026-12-14', 'parasites');
        rppFakeExpo();

        rppTick();

        expect($GLOBALS['rppSent'])->toHaveCount(1)
            ->and($GLOBALS['rppSent'][0]['body'])->toBe(PushCopy::realPet('health', 'en', 2))
            ->and($GLOBALS['rppSent'][0]['body'])->not->toContain('Secret');
    });

    it('waits for 08:00 family time, stops at 20:00, ignores reminders not due today', function () {
        [$parent, , , $pet] = rppFamily();
        rppDevice($parent);
        Queue::fake([SendRealPetPush::class]);
        rppReminder($pet, '2026-12-13'); // overdue: pushed on its own day only
        rppReminder($pet, '2026-12-15'); // tomorrow

        rppAt('2026-12-14 06:30:00'); // 07:30 local
        expect(rppTick()['health'])->toBe(0);
        rppAt('2026-12-14 12:00:00');
        expect(rppTick()['health'])->toBe(0);

        rppReminder($pet, '2026-12-14');
        rppAt('2026-12-14 19:30:00'); // 20:30 local
        expect(rppTick()['health'])->toBe(0);
        rppAt('2026-12-14 07:00:00'); // 08:00 local
        expect(rppTick()['health'])->toBe(1);
        Queue::assertPushed(SendRealPetPush::class, fn (SendRealPetPush $j) => $j->kind === 'health' && $j->localDate === '2026-12-14');
    });

    it('nothing when the switch is off, the parent switched reminders off, or push is off', function () {
        Queue::fake([SendRealPetPush::class]);
        [, , , $off] = rppFamily(enabled: false);
        rppReminder($off, '2026-12-14');
        expect(rppTick()['health'])->toBe(0);

        [$parent, , , $pet] = rppFamily();
        rppReminder($pet, '2026-12-14');
        actingAsRole($parent);
        patchJson("/api/parent/real-pets/{$pet->id}", ['reminders_enabled' => false])->assertOk()->assertJsonPath('pet.reminders_enabled', false);
        expect(rppTick()['health'])->toBe(0);

        $pet->forceFill(['reminders_enabled' => true])->save();
        config(['push.enabled' => false]);
        expect(rppTick()['health'])->toBe(0);
        Queue::assertNothingPushed();
    });

    it('the job sends nothing when the reminder was done meanwhile or its day passed', function () {
        [$parent, , , $pet] = rppFamily();
        rppDevice($parent);
        $reminder = rppReminder($pet, '2026-12-14');
        rppFakeExpo();

        $reminder->forceFill(['next_due_on' => '2027-01-14'])->save();
        (new SendRealPetPush($pet->id, 'health', '2026-12-14'))->handle(app(ExpoPushClient::class), app(RealPetPushService::class), app(AppSettingsService::class), app(RealPetAccess::class));
        $reminder->forceFill(['next_due_on' => '2026-12-14'])->save();
        (new SendRealPetPush($pet->id, 'health', '2026-12-13'))->handle(app(ExpoPushClient::class), app(RealPetPushService::class), app(AppSettingsService::class), app(RealPetAccess::class));

        expect($GLOBALS['rppSent'])->toBe([]);
    });
});

describe('streak push', function () {
    it('19:00–21:00, a streak of ≥ 2 days and open tasks today → one gentle push to the parents', function () {
        [$parent, $child, , $pet] = rppFamily();
        rppDevice($parent);
        rppDevice($child);
        rppComplete($pet, ['2026-12-12', '2026-12-13']);
        rppFakeExpo();

        rppAt('2026-12-14 17:30:00'); // 18:30 local
        expect(rppTick()['streak'])->toBe(0);
        rppAt('2026-12-14 18:15:00'); // 19:15 local
        expect(rppTick()['streak'])->toBe(1);
        rppAt('2026-12-14 18:45:00');
        expect(rppTick()['streak'])->toBe(0);

        expect($GLOBALS['rppSent'])->toHaveCount(1)
            ->and($GLOBALS['rppSent'][0]['body'])->toBe(PushCopy::realPet('streak', 'sl', 2))
            ->and($GLOBALS['rppSent'][0]['body'])->toContain('2 dni');
    });

    it('no push for a 1-day streak, for a finished day, or after 21:00', function () {
        Queue::fake([SendRealPetPush::class]);
        [, , , $short] = rppFamily();
        rppComplete($short, ['2026-12-13']);
        [, , , $done] = rppFamily();
        rppComplete($done, ['2026-12-12', '2026-12-13', '2026-12-14']);

        rppAt('2026-12-14 18:15:00');
        expect(rppTick()['streak'])->toBe(0);

        [, , , $late] = rppFamily();
        rppComplete($late, ['2026-12-12', '2026-12-13']);
        rppAt('2026-12-14 20:05:00'); // 21:05 local
        expect(rppTick()['streak'])->toBe(0);
        Queue::assertNothingPushed();
    });
});
