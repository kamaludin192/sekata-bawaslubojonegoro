<?php

namespace App\Data\Users;

use App\Enums\UserRole;
use App\Models\User;

readonly class UpdateUserData
{
    public function __construct(
        public User $actor,
        public User $target,
        public string $namaLengkap,
        public string $jabatan,
        public ?string $nip,
        public UserRole $role,
        public bool $isActive,
        public ?string $actorPassword = null,
        public ?string $actorTotpCode = null,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
