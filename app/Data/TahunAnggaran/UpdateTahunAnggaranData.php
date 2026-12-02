<?php

namespace App\Data\TahunAnggaran;

use App\Enums\TahunAnggaranStatus;
use App\Models\TahunAnggaran;
use App\Models\User;

readonly class UpdateTahunAnggaranData
{
    public function __construct(
        public TahunAnggaran $tahunAnggaran,
        public string $label,
        public TahunAnggaranStatus $status,
        public ?User $actor = null,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
