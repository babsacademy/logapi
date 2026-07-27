<?php

namespace App\Http\Requests;

use App\Models\Mouvement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMouvementRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (blank($this->input('occurred_at'))) {
            $this->merge(['occurred_at' => now()->toJSON()]);
        }
    }

    public function rules(): array
    {
        $isLoan = $this->input('action') === 'emprunt';
        $isFailureReport = $this->input('action') === 'signalement';
        $requiresNote = in_array($this->input('action'), ['signalement', 'remise_service', 'reforme'], true);

        return [
            'equipment_uuid' => ['required', 'uuid', 'exists:equipements,uuid'],
            'agent' => ['required', 'string', 'max:255'],
            'production' => ['nullable', 'string', 'max:255', Rule::requiredIf($isLoan && blank($this->input('projet')))],
            'projet' => ['nullable', 'string', 'max:255', Rule::requiredIf($isLoan && blank($this->input('production')))],
            'chef_production' => ['nullable', 'string', 'max:255'],
            'chef_production_phone' => ['nullable', 'string', 'max:255'],
            'action' => ['required', Rule::in(Mouvement::ACTIONS)],
            'note' => [Rule::requiredIf($requiresNote), 'nullable', 'string'],
            'issue_type' => [Rule::requiredIf($isFailureReport), 'nullable', Rule::in(array_keys(Mouvement::ISSUE_TYPES))],
            'urgency' => [Rule::requiredIf($isFailureReport), 'nullable', Rule::in(array_keys(Mouvement::URGENCIES))],
            'occurred_at' => ['nullable', 'date'],
            'expected_return_at' => [Rule::requiredIf($isLoan), 'nullable', 'date', 'after:occurred_at'],
        ];
    }
}
