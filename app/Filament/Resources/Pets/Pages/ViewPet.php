<?php

namespace App\Filament\Resources\Pets\Pages;

use App\Filament\Resources\Pets\PetResource;
use App\Filament\Resources\Visits\VisitResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewPet extends ViewRecord
{
    protected static string $resource = PetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('newVisit')
                ->label('New visit')
                ->icon(Heroicon::OutlinedPlus)
                ->url(fn () => VisitResource::getUrl('create', ['pet_id' => $this->getRecord()->getKey()])),

            EditAction::make(),

            DeleteAction::make(),
        ];
    }
}
