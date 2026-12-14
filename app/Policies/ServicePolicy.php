<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Service;

class ServicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isSat() || $user->isConsulta();
    }

    public function view(User $user, Service $model): bool
    {
        return $user->isAdmin() || $user->isSat() || $user->isConsulta();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isSat();
    }

    public function update(User $user, Service $model): bool
    {
        return $user->isAdmin() || $user->isSat();
    }

    public function delete(User $user, Service $model): bool
    {
        return $user->isAdmin() || $user->isSat();
    }
}
