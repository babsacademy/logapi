<?php

use App\Models\Equipement;
use App\Models\Mouvement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('requires an expected return date after the loan date', function () {
    Sanctum::actingAs($user = User::factory()->create(['role' => 'agent']));
    $equipement = Equipement::factory()->create(['created_by' => $user->id, 'updated_by' => $user->id]);

    $this->postJson("/api/v1/equipements/{$equipement->uuid}/emprunter", [
        'agent' => 'Awa Ndiaye', 'production' => 'Journal 20h', 'occurred_at' => '2026-07-14T10:00:00Z',
    ])->assertJsonValidationErrors('expected_return_at');

    $this->postJson("/api/v1/equipements/{$equipement->uuid}/emprunter", [
        'agent' => 'Awa Ndiaye', 'production' => 'Journal 20h', 'occurred_at' => '2026-07-14T10:00:00Z', 'expected_return_at' => '2026-07-14T09:00:00Z',
    ])->assertJsonValidationErrors('expected_return_at');
});

it('records and then clears the current equipment holder', function () {
    Sanctum::actingAs($user = User::factory()->create(['role' => 'manager']));
    $equipement = Equipement::factory()->create(['created_by' => $user->id, 'updated_by' => $user->id]);

    $this->postJson("/api/v1/equipements/{$equipement->uuid}/emprunter", [
        'agent' => 'Moussa Fall', 'production' => 'Match du soir', 'occurred_at' => '2026-07-14T10:00:00Z', 'expected_return_at' => '2026-07-15T18:00:00Z',
    ])->assertOk()
        ->assertJsonPath('equipement.current_holder', 'Moussa Fall')
        ->assertJsonPath('equipement.current_production', 'Match du soir')
        ->assertJsonPath('equipement.expected_return_at', '2026-07-15T18:00:00.000000Z')
        ->assertJsonPath('mouvement.expected_return_at', '2026-07-15T18:00:00.000000Z');

    expect($equipement->fresh()->current_holder)->toBe('Moussa Fall')
        ->and(Mouvement::first()->expected_return_at)->not->toBeNull();

    $this->postJson("/api/v1/equipements/{$equipement->uuid}/retourner", [
        'agent' => 'Moussa Fall', 'production' => 'Match du soir',
    ])->assertOk()
        ->assertJsonPath('equipement.current_holder', null)
        ->assertJsonPath('equipement.expected_return_at', null);

    expect($equipement->fresh()->current_holder)->toBeNull()
        ->and($equipement->fresh()->borrowed_at)->toBeNull();
});

it('filters overdue equipment through the API and dashboard', function () {
    $this->travelTo('2026-07-14 12:00:00');
    $user = User::factory()->create(['role' => 'manager']);
    $overdue = Equipement::factory()->create([
        'statut' => 'maintenance', 'current_holder' => 'Fatou Diop', 'borrowed_at' => now()->subDays(2), 'expected_return_at' => now()->subDay(), 'created_by' => $user->id, 'updated_by' => $user->id,
    ]);
    Equipement::factory()->create([
        'statut' => 'emprunte', 'current_holder' => 'Jean Ba', 'borrowed_at' => now(), 'expected_return_at' => now()->addDay(), 'created_by' => $user->id, 'updated_by' => $user->id,
    ]);

    Sanctum::actingAs($user);
    $this->getJson('/api/v1/equipements?overdue=1')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.uuid', $overdue->uuid)->assertJsonPath('data.0.is_overdue', true)->assertJsonPath('data.0.overdue_days', 1);

    $this->actingAs($user)->get('/')->assertOk()->assertSee('ALERTE RETARD')->assertSee('Fatou Diop');
});

it('renders protected real QR codes and printable labels', function () {
    $user = User::factory()->create(['role' => 'viewer']);
    $equipement = Equipement::factory()->create(['created_by' => $user->id, 'updated_by' => $user->id]);

    $this->get(route('equipements.qr', $equipement))->assertRedirect(route('login'));
    $this->actingAs($user)->get(route('equipements.qr', $equipement))->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8')->assertSee('<svg', false);
    $this->actingAs($user)->get(route('equipements.label', $equipement))->assertOk()->assertSee($equipement->uuid)->assertSee('IMPRIMER');
    $this->actingAs($user)->get(route('equipements.labels', ['ids' => [$equipement->id]]))->assertOk()->assertSee($equipement->nom);
});

it('blocks loans after a report and preserves the holder until the physical return', function () {
    Sanctum::actingAs($manager = User::factory()->create(['role' => 'manager']));
    $equipement = Equipement::factory()->create(['created_by' => $manager->id, 'updated_by' => $manager->id]);

    $loan = [
        'agent' => 'Aminata Sow',
        'production' => 'Tournage Dakar',
        'expected_return_at' => now()->addDay()->toJSON(),
    ];

    $this->postJson("/api/v1/equipements/{$equipement->uuid}/emprunter", $loan)->assertOk();
    $this->postJson("/api/v1/equipements/{$equipement->uuid}/signaler", [
        'agent' => 'Aminata Sow',
        'issue_type' => 'connectivity',
        'urgency' => 'high',
        'note' => 'Le connecteur HDMI ne fonctionne plus.',
    ])->assertOk()
        ->assertJsonPath('equipement.statut', 'maintenance')
        ->assertJsonPath('equipement.current_holder', 'Aminata Sow');

    $this->postJson("/api/v1/equipements/{$equipement->uuid}/emprunter", $loan)
        ->assertUnprocessable();
    $this->postJson("/api/v1/equipements/{$equipement->uuid}/remettre-en-service", [
        'agent' => 'Responsable maintenance',
        'note' => 'Test technique termine.',
    ])->assertUnprocessable();

    $this->postJson("/api/v1/equipements/{$equipement->uuid}/retourner", [
        'agent' => 'Aminata Sow',
    ])->assertOk()
        ->assertJsonPath('equipement.statut', 'maintenance')
        ->assertJsonPath('equipement.current_holder', null);

    expect(Mouvement::orderBy('id')->pluck('action')->all())->toBe(['emprunt', 'signalement', 'retour']);
});

it('restricts maintenance resolution and reform to managers', function () {
    $manager = User::factory()->create(['role' => 'manager']);
    $agent = User::factory()->create(['role' => 'agent']);
    $equipement = Equipement::factory()->create([
        'statut' => 'maintenance',
        'created_by' => $manager->id,
        'updated_by' => $manager->id,
    ]);

    Sanctum::actingAs($agent);
    $this->postJson("/api/v1/equipements/{$equipement->uuid}/remettre-en-service", [
        'agent' => 'Technicien',
        'note' => 'Tentative de remise en service.',
    ])->assertForbidden();

    Sanctum::actingAs($manager);
    $this->postJson("/api/v1/equipements/{$equipement->uuid}/remettre-en-service", [
        'agent' => 'Technicien',
        'note' => 'Connecteur remplacé et matériel testé.',
    ])->assertOk()
        ->assertJsonPath('equipement.statut', 'disponible')
        ->assertJsonPath('mouvement.action', 'remise_service');

    $this->postJson("/api/v1/equipements/{$equipement->uuid}/reformer", [
        'agent' => 'Responsable parc',
        'note' => 'Matériel arrivé en fin de vie.',
    ])->assertOk()
        ->assertJsonPath('equipement.statut', 'reforme')
        ->assertJsonPath('mouvement.action', 'reforme');

    $this->postJson("/api/v1/equipements/{$equipement->uuid}/emprunter", [
        'agent' => 'Aminata Sow',
        'production' => 'Journal',
        'expected_return_at' => now()->addDay()->toJSON(),
    ])->assertUnprocessable();
});

it('rejects direct status changes through CRUD and synchronization', function () {
    Sanctum::actingAs($manager = User::factory()->create(['role' => 'manager']));
    $equipement = Equipement::factory()->create([
        'statut' => 'maintenance',
        'created_by' => $manager->id,
        'updated_by' => $manager->id,
    ]);

    $this->postJson('/api/v1/equipements', [
        'nom' => 'Création interdite en maintenance',
        'categorie' => 'Caméras',
        'serial' => 'STATUS-BYPASS-001',
        'localisation' => 'Magasin',
        'statut' => 'maintenance',
    ])->assertJsonValidationErrors('statut');

    $this->patchJson("/api/v1/equipements/{$equipement->uuid}", [
        'statut' => 'disponible',
    ])->assertJsonValidationErrors('statut');

    $this->postJson('/api/v1/sync/push', [
        'client_uuid' => (string) Str::uuid(),
        'operations' => [[
            'operation' => 'upsert_equipement',
            'idempotency_key' => (string) Str::uuid(),
            'payload' => [
                'uuid' => $equipement->uuid,
                'nom' => $equipement->nom,
                'categorie' => $equipement->categorie,
                'serial' => $equipement->serial,
                'localisation' => $equipement->localisation,
                'statut' => 'disponible',
            ],
        ]],
    ])->assertJsonValidationErrors('statut');

    expect($equipement->fresh()->statut)->toBe('maintenance');
});

it('enforces custom permissions for each equipment workflow action', function () {
    $agent = User::factory()->create([
        'role' => 'agent',
        'permissions' => [User::PERMISSION_VIEW_EQUIPMENT, User::PERMISSION_REPORT_FAILURE],
    ]);
    $equipement = Equipement::factory()->create([
        'created_by' => $agent->id,
        'updated_by' => $agent->id,
    ]);

    Sanctum::actingAs($agent);

    $this->postJson("/api/v1/equipements/{$equipement->uuid}/emprunter", [
        'agent' => 'Awa Ndiaye',
        'production' => 'Journal',
        'expected_return_at' => now()->addDay()->toJSON(),
    ])->assertForbidden();

    $this->postJson("/api/v1/equipements/{$equipement->uuid}/signaler", [
        'agent' => 'Awa Ndiaye',
        'issue_type' => 'connectivity',
        'urgency' => 'normal',
        'note' => 'Panne de connecteur.',
    ])->assertOk()
        ->assertJsonPath('equipement.statut', 'maintenance');
});

it('validates and exposes complete API failure reports', function () {
    Storage::fake('local');
    Sanctum::actingAs($agent = User::factory()->create(['role' => 'agent']));
    $equipement = Equipement::factory()->create([
        'created_by' => $agent->id,
        'updated_by' => $agent->id,
    ]);

    $this->postJson("/api/v1/equipements/{$equipement->uuid}/signaler", [
        'agent' => 'Awa Ndiaye',
        'note' => 'La caméra ne démarre plus.',
    ])->assertJsonValidationErrors(['issue_type', 'urgency']);

    $response = $this->post("/api/v1/equipements/{$equipement->uuid}/signaler", [
        'agent' => 'Awa Ndiaye',
        'issue_type' => 'power',
        'urgency' => 'critical',
        'note' => 'La caméra ne démarre plus malgré deux batteries testées.',
        'photo' => UploadedFile::fake()->image('camera.jpg')->size(600),
    ], ['Accept' => 'application/json']);

    $response->assertOk()
        ->assertJsonPath('mouvement.issue_type', 'power')
        ->assertJsonPath('mouvement.urgency', 'critical')
        ->assertJsonPath('mouvement.has_photo', true);

    $movement = Mouvement::firstOrFail();
    Storage::disk('local')->assertExists($movement->photo_path);
    $this->getJson(route('api.v1.failures.photo', $movement))->assertOk();
});
