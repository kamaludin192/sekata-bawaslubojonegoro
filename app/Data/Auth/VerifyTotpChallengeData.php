<?php

namespace App\Data\Auth;

use App\Models\User;

readonly class VerifyTotpChallengeData
{
    public function __construct(
        public User $user,
        public string $code,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
