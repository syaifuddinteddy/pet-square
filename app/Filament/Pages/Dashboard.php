<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Pets\PetResource;
use App\Filament\Resources\Visits\VisitResource;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Clinic overview';

    protected static ?string $navigationLabel = 'Dashboard';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    public function getSubheading(): string|Htmlable|null
    {
        return "Today's visits, pets, and owners at a glance.";
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('newVisit')
                ->label('New visit')
                ->icon(Heroicon::OutlinedPlus)
                ->url(VisitResource::getUrl('create')),

            Action::make('addPet')
                ->label('Add pet')
                ->icon(Heroicon::OutlinedHeart)
                ->color('gray')
                ->url(PetResource::getUrl('create')),
        ];
    }
}
