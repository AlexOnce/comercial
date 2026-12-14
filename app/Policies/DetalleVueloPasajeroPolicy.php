<?php

namespace App\Policies;

use App\Models\User;
use App\Models\DetalleVueloPasajero;

class DetalleVueloPasajeroPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isComercial() || $user->isConsulta();
    }

    public function view(User $user, DetalleVueloPasajero $model): bool
    {
        return $user->isAdmin() || $user->isComercial() || $user->isConsulta();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isComercial();
    }

    public function update(User $user, DetalleVueloPasajero $model): bool
    {
        return $user->isAdmin() || $user->isComercial();
    }

    public function delete(User $user, DetalleVueloPasajero $model): bool
    {
        return $user->isAdmin() || $user->isComercial();
    }
}
