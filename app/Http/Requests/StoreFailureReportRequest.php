<?php

namespace App\Http\Requests;

use App\Models\Mouvement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class StoreFailureReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'agent' => $this->input('agent') ?: $this->user()?->name,
            'occurred_at' => $this->input('occurred_at') ?: now()->toJSON(),
        ]);
    }

    public function rules(): array
    {
        return [
            'equipment_uuid' => ['required', 'uuid', 'exists:equipements,uuid'],
            'agent' => ['required', 'string', 'max:255'],
            'occurred_at' => ['required', 'date', 'before_or_equal:now'],
            'issue_type' => ['required', Rule::in(array_keys(Mouvement::ISSUE_TYPES))],
            'urgency' => ['required', Rule::in(array_keys(Mouvement::URGENCIES))],
            'note' => ['required', 'string', 'min:10', 'max:5000'],
            'photo' => ['nullable', File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max('5mb')],
        ];
    }
}
