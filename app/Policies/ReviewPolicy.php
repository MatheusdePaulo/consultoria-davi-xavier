<?php

namespace App\Policies;

use App\Domain\Marketing\Models\Review;
use App\Models\User;

/**
 * Assistente registra as avaliações; só o dono aprova e exclui.
 */
class ReviewPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Review $review): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Review $review): bool
    {
        return true;
    }

    /**
     * Aprovar (deixar pronto para o site) é decisão do dono.
     */
    public function approve(User $user, Review $review): bool
    {
        return $user->isOwner();
    }

    public function delete(User $user, Review $review): bool
    {
        return $user->isOwner();
    }
}
