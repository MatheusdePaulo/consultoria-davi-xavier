<?php

namespace App\Policies;

use App\Domain\Leads\Models\Lead;
use App\Models\User;

/**
 * Dono e assistente trabalham os leads; só o dono exclui (LGPD — exclusão definitiva).
 */
class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Lead $lead): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Lead $lead): bool
    {
        return true;
    }

    public function delete(User $user, Lead $lead): bool
    {
        return $user->isOwner();
    }
}
