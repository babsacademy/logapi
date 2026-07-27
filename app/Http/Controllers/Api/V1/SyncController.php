<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SyncPushRequest;
use App\Http\Resources\EquipementResource;
use App\Http\Resources\MouvementResource;
use App\Models\ApiClient;
use App\Models\Equipement;
use App\Models\Mouvement;
use App\Models\SyncEvent;
use App\Models\SyncOperationReceipt;
use App\Services\EquipmentWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SyncController extends Controller
{
    public function __construct(private readonly EquipmentWorkflow $workflow)
    {
    }

    public function snapshot()
    {
        Gate::authorize('viewAny', Equipement::class);

        return response()->json([
            'equipements' => EquipementResource::collection(Equipement::withTrashed()->latest('id')->get()),
            'mouvements' => MouvementResource::collection(Mouvement::with('equipement')->latest('id')->get()),
            'server_time' => now()->toJSON(),
            'cursor' => SyncEvent::max('id') ?? 0,
        ]);
    }

    public function pull(Request $request)
    {
        Gate::authorize('viewAny', Equipement::class);

        $request->validate([
            'since' => ['nullable', 'date'],
            'cursor' => ['nullable', 'integer', 'min:0'],
        ]);

        $events = SyncEvent::query()
            ->when($request->filled('cursor'), fn ($query) => $query->where('id', '>', $request->integer('cursor')))
            ->when($request->filled('since'), fn ($query) => $query->where('created_at', '>', $request->date('since')))
            ->oldest('id')
            ->limit(1000)
            ->get();

        return response()->json([
            'events' => $events,
            'server_time' => now()->toJSON(),
            'next_cursor' => $events->last()?->id ?? $request->integer('cursor', 0),
            'has_more' => $events->count() === 1000,
        ]);
    }

    public function ack(Request $request)
    {
        $data = $request->validate([
            'client_uuid' => ['required', 'uuid'],
            'cursor' => ['required', 'integer', 'min:0'],
        ]);

        $client = ApiClient::where('uuid', $data['client_uuid'])
            ->whereBelongsTo($request->user())
            ->firstOrFail();
        $client->update(['last_sync_at' => now()]);

        return response()->json(['acknowledged_cursor' => $data['cursor']]);
    }

    public function push(SyncPushRequest $request)
    {
        $client = ApiClient::firstOrCreate(
            ['uuid' => $request->string('client_uuid')->toString()],
            ['user_id' => $request->user()->id]
        );
        abort_unless($client->user_id === $request->user()->id, 403, 'Ce client de synchronisation appartient à un autre utilisateur.');
        $client->update(['last_sync_at' => now()]);

        $results = [];

        foreach ($request->validated('operations') as $operation) {
            $results[] = DB::transaction(function () use ($client, $operation, $request): array {
                ApiClient::whereKey($client->id)->lockForUpdate()->firstOrFail();

                $receipt = SyncOperationReceipt::where('client_uuid', $client->uuid)
                    ->where('idempotency_key', $operation['idempotency_key'])
                    ->first();

                if ($receipt) {
                    return [
                        'idempotency_key' => $operation['idempotency_key'],
                        'status' => 'replayed',
                        'response' => $receipt->response,
                    ];
                }

                $response = $this->applyOperation($operation, $request->user()->id);

                SyncOperationReceipt::create([
                    'client_uuid' => $client->uuid,
                    'idempotency_key' => $operation['idempotency_key'],
                    'operation' => $operation['operation'],
                    'response' => $response,
                ]);

                return [
                    'idempotency_key' => $operation['idempotency_key'],
                    'status' => 'applied',
                    'response' => $response,
                ];
            }, attempts: 3);
        }

        return response()->json([
            'results' => $results,
            'server_time' => now()->toJSON(),
        ]);
    }

    private function applyOperation(array $operation, int $userId): array
    {
        return match ($operation['operation']) {
            'upsert_equipement' => $this->upsertEquipment($operation['payload'], $userId),
            'delete_equipement' => $this->deleteEquipment($operation['payload']),
            'insert_mouvement' => $this->insertMovement($operation['payload'], $userId),
        };
    }

    private function upsertEquipment(array $payload, int $userId): array
    {
        $existing = Equipement::withTrashed()->where('uuid', $payload['uuid'] ?? '')->first();
        Gate::authorize($existing ? 'update' : 'create', $existing ?? Equipement::class);

        $data = Validator::make($payload, [
            'uuid' => ['required', 'uuid'],
            'nom' => ['required', 'string', 'max:255'],
            'categorie' => ['required', 'string', 'max:255'],
            'serial' => ['required', 'string', 'max:255', Rule::unique('equipements', 'serial')->ignore($existing)],
            'statut' => ['prohibited'],
            'localisation' => ['required', 'string', 'max:255'],
            'valeur' => ['sometimes', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ])->validate();

        $equipement = Equipement::withTrashed()->updateOrCreate(
            ['uuid' => $data['uuid']],
            [
                ...$data,
                'updated_by' => $userId,
            ]
        );

        if ($equipement->wasRecentlyCreated) {
            $equipement->created_by = $userId;
            $equipement->save();
        }

        if ($equipement->trashed()) {
            $equipement->restore();
        }

        SyncEvent::create([
            'model_type' => 'equipement',
            'model_uuid' => $equipement->uuid,
            'operation' => $equipement->wasRecentlyCreated ? 'created' : 'updated',
            'payload' => EquipementResource::make($equipement)->resolve(),
        ]);

        return ['equipement' => EquipementResource::make($equipement)->resolve()];
    }

    private function deleteEquipment(array $payload): array
    {
        $data = Validator::make($payload, [
            'uuid' => ['required', 'uuid', 'exists:equipements,uuid'],
        ])->validate();

        $equipement = Equipement::where('uuid', $data['uuid'])->firstOrFail();
        Gate::authorize('delete', $equipement);
        $equipement->delete();

        SyncEvent::create([
            'model_type' => 'equipement',
            'model_uuid' => $equipement->uuid,
            'operation' => 'deleted',
            'payload' => EquipementResource::make($equipement)->resolve(),
        ]);

        return ['deleted_uuid' => $equipement->uuid];
    }

    private function insertMovement(array $payload, int $userId): array
    {
        $payload['occurred_at'] ??= now()->toJSON();

        $data = Validator::make($payload, [
            'uuid' => ['sometimes', 'uuid', 'unique:mouvements,uuid'],
            'equipment_uuid' => ['required', 'uuid', 'exists:equipements,uuid'],
            'agent' => ['required', 'string', 'max:255'],
            'production' => ['nullable', 'string', 'max:255', Rule::requiredIf(fn () => ($payload['action'] ?? null) === 'emprunt' && blank($payload['projet'] ?? null))],
            'projet' => ['nullable', 'string', 'max:255', Rule::requiredIf(fn () => ($payload['action'] ?? null) === 'emprunt' && blank($payload['production'] ?? null))],
            'chef_production' => ['nullable', 'string', 'max:255'],
            'chef_production_phone' => ['nullable', 'string', 'max:255'],
            'action' => ['required', Rule::in(Mouvement::ACTIONS)],
            'issue_type' => [Rule::requiredIf(fn () => ($payload['action'] ?? null) === 'signalement'), 'nullable', Rule::in(array_keys(Mouvement::ISSUE_TYPES))],
            'urgency' => [Rule::requiredIf(fn () => ($payload['action'] ?? null) === 'signalement'), 'nullable', Rule::in(array_keys(Mouvement::URGENCIES))],
            'note' => [Rule::requiredIf(fn () => in_array($payload['action'] ?? null, ['signalement', 'remise_service', 'reforme'], true)), 'nullable', 'string'],
            'occurred_at' => ['sometimes', 'date'],
            'expected_return_at' => [Rule::requiredIf(fn () => ($payload['action'] ?? null) === 'emprunt'), 'nullable', 'date', 'after:occurred_at'],
        ])->validate();

        $equipement = Equipement::where('uuid', $data['equipment_uuid'])->firstOrFail();
        $ability = match ($data['action']) {
            'emprunt' => 'borrow',
            'retour' => 'returnEquipment',
            'signalement' => 'report',
            'maintenance', 'remise_service', 'reforme' => 'maintain',
        };
        Gate::authorize($ability, $equipement);
        [$equipement, $movement] = match ($data['action']) {
            'emprunt' => $this->workflow->emprunter($equipement, $data, $userId),
            'retour' => $this->workflow->retourner($equipement, $data, $userId),
            'signalement' => $this->workflow->signaler($equipement, $data, $userId),
            'maintenance' => $this->workflow->maintenance($equipement, $data, $userId),
            'remise_service' => $this->workflow->remettreEnService($equipement, $data, $userId),
            'reforme' => $this->workflow->reformer($equipement, $data, $userId),
        };

        return [
            'equipement' => EquipementResource::make($equipement)->resolve(),
            'mouvement' => MouvementResource::make($movement)->resolve(),
        ];
    }
}
