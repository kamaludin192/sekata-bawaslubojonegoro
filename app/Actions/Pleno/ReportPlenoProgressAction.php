<?php

namespace App\Actions\Pleno;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Pleno\ReportPlenoProgressData;
use App\Enums\StatusPleno;
use App\Models\KeputusanPleno;
use Illuminate\Validation\ValidationException;

final readonly class ReportPlenoProgressAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(ReportPlenoProgressData $data): KeputusanPleno
    {
        return $this->transactions->run(function () use ($data): KeputusanPleno {
            /** @var KeputusanPleno $keputusan */
            $keputusan = KeputusanPleno::query()->lockForUpdate()->findOrFail($data->keputusanPleno->id);

            if ($keputusan->status_tindak_lanjut === StatusPleno::Selesai) {
                throw ValidationException::withMessages([
                    'status_tindak_lanjut' => ['Keputusan Pleno yang sudah SELESAI tidak dapat diubah lagi. Hanya Master yang dapat membuka kembali (reopen).'],
                ]);
            }

            $before = [
                'status_tindak_lanjut' => $keputusan->status_tindak_lanjut->value,
                'catatan_penyelesaian' => $keputusan->catatan_penyelesaian,
            ];

            $catatan = $data->catatanPenyelesaian !== null && trim($data->catatanPenyelesaian) !== ''
                ? trim($data->catatanPenyelesaian)
                : $keputusan->catatan_penyelesaian;

            $keputusan->update([
                'status_tindak_lanjut' => $data->statusTindakLanjut,
                'catatan_penyelesaian' => $catatan,
            ]);
            $keputusan->refresh();

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'keputusan_pleno.progress_reported',
                actor: $data->actor,
                entityType: 'keputusan_pleno',
                entityId: $keputusan->id,
                oldValues: $before,
                newValues: [
                    'status_tindak_lanjut' => $data->statusTindakLanjut->value,
                    'catatan_penyelesaian' => $catatan,
                    'pelaksana_id' => $keputusan->pelaksana_id,
                ],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $keputusan;
        });
    }
}
