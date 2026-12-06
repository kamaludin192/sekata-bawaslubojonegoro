<?php

namespace App\Actions\Pleno;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\PrivateBuktiStorageInterface;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Pleno\UploadBuktiPlenoData;
use App\Enums\StatusPleno;
use App\Models\KeputusanPleno;
use Illuminate\Validation\ValidationException;

final readonly class UploadBuktiPlenoAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private PrivateBuktiStorageInterface $buktiStorage,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(UploadBuktiPlenoData $data): KeputusanPleno
    {
        return $this->transactions->run(function () use ($data): KeputusanPleno {
            /** @var KeputusanPleno $keputusan */
            $keputusan = KeputusanPleno::query()->lockForUpdate()->findOrFail($data->keputusanPleno->id);

            if ($keputusan->status_tindak_lanjut === StatusPleno::Selesai) {
                throw ValidationException::withMessages([
                    'status_tindak_lanjut' => ['Lampiran bukti tidak dapat diunggah pada Keputusan Pleno yang sudah SELESAI.'],
                ]);
            }

            $previousPath = $keputusan->lampiran_bukti;

            $stored = $this->buktiStorage->store($data->file, (int) $keputusan->tahun_anggaran);

            $keputusan->update([
                'lampiran_bukti' => $stored->relativePath,
                'lampiran_original_name' => $stored->originalName,
                'lampiran_mime' => $stored->mimeType,
            ]);
            $keputusan->refresh();

            if ($previousPath !== null && $previousPath !== $stored->relativePath) {
                $this->buktiStorage->delete($previousPath);
            }

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'keputusan_pleno.bukti_uploaded',
                actor: $data->actor,
                entityType: 'keputusan_pleno',
                entityId: $keputusan->id,
                oldValues: ['lampiran_bukti' => $previousPath],
                newValues: [
                    'lampiran_bukti' => $stored->relativePath,
                    'lampiran_original_name' => $stored->originalName,
                    'lampiran_mime' => $stored->mimeType,
                    'lampiran_size_bytes' => $stored->sizeBytes,
                ],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $keputusan;
        });
    }
}
