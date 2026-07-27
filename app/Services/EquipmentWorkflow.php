<?php

namespace App\Services;

use App\Http\Resources\MouvementResource;
use App\Models\Equipement;
use App\Models\Mouvement;
use App\Models\SyncEvent;
use Closure;
use Illuminate\Support\Facades\DB;

class EquipmentWorkflow
{
    public function emprunter(Equipement $equipement, array $data, int $userId): array
    {
        return $this->movementTransaction($equipement, $data, $userId, 'emprunt', 'emprunte', function (Equipement $locked): void {
            abort_if($locked->statut !== 'disponible', 422, 'Cet equipement n est pas disponible.');
        }, 'start');
    }

    public function retourner(Equipement $equipement, array $data, int $userId): array
    {
        return $this->movementTransaction($equipement, $data, $userId, 'retour', function (Equipement $locked): string {
            return $locked->statut === 'maintenance' ? 'maintenance' : 'disponible';
        }, function (Equipement $locked): void {
            $hasActiveLoan = $locked->statut === 'emprunte'
                || ($locked->statut === 'maintenance' && filled($locked->current_holder));

            abort_unless($hasActiveLoan, 422, 'Seul un equipement detenu peut etre retourne.');
        });
    }

    public function signaler(Equipement $equipement, array $data, int $userId): array
    {
        return $this->movementTransaction($equipement, $data, $userId, 'signalement', 'maintenance', function (Equipement $locked): void {
            abort_if($locked->statut === 'reforme', 422, 'Un equipement reforme ne peut pas etre signale.');
        }, 'preserve');
    }

    public function maintenance(Equipement $equipement, array $data, int $userId): array
    {
        return $this->movementTransaction($equipement, $data, $userId, 'maintenance', 'maintenance', function (Equipement $locked): void {
            abort_if($locked->statut === 'reforme', 422, 'Un equipement reforme ne peut pas passer en maintenance.');
        }, 'preserve');
    }

    public function remettreEnService(Equipement $equipement, array $data, int $userId): array
    {
        return $this->movementTransaction($equipement, $data, $userId, 'remise_service', 'disponible', function (Equipement $locked): void {
            abort_if($locked->statut !== 'maintenance', 422, 'Seul un equipement en maintenance peut etre remis en service.');
            abort_if(filled($locked->current_holder), 422, 'Le materiel doit etre retourne avant sa remise en service.');
        });
    }

    public function reformer(Equipement $equipement, array $data, int $userId): array
    {
        return $this->movementTransaction($equipement, $data, $userId, 'reforme', 'reforme', function (Equipement $locked): void {
            abort_if($locked->statut === 'reforme', 422, 'Cet equipement est deja reforme.');
            abort_unless(in_array($locked->statut, ['disponible', 'maintenance'], true), 422, 'Cet equipement doit etre retourne avant sa reforme.');
            abort_if(filled($locked->current_holder), 422, 'Un equipement encore detenu ne peut pas etre reforme.');
        });
    }

    private function movementTransaction(Equipement $equipement, array $data, int $userId, string $action, string|Closure $nextStatus, ?callable $guard = null, string $loanTracking = 'clear'): array
    {
        return DB::transaction(function () use ($equipement, $data, $userId, $action, $nextStatus, $guard, $loanTracking) {
            $locked = Equipement::whereKey($equipement->id)->lockForUpdate()->firstOrFail();
            $guard && $guard($locked);

            $occurredAt = $data['occurred_at'] ?? now();
            $resolvedStatus = $nextStatus instanceof Closure ? $nextStatus($locked) : $nextStatus;
            $equipmentChanges = [
                'statut' => $resolvedStatus,
                'updated_by' => $userId,
            ];

            if ($loanTracking === 'start') {
                $equipmentChanges = [
                    ...$equipmentChanges,
                    'current_holder' => $data['agent'],
                    'current_project' => $data['projet'] ?? $data['production'] ?? null,
                    'borrowed_at' => $occurredAt,
                    'expected_return_at' => $data['expected_return_at'],
                ];
            } elseif ($loanTracking === 'clear') {
                $equipmentChanges = [
                    ...$equipmentChanges,
                    'current_holder' => null,
                    'current_project' => null,
                    'borrowed_at' => null,
                    'expected_return_at' => null,
                ];
            }

            $movementExpectedReturnAt = match ($loanTracking) {
                'start' => $data['expected_return_at'],
                'preserve' => $locked->expected_return_at,
                default => null,
            };

            $locked->forceFill($equipmentChanges)->save();

            $movement = $locked->mouvements()->create([
                'uuid' => $data['uuid'] ?? null,
                'agent' => $data['agent'],
                'projet' => $data['projet'] ?? $data['production'] ?? null,
                'chef_production' => $data['chef_production'] ?? null,
                'chef_production_phone' => $data['chef_production_phone'] ?? null,
                'action' => $action,
                'issue_type' => $data['issue_type'] ?? null,
                'urgency' => $data['urgency'] ?? null,
                'note' => $data['note'] ?? null,
                'photo_path' => $data['photo_path'] ?? null,
                'created_by' => $userId,
                'occurred_at' => $occurredAt,
                'expected_return_at' => $movementExpectedReturnAt,
            ]);

            $this->recordEvent('equipement', $locked->uuid, 'updated', $locked->fresh());
            $this->recordEvent(
                'mouvement',
                $movement->uuid,
                'created',
                MouvementResource::make($movement->load('equipement'))->resolve(),
            );

            return [$locked->fresh(), $movement->fresh('equipement')];
        });
    }

    private function recordEvent(string $modelType, string $modelUuid, string $operation, mixed $model): void
    {
        SyncEvent::create([
            'model_type' => $modelType,
            'model_uuid' => $modelUuid,
            'operation' => $operation,
            'payload' => is_array($model) ? $model : $model->toArray(),
        ]);
    }
}
