<?php

namespace App\Services;

use App\Enums\PetStateEnum;
use App\Models\Pet;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The `play` object of a pet (M5-R05, PLAY_CUDDLE_SPEC §12.5) in the child
 * state and PetUpdated; null for a pet without play (free mutt, legacy pet,
 * waiting for payment, unborn, game over). Typed so Scramble documents it.
 * Pet facts only — no personal data.
 *
 * - `can_play`: POST /api/child/pet/play would be accepted now (for the
 *   viewing child: also their own contract; pet level in the broadcast).
 * - `media_ready`: every clip of the play stage is stored (M5-T04, David
 *   2026-10-20); false → `can_play` is false and the app shows »Igra se še
 *   pripravlja« (the start is refused with 422 `media_not_ready`). Turns
 *   true with the `video_ready` PetUpdated of the last missing clip.
 * - `invitation`: the dog's invitation shown now (§12.3), else null.
 * - `mood.happy_until`: end of the 30-minute happy scene after a play
 *   (null when not happy now); `mood.scene` = `playing` while happy and
 *   nothing more important shows — not locked, `pet_state` idle or playing
 *   (a need, sleep or a mess always wins; a behaviour scene implies a mess,
 *   i.e. `sick`). `pet_state` and `behaviour.scene` are unchanged.
 * - `fetch` (M5-R12, dogs only; null for a cat): how well the dog fetches
 *   (`progress` 0–100, `learned`, `learn_rounds_left` today) and, once learned, today's fetch steps
 *   (`steps_today` of `steps_max`) and `next_steps_at` (the next round that
 *   counts, while the 10-minute gap runs; else null).
 *
 * Instants are ISO 8601 in the family timezone.
 */
final class PlayPayload
{
    /**
     * @param  array{id: int, kind: 'play'|'cuddle', expires_at: string}|null  $invitation
     * @param  array{progress: int, learned: bool, learn_rounds_left: int, steps_today: int, steps_max: int, next_steps_at: string|null}|null  $fetch
     */
    public function __construct(
        public readonly bool $canPlay,
        public readonly bool $mediaReady,
        public readonly ?array $invitation,
        public readonly ?string $happyUntil,
        public readonly ?string $scene,
        public readonly ?array $fetch = null,
    ) {}

    public static function for(Pet $pet, ?User $viewer = null, ?CarbonInterface $now = null): ?self
    {
        $service = app(PlayService::class);
        $now = CarbonImmutable::instance($now ?? now());
        if (! $service->eligible($pet, $now)) {
            return null;
        }

        $tz = $pet->effectiveTimezone();
        $iso = fn (CarbonInterface $at): string => CarbonImmutable::instance($at)->setTimezone($tz)->toIso8601String();

        $locked = $pet->actionLockReasonFor($viewer) !== null;
        $mediaReady = $service->mediaReady($pet);
        $canPlay = ! $locked && $mediaReady && $service->canPlayNow($pet, $now);
        $offered = $canPlay ? $service->offeredInvitation($pet, $now) : null;

        $happy = $pet->happy_until !== null && $pet->happy_until->greaterThan($now);
        $scene = $happy
            && $pet->actionLockReason() === null
            && in_array($pet->pet_state, [PetStateEnum::Idle, PetStateEnum::Playing], true)
            ? 'playing'
            : null;

        return new self(
            $canPlay,
            $mediaReady,
            $offered === null ? null : [
                'id' => $offered->id,
                'kind' => $offered->kind->value,
                'expires_at' => $iso($offered->expires_at),
            ],
            $happy ? $iso($pet->happy_until) : null,
            $scene,
            self::fetchOf($pet, $now, $iso),
        );
    }

    /**
     * @param  callable(CarbonInterface): string  $iso
     * @return array{progress: int, learned: bool, learn_rounds_left: int, steps_today: int, steps_max: int, next_steps_at: string|null}|null
     */
    private static function fetchOf(Pet $pet, CarbonImmutable $now, callable $iso): ?array
    {
        $fetch = app(FetchService::class);
        if (! $fetch->appliesTo($pet)) {
            return null;
        }
        $state = $fetch->state($pet, $now);

        return [
            'progress' => $state['progress'],
            'learned' => $state['learned'],
            'learn_rounds_left' => $state['learn_rounds_left'],
            'steps_today' => $state['steps_today'],
            'steps_max' => $state['steps_max'],
            'next_steps_at' => $state['next_steps_at'] === null ? null : $iso($state['next_steps_at']),
        ];
    }

    /**
     * @return array{can_play: bool, media_ready: bool, invitation: array{id: int, kind: 'play'|'cuddle', expires_at: string}|null, mood: array{happy_until: string|null, scene: 'playing'|null}, fetch: array{progress: int, learned: bool, learn_rounds_left: int, steps_today: int, steps_max: int, next_steps_at: string|null}|null}
     */
    public function toArray(): array
    {
        return [
            // POST /api/child/pet/play would be accepted now.
            'can_play' => $this->canPlay,
            // M5-T04: every clip of the play stage is stored; false = »Igra se še pripravlja«.
            'media_ready' => $this->mediaReady,
            /**
             * The dog's invitation shown now (kind: play | cuddle), else null.
             *
             * @var array{id: int, kind: 'play'|'cuddle', expires_at: string}|null
             */
            'invitation' => $this->invitation,
            'mood' => [
                // End of the happy scene (30 min after the last play); null when not happy.
                'happy_until' => $this->happyUntil,
                /**
                 * Video scene: `playing` while happy and no lock / need / sleep shows.
                 *
                 * @var 'playing'|null
                 */
                'scene' => $this->scene,
            ],
            /**
             * M5-R12 fetch game (dogs only, null for a cat): progress 0–100, learned at 100;
             * once learned today's fetch steps of the daily maximum and the next counted round.
             *
             * @var array{progress: int, learned: bool, learn_rounds_left: int, steps_today: int, steps_max: int, next_steps_at: string|null}|null
             */
            'fetch' => $this->fetch,
        ];
    }
}
