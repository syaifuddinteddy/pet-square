<?php

// Replace your Visits/Schemas/VisitForm.php with this file.
// Keep the `namespace` line of your generated file.
namespace App\Filament\Resources\Visits\Schemas;

use App\Models\Pet;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class VisitForm
{
    private const QUANTITY_UNITS = [
        'cap' => 'cap (capsule)', 'tab' => 'tab (tablet)', 'bks' => 'bks (sachet)',
        'ml' => 'ml', 'btl' => 'bottle', 'pcs' => 'pcs',
    ];

    private const DOSE_UNITS = [
        'mg' => 'mg', 'mcg' => 'mcg', 'g' => 'g', 'ml' => 'ml',
        'tab' => 'tab', 'cap' => 'cap', 'bks' => 'bks', 'drop' => 'drop', 'IU' => 'IU',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('pet_id')
                ->label('Pet')
                ->relationship('pet', 'name', modifyQueryUsing: fn ($query) => $query->with('owners'))
                ->getOptionLabelFromRecordUsing(
                    fn (Pet $record) => $record->name.' — '.$record->owners->pluck('name')->join(', ')
                )
                ->searchable()
                ->preload()
                ->required()
                ->default(fn () => request()->integer('pet_id') ?: null)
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

            // The original note stays exactly as the vet wrote it
            Textarea::make('treatment')
                ->label('Treatment / medication (original note)')
                ->rows(6)
                ->columnSpanFull(),

            // Structured version, entered by looking at the note above
            Repeater::make('treatments')
                ->label('Structured treatment (optional)')
                ->relationship()
                ->orderColumn('sort_order')
                ->defaultItems(0)
                ->addActionLabel('Add treatment')
                ->collapsible()
                ->itemLabel(fn (array $state): ?string => match ($state['kind'] ?? null) {
                    'injection' => 'Injection',
                    'compound' => 'Compound (racikan)',
                    'single' => 'Single item',
                    default => 'Treatment',
                })
                ->columns(4)
                ->columnSpanFull()
                ->schema([
                    Select::make('kind')
                        ->options([
                            'injection' => 'Injection',
                            'compound' => 'Compound (racikan)',
                            'single' => 'Single item',
                        ])
                        ->default('compound')
                        ->required()
                        ->live()
                        ->columnSpan(2),

                    // "10 cap / s2dd" = quantity 10, unit cap, 2 times a day, 1 cap per time
                    TextInput::make('quantity')
                        ->numeric()->minValue(0)
                        ->visible(fn (Get $get) => $get('kind') !== 'injection'),

                    Select::make('quantity_unit')
                        ->label('Unit')
                        ->options(self::QUANTITY_UNITS)
                        ->visible(fn (Get $get) => $get('kind') !== 'injection'),

                    TextInput::make('times_per_day')
                        ->label('Times per day')
                        ->numeric()->minValue(1)->maxValue(12)->suffix('× daily')
                        ->visible(fn (Get $get) => $get('kind') !== 'injection'),

                    TextInput::make('amount_per_dose')
                        ->label('Amount each time')
                        ->numeric()->minValue(0)->default(1)
                        ->helperText('Same unit as above, e.g. 1 cap each time')
                        ->visible(fn (Get $get) => $get('kind') !== 'injection'),

                    Textarea::make('instructions')
                        ->rows(2)
                        ->placeholder('Optional, e.g. after meals')
                        ->columnSpan(2)
                        ->visible(fn (Get $get) => $get('kind') !== 'injection'),

                    Repeater::make('items')
                        ->label('Drugs')
                        ->relationship()
                        ->orderColumn('sort_order')
                        ->defaultItems(1)
                        ->minItems(1)
                        ->addActionLabel('Add drug')
                        ->columns(3)
                        ->columnSpanFull()
                        ->schema([
                            Select::make('drug_id')
                                ->label('Drug')
                                ->relationship('drug', 'name')
                                ->searchable()
                                ->preload()
                                ->required()
                                ->createOptionForm([
                                    TextInput::make('name')->required()->maxLength(255)
                                        ->unique(table: 'drugs', column: 'name'),
                                ]),

                            TextInput::make('dose_amount')
                                ->label('Dose')
                                ->numeric()->step(0.01)->minValue(0),

                            Select::make('dose_unit')
                                ->label('Dose unit')
                                ->options(self::DOSE_UNITS),
                        ]),
                ]),
        ]);
    }
}
