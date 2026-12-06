<?php

namespace App\Actions\Verification;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\ClockInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Verification\RevokeReportQrData;
use App\Models\ReportVerification;
use Illuminate\Validation\ValidationException;

final readonly class RevokeReportQrAction
{
    public function __construct(
        private ClockInterface $clock,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(RevokeReportQrData $data): ReportVerification
    {
        $verification = $data->verification;

        if ($verification->isRevoked()) {
            throw ValidationException::withMessages([
                'verification' => ['Token verifikasi ini sudah dicabut.'],
            ]);
        }

        $verification->update([
            'revoked_at' => $this->clock->now(),
            'revoked_by' => $data->actor->id,
            'revoke_reason' => $data->reason,
        ]);

        $this->recordAuditLog->execute(new AuditLogEntryData(
            action: 'report_verification.revoked',
            actor: $data->actor,
            entityType: 'report_verifications',
            entityId: $verification->id,
            oldValues: ['revoked_at' => null],
            newValues: [
                'verification_code' => $verification->verification_code,
                'revoked_by' => $data->actor->id,
                'revoke_reason' => $data->reason,
            ],
            ipAddress: $data->ipAddress,
            userAgent: $data->userAgent,
        ));

        return $verification->refresh();
    }
}
