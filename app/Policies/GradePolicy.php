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
        // Students can only view grades on their own submissions.
        if ($user->isStudent()) {
            return $grade->submission->student_id === $user->id;
        }

        // Teachers can only view grades they themselves entered on assignments they own —
        // this prevents one teacher from ever seeing another teacher's grades.
        return $user->isTeacher()
            && $grade->teacher_id === $user->id
            && $grade->submission->assignment->teacher_id === $user->id;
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
