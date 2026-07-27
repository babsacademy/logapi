<?php

namespace App\Policies;

use App\Models\Mouvement;
use App\Models\User;

class MouvementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(User::PERMISSION_VIEW_EQUIPMENT);
    }

    public function view(User $user, Mouvement $mouvement): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return collect([
            User::PERMISSION_LOAN_EQUIPMENT,
            User::PERMISSION_RETURN_EQUIPMENT,
            User::PERMISSION_REPORT_FAILURE,
            User::PERMISSION_MAINTAIN_EQUIPMENT,
        ])->contains(fn (string $permission): bool => $user->hasPermission($permission));
    }

    public function update(User $user, Mouvement $mouvement): bool
    {
        return false;
    }

    public function delete(User $user, Mouvement $mouvement): bool
    {
        return false;
    }
}
