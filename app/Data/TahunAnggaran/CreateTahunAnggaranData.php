<?php

namespace App\Data\TahunAnggaran;

use App\Enums\TahunAnggaranStatus;
use App\Models\User;

readonly class CreateTahunAnggaranData
{
    public function __construct(
        public int $tahun,
        public string $label,
        public TahunAnggaranStatus $status = TahunAnggaranStatus::Rencana,
        public ?User $actor = null,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
