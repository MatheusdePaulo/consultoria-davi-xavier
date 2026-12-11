<?php

namespace App\Policies;

use App\Domain\Results\Models\Result;
use App\Models\User;

/**
 * Assistente prepara o antes/depois; só o dono aprova e exclui.
 */
class ResultPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Result $result): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Result $result): bool
    {
        return true;
    }

    /**
     * Aprovar (deixar pronto para o site) é decisão do dono.
     */
    public function approve(User $user, Result $result): bool
    {
        return $user->isOwner();
    }

    public function delete(User $user, Result $result): bool
    {
        return $user->isOwner();
    }
}
