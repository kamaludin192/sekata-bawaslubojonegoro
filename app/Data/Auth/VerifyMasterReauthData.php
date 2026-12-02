<?php

namespace App\Data\Auth;

use App\Models\User;

readonly class VerifyMasterReauthData
{
    public function __construct(
        public User $actor,
        public ?string $password,
        public ?string $totpCode,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
