<?php

namespace App\Data\Auth;

use App\Models\User;

readonly class RotatePasswordData
{
    public function __construct(
        public User $user,
        public string $currentPassword,
        public string $newPassword,
        public string $currentSessionId,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
