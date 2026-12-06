<?php

namespace App\Data\Verification;

use App\Models\ReportVerification;

readonly class IssuedReportQrData
{
    public function __construct(
        public ReportVerification $verification,
        public string $verifyUrl,
        public string $qrPngBase64,
    ) {}

    public function qrPngDataUri(): string
    {
        return 'data:image/png;base64,'.$this->qrPngBase64;
    }

    public function payloadSha256Short(): string
    {
        $hash = $this->verification->payload_sha256;

        return strlen($hash) > 16 ? substr($hash, 0, 8).'…'.substr($hash, -8) : $hash;
    }
}
