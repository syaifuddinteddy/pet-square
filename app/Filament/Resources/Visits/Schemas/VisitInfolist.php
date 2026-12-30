<?php

namespace App\Filament\Resources\Visits\Schemas;

use App\Filament\Resources\Pets\PetResource;
use App\Models\TreatmentItem;
use App\Models\Visit;
use App\Models\VisitTreatment;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;

class VisitInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Patient')
                ->description('The pet seen during this visit and their owner(s).')
                ->icon(Heroicon::OutlinedHeart)
                ->columns(3)
                ->schema([
                    TextEntry::make('pet.name')
                        ->label('Pet')
                        ->weight(FontWeight::SemiBold)
                        ->url(fn (Visit $record): string => PetResource::getUrl('view', ['record' => $record->pet_id])),

                    TextEntry::make('pet.species')
                        ->label('Species')
                        ->badge()
                        ->formatStateUsing(fn (?string $state): ?string => $state ? ucfirst($state) : null)
                        ->color(fn (?string $state): string => match ($state) {
                            'cat' => 'info',
                            'dog' => 'success',
                            default => 'gray',
                        }),

                    TextEntry::make('pet.breed')
                        ->label('Breed')
                        ->placeholder('—'),

                    TextEntry::make('pet.sex')
                        ->label('Sex')
                        ->badge()
                        ->formatStateUsing(fn (?string $state): ?string => $state ? ucfirst($state) : null)
                        ->color(fn (?string $state): string => match ($state) {
                            'male' => 'info',
                            'female' => 'warning',
                            default => 'gray',
                        }),

                    TextEntry::make('pet.age')
                        ->label('Age')
                        ->placeholder('Unknown'),

                    TextEntry::make('pet.owners.name')
                        ->label('Owner(s)')
                        ->badge()
                        ->separator(', ')
                        ->placeholder('No owner linked'),

                    TextEntry::make('pet.owners.phone')
                        ->label('Owner phone')
                        ->icon(Heroicon::OutlinedPhone)
                        ->placeholder('—')
                        ->columnSpan(2),
                ]),

            Section::make('Visit details')
                ->description('When the visit happened and the measurements taken.')
                ->icon(Heroicon::OutlinedClipboardDocumentList)
                ->columns(4)
                ->schema([
                    TextEntry::make('visit_date')
                        ->label('Visit date')
                        ->date('l, d F Y'),

                    TextEntry::make('weight_kg')
                        ->label('Weight')
                        ->formatStateUsing(fn ($state): ?string => filled($state) ? number_format((float) $state, 2).' kg' : null)
                        ->placeholder('—'),

                    TextEntry::make('temperature_c')
                        ->label('Temperature')
                        ->formatStateUsing(fn ($state): ?string => filled($state) ? number_format((float) $state, 1).' °C' : null)
                        ->placeholder('—'),

                    TextEntry::make('next_visit_date')
                        ->label('Next visit')
                        ->date('d M Y')
                        ->placeholder('—')
                        ->badge()
                        ->color(fn (Visit $record): ?string => $record->followUpBadgeColor())
                        ->helperText(fn (Visit $record): ?string => $record->followUpStatus()),
                ]),

            Section::make('Clinical notes')
                ->description('Anamnesis, findings, and diagnosis.')
                ->icon(Heroicon::OutlinedDocumentText)
                ->schema([
                    TextEntry::make('anamnesis')
                        ->label('Anamnesis')
                        ->placeholder('No anamnesis recorded.')
                        ->columnSpanFull(),

                    TextEntry::make('clinical_findings')
                        ->label('Clinical findings')
                        ->placeholder('No clinical findings recorded.')
                        ->columnSpanFull(),

                    TextEntry::make('diagnosis')
                        ->label('Diagnosis')
                        ->placeholder('No diagnosis recorded.')
                        ->columnSpanFull(),
                ]),

            Section::make('Treatment')
                ->description('The original note and the structured medication plan.')
                ->icon(Heroicon::OutlinedBeaker)
                ->schema([
                    TextEntry::make('treatment')
                        ->label('Original treatment note')
                        ->placeholder('No original treatment note recorded.')
                        ->columnSpanFull(),

                    RepeatableEntry::make('treatments')
                        ->label('Structured treatment')
                        ->placeholder('No structured treatment recorded.')
                        ->columns(4)
                        ->columnSpanFull()
                        ->schema([
                            TextEntry::make('kind')
                                ->label('Type')
                                ->badge()
                                ->formatStateUsing(fn (?string $state): string => match ($state) {
                                    'injection' => 'Injection',
                                    'compound' => 'Compound (racikan)',
                                    'single' => 'Single item',
                                    default => 'Treatment',
                                })
                                ->color(fn (?string $state): string => match ($state) {
                                    'injection' => 'warning',
                                    'compound' => 'info',
                                    'single' => 'success',
                                    default => 'gray',
                                }),

                            TextEntry::make('quantity')
                                ->label('Quantity')
                                ->formatStateUsing(fn ($state, VisitTreatment $record): ?string => filled($state)
                                    ? self::formatNumber($state).' '.($record->quantity_unit ?? '')
                                    : null)
                                ->placeholder('—')
                                ->hidden(fn (VisitTreatment $record): bool => $record->kind === 'injection'),

                            TextEntry::make('times_per_day')
                                ->label('Frequency')
                                ->formatStateUsing(fn ($state): ?string => filled($state) ? $state.'× daily' : null)
                                ->placeholder('—')
                                ->hidden(fn (VisitTreatment $record): bool => $record->kind === 'injection'),

                            TextEntry::make('amount_per_dose')
                                ->label('Each time')
                                ->formatStateUsing(fn ($state, VisitTreatment $record): ?string => filled($state)
                                    ? self::formatNumber($state).' '.($record->quantity_unit ?? '')
                                    : null)
                                ->placeholder('—')
                                ->hidden(fn (VisitTreatment $record): bool => $record->kind === 'injection'),

                            RepeatableEntry::make('items')
                                ->label('Drugs')
                                ->placeholder('No drugs listed.')
                                ->table([
                                    TableColumn::make('Drug'),
                                    TableColumn::make('Dose'),
                                ])
                                ->schema([
                                    TextEntry::make('drug.name')
                                        ->label('Drug')
                                        ->weight(FontWeight::Medium),

                                    TextEntry::make('dose_amount')
                                        ->label('Dose')
                                        ->formatStateUsing(fn ($state, TreatmentItem $record): ?string => filled($state)
                                            ? self::formatNumber($state).' '.($record->dose_unit ?? '')
                                            : null)
                                        ->placeholder('—'),
                                ])
                                ->columnSpanFull(),

                            TextEntry::make('duration_days')
                                ->label('Duration')
                                ->formatStateUsing(fn ($state): ?string => filled($state)
                                    ? self::formatNumber($state).' '.((float) $state === 1.0 ? 'day' : 'days')
                                    : null)
                                ->placeholder('—')
                                ->hidden(fn (VisitTreatment $record): bool => $record->kind === 'injection'),

                            TextEntry::make('instructions')
                                ->label('Instructions')
                                ->placeholder('—')
                                ->columnSpanFull(),
                        ]),
                ]),
        ]);
    }

    private static function formatNumber(mixed $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2), '0'), '.');
    }
}
