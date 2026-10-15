<?php

namespace App\Policies;

use App\Models\Submission;
use App\Models\User;

class SubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->exists;
    }

    public function view(User $user, Submission $submission): bool
    {
        return $user->id === $submission->student_id
            || ($user->isTeacher() && $submission->assignment->teacher_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->isStudent();
    }
}