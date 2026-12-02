<?php

namespace App\Data\Users;

use App\Models\User;

readonly class UserCreatedResultData
{
    public function __construct(
        public User $user,
        public string $temporaryPassword,
    ) {}
}
