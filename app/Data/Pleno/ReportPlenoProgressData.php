<?php

namespace App\Data\Pleno;

use App\Enums\StatusPleno;
use App\Models\KeputusanPleno;
use App\Models\User;

final readonly class ReportPlenoProgressData
{
    public function __construct(
        public ?User $actor,
        public KeputusanPleno $keputusanPleno,
        public StatusPleno $statusTindakLanjut,
        public ?string $catatanPenyelesaian = null,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
