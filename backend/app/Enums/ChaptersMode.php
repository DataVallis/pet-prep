<?php

namespace App\Enums;

/**
 * Who can buy and start chapter 2 »Najstnik« (CHAPTERS_SPEC, David 2026-12-05). Admin switch
 * `app_settings.chapters` (/admin → Feature switches), default off — same shape as the
 * validation signals: built in parts behind it, tested on test families first. The O1 age
 * freeze is NOT behind it (it applies to every challenge pet).
 */
enum ChaptersMode: string
{
    case Off = 'off';
    case TestFamilies = 'test_families';
    case Everyone = 'everyone';

    public function label(): string
    {
        return __('admin.features.modes.'.$this->value);
    }
}
