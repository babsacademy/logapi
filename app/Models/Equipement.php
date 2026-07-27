<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Equipement extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUTS = ['disponible', 'emprunte', 'maintenance', 'reforme'];

    protected $attributes = [
        'statut' => 'disponible',
        'valeur' => 0,
    ];

    protected $fillable = [
        'uuid',
        'nom',
        'categorie',
        'serial',
        'localisation',
        'current_holder',
        'current_project',
        'borrowed_at',
        'expected_return_at',
        'valeur',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'valeur' => 'decimal:2',
            'borrowed_at' => 'datetime',
            'expected_return_at' => 'datetime',
        ];
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query
            ->whereNotNull('current_holder')
            ->whereNotNull('expected_return_at')
            ->where('expected_return_at', '<', now());
    }

    public function isOverdue(): bool
    {
        return filled($this->current_holder)
            && $this->expected_return_at !== null
            && $this->expected_return_at->isPast();
    }

    public function overdueDays(): int
    {
        if (! $this->isOverdue()) {
            return 0;
        }

        return (int) $this->expected_return_at->startOfDay()->diffInDays(now()->startOfDay());
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected static function booted(): void
    {
        static::creating(function (Equipement $equipement): void {
            if (blank($equipement->uuid)) {
                $equipement->uuid = (string) Str::uuid();
            }
        });
    }

    public function mouvements(): HasMany
    {
        return $this->hasMany(Mouvement::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
