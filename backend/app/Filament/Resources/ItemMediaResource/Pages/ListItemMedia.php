<?php

namespace App\Filament\Resources\ItemMediaResource\Pages;

use App\Filament\Resources\ItemMediaResource;
use App\Filament\Resources\ItemMediaResource\Widgets\ItemMediaOverview;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListItemMedia extends ListRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = ItemMediaResource::class;

    /** One line on what this list holds (David 2026-12-08: »so to vsi mediji, tudi wishes?«). */
    public function getSubheading(): string|Htmlable|null
    {
        return __('admin.item_media.overview.subheading');
    }

    /** David 2026-12-08: numbers at the top — follow the table's filters and search. */
    protected function getHeaderWidgets(): array
    {
        return [ItemMediaOverview::class];
    }
}
