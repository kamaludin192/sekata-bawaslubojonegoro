<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin], true);
    }

    public function create(User $actor, UserRole $targetRole = UserRole::User): bool
    {
        if ($actor->role === UserRole::Master) {
            return true;
        }

        if ($actor->role === UserRole::Admin) {
            return $targetRole === UserRole::User;
        }

        return false;
    }

    public function update(User $actor, User $target, ?UserRole $newRole = null): bool
    {
        if ($actor->role === UserRole::Master) {
            return true;
        }

        if ($actor->role === UserRole::Admin) {
            return $target->role === UserRole::User
                && ($newRole === null || $newRole === UserRole::User);
        }

        return false;
    }

    public function toggleActive(User $actor, User $target): bool
    {
        if ($actor->role === UserRole::Master) {
            return true;
        }

        if ($actor->role === UserRole::Admin) {
            return $target->role === UserRole::User;
        }

        return false;
    }

    public function resetSecurity(User $actor, User $target): bool
    {
        if ($actor->role === UserRole::Master) {
            return true;
        }

        if ($actor->role === UserRole::Admin) {
            return $target->role === UserRole::User;
        }

        return false;
    }
}
