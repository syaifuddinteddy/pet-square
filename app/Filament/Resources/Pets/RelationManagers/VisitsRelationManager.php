<?php

namespace App\Filament\Resources\Pets\RelationManagers;

use App\Filament\Resources\Visits\Schemas\VisitForm;
use App\Filament\Resources\Visits\VisitResource;
use App\Models\Visit;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VisitsRelationManager extends RelationManager
{
    protected static string $relationship = 'visits';

    protected static ?string $title = 'Visit history';

    public function form(Schema $schema): Schema
    {
        return $schema->components(VisitForm::sections(includePet: false));
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('visit_date')
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('treatments'))
            ->defaultSort('visit_date', 'desc')
            ->columns([
                TextColumn::make('visit_date')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('weight_kg')
                    ->label('Weight (kg)')
                    ->placeholder('—'),

                TextColumn::make('temperature_c')
                    ->label('Temp (°C)')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('diagnosis')
                    ->limit(40)
                    ->searchable(),

                TextColumn::make('treatments_count')
                    ->label('Treatments')
                    ->badge()
                    ->color('primary'),

                TextColumn::make('treatment')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('next_visit_date')
                    ->date('d M Y')
                    ->label('Next visit')
                    ->placeholder('—')
                    ->badge()
                    ->color(fn (Visit $record): ?string => $record->followUpBadgeColor())
                    ->description(fn (Visit $record): ?string => $record->followUpStatus()),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('New visit'),
            ])
            ->emptyStateHeading('No visits yet')
            ->emptyStateDescription('Record this pet’s first visit to start the history.')
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentList)
            ->emptyStateActions([
                CreateAction::make()
                    ->label('New visit'),
            ])
            ->recordUrl(fn (Visit $record) => VisitResource::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make()
                    ->url(fn (Visit $record) => VisitResource::getUrl('view', ['record' => $record])),

                EditAction::make(),

                DeleteAction::make(),
            ]);
    }
}
