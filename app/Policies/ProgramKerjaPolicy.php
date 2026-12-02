<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ProgramKerja;
use App\Models\User;

class ProgramKerjaPolicy
{
    public function viewAny(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin, UserRole::User], true);
    }

    public function view(User $actor, ProgramKerja $programKerja): bool
    {
        return $this->viewAny($actor);
    }

    public function create(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin], true);
    }

    public function update(User $actor, ProgramKerja $programKerja): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin], true);
    }

    public function delete(User $actor, ProgramKerja $programKerja): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin], true);
    }

    public function restore(User $actor, ProgramKerja $programKerja): bool
    {
        return false;
    }

    public function forceDelete(User $actor, ProgramKerja $programKerja): bool
    {
        return false;
    }
}
