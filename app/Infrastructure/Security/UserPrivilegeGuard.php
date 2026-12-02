<?php

namespace App\Infrastructure\Security;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UserPrivilegeGuard
{
    public function assertSingleActiveAdminAvailable(?int $excludingUserId = null): void
    {
        $query = User::query()->role(UserRole::Admin)->active();

        if ($excludingUserId !== null) {
            $query->where('id', '!=', $excludingUserId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'role' => 'Sudah terdapat 1 akun Admin aktif. Nonaktifkan akun Admin lama terlebih dahulu.',
            ]);
        }
    }

    public function assertAnotherActiveMasterExists(int $excludingUserId): void
    {
        $exists = User::query()
            ->role(UserRole::Master)
            ->active()
            ->where('id', '!=', $excludingUserId)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'is_active' => 'Tidak dapat menonaktifkan atau menurunkan peran akun Master aktif terakhir.',
            ]);
        }
    }

    public function revokeAllSessions(int $userId): int
    {
        return DB::table('sessions')->where('user_id', $userId)->delete();
    }
}
