<?php

namespace App\Filament\Resources\Owners\RelationManagers;

use App\Filament\Resources\Pets\PetResource;
use App\Models\Pet;
use Filament\Actions\Action;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PetsRelationManager extends RelationManager
{
    protected static string $relationship = 'pets';

    protected static ?string $title = 'Pets';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('visits'))
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),

                TextColumn::make('species')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): ?string => $state ? ucfirst($state) : null)
                    ->color(fn (?string $state): string => match ($state) {
                        'cat' => 'info',
                        'dog' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('breed')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('sex')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): ?string => $state ? ucfirst($state) : null)
                    ->color(fn (?string $state): string => match ($state) {
                        'male' => 'info',
                        'female' => 'warning',
                        default => 'gray',
                    })
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('age')
                    ->placeholder('Unknown'),

                TextColumn::make('visits_count')
                    ->label('Visits')
                    ->badge()
                    ->color('primary'),

                IconColumn::make('pivot.is_primary')
                    ->label('Primary')
                    ->boolean()
                    ->toggleable(),
            ])
            ->headerActions([
                AttachAction::make()
                    ->preloadRecordSelect()
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        Toggle::make('is_primary')
                            ->label('Primary contact'),
                    ]),
            ])
            ->emptyStateHeading('No pets linked yet')
            ->emptyStateDescription('Attach an existing pet or add a new pet for this owner.')
            ->emptyStateIcon(Heroicon::OutlinedHeart)
            ->emptyStateActions([
                Action::make('createPet')
                    ->label('Add pet')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(fn (): string => PetResource::getUrl('create', [
                        'owner_id' => $this->getOwnerRecord()->getKey(),
                    ])),
            ])
            ->recordUrl(fn (Pet $record) => PetResource::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make()
                    ->url(fn (Pet $record) => PetResource::getUrl('view', ['record' => $record])),

                DetachAction::make(),
            ]);
    }
}
