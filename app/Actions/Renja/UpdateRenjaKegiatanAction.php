<?php

namespace App\Actions\Renja;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Renja\UpdateRenjaKegiatanData;
use App\Models\ProgramKerja;
use App\Models\RenjaKegiatan;
use Illuminate\Validation\ValidationException;

final readonly class UpdateRenjaKegiatanAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(UpdateRenjaKegiatanData $data): RenjaKegiatan
    {
        return $this->transactions->run(function () use ($data): RenjaKegiatan {
            $renja = $data->renja;

            if ($data->programId !== null) {
                $validProgram = ProgramKerja::query()
                    ->whereKey($data->programId)
                    ->where('tahun_anggaran', $renja->tahun_anggaran)
                    ->exists();

                if (! $validProgram) {
                    throw ValidationException::withMessages([
                        'program_id' => ['Program Kerja yang dipilih tidak ditemukan pada Tahun Anggaran pos RENJA ini.'],
                    ]);
                }
            }

            $before = $this->snapshot($renja);

            // Budget columns (pagu, pagu_semula, serapan) remain locked during Edit RENJA.
            $renja->update([
                'program_id' => $data->programId,
                'kode_kegiatan' => trim($data->kodeKegiatan),
                'nama_kegiatan' => trim($data->namaKegiatan),
                'kelompok_anggaran' => $data->kelompokAnggaran,
                'tipe_kegiatan' => trim($data->tipeKegiatan),
                'tanggal_kegiatan' => $data->tanggalKegiatan !== null && trim($data->tanggalKegiatan) !== ''
                    ? trim($data->tanggalKegiatan)
                    : null,
                'tahap_pencairan' => $data->tahapPencairan,
                'status_kegiatan' => $data->statusKegiatan,
            ]);

            $renja->refresh();

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'renja.updated',
                actor: $data->actor,
                entityType: 'renja_kegiatan',
                entityId: $renja->id,
                oldValues: $before,
                newValues: $this->snapshot($renja),
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $renja;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(RenjaKegiatan $renja): array
    {
        return [
            'program_id' => $renja->program_id,
            'kode_kegiatan' => $renja->kode_kegiatan,
            'nama_kegiatan' => $renja->nama_kegiatan,
            'kelompok_anggaran' => $renja->kelompok_anggaran instanceof \BackedEnum
                ? $renja->kelompok_anggaran->value
                : (string) $renja->kelompok_anggaran,
            'tipe_kegiatan' => $renja->tipe_kegiatan,
            'tanggal_kegiatan' => $renja->tanggal_kegiatan?->toDateString(),
            'tahap_pencairan' => $renja->tahap_pencairan instanceof \BackedEnum
                ? $renja->tahap_pencairan->value
                : (string) $renja->tahap_pencairan,
            'status_kegiatan' => $renja->status_kegiatan instanceof \BackedEnum
                ? $renja->status_kegiatan->value
                : (string) $renja->status_kegiatan,
        ];
    }
}
