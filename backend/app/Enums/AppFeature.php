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
    /** M6-N02: the child's surprise situations with a decision. */
    case Situations = 'situations';
    /** M6-N03: a family holiday with a pet-sitter. */
    case HolidayCare = 'holiday_care';
    /** M6-S20: service e-mails to parents (server only, nothing in the app). */
    case LifecycleEmails = 'lifecycle_emails';
    /** M6-A01: the parent's AI assistant chat in »Moj pravi ljubljenček« (also needs the `real_pet` switch). */
    case RealPetAssistant = 'real_pet_assistant';
    /** M6-C08: the closing screen »Vajina zgodba« (memories already chosen stay readable when off). */
    case StoryClosing = 'story_closing';

    public function label(): string
    {
        return __('admin.features.app_features.'.$this->value.'.label');
    }

    public function description(): string
    {
        return __('admin.features.app_features.'.$this->value.'.help');
    }
}
