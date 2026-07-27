<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role', 'permissions'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const ROLES = ['admin', 'manager', 'agent', 'viewer'];

    public const PERMISSION_VIEW_EQUIPMENT = 'equipment.view';

    public const PERMISSION_CREATE_EQUIPMENT = 'equipment.create';

    public const PERMISSION_UPDATE_EQUIPMENT = 'equipment.update';

    public const PERMISSION_DELETE_EQUIPMENT = 'equipment.delete';

    public const PERMISSION_LOAN_EQUIPMENT = 'equipment.loan';

    public const PERMISSION_RETURN_EQUIPMENT = 'equipment.return';

    public const PERMISSION_REPORT_FAILURE = 'equipment.report_failure';

    public const PERMISSION_MAINTAIN_EQUIPMENT = 'equipment.maintain';

    public const PERMISSION_PRINT_LABELS = 'equipment.print_labels';

    public const ROLE_PERMISSIONS = [
        'admin' => [
            self::PERMISSION_VIEW_EQUIPMENT,
            self::PERMISSION_CREATE_EQUIPMENT,
            self::PERMISSION_UPDATE_EQUIPMENT,
            self::PERMISSION_DELETE_EQUIPMENT,
            self::PERMISSION_LOAN_EQUIPMENT,
            self::PERMISSION_RETURN_EQUIPMENT,
            self::PERMISSION_REPORT_FAILURE,
            self::PERMISSION_MAINTAIN_EQUIPMENT,
            self::PERMISSION_PRINT_LABELS,
        ],
        'manager' => [
            self::PERMISSION_VIEW_EQUIPMENT,
            self::PERMISSION_CREATE_EQUIPMENT,
            self::PERMISSION_UPDATE_EQUIPMENT,
            self::PERMISSION_DELETE_EQUIPMENT,
            self::PERMISSION_LOAN_EQUIPMENT,
            self::PERMISSION_RETURN_EQUIPMENT,
            self::PERMISSION_REPORT_FAILURE,
            self::PERMISSION_MAINTAIN_EQUIPMENT,
            self::PERMISSION_PRINT_LABELS,
        ],
        'agent' => [
            self::PERMISSION_VIEW_EQUIPMENT,
            self::PERMISSION_LOAN_EQUIPMENT,
            self::PERMISSION_RETURN_EQUIPMENT,
            self::PERMISSION_REPORT_FAILURE,
            self::PERMISSION_PRINT_LABELS,
        ],
        'viewer' => [
            self::PERMISSION_VIEW_EQUIPMENT,
            self::PERMISSION_PRINT_LABELS,
        ],
    ];

    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public function hasAnyRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->effectivePermissions(), true);
    }

    /** @return list<string> */
    public function effectivePermissions(): array
    {
        if ($this->role === 'admin') {
            return self::ROLE_PERMISSIONS['admin'];
        }

        return $this->permissions ?? self::ROLE_PERMISSIONS[$this->role] ?? [];
    }

    /** @return array<string, string> */
    public static function permissionOptions(): array
    {
        return [
            self::PERMISSION_VIEW_EQUIPMENT => 'Consulter les équipements et mouvements',
            self::PERMISSION_CREATE_EQUIPMENT => 'Ajouter des équipements',
            self::PERMISSION_UPDATE_EQUIPMENT => 'Modifier les équipements',
            self::PERMISSION_DELETE_EQUIPMENT => 'Archiver les équipements',
            self::PERMISSION_LOAN_EQUIPMENT => 'Enregistrer les emprunts',
            self::PERMISSION_RETURN_EQUIPMENT => 'Enregistrer les retours',
            self::PERMISSION_REPORT_FAILURE => 'Signaler les pannes',
            self::PERMISSION_MAINTAIN_EQUIPMENT => 'Gérer maintenance, remise en service et réforme',
            self::PERMISSION_PRINT_LABELS => 'Générer et imprimer les QR codes',
        ];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
        ];
    }
}
