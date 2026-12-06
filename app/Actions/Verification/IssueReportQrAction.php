<?php

namespace App\Actions\Verification;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\ClockInterface;
use App\Contracts\QrRendererInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Verification\IssueReportQrData;
use App\Data\Verification\IssuedReportQrData;
use App\Infrastructure\Qr\Builders\ReportPayloadBuilderRegistry;
use App\Models\ReportVerification;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

final readonly class IssueReportQrAction
{
    public function __construct(
        private ReportPayloadBuilderRegistry $builders,
        private QrRendererInterface $qrRenderer,
        private ClockInterface $clock,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(IssueReportQrData $data): IssuedReportQrData
    {
        $summary = $this->builders->forType($data->reportType)->buildPublicSummary([
            'tahun_anggaran' => $data->tahunAnggaran,
            'report_type' => $data->reportType,
            'filter' => $data->filter,
        ]);

        $code = $this->generateUniqueCode();
        $issuedAt = $this->clock->now();

        $payloadHash = hash('sha256', (string) json_encode([
            'verification_code' => $code,
            'tahun_anggaran' => $data->tahunAnggaran,
            'report_type' => $data->reportType->value,
            'summary_snapshot' => $summary,
            'issued_at' => $issuedAt->toIso8601String(),
        ]));

        $verification = ReportVerification::create([
            'verification_code' => $code,
            'tahun_anggaran' => $data->tahunAnggaran,
            'report_type' => $data->reportType,
            'summary_snapshot' => $summary,
            'payload_sha256' => $payloadHash,
            'issued_by' => $data->actor->id,
            'issued_at' => $issuedAt,
        ]);

        $verifyUrl = URL::to('/verifikasi?code='.$code);
        $qrPngBase64 = $this->qrRenderer->renderPngBase64($verifyUrl);

        $this->recordAuditLog->execute(new AuditLogEntryData(
            action: 'report_verification.issued',
            actor: $data->actor,
            entityType: 'report_verifications',
            entityId: $verification->id,
            newValues: [
                'verification_code' => $code,
                'report_type' => $data->reportType->value,
                'tahun_anggaran' => $data->tahunAnggaran,
            ],
            ipAddress: $data->ipAddress,
            userAgent: $data->userAgent,
        ));

        return new IssuedReportQrData(
            verification: $verification,
            verifyUrl: $verifyUrl,
            qrPngBase64: $qrPngBase64,
        );
    }

    private function generateUniqueCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ234567';

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $suffix = '';
            for ($i = 0; $i < 16; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }

            $code = 'BWS-BJN-'.$suffix;

            if (! ReportVerification::query()->where('verification_code', $code)->exists()) {
                return $code;
            }
        }

        throw ValidationException::withMessages([
            'report_type' => ['Gagal membuat kode verifikasi unik. Silakan coba lagi.'],
        ]);
    }
}
