<?php

namespace App\Data\Anggaran;

use App\Models\User;

final readonly class UpdateRpdTargetsData
{
    /**
     * @param  list<RpdTargetValueData>  $targets
     */
    public function __construct(
        public ?User $actor,
        public int $tahunAnggaran,
        public array $targets,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
