<?php

namespace App\Policies;

use App\Models\Assignment;
use App\Models\User;

class AssignmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->exists;
    }

    public function view(User $user, Assignment $assignment): bool
    {
        // Students can view any assignment; teachers can only view their own
        return $user->isStudent() || ($user->isTeacher() && $assignment->teacher_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->isTeacher();
    }

    public function update(User $user, Assignment $assignment): bool
    {
        return $user->isTeacher() && $assignment->teacher_id === $user->id;
    }

    public function delete(User $user, Assignment $assignment): bool
    {
        return $user->isTeacher() && $assignment->teacher_id === $user->id;
    }
}