<?php

namespace App\Actions\Pleno;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Pleno\CreateKeputusanPlenoData;
use App\Enums\StatusLembar;
use App\Enums\StatusPleno;
use App\Models\KeputusanPleno;
use App\Models\NotulenLembarPleno;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final readonly class CreateKeputusanPlenoAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(CreateKeputusanPlenoData $data): KeputusanPleno
    {
        return $this->transactions->run(function () use ($data): KeputusanPleno {
            $pelaksana = User::query()->active()->find($data->pelaksanaId);
            if ($pelaksana === null) {
                throw ValidationException::withMessages([
                    'pelaksana_id' => ['Pelaksana yang dipilih tidak ditemukan atau sudah tidak aktif.'],
                ]);
            }

            $notulen = null;
            if ($data->notulenId !== null) {
                /** @var NotulenLembarPleno $notulen */
                $notulen = NotulenLembarPleno::query()->lockForUpdate()->findOrFail($data->notulenId);

                if ($notulen->keputusanPleno()->exists()) {
                    throw ValidationException::withMessages([
                        'notulen_id' => ['Notulen ini sudah memiliki Keputusan Pleno yang aktif.'],
                    ]);
                }
            }

            $asalUsulan = $data->asalUsulan !== null && trim($data->asalUsulan) !== ''
                ? trim($data->asalUsulan)
                : ($notulen !== null ? mb_substr(trim($notulen->pokok_bahasan), 0, 160) : null);

            $keputusan = KeputusanPleno::create([
                'kode_pleno' => trim($data->kodePleno),
                'tahun_anggaran' => $data->tahunAnggaran,
                'notulen_id' => $notulen?->id,
                'asal_usulan' => $asalUsulan,
                'nomor_sidang' => trim($data->nomorSidang),
                'tanggal_rapat' => $data->tanggalRapat,
                'isi_keputusan' => trim($data->isiKeputusan),
                'pelaksana_id' => $pelaksana->id,
                'tenggat_waktu' => $data->tenggatWaktu,
                'status_tindak_lanjut' => StatusPleno::BelumSelesai,
                'created_by' => $data->actor?->id,
            ]);

            if ($notulen !== null && $notulen->status_lembar !== StatusLembar::MasukPleno) {
                $notulen->update(['status_lembar' => StatusLembar::MasukPleno]);
            }

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'keputusan_pleno.created',
                actor: $data->actor,
                entityType: 'keputusan_pleno',
                entityId: $keputusan->id,
                newValues: [
                    'tahun_anggaran' => $keputusan->tahun_anggaran,
                    'kode_pleno' => $keputusan->kode_pleno,
                    'nomor_sidang' => $keputusan->nomor_sidang,
                    'pelaksana_id' => $pelaksana->id,
                    'status_tindak_lanjut' => StatusPleno::BelumSelesai->value,
                    'notulen_id' => $notulen?->id,
                ],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $keputusan;
        });
    }
}
