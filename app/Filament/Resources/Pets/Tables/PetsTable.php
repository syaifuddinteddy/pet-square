<?php

namespace App\Filament\Resources\Pets\Tables;

use App\Filament\Resources\Pets\PetResource;
use App\Filament\Resources\Visits\VisitResource;
use App\Models\Pet;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PetsTable
{
    /**
     * The name of the query-string key that Filament uses for table filters.
     * Newer versions use 'filters'. If the "Visits" button opens the list
     * without the pet filter applied, check your browser address bar after
     * choosing a pet in the Visits filter by hand, and change this value
     * (for example to 'tableFilters').
     */
    private const FILTER_KEY = 'filters';

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('owners'))
            // clicking a row opens the read-only detail page
            ->recordUrl(fn (Pet $record) => PetResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('owners.name')->label('Owner(s)')->badge()->searchable(),
                TextColumn::make('owners.phone')->label('Phone')->searchable(),
                TextColumn::make('species')->badge()->toggleable(),
                TextColumn::make('breed')->searchable()->toggleable(),
                TextColumn::make('sex')->badge()->toggleable(),
                TextColumn::make('age'),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordUrl(null)
            ->recordActions([
                ViewAction::make(),

                Action::make('visits')
                    ->label('Visits')
                    ->icon('heroicon-o-clipboard-document-list')
                    ->color('info')
                    ->url(fn (Pet $record) => VisitResource::getUrl('index', [
                        self::FILTER_KEY => ['pet' => ['value' => $record->id]],
                    ])),

                Action::make('new_visit')
                    ->label('New visit')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->url(fn (Pet $record) => VisitResource::getUrl('create', ['pet_id' => $record->id])),

                EditAction::make(),
            ]);
    }
}
