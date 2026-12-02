<?php

namespace App\Actions\ProgramKerja;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\ProgramKerja\ArchiveProgramKerjaData;
use Illuminate\Validation\ValidationException;

final readonly class ArchiveProgramKerjaAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(ArchiveProgramKerjaData $data): void
    {
        $this->transactions->run(function () use ($data): void {
            $program = $data->programKerja;

            $activeRenjaCount = $program->renjaKegiatan()->count();
            if ($activeRenjaCount > 0) {
                throw ValidationException::withMessages([
                    'program_kerja' => [
                        "Program Kerja [{$program->kode_program}] tidak dapat diarsipkan karena masih terhubung ke {$activeRenjaCount} pos RENJA aktif.",
                    ],
                ]);
            }

            $snapshot = [
                'tahun_anggaran' => $program->tahun_anggaran,
                'kode_program' => $program->kode_program,
                'nama_program' => $program->nama_program,
            ];

            $program->delete();

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'program_kerja.archived',
                actor: $data->actor,
                entityType: 'program_kerja',
                entityId: $program->id,
                oldValues: $snapshot,
                newValues: ['deleted_at' => $program->deleted_at?->toIso8601String()],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));
        });
    }
}
