<?php

use App\Enums\PushType;
use App\Jobs\SendPushNotification;
use App\Models\DevicePushToken;
use App\Models\Pet;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\Push\ExpoPushClient;
use App\Services\Push\PushDeviceService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

use function Pest\Laravel\postJson;

/*
|--------------------------------------------------------------------------
| iOS app transfer: one phone, one registration (David 2026-12-22)
|--------------------------------------------------------------------------
| 4.2.1 is the first iOS build of the new Apple team: the updated phone gets
| a new Expo token while the old one still delivers, so every push came twice
| (»dvojne notifikacije isti čas slo in en«). The new registration turns the
| old one off; a second living device stays.
*/

const PT_OLD = 'ExponentPushToken[beforeTransferPhone01]';
const PT_NEW = 'ExponentPushToken[afterTransferPhone001]';

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-21 10:00:00', 'UTC'));
    config(['push.enabled' => true]);
    Queue::fake([SendPushNotification::class]);
});

afterEach(function () {
    Carbon::setTestNow();
});

/** One app start; a second passes before each. */
function ptRegister(User $user, string $expo, string $version, string $locale = 'sl', string $platform = 'ios'): void
{
    Carbon::setTestNow(now()->addSecond());
    app('auth')->forgetGuards();
    $token = $user->createToken('phone', [$user->isChild() ? 'child' : 'parent'])->plainTextToken;
    test()->withHeaders(['Authorization' => 'Bearer '.$token]);
    postJson('/api/devices', ['expo_push_token' => $expo, 'platform' => $platform, 'app_version' => $version, 'locale' => $locale])->assertOk();
}

/** @return array{parent: User, child: User} */
function ptFamily(): array
{
    $parent = User::factory()->parent()->create(['timezone' => 'Europe/Ljubljana']);
    withoutQuietHours($parent);

    return ['parent' => $parent, 'child' => User::factory()->child()->create(['parent_id' => $parent->id])];
}

function ptEnabled(string $expo): int
{
    return DevicePushToken::enabled()->where('expo_push_token', $expo)->count();
}

it('sends one push, in the new language, after the phone moved to the new team\'s build', function () {
    ['child' => $child] = ptFamily();
    $pet = disableHygieneEvents(Pet::factory()->create(['user_id' => $child->id, 'hunger_level' => 5]));
    ptRegister($child, PT_OLD, '4.2.0 (e5aca74)', 'sl');
    ptRegister($child, PT_NEW, '4.2.1 (05d9d89)', 'en');

    $sent = new ArrayObject;
    Http::preventStrayRequests();
    Http::fake(['https://exp.host/--/api/v2/push/send' => function (Request $request) use ($sent) {
        foreach ($request->data() as $message) {
            $sent->append($message['to']);
        }

        return Http::response(['data' => array_fill(0, count($request->data()), ['status' => 'ok', 'id' => 'ticket-1'])]);
    }]);
    $row = app(NotificationService::class)->escalation($pet->fresh(), PushType::SoftWarning, 'hunger');
    app(NotificationService::class)->deliver($row->id, app(ExpoPushClient::class));

    expect($sent->getArrayCopy())->toBe([PT_NEW])
        ->and(DevicePushToken::where('expo_push_token', PT_OLD)->value('disabled_reason'))->toBe(PushDeviceService::REASON_REPLACED);
});

it('turns the whole old install off, also its other profiles', function () {
    ['parent' => $parent, 'child' => $child] = ptFamily();
    ptRegister($parent, PT_OLD, '4.2.0');
    ptRegister($child, PT_OLD, '4.2.0');
    ptRegister($child, PT_NEW, '4.2.1');

    expect(ptEnabled(PT_OLD))->toBe(0)->and(ptEnabled(PT_NEW))->toBe(1);
});

it('repairs a phone whose new token was already registered', function () {
    ['child' => $child] = ptFamily();
    ptRegister($child, PT_OLD, '4.2.0');
    ptRegister($child, PT_NEW, '4.2.1');
    DevicePushToken::where('expo_push_token', PT_OLD)->update(['disabled_at' => null, 'disabled_reason' => null]);

    ptRegister($child, PT_NEW, '4.2.1');

    expect(ptEnabled(PT_OLD))->toBe(0);
});

it('keeps a second device on the old version once it is opened again', function () {
    ['child' => $child] = ptFamily();
    ptRegister($child, PT_OLD, '4.2.0');
    ptRegister($child, PT_NEW, '4.2.1');
    ptRegister($child, PT_OLD, '4.2.0'); // the iPad is opened
    ptRegister($child, PT_NEW, '4.2.1');

    expect(ptEnabled(PT_OLD))->toBe(1)->and(ptEnabled(PT_NEW))->toBe(1);
});

it('leaves Android, new-build devices and other accounts alone', function () {
    ['child' => $child] = ptFamily();
    ['child' => $stranger] = ptFamily();
    $android = 'ExponentPushToken[androidPhoneTransfer]';
    $ipad = 'ExponentPushToken[newBuildTabletTransf]';
    $other = 'ExponentPushToken[otherFamilysPhone001]';
    ptRegister($child, $android, '4.2.0', 'sl', 'android');
    ptRegister($child, $ipad, '4.10.0');
    ptRegister($stranger, $other, '4.2.0');
    ptRegister($child, PT_NEW, '4.2.1');

    expect([ptEnabled($android), ptEnabled($ipad), ptEnabled($other), ptEnabled(PT_NEW)])->toBe([1, 1, 1, 1]);
});

it('does nothing while the phone is still on the old team\'s version', function () {
    ['child' => $child] = ptFamily();
    ptRegister($child, PT_OLD, '4.1.9');
    ptRegister($child, PT_NEW, '4.2.0');

    expect(ptEnabled(PT_OLD))->toBe(1);
});
