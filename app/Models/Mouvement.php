<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Mouvement extends Model
{
    use HasFactory;

    public const ACTIONS = ['emprunt', 'retour', 'maintenance', 'signalement', 'remise_service', 'reforme'];

    public const ISSUE_TYPES = [
        'power' => 'Alimentation / batterie',
        'image' => 'Image / affichage',
        'audio' => 'Son / audio',
        'connectivity' => 'Connectique / réseau',
        'physical_damage' => 'Choc / dommage physique',
        'accessory' => 'Accessoire manquant ou défectueux',
        'other' => 'Autre problème',
    ];

    public const URGENCIES = [
        'low' => 'Faible',
        'normal' => 'Normale',
        'high' => 'Élevée',
        'critical' => 'Critique',
    ];

    protected $fillable = [
        'uuid',
        'equipement_id',
        'agent',
        'projet',
        'chef_production',
        'chef_production_phone',
        'action',
        'issue_type',
        'urgency',
        'note',
        'photo_path',
        'created_by',
        'occurred_at',
        'expected_return_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'expected_return_at' => 'datetime',
        ];
    }

    public function equipement(): BelongsTo
    {
        return $this->belongsTo(Equipement::class)->withTrashed();
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function issueTypeLabel(): ?string
    {
        return self::ISSUE_TYPES[$this->issue_type] ?? null;
    }

    public function urgencyLabel(): ?string
    {
        return self::URGENCIES[$this->urgency] ?? null;
    }

    protected static function booted(): void
    {
        static::creating(function (Mouvement $mouvement): void {
            if (blank($mouvement->uuid)) {
                $mouvement->uuid = (string) Str::uuid();
            }

            if (blank($mouvement->occurred_at)) {
                $mouvement->occurred_at = now();
            }
        });
    }
}
