<?php

namespace App\Infrastructure\Excel;

use App\Infrastructure\Anggaran\MoneyDecimal;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Reads a RENJA `.XLSX` workbook into the JSON row shape accepted by
 * `POST /api/v1/renja/import`. The real MIME type is checked with finfo before
 * PhpSpreadsheet is allowed to parse the file.
 */
final class RenjaExcelParser
{
    private const MAX_ROWS = 500;

    private const MAX_ZIP_ENTRIES = 200;

    private const MAX_UNCOMPRESSED_BYTES = 64 * 1024 * 1024;

    /** @var list<string> */
    private const ALLOWED_MIME_TYPES = [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip',
        'application/x-zip-compressed',
    ];

    /** @var array<string, string> */
    private const HEADER_ALIASES = [
        'kode_kegiatan' => 'kode_kegiatan',
        'kode kegiatan' => 'kode_kegiatan',
        'kode' => 'kode_kegiatan',
        'kode_program' => 'kode_program',
        'kode program' => 'kode_program',
        'nama_kegiatan' => 'nama_kegiatan',
        'nama kegiatan' => 'nama_kegiatan',
        'kelompok_anggaran' => 'kelompok_anggaran',
        'kelompok anggaran' => 'kelompok_anggaran',
        'tipe_kegiatan' => 'tipe_kegiatan',
        'tipe kegiatan' => 'tipe_kegiatan',
        'tanggal_kegiatan' => 'tanggal_kegiatan',
        'tanggal kegiatan' => 'tanggal_kegiatan',
        'pagu' => 'pagu',
        'serapan' => 'serapan',
        'tahap_pencairan' => 'tahap_pencairan',
        'tahap pencairan' => 'tahap_pencairan',
        'status_kegiatan' => 'status_kegiatan',
        'status kegiatan' => 'status_kegiatan',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function parse(UploadedFile $file): array
    {
        $this->assertRealMimeType($file);
        $this->assertSafeZipContainer($file);

        try {
            $spreadsheet = IOFactory::createReader('Xlsx')
                ->setReadDataOnly(true)
                ->load($file->getRealPath());
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                'file' => ['Berkas .XLSX tidak dapat dibaca. Pastikan berkas tidak rusak atau terproteksi.'],
            ]);
        }

        try {
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $this->toRows($sheet);
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => ['Berkas .XLSX tidak memiliki baris data RENJA yang dapat diimpor.'],
            ]);
        }

        if (count($rows) > self::MAX_ROWS) {
            throw ValidationException::withMessages([
                'file' => ['Impor dibatasi maksimal '.self::MAX_ROWS.' baris per berkas.'],
            ]);
        }

        return $rows;
    }

    private function assertRealMimeType(UploadedFile $file): void
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());

        if ($extension !== 'xlsx') {
            throw ValidationException::withMessages([
                'file' => ['Berkas impor wajib berekstensi .XLSX (bukan .xls, .csv, atau ekstensi ganda).'],
            ]);
        }

        $mime = '';

        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $detected = finfo_file($finfo, (string) $file->getRealPath());
                $mime = is_string($detected) ? strtolower($detected) : '';
                finfo_close($finfo);
            }
        }

        if (! in_array($mime, self::ALLOWED_MIME_TYPES, true)) {
            throw ValidationException::withMessages([
                'file' => ['Tipe berkas nyata tidak dikenali sebagai workbook .XLSX yang sah.'],
            ]);
        }
    }

    /**
     * Reject zip-bomb style workbooks and traversal-style entry names before
     * PhpSpreadsheet is allowed to inflate the archive.
     */
    private function assertSafeZipContainer(UploadedFile $file): void
    {
        if (! class_exists(\ZipArchive::class)) {
            return;
        }

        $zip = new \ZipArchive;

        if ($zip->open((string) $file->getRealPath()) !== true) {
            throw ValidationException::withMessages([
                'file' => ['Berkas .XLSX bukan arsip workbook yang valid.'],
            ]);
        }

        try {
            if ($zip->numFiles > self::MAX_ZIP_ENTRIES) {
                throw ValidationException::withMessages([
                    'file' => ['Struktur workbook terlalu kompleks untuk diimpor dengan aman.'],
                ]);
            }

            $totalUncompressed = 0;

            for ($index = 0; $index < $zip->numFiles; $index++) {
                $stat = $zip->statIndex($index);

                if (! is_array($stat)) {
                    continue;
                }

                $entryName = (string) ($stat['name'] ?? '');

                if (
                    str_contains($entryName, '..')
                    || str_starts_with($entryName, '/')
                    || str_starts_with($entryName, '\\')
                    || preg_match('/^[A-Za-z]:[\\\\\/]/', $entryName) === 1
                ) {
                    throw ValidationException::withMessages([
                        'file' => ['Berkas .XLSX memuat jalur entri yang tidak aman.'],
                    ]);
                }

                $totalUncompressed += (int) ($stat['size'] ?? 0);

                if ($totalUncompressed > self::MAX_UNCOMPRESSED_BYTES) {
                    throw ValidationException::withMessages([
                        'file' => ['Ukuran isi workbook setelah dekompresi melebihi batas aman.'],
                    ]);
                }
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function toRows(Worksheet $sheet): array
    {
        $highestRow = (int) $sheet->getHighestDataRow();
        $highestColumnIndex = Coordinate::columnIndexFromString(
            $sheet->getHighestDataColumn(),
        );

        if ($highestRow < 2) {
            return [];
        }

        $headers = [];

        for ($column = 1; $column <= $highestColumnIndex; $column++) {
            $raw = $sheet->getCell([$column, 1])->getValue();
            $normalized = $this->normalizeHeader($raw);

            if ($normalized !== null) {
                $headers[$column] = $normalized;
            }
        }

        if (! in_array('kode_kegiatan', $headers, true)) {
            throw ValidationException::withMessages([
                'file' => ['Baris pertama .XLSX wajib memuat kolom "kode_kegiatan".'],
            ]);
        }

        $rows = [];

        for ($rowNumber = 2; $rowNumber <= $highestRow; $rowNumber++) {
            $row = [];

            foreach ($headers as $column => $header) {
                $cell = $sheet->getCell([$column, $rowNumber]);
                $value = $cell->getValue();

                $row[$header] = match ($header) {
                    'tanggal_kegiatan' => $this->normalizeDate($value),
                    'pagu', 'serapan' => $this->normalizeMoney($value),
                    default => $this->normalizeText($value),
                };
            }

            if ($this->isBlankRow($row)) {
                continue;
            }

            $rows[] = $row;
        }

        return $rows;
    }

    private function normalizeHeader(mixed $value): ?string
    {
        $raw = strtolower(trim((string) $value));

        if ($raw === '') {
            return null;
        }

        $raw = preg_replace('/[_\-]+/', ' ', $raw) ?? $raw;
        $raw = preg_replace('/\s+/', ' ', $raw) ?? $raw;

        return self::HEADER_ALIASES[$raw]
            ?? self::HEADER_ALIASES[str_replace(' ', '_', $raw)]
            ?? null;
    }

    private function normalizeText(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function normalizeMoney(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '0.00';
        }

        if (is_int($value) || is_float($value)) {
            // PhpSpreadsheet hands numeric cells back as int/float. Convert the
            // shortest round-trip string (never float arithmetic) and let
            // bcmath apply the money scale, keeping this boundary float-free.
            return MoneyDecimal::normalize((string) $value);
        }

        $raw = trim((string) $value);
        $raw = str_ireplace(['rp', 'idr', ' '], '', $raw);

        $lastComma = strrpos($raw, ',');
        $lastDot = strrpos($raw, '.');

        if ($lastComma !== false && $lastDot !== false) {
            if ($lastComma > $lastDot) {
                $raw = str_replace('.', '', $raw);
                $raw = str_replace(',', '.', $raw);
            } else {
                $raw = str_replace(',', '', $raw);
            }
        } elseif ($lastComma !== false) {
            $raw = str_replace(',', '.', $raw);
        } elseif (substr_count($raw, '.') > 1) {
            $raw = str_replace('.', '', $raw);
        }

        return $raw;
    }

    private function normalizeDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            if ((float) $value > 0) {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            }

            return null;
        }

        $raw = trim((string) $value);

        if ($raw === '') {
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $matches)) {
            return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])
                ? $raw
                : null;
        }

        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $raw, $matches)) {
            // Indonesian workbooks conventionally use dd/mm/yyyy.
            return checkdate((int) $matches[2], (int) $matches[1], (int) $matches[3])
                ? sprintf('%04d-%02d-%02d', (int) $matches[3], (int) $matches[2], (int) $matches[1])
                : null;
        }

        return $raw;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function isBlankRow(array $row): bool
    {
        foreach (['kode_kegiatan', 'nama_kegiatan', 'pagu', 'serapan'] as $key) {
            if (! empty($row[$key]) && (string) $row[$key] !== '0.00') {
                return false;
            }
        }

        return true;
    }
}
