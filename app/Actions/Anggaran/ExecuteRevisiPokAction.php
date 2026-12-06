<?php

namespace App\Actions\Anggaran;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Anggaran\RevisiPokData;
use App\Data\Audit\AuditLogEntryData;
use App\Infrastructure\Anggaran\MoneyDecimal;
use App\Models\RenjaKegiatan;
use App\Models\RevisiPaguLog;
use Illuminate\Validation\ValidationException;

final readonly class ExecuteRevisiPokAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(RevisiPokData $data): RenjaKegiatan
    {
        $paguSesudah = MoneyDecimal::normalize($data->paguSesudah);

        if (MoneyDecimal::compare($paguSesudah, '0.00') < 0) {
            throw ValidationException::withMessages([
                'pagu_sesudah' => ['Pagu sesudah revisi tidak boleh negatif.'],
            ]);
        }

        return $this->transactions->run(function () use ($data, $paguSesudah): RenjaKegiatan {
            /** @var RenjaKegiatan $renja */
            $renja = RenjaKegiatan::query()->lockForUpdate()->findOrFail($data->renja->id);
            $paguSebelum = MoneyDecimal::normalize((string) $renja->pagu);
            $serapan = MoneyDecimal::normalize((string) $renja->serapan);

            if (MoneyDecimal::compare($paguSesudah, $serapan) < 0) {
                throw ValidationException::withMessages([
                    'pagu_sesudah' => [
                        "Pagu sesudah revisi (Rp {$paguSesudah}) tidak boleh lebih kecil dari serapan aktual (Rp {$serapan}).",
                    ],
                ]);
            }

            RevisiPaguLog::create([
                'renja_id' => $renja->id,
                'nomor_revisi' => trim($data->nomorRevisi),
                'pagu_sebelum' => $paguSebelum,
                'pagu_sesudah' => $paguSesudah,
                'keterangan' => trim($data->keterangan),
                'created_by' => $data->actor?->id,
            ]);

            // The single sanctioned path for changing renja_kegiatan.pagu.
            $renja->update(['pagu' => $paguSesudah]);
            $renja->refresh();

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'renja.revisi_pok',
                actor: $data->actor,
                entityType: 'renja_kegiatan',
                entityId: $renja->id,
                oldValues: [
                    'kode_kegiatan' => $renja->kode_kegiatan,
                    'pagu' => $paguSebelum,
                ],
                newValues: [
                    'kode_kegiatan' => $renja->kode_kegiatan,
                    'pagu' => $paguSesudah,
                    'nomor_revisi' => trim($data->nomorRevisi),
                    'keterangan' => trim($data->keterangan),
                ],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $renja;
        });
    }
}
