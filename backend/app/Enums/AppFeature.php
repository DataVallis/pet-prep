<?php

namespace App\Enums;

/**
 * Small app features that share one admin switch row (`app_settings.app_features`, ROADMAP M6-N):
 * each has its own mode (off | test_families | everyone), the test families are shared.
 */
enum AppFeature: string
{
    /** M6-N01: the parent's running cost counter. */
    case CostCounter = 'cost_counter';

    public function label(): string
    {
        return __('admin.features.app_features.'.$this->value.'.label');
    }

    public function description(): string
    {
        return __('admin.features.app_features.'.$this->value.'.help');
    }
}
