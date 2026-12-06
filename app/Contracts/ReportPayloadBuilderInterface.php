<?php

namespace App\Contracts;

use App\Enums\ReportType;

interface ReportPayloadBuilderInterface
{
    public function supports(ReportType $type): bool;

    /**
     * Build the non-sensitive public summary snapshot for /verifikasi.
     *
     * @param  array<string, mixed>  $params  Expected: tahun_anggaran (int), filter (array)
     * @return array<string, mixed>
     */
    public function buildPublicSummary(array $params): array;
}
