<?php

namespace App\Actions\Renja;

use App\Actions\Anggaran\SeedInitialRealisasiAction;
use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Anggaran\SeedInitialRealisasiData;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Renja\CreateRenjaKegiatanData;
use App\Infrastructure\Anggaran\MoneyDecimal;
use App\Models\ProgramKerja;
use App\Models\RenjaKegiatan;
use Illuminate\Validation\ValidationException;

final readonly class CreateRenjaKegiatanAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private RecordAuditLogAction $recordAuditLog,
        private SeedInitialRealisasiAction $seedInitialRealisasi,
    ) {}

    public function execute(CreateRenjaKegiatanData $data): RenjaKegiatan
    {
        $pagu = MoneyDecimal::normalize($data->pagu);
        $serapan = MoneyDecimal::normalize($data->serapan);

        if (MoneyDecimal::compare($pagu, '0.00') < 0) {
            throw ValidationException::withMessages([
                'pagu' => ['Nominal pagu RENJA tidak boleh negatif.'],
            ]);
        }

        if (MoneyDecimal::compare($serapan, '0.00') < 0 || MoneyDecimal::compare($serapan, $pagu) > 0) {
            throw ValidationException::withMessages([
                'serapan' => ['Nominal serapan awal harus berada antara Rp 0,00 hingga nilai pagu.'],
            ]);
        }

        return $this->transactions->run(function () use ($data, $pagu, $serapan): RenjaKegiatan {
            if ($data->programId !== null) {
                $validProgram = ProgramKerja::query()
                    ->whereKey($data->programId)
                    ->where('tahun_anggaran', $data->tahunAnggaran)
                    ->exists();

                if (! $validProgram) {
                    throw ValidationException::withMessages([
                        'program_id' => ['Program Kerja yang dipilih tidak ditemukan pada Tahun Anggaran tersebut.'],
                    ]);
                }
            }

            $renja = RenjaKegiatan::create([
                'tahun_anggaran' => $data->tahunAnggaran,
                'program_id' => $data->programId,
                'kode_kegiatan' => trim($data->kodeKegiatan),
                'nama_kegiatan' => trim($data->namaKegiatan),
                'kelompok_anggaran' => $data->kelompokAnggaran,
                'tipe_kegiatan' => trim($data->tipeKegiatan),
                'tanggal_kegiatan' => $data->tanggalKegiatan !== null && trim($data->tanggalKegiatan) !== ''
                    ? trim($data->tanggalKegiatan)
                    : null,
                'pagu_semula' => $pagu,
                'pagu' => $pagu,
                'serapan' => $serapan,
                'tahap_pencairan' => $data->tahapPencairan,
                'status_kegiatan' => $data->statusKegiatan,
            ]);

            $this->seedInitialRealisasi->execute(new SeedInitialRealisasiData(
                actor: $data->actor,
                renja: $renja,
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'renja.created',
                actor: $data->actor,
                entityType: 'renja_kegiatan',
                entityId: $renja->id,
                newValues: [
                    'tahun_anggaran' => $renja->tahun_anggaran,
                    'program_id' => $renja->program_id,
                    'kode_kegiatan' => $renja->kode_kegiatan,
                    'nama_kegiatan' => $renja->nama_kegiatan,
                    'kelompok_anggaran' => $renja->kelompok_anggaran->value,
                    'tanggal_kegiatan' => $renja->tanggal_kegiatan?->toDateString(),
                    'pagu_semula' => MoneyDecimal::normalize((string) $renja->pagu_semula),
                    'pagu' => MoneyDecimal::normalize((string) $renja->pagu),
                    'serapan' => MoneyDecimal::normalize((string) $renja->serapan),
                    'tahap_pencairan' => $renja->tahap_pencairan->value,
                    'status_kegiatan' => $renja->status_kegiatan->value,
                ],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $renja;
        });
    }
}
