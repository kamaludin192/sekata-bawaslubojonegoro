<?php

namespace App\Data\Auth;

readonly class TwoFactorSetupData
{
    public function __construct(
        public string $secret,
        public string $otpAuthUri,
        public string $qrSvg,
    ) {}
}
