<?php

namespace App\Services;

use App\Enums\TrainingCommand;
use App\Models\Pet;
use App\Models\PetTrainingSkill;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * The `training` object of a pet (M5-R03, David 2026-10-06) in the child
 * state (full), the parent dashboard and PetUpdated (summary). Typed so
 * Scramble documents it (mobile/src/api/schema.ts). Pet facts only — no
 * personal data (the running session says only whether it is the viewing
 * child's own).
 *
 * - `enabled`: training exists for this pet (profile + app feature
 *   `training`); false for legacy pets and pets created by older apps —
 *   then `commands` is empty.
 * - `commands`: every command (sit, come, place, potty) with the displayed
 *   progress 0–100, `learned` (100 %), the last completed session and
 *   `learned_at` (the moment it was learned, null until then — the school
 *   milestone, David 2026-11-28; also in the parent summary / PetUpdated).
 * - `today_done`: a session was completed today (the training routine).
 * - `session` (child state only): the running session, else null; for the
 *   viewing child's OWN session (`mine`) also its schedule (duration,
 *   praise window, reaction floor, trials) so the app can resume after a
 *   restart (PR #53) — null for anyone else.
 * - budget: the dog's mini-game seconds per family-local day and what is left;
 *   M5-R03b fair share (child state only): `children_sharing` (children who
 *   can train the dog), `my_share_seconds` (budget / children_sharing, 0 when
 *   the viewer cannot train; at least one session, QA m3) and `my_seconds_left` (what the viewing child
 *   may still start today, never more than the dog's budget left).
 * - `session_seconds`: the longest session of either rules version (GAMES_SPEC §7.3 — the
 *   state does not know the app's version; a start reserves its own version's length).
 * - `treat_token` (child state only): the school v2 shows a treat instead of »Pohvali« ♥
 *   (David 2026-10-30) — the family bought treats for this pet; display only.
 *
 * summaryFor() (broadcast, parent dashboard) runs no budget / session-detail
 * queries (PR #53 m6).
 *
 * Instants are ISO 8601 in the family timezone.
 */
final class TrainingPayload
{
    /**
     * @param  list<array{command: 'sit'|'come'|'place'|'potty'|'heel'|'leave'|'wait', progress: int, learned: bool, last_practised_at: string|null, learned_at: string|null}>  $commands
     * @param  array{id: string, command: 'sit'|'come'|'place'|'potty'|'heel'|'leave'|'wait', started_at: string, ends_at: string, expires_at: string, mine: bool, duration_ms: int|null, praise_window_ms: int|null, min_reaction_ms: int|null, trials: list<array{index: int, cue_at_ms: int, obeys: bool, perform_at_ms?: int|null, obey_at_ms: int|null, window_end_ms: int|null, release_at_ms?: int|null}>|null, rules_version?: int, mask_ms?: int, round_break_ms?: int, round_breaks_ms?: list<int>, rounds?: list<array{round: int, first_index: int, last_index: int, start_ms: int, end_ms: int}>}|null  $session
     */
    public function __construct(
        public readonly bool $enabled,
        public readonly array $commands,
        public readonly bool $todayDone,
        public readonly ?array $session,
        public readonly int $dailyBudgetSeconds,
        public readonly int $dailyBudgetLeftSeconds,
        public readonly int $childrenSharing = 0,
        public readonly int $myShareSeconds = 0,
        public readonly int $mySecondsLeft = 0,
        public readonly int $sessionSeconds = 0,
        public readonly bool $treatToken = false,
    ) {}

    public static function for(Pet $pet, ?User $viewer = null, ?CarbonInterface $now = null, bool $full = true): self
    {
        if (! $pet->trainingEnabled()) {
            return new self(false, [], false, null, 0, 0);
        }
        if ($pet->isUnborn()) {
            // The starting progress of a grown arrival (M5-R03b) shows before birth too.
            return new self(true, self::commandsOf($pet, app(TrainingService::class)->skills($pet)), false, null, 0, 0);
        }

        $now = CarbonImmutable::instance($now ?? now());
        $service = app(TrainingService::class);
        $tz = $pet->effectiveTimezone();
        $iso = fn (CarbonInterface $at): string => CarbonImmutable::instance($at)->setTimezone($tz)->toIso8601String();
        $today = $pet->localDate($now);

        $live = $service->liveSession($pet, $now);
        $mine = $live !== null && $viewer !== null && (int) $live->user_id === $viewer->id;
        $budget = $full ? $service->dailyBudgetSeconds($pet, $today) : 0;
        $left = $full ? max(0, $budget - $service->usedSecondsOn($pet, $today)) : 0;
        // M5-R03b fair share of the viewing child (child state only) — the same
        // trainerIds() / childShareSeconds() rules start() uses (QA n1, m3).
        $trainers = $full ? $service->trainerIds($pet) : [];
        $myShare = $full && $viewer !== null ? $service->childShareSeconds($pet, $today, $viewer, $trainers) : 0;
        $myLeft = $myShare > 0 ? min($left, max(0, $myShare - $service->usedSecondsOn($pet, $today, $viewer))) : 0;

        return new self(
            true,
            self::commandsOf($pet, $service->skills($pet), $tz),
            $service->doneOn($pet, $now),
            $live === null ? null : [
                'id' => $live->public_id,
                'command' => $live->command->value,
                'started_at' => $iso($live->started_at),
                'ends_at' => $iso($live->ends_at),
                'expires_at' => $iso($live->expires_at),
                'mine' => $mine,
                // The schedule only for the child's own session (resume after an app restart).
                'duration_ms' => $mine ? $live->duration_ms : null,
                'praise_window_ms' => $mine ? (int) $live->schedule['praise_window_ms'] : null,
                'min_reaction_ms' => $mine ? (int) ($live->schedule['min_reaction_ms'] ?? TrainingService::MIN_REACTION_MS) : null,
                'trials' => $mine ? TrainingService::trialsOf($live->schedule) : null,
                // GAMES_SPEC §7.3: the rules-v2 keys of the child's own v2 session (resume).
                ...($mine ? TrainingService::v2KeysOf((array) $live->schedule) : []),
            ],
            $budget,
            $left,
            count($trainers),
            $myShare,
            $myLeft,
            $full ? $service->sessionSecondsFor($pet) : 0,
            // David 2026-10-30 (GAMES_SPEC V6): display only — school never gives away a treat.
            $full && app(WishService::class)->hasBoughtTreats($pet),
        );
    }

    /**
     * Broadcast / parent dashboard: progress, today's routine, a session
     * running — no budget queries (PR #53 m6). Use with summary().
     */
    public static function summaryFor(Pet $pet): self
    {
        return self::for($pet, null, null, false);
    }

    /**
     * @param  Collection<string, PetTrainingSkill>  $skills
     * @return list<array{command: 'sit'|'come'|'place'|'potty'|'heel'|'leave'|'wait', progress: int, learned: bool, last_practised_at: string|null, learned_at: string|null}>
     */
    private static function commandsOf(Pet $pet, $skills, ?string $tz = null): array
    {
        $tz ??= $pet->effectiveTimezone();
        $out = [];
        // M6-C02: the teen commands only for a pet in chapter ≥ 2.
        foreach (TrainingCommand::forPet($pet) as $command) {
            $skill = $skills->get($command->value);
            $progress = Pet::displayValue((float) ($skill->progress ?? 0.0));
            $out[] = [
                'command' => $command->value,
                'progress' => $progress,
                'learned' => PetTrainingSkill::isMasteredProgress($progress),
                'last_practised_at' => $skill?->last_practised_at?->copy()->setTimezone($tz)->toIso8601String(),
                // School milestone (David 2026-11-28): when the command was learned (null = not yet).
                'learned_at' => $skill?->learned_at?->copy()->setTimezone($tz)->toIso8601String(),
            ];
        }

        return $out;
    }

    /** Seconds one session of this pet takes at most (2026-10-28: depends on its stored clip lengths). */
    public function sessionSecondsOrDefault(): int
    {
        return $this->sessionSeconds > 0 ? $this->sessionSeconds : intdiv(TrainingService::maxSessionMs() + 999, 1000);
    }

    /**
     * Full object for the child state.
     *
     * @return array{enabled: bool, commands: list<array{command: 'sit'|'come'|'place'|'potty'|'heel'|'leave'|'wait', progress: int, learned: bool, last_practised_at: string|null, learned_at: string|null}>, today_done: bool, session: array{id: string, command: 'sit'|'come'|'place'|'potty'|'heel'|'leave'|'wait', started_at: string, ends_at: string, expires_at: string, mine: bool, duration_ms: int|null, praise_window_ms: int|null, min_reaction_ms: int|null, trials: list<array{index: int, cue_at_ms: int, obeys: bool, perform_at_ms?: int|null, obey_at_ms: int|null, window_end_ms: int|null, release_at_ms?: int|null}>|null, rules_version?: int, mask_ms?: int, round_break_ms?: int, round_breaks_ms?: list<int>, rounds?: list<array{round: int, first_index: int, last_index: int, start_ms: int, end_ms: int}>}|null, session_seconds: int, daily_budget_seconds: int, daily_budget_left_seconds: int, children_sharing: int, my_share_seconds: int, my_seconds_left: int, treat_token: bool}
     */
    public function toArray(): array
    {
        return [
            // Training exists for this pet (new pet + app feature `training`); false for legacy pets.
            'enabled' => $this->enabled,
            /**
             * Every command with displayed progress 0–100 (empty when not enabled).
             *
             * @var list<array{command: 'sit'|'come'|'place'|'potty'|'heel'|'leave'|'wait', progress: int, learned: bool, last_practised_at: string|null, learned_at: string|null}>
             */
            'commands' => $this->commands,
            // A session was completed today (the daily training routine).
            'today_done' => $this->todayDone,
            /**
             * The running session (any caretaker), `mine` = started by this child; else null.
             * For `mine` also the schedule (duration_ms, praise_window_ms, min_reaction_ms, trials) to resume.
             *
             * @var array{id: string, command: 'sit'|'come'|'place'|'potty'|'heel'|'leave'|'wait', started_at: string, ends_at: string, expires_at: string, mine: bool, duration_ms: int|null, praise_window_ms: int|null, min_reaction_ms: int|null, trials: list<array{index: int, cue_at_ms: int, obeys: bool, perform_at_ms?: int|null, obey_at_ms: int|null, window_end_ms: int|null, release_at_ms?: int|null}>|null, rules_version?: int, mask_ms?: int, round_break_ms?: int, round_breaks_ms?: list<int>, rounds?: list<array{round: int, first_index: int, last_index: int, start_ms: int, end_ms: int}>}|null
             */
            'session' => $this->session,
            // At most this many seconds per session (the budget reserves it at the start; the started
            // session counts its real `duration_ms`). Since 2026-10-28 it depends on the pet's stored clips.
            'session_seconds' => $this->sessionSecondsOrDefault(),
            // The dog's mini-game seconds per family-local day, and what is left today.
            'daily_budget_seconds' => $this->dailyBudgetSeconds,
            'daily_budget_left_seconds' => $this->dailyBudgetLeftSeconds,
            // M5-R03b fair share: children who can train this dog (signed caretakers) — the budget is split equally.
            'children_sharing' => $this->childrenSharing,
            // This child's share of the daily budget (max(budget / children_sharing, one session); 0 if this child cannot train).
            'my_share_seconds' => $this->myShareSeconds,
            // Seconds this child may still start today (own share minus own sessions, capped by the dog's budget left).
            'my_seconds_left' => $this->mySecondsLeft,
            /**
             * David 2026-10-30 (GAMES_SPEC §4.1, V6): the school v2 shows a treat token instead of
             * »Pohvali« ♥ — true only when the family has bought treats for this pet (»Želje«,
             * `petprep_wish_treats_10`: an unrevoked treats pack, even if it is used up).
             * Display only: the school never consumes a treat (the 2-per-day treat rule is the
             * home screen's, POST /api/child/pet/treat).
             */
            'treat_token' => $this->treatToken,
        ];
    }

    /**
     * Summary for the parent dashboard and PetUpdated ("Kuža zna: sedi ✓, pridi 60 %").
     *
     * @return array{enabled: bool, commands: list<array{command: 'sit'|'come'|'place'|'potty'|'heel'|'leave'|'wait', progress: int, learned: bool, last_practised_at: string|null, learned_at: string|null}>, today_done: bool, session_active: bool}
     */
    public function summary(): array
    {
        return [
            'enabled' => $this->enabled,
            /**
             * @var list<array{command: 'sit'|'come'|'place'|'potty'|'heel'|'leave'|'wait', progress: int, learned: bool, last_practised_at: string|null, learned_at: string|null}>
             */
            'commands' => $this->commands,
            'today_done' => $this->todayDone,
            // A child is training the dog right now.
            'session_active' => $this->session !== null,
        ];
    }
}
