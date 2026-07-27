<?php

use App\Models\Equipement;
use App\Models\Mouvement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('returns a sanctum token on login', function () {
    User::factory()->create([
        'email' => 'agent@logistv.test',
        'password' => 'password',
        'role' => 'agent',
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'agent@logistv.test',
        'password' => 'password',
        'device_name' => 'Pixel 7 Pro',
    ])->assertOk()
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']]);
});

it('creates equipment and generates a uuid', function () {
    Sanctum::actingAs(User::factory()->create(['role' => 'manager']));

    $this->postJson('/api/v1/equipements', [
        'nom' => 'Camera Sony PXW-Z190',
        'categorie' => 'Cameras',
        'serial' => 'SN-2024-001',
        'localisation' => 'Studio A',
        'valeur' => 8500,
    ])->assertCreated()
        ->assertJsonPath('data.statut', 'disponible')
        ->assertJsonStructure(['data' => ['uuid']]);

    expect(Equipement::first()->uuid)->not->toBeNull();
});

it('borrows and returns equipment with movements', function () {
    Sanctum::actingAs($user = User::factory()->create(['role' => 'manager']));
    $equipement = Equipement::create([
        'nom' => 'Micro HF',
        'categorie' => 'Microphones',
        'serial' => 'MIC-001',
        'localisation' => 'Magasin',
        'created_by' => $user->id,
        'updated_by' => $user->id,
    ]);

    $this->postJson("/api/v1/equipements/{$equipement->uuid}/emprunter", [
        'agent' => 'Jean Dupont',
        'production' => 'Journal 20h',
        'expected_return_at' => now()->addDay()->toJSON(),
    ])->assertOk()
        ->assertJsonPath('equipement.statut', 'emprunte')
        ->assertJsonPath('mouvement.action', 'emprunt');

    $this->postJson("/api/v1/equipements/{$equipement->uuid}/retourner", [
        'agent' => 'Jean Dupont',
        'production' => 'Journal 20h',
    ])->assertOk()
        ->assertJsonPath('equipement.statut', 'disponible')
        ->assertJsonPath('mouvement.action', 'retour');

    expect(Mouvement::count())->toBe(2);
});

it('soft deletes equipment without deleting movement history', function () {
    Sanctum::actingAs($user = User::factory()->create(['role' => 'manager']));
    $equipement = Equipement::create([
        'nom' => 'Projecteur',
        'categorie' => 'Eclairage',
        'serial' => 'LED-001',
        'localisation' => 'Atelier',
        'created_by' => $user->id,
        'updated_by' => $user->id,
    ]);
    $equipement->mouvements()->create([
        'agent' => 'Jean Dupont',
        'projet' => 'Plateau',
        'action' => 'maintenance',
        'created_by' => $user->id,
    ]);

    $this->deleteJson("/api/v1/equipements/{$equipement->uuid}")->assertNoContent();

    expect(Equipement::withTrashed()->first()->trashed())->toBeTrue()
        ->and(Mouvement::count())->toBe(1);
});

it('applies sync push operations idempotently', function () {
    Sanctum::actingAs(User::factory()->create(['role' => 'manager']));
    $uuid = (string) Str::uuid();
    $clientUuid = (string) Str::uuid();
    $operationKey = (string) Str::uuid();

    $payload = [
        'client_uuid' => $clientUuid,
        'operations' => [[
            'operation' => 'upsert_equipement',
            'idempotency_key' => $operationKey,
            'payload' => [
                'uuid' => $uuid,
                'nom' => 'Drone DJI',
                'categorie' => 'Drones',
                'serial' => 'DRN-001',
                'localisation' => 'Studio A',
                'valeur' => 1200,
            ],
        ]],
    ];

    $this->postJson('/api/v1/sync/push', $payload)
        ->assertOk()
        ->assertJsonPath('results.0.status', 'applied');

    $this->postJson('/api/v1/sync/push', $payload)
        ->assertOk()
        ->assertJsonPath('results.0.status', 'replayed');

    expect(Equipement::where('uuid', $uuid)->count())->toBe(1);
});

it('prevents viewers from changing equipment', function () {
    Sanctum::actingAs(User::factory()->create(['role' => 'viewer']));

    $this->postJson('/api/v1/equipements', [
        'nom' => 'Caméra interdite',
        'categorie' => 'Cameras',
        'serial' => 'VIEW-001',
        'localisation' => 'Studio A',
    ])->assertForbidden();
});

it('reports a failure and exposes it through cursor sync', function () {
    Sanctum::actingAs($user = User::factory()->create(['role' => 'agent']));
    $equipement = Equipement::factory()->create([
        'created_by' => $user->id,
        'updated_by' => $user->id,
    ]);

    $this->postJson("/api/v1/equipements/{$equipement->uuid}/signaler", [
        'agent' => 'Awa Ndiaye',
        'production' => 'Journal 20h',
        'issue_type' => 'image',
        'urgency' => 'high',
        'note' => 'L’image saute au démarrage.',
    ])->assertOk()
        ->assertJsonPath('equipement.statut', 'maintenance')
        ->assertJsonPath('mouvement.action', 'signalement');

    $this->getJson('/api/v1/sync/pull?cursor=0')
        ->assertOk()
        ->assertJsonCount(2, 'events')
        ->assertJsonPath('events.1.operation', 'created');
});

it('rejects returning equipment that is not borrowed', function () {
    Sanctum::actingAs($user = User::factory()->create(['role' => 'agent']));
    $equipement = Equipement::factory()->create([
        'created_by' => $user->id,
        'updated_by' => $user->id,
    ]);

    $this->postJson("/api/v1/equipements/{$equipement->uuid}/retourner", [
        'agent' => 'Awa Ndiaye',
        'production' => 'Journal 20h',
    ])->assertUnprocessable();

    expect(Mouvement::count())->toBe(0);
});

it('requires production contacts for an external production loan', function () {
    Sanctum::actingAs($user = User::factory()->create(['role' => 'agent']));
    $equipement = Equipement::factory()->create([
        'created_by' => $user->id,
        'updated_by' => $user->id,
    ]);

    $this->postJson("/api/v1/equipements/{$equipement->uuid}/emprunter", [
        'agent' => 'Awa Ndiaye',
        'production' => 'Tournage extérieur',
        'production_exterieure' => true,
        'expected_return_at' => now()->addDay()->toJSON(),
    ])->assertJsonValidationErrors(['chef_production', 'chef_production_phone']);
});
