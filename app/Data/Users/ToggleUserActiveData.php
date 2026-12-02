<?php

namespace App\Data\Users;

use App\Models\User;

readonly class ToggleUserActiveData
{
    public function __construct(
        public User $actor,
        public User $target,
        public bool $isActive,
        public ?string $actorPassword = null,
        public ?string $actorTotpCode = null,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
