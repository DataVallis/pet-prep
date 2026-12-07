<?php

namespace App\Services;

use App\Enums\PetPlan;
use App\Enums\PushType;
use App\Models\Pet;
use App\Services\GameLoop\PetLoopGuard;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The parents' reminders of the family's 7-day trial (M6-T01, TRIAL_SPEC T9, David
 * 2026-12-07): »the day before the end«, then — the pet sleeps behind the payment lock —
 * »7 days after« and »30 days after«; then nothing more. The end itself is the lock push
 * (ChallengeService, metric `trial_ended`). Never the children, never a price.
 *
 *  - Which pets: `trial_granted`, a challenge, unpaid, born, active, not game over.
 *  - Each step once (`pets.trial_reminders_sent` bitmask, set atomically under the row
 *    lock before the push is queued) inside its window: the day before = from 24 h before
 *    `trial_ends_at` until the end; +7 / +30 days = 24 h from that instant. A step whose
 *    window passed (scheduler outage, a purchase reverted) is marked and never sent late.
 *  - Nothing while payments are not enforced (no lock, so no trial end to speak of).
 *
 * Logs carry ids only.
 */
class TrialReminderService
{
    public const STEP_ENDING = 1;

    public const STEP_DAY_7 = 2;

    public const STEP_DAY_30 = 4;

    /** Hours a +7 / +30 reminder may go out after it became due (then never). */
    public const WINDOW_HOURS = 24;

    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    /** @return array{pets: int, sent: int} */
    public function processDue(?CarbonInterface $now = null): array
    {
        $now = ($now ?? now())->copy()->startOfSecond();
        if (! Pet::paymentsEnforced()) {
            return ['pets' => 0, 'sent' => 0];
        }

        $ids = Pet::query()
            ->where('trial_granted', true)
            ->where('plan', PetPlan::Challenge->value)
            ->whereNull('challenge_paid_at')
            ->whereNotNull('born_at')
            ->where('is_active', true)
            ->where('is_game_over', false)
            ->where('trial_reminders_sent', '<', self::STEP_ENDING | self::STEP_DAY_7 | self::STEP_DAY_30)
            ->where('trial_ends_at', '<=', $now->copy()->addDay())
            ->orderBy('id')
            ->pluck('id');

        $sent = 0;
        foreach ($ids as $id) {
            try {
                $sent += $this->processPet((int) $id, $now);
            } catch (Throwable $e) {
                app(PetLoopGuard::class)->failed('trial_reminder', (int) $id, $e);
            }
        }

        return ['pets' => $ids->count(), 'sent' => $sent];
    }

    private function processPet(int $petId, CarbonInterface $now): int
    {
        /** @var list<array{0: PushType, 1: string|null}> $due */
        $due = [];
        $pet = DB::transaction(function () use ($petId, $now, &$due): ?Pet {
            $pet = Pet::whereKey($petId)->lockForUpdate()->first();
            if ($pet === null || ! $pet->trial_granted || $pet->challenge_paid_at !== null
                || ! $pet->is_active || $pet->is_game_over || $pet->trial_ends_at === null) {
                return null;
            }

            $end = $pet->trial_ends_at;
            $sentMask = (int) $pet->trial_reminders_sent;
            $mark = 0;
            foreach ($this->steps($end) as $bit => [$from, $until, $type, $metric]) {
                if (($sentMask & $bit) !== 0 || $now->lessThan($from)) {
                    continue;
                }
                $mark |= $bit;
                if ($now->lessThan($until)) {
                    $due[] = [$type, $metric];
                }
            }
            if ($mark === 0) {
                return null;
            }
            $pet->forceFill(['trial_reminders_sent' => $sentMask | $mark])->saveQuietly();

            return $pet;
        });

        if ($pet === null) {
            return 0;
        }
        foreach ($due as [$type, $metric]) {
            $this->notifications->trialReminder($pet, $type, $metric);
        }

        return count($due);
    }

    /**
     * @return array<int, array{0: CarbonInterface, 1: CarbonInterface, 2: PushType, 3: string|null}>
     */
    private function steps(CarbonInterface $end): array
    {
        $day7 = $end->copy()->addDays(7);
        $day30 = $end->copy()->addDays(30);

        return [
            self::STEP_ENDING => [$end->copy()->subDay(), $end, PushType::TrialEnding, null],
            self::STEP_DAY_7 => [$day7, $day7->copy()->addHours(self::WINDOW_HOURS), PushType::TrialFollowUp, '7'],
            self::STEP_DAY_30 => [$day30, $day30->copy()->addHours(self::WINDOW_HOURS), PushType::TrialFollowUp, '30'],
        ];
    }
}
