<?php

namespace App\Services\RealPet;

use App\Models\Family;

/**
 * Who may use »Moj pravi ljubljenček« beyond the admin switch (PHASE2_SPEC §6 P7). Until the
 * subscription is sold (M6-P05) every family with the switch on has the free preview
 * (`access: preview`) and may write.
 */
class RealPetAccess
{
    public const PREVIEW = 'preview';

    /** @return 'preview' */
    public function state(Family $family): string
    {
        return self::PREVIEW;
    }

    public function canWrite(Family $family): bool
    {
        return true;
    }
}
