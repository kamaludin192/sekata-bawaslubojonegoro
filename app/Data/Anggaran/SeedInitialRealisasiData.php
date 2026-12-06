<?php

namespace App\Data\Anggaran;

use App\Models\RenjaKegiatan;
use App\Models\User;

final readonly class SeedInitialRealisasiData
{
    public function __construct(
        public ?User $actor,
        public RenjaKegiatan $renja,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
