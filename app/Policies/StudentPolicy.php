<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canManageStudents($user);
    }

    public function view(User $user, Student $student): bool
    {
        return $this->canManageStudents($user);
    }

    public function create(User $user): bool
    {
        return $this->canManageStudents($user);
    }

    public function update(User $user, Student $student): bool
    {
        return $this->canManageStudents($user);
    }

    public function delete(User $user, Student $student): bool
    {
        return $this->canManageStudents($user);
    }

    public function restore(User $user, Student $student): bool
    {
        return $this->canManageStudents($user);
    }

    public function forceDelete(User $user, Student $student): bool
    {
        return $this->canManageStudents($user);
    }

    private function canManageStudents(User $user): bool
    {
        return in_array($user->role, [UserRole::Operator, UserRole::Admin], true);
    }
}
