<?php

namespace App\Enums;

/**
 * The service e-mails parents get about their child's pet (M6-S20, David 2026-12-24). The value is
 * also the `outbound_emails.kind`. Service only: never a price, an offer or a purchase invitation
 * (those need marketing consent and go through Klaviyo).
 */
enum LifecycleEmailKind: string
{
    /** From 24 h before the 7-day trial ends. */
    case TrialEnding = 'trial_ending';
    /** The trial ended, the pet sleeps. */
    case TrialEnded = 'trial_ended';
    /** No child cared for the pet for 24 h of game time. */
    case ChildInactive = 'child_inactive';
    /** The challenge ended: certificate, report or virtual shelter (LifecycleEmailComposer variants). */
    case ChallengeFinished = 'challenge_finished';

    /** The kind of an outbound e-mail, null for every other e-mail (shop, account codes …). */
    public static function ofEmailKind(?string $kind): ?self
    {
        return $kind === null ? null : self::tryFrom($kind);
    }
}
