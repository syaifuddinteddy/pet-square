<?php

namespace App\Filament\Resources\Owners\Schemas;

use App\Models\Owner;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;

class OwnerInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Owner details')
                ->description('Contact information for this owner.')
                ->icon(Heroicon::OutlinedUser)
                ->columns(2)
                ->schema([
                    TextEntry::make('name')
                        ->label('Name')
                        ->weight(FontWeight::SemiBold),

                    TextEntry::make('phone')
                        ->label('Phone')
                        ->icon(Heroicon::OutlinedPhone)
                        ->placeholder('—'),

                    TextEntry::make('pets_count')
                        ->label('Pets')
                        ->state(fn (Owner $record): int => $record->pets()->count()),

                    TextEntry::make('address')
                        ->label('Address')
                        ->placeholder('—')
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
