<?php

namespace App\Data\Pleno;

use App\Models\User;

final readonly class CreateKeputusanPlenoData
{
    public function __construct(
        public ?User $actor,
        public int $tahunAnggaran,
        public string $kodePleno,
        public string $nomorSidang,
        public string $tanggalRapat,
        public string $isiKeputusan,
        public int $pelaksanaId,
        public string $tenggatWaktu,
        public ?int $notulenId = null,
        public ?string $asalUsulan = null,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
