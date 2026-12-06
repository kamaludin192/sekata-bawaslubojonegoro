<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\RpdTarget;
use App\Models\User;

class RpdTargetPolicy
{
    public function viewAny(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin, UserRole::User], true);
    }

    public function view(User $actor, RpdTarget $target): bool
    {
        return $this->viewAny($actor);
    }

    public function update(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin], true);
    }
}
