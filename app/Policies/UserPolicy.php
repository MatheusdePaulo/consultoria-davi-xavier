<?php

namespace App\Policies;

use App\Models\User;

/**
 * Só o dono (Davi) gerencia usuários do painel.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isOwner();
    }

    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isOwner();
    }
}
