<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('user'))],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(User::ROLES)],
            'use_custom_permissions' => ['sometimes', 'boolean'],
            'permissions' => [Rule::requiredIf($this->boolean('use_custom_permissions')), 'nullable', 'array'],
            'permissions.*' => ['string', Rule::in(array_keys(User::permissionOptions()))],
        ];
    }
}
