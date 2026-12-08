<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canManageApplications($user);
    }

    public function view(User $user, Application $application): bool
    {
        return $this->canManageApplications($user);
    }

    public function create(User $user): bool
    {
        return $this->canManageApplications($user);
    }

    public function update(User $user, Application $application): bool
    {
        return $this->canManageApplications($user);
    }

    public function delete(User $user, Application $application): bool
    {
        return $this->canManageApplications($user);
    }

    public function restore(User $user, Application $application): bool
    {
        return $this->canManageApplications($user);
    }

    public function forceDelete(User $user, Application $application): bool
    {
        return $this->canManageApplications($user);
    }

    private function canManageApplications(User $user): bool
    {
        return in_array($user->role, [UserRole::Operator, UserRole::Admin], true);
    }
}
