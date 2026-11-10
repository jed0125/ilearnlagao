<?php

namespace App\Policies;

use App\Models\Grade;
use App\Models\Submission;
use App\Models\User;

class GradePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStudent() || $user->isTeacher();
    }

    public function view(User $user, Grade $grade): bool
    {
        // Students can only view grades on their own submissions; teachers can view grades for their assignments.
        if ($user->isStudent()) {
            return $grade->submission->student_id === $user->id;
        }

        return $grade->submission->assignment->teacher_id === $user->id;
    }

    public function update(User $user, Grade $grade): bool
    {
        // Only the teacher who owns the owning assignment can grade a submission.
        return $user->isTeacher() &&
            $grade->submission->assignment->teacher_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isTeacher();
    }

    public function grade(User $user, Grade $grade): bool
    {
        // Only the teacher who owns the assignment can grade a submission.
        return $user->isTeacher() &&
            $grade->submission->assignment->teacher_id === $user->id;
    }
}
