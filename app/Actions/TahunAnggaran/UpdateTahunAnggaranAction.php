<?php

namespace App\Actions\TahunAnggaran;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\TahunAnggaran\UpdateTahunAnggaranData;
use App\Models\TahunAnggaran;

final readonly class UpdateTahunAnggaranAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(UpdateTahunAnggaranData $data): TahunAnggaran
    {
        return $this->transactions->run(function () use ($data): TahunAnggaran {
            $tahunAnggaran = $data->tahunAnggaran;

            $before = [
                'tahun' => $tahunAnggaran->tahun,
                'label' => $tahunAnggaran->label,
                'status' => $tahunAnggaran->status instanceof \BackedEnum
                    ? $tahunAnggaran->status->value
                    : (string) $tahunAnggaran->status,
            ];

            $tahunAnggaran->update([
                'label' => $data->label,
                'status' => $data->status,
            ]);

            $tahunAnggaran->refresh();

            $after = [
                'tahun' => $tahunAnggaran->tahun,
                'label' => $tahunAnggaran->label,
                'status' => $tahunAnggaran->status->value,
            ];

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'tahun_anggaran.updated',
                actor: $data->actor,
                entityType: 'tahun_anggarans',
                entityId: $tahunAnggaran->id,
                oldValues: $before,
                newValues: $after,
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $tahunAnggaran;
        });
    }
}
