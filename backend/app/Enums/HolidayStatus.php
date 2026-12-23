<?php

namespace App\Enums;

/** M6-N03: state of a pet's holiday with a sitter. */
enum HolidayStatus: string
{
    case Planned = 'planned';
    case Active = 'active';
    case Finished = 'finished';
    case Cancelled = 'cancelled';
}
