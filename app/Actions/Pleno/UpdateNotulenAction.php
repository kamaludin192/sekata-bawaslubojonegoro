<?php

namespace App\Actions\Pleno;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Pleno\UpdateNotulenData;
use App\Enums\StatusLembar;
use App\Models\NotulenLembarPleno;
use Illuminate\Validation\ValidationException;

final readonly class UpdateNotulenAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(UpdateNotulenData $data): NotulenLembarPleno
    {
        if ($data->statusLembar === StatusLembar::MasukPleno) {
            throw ValidationException::withMessages([
                'status_lembar' => ['Status MASUK PLENO hanya dapat dicapai melalui pengesahan (ratify) oleh Master.'],
            ]);
        }

        return $this->transactions->run(function () use ($data): NotulenLembarPleno {
            /** @var NotulenLembarPleno $notulen */
            $notulen = NotulenLembarPleno::query()->lockForUpdate()->findOrFail($data->notulen->id);

            if ($notulen->status_lembar === StatusLembar::MasukPleno) {
                throw ValidationException::withMessages([
                    'status_lembar' => ['Notulen yang sudah berstatus MASUK PLENO tidak dapat diubah lagi.'],
                ]);
            }

            $before = $this->snapshot($notulen);

            $notulen->update([
                'kode_butir' => trim($data->kodeButir),
                'nomor_lembar' => trim($data->nomorLembar),
                'tanggal_catat' => $data->tanggalCatat,
                'pengusul_nama' => trim($data->pengusulNama),
                'jabatan_pengusul' => trim($data->jabatanPengusul),
                'pokok_bahasan' => trim($data->pokokBahasan),
                'catatan_notulen' => trim($data->catatanNotulen),
                'status_lembar' => $data->statusLembar ?? $notulen->status_lembar,
            ]);
            $notulen->refresh();

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'notulen.updated',
                actor: $data->actor,
                entityType: 'notulen_lembar_pleno',
                entityId: $notulen->id,
                oldValues: $before,
                newValues: $this->snapshot($notulen),
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $notulen;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(NotulenLembarPleno $notulen): array
    {
        return [
            'kode_butir' => $notulen->kode_butir,
            'nomor_lembar' => $notulen->nomor_lembar,
            'status_lembar' => $notulen->status_lembar instanceof \BackedEnum
                ? $notulen->status_lembar->value
                : (string) $notulen->status_lembar,
            'pokok_bahasan' => $notulen->pokok_bahasan,
        ];
    }
}
