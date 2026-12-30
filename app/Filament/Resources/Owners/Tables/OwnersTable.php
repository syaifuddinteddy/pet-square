<?php

namespace App\Filament\Resources\Owners\Tables;

use App\Filament\Resources\Owners\OwnerResource;
use App\Models\Owner;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OwnersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('pets')->withCount('pets'))
            ->recordUrl(fn (Owner $record) => OwnerResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),

                TextColumn::make('phone')
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('pets_count')
                    ->label('Pets')
                    ->badge()
                    ->color('primary')
                    ->sortable(),

                TextColumn::make('pets.name')
                    ->label('Pet names')
                    ->badge()
                    ->separator(', ')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('address')
                    ->limit(50)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->emptyStateHeading('No owners yet')
            ->emptyStateDescription('Add an owner to link them to a pet and keep contact details handy.')
            ->emptyStateIcon(Heroicon::OutlinedUserGroup)
            ->emptyStateActions([
                Action::make('create')
                    ->label('Add owner')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(OwnerResource::getUrl('create')),
            ])
            ->recordActions([
                ViewAction::make()
                    ->url(fn (Owner $record) => OwnerResource::getUrl('view', ['record' => $record])),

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
