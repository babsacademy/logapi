<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEquipementRequest extends FormRequest
{
    public function rules(): array
    {
        $uuid = $this->route('equipement')?->uuid;

        return [
            'uuid' => ['prohibited'],
            'nom' => ['sometimes', 'string', 'max:255'],
            'categorie' => ['sometimes', 'string', 'max:255'],
            'serial' => ['sometimes', 'string', 'max:255', Rule::unique('equipements', 'serial')->ignore($uuid, 'uuid')],
            'statut' => ['prohibited'],
            'localisation' => ['sometimes', 'string', 'max:255'],
            'valeur' => ['sometimes', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
