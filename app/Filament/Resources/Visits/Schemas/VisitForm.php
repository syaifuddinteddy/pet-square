<?php

namespace App\Filament\Resources\Visits\Schemas;

use App\Models\Pet;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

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
        return $schema->components(self::sections());
    }

    /**
     * @return array<int, Section>
     */
    public static function sections(bool $includePet = true): array
    {
        return [
            Section::make('Visit details')
                ->description('Who was seen and the measurements taken.')
                ->icon(Heroicon::OutlinedClipboardDocumentList)
                ->columns(2)
                ->schema([
                    ...($includePet ? [
                        Select::make('pet_id')
                            ->label('Pet')
                            ->relationship('pet', 'name', modifyQueryUsing: fn ($query) => $query->with('owners'))
                            ->getOptionLabelFromRecordUsing(
                                fn (Pet $record) => $record->name.($record->owners->isNotEmpty() ? ' — '.$record->owners->pluck('name')->join(', ') : '')
                            )
                            ->searchable()
                            ->preload()
                            ->live()
                            ->required()
                            ->default(fn () => request()->integer('pet_id') ?: null)
                            ->helperText(fn (Get $get): string => self::petContextHelper($get('pet_id')))
                            ->columnSpanFull(),
                    ] : []),

                    ...self::visitDetailFields(),
                ]),

            Section::make('Clinical notes')
                ->description('Anamnesis, findings, and diagnosis.')
                ->icon(Heroicon::OutlinedDocumentText)
                ->schema(self::clinicalNoteFields()),

            Section::make('Treatment')
                ->description('Keep the original note and add a structured version when useful.')
                ->icon(Heroicon::OutlinedBeaker)
                ->schema(self::treatmentFields()),
        ];
    }

    /**
     * @return array<int, DatePicker|TextInput>
     */
    public static function visitDetailFields(): array
    {
        return [
            DatePicker::make('visit_date')
                ->label('Visit date')
                ->default(now())
                ->maxDate(today())
                ->helperText('When the consultation took place.')
                ->required(),

            TextInput::make('weight_kg')
                ->label('Weight')
                ->numeric()->step(0.01)->minValue(0)->suffix('kg')
                ->placeholder('4.25'),

            TextInput::make('temperature_c')
                ->label('Temperature')
                ->numeric()->step(0.1)->minValue(30)->maxValue(45)->suffix('°C')
                ->placeholder('38.6'),

            DatePicker::make('next_visit_date')
                ->label('Next visit')
                ->minDate(fn (Get $get) => $get('visit_date'))
                ->helperText('Optional follow-up. Overdue and upcoming visits appear on the clinic overview.'),
        ];
    }

    /**
     * @return array<int, Textarea>
     */
    public static function clinicalNoteFields(): array
    {
        return [
            Textarea::make('anamnesis')
                ->label('Anamnesis')
                ->placeholder('Owner’s complaint and history, e.g. not eating for two days')
                ->required()
                ->rows(4)
                ->columnSpanFull(),

            Textarea::make('clinical_findings')
                ->label('Clinical findings')
                ->placeholder('Physical exam findings, e.g. mild dehydration')
                ->rows(4)
                ->columnSpanFull(),

            Textarea::make('diagnosis')
                ->label('Diagnosis')
                ->placeholder('Assessment or diagnosis')
                ->rows(3)
                ->columnSpanFull(),
        ];
    }

    /**
     * @return array<int, Textarea|Repeater>
     */
    public static function treatmentFields(): array
    {
        return [
            // The original note stays exactly as the vet wrote it
            Textarea::make('treatment')
                ->label('Treatment / medication (original note)')
                ->placeholder('e.g. Amoxicillin 10 cap, 1 cap twice daily for 5 days')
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
                ->itemLabel(fn (array $state): ?string => self::treatmentItemLabel($state))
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
                        ->placeholder('10')
                        ->visible(fn (Get $get) => $get('kind') !== 'injection'),

                    Select::make('quantity_unit')
                        ->label('Unit')
                        ->options(self::QUANTITY_UNITS)
                        ->visible(fn (Get $get) => $get('kind') !== 'injection'),

                    TextInput::make('times_per_day')
                        ->label('Times per day')
                        ->numeric()->minValue(1)->maxValue(12)->suffix('× daily')
                        ->placeholder('2')
                        ->visible(fn (Get $get) => $get('kind') !== 'injection'),

                    TextInput::make('amount_per_dose')
                        ->label('Amount each time')
                        ->numeric()->minValue(0)->default(1)
                        ->placeholder('1')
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
        ];
    }

    private static function petContextHelper(mixed $petId): string
    {
        if (blank($petId)) {
            return 'Search by pet name. Owner names are shown to tell pets apart.';
        }

        $pet = Pet::query()->with('owners')->find($petId);

        if (! $pet) {
            return 'Search by pet name. Owner names are shown to tell pets apart.';
        }

        $owners = $pet->owners
            ->map(fn ($owner): string => $owner->name.($owner->phone ? " ({$owner->phone})" : ''))
            ->join(', ');

        return $owners
            ? "Owner: {$owners}"
            : 'No owner linked yet. Link an owner from the pet page.';
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private static function treatmentItemLabel(array $state): string
    {
        $kind = match ($state['kind'] ?? null) {
            'injection' => 'Injection',
            'compound' => 'Compound (racikan)',
            'single' => 'Single item',
            default => 'Treatment',
        };

        if (($state['kind'] ?? null) === 'injection') {
            return $kind;
        }

        $details = [];

        if (filled($state['quantity'] ?? null)) {
            $unit = $state['quantity_unit'] ?? '';
            $details[] = trim(self::formatNumber($state['quantity']).' '.$unit);
        }

        if (filled($state['times_per_day'] ?? null)) {
            $details[] = $state['times_per_day'].'× daily';
        }

        return $details ? $kind.' — '.implode(' · ', $details) : $kind;
    }

    private static function formatNumber(mixed $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2), '0'), '.');
    }
}
