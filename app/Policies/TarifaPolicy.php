<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Tarifa;

class TarifaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isComercial() || $user->isConsulta();
    }

    public function view(User $user, Tarifa $tarifa): bool
    {
        return $user->isAdmin() || $user->isComercial() || $user->isConsulta();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isComercial();
    }

    public function update(User $user, Tarifa $tarifa): bool
    {
        return $user->isAdmin() || $user->isComercial();
    }

    public function delete(User $user, Tarifa $tarifa): bool
    {
        return $user->isAdmin() || $user->isComercial();
    }
}
