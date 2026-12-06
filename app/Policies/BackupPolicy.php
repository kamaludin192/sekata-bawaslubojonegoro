<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Backup authorization (no single Eloquent model — the controller consults
 * this policy directly): export ∈ {Master, Admin}, restore = Master only.
 */
class BackupPolicy
{
    public function export(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin], true);
    }

    public function metadata(User $actor): bool
    {
        return $this->export($actor);
    }

    public function restore(User $actor): bool
    {
        return $actor->role === UserRole::Master;
    }
}
