<?php

namespace App\Actions\ProgramKerja;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\ProgramKerja\CreateProgramKerjaData;
use App\Models\ProgramKerja;
use Illuminate\Validation\ValidationException;

final readonly class CreateProgramKerjaAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(CreateProgramKerjaData $data): ProgramKerja
    {
        if ($data->capaianPersen < 0 || $data->capaianPersen > 100) {
            throw ValidationException::withMessages([
                'capaian_persen' => ['Persentase capaian program harus berada di antara 0 dan 100.'],
            ]);
        }

        return $this->transactions->run(function () use ($data): ProgramKerja {
            $program = ProgramKerja::create([
                'tahun_anggaran' => $data->tahunAnggaran,
                'kode_program' => trim($data->kodeProgram),
                'nama_program' => trim($data->namaProgram),
                'penanggung_jawab' => trim($data->penanggungJawab),
                'target_output' => trim($data->targetOutput),
                'capaian_persen' => $data->capaianPersen,
                'status_program' => $data->statusProgram,
                'keterangan' => $data->keterangan !== null && trim($data->keterangan) !== ''
                    ? trim($data->keterangan)
                    : null,
            ]);

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'program_kerja.created',
                actor: $data->actor,
                entityType: 'program_kerja',
                entityId: $program->id,
                newValues: [
                    'tahun_anggaran' => $program->tahun_anggaran,
                    'kode_program' => $program->kode_program,
                    'nama_program' => $program->nama_program,
                    'penanggung_jawab' => $program->penanggung_jawab,
                    'target_output' => $program->target_output,
                    'capaian_persen' => $program->capaian_persen,
                    'status_program' => $program->status_program->value,
                ],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $program;
        });
    }
}
