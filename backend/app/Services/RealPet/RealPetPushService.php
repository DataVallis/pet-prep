<?php

namespace App\Services\RealPet;

use App\Jobs\SendRealPetPush;
use App\Models\Family;
use App\Models\RealPet;
use App\Models\RealPetReminder;
use App\Models\RealPetTask;
use App\Models\RealPetTaskCheck;
use App\Services\AppSettingsService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * M6-P04 »Moj pravi ljubljenček« push reminders (PHASE2_SPEC §6 P9, Claude's defaults 2026-12-20 —
 * David may change them). To the family's PARENTS only (never a child), family zone:
 *
 *  - `health` — from 08:00 to 20:00 on a day a health reminder is due (`next_due_on` = today),
 *    ONE push per real pet and day (all reminders due that day in one message).
 *  - `streak` — from 19:00 to 21:00 when the streak through yesterday is ≥ 2 days and today's
 *    tasks are not all ticked yet: ONE gentle push per real pet and day. Never a punishment.
 *
 * Only when the admin switch `real_pet` is on for the family, the pet's `reminders_enabled` is
 * on and the family may write to the area (RealPetAccess — a lapsed subscription stops them).
 * Each push is claimed once per family day with a conditional update (`health_push_on` /
 * `streak_push_on`) before SendRealPetPush is queued; a window that passed (outage) is not
 * caught up. The job re-checks before it sends.
 */
class RealPetPushService
{
    public const HEALTH_FROM_HOUR = 8;

    public const HEALTH_UNTIL_HOUR = 20;

    public const STREAK_FROM_HOUR = 19;

    public const STREAK_UNTIL_HOUR = 21;

    /** The streak push only protects a streak of at least this many days. */
    public const STREAK_MIN_DAYS = 2;

    public function __construct(
        private readonly RealPetService $realPets,
        private readonly AppSettingsService $settings,
        private readonly RealPetAccess $access,
    ) {}

    /** @return array{pets: int, health: int, streak: int} */
    public function processDue(?CarbonInterface $now = null): array
    {
        $result = ['pets' => 0, 'health' => 0, 'streak' => 0];
        if (! config('push.enabled') || $this->settings->storedRealPet()['mode']->value === 'off') {
            return $result;
        }
        $now = CarbonImmutable::instance($now ?? now());

        /** @var array<int, bool> $familyOn */
        $familyOn = [];
        RealPet::query()->where('reminders_enabled', true)->with('family')->orderBy('id')
            ->chunkById(200, function ($pets) use ($now, &$familyOn, &$result): void {
                /** @var RealPet $pet */
                foreach ($pets as $pet) {
                    $family = $pet->family;
                    if ($family === null) {
                        continue;
                    }
                    $familyOn[$family->id] ??= $this->settings->realPetEnabledForFamily($family) && $this->access->canWrite($family);
                    if (! $familyOn[$family->id]) {
                        continue;
                    }
                    $result['pets']++;
                    try {
                        $result['health'] += $this->health($pet, $family, $now) ? 1 : 0;
                        $result['streak'] += $this->streak($pet, $family, $now) ? 1 : 0;
                    } catch (Throwable $e) {
                        Log::error('RealPetPush: pet failed', ['real_pet_id' => $pet->id, 'error' => $e->getMessage()]);
                        report($e);
                    }
                }
            });

        return $result;
    }

    /** Reminders of this pet due on the family day `$today`. */
    public function dueToday(RealPet $pet, CarbonImmutable $today): int
    {
        return RealPetReminder::where('real_pet_id', $pet->id)->whereDate('next_due_on', $today->toDateString())->count();
    }

    /** Today's tasks are not all ticked and the streak through yesterday is long enough to protect. */
    public function streakAtRisk(RealPet $pet, CarbonImmutable $today): int
    {
        $taskIds = RealPetTask::where('real_pet_id', $pet->id)->pluck('id');
        if ($taskIds->isEmpty()) {
            return 0;
        }
        $done = RealPetTaskCheck::whereIn('task_id', $taskIds)->whereDate('local_date', $today->toDateString())->count();
        if ($done >= $taskIds->count()) {
            return 0;
        }
        $streak = $this->realPets->streak($pet, $today);

        return $streak >= self::STREAK_MIN_DAYS ? $streak : 0;
    }

    private function health(RealPet $pet, Family $family, CarbonImmutable $now): bool
    {
        $local = $now->setTimezone($family->timezone);
        $today = $local->startOfDay();
        if ($local->hour < self::HEALTH_FROM_HOUR || $local->hour >= self::HEALTH_UNTIL_HOUR
            || $pet->health_push_on?->toDateString() === $today->toDateString()
            || $this->dueToday($pet, $today) === 0) {
            return false;
        }

        return $this->claim($pet, 'health_push_on', $today, SendRealPetPush::KIND_HEALTH);
    }

    private function streak(RealPet $pet, Family $family, CarbonImmutable $now): bool
    {
        $local = $now->setTimezone($family->timezone);
        $today = $local->startOfDay();
        if ($local->hour < self::STREAK_FROM_HOUR || $local->hour >= self::STREAK_UNTIL_HOUR
            || $pet->streak_push_on?->toDateString() === $today->toDateString()
            || $this->streakAtRisk($pet, $today) === 0) {
            return false;
        }

        return $this->claim($pet, 'streak_push_on', $today, SendRealPetPush::KIND_STREAK);
    }

    /** Mark the family day once (a parallel run loses), then queue the send job. */
    private function claim(RealPet $pet, string $column, CarbonImmutable $today, string $kind): bool
    {
        $day = $today->toDateString();
        $won = RealPet::whereKey($pet->id)
            ->where(fn ($q) => $q->whereNull($column)->orWhereDate($column, '<', $day))
            ->update([$column => $day]);
        if ($won !== 1) {
            return false;
        }
        SendRealPetPush::dispatch($pet->id, $kind, $day);

        return true;
    }
}
