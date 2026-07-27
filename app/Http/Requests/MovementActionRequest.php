<?php

namespace App\Http\Requests;

use App\Models\Mouvement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class MovementActionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (blank($this->input('occurred_at'))) {
            $this->merge(['occurred_at' => now()->toJSON()]);
        }
    }

    public function rules(): array
    {
        $actionMethod = $this->route()?->getActionMethod();
        $isLoan = $actionMethod === 'emprunter';
        $isFailureReport = $actionMethod === 'signaler';
        $requiresNote = in_array($actionMethod, ['signaler', 'remettreEnService', 'reformer'], true);

        return [
            'uuid' => ['sometimes', 'uuid', 'unique:mouvements,uuid'],
            'agent' => ['required', 'string', 'max:255'],
            'production' => ['nullable', 'string', 'max:255', Rule::requiredIf($isLoan && blank($this->input('projet')))],
            'projet' => ['nullable', 'string', 'max:255', Rule::requiredIf($isLoan && blank($this->input('production')))],
            'production_exterieure' => ['sometimes', 'boolean'],
            'chef_production' => ['required_if:production_exterieure,true', 'nullable', 'string', 'max:255'],
            'chef_production_phone' => ['required_if:production_exterieure,true', 'nullable', 'string', 'max:255'],
            'note' => [Rule::requiredIf($requiresNote), 'nullable', 'string'],
            'issue_type' => [Rule::requiredIf($isFailureReport), 'nullable', Rule::in(array_keys(Mouvement::ISSUE_TYPES))],
            'urgency' => [Rule::requiredIf($isFailureReport), 'nullable', Rule::in(array_keys(Mouvement::URGENCIES))],
            'photo' => ['nullable', File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max('5mb')],
            'occurred_at' => ['sometimes', 'date'],
            'expected_return_at' => [Rule::requiredIf($isLoan), 'nullable', 'date', 'after:occurred_at'],
        ];
    }

    public function projet(): ?string
    {
        return $this->string('projet')->toString() ?: ($this->string('production')->toString() ?: null);
    }
}
