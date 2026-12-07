<?php

namespace App\Filament\Resources\FamilyResource\Pages;

use App\Filament\Resources\FamilyResource;
use App\Filament\Resources\UserResource;
use App\Models\Family;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewFamily extends ViewRecord
{
    protected static string $resource = FamilyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            FamilyResource::internalToggle(Actions\Action::make('toggleInternal')),
            // Same rules + service as Users → »Delete family« (M2-08).
            Actions\Action::make('deleteFamily')
                ->label('Delete family')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->visible(fn (Family $record): bool => ($parent = $record->parents->first()) !== null
                    && UserResource::deletableFamilyOf($parent) !== null)
                ->requiresConfirmation()
                ->modalHeading('Delete the whole family?')
                ->modalDescription(fn (Family $record): string => UserResource::deleteFamilyDescription($record->parents->first()))
                ->modalSubmitActionLabel('Delete family permanently')
                ->action(function (Family $record): void {
                    UserResource::runDeleteFamily($record->parents->first());
                    $this->redirect(FamilyResource::getUrl('index'));
                }),
        ];
    }
}
