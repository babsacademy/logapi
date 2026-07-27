<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EquipementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'nom' => $this->nom,
            'categorie' => $this->categorie,
            'serial' => $this->serial,
            'statut' => $this->statut,
            'localisation' => $this->localisation,
            'current_holder' => $this->current_holder,
            'current_production' => $this->current_project,
            'borrowed_at' => $this->borrowed_at?->toJSON(),
            'expected_return_at' => $this->expected_return_at?->toJSON(),
            'is_overdue' => $this->isOverdue(),
            'overdue_days' => $this->overdueDays(),
            'valeur' => (float) $this->valeur,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toJSON(),
            'updated_at' => $this->updated_at?->toJSON(),
            'deleted_at' => $this->when($this->deleted_at !== null, $this->deleted_at?->toJSON()),
        ];
    }
}
