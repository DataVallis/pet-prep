<?php

namespace App\Enums;

/**
 * How a dose of the recovery medicine is given (M6-V01, VET_RECOVERY_SPEC §6,
 * David 2026-12-08). The give interaction (spitting out a bare tablet, a slow
 * syringe …) runs in the app on a still image — no AI media. Mirrored by
 * pet_recovery_doses_form_check.
 */
enum MedicineForm: string
{
    case Tablet = 'tablet';
    case Liquid = 'liquid';
    case SpotOn = 'spot_on';
    case EarDrops = 'ear_drops';
    case EyeDrops = 'eye_drops';
}
