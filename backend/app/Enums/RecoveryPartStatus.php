<?php

namespace App\Enums;

/**
 * State of the vet's task / the medicine of a recovery (M6-V01). pending = the
 * pet is still at the vet; active = the 3 recovery days run; passed / failed =
 * decided. Mirrored by the pet_recoveries_*_status_check constraints.
 */
enum RecoveryPartStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Passed = 'passed';
    case Failed = 'failed';

    public function isOpen(): bool
    {
        return $this === self::Pending || $this === self::Active;
    }
}
