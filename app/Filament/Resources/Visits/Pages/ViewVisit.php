<?php

namespace App\Filament\Resources\Visits\Pages;

use App\Filament\Resources\Visits\VisitResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewVisit extends ViewRecord
{
    protected static string $resource = VisitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('newVisit')
                ->label('New visit')
                ->icon(Heroicon::OutlinedPlus)
                ->url(fn () => VisitResource::getUrl('create', ['pet_id' => $this->getRecord()->pet_id])),

            EditAction::make(),

            DeleteAction::make(),
        ];
    }
}
