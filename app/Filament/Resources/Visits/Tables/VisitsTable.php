<?php

namespace App\Filament\Resources\Visits\Tables;

use App\Filament\Resources\Pets\PetResource;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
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
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['pet.owners']))
            ->defaultSort('visit_date', 'desc')
            ->columns([
                TextColumn::make('visit_date')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('pet.name')
                    ->label('Pet')
                    ->searchable()
                    ->sortable()
                    // click the pet name to open the pet page with its full history
                    ->url(fn ($record) => PetResource::getUrl('edit', ['record' => $record->pet_id])),

                TextColumn::make('pet.owners.name')
                    ->label('Owner(s)')
                    ->badge()
                    ->searchable(),

                TextColumn::make('weight_kg')->label('Weight (kg)'),
                TextColumn::make('temperature_c')->label('Temp (°C)')->toggleable(),
                TextColumn::make('anamnesis')
                    ->label('Anamnesis')
                    ->limit(70)
                    ->wrap()
                    ->searchable()
                    ->tooltip(function (TextColumn $column): ?string {
                        $state = $column->getState();

                        return strlen($state) > 70 ? $state : null;
                    }),
                TextColumn::make('diagnosis')->limit(50)->searchable(),
                TextColumn::make('treatment')->limit(50)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('next_visit_date')->date('d M Y')->label('Next visit')->toggleable(),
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
            ->recordUrl(null)
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
