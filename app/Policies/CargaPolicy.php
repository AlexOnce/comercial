<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Carga;

class CargaPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isCarga() || $user->isConsulta();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Carga $carga): bool
    {
        return $user->isAdmin() || $user->isCarga() || $user->isConsulta();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Admin, operador comercial y operador de carga pueden registrar carga
        return $user->isAdmin() || $user->isComercial() || $user->isCarga();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Carga $carga): bool
    {
        // Admin, operador comercial y operador de carga pueden editar carga
        return $user->isAdmin() || $user->isComercial() || $user->isCarga();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Carga $carga): bool
    {
        // Admin, operador comercial y operador de carga pueden eliminar carga
        return $user->isAdmin() || $user->isComercial() || $user->isCarga();
    }
}
