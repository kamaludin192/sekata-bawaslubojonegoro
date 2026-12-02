<?php

namespace App\Actions\Renja;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\RenjaArchiveGuardInterface;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Renja\ArchiveRenjaKegiatanData;
use App\Infrastructure\Anggaran\MoneyDecimal;
use Illuminate\Validation\ValidationException;

final readonly class ArchiveRenjaKegiatanAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private RenjaArchiveGuardInterface $archiveGuard,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(ArchiveRenjaKegiatanData $data): void
    {
        $this->transactions->run(function () use ($data): void {
            $renja = $data->renja;

            $blockingReason = $this->archiveGuard->blockingReason($renja);
            if ($blockingReason !== null) {
                throw ValidationException::withMessages([
                    'renja' => [$blockingReason],
                ]);
            }

            $snapshot = [
                'tahun_anggaran' => $renja->tahun_anggaran,
                'kode_kegiatan' => $renja->kode_kegiatan,
                'nama_kegiatan' => $renja->nama_kegiatan,
                'pagu' => MoneyDecimal::normalize((string) $renja->pagu),
            ];

            $renja->delete();

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'renja.archived',
                actor: $data->actor,
                entityType: 'renja_kegiatan',
                entityId: $renja->id,
                oldValues: $snapshot,
                newValues: ['deleted_at' => $renja->deleted_at?->toIso8601String()],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));
        });
    }
}
