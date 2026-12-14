<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ContratoCharter;

class ContratoCharterPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isCharter() || $user->isConsulta();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ContratoCharter $contrato): bool
    {
        return $user->isAdmin() || $user->isCharter() || $user->isConsulta();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Solo administradores y operadores de chárter pueden registrar contratos chárter
        return $user->isAdmin() || $user->isCharter();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ContratoCharter $contrato): bool
    {
        // Solo administradores y operadores de chárter pueden modificar contratos chárter
        return $user->isAdmin() || $user->isCharter();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ContratoCharter $contrato): bool
    {
        // Solo administradores y operadores de chárter pueden eliminar contratos chárter
        return $user->isAdmin() || $user->isCharter();
    }
}
