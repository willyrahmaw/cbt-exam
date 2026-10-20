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
            return $attempt->ujian && $attempt->ujian->guru_id === $user->id;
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
            return $attempt->ujian && $attempt->ujian->guru_id === $user->id;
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
            return $attempt->ujian && $attempt->ujian->guru_id === $user->id;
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
            return $attempt->ujian && $attempt->ujian->guru_id === $user->id;
        }

        return false;
    }
}
