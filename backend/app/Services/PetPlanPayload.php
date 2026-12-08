<?php

namespace App\Services;

use App\Enums\ChallengePaidSource;
use App\Enums\PetPlan;
use App\Models\Pet;
use Carbon\CarbonInterface;

/**
 * `plan` object of a pet in the child state, the parent dashboard and the
 * PetUpdated broadcast (M3-11, additive):
 * `{type: 'free'|'challenge', status: 'trial'|'payment_required'|'paid'|null,
 *   trial_ends_at: string|null, paid_at: string|null, payments_enforced: bool,
 *   display_type: 'free'|'challenge'}`.
 * `display_type` (M5-F02, David 2026-10-07: a mutt is never shown as "Paid")
 * is the plan a parent sees: `free` for a free pet AND for a pet without a
 * premium breed (the mutt) whose challenge nobody bought (`grandfathered` by
 * the M3-11 backfill, or an `admin` unlock); otherwise = `type`. Display
 * only — `type` / `status` stay the pet's real plan, so the program clock,
 * history, certificate and locks of existing pets are unchanged.
 * `payments_enforced` false (kill switch) = nobody is locked; an unpaid
 * challenge reads `trial` (= "unpaid, playable") and the app shows no payment banner.
 * M3-13 (no free trial): an unpaid challenge is `payment_required` from
 * creation (unborn) on; `trial` remains only for a pre-M3-13 trial still
 * running. `trial_ends_at` = the birth for every pet born since M3-13
 * (a past pre-M3-13 trial end otherwise); null before birth and for a free
 * pet. `status` is null for a free pet. Instants ISO 8601 (in `$timezone` when given).
 * `challenge_started_at` (M6-U01, additive): the purchase that upgraded a free pet to
 * the challenge — its 12 weeks, score and certificate count from here, days before it
 * are »pred izzivom« in the history; null for every other pet (unchanged behaviour).
 * `challenge_score_kept` (M6-U03, additive, present only when true): the parent chose at that purchase to keep the
 * Care Score so far — only the 12 weeks count from the purchase, the score from each
 * child's own start.
 * `trial_ended` (M6-T03, additive, present only when true): the family's 7-day trial of this
 * pet is over and it waits for the purchase (TRIAL_SPEC §8) — the parent app shows the end-of-
 * trial card (week report + certificate preview). Absent otherwise.
 */
final class PetPlanPayload
{
    /**
     * @param  'free'|'challenge'  $type
     * @param  'trial'|'payment_required'|'paid'|null  $status
     * @param  'free'|'challenge'|null  $displayType  null = same as $type
     */
    public function __construct(
        public readonly string $type,
        public readonly ?string $status,
        public readonly ?string $trialEndsAt,
        public readonly ?string $paidAt,
        public readonly bool $paymentsEnforced = true,
        public readonly ?string $displayType = null,
        public readonly ?string $challengeStartedAt = null,
        public readonly bool $challengeScoreKept = false,
        public readonly bool $trialEnded = false,
    ) {}

    /**
     * M5-F02: the pet is shown to a parent as free — a free-plan pet, or a
     * pet of a breed without premium (the mutt) whose challenge is paid but
     * not by a purchase (grandfathered / admin). A purchased challenge stays
     * a challenge (somebody paid); an unpaid one keeps its trial status.
     */
    public static function displaysAsFree(Pet $pet): bool
    {
        if ($pet->plan === PetPlan::Free) {
            return true;
        }

        // M6-U02 (QA #983 m8): a »mešanček + izziv« pet is a challenge pet however it was paid
        // (purchase or admin); the M5-F02 grandfathered / admin mutts (flag false) are unchanged.
        return ! $pet->breed_type->isPremium()
            && ! $pet->free_breed_challenge
            && $pet->challenge_paid_at !== null
            && $pet->challenge_paid_source !== ChallengePaidSource::Purchase;
    }

    public static function for(Pet $pet, ?string $timezone = null, ?CarbonInterface $now = null): self
    {
        $iso = fn (?CarbonInterface $at): ?string => $at === null ? null
            : ($timezone !== null ? $at->copy()->setTimezone($timezone) : $at)->toIso8601String();

        /** @var 'free'|'challenge' $type */
        $type = $pet->plan->value;
        /** @var 'trial'|'payment_required'|'paid'|null $status */
        $status = $pet->challengeStatus($now)?->value;

        /** @var 'free'|'challenge' $displayType */
        $displayType = self::displaysAsFree($pet) ? PetPlan::Free->value : $type;

        // M6-T03: the 7-day trial ran out and nobody bought the challenge yet.
        // (Before birth `trial_ends_at` is null — an unborn trial pet has not started its week.)
        $trialEnded = $pet->trial_granted && $status === 'payment_required'
            && $pet->trial_ends_at !== null && $pet->trial_ends_at->lessThanOrEqualTo($now ?? now());

        return new self($type, $status, $iso($pet->trial_ends_at), $iso($pet->challenge_paid_at), Pet::paymentsEnforced(), $displayType, $iso($pet->challenge_started_at), (bool) $pet->challenge_score_kept, $trialEnded);
    }

    /**
     * @return array{type: 'free'|'challenge', status: 'trial'|'payment_required'|'paid'|null, trial_ends_at: string|null, paid_at: string|null, payments_enforced: bool, display_type: 'free'|'challenge', challenge_started_at: string|null, challenge_score_kept?: true, trial_ended?: true}
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'status' => $this->status,
            'trial_ends_at' => $this->trialEndsAt,
            'paid_at' => $this->paidAt,
            'payments_enforced' => $this->paymentsEnforced,
            /**
             * M5-F02: the plan a parent sees (a mutt nobody bought a challenge for is `free`).
             *
             * @var 'free'|'challenge'
             */
            'display_type' => $this->displayType ?? $this->type,
            /**
             * M6-U01: when a purchase upgraded this free pet to the challenge (its 12 weeks
             * start here); null for every other pet.
             *
             * @var string|null
             */
            'challenge_started_at' => $this->challengeStartedAt,
            // M6-U03: `challenge_score_kept: true` — only present when the parent kept the Care
            // Score at the upgrade (the score and the certificate's count from each child's own
            // start, no day is »pred izzivom«). Absent otherwise: every other plan stays byte
            // for byte as before (older apps, regression snapshots).
            ...($this->challengeScoreKept ? ['challenge_score_kept' => true] : []),
            // M6-T03: `trial_ended: true` — only present when the family's 7-day trial of this pet
            // is over and it waits for the purchase; absent otherwise (byte for byte as before).
            ...($this->trialEnded ? ['trial_ended' => true] : []),
        ];
    }
}
