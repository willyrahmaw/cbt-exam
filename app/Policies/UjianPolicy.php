<?php

namespace App\Policies;

use App\Models\Ujian;
use App\Models\User;

class UjianPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isGuru();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Ujian $ujian): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isGuru()) {
            if ($ujian->guru_id === $user->id || $user->canAccessAllMapel()) {
                return true;
            }

            if ($ujian->isCentralCategory()) {
                $allowed = $ujian->assignedKelasIdsForGuru($user);

                return $allowed === null || $allowed !== [];
            }

            return false;
        }

        if ($user->isSiswa()) {
            return $ujian->is_active && $ujian->kelas()->where('kelas.id', $user->kelas_id)->exists();
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isGuru();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Ujian $ujian): bool
    {
        return $user->isAdmin() || $ujian->guru_id === $user->id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Ujian $ujian): bool
    {
        return $user->isAdmin() || $ujian->guru_id === $user->id;
    }

    /**
     * Determine whether the user can regenerate token or monitor the exam.
     */
    public function manage(User $user, Ujian $ujian): bool
    {
        return $user->isAdmin() || $ujian->guru_id === $user->id;
    }
}
