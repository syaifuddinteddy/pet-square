<?php

namespace App\Filament\Resources\Owners\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class OwnerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Owner details')
                ->description('Contact information for this owner.')
                ->icon(Heroicon::OutlinedUser)
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(255),

                    TextInput::make('phone')
                        ->tel()
                        ->maxLength(30),

                    Textarea::make('address')
                        ->maxLength(1000)
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
