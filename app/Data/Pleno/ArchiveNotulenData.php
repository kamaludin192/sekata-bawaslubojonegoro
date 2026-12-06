<?php

namespace App\Data\Pleno;

use App\Models\NotulenLembarPleno;
use App\Models\User;

final readonly class ArchiveNotulenData
{
    public function __construct(
        public ?User $actor,
        public NotulenLembarPleno $notulen,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
