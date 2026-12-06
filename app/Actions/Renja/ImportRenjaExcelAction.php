<?php

namespace App\Actions\Renja;

use App\Actions\Anggaran\SeedInitialRealisasiAction;
use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Anggaran\SeedInitialRealisasiData;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Renja\ImportRenjaData;
use App\Enums\KelompokAnggaran;
use App\Enums\RenjaStatus;
use App\Enums\TahapPencairan;
use App\Infrastructure\Anggaran\MoneyDecimal;
use App\Models\ProgramKerja;
use App\Models\RenjaKegiatan;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Insert-only RENJA `.XLSX` import. Every row is validated before the first
 * insert; any duplicate `kode_kegiatan` or unknown `kode_program` aborts the
 * whole batch inside a single BEGIN IMMEDIATE transaction.
 */
final readonly class ImportRenjaExcelAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private SeedInitialRealisasiAction $seedInitialRealisasi,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(ImportRenjaData $data): int
    {
        if ($data->rows === []) {
            throw ValidationException::withMessages([
                'rows' => ['Tidak ada baris RENJA yang dapat diimpor.'],
            ]);
        }

        return $this->transactions->run(function () use ($data): int {
            /** @var array<string, int> $programs */
            $programs = ProgramKerja::query()
                ->forTahunAnggaran($data->tahunAnggaran)
                ->pluck('id', 'kode_program')
                ->all();

            $incomingCodes = array_map(
                fn (array $row): string => trim((string) ($row['kode_kegiatan'] ?? '')),
                $data->rows,
            );

            /** @var array<string, true> $existingCodes */
            $existingCodes = RenjaKegiatan::query()
                ->whereIn('kode_kegiatan', array_filter($incomingCodes))
                ->pluck('kode_kegiatan')
                ->mapWithKeys(fn (string $code): array => [$code => true])
                ->all();

            /** @var array<string, int> $seen */
            $seen = [];

            /** @var array<string, list<string>> $errors */
            $errors = [];

            foreach ($data->rows as $index => $row) {
                $kode = $incomingCodes[$index];

                if ($kode === '') {
                    $errors["rows.{$index}"][] = 'Kode kegiatan wajib diisi.';

                    continue;
                }

                if (isset($seen[$kode])) {
                    $errors["rows.{$index}"][] = 'Baris '.($index + 2).": Kode kegiatan {$kode} duplikat dengan baris ".($seen[$kode] + 2).'.';
                } else {
                    $seen[$kode] = $index;
                }

                if (isset($existingCodes[$kode])) {
                    $errors["rows.{$index}"][] = 'Baris '.($index + 2).": Kode kegiatan {$kode} sudah terdaftar pada database.";
                }

                $kodeProgram = trim((string) ($row['kode_program'] ?? ''));

                if ($kodeProgram !== '' && ! array_key_exists($kodeProgram, $programs)) {
                    $errors["rows.{$index}"][] = 'Baris '.($index + 2).": Kode program {$kodeProgram} tidak terdaftar pada Tahun Anggaran {$data->tahunAnggaran}.";
                }

                try {
                    $pagu = MoneyDecimal::normalize((string) ($row['pagu'] ?? '0'));
                    $serapan = MoneyDecimal::normalize((string) ($row['serapan'] ?? '0'));
                } catch (Throwable) {
                    $errors["rows.{$index}"][] = 'Baris '.($index + 2).': Nominal pagu atau serapan tidak valid.';

                    continue;
                }

                if (MoneyDecimal::compare($pagu, '0.00') < 0) {
                    $errors["rows.{$index}"][] = 'Baris '.($index + 2).': Pagu tidak boleh negatif.';
                }

                if (MoneyDecimal::compare($serapan, '0.00') < 0 || MoneyDecimal::compare($serapan, $pagu) > 0) {
                    $errors["rows.{$index}"][] = 'Baris '.($index + 2).': Serapan harus berada antara 0 dan pagu.';
                }
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            $createdCodes = [];

            foreach ($data->rows as $row) {
                $kode = trim((string) $row['kode_kegiatan']);
                $kodeProgram = trim((string) ($row['kode_program'] ?? ''));
                $pagu = MoneyDecimal::normalize((string) ($row['pagu'] ?? '0'));
                $serapan = MoneyDecimal::normalize((string) ($row['serapan'] ?? '0'));
                $tanggalKegiatan = trim((string) ($row['tanggal_kegiatan'] ?? ''));

                $renja = RenjaKegiatan::create([
                    'tahun_anggaran' => $data->tahunAnggaran,
                    'program_id' => $kodeProgram !== '' ? $programs[$kodeProgram] : null,
                    'kode_kegiatan' => $kode,
                    'nama_kegiatan' => trim((string) $row['nama_kegiatan']),
                    'kelompok_anggaran' => KelompokAnggaran::from((string) $row['kelompok_anggaran']),
                    'tipe_kegiatan' => trim((string) $row['tipe_kegiatan']),
                    'tanggal_kegiatan' => $tanggalKegiatan !== '' ? $tanggalKegiatan : null,
                    'pagu_semula' => $pagu,
                    'pagu' => $pagu,
                    'serapan' => $serapan,
                    'tahap_pencairan' => TahapPencairan::from((string) $row['tahap_pencairan']),
                    'status_kegiatan' => RenjaStatus::from((string) $row['status_kegiatan']),
                ]);

                $this->seedInitialRealisasi->execute(new SeedInitialRealisasiData(
                    actor: $data->actor,
                    renja: $renja,
                ));

                $createdCodes[] = $renja->kode_kegiatan;
            }

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'renja.imported',
                actor: $data->actor,
                entityType: 'renja_kegiatan',
                entityId: null,
                newValues: [
                    'tahun_anggaran' => $data->tahunAnggaran,
                    'imported_count' => count($createdCodes),
                    'kode_kegiatan' => $createdCodes,
                ],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return count($createdCodes);
        });
    }
}
