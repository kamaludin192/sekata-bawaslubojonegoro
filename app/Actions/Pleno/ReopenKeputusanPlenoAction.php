<?php

namespace App\Actions\Pleno;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Pleno\ReopenKeputusanPlenoData;
use App\Enums\StatusPleno;
use App\Models\KeputusanPleno;
use Illuminate\Validation\ValidationException;

final readonly class ReopenKeputusanPlenoAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(ReopenKeputusanPlenoData $data): KeputusanPleno
    {
        return $this->transactions->run(function () use ($data): KeputusanPleno {
            /** @var KeputusanPleno $keputusan */
            $keputusan = KeputusanPleno::query()->lockForUpdate()->findOrFail($data->keputusanPleno->id);

            if ($keputusan->status_tindak_lanjut !== StatusPleno::Selesai) {
                throw ValidationException::withMessages([
                    'status_tindak_lanjut' => ['Hanya Keputusan Pleno yang berstatus SELESAI yang dapat dibuka kembali (reopen).'],
                ]);
            }

            $keputusan->update(['status_tindak_lanjut' => StatusPleno::Proses]);
            $keputusan->refresh();

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'keputusan_pleno.reopened',
                actor: $data->actor,
                entityType: 'keputusan_pleno',
                entityId: $keputusan->id,
                oldValues: [
                    'status_tindak_lanjut' => StatusPleno::Selesai->value,
                    'catatan_penyelesaian' => $keputusan->catatan_penyelesaian,
                ],
                newValues: [
                    'status_tindak_lanjut' => StatusPleno::Proses->value,
                    'alasan' => trim($data->alasan),
                    'pelaksana_id' => $keputusan->pelaksana_id,
                ],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $keputusan;
        });
    }
}
