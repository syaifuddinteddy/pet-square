<?php

namespace App\Filament\Resources\Pets\Tables;

use App\Filament\Resources\Pets\PetResource;
use App\Filament\Resources\Visits\VisitResource;
use App\Models\Pet;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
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
            ->modifyQueryUsing(fn (Builder $query) => $query->with('owners')->withCount('visits'))
            // clicking a row opens the read-only detail page
            ->recordUrl(fn (Pet $record) => PetResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),

                TextColumn::make('owners.name')
                    ->label('Owner(s)')
                    ->badge()
                    ->searchable(),

                TextColumn::make('owners.phone')
                    ->label('Phone')
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('species')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): ?string => $state ? ucfirst($state) : null)
                    ->color(fn (?string $state): string => match ($state) {
                        'cat' => 'info',
                        'dog' => 'success',
                        'other' => 'gray',
                        default => 'gray',
                    })
                    ->toggleable(),

                TextColumn::make('breed')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('sex')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): ?string => $state ? ucfirst($state) : null)
                    ->color(fn (?string $state): string => match ($state) {
                        'male' => 'info',
                        'female' => 'warning',
                        'unknown' => 'gray',
                        default => 'gray',
                    })
                    ->toggleable(),

                TextColumn::make('age')
                    ->placeholder('Unknown'),

                TextColumn::make('visits_count')
                    ->label('Visits')
                    ->badge()
                    ->color('primary')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('species')
                    ->options([
                        'cat' => 'Cat',
                        'dog' => 'Dog',
                        'other' => 'Other',
                    ]),

                SelectFilter::make('sex')
                    ->options([
                        'male' => 'Male',
                        'female' => 'Female',
                        'unknown' => 'Unknown',
                    ]),

                SelectFilter::make('owners')
                    ->label('Owner')
                    ->relationship('owners', 'name')
                    ->searchable()
                    ->preload(),

                TrashedFilter::make(),
            ])
            ->emptyStateHeading('No pets yet')
            ->emptyStateDescription('Add a pet and link it to an owner to start keeping visit history.')
            ->emptyStateIcon(Heroicon::OutlinedHeart)
            ->emptyStateActions([
                Action::make('create')
                    ->label('Add pet')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(PetResource::getUrl('create')),
            ])
            ->recordActions([
                ViewAction::make()
                    ->url(fn (Pet $record) => PetResource::getUrl('view', ['record' => $record])),

                EditAction::make(),

                ActionGroup::make([
                    Action::make('visits')
                        ->label('Visits')
                        ->icon(Heroicon::OutlinedClipboardDocumentList)
                        ->color('info')
                        ->url(fn (Pet $record) => VisitResource::getUrl('index', [
                            self::FILTER_KEY => ['pet' => ['value' => $record->id]],
                        ])),

                    Action::make('new_visit')
                        ->label('New visit')
                        ->icon(Heroicon::OutlinedPlusCircle)
                        ->color('success')
                        ->url(fn (Pet $record) => VisitResource::getUrl('create', ['pet_id' => $record->id])),

                    DeleteAction::make(),
                ]),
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
