<?php

namespace App\Actions\Pleno;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Pleno\ArchiveNotulenData;
use App\Enums\StatusLembar;
use App\Models\NotulenLembarPleno;
use Illuminate\Validation\ValidationException;

final readonly class ArchiveNotulenAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(ArchiveNotulenData $data): void
    {
        $this->transactions->run(function () use ($data): void {
            /** @var NotulenLembarPleno $notulen */
            $notulen = NotulenLembarPleno::query()->lockForUpdate()->findOrFail($data->notulen->id);

            if ($notulen->status_lembar === StatusLembar::MasukPleno) {
                throw ValidationException::withMessages([
                    'status_lembar' => ['Notulen yang sudah berstatus MASUK PLENO tidak dapat diarsipkan.'],
                ]);
            }

            $before = [
                'kode_butir' => $notulen->kode_butir,
                'nomor_lembar' => $notulen->nomor_lembar,
                'status_lembar' => $notulen->status_lembar->value,
            ];

            $notulen->delete();

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'notulen.archived',
                actor: $data->actor,
                entityType: 'notulen_lembar_pleno',
                entityId: $notulen->id,
                oldValues: $before,
                newValues: ['deleted_at' => $notulen->deleted_at?->toIso8601String()],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));
        });
    }
}
