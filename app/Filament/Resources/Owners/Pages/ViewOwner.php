<?php

namespace App\Filament\Resources\Owners\Pages;

use App\Filament\Resources\Owners\OwnerResource;
use App\Filament\Resources\Pets\PetResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewOwner extends ViewRecord
{
    protected static string $resource = OwnerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('newPet')
                ->label('Add pet')
                ->icon(Heroicon::OutlinedPlus)
                ->url(fn () => PetResource::getUrl('create', ['owner_id' => $this->getRecord()->getKey()])),

            EditAction::make(),

            DeleteAction::make(),
        ];
    }
}
