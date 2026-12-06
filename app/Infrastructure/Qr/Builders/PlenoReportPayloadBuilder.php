<?php

namespace App\Infrastructure\Qr\Builders;

use App\Contracts\ReportPayloadBuilderInterface;
use App\Enums\ReportType;
use App\Enums\StatusPleno;
use App\Models\KeputusanPleno;
use App\Models\NotulenLembarPleno;

/**
 * [OCP] Non-sensitive pleno summaries. STRICTLY aggregates only: document
 * numbers and counts. Employee names/e-mails, notulen text, pimpinan
 * instructions, and bukti paths must never enter this snapshot.
 */
final class PlenoReportPayloadBuilder implements ReportPayloadBuilderInterface
{
    public function supports(ReportType $type): bool
    {
        return in_array($type, [ReportType::LembarPleno, ReportType::BeritaAcaraPleno], true);
    }

    public function buildPublicSummary(array $params): array
    {
        $tahun = (int) ($params['tahun_anggaran'] ?? 0);
        $filter = is_array($params['filter'] ?? null) ? $params['filter'] : [];
        $type = $params['report_type'] ?? null;

        if ($type === ReportType::BeritaAcaraPleno) {
            return $this->beritaAcaraSummary($tahun, $filter);
        }

        return $this->lembarPlenoSummary($tahun, $filter);
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array<string, mixed>
     */
    private function lembarPlenoSummary(int $tahun, array $filter): array
    {
        $nomorLembar = isset($filter['nomor_lembar']) && is_string($filter['nomor_lembar']) && $filter['nomor_lembar'] !== ''
            ? $filter['nomor_lembar']
            : null;

        $query = NotulenLembarPleno::query()->forTahunAnggaran($tahun);
        if ($nomorLembar !== null) {
            $query->nomorLembar($nomorLembar);
        }

        $rows = $query->get(['nomor_lembar']);

        return [
            'title' => 'Lembar Pleno',
            'filter_label' => $nomorLembar ?? 'Seluruh Lembar Pleno',
            'tahun_anggaran' => $tahun,
            'nomor_lembar_list' => $rows->pluck('nomor_lembar')->unique()->values()->all(),
            'jumlah_butir' => $rows->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array<string, mixed>
     */
    private function beritaAcaraSummary(int $tahun, array $filter): array
    {
        $nomorSidang = isset($filter['nomor_sidang']) && is_string($filter['nomor_sidang']) && $filter['nomor_sidang'] !== ''
            ? $filter['nomor_sidang']
            : null;

        $query = KeputusanPleno::query()->forTahunAnggaran($tahun);
        if ($nomorSidang !== null) {
            $query->nomorSidang($nomorSidang);
        }

        $rows = $query->get(['nomor_sidang', 'status_tindak_lanjut']);

        $selesai = $rows->filter(function (KeputusanPleno $row): bool {
            $status = $row->status_tindak_lanjut instanceof \BackedEnum
                ? (string) $row->status_tindak_lanjut->value
                : (string) $row->status_tindak_lanjut;

            return $status === StatusPleno::Selesai->value;
        })->count();

        return [
            'title' => 'Berita Acara Pleno',
            'filter_label' => $nomorSidang ?? 'Seluruh Berita Acara',
            'tahun_anggaran' => $tahun,
            'nomor_sidang_list' => $rows->pluck('nomor_sidang')->unique()->values()->all(),
            'jumlah_keputusan' => $rows->count(),
            'jumlah_selesai' => $selesai,
        ];
    }
}
