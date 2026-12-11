<?php

namespace App\Policies;

use App\Domain\Students\Models\Student;
use App\Models\User;

/**
 * Dono e assistente cuidam dos alunos; valores e pagamentos ficam atrás do gate access-finance. Só o dono exclui (LGPD).
 */
class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Student $student): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Student $student): bool
    {
        return true;
    }

    public function delete(User $user, Student $student): bool
    {
        return $user->isOwner();
    }
}
