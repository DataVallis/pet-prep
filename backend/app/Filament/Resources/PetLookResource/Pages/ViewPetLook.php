<?php

namespace App\Filament\Resources\PetLookResource\Pages;

use App\Filament\Resources\PetLookResource;
use App\Filament\Support\LookSummary;
use App\Models\PetLook;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewPetLook extends ViewRecord
{
    protected static string $resource = PetLookResource::class;

    public function getTitle(): string|Htmlable
    {
        /** @var PetLook $look */
        $look = $this->getRecord();

        return LookSummary::title($look);
    }

    protected function getHeaderActions(): array
    {
        return [
            PetLookResource::regenerateClipAction(Actions\Action::make('regenerateClip')),
            PetLookResource::regenerateAction(Actions\Action::make('regenerate')),
        ];
    }
}
