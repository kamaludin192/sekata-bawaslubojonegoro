<?php

namespace App\Data\Pleno;

use App\Enums\StatusLembar;
use App\Models\NotulenLembarPleno;
use App\Models\User;

final readonly class UpdateNotulenData
{
    public function __construct(
        public ?User $actor,
        public NotulenLembarPleno $notulen,
        public string $kodeButir,
        public string $nomorLembar,
        public string $tanggalCatat,
        public string $pengusulNama,
        public string $jabatanPengusul,
        public string $pokokBahasan,
        public string $catatanNotulen,
        public ?StatusLembar $statusLembar = null,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
