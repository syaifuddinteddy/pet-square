<?php

// IMPORTANT: keep the `namespace` line that your generated file already has.
// Only replace the `use` lines and the configure() method with the ones below.
namespace App\Filament\Resources\Pets\Schemas;

use App\Models\Owner;
use App\Models\Pet;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class PetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Pet name')
                ->required()
                ->maxLength(255),

            Select::make('owners')
                ->label('Owner(s)')
                ->relationship('owners', 'name')
                ->multiple()
                ->preload()
                ->searchable(['name', 'phone'])
                ->getOptionLabelFromRecordUsing(
                    fn (Owner $record) => $record->name.($record->phone ? " ({$record->phone})" : '')
                )
                ->required()
                ->createOptionForm([
                    TextInput::make('name')->required()->maxLength(255),
                    TextInput::make('phone')->tel()->maxLength(30),
                    Textarea::make('address'),
                ])
                ->columnSpanFull(),

            Select::make('species')
                ->options(['cat' => 'Cat', 'dog' => 'Dog', 'other' => 'Other'])
                ->default('cat')
                ->required(),

            TextInput::make('breed')->maxLength(255),

            Select::make('sex')
                ->options(['male' => 'Male', 'female' => 'Female', 'unknown' => 'Unknown'])
                ->default('unknown')
                ->required(),

            Toggle::make('is_neutered')->label('Neutered'),

            // Helper: the owner says "about 2 years and 3 months"
            TextInput::make('age_years')
                ->hiddenOn('view')
                ->label('Estimated age: years')
                ->numeric()->minValue(0)->maxValue(40)
                ->dehydrated(false) // not saved, only used to calculate birth_date
                ->live(onBlur: true)
                ->afterStateUpdated(fn (Get $get, Set $set) => self::fillBirthDate($get, $set)),

            TextInput::make('age_months')
                ->hiddenOn('view')
                ->label('Estimated age: months')
                ->numeric()->minValue(0)->maxValue(11)
                ->dehydrated(false)
                ->live(onBlur: true)
                ->afterStateUpdated(fn (Get $get, Set $set) => self::fillBirthDate($get, $set)),

            DatePicker::make('birth_date')
                ->maxDate(now())
                ->helperText('Fill the estimated age above if the owner does not know the exact date.'),

            Toggle::make('birth_date_estimated')
                ->label('Birth date is an estimate'),
        ]);
    }

    private static function fillBirthDate(Get $get, Set $set): void
    {
        $years = (int) $get('age_years');
        $months = (int) $get('age_months');

        if ($years === 0 && $months === 0) {
            return;
        }

        $set('birth_date', Pet::birthDateFromAge($years, $months)->toDateString());
        $set('birth_date_estimated', true);
    }
}