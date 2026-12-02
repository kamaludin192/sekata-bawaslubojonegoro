<?php

namespace App\Data\Auth;

use App\Models\User;

readonly class BootstrapMasterResultData
{
    public function __construct(
        public User $masterUser,
        public bool $createdMaster,
        public ?string $temporaryPassword,
        public int $tahunAnggaranCreated,
        public int $totalTahunAnggaran,
        public int $totalRpdTargets,
    ) {}
}
