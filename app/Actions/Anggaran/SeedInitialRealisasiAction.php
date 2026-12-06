<?php

namespace App\Actions\Anggaran;

use App\Contracts\ClockInterface;
use App\Data\Anggaran\SeedInitialRealisasiData;
use App\Enums\TahunAnggaranStatus;
use App\Infrastructure\Anggaran\MoneyDecimal;
use App\Models\RealisasiLog;
use App\Models\TahunAnggaran;

/**
 * Keeps the Kurva-S ledger coherent whenever a RENJA position is born with an
 * initial absorbed amount (manual creation or .XLSX import).
 */
final readonly class SeedInitialRealisasiAction
{
    public function __construct(
        private ClockInterface $clock,
    ) {}

    public function execute(SeedInitialRealisasiData $data): ?RealisasiLog
    {
        $renja = $data->renja;
        $serapan = MoneyDecimal::normalize((string) $renja->serapan);

        if (MoneyDecimal::compare($serapan, '0.00') <= 0) {
            return null;
        }

        $tahunAnggaran = TahunAnggaran::query()
            ->where('tahun', $renja->tahun_anggaran)
            ->first();

        $tanggal = $this->resolveTanggal($data, $tahunAnggaran?->status);

        return RealisasiLog::create([
            'renja_id' => $renja->id,
            'tanggal_realisasi' => $tanggal,
            'serapan_sebelum' => '0.00',
            'serapan_sesudah' => $serapan,
            'selisih_realisasi' => $serapan,
            'tahap_pencairan' => $renja->tahap_pencairan,
            'catatan' => 'Entri awal serapan saat pos RENJA dibuat.',
            'created_by' => $data->actor?->id,
        ]);
    }

    private function resolveTanggal(SeedInitialRealisasiData $data, ?TahunAnggaranStatus $status): string
    {
        $renja = $data->renja;

        if ($renja->tanggal_kegiatan !== null) {
            return $renja->tanggal_kegiatan->toDateString();
        }

        $tahun = (int) $renja->tahun_anggaran;

        if ($status === TahunAnggaranStatus::Arsip) {
            return sprintf('%04d-12-31', $tahun);
        }

        return $this->clock->now()->toDateString();
    }
}
