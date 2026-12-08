<?php

namespace App\Services\AdminMcp\Tools;

use BackedEnum;
use DateTimeInterface;
use Illuminate\Support\Carbon;

/** Value helpers shared by UserFacts / PetFacts. */
final class Facts
{
    public static function value(mixed $value): mixed
    {
        return match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof DateTimeInterface => Carbon::instance($value)->utc()->toIso8601String(),
            default => $value,
        };
    }
}
