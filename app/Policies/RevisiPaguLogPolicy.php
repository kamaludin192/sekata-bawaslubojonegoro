<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\RevisiPaguLog;
use App\Models\User;

class RevisiPaguLogPolicy
{
    public function viewAny(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin, UserRole::User], true);
    }

    public function view(User $actor, RevisiPaguLog $log): bool
    {
        return $this->viewAny($actor);
    }

    public function create(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin], true);
    }
}
