<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\ReportVerification
 */
class ReportVerificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'verification_code' => $this->verification_code,
            'tahun_anggaran' => $this->tahun_anggaran,
            'report_type' => $this->report_type instanceof \BackedEnum ? $this->report_type->value : (string) $this->report_type,
            'summary_snapshot' => $this->summary_snapshot,
            'payload_sha256' => $this->payload_sha256,
            'issued_at' => $this->issued_at?->toIso8601String(),
            'revoked_at' => $this->revoked_at?->toIso8601String(),
            'revoke_reason' => $this->revoke_reason,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
