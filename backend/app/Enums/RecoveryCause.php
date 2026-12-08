<?php

namespace App\Enums;

/**
 * Why the pet fell ill (M6-V01, VET_RECOVERY_SPEC §5): decides the vet's task,
 * the lesson's cause questions and the medicine plan. Mirrored by
 * pet_recoveries_cause_check.
 */
enum RecoveryCause: string
{
    /** A mess stayed at 0 % hygiene for 6 h outside quiet hours. */
    case Hygiene = 'hygiene';

    /** No walk at all yesterday (dogs only). */
    case Walk = 'walk';
}
