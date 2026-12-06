<?php

namespace App\Actions\Anggaran;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Anggaran\UpdateRpdTargetsData;
use App\Data\Audit\AuditLogEntryData;
use App\Infrastructure\Anggaran\MoneyDecimal;
use App\Models\RpdTarget;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

final readonly class UpdateRpdTargetsAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    /**
     * @return Collection<int, RpdTarget>
     */
    public function execute(UpdateRpdTargetsData $data): Collection
    {
        $normalized = $this->validateAndNormalize($data);

        return $this->transactions->run(function () use ($data, $normalized): Collection {
            $before = RpdTarget::query()
                ->forTahun($data->tahunAnggaran)
                ->get()
                ->keyBy('bulan');

            foreach ($normalized as $bulan => $persen) {
                RpdTarget::query()->updateOrCreate(
                    [
                        'tahun_anggaran' => $data->tahunAnggaran,
                        'bulan' => $bulan,
                    ],
                    [
                        'target_kumulatif_persen' => $persen,
                        'updated_by' => $data->actor?->id,
                    ],
                );
            }

            $targets = RpdTarget::query()
                ->forTahun($data->tahunAnggaran)
                ->get();

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'rpd.updated',
                actor: $data->actor,
                entityType: 'rpd_targets',
                entityId: $data->tahunAnggaran,
                oldValues: [
                    'tahun_anggaran' => $data->tahunAnggaran,
                    'targets' => $this->present($before),
                ],
                newValues: [
                    'tahun_anggaran' => $data->tahunAnggaran,
                    'targets' => $this->present($targets->keyBy('bulan')),
                ],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $targets;
        });
    }

    /**
     * @return array<int, string>
     */
    private function validateAndNormalize(UpdateRpdTargetsData $data): array
    {
        if (count($data->targets) !== 12) {
            throw ValidationException::withMessages([
                'targets' => ['Target RPD wajib berisi tepat 12 bulan (Januari s.d. Desember).'],
            ]);
        }

        $normalized = [];

        foreach ($data->targets as $target) {
            if ($target->bulan < 1 || $target->bulan > 12) {
                throw ValidationException::withMessages([
                    'targets' => ['Nomor bulan target RPD harus berada pada rentang 1 s.d. 12.'],
                ]);
            }

            if (array_key_exists($target->bulan, $normalized)) {
                throw ValidationException::withMessages([
                    'targets' => ["Bulan {$target->bulan} duplikat pada target RPD."],
                ]);
            }

            $persen = MoneyDecimal::normalize($target->targetKumulatifPersen);

            if (MoneyDecimal::compare($persen, '0.00') < 0 || MoneyDecimal::compare($persen, '100.00') > 0) {
                throw ValidationException::withMessages([
                    "targets.{$target->bulan}" => [
                        "Target kumulatif bulan {$target->bulan} harus berada antara 0% hingga 100%.",
                    ],
                ]);
            }

            $normalized[$target->bulan] = $persen;
        }

        if (count($normalized) !== 12) {
            throw ValidationException::withMessages([
                'targets' => ['Target RPD wajib berisi tepat 12 bulan (Januari s.d. Desember).'],
            ]);
        }

        ksort($normalized);

        $previous = null;
        foreach ($normalized as $bulan => $persen) {
            if ($previous !== null && MoneyDecimal::compare($persen, $previous) < 0) {
                throw ValidationException::withMessages([
                    "targets.{$bulan}" => [
                        "Target kumulatif bulan {$bulan} ({$persen}%) tidak boleh lebih kecil dari bulan sebelumnya ({$previous}%).",
                    ],
                ]);
            }
            $previous = $persen;
        }

        return $normalized;
    }

    /**
     * @param  Collection<int|string, RpdTarget>  $targets
     * @return list<array{bulan: int, target_kumulatif_persen: string}>
     */
    private function present(Collection $targets): array
    {
        return $targets
            ->sortBy('bulan')
            ->values()
            ->map(fn (RpdTarget $target): array => [
                'bulan' => $target->bulan,
                'target_kumulatif_persen' => MoneyDecimal::normalize((string) $target->target_kumulatif_persen),
            ])
            ->all();
    }
}
