<?php

namespace App\Policies;

use App\Models\User;
use App\Models\TarifaCombustible;

class TarifaCombustiblePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isCombustible() || $user->isConsulta();
    }

    public function view(User $user, TarifaCombustible $model): bool
    {
        return $user->isAdmin() || $user->isCombustible() || $user->isConsulta();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isCombustible();
    }

    public function update(User $user, TarifaCombustible $model): bool
    {
        return $user->isAdmin() || $user->isCombustible();
    }

    public function delete(User $user, TarifaCombustible $model): bool
    {
        return $user->isAdmin() || $user->isCombustible();
    }
}
