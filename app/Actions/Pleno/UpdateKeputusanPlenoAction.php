<?php

namespace App\Actions\Pleno;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Pleno\UpdateKeputusanPlenoData;
use App\Enums\StatusPleno;
use App\Models\KeputusanPleno;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final readonly class UpdateKeputusanPlenoAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(UpdateKeputusanPlenoData $data): KeputusanPleno
    {
        return $this->transactions->run(function () use ($data): KeputusanPleno {
            /** @var KeputusanPleno $keputusan */
            $keputusan = KeputusanPleno::query()->lockForUpdate()->findOrFail($data->keputusanPleno->id);

            if ($keputusan->status_tindak_lanjut === StatusPleno::Selesai || $keputusan->lampiran_bukti !== null) {
                throw ValidationException::withMessages([
                    'keputusan_pleno' => ['Keputusan Pleno yang sudah SELESAI atau memiliki lampiran bukti tidak dapat diubah lagi.'],
                ]);
            }

            $pelaksana = User::query()->active()->find($data->pelaksanaId);
            if ($pelaksana === null) {
                throw ValidationException::withMessages([
                    'pelaksana_id' => ['Pelaksana yang dipilih tidak ditemukan atau sudah tidak aktif.'],
                ]);
            }

            $before = $this->snapshot($keputusan);

            $keputusan->update([
                'kode_pleno' => trim($data->kodePleno),
                'nomor_sidang' => trim($data->nomorSidang),
                'tanggal_rapat' => $data->tanggalRapat,
                'isi_keputusan' => trim($data->isiKeputusan),
                'pelaksana_id' => $pelaksana->id,
                'tenggat_waktu' => $data->tenggatWaktu,
                'asal_usulan' => $data->asalUsulan !== null && trim($data->asalUsulan) !== ''
                    ? trim($data->asalUsulan)
                    : $keputusan->asal_usulan,
            ]);
            $keputusan->refresh();

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'keputusan_pleno.updated',
                actor: $data->actor,
                entityType: 'keputusan_pleno',
                entityId: $keputusan->id,
                oldValues: $before,
                newValues: $this->snapshot($keputusan),
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $keputusan;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(KeputusanPleno $keputusan): array
    {
        return [
            'kode_pleno' => $keputusan->kode_pleno,
            'nomor_sidang' => $keputusan->nomor_sidang,
            'pelaksana_id' => $keputusan->pelaksana_id,
            'tenggat_waktu' => $keputusan->tenggat_waktu?->toDateString(),
            'status_tindak_lanjut' => $keputusan->status_tindak_lanjut instanceof \BackedEnum
                ? $keputusan->status_tindak_lanjut->value
                : (string) $keputusan->status_tindak_lanjut,
        ];
    }
}
