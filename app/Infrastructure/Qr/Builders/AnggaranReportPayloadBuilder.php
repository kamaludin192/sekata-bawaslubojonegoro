<?php

namespace App\Infrastructure\Qr\Builders;

use App\Contracts\ReportPayloadBuilderInterface;
use App\Enums\ReportType;
use App\Enums\RenjaStatus;
use App\Infrastructure\Anggaran\MoneyDecimal;
use App\Models\ProgramKerja;
use App\Models\RenjaKegiatan;

/**
 * [OCP] Non-sensitive budget summaries for renja_rekap & anggaran_ringkasan.
 * Only aggregate pagu/serapan figures are exposed publicly — never activity
 * names, staff names, or per-row detail.
 */
final class AnggaranReportPayloadBuilder implements ReportPayloadBuilderInterface
{
    public function supports(ReportType $type): bool
    {
        return in_array($type, [ReportType::RenjaRekap, ReportType::AnggaranRingkasan], true);
    }

    public function buildPublicSummary(array $params): array
    {
        $tahun = (int) ($params['tahun_anggaran'] ?? 0);
        $filter = is_array($params['filter'] ?? null) ? $params['filter'] : [];
        $scopeLabel = isset($filter['scope_label']) && is_string($filter['scope_label']) && $filter['scope_label'] !== ''
            ? $filter['scope_label']
            : 'Seluruh Kegiatan';

        $rows = RenjaKegiatan::query()
            ->forTahunAnggaran($tahun)
            ->get(['pagu', 'serapan', 'status_kegiatan']);

        $totalPagu = '0.00';
        $totalSerapan = '0.00';
        $potensiGeser = 0;

        foreach ($rows as $row) {
            $totalPagu = MoneyDecimal::add($totalPagu, (string) $row->pagu);
            $totalSerapan = MoneyDecimal::add($totalSerapan, (string) $row->serapan);

            $status = $row->status_kegiatan instanceof \BackedEnum
                ? (string) $row->status_kegiatan->value
                : (string) $row->status_kegiatan;

            if ($status === RenjaStatus::PotensiGeser->value) {
                $potensiGeser++;
            }
        }

        $summary = [
            'title' => $params['report_type'] instanceof ReportType && $params['report_type'] === ReportType::AnggaranRingkasan
                ? 'Ringkasan Anggaran'
                : 'Rekap RENJA',
            'scope_label' => $scopeLabel,
            'tahun_anggaran' => $tahun,
            'total_kegiatan' => $rows->count(),
            'total_pagu' => $totalPagu,
            'total_serapan' => $totalSerapan,
            'serapan_persen' => MoneyDecimal::percentage($totalSerapan, $totalPagu),
        ];

        if (($params['report_type'] ?? null) === ReportType::AnggaranRingkasan) {
            $summary['total_program'] = ProgramKerja::query()->forTahunAnggaran($tahun)->count();
            $summary['potensi_geser_count'] = $potensiGeser;
        }

        return $summary;
    }
}
