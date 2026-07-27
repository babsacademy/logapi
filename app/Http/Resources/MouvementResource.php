<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MouvementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'equipment_id' => $this->equipement_id,
            'equipment_uuid' => $this->whenLoaded('equipement', fn () => $this->equipement->uuid),
            'agent' => $this->agent,
            'production' => $this->projet,
            'chef_production' => $this->chef_production,
            'chef_production_phone' => $this->chef_production_phone,
            'action' => $this->action,
            'issue_type' => $this->issue_type,
            'issue_type_label' => $this->issueTypeLabel(),
            'urgency' => $this->urgency,
            'urgency_label' => $this->urgencyLabel(),
            'note' => $this->note,
            'has_photo' => filled($this->photo_path),
            'photo_url' => filled($this->photo_path) ? route('api.v1.failures.photo', $this->resource) : null,
            'occurred_at' => $this->occurred_at?->toJSON(),
            'expected_return_at' => $this->expected_return_at?->toJSON(),
            'created_at' => $this->created_at?->toJSON(),
        ];
    }
}
