<?php

namespace App\Actions\Pleno;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Pleno\RatifyLembarPlenoData;
use App\Enums\StatusLembar;
use App\Enums\StatusPleno;
use App\Models\KeputusanPleno;
use App\Models\NotulenLembarPleno;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final readonly class RatifyLembarPlenoAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(RatifyLembarPlenoData $data): KeputusanPleno
    {
        return $this->transactions->run(function () use ($data): KeputusanPleno {
            /** @var NotulenLembarPleno $notulen */
            $notulen = NotulenLembarPleno::query()->lockForUpdate()->findOrFail($data->notulen->id);

            if ($notulen->status_lembar === StatusLembar::MasukPleno) {
                throw ValidationException::withMessages([
                    'notulen' => ['Notulen ini sudah berstatus MASUK PLENO dan telah disahkan menjadi Keputusan Pleno.'],
                ]);
            }

            if ($notulen->keputusanPleno()->exists()) {
                throw ValidationException::withMessages([
                    'notulen' => ['Notulen ini sudah memiliki Keputusan Pleno yang aktif.'],
                ]);
            }

            $pelaksana = User::query()->active()->find($data->pelaksanaId);
            if ($pelaksana === null) {
                throw ValidationException::withMessages([
                    'pelaksana_id' => ['Pelaksana yang dipilih tidak ditemukan atau sudah tidak aktif.'],
                ]);
            }

            $keputusan = KeputusanPleno::create([
                'kode_pleno' => trim($data->kodePleno),
                'tahun_anggaran' => $notulen->tahun_anggaran,
                'notulen_id' => $notulen->id,
                'asal_usulan' => mb_substr(trim($notulen->pokok_bahasan), 0, 160),
                'nomor_sidang' => trim($data->nomorSidang),
                'tanggal_rapat' => $data->tanggalRapat,
                'isi_keputusan' => trim($data->isiKeputusan),
                'pelaksana_id' => $pelaksana->id,
                'tenggat_waktu' => $data->tenggatWaktu,
                'status_tindak_lanjut' => StatusPleno::BelumSelesai,
                'created_by' => $data->actor?->id,
            ]);

            $statusBefore = $notulen->status_lembar->value;
            $notulen->update(['status_lembar' => StatusLembar::MasukPleno]);

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'notulen.ratified',
                actor: $data->actor,
                entityType: 'notulen_lembar_pleno',
                entityId: $notulen->id,
                oldValues: ['status_lembar' => $statusBefore],
                newValues: [
                    'status_lembar' => StatusLembar::MasukPleno->value,
                    'kode_pleno' => $keputusan->kode_pleno,
                    'keputusan_pleno_id' => $keputusan->id,
                    'pelaksana_id' => $pelaksana->id,
                ],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $keputusan;
        });
    }
}
