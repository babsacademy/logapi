<?php

namespace App\Http\Requests;

use App\Models\Equipement;
use Illuminate\Foundation\Http\FormRequest;

class PrintEquipmentLabelsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('printLabel', new Equipement) ?? false;
    }

    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:equipements,id'],
        ];
    }
}
