<?php

namespace App\Actions\Pleno;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Pleno\ArchiveKeputusanPlenoData;
use App\Enums\StatusPleno;
use App\Models\KeputusanPleno;
use Illuminate\Validation\ValidationException;

final readonly class ArchiveKeputusanPlenoAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(ArchiveKeputusanPlenoData $data): void
    {
        $this->transactions->run(function () use ($data): void {
            /** @var KeputusanPleno $keputusan */
            $keputusan = KeputusanPleno::query()->lockForUpdate()->findOrFail($data->keputusanPleno->id);

            if ($keputusan->status_tindak_lanjut === StatusPleno::Selesai) {
                throw ValidationException::withMessages([
                    'status_tindak_lanjut' => ['Keputusan Pleno yang sudah SELESAI tidak dapat diarsipkan.'],
                ]);
            }

            if ($keputusan->lampiran_bukti !== null) {
                throw ValidationException::withMessages([
                    'lampiran_bukti' => ['Keputusan Pleno yang sudah memiliki lampiran bukti tidak dapat diarsipkan.'],
                ]);
            }

            $before = [
                'kode_pleno' => $keputusan->kode_pleno,
                'nomor_sidang' => $keputusan->nomor_sidang,
                'status_tindak_lanjut' => $keputusan->status_tindak_lanjut->value,
            ];

            $keputusan->delete();

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'keputusan_pleno.archived',
                actor: $data->actor,
                entityType: 'keputusan_pleno',
                entityId: $keputusan->id,
                oldValues: $before,
                newValues: ['deleted_at' => $keputusan->deleted_at?->toIso8601String()],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));
        });
    }
}
