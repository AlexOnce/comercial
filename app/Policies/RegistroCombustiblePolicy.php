<?php

namespace App\Policies;

use App\Models\User;
use App\Models\RegistroCombustible;

class RegistroCombustiblePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isCombustible() || $user->isConsulta();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, RegistroCombustible $registro): bool
    {
        return $user->isAdmin() || $user->isCombustible() || $user->isConsulta();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Solo administradores y operadores de combustible pueden crear
        return $user->isAdmin() || $user->isCombustible();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, RegistroCombustible $registro): bool
    {
        // Solo administradores y operadores de combustible pueden editar
        return $user->isAdmin() || $user->isCombustible();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, RegistroCombustible $registro): bool
    {
        // Solo administradores y operadores de combustible pueden eliminar
        return $user->isAdmin() || $user->isCombustible();
    }
}
