<?php

namespace App\Actions\Pleno;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Pleno\CreateNotulenData;
use App\Enums\StatusLembar;
use App\Models\NotulenLembarPleno;
use Illuminate\Validation\ValidationException;

final readonly class CreateNotulenAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(CreateNotulenData $data): NotulenLembarPleno
    {
        $status = $data->statusLembar ?? StatusLembar::DicatatNotulen;

        if ($status === StatusLembar::MasukPleno) {
            throw ValidationException::withMessages([
                'status_lembar' => ['Status MASUK PLENO hanya dapat dicapai melalui pengesahan (ratify) oleh Master.'],
            ]);
        }

        return $this->transactions->run(function () use ($data, $status): NotulenLembarPleno {
            $notulen = NotulenLembarPleno::create([
                'tahun_anggaran' => $data->tahunAnggaran,
                'kode_butir' => trim($data->kodeButir),
                'nomor_lembar' => trim($data->nomorLembar),
                'tanggal_catat' => $data->tanggalCatat,
                'pengusul_nama' => trim($data->pengusulNama),
                'jabatan_pengusul' => trim($data->jabatanPengusul),
                'pokok_bahasan' => trim($data->pokokBahasan),
                'catatan_notulen' => trim($data->catatanNotulen),
                'status_lembar' => $status,
                'created_by' => $data->actor?->id,
            ]);

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'notulen.created',
                actor: $data->actor,
                entityType: 'notulen_lembar_pleno',
                entityId: $notulen->id,
                newValues: [
                    'tahun_anggaran' => $notulen->tahun_anggaran,
                    'kode_butir' => $notulen->kode_butir,
                    'nomor_lembar' => $notulen->nomor_lembar,
                    'status_lembar' => $status->value,
                ],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $notulen;
        });
    }
}
