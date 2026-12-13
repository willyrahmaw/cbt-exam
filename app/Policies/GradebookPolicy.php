<?php

namespace App\Policies;

use App\Models\Gradebook;
use App\Models\User;

class GradebookPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isGuru();
    }

    public function manage(User $user, Gradebook $gradebook): bool
    {
        return $user->isAdmin() || $gradebook->guru_id === $user->id;
    }
}
