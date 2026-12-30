<?php

namespace App\Filament\Resources\Pets\Schemas;

use App\Filament\Resources\Owners\OwnerResource;
use App\Models\Owner;
use App\Models\Pet;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;

class PetInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pet')
                ->description('Profile and patient details.')
                ->icon(Heroicon::OutlinedHeart)
                ->columns(3)
                ->schema([
                    TextEntry::make('name')
                        ->label('Pet name')
                        ->weight(FontWeight::SemiBold),

                    TextEntry::make('species')
                        ->label('Species')
                        ->badge()
                        ->formatStateUsing(fn (?string $state): ?string => $state ? ucfirst($state) : null)
                        ->color(fn (?string $state): string => match ($state) {
                            'cat' => 'info',
                            'dog' => 'success',
                            'other' => 'gray',
                            default => 'gray',
                        }),

                    TextEntry::make('breed')
                        ->label('Breed')
                        ->placeholder('—'),

                    TextEntry::make('sex')
                        ->label('Sex')
                        ->badge()
                        ->formatStateUsing(fn (?string $state): ?string => $state ? ucfirst($state) : null)
                        ->color(fn (?string $state): string => match ($state) {
                            'male' => 'info',
                            'female' => 'warning',
                            'unknown' => 'gray',
                            default => 'gray',
                        }),

                    TextEntry::make('age')
                        ->label('Age')
                        ->placeholder('Unknown'),

                    TextEntry::make('birth_date')
                        ->label('Birth date')
                        ->formatStateUsing(fn ($state, Pet $record): ?string => $record->birth_date
                            ? ($record->birth_date_estimated ? '~' : '').$record->birth_date->format('d M Y')
                            : null)
                        ->placeholder('Unknown'),

                    IconEntry::make('is_neutered')
                        ->label('Neutered')
                        ->boolean(),
                ]),

            Section::make('Visit summary')
                ->description('A quick overview of this pet’s visits.')
                ->icon(Heroicon::OutlinedClipboardDocumentList)
                ->columns(3)
                ->schema([
                    TextEntry::make('visits_count')
                        ->label('Total visits')
                        ->state(fn (Pet $record): int => $record->visits()->count()),

                    TextEntry::make('last_visit')
                        ->label('Last visit')
                        ->state(fn (Pet $record) => $record->visits()->first()?->visit_date)
                        ->date('d M Y')
                        ->placeholder('No visits yet'),

                    TextEntry::make('next_visit')
                        ->label('Next visit')
                        ->state(fn (Pet $record) => $record->visits()
                            ->whereDate('next_visit_date', '>=', today())
                            ->orderBy('next_visit_date')
                            ->value('next_visit_date'))
                        ->date('d M Y')
                        ->placeholder('Not scheduled'),
                ]),

            Section::make('Owner(s)')
                ->description('People linked to this pet.')
                ->icon(Heroicon::OutlinedUserGroup)
                ->schema([
                    RepeatableEntry::make('owners')
                        ->label('Owners')
                        ->placeholder('No owner linked yet.')
                        ->columns(4)
                        ->schema([
                            TextEntry::make('name')
                                ->weight(FontWeight::Medium)
                                ->url(fn (Owner $record): string => OwnerResource::getUrl('view', ['record' => $record])),

                            TextEntry::make('phone')
                                ->icon(Heroicon::OutlinedPhone)
                                ->placeholder('—'),

                            TextEntry::make('address')
                                ->placeholder('—'),

                            TextEntry::make('pivot.is_primary')
                                ->label('Primary contact')
                                ->badge()
                                ->formatStateUsing(fn ($state): string => $state ? 'Primary' : 'Secondary')
                                ->color(fn ($state): string => $state ? 'primary' : 'gray'),
                        ]),
                ]),
        ]);
    }
}
