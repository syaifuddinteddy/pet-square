<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the dashboard shows the clinic overview and quick actions', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/pet-square')
        ->assertOk()
        ->assertSee('Clinic overview')
        ->assertSee('New visit')
        ->assertSee('Add pet');
});

test('the login page shows the brand', function () {
    $this->get('/pet-square/login')
        ->assertOk()
        ->assertSee('Pet Square');
});
