<?php

namespace App\Enums;

/** Who gets a feature of the `app_features` switch (/admin → Feature switches). Default off. */
enum FeatureMode: string
{
    case Off = 'off';
    case TestFamilies = 'test_families';
    case Everyone = 'everyone';

    public function label(): string
    {
        return __('admin.features.modes.'.$this->value);
    }
}
