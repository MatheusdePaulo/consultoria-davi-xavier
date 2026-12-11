<?php

namespace App\Policies;

use App\Domain\Marketing\Models\MarketingPost;
use App\Models\User;

/**
 * Calendário de conteúdo: dono e assistente fazem tudo.
 */
class MarketingPostPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, MarketingPost $post): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, MarketingPost $post): bool
    {
        return true;
    }

    public function delete(User $user, MarketingPost $post): bool
    {
        return true;
    }
}
