<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ClaseTarifaria;

class ClaseTarifariaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isComercial() || $user->isConsulta();
    }

    public function view(User $user, ClaseTarifaria $model): bool
    {
        return $user->isAdmin() || $user->isComercial() || $user->isConsulta();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isComercial();
    }

    public function update(User $user, ClaseTarifaria $model): bool
    {
        return $user->isAdmin() || $user->isComercial();
    }

    public function delete(User $user, ClaseTarifaria $model): bool
    {
        return $user->isAdmin() || $user->isComercial();
    }
}
