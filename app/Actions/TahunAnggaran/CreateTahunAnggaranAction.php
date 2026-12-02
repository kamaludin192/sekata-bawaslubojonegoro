<?php

namespace App\Actions\TahunAnggaran;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\TahunAnggaran\CreateTahunAnggaranData;
use App\Models\RpdTarget;
use App\Models\TahunAnggaran;

final readonly class CreateTahunAnggaranAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(CreateTahunAnggaranData $data): TahunAnggaran
    {
        return $this->transactions->run(function () use ($data): TahunAnggaran {
            $tahunAnggaran = TahunAnggaran::create([
                'tahun' => $data->tahun,
                'label' => $data->label,
                'status' => $data->status,
                'created_by' => $data->actor?->id,
            ]);

            foreach (RpdTarget::DEFAULT_CURVE as $index => $persen) {
                RpdTarget::create([
                    'tahun_anggaran' => $tahunAnggaran->tahun,
                    'bulan' => $index + 1,
                    'target_kumulatif_persen' => $persen,
                    'updated_by' => $data->actor?->id,
                ]);
            }

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'tahun_anggaran.created',
                actor: $data->actor,
                entityType: 'tahun_anggarans',
                entityId: $tahunAnggaran->id,
                newValues: [
                    'tahun' => $tahunAnggaran->tahun,
                    'label' => $tahunAnggaran->label,
                    'status' => $tahunAnggaran->status->value,
                    'seeded_rpd_months' => count(RpdTarget::DEFAULT_CURVE),
                ],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $tahunAnggaran;
        });
    }
}
