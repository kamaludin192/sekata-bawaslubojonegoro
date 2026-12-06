<?php

namespace App\Actions\Renja;

use App\Infrastructure\Anggaran\MoneyDecimal;
use App\Models\RenjaKegiatan;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Builds the server-side RENJA recap `.XLSX`. The header row is intentionally
 * identical to the import contract so an exported file can be re-imported.
 */
final readonly class ExportRenjaExcelAction
{
    /** @var list<string> */
    private const HEADERS = [
        'kode_kegiatan',
        'kode_program',
        'nama_kegiatan',
        'kelompok_anggaran',
        'tipe_kegiatan',
        'tanggal_kegiatan',
        'pagu',
        'serapan',
        'tahap_pencairan',
        'status_kegiatan',
    ];

    /**
     * @return array{path: string, filename: string}
     */
    public function execute(int $tahunAnggaran): array
    {
        $rows = RenjaKegiatan::query()
            ->forTahunAnggaran($tahunAnggaran)
            ->with('programKerja:id,kode_program')
            ->orderBy('kode_kegiatan')
            ->get();

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator('SEKATA Bawaslu Kabupaten Bojonegoro')
            ->setTitle("Rekap RENJA {$tahunAnggaran}");

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle("RENJA {$tahunAnggaran}");
        $sheet->fromArray(self::HEADERS, null, 'A1');

        $rowNumber = 2;

        foreach ($rows as $renja) {
            $sheet->fromArray([
                $renja->kode_kegiatan,
                $renja->programKerja?->kode_program,
                $renja->nama_kegiatan,
                $renja->kelompok_anggaran->value,
                $renja->tipe_kegiatan,
                $renja->tanggal_kegiatan?->toDateString(),
                MoneyDecimal::normalize((string) $renja->pagu),
                MoneyDecimal::normalize((string) $renja->serapan),
                $renja->tahap_pencairan->value,
                $renja->status_kegiatan->value,
            ], null, 'A'.$rowNumber);

            $sheet->getStyle('G'.$rowNumber.':H'.$rowNumber)
                ->getNumberFormat()
                ->setFormatCode('#,##0.00');

            $rowNumber++;
        }

        $lastRow = max(1, $rowNumber - 1);

        $sheet->getStyle('A1:J1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['argb' => 'FFFFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF7F1D1D'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getStyle('A1:J'.$lastRow)
            ->getAlignment()
            ->setVertical(Alignment::VERTICAL_TOP);

        foreach (range('A', 'J') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $sheet->freezePane('A2');

        $directory = storage_path('app/private/tmp');

        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $path = $directory.DIRECTORY_SEPARATOR.'renja-'.$tahunAnggaran.'-'.Str::uuid().'.xlsx';

        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return [
            'path' => $path,
            'filename' => "Rekap-RENJA-{$tahunAnggaran}.xlsx",
        ];
    }
}
