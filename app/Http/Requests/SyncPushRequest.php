<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncPushRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'client_uuid' => ['required', 'uuid'],
            'operations' => ['required', 'array', 'min:1'],
            'operations.*.operation' => ['required', Rule::in(['upsert_equipement', 'delete_equipement', 'insert_mouvement'])],
            'operations.*.idempotency_key' => ['required', 'string', 'max:255'],
            'operations.*.payload' => ['required', 'array'],
        ];
    }
}
