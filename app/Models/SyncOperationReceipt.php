<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SyncOperationReceipt extends Model
{
    protected $fillable = ['client_uuid', 'idempotency_key', 'operation', 'response'];

    protected function casts(): array
    {
        return [
            'response' => 'array',
        ];
    }
}
