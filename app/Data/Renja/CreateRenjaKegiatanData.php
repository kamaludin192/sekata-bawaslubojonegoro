<?php

namespace App\Data\Renja;

use App\Enums\KelompokAnggaran;
use App\Enums\RenjaStatus;
use App\Enums\TahapPencairan;
use App\Models\User;

final readonly class CreateRenjaKegiatanData
{
    public function __construct(
        public ?User $actor,
        public int $tahunAnggaran,
        public ?int $programId,
        public string $kodeKegiatan,
        public string $namaKegiatan,
        public KelompokAnggaran $kelompokAnggaran,
        public string $tipeKegiatan,
        public ?string $tanggalKegiatan,
        public string $pagu,
        public string $serapan,
        public TahapPencairan $tahapPencairan,
        public RenjaStatus $statusKegiatan,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
