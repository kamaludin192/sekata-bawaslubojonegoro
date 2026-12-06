<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Verification\IssueReportQrAction;
use App\Actions\Verification\RevokeReportQrAction;
use App\Data\Verification\IssueReportQrData;
use App\Data\Verification\RevokeReportQrData;
use App\Enums\ReportType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IssueReportVerificationRequest;
use App\Http\Requests\Api\V1\RevokeReportVerificationRequest;
use App\Http\Resources\ReportVerificationResource;
use App\Models\ReportVerification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ReportVerificationController extends Controller
{
    public function index(\Illuminate\Http\Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', ReportVerification::class);

        $query = ReportVerification::query()->orderByDesc('issued_at')->orderByDesc('id');

        if ($request->filled('ta') && is_numeric($request->query('ta'))) {
            $query->where('tahun_anggaran', (int) $request->query('ta'));
        }

        if ($request->filled('report_type')) {
            $type = ReportType::tryFrom((string) $request->query('report_type'));
            if ($type !== null) {
                $query->where('report_type', $type->value);
            }
        }

        return ReportVerificationResource::collection($query->get());
    }

    public function store(
        IssueReportVerificationRequest $request,
        IssueReportQrAction $issueQr,
    ): JsonResponse {
        Gate::authorize('issue', ReportVerification::class);

        $filter = $request->input('filter');
        $issued = $issueQr->execute(new IssueReportQrData(
            actor: $request->user(),
            tahunAnggaran: $request->integer('tahun_anggaran'),
            reportType: ReportType::from((string) $request->string('report_type')),
            filter: is_array($filter) ? $filter : [],
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        $verification = $issued->verification;

        return response()->json([
            'message' => 'Token verifikasi QR berhasil diterbitkan.',
            'data' => array_merge(
                (new ReportVerificationResource($verification))->toArray($request),
                [
                    'verify_url' => $issued->verifyUrl,
                    'qr_png_data_uri' => $issued->qrPngDataUri(),
                    'payload_sha256_short' => $issued->payloadSha256Short(),
                ],
            ),
        ], 201);
    }

    public function revoke(
        RevokeReportVerificationRequest $request,
        ReportVerification $verification,
        RevokeReportQrAction $revokeQr,
    ): JsonResponse {
        Gate::authorize('revoke', $verification);

        $revoked = $revokeQr->execute(new RevokeReportQrData(
            actor: $request->user(),
            verification: $verification,
            reason: (string) $request->string('revoke_reason'),
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        return response()->json([
            'message' => 'Token verifikasi QR berhasil dicabut.',
            'data' => new ReportVerificationResource($revoked),
        ]);
    }
}
