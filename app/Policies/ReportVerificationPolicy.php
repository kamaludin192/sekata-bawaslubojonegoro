<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ReportVerification;
use App\Models\User;

class ReportVerificationPolicy
{
    public function viewAny(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin], true);
    }

    public function view(User $actor, ReportVerification $verification): bool
    {
        return $this->viewAny($actor);
    }

    public function issue(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin], true);
    }

    /** Alias matching Laravel's conventional create ability. */
    public function create(User $actor): bool
    {
        return $this->issue($actor);
    }

    /** Revocation is Master-only. */
    public function revoke(User $actor, ReportVerification $verification): bool
    {
        return $actor->role === UserRole::Master;
    }

    public function update(User $actor, ReportVerification $verification): bool
    {
        return false;
    }

    public function delete(User $actor, ReportVerification $verification): bool
    {
        return false;
    }

    public function restore(User $actor, ReportVerification $verification): bool
    {
        return false;
    }

    public function forceDelete(User $actor, ReportVerification $verification): bool
    {
        return false;
    }
}
