<?php

namespace App\Data\Pleno;

use App\Models\KeputusanPleno;
use App\Models\User;

final readonly class UpdateKeputusanPlenoData
{
    public function __construct(
        public ?User $actor,
        public KeputusanPleno $keputusanPleno,
        public string $kodePleno,
        public string $nomorSidang,
        public string $tanggalRapat,
        public string $isiKeputusan,
        public int $pelaksanaId,
        public string $tenggatWaktu,
        public ?string $asalUsulan = null,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
