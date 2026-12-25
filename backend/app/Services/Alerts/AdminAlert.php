<?php

namespace App\Services\Alerts;

use App\Enums\AdminAlertKind;

/**
 * One admin alert for an external channel (Discord, M5-T19). Carries only
 * operational facts (amounts, levels) — never a family or child; the only pet
 * reference is the internal pet id (`game_loop_pet_error`, David 2026-11-04; `item_media_stuck`,
 * David 2026-12-25) — never the pet's name, the family types it.
 */
final readonly class AdminAlert
{
    /**
     * @param  array<string, string>  $fields  label => value (shown as embed fields)
     * @param  string|null  $link  the exact admin page (absolute), null = the kind's page
     */
    public function __construct(
        public AdminAlertKind $kind,
        public string $title,
        public string $body,
        public array $fields = [],
        public ?string $link = null,
    ) {}

    public function url(): string
    {
        return $this->link ?? url($this->kind->adminPath());
    }
}
