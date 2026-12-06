<?php

namespace App\Actions\Anggaran;

use App\Contracts\ClockInterface;
use App\Data\Anggaran\KurvaSPointData;
use App\Enums\TahunAnggaranStatus;
use App\Infrastructure\Anggaran\MoneyDecimal;
use App\Models\RpdTarget;
use App\Models\TahunAnggaran;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Server-side Kurva-S engine. All monetary and percentage arithmetic uses
 * bcmath; PHP floats are never involved.
 */
final readonly class CalculateKurvaSAction
{
    /** @var list<string> */
    private const MONTH_LABELS = [
        'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];

    public function __construct(
        private ClockInterface $clock,
    ) {}

    /**
     * @return list<KurvaSPointData>
     */
    public function execute(int $tahunAnggaran): array
    {
        $tahunAnggaranRecord = TahunAnggaran::query()
            ->where('tahun', $tahunAnggaran)
            ->first();

        if ($tahunAnggaranRecord === null) {
            throw ValidationException::withMessages([
                'ta' => ["Tahun Anggaran {$tahunAnggaran} tidak ditemukan."],
            ]);
        }

        $now = $this->clock->now();
        $status = $tahunAnggaranRecord->status;
        $lastVisibleMonth = $this->resolveLastVisibleMonth($tahunAnggaran, $status, $now);

        $totalPagu = $this->totalPagu($tahunAnggaran);
        $rpdByMonth = $this->rpdByMonth($tahunAnggaran);
        $logsByRenja = $this->logsByRenja($tahunAnggaran);

        $points = [];

        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $target = $rpdByMonth[$bulan]
                ?? MoneyDecimal::normalize(RpdTarget::DEFAULT_CURVE[$bulan - 1]);

            if ($bulan > $lastVisibleMonth) {
                $points[] = new KurvaSPointData(
                    bulan: $bulan,
                    label: self::MONTH_LABELS[$bulan - 1],
                    targetRpd: $target,
                    aktualSerapan: null,
                    aktualNominal: null,
                );

                continue;
            }

            $nominal = $this->cumulativeNominalAtMonthEnd($logsByRenja, $tahunAnggaran, $bulan);

            $points[] = new KurvaSPointData(
                bulan: $bulan,
                label: self::MONTH_LABELS[$bulan - 1],
                targetRpd: $target,
                aktualSerapan: MoneyDecimal::percentage($nominal, $totalPagu),
                aktualNominal: $nominal,
            );
        }

        return $points;
    }

    private function resolveLastVisibleMonth(
        int $tahunAnggaran,
        TahunAnggaranStatus $status,
        CarbonImmutable $now,
    ): int {
        $currentYear = (int) $now->format('Y');

        if ($status === TahunAnggaranStatus::Arsip || $tahunAnggaran < $currentYear) {
            return 12;
        }

        if ($status === TahunAnggaranStatus::Rencana || $tahunAnggaran > $currentYear) {
            return 0;
        }

        return (int) $now->format('n');
    }

    private function totalPagu(int $tahunAnggaran): string
    {
        $total = '0.00';

        DB::table('renja_kegiatan')
            ->where('tahun_anggaran', $tahunAnggaran)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->select('pagu')
            ->chunk(500, function (Collection $rows) use (&$total): void {
                foreach ($rows as $row) {
                    $total = MoneyDecimal::add($total, (string) $row->pagu);
                }
            });

        return $total;
    }

    /**
     * @return array<int, string>
     */
    private function rpdByMonth(int $tahunAnggaran): array
    {
        $targets = [];

        foreach (RpdTarget::query()->where('tahun_anggaran', $tahunAnggaran)->get() as $target) {
            $targets[(int) $target->bulan] = MoneyDecimal::normalize((string) $target->target_kumulatif_persen);
        }

        return $targets;
    }

    /**
     * @return array<int, list<array{tanggal: string, serapan: string, id: int}>>
     */
    private function logsByRenja(int $tahunAnggaran): array
    {
        $rows = DB::table('realisasi_logs as rl')
            ->join('renja_kegiatan as rk', 'rk.id', '=', 'rl.renja_id')
            ->where('rk.tahun_anggaran', $tahunAnggaran)
            ->whereNull('rk.deleted_at')
            ->orderBy('rl.tanggal_realisasi')
            ->orderBy('rl.id')
            ->select([
                'rl.id',
                'rl.renja_id',
                'rl.tanggal_realisasi',
                'rl.serapan_sesudah',
            ])
            ->get();

        $grouped = [];

        foreach ($rows as $row) {
            $grouped[(int) $row->renja_id][] = [
                'tanggal' => (string) $row->tanggal_realisasi,
                'serapan' => (string) $row->serapan_sesudah,
                'id' => (int) $row->id,
            ];
        }

        return $grouped;
    }

    /**
     * The latest cumulative `serapan_sesudah` per RENJA whose realisation date
     * falls on or before the end of the given month. Downward corrections on a
     * later date therefore only affect that month and the months after it.
     *
     * @param  array<int, list<array{tanggal: string, serapan: string, id: int}>>  $logsByRenja
     */
    private function cumulativeNominalAtMonthEnd(array $logsByRenja, int $tahunAnggaran, int $bulan): string
    {
        $daysInMonth = CarbonImmutable::create($tahunAnggaran, $bulan, 1)->daysInMonth;
        $monthEnd = sprintf('%04d-%02d-%02d', $tahunAnggaran, $bulan, $daysInMonth);
        $total = '0.00';

        foreach ($logsByRenja as $logs) {
            $latest = null;

            foreach ($logs as $log) {
                if ($log['tanggal'] > $monthEnd) {
                    break;
                }
                $latest = $log;
            }

            if ($latest !== null) {
                $total = MoneyDecimal::add($total, $latest['serapan']);
            }
        }

        return $total;
    }
}
