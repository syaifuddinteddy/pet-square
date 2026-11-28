<?php

namespace App\Filament\Resources\Visits\Schemas;

use App\Models\Pet;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class VisitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('pet_id')
                ->default(fn () => request()->integer('pet_id') ?: null)
                ->label('Pet')
                ->relationship('pet', 'name', modifyQueryUsing: fn ($query) => $query->with('owners'))
                ->getOptionLabelFromRecordUsing(
                    fn (Pet $record) => $record->name.' — '.$record->owners->pluck('name')->join(', ')
                )
                ->searchable()
                ->preload()
                ->required()
                ->columnSpanFull(),

            DatePicker::make('visit_date')->default(now())->required(),

            TextInput::make('weight_kg')
                ->label('Weight')
                ->numeric()->step(0.01)->minValue(0)->suffix('kg'),

            TextInput::make('temperature_c')
                ->label('Temperature')
                ->numeric()->step(0.1)->minValue(30)->maxValue(45)->suffix('°C'),

            DatePicker::make('next_visit_date')->label('Next visit'),

            Textarea::make('anamnesis')->required()->rows(4)->columnSpanFull(),
            Textarea::make('clinical_findings')->rows(4)->columnSpanFull(),
            Textarea::make('diagnosis')->rows(3)->columnSpanFull(),
            Textarea::make('treatment')->label('Treatment / medication')->rows(4)->columnSpanFull(),
        ]);
    }
}
