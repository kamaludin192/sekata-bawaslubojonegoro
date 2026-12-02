<?php

namespace App\Data\Auth;

readonly class AuthenticatePasswordData
{
    public function __construct(
        public string $email,
        public string $password,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
