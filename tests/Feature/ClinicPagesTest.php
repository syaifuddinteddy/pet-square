<?php

use App\Filament\Resources\Owners\Pages\EditOwner;
use App\Filament\Resources\Owners\Pages\ViewOwner;
use App\Filament\Resources\Owners\RelationManagers\PetsRelationManager;
use App\Filament\Resources\Pets\Pages\CreatePet;
use App\Filament\Resources\Pets\Pages\EditPet;
use App\Filament\Resources\Pets\Pages\ListPets;
use App\Filament\Resources\Pets\Pages\ViewPet;
use App\Filament\Resources\Pets\PetResource;
use App\Filament\Resources\Pets\RelationManagers\VisitsRelationManager;
use App\Filament\Resources\Visits\Pages\CreateVisit;
use App\Filament\Resources\Visits\Pages\ListVisits;
use App\Filament\Resources\Visits\Pages\ViewVisit;
use App\Filament\Resources\Visits\VisitResource;
use App\Filament\Widgets\ClinicStatsOverview;
use App\Filament\Widgets\TodayVisitsTable;
use App\Filament\Widgets\UpcomingFollowUpsTable;
use App\Models\Drug;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\User;
use App\Models\Visit;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\GlobalSearch\Providers\DefaultGlobalSearchProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function createClinicRecords(): array
{
    $owner = Owner::create([
        'name' => 'Budi Santoso',
        'phone' => '08123456789',
        'address' => 'Jl. Merdeka No. 1',
    ]);

    $pet = Pet::create([
        'name' => 'Milo',
        'species' => 'cat',
        'breed' => 'Domestic shorthair',
        'sex' => 'male',
        'birth_date' => now()->subYears(2)->subMonths(3),
    ]);

    $pet->owners()->attach($owner->id, ['is_primary' => true]);

    $visit = Visit::create([
        'pet_id' => $pet->id,
        'visit_date' => today(),
        'weight_kg' => 4.25,
        'temperature_c' => 38.6,
        'anamnesis' => 'Not eating for two days',
        'clinical_findings' => 'Mild dehydration',
        'diagnosis' => 'Gastritis',
        'treatment' => 'Amoxicillin 10 cap, 1 cap twice daily for 5 days',
        'next_visit_date' => today()->addDays(5),
    ]);

    $drug = Drug::create(['name' => 'Amoxicillin', 'default_unit' => 'mg']);

    $treatment = $visit->treatments()->create([
        'kind' => 'compound',
        'quantity' => 10,
        'quantity_unit' => 'cap',
        'times_per_day' => 2,
        'amount_per_dose' => 1,
        'instructions' => 'After meals',
        'sort_order' => 0,
    ]);

    $treatment->items()->create([
        'drug_id' => $drug->id,
        'dose_amount' => 500,
        'dose_unit' => 'mg',
        'sort_order' => 0,
    ]);

    return compact('owner', 'pet', 'visit', 'drug', 'treatment');
}

test('the visit view page shows patient details and structured treatment', function () {
    $user = User::factory()->create();
    ['visit' => $visit] = createClinicRecords();

    $this->actingAs($user)
        ->get("/pet-square/visits/{$visit->id}")
        ->assertOk()
        ->assertSee('Milo')
        ->assertSee('Budi Santoso')
        ->assertSee('Gastritis')
        ->assertSee('Amoxicillin')
        ->assertSee('500 mg')
        ->assertSee('After meals')
        ->assertSee('5 days');
});

test('the pet view page shows profile and visit history relation manager', function () {
    $user = User::factory()->create();
    ['pet' => $pet, 'owner' => $owner] = createClinicRecords();

    $this->actingAs($user)
        ->get("/pet-square/pets/{$pet->id}")
        ->assertOk()
        ->assertSee('Milo')
        ->assertSee('Domestic shorthair')
        ->assertSee('Budi Santoso');

    Livewire::actingAs($user)
        ->test(VisitsRelationManager::class, [
            'ownerRecord' => $pet,
            'pageClass' => ViewPet::class,
        ])
        ->assertCanSeeTableRecords([Visit::first()])
        ->assertSee('Gastritis');
});

test('the owner view page shows contact details and pets relation manager', function () {
    $user = User::factory()->create();
    ['pet' => $pet, 'owner' => $owner] = createClinicRecords();

    $this->actingAs($user)
        ->get("/pet-square/owners/{$owner->id}")
        ->assertOk()
        ->assertSee('Budi Santoso')
        ->assertSee('08123456789')
        ->assertSee('Jl. Merdeka No. 1');

    Livewire::actingAs($user)
        ->test(PetsRelationManager::class, [
            'ownerRecord' => $owner,
            'pageClass' => ViewOwner::class,
        ])
        ->assertCanSeeTableRecords([$pet])
        ->assertSee('Milo');
});

test('the dashboard shows clinic stats and visit tables', function () {
    $user = User::factory()->create();
    ['visit' => $visit] = createClinicRecords();

    $this->actingAs($user)
        ->get('/pet-square')
        ->assertOk()
        ->assertSee('Clinic overview')
        ->assertSee("Today's visits");

    Livewire::actingAs($user)
        ->test(ClinicStatsOverview::class)
        ->assertSee("Today's visits")
        ->assertSee('Follow-ups due')
        ->assertSee('Pets')
        ->assertSee('Owners');

    Livewire::actingAs($user)
        ->test(TodayVisitsTable::class)
        ->assertCanSeeTableRecords([$visit])
        ->assertSee('Milo');

    Livewire::actingAs($user)
        ->test(UpcomingFollowUpsTable::class)
        ->assertCanSeeTableRecords([$visit])
        ->assertSee('Milo');
});

test('visit list filters by today and shows empty state', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/pet-square/visits')
        ->assertOk()
        ->assertSee('No visits found');

    ['visit' => $visit] = createClinicRecords();

    $this->actingAs($user)
        ->get('/pet-square/visits?filters[today][isActive]=1')
        ->assertOk()
        ->assertSee('Milo');
});

test('create and edit pages render for visits, pets, and owners', function () {
    $user = User::factory()->create();
    ['visit' => $visit, 'pet' => $pet, 'owner' => $owner] = createClinicRecords();

    foreach ([
        '/pet-square/visits/create',
        "/pet-square/visits/{$visit->id}/edit",
        '/pet-square/pets/create',
        "/pet-square/pets/{$pet->id}/edit",
        '/pet-square/owners/create',
        "/pet-square/owners/{$owner->id}/edit",
    ] as $url) {
        $this->actingAs($user)->get($url)->assertOk();
    }
});

test('a visit with structured treatment can be created from the visit page', function () {
    $user = User::factory()->create();
    ['pet' => $pet, 'drug' => $drug] = createClinicRecords();

    Livewire::actingAs($user)
        ->test(CreateVisit::class)
        ->fillForm([
            'pet_id' => $pet->id,
            'visit_date' => today()->toDateString(),
            'anamnesis' => 'Vomiting',
            'diagnosis' => 'Gastritis',
            'treatment' => 'Amoxicillin 10 cap',
            'treatments' => [
                [
                    'kind' => 'compound',
                    'quantity' => 10,
                    'quantity_unit' => 'cap',
                    'times_per_day' => 2,
                    'amount_per_dose' => 1,
                    'instructions' => 'After meals',
                    'items' => [
                        [
                            'drug_id' => $drug->id,
                            'dose_amount' => 500,
                            'dose_unit' => 'mg',
                        ],
                    ],
                ],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $visit = Visit::query()->latest('id')->first();

    expect($visit->treatments)->toHaveCount(1)
        ->and($visit->treatments->first()->items)->toHaveCount(1)
        ->and($visit->treatments->first()->items->first()->drug_id)->toBe($drug->id);
});

test('a visit can be created from the pet visit history relation manager', function () {
    $user = User::factory()->create();
    ['pet' => $pet] = createClinicRecords();

    Livewire::actingAs($user)
        ->test(VisitsRelationManager::class, [
            'ownerRecord' => $pet,
            'pageClass' => EditPet::class,
        ])
        ->callAction(TestAction::make('create')->table(), data: [
            'visit_date' => today()->toDateString(),
            'anamnesis' => 'Annual check-up',
            'diagnosis' => 'Healthy',
        ])
        ->assertHasNoFormErrors();

    $newVisit = Visit::query()->latest('id')->first();

    expect($newVisit)
        ->not->toBeNull()
        ->pet_id->toBe($pet->id)
        ->anamnesis->toBe('Annual check-up');
});

test('a pet can be attached to an owner with a primary flag', function () {
    $user = User::factory()->create();
    ['owner' => $owner] = createClinicRecords();
    $otherPet = Pet::create(['name' => 'Luna', 'species' => 'dog']);

    Livewire::actingAs($user)
        ->test(PetsRelationManager::class, [
            'ownerRecord' => $owner,
            'pageClass' => EditOwner::class,
        ])
        ->callAction(TestAction::make('attach')->table(), data: [
            'recordId' => $otherPet->id,
            'is_primary' => true,
        ])
        ->assertHasNoFormErrors();

    expect((bool) $owner->pets()->whereKey($otherPet->id)->first()?->pivot->is_primary)->toBeTrue();
});

test('pet list can be filtered by species, sex, and owner', function () {
    $user = User::factory()->create();
    ['owner' => $owner, 'pet' => $cat] = createClinicRecords();

    $otherOwner = Owner::create(['name' => 'Sari Wulandari', 'phone' => '08987654321']);
    $dog = Pet::create(['name' => 'Luna', 'species' => 'dog', 'sex' => 'female']);
    $dog->owners()->attach($otherOwner->id, ['is_primary' => true]);

    Livewire::actingAs($user)
        ->test(ListPets::class)
        ->filterTable('species', 'dog')
        ->assertCanSeeTableRecords([$dog])
        ->assertCanNotSeeTableRecords([$cat]);

    Livewire::actingAs($user)
        ->test(ListPets::class)
        ->filterTable('sex', 'female')
        ->assertCanSeeTableRecords([$dog])
        ->assertCanNotSeeTableRecords([$cat]);

    Livewire::actingAs($user)
        ->test(ListPets::class)
        ->filterTable('owners', $otherOwner->id)
        ->assertCanSeeTableRecords([$dog])
        ->assertCanNotSeeTableRecords([$cat]);
});

test('pets can be soft deleted in bulk from the list', function () {
    $user = User::factory()->create();
    ['pet' => $pet] = createClinicRecords();

    Livewire::actingAs($user)
        ->test(ListPets::class)
        ->callTableBulkAction('delete', [$pet])
        ->assertHasNoActionErrors();

    expect(Pet::query()->find($pet->id))->toBeNull()
        ->and(Pet::withTrashed()->find($pet->id))->not->toBeNull();
});

test('visit list filters follow-ups that are overdue or due soon', function () {
    $user = User::factory()->create();
    ['pet' => $pet, 'visit' => $dueVisit] = createClinicRecords();

    $overdueVisit = Visit::create([
        'pet_id' => $pet->id,
        'visit_date' => today()->subDays(10),
        'anamnesis' => 'Skin check',
        'diagnosis' => 'Dermatitis',
        'next_visit_date' => today()->subDay(),
    ]);

    $farVisit = Visit::create([
        'pet_id' => $pet->id,
        'visit_date' => today()->subDays(2),
        'anamnesis' => 'Annual check-up',
        'diagnosis' => 'Healthy',
        'next_visit_date' => today()->addDays(60),
    ]);

    $noFollowUpVisit = Visit::create([
        'pet_id' => $pet->id,
        'visit_date' => today()->subDay(),
        'anamnesis' => 'Nail trim',
    ]);

    Livewire::actingAs($user)
        ->test(ListVisits::class)
        ->filterTable('follow_up_due', true)
        ->assertCanSeeTableRecords([$dueVisit, $overdueVisit])
        ->assertCanNotSeeTableRecords([$farVisit, $noFollowUpVisit]);
});

test('dashboard follow-ups include overdue visits', function () {
    $user = User::factory()->create();
    ['pet' => $pet, 'visit' => $visit] = createClinicRecords();

    $overdueVisit = Visit::create([
        'pet_id' => $pet->id,
        'visit_date' => today()->subDays(10),
        'anamnesis' => 'Skin check',
        'diagnosis' => 'Dermatitis',
        'next_visit_date' => today()->subDay(),
    ]);

    Livewire::actingAs($user)
        ->test(UpcomingFollowUpsTable::class)
        ->assertCanSeeTableRecords([$visit, $overdueVisit])
        ->assertSee('Overdue');
});

test('resources are searchable through global search', function () {
    $user = User::factory()->create();
    ['pet' => $pet, 'owner' => $owner, 'visit' => $visit] = createClinicRecords();

    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('pet-square'));

    $results = app(DefaultGlobalSearchProvider::class)->getResults('Milo');

    expect($results)->not->toBeNull()
        ->and($results->getCategories()->keys()->all())->toContain('Pets', 'Visits')
        ->and($results->getCategories()['Pets']->first()->title)->toBe('Milo');

    $ownerResults = app(DefaultGlobalSearchProvider::class)->getResults('Budi');

    expect($ownerResults->getCategories()->keys()->all())->toContain('Owners', 'Pets', 'Visits');
});

test('the visit view page highlights overdue follow-ups and offers quick actions', function () {
    $user = User::factory()->create();
    ['visit' => $visit, 'pet' => $pet] = createClinicRecords();

    $visit->update(['next_visit_date' => today()->subDay()]);

    $this->actingAs($user)
        ->get("/pet-square/visits/{$visit->id}")
        ->assertOk()
        ->assertSee('08123456789')
        ->assertSee('Overdue');

    Filament::setCurrentPanel(Filament::getPanel('pet-square'));

    Livewire::actingAs($user)
        ->test(ViewVisit::class, ['record' => $visit->getRouteKey()])
        ->assertActionVisible('newVisit')
        ->assertActionHasUrl('newVisit', VisitResource::getUrl('create', ['pet_id' => $pet->id]))
        ->assertActionVisible('edit')
        ->assertActionVisible('delete');
});

test('visit form rejects future visit dates and follow-ups before the visit', function () {
    $user = User::factory()->create();
    ['pet' => $pet] = createClinicRecords();

    Livewire::actingAs($user)
        ->test(CreateVisit::class)
        ->fillForm([
            'pet_id' => $pet->id,
            'visit_date' => today()->addDay()->toDateString(),
            'next_visit_date' => today()->subDay()->toDateString(),
            'anamnesis' => 'Check-up',
        ])
        ->call('create')
        ->assertHasFormErrors(['visit_date', 'next_visit_date']);

    expect(Visit::query()->count())->toBe(1);
});

test('list pages show helpful subtitles', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/pet-square/visits')
        ->assertOk()
        ->assertSee('Consultations, treatments, and follow-ups across the clinic.');

    $this->actingAs($user)
        ->get('/pet-square/pets')
        ->assertOk()
        ->assertSee('Patients and the owners linked to them.');

    $this->actingAs($user)
        ->get('/pet-square/owners')
        ->assertOk()
        ->assertSee('Contact details for the people who bring pets in.');
});

test('pet and owner view pages offer quick actions', function () {
    $user = User::factory()->create();
    ['pet' => $pet, 'owner' => $owner] = createClinicRecords();

    Filament::setCurrentPanel(Filament::getPanel('pet-square'));

    Livewire::actingAs($user)
        ->test(ViewPet::class, ['record' => $pet->getRouteKey()])
        ->assertActionVisible('newVisit')
        ->assertActionHasUrl('newVisit', VisitResource::getUrl('create', ['pet_id' => $pet->id]))
        ->assertActionVisible('edit')
        ->assertActionVisible('delete');

    Livewire::actingAs($user)
        ->test(ViewOwner::class, ['record' => $owner->getRouteKey()])
        ->assertActionVisible('newPet')
        ->assertActionHasUrl('newPet', PetResource::getUrl('create', ['owner_id' => $owner->id]))
        ->assertActionVisible('edit')
        ->assertActionVisible('delete');
});

test('creating a pet from an owner prefills the owner', function () {
    $user = User::factory()->create();
    ['owner' => $owner] = createClinicRecords();

    Livewire::withQueryParams(['owner_id' => $owner->id])
        ->actingAs($user)
        ->test(CreatePet::class)
        ->fillForm([
            'name' => 'Luna',
            'species' => 'dog',
            'sex' => 'female',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $newPet = Pet::query()->latest('id')->first();

    expect($newPet)->not->toBeNull()
        ->and($newPet->name)->toBe('Luna')
        ->and($newPet->owners->pluck('id')->all())->toContain($owner->id);
});

test('relation managers show friendly empty states', function () {
    $user = User::factory()->create();
    $owner = Owner::create(['name' => 'Sari Wulandari']);
    $pet = Pet::create(['name' => 'Luna', 'species' => 'dog']);

    Livewire::actingAs($user)
        ->test(VisitsRelationManager::class, [
            'ownerRecord' => $pet,
            'pageClass' => ViewPet::class,
        ])
        ->assertSee('No visits yet');

    Livewire::actingAs($user)
        ->test(PetsRelationManager::class, [
            'ownerRecord' => $owner,
            'pageClass' => ViewOwner::class,
        ])
        ->assertSee('No pets linked yet');
});

test('the visit view page shows a follow-up due within a week', function () {
    $user = User::factory()->create();
    ['visit' => $visit] = createClinicRecords();

    $visit->update(['next_visit_date' => today()->addDays(3)]);

    $this->actingAs($user)
        ->get("/pet-square/visits/{$visit->id}")
        ->assertOk()
        ->assertSee('Due within a week');
});
