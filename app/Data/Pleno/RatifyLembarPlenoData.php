<?php

namespace App\Data\Pleno;

use App\Models\NotulenLembarPleno;
use App\Models\User;

final readonly class RatifyLembarPlenoData
{
    public function __construct(
        public ?User $actor,
        public NotulenLembarPleno $notulen,
        public string $kodePleno,
        public string $nomorSidang,
        public string $tanggalRapat,
        public string $isiKeputusan,
        public int $pelaksanaId,
        public string $tenggatWaktu,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
