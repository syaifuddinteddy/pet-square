<?php

namespace App\Filament\Resources\Visits\Tables;

use App\Filament\Resources\Pets\PetResource;
use App\Filament\Resources\Visits\VisitResource;
use App\Models\Visit;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VisitsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['pet.owners'])->withCount('treatments'))
            ->defaultSort('visit_date', 'desc')
            ->columns([
                TextColumn::make('visit_date')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('pet.name')
                    ->label('Pet')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    // click the pet name to open the pet page with its full history
                    ->url(fn (Visit $record) => PetResource::getUrl('view', ['record' => $record->pet_id])),

                TextColumn::make('pet.owners.name')
                    ->label('Owner(s)')
                    ->badge()
                    ->searchable(),

                TextColumn::make('weight_kg')
                    ->label('Weight (kg)')
                    ->placeholder('—'),

                TextColumn::make('temperature_c')
                    ->label('Temp (°C)')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('treatments_count')
                    ->label('Treatments')
                    ->badge()
                    ->color('primary')
                    ->toggleable(),

                TextColumn::make('anamnesis')
                    ->label('Anamnesis')
                    ->limit(70)
                    ->wrap()
                    ->searchable()
                    ->tooltip(function (TextColumn $column): ?string {
                        $state = $column->getState();

                        return filled($state) && strlen($state) > 70 ? $state : null;
                    }),

                TextColumn::make('diagnosis')
                    ->limit(50)
                    ->searchable(),

                TextColumn::make('treatment')
                    ->limit(50)
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('next_visit_date')
                    ->date('d M Y')
                    ->label('Next visit')
                    ->placeholder('—')
                    ->badge()
                    ->color(fn (Visit $record): ?string => $record->followUpBadgeColor())
                    ->description(fn (Visit $record): ?string => $record->followUpStatus())
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('pet')
                    ->relationship('pet', 'name')
                    ->searchable()
                    ->preload(),

                Filter::make('today')
                    ->label('Today')
                    ->query(fn (Builder $query) => $query->whereDate('visit_date', today()))
                    ->toggle(),

                Filter::make('follow_up_due')
                    ->label('Follow-up due (overdue or next 14 days)')
                    ->query(fn (Builder $query) => $query
                        ->whereNotNull('next_visit_date')
                        ->whereDate('next_visit_date', '<=', today()->addDays(14)))
                    ->toggle(),

                Filter::make('date_range')
                    ->schema([
                        DatePicker::make('from'),
                        DatePicker::make('until'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $date) => $q->whereDate('visit_date', '>=', $date))
                        ->when($data['until'] ?? null, fn ($q, $date) => $q->whereDate('visit_date', '<=', $date))),

                TrashedFilter::make(),
            ])
            ->emptyStateHeading('No visits found')
            ->emptyStateDescription('Create a visit to record a consultation, or adjust the filters above.')
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentList)
            ->emptyStateActions([
                Action::make('create')
                    ->label('New visit')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(VisitResource::getUrl('create')),
            ])
            ->recordUrl(fn (Visit $record) => VisitResource::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make()
                    ->url(fn (Visit $record) => VisitResource::getUrl('view', ['record' => $record])),

                EditAction::make(),

                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
