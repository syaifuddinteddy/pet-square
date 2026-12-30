<?php

namespace App\Filament\Resources\Pets\Schemas;

use App\Models\Owner;
use App\Models\Pet;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class PetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pet details')
                ->description('Identity and basic profile for this patient.')
                ->icon(Heroicon::OutlinedHeart)
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Pet name')
                        ->required()
                        ->maxLength(255)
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
                ]),

            Section::make('Owner(s)')
                ->description('People who can be contacted about this pet.')
                ->icon(Heroicon::OutlinedUserGroup)
                ->schema([
                    Select::make('owners')
                        ->label('Owner(s)')
                        ->relationship('owners', 'name')
                        ->multiple()
                        ->preload()
                        ->searchable(['name', 'phone'])
                        ->default(function (): array {
                            $ownerId = request()->integer('owner_id');

                            if (! $ownerId || ! Owner::query()->whereKey($ownerId)->exists()) {
                                return [];
                            }

                            return [$ownerId];
                        })
                        ->getOptionLabelFromRecordUsing(
                            fn (Owner $record) => $record->name.($record->phone ? " ({$record->phone})" : '')
                        )
                        ->required()
                        ->createOptionForm([
                            TextInput::make('name')->required()->maxLength(255),
                            TextInput::make('phone')->tel()->maxLength(30),
                            Textarea::make('address')->maxLength(1000),
                        ]),
                ]),

            Section::make('Age & birth date')
                ->description('Enter an exact date, or estimate the age to recalculate the birth date.')
                ->icon(Heroicon::OutlinedCalendar)
                ->columns(2)
                ->schema([
                    DatePicker::make('birth_date')
                        ->maxDate(now())
                        ->helperText('Pick the exact date, or leave it to be filled from an estimated age.'),

                    Toggle::make('birth_date_estimated')
                        ->label('Birth date is an estimate'),

                    // Helper: the owner says "about 2 years and 3 months"
                    TextInput::make('age_years')
                        ->hiddenOn('view')
                        ->label('Estimated age: years')
                        ->helperText('Optional. Used to fill the birth date from an estimate.')
                        ->numeric()->minValue(0)->maxValue(40)
                        ->dehydrated(false) // not saved, only used to calculate birth_date
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (Get $get, Set $set) => self::fillBirthDate($get, $set)),

                    TextInput::make('age_months')
                        ->hiddenOn('view')
                        ->label('Estimated age: months')
                        ->helperText('Combine with years when the owner knows both.')
                        ->numeric()->minValue(0)->maxValue(11)
                        ->dehydrated(false) // not saved, only used to calculate birth_date
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (Get $get, Set $set) => self::fillBirthDate($get, $set)),
                ]),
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
