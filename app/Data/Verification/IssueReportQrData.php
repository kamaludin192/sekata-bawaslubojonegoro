<?php

namespace App\Data\Verification;

use App\Enums\ReportType;
use App\Models\User;

readonly class IssueReportQrData
{
    /**
     * @param  array<string, mixed>  $filter
     */
    public function __construct(
        public User $actor,
        public int $tahunAnggaran,
        public ReportType $reportType,
        public array $filter = [],
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
