<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\NotulenLembarPleno;
use App\Models\User;

class NotulenLembarPlenoPolicy
{
    public function viewAny(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin, UserRole::User], true);
    }

    public function view(User $actor, NotulenLembarPleno $notulen): bool
    {
        return $this->viewAny($actor);
    }

    public function create(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin], true);
    }

    /**
     * Role gate only. The MASUK PLENO lock is enforced as an HTTP 422
     * guardrail inside the Actions (per API_SPEC), not as a 403 here.
     */
    public function update(User $actor, NotulenLembarPleno $notulen): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin], true);
    }

    public function delete(User $actor, NotulenLembarPleno $notulen): bool
    {
        return $this->update($actor, $notulen);
    }

    public function ratify(User $actor, NotulenLembarPleno $notulen): bool
    {
        return $actor->role === UserRole::Master;
    }

    public function restore(User $actor, NotulenLembarPleno $notulen): bool
    {
        return false;
    }

    public function forceDelete(User $actor, NotulenLembarPleno $notulen): bool
    {
        return false;
    }
}
