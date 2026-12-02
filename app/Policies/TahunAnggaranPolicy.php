<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\TahunAnggaran;
use App\Models\User;

class TahunAnggaranPolicy
{
    public function viewAny(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin, UserRole::User], true);
    }

    public function create(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin], true);
    }

    public function update(User $actor, TahunAnggaran $tahunAnggaran): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin], true);
    }
}
