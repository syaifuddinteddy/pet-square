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

class UpcomingFollowUpsTable extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected function getTableHeading(): string|Htmlable|null
    {
        return 'Follow-ups due';
    }

    public function table(Table $table): Table
    {
        return $table
            ->description('Overdue visits and visits with a follow-up in the next 14 days.')
            ->query(
                Visit::query()
                    ->whereNotNull('next_visit_date')
                    ->whereDate('next_visit_date', '<=', today()->addDays(14))
                    ->with(['pet.owners'])
            )
            ->defaultSort('next_visit_date')
            ->columns([
                TextColumn::make('next_visit_date')
                    ->date('d M Y')
                    ->label('Follow-up')
                    ->badge()
                    ->color(fn (Visit $record): ?string => $record->followUpBadgeColor())
                    ->description(fn (Visit $record): ?string => $record->followUpStatus())
                    ->sortable(),

                TextColumn::make('pet.name')
                    ->label('Pet')
                    ->weight('medium')
                    ->url(fn (Visit $record) => PetResource::getUrl('view', ['record' => $record->pet_id])),

                TextColumn::make('pet.owners.name')
                    ->label('Owner(s)')
                    ->badge(),

                TextColumn::make('pet.owners.phone')
                    ->label('Phone')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—'),

                TextColumn::make('diagnosis')
                    ->limit(40)
                    ->placeholder('—'),

                TextColumn::make('treatment')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->emptyStateHeading('No follow-ups due')
            ->emptyStateDescription('No visits have a follow-up date in the next 14 days.')
            ->emptyStateIcon(Heroicon::OutlinedCalendar)
            ->recordUrl(fn (Visit $record) => VisitResource::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make()
                    ->url(fn (Visit $record) => VisitResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
