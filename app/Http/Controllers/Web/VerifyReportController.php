<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ReportVerification;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VerifyReportController extends Controller
{
    /**
     * Public anti-tampering verification page. Only the ?code= query
     * parameter is read; every other parameter is ignored and the status /
     * summary are always loaded fresh from the database.
     */
    public function show(Request $request): Response
    {
        $code = trim((string) $request->query('code', ''));

        if ($code === '') {
            return Inertia::render('Public/VerifyReport', [
                'status' => 'tidak_ada_kode',
                'verification' => null,
            ]);
        }

        $verification = ReportVerification::query()
            ->where('verification_code', $code)
            ->first();

        if ($verification === null) {
            return Inertia::render('Public/VerifyReport', [
                'status' => 'tidak_ditemukan',
                'verification' => null,
            ]);
        }

        return Inertia::render('Public/VerifyReport', [
            'status' => $verification->isRevoked() ? 'DICABUT' : 'SAH',
            'verification' => [
                'verification_code' => $verification->verification_code,
                'tahun_anggaran' => $verification->tahun_anggaran,
                'report_type' => $verification->report_type instanceof \BackedEnum
                    ? $verification->report_type->value
                    : (string) $verification->report_type,
                'summary_snapshot' => $verification->summary_snapshot,
                'payload_sha256_short' => strlen($verification->payload_sha256) > 16
                    ? substr($verification->payload_sha256, 0, 8).'…'.substr($verification->payload_sha256, -8)
                    : $verification->payload_sha256,
                'issued_at' => $verification->issued_at?->toIso8601String(),
                'revoked_at' => $verification->revoked_at?->toIso8601String(),
                'revoke_reason' => $verification->revoke_reason,
            ],
        ]);
    }
}
