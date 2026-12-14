<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Ruta;

class RutaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isComercial() || $user->isConsulta();
    }

    public function view(User $user, Ruta $ruta): bool
    {
        return $user->isAdmin() || $user->isComercial() || $user->isConsulta();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isComercial();
    }

    public function update(User $user, Ruta $ruta): bool
    {
        return $user->isAdmin() || $user->isComercial();
    }

    public function delete(User $user, Ruta $ruta): bool
    {
        return $user->isAdmin() || $user->isComercial();
    }
}
