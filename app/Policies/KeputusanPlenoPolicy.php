<?php

namespace App\Policies;

use App\Enums\StatusPleno;
use App\Enums\UserRole;
use App\Models\KeputusanPleno;
use App\Models\User;

class KeputusanPlenoPolicy
{
    public function viewAny(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Master, UserRole::Admin, UserRole::User], true);
    }

    public function view(User $actor, KeputusanPleno $keputusanPleno): bool
    {
        return $this->viewAny($actor);
    }

    public function create(User $actor): bool
    {
        return $actor->role === UserRole::Master;
    }

    public function update(User $actor, KeputusanPleno $keputusanPleno): bool
    {
        return $actor->role === UserRole::Master;
    }

    /** Alias used by the instruction-edit endpoint semantics. */
    public function updateInstruction(User $actor, KeputusanPleno $keputusanPleno): bool
    {
        return $this->update($actor, $keputusanPleno);
    }

    public function delete(User $actor, KeputusanPleno $keputusanPleno): bool
    {
        return $actor->role === UserRole::Master;
    }

    public function ratify(User $actor, ?KeputusanPleno $keputusanPleno = null): bool
    {
        return $actor->role === UserRole::Master;
    }

    public function reopen(User $actor, KeputusanPleno $keputusanPleno): bool
    {
        return $actor->role === UserRole::Master;
    }

    /**
     * Master may report on every item. Admin/User only on their own
     * assignment and only while the item is not SELESAI. The Action
     * additionally rejects any report on a SELESAI item with 422.
     */
    public function reportProgress(User $actor, KeputusanPleno $keputusanPleno): bool
    {
        if ($actor->role === UserRole::Master) {
            return true;
        }

        return $keputusanPleno->pelaksana_id === $actor->id
            && $keputusanPleno->status_tindak_lanjut !== StatusPleno::Selesai;
    }

    /**
     * Uploading evidence follows the progress-reporting assignment:
     * Master everywhere; Admin/User only on their own assignment while
     * the item is not SELESAI (the Action re-checks with a 422).
     */
    public function uploadBukti(User $actor, KeputusanPleno $keputusanPleno): bool
    {
        return $this->reportProgress($actor, $keputusanPleno);
    }

    /**
     * Streaming evidence: Master and Admin may view any item; User only
     * their own assignment.
     */
    public function downloadBukti(User $actor, KeputusanPleno $keputusanPleno): bool
    {
        if (in_array($actor->role, [UserRole::Master, UserRole::Admin], true)) {
            return true;
        }

        return $keputusanPleno->pelaksana_id === $actor->id;
    }

    public function restore(User $actor, KeputusanPleno $keputusanPleno): bool
    {
        return false;
    }

    public function forceDelete(User $actor, KeputusanPleno $keputusanPleno): bool
    {
        return false;
    }
}
