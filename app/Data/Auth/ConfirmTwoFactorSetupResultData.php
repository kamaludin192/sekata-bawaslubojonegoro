<?php

namespace App\Data\Auth;

use App\Models\User;

readonly class ConfirmTwoFactorSetupResultData
{
    /**
     * @param  list<string>  $recoveryCodes
     */
    public function __construct(
        public User $user,
        public array $recoveryCodes,
    ) {}
}
