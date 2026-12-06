<?php

namespace App\Data\Backup;

readonly class BackupRestoreResultData
{
    public function __construct(
        public int $usersSyncedCount,
        public int $deactivatedUsersCount,
        public int $tahunAnggaranCount,
        public int $programKerjaCount,
        public int $renjaKegiatanCount,
        public int $rpdTargetCount,
        public int $notulenCount,
        public int $keputusanPlenoCount,
        public int $revisiPaguLogCount,
        public int $realisasiLogCount,
    ) {}

    /**
     * @return array<string, int>
     */
    public function toArray(): array
    {
        return [
            'users_synced_count' => $this->usersSyncedCount,
            'deactivated_users_count' => $this->deactivatedUsersCount,
            'tahun_anggarans_count' => $this->tahunAnggaranCount,
            'program_kerja_count' => $this->programKerjaCount,
            'renja_kegiatan_count' => $this->renjaKegiatanCount,
            'rpd_targets_count' => $this->rpdTargetCount,
            'notulen_count' => $this->notulenCount,
            'keputusan_pleno_count' => $this->keputusanPlenoCount,
            'revisi_pagu_logs_count' => $this->revisiPaguLogCount,
            'realisasi_logs_count' => $this->realisasiLogCount,
        ];
    }
}
