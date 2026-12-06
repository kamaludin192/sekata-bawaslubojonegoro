<?php

namespace App\Data\Anggaran;

use App\Enums\TahapPencairan;
use App\Models\RenjaKegiatan;
use App\Models\User;

final readonly class RecordRealisasiData
{
    public function __construct(
        public ?User $actor,
        public RenjaKegiatan $renja,
        public string $serapanSesudah,
        public string $tanggalRealisasi,
        public TahapPencairan $tahapPencairan,
        public ?string $catatan = null,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
