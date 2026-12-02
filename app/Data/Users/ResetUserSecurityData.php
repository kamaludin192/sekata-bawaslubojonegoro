<?php

namespace App\Data\Users;

use App\Models\User;

readonly class ResetUserSecurityData
{
    public function __construct(
        public User $actor,
        public User $target,
        public ?string $actorPassword = null,
        public ?string $actorTotpCode = null,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
