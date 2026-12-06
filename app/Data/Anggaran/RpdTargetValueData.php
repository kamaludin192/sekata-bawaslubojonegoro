<?php

namespace App\Data\Anggaran;

final readonly class RpdTargetValueData
{
    public function __construct(
        public int $bulan,
        public string $targetKumulatifPersen,
    ) {}
}
