<?php

namespace App\Filament\Resources\PetLookResource\Pages;

use App\Filament\Resources\PetLookResource;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListPetLooks extends ListRecords
{
    protected static string $resource = PetLookResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('admin.looks.navigation');
    }

    /** One line on what a look is and what basic / full means (David 2026-12-07). */
    public function getSubheading(): string|Htmlable|null
    {
        return __('admin.looks.subheading');
    }
}
