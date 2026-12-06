<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\RenjaKegiatan;
use App\Models\User;

class RenjaKegiatanPolicy
{
    public function viewAny(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin, UserRole::User], true);
    }

    public function view(User $actor, RenjaKegiatan $renjaKegiatan): bool
    {
        return $this->viewAny($actor);
    }

    public function create(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin], true);
    }

    public function import(User $actor): bool
    {
        return $this->create($actor);
    }

    public function export(User $actor): bool
    {
        return $this->create($actor);
    }

    public function update(User $actor, RenjaKegiatan $renjaKegiatan): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin], true);
    }

    public function delete(User $actor, RenjaKegiatan $renjaKegiatan): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin], true);
    }

    public function restore(User $actor, RenjaKegiatan $renjaKegiatan): bool
    {
        return false;
    }

    public function forceDelete(User $actor, RenjaKegiatan $renjaKegiatan): bool
    {
        return false;
    }
}
