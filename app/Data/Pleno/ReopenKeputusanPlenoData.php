<?php

namespace App\Data\Pleno;

use App\Models\KeputusanPleno;
use App\Models\User;

final readonly class ReopenKeputusanPlenoData
{
    public function __construct(
        public ?User $actor,
        public KeputusanPleno $keputusanPleno,
        public string $alasan,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
