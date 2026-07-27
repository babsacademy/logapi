<?php

use App\Models\Equipement;
use App\Models\Mouvement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('redirects guests to the backoffice login', function () {
    $this->get('/')->assertRedirect('/connexion');
});

it('authenticates an administrator and displays dashboard totals', function () {
    $admin = User::factory()->create([
        'email' => 'admin@logistv.test',
        'password' => 'password',
        'role' => 'admin',
    ]);
    Equipement::factory()->count(2)->create([
        'created_by' => $admin->id,
        'updated_by' => $admin->id,
    ]);

    $this->post('/connexion', [
        'email' => 'admin@logistv.test',
        'password' => 'password',
    ])->assertRedirect('/');

    $this->get('/')->assertOk()->assertSee('État de la régie')->assertSee('2');
});

it('allows managers to create equipment from the backoffice', function () {
    $manager = User::factory()->create(['role' => 'manager']);

    $this->actingAs($manager)->post('/equipements', [
        'nom' => 'Caméra Sony FX6',
        'categorie' => 'Cameras',
        'serial' => 'FX6-001',
        'localisation' => 'Studio A',
        'valeur' => 7500,
    ])->assertRedirect();

    $this->assertDatabaseHas('equipements', ['serial' => 'FX6-001']);
});

it('forbids agents from managing users', function () {
    $this->actingAs(User::factory()->create(['role' => 'agent']))
        ->get('/users')
        ->assertForbidden();
});

it('shows Senegalese currency and a quick failure report action on the dashboard', function () {
    $agent = User::factory()->create(['role' => 'agent']);

    $this->actingAs($agent)
        ->get('/')
        ->assertOk()
        ->assertSee('Signaler une panne')
        ->assertSee('FCFA');
});

it('lets administrators assign custom permissions to an agent', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $agent = User::factory()->create(['role' => 'agent']);

    $this->actingAs($admin)->put(route('users.update', $agent), [
        'name' => $agent->name,
        'email' => $agent->email,
        'role' => 'agent',
        'use_custom_permissions' => '1',
        'permissions' => [User::PERMISSION_VIEW_EQUIPMENT, User::PERMISSION_REPORT_FAILURE],
    ])->assertRedirect(route('users.index'));

    expect($agent->fresh()->permissions)->toBe([
        User::PERMISSION_VIEW_EQUIPMENT,
        User::PERMISSION_REPORT_FAILURE,
    ]);
});

it('displays a dedicated failure report form without loan fields', function () {
    $agent = User::factory()->create(['role' => 'agent', 'name' => 'Awa Ndiaye']);
    $equipement = Equipement::factory()->create([
        'created_by' => $agent->id,
        'updated_by' => $agent->id,
    ]);

    $this->actingAs($agent)
        ->get(route('failures.create', ['equipement' => $equipement->uuid]))
        ->assertOk()
        ->assertSee('Signaler une panne')
        ->assertSee('Awa Ndiaye')
        ->assertSee('Type de problème')
        ->assertSee('Niveau d’urgence')
        ->assertDontSee('Chef de production')
        ->assertDontSee('Retour prévu');
});

it('records a complete failure report with a protected photo', function () {
    Storage::fake('local');
    $agent = User::factory()->create(['role' => 'agent', 'name' => 'Awa Ndiaye']);
    $equipement = Equipement::factory()->create([
        'created_by' => $agent->id,
        'updated_by' => $agent->id,
    ]);

    $this->actingAs($agent)->post(route('failures.store'), [
        'equipment_uuid' => $equipement->uuid,
        'agent' => 'Awa Ndiaye',
        'occurred_at' => '2026-07-14T15:30',
        'issue_type' => 'connectivity',
        'urgency' => 'high',
        'note' => 'Le connecteur HDMI ne transmet plus le signal.',
        'photo' => UploadedFile::fake()->image('panne.jpg')->size(500),
    ])->assertRedirect(route('equipements.show', $equipement));

    $movement = Mouvement::firstOrFail();

    expect($movement->issue_type)->toBe('connectivity')
        ->and($movement->urgency)->toBe('high')
        ->and($movement->agent)->toBe('Awa Ndiaye')
        ->and($equipement->fresh()->statut)->toBe('maintenance');

    Storage::disk('local')->assertExists($movement->photo_path);
    auth()->logout();
    $this->get(route('failures.photo', $movement))->assertRedirect(route('login'));
    $this->actingAs($agent)->get(route('failures.photo', $movement))->assertOk();
});
