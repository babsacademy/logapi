<?php

namespace App\Policies;

use App\Models\Equipement;
use App\Models\User;

class EquipementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(User::PERMISSION_VIEW_EQUIPMENT);
    }

    public function view(User $user, Equipement $equipement): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(User::PERMISSION_CREATE_EQUIPMENT);
    }

    public function update(User $user, Equipement $equipement): bool
    {
        return $user->hasPermission(User::PERMISSION_UPDATE_EQUIPMENT);
    }

    public function delete(User $user, Equipement $equipement): bool
    {
        return $user->hasPermission(User::PERMISSION_DELETE_EQUIPMENT);
    }

    public function operate(User $user, Equipement $equipement): bool
    {
        return $this->borrow($user, $equipement)
            || $this->returnEquipment($user, $equipement)
            || $this->report($user, $equipement)
            || $this->maintain($user, $equipement);
    }

    public function borrow(User $user, Equipement $equipement): bool
    {
        return $user->hasPermission(User::PERMISSION_LOAN_EQUIPMENT);
    }

    public function returnEquipment(User $user, Equipement $equipement): bool
    {
        return $user->hasPermission(User::PERMISSION_RETURN_EQUIPMENT);
    }

    public function report(User $user, Equipement $equipement): bool
    {
        return $user->hasPermission(User::PERMISSION_REPORT_FAILURE);
    }

    public function maintain(User $user, Equipement $equipement): bool
    {
        return $user->hasPermission(User::PERMISSION_MAINTAIN_EQUIPMENT);
    }

    public function printLabel(User $user, Equipement $equipement): bool
    {
        return $user->hasPermission(User::PERMISSION_PRINT_LABELS);
    }
}
