<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Pets\PetResource;
use App\Filament\Resources\Visits\VisitResource;
use App\Models\Visit;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\Support\Htmlable;

class TodayVisitsTable extends TableWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected function getTableHeading(): string|Htmlable|null
    {
        return "Today's visits";
    }

    public function table(Table $table): Table
    {
        return $table
            ->description('Patients seen today. Click a row to open the visit.')
            ->query(
                Visit::query()
                    ->whereDate('visit_date', today())
                    ->with(['pet.owners'])
                    ->withCount('treatments')
            )
            ->defaultSort('visit_date', 'desc')
            ->columns([
                TextColumn::make('pet.name')
                    ->label('Pet')
                    ->weight('medium')
                    ->url(fn (Visit $record) => PetResource::getUrl('view', ['record' => $record->pet_id])),

                TextColumn::make('pet.owners.name')
                    ->label('Owner(s)')
                    ->badge(),

                TextColumn::make('diagnosis')
                    ->limit(40)
                    ->placeholder('—'),

                TextColumn::make('treatments_count')
                    ->label('Treatments')
                    ->badge()
                    ->color('primary'),

                TextColumn::make('next_visit_date')
                    ->date('d M Y')
                    ->label('Next visit')
                    ->placeholder('—')
                    ->badge()
                    ->color(fn (Visit $record): ?string => $record->followUpBadgeColor())
                    ->description(fn (Visit $record): ?string => $record->followUpStatus()),
            ])
            ->emptyStateHeading('No visits scheduled today')
            ->emptyStateDescription('A quiet day — create a visit when a patient comes in.')
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentList)
            ->recordUrl(fn (Visit $record) => VisitResource::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make()
                    ->url(fn (Visit $record) => VisitResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
