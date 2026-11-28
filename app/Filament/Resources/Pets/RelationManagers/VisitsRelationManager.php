<?php

namespace App\Filament\Resources\Pets\RelationManagers;

use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class VisitsRelationManager extends RelationManager
{
    protected static string $relationship = 'visits';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('visit_date')
                ->default(now())
                ->required(),

            TextInput::make('weight_kg')
                ->label('Weight')
                ->numeric()->step(0.01)->minValue(0)->suffix('kg'),

            TextInput::make('temperature_c')
                ->label('Temperature')
                ->numeric()->step(0.1)->minValue(30)->maxValue(45)->suffix('°C'),

            DatePicker::make('next_visit_date')
                ->label('Next visit'),

            Textarea::make('anamnesis')->required()->rows(4)->columnSpanFull(),
            Textarea::make('clinical_findings')->rows(4)->columnSpanFull(),
            Textarea::make('diagnosis')->rows(3)->columnSpanFull(),
            Textarea::make('treatment')->label('Treatment / medication')->rows(4)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('visit_date')
            ->defaultSort('visit_date', 'desc')
            ->columns([
                TextColumn::make('visit_date')->date('d M Y')->sortable(),
                TextColumn::make('weight_kg')->label('Weight (kg)'),
                TextColumn::make('temperature_c')->label('Temp (°C)'),
                TextColumn::make('diagnosis')->limit(40)->searchable(),
                TextColumn::make('treatment')->limit(40)->toggleable(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
