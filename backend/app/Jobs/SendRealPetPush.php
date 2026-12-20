<?php

namespace App\Jobs;

use App\Enums\FamilyRole;
use App\Models\DevicePushToken;
use App\Models\FamilyMember;
use App\Models\RealPet;
use App\Services\AppSettingsService;
use App\Services\Push\ExpoPushClient;
use App\Services\Push\ExpoPushException;
use App\Services\Push\PushCopy;
use App\Services\RealPet\RealPetAccess;
use App\Services\RealPet\RealPetPushService;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * M6-P04: one »Moj pravi ljubljenček« push to the PARENTS of the real pet's family (never a
 * child). No `push_notifications` row (that table is bound to game pets); the family day is
 * claimed on `real_pets` (RealPetPushService) before this job is queued. Expo is called directly
 * in chunks of 100; receipts are not checked (as SendGiftRedeemedPush).
 *
 * Re-checks before sending: the pet still exists, the switch, access and `reminders_enabled`
 * still allow it, and the reason still holds (a reminder still due today / today's tasks still
 * open) — else nothing is sent. Title = the real pet's name (a label, as every pet push); the
 * body never names a child. data = {type: `real_pet_reminder`, real_pet_id} only.
 */
class SendRealPetPush implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public const KIND_HEALTH = 'health';

    public const KIND_STREAK = 'streak';

    public const DATA_TYPE = 'real_pet_reminder';

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(
        public readonly int $realPetId,
        public readonly string $kind,
        public readonly string $localDate,
    ) {
        $this->onQueue('default');
    }

    public function handle(ExpoPushClient $client, RealPetPushService $pushes, AppSettingsService $settings, RealPetAccess $access): void
    {
        if (! config('push.enabled')) {
            return;
        }
        $pet = RealPet::with('family')->find($this->realPetId);
        $family = $pet?->family;
        if ($pet === null || $family === null || ! $pet->reminders_enabled
            || ! $settings->realPetEnabledForFamily($family) || ! $access->canWrite($family)) {
            return;
        }
        $today = CarbonImmutable::now($family->timezone)->startOfDay();
        if ($today->toDateString() !== $this->localDate) {
            return; // held past its family day (queue outage) — never a stale reminder
        }
        $count = match ($this->kind) {
            self::KIND_HEALTH => $pushes->dueToday($pet, $today),
            self::KIND_STREAK => $pushes->streakAtRisk($pet, $today),
            default => 0,
        };
        if ($count === 0) {
            return;
        }
        $onlyKind = $this->kind === self::KIND_HEALTH && $count === 1
            ? (string) $pet->reminders()->whereDate('next_due_on', $this->localDate)->value('kind')
            : null;

        $parentIds = FamilyMember::where('family_id', $family->id)
            ->where('role', FamilyRole::Parent->value)
            ->pluck('user_id')
            ->all();
        $devices = DevicePushToken::enabled()->whereIn('user_id', $parentIds)->orderBy('id')->get();
        if ($devices->isEmpty()) {
            return;
        }

        try {
            foreach ($devices->chunk((int) config('push.chunk_size', 100)) as $chunk) {
                $client->send($chunk->values()->map(fn (DevicePushToken $d): array => [
                    'to' => $d->expo_push_token,
                    'title' => PushCopy::title($d->locale, $pet->name),
                    'body' => PushCopy::realPet($this->kind, $d->locale, $count, $onlyKind),
                    'data' => ['type' => self::DATA_TYPE, 'real_pet_id' => $pet->id],
                    'sound' => 'default',
                    'priority' => 'default',
                    'channelId' => 'default',
                ])->all());
            }
        } catch (Throwable $e) {
            Log::warning('SendRealPetPush: Expo send failed', ['real_pet_id' => $pet->id, 'kind' => $this->kind, 'error' => $e->getMessage()]);
            if ($e instanceof ExpoPushException && ! $e->retryable) {
                $this->fail($e);

                return;
            }

            throw $e;
        }
    }
}
