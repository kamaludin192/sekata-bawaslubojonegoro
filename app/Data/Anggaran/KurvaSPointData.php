<?php

namespace App\Data\Anggaran;

final readonly class KurvaSPointData
{
    public function __construct(
        public int $bulan,
        public string $label,
        public string $targetRpd,
        public ?string $aktualSerapan,
        public ?string $aktualNominal,
    ) {}
}
