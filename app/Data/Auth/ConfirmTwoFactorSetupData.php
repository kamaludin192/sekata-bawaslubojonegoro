<?php

namespace App\Data\Auth;

use App\Models\User;

readonly class ConfirmTwoFactorSetupData
{
    public function __construct(
        public User $user,
        public string $code,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
