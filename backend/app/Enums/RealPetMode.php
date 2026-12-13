<?php

namespace App\Enums;

/**
 * Who sees »Moj pravi ljubljenček« (M6-P, PHASE2_SPEC §6). Admin switch `app_settings.real_pet`
 * (/admin → Feature switches), default off — same shape as the chapters switch: built in parts
 * behind it, tested on test families first, »Everyone« only once the subscription is sold.
 */
enum RealPetMode: string
{
    case Off = 'off';
    case TestFamilies = 'test_families';
    case Everyone = 'everyone';

    public function label(): string
    {
        return __('admin.features.modes.'.$this->value);
    }
}
