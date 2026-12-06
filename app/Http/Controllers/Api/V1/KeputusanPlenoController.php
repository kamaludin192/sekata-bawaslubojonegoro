<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Pleno\ArchiveKeputusanPlenoAction;
use App\Actions\Pleno\CreateKeputusanPlenoAction;
use App\Actions\Pleno\ReopenKeputusanPlenoAction;
use App\Actions\Pleno\ReportPlenoProgressAction;
use App\Actions\Pleno\UpdateKeputusanPlenoAction;
use App\Actions\Pleno\UploadBuktiPlenoAction;
use App\Actions\Verification\IssueReportQrAction;
use App\Contracts\PrivateBuktiStorageInterface;
use App\Data\Verification\IssueReportQrData;
use App\Enums\ReportType;
use App\Infrastructure\Documents\BeritaAcaraDocGenerator;
use App\Models\ReportVerification;
use Illuminate\Http\Response;
use App\Data\Pleno\ArchiveKeputusanPlenoData;
use App\Data\Pleno\CreateKeputusanPlenoData;
use App\Data\Pleno\ReopenKeputusanPlenoData;
use App\Data\Pleno\ReportPlenoProgressData;
use App\Data\Pleno\UpdateKeputusanPlenoData;
use App\Data\Pleno\UploadBuktiPlenoData;
use App\Enums\StatusPleno;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ReopenKeputusanPlenoRequest;
use App\Http\Requests\Api\V1\ReportPlenoProgressRequest;
use App\Http\Requests\Api\V1\StoreKeputusanPlenoRequest;
use App\Http\Requests\Api\V1\UpdateKeputusanPlenoRequest;
use App\Http\Requests\Api\V1\UploadBuktiPlenoRequest;
use App\Http\Resources\KeputusanPlenoResource;
use App\Models\KeputusanPleno;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KeputusanPlenoController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', KeputusanPleno::class);

        $query = KeputusanPleno::query()
            ->with('pelaksana:id,nama_lengkap,jabatan')
            ->orderBy('tenggat_waktu')
            ->orderBy('id');

        if ($request->filled('ta') && is_numeric($request->query('ta'))) {
            $query->forTahunAnggaran((int) $request->query('ta'));
        }

        if ($request->filled('status')) {
            $status = StatusPleno::tryFrom((string) $request->query('status'));
            if ($status !== null) {
                $query->status($status);
            }
        }

        if ($request->filled('nomor_sidang')) {
            $query->nomorSidang((string) $request->query('nomor_sidang'));
        }

        if ($request->filled('pelaksana_id') && is_numeric($request->query('pelaksana_id'))) {
            $query->where('pelaksana_id', (int) $request->query('pelaksana_id'));
        }

        if ($request->filled('search')) {
            $query->search((string) $request->query('search'));
        }

        return KeputusanPlenoResource::collection($query->get());
    }

    public function store(
        StoreKeputusanPlenoRequest $request,
        CreateKeputusanPlenoAction $createKeputusan,
    ): JsonResponse {
        Gate::authorize('create', KeputusanPleno::class);

        $keputusan = $createKeputusan->execute(new CreateKeputusanPlenoData(
            actor: $request->user(),
            tahunAnggaran: $request->integer('tahun_anggaran'),
            kodePleno: (string) $request->string('kode_pleno'),
            nomorSidang: (string) $request->string('nomor_sidang'),
            tanggalRapat: (string) $request->string('tanggal_rapat'),
            isiKeputusan: (string) $request->string('isi_keputusan'),
            pelaksanaId: $request->integer('pelaksana_id'),
            tenggatWaktu: (string) $request->string('tenggat_waktu'),
            notulenId: $request->filled('notulen_id') ? $request->integer('notulen_id') : null,
            asalUsulan: $request->filled('asal_usulan') ? (string) $request->string('asal_usulan') : null,
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        $keputusan->load('pelaksana:id,nama_lengkap,jabatan');

        return response()->json([
            'message' => 'Keputusan Pleno berhasil dibuat.',
            'data' => new KeputusanPlenoResource($keputusan),
        ], 201);
    }

    public function update(
        UpdateKeputusanPlenoRequest $request,
        KeputusanPleno $pleno,
        UpdateKeputusanPlenoAction $updateKeputusan,
    ): JsonResponse {
        Gate::authorize('update', $pleno);

        $updated = $updateKeputusan->execute(new UpdateKeputusanPlenoData(
            actor: $request->user(),
            keputusanPleno: $pleno,
            kodePleno: (string) $request->string('kode_pleno'),
            nomorSidang: (string) $request->string('nomor_sidang'),
            tanggalRapat: (string) $request->string('tanggal_rapat'),
            isiKeputusan: (string) $request->string('isi_keputusan'),
            pelaksanaId: $request->integer('pelaksana_id'),
            tenggatWaktu: (string) $request->string('tenggat_waktu'),
            asalUsulan: $request->filled('asal_usulan') ? (string) $request->string('asal_usulan') : null,
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        $updated->load('pelaksana:id,nama_lengkap,jabatan');

        return response()->json([
            'message' => 'Keputusan Pleno berhasil diperbarui.',
            'data' => new KeputusanPlenoResource($updated),
        ]);
    }

    public function destroy(
        Request $request,
        KeputusanPleno $pleno,
        ArchiveKeputusanPlenoAction $archiveKeputusan,
    ): JsonResponse {
        Gate::authorize('delete', $pleno);

        $archiveKeputusan->execute(new ArchiveKeputusanPlenoData(
            actor: $request->user(),
            keputusanPleno: $pleno,
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        return response()->json([
            'message' => 'Keputusan Pleno berhasil diarsipkan.',
            'data' => ['id' => $pleno->id],
        ]);
    }

    public function reopen(
        ReopenKeputusanPlenoRequest $request,
        KeputusanPleno $pleno,
        ReopenKeputusanPlenoAction $reopenKeputusan,
    ): JsonResponse {
        Gate::authorize('reopen', $pleno);

        $updated = $reopenKeputusan->execute(new ReopenKeputusanPlenoData(
            actor: $request->user(),
            keputusanPleno: $pleno,
            alasan: (string) $request->string('alasan'),
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        $updated->load('pelaksana:id,nama_lengkap,jabatan');

        return response()->json([
            'message' => 'Keputusan Pleno berhasil dibuka kembali dan berstatus PROSES.',
            'data' => new KeputusanPlenoResource($updated),
        ]);
    }

    public function tindakLanjut(
        ReportPlenoProgressRequest $request,
        KeputusanPleno $pleno,
        ReportPlenoProgressAction $reportProgress,
    ): JsonResponse {
        Gate::authorize('reportProgress', $pleno);

        $updated = $reportProgress->execute(new ReportPlenoProgressData(
            actor: $request->user(),
            keputusanPleno: $pleno,
            statusTindakLanjut: StatusPleno::from((string) $request->string('status_tindak_lanjut')),
            catatanPenyelesaian: $request->input('catatan_penyelesaian') !== null
                ? (string) $request->input('catatan_penyelesaian')
                : null,
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        $updated->load('pelaksana:id,nama_lengkap,jabatan');

        return response()->json([
            'message' => 'Laporan tindak lanjut berhasil dicatat.',
            'data' => new KeputusanPlenoResource($updated),
        ]);
    }

    public function uploadBukti(
        UploadBuktiPlenoRequest $request,
        KeputusanPleno $pleno,
        UploadBuktiPlenoAction $uploadBukti,
    ): JsonResponse {
        Gate::authorize('uploadBukti', $pleno);

        /** @var UploadedFile $file */
        $file = $request->file('file');

        $updated = $uploadBukti->execute(new UploadBuktiPlenoData(
            actor: $request->user(),
            keputusanPleno: $pleno,
            file: $file,
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        $updated->load('pelaksana:id,nama_lengkap,jabatan');

        return response()->json([
            'message' => 'Lampiran bukti berhasil diunggah.',
            'data' => new KeputusanPlenoResource($updated),
        ], 201);
    }

    public function downloadBukti(
        Request $request,
        KeputusanPleno $pleno,
        PrivateBuktiStorageInterface $buktiStorage,
    ): StreamedResponse {
        Gate::authorize('downloadBukti', $pleno);

        abort_if(
            $pleno->lampiran_bukti === null,
            404,
            'Keputusan Pleno ini belum memiliki lampiran bukti.',
        );

        $downloadName = $pleno->lampiran_original_name ?? basename((string) $pleno->lampiran_bukti);
        $mimeType = $pleno->lampiran_mime ?? 'application/octet-stream';

        $response = $buktiStorage->streamResponse(
            (string) $pleno->lampiran_bukti,
            (string) $downloadName,
            $mimeType,
        );

        if ($request->query('download') === '1') {
            $safeName = str_replace(['"', "\r", "\n"], '', (string) $downloadName);
            $response->headers->set(
                'Content-Disposition',
                'attachment; filename="'.$safeName.'"; filename*=UTF-8\'\''.rawurlencode($safeName),
            );
        }

        return $response;
    }

    public function exportDoc(
        Request $request,
        IssueReportQrAction $issueQr,
        BeritaAcaraDocGenerator $generator,
    ): Response {
        Gate::authorize('issue', ReportVerification::class);

        $tahun = $request->filled('ta') && is_numeric($request->query('ta'))
            ? (int) $request->query('ta')
            : (int) (now()->year);
        $nomorSidang = $request->filled('nomor_sidang') ? (string) $request->query('nomor_sidang') : null;

        $filter = $nomorSidang !== null ? ['nomor_sidang' => $nomorSidang] : [];
        $issued = $issueQr->execute(new IssueReportQrData(
            actor: $request->user(),
            tahunAnggaran: $tahun,
            reportType: ReportType::BeritaAcaraPleno,
            filter: $filter,
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        $content = $generator->generate(
            $tahun,
            $nomorSidang,
            $issued->qrPngBase64,
            $issued->verification->verification_code,
            $issued->verifyUrl,
        );

        $filename = 'Berita_Acara_Pleno_'.$tahun.($nomorSidang !== null ? '_'.preg_replace('/[^A-Za-z0-9]+/', '-', $nomorSidang) : '').'.doc';

        return response($content, 200, [
            'Content-Type' => 'application/msword',
            'Content-Disposition' => 'attachment; filename="'.str_replace('"', '', $filename).'"',
        ]);
    }
}
