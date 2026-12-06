<?php

namespace App\Actions\Anggaran;

use App\Data\Anggaran\KurvaSPointData;
use App\Enums\RenjaStatus;
use App\Infrastructure\Anggaran\MoneyDecimal;
use App\Models\ProgramKerja;
use App\Models\RenjaKegiatan;
use App\Models\RpdTarget;
use App\Models\TahunAnggaran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final readonly class BuildExecutiveSummaryAction
{
    public function __construct(
        private CalculateKurvaSAction $calculateKurvaS,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function execute(int $tahunAnggaran): array
    {
        $tahun = TahunAnggaran::query()->where('tahun', $tahunAnggaran)->first();

        if ($tahun === null) {
            throw ValidationException::withMessages([
                'ta' => ["Tahun Anggaran {$tahunAnggaran} tidak ditemukan."],
            ]);
        }

        $renjaRows = RenjaKegiatan::query()
            ->forTahunAnggaran($tahunAnggaran)
            ->orderBy('id')
            ->get(['pagu', 'serapan', 'status_kegiatan']);

        $totalPagu = '0.00';
        $totalSerapan = '0.00';
        $potensiGeser = 0;
        $statusCounts = [];

        foreach ($renjaRows as $row) {
            $totalPagu = MoneyDecimal::add($totalPagu, (string) $row->pagu);
            $totalSerapan = MoneyDecimal::add($totalSerapan, (string) $row->serapan);

            $status = $row->status_kegiatan instanceof \BackedEnum
                ? (string) $row->status_kegiatan->value
                : (string) $row->status_kegiatan;

            $statusCounts[$status] = ($statusCounts[$status] ?? 0) + 1;

            if ($status === RenjaStatus::PotensiGeser->value) {
                $potensiGeser++;
            }
        }

        $programCount = ProgramKerja::query()->forTahunAnggaran($tahunAnggaran)->count();
        $rpdTargets = RpdTarget::query()->forTahun($tahunAnggaran)->get();

        return [
            'tahun_anggaran' => [
                'tahun' => $tahun->tahun,
                'label' => $tahun->label,
                'status' => $tahun->status instanceof \BackedEnum
                    ? (string) $tahun->status->value
                    : (string) $tahun->status,
            ],
            'kpi' => [
                'total_pagu' => $totalPagu,
                'total_serapan' => $totalSerapan,
                'sisa_pagu' => MoneyDecimal::sub($totalPagu, $totalSerapan),
                'serapan_persen' => MoneyDecimal::percentage($totalSerapan, $totalPagu),
                'program_count' => $programCount,
                'renja_count' => $renjaRows->count(),
                'potensi_geser_count' => $potensiGeser,
                'pleno_belum_selesai_count' => $this->openPlenoCount($tahunAnggaran),
            ],
            'dimensi' => [
                'program_kerja' => [
                    'count' => $programCount,
                ],
                'renja' => [
                    'count' => $renjaRows->count(),
                    'status_counts' => $statusCounts,
                ],
                'pleno' => [
                    'notulen_count' => $this->tableCount('notulen_lembar_pleno', $tahunAnggaran),
                    'keputusan_count' => $this->tableCount('keputusan_pleno', $tahunAnggaran),
                    'belum_selesai_count' => $this->openPlenoCount($tahunAnggaran),
                ],
            ],
            'rpd_targets' => $rpdTargets
                ->map(fn (RpdTarget $target): array => [
                    'bulan' => (int) $target->bulan,
                    'target_kumulatif_persen' => MoneyDecimal::normalize((string) $target->target_kumulatif_persen),
                ])
                ->values()
                ->all(),
            'kurva_s' => array_map(
                fn (KurvaSPointData $point): array => $this->presentKurvaPoint($point),
                $this->calculateKurvaS->execute($tahunAnggaran),
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentKurvaPoint(KurvaSPointData $point): array
    {
        return [
            'bulan' => $point->bulan,
            'label' => $point->label,
            'target_rpd' => $point->targetRpd,
            'aktual_serapan' => $point->aktualSerapan,
            'aktual_nominal' => $point->aktualNominal,
        ];
    }

    private function openPlenoCount(int $tahunAnggaran): int
    {
        if (! Schema::hasTable('keputusan_pleno')) {
            return 0;
        }

        return (int) DB::table('keputusan_pleno')
            ->where('tahun_anggaran', $tahunAnggaran)
            ->whereNull('deleted_at')
            ->where('status_tindak_lanjut', '!=', 'SELESAI')
            ->count();
    }

    private function tableCount(string $table, int $tahunAnggaran): int
    {
        if (! Schema::hasTable($table)) {
            return 0;
        }

        return (int) DB::table($table)
            ->where('tahun_anggaran', $tahunAnggaran)
            ->whereNull('deleted_at')
            ->count();
    }
}
