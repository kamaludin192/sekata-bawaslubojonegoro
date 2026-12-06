<?php

namespace App\Data\Verification;

use App\Models\ReportVerification;
use App\Models\User;

readonly class RevokeReportQrData
{
    public function __construct(
        public User $actor,
        public ReportVerification $verification,
        public string $reason,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
