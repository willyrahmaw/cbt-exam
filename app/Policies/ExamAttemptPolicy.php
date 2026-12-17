<?php

namespace App\Policies;

use App\Models\ExamAttempt;
use App\Models\User;

class ExamAttemptPolicy
{
    /**
     * Determine whether the user can view the exam attempt.
     */
    public function view(User $user, ExamAttempt $attempt): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isGuru()) {
            return $this->guruCanAccessAttempt($user, $attempt);
        }

        if ($user->isSiswa()) {
            return $attempt->user_id === $user->id;
        }

        return false;
    }

    /**
     * Determine whether the user can update / work on the exam attempt.
     */
    public function update(User $user, ExamAttempt $attempt): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isGuru()) {
            return $this->guruCanAccessAttempt($user, $attempt);
        }

        if ($user->isSiswa()) {
            return $attempt->user_id === $user->id && $attempt->status === 'berlangsung';
        }

        return false;
    }

    /**
     * Determine whether the user can grade the exam attempt essay questions.
     */
    public function grade(User $user, ExamAttempt $attempt): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isGuru()) {
            return $this->guruCanAccessAttempt($user, $attempt);
        }

        return false;
    }

    /**
     * Determine whether the user can reset the attempt.
     */
    public function reset(User $user, ExamAttempt $attempt): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isGuru()) {
            return $this->guruCanAccessAttempt($user, $attempt);
        }

        return false;
    }

    private function guruCanAccessAttempt(User $user, ExamAttempt $attempt): bool
    {
        $attempt->loadMissing(['ujian', 'user']);
        if (! $attempt->ujian) {
            return false;
        }

        if ($attempt->ujian->guru_id === $user->id || $user->canAccessAllMapel()) {
            return true;
        }

        if (! $attempt->ujian->isCentralCategory()) {
            return false;
        }

        $allowedKelas = $attempt->ujian->assignedKelasIdsForGuru($user);
        if ($allowedKelas === null) {
            return true;
        }

        return in_array((int) ($attempt->user?->kelas_id ?? 0), $allowedKelas, true);
    }
}
