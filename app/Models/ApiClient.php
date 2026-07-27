<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiClient extends Model
{
    protected $fillable = ['uuid', 'user_id', 'name', 'last_sync_at'];

    protected function casts(): array
    {
        return [
            'last_sync_at' => 'datetime',
        ];
    }
}
