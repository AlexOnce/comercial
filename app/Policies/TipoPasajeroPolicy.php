<?php

namespace App\Policies;

use App\Models\User;
use App\Models\TipoPasajero;

class TipoPasajeroPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isComercial() || $user->isConsulta();
    }

    public function view(User $user, TipoPasajero $model): bool
    {
        return $user->isAdmin() || $user->isComercial() || $user->isConsulta();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isComercial();
    }

    public function update(User $user, TipoPasajero $model): bool
    {
        return $user->isAdmin() || $user->isComercial();
    }

    public function delete(User $user, TipoPasajero $model): bool
    {
        return $user->isAdmin() || $user->isComercial();
    }
}
