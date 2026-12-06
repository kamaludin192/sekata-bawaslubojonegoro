<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Pleno\ArchiveNotulenAction;
use App\Actions\Pleno\CreateNotulenAction;
use App\Actions\Pleno\RatifyLembarPlenoAction;
use App\Actions\Pleno\UpdateNotulenAction;
use App\Actions\Verification\IssueReportQrAction;
use App\Data\Verification\IssueReportQrData;
use App\Enums\ReportType;
use App\Infrastructure\Documents\LembarPlenoDocGenerator;
use App\Models\ReportVerification;
use Illuminate\Http\Response;
use App\Data\Pleno\ArchiveNotulenData;
use App\Data\Pleno\CreateNotulenData;
use App\Data\Pleno\RatifyLembarPlenoData;
use App\Data\Pleno\UpdateNotulenData;
use App\Enums\StatusLembar;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RatifyNotulenRequest;
use App\Http\Requests\Api\V1\StoreNotulenRequest;
use App\Http\Requests\Api\V1\UpdateNotulenRequest;
use App\Http\Resources\KeputusanPlenoResource;
use App\Http\Resources\NotulenLembarPlenoResource;
use App\Models\NotulenLembarPleno;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class NotulenController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', NotulenLembarPleno::class);

        $query = NotulenLembarPleno::query()
            ->withCount('keputusanPleno')
            ->orderByDesc('tanggal_catat')
            ->orderByDesc('id');

        if ($request->filled('ta') && is_numeric($request->query('ta'))) {
            $query->forTahunAnggaran((int) $request->query('ta'));
        }

        if ($request->filled('status')) {
            $status = StatusLembar::tryFrom((string) $request->query('status'));
            if ($status !== null) {
                $query->status($status);
            }
        }

        if ($request->filled('nomor_lembar')) {
            $query->nomorLembar((string) $request->query('nomor_lembar'));
        }

        if ($request->filled('search')) {
            $query->search((string) $request->query('search'));
        }

        return NotulenLembarPlenoResource::collection($query->get());
    }

    public function store(
        StoreNotulenRequest $request,
        CreateNotulenAction $createNotulen,
    ): JsonResponse {
        Gate::authorize('create', NotulenLembarPleno::class);

        $notulen = $createNotulen->execute(new CreateNotulenData(
            actor: $request->user(),
            tahunAnggaran: $request->integer('tahun_anggaran'),
            kodeButir: (string) $request->string('kode_butir'),
            nomorLembar: (string) $request->string('nomor_lembar'),
            tanggalCatat: (string) $request->string('tanggal_catat'),
            pengusulNama: (string) $request->string('pengusul_nama'),
            jabatanPengusul: (string) $request->string('jabatan_pengusul'),
            pokokBahasan: (string) $request->string('pokok_bahasan'),
            catatanNotulen: (string) $request->string('catatan_notulen'),
            statusLembar: $request->filled('status_lembar')
                ? StatusLembar::from((string) $request->string('status_lembar'))
                : null,
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        $notulen->loadCount('keputusanPleno');

        return response()->json([
            'message' => 'Notulen berhasil dicatat.',
            'data' => new NotulenLembarPlenoResource($notulen),
        ], 201);
    }

    public function update(
        UpdateNotulenRequest $request,
        NotulenLembarPleno $notulen,
        UpdateNotulenAction $updateNotulen,
    ): JsonResponse {
        Gate::authorize('update', $notulen);

        $updated = $updateNotulen->execute(new UpdateNotulenData(
            actor: $request->user(),
            notulen: $notulen,
            kodeButir: (string) $request->string('kode_butir'),
            nomorLembar: (string) $request->string('nomor_lembar'),
            tanggalCatat: (string) $request->string('tanggal_catat'),
            pengusulNama: (string) $request->string('pengusul_nama'),
            jabatanPengusul: (string) $request->string('jabatan_pengusul'),
            pokokBahasan: (string) $request->string('pokok_bahasan'),
            catatanNotulen: (string) $request->string('catatan_notulen'),
            statusLembar: $request->filled('status_lembar')
                ? StatusLembar::from((string) $request->string('status_lembar'))
                : null,
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        $updated->loadCount('keputusanPleno');

        return response()->json([
            'message' => 'Notulen berhasil diperbarui.',
            'data' => new NotulenLembarPlenoResource($updated),
        ]);
    }

    public function destroy(
        Request $request,
        NotulenLembarPleno $notulen,
        ArchiveNotulenAction $archiveNotulen,
    ): JsonResponse {
        Gate::authorize('delete', $notulen);

        $archiveNotulen->execute(new ArchiveNotulenData(
            actor: $request->user(),
            notulen: $notulen,
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        return response()->json([
            'message' => 'Notulen berhasil diarsipkan.',
            'data' => ['id' => $notulen->id],
        ]);
    }

    public function promote(
        RatifyNotulenRequest $request,
        NotulenLembarPleno $notulen,
        RatifyLembarPlenoAction $ratify,
    ): JsonResponse {
        Gate::authorize('ratify', $notulen);

        $keputusan = $ratify->execute(new RatifyLembarPlenoData(
            actor: $request->user(),
            notulen: $notulen,
            kodePleno: (string) $request->string('kode_pleno'),
            nomorSidang: (string) $request->string('nomor_sidang'),
            tanggalRapat: (string) $request->string('tanggal_rapat'),
            isiKeputusan: (string) $request->string('isi_keputusan'),
            pelaksanaId: $request->integer('pelaksana_id'),
            tenggatWaktu: (string) $request->string('tenggat_waktu'),
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        $keputusan->load('pelaksana:id,nama_lengkap,jabatan');
        $notulen->refresh()->loadCount('keputusanPleno');

        return response()->json([
            'message' => 'Notulen berhasil disahkan menjadi Keputusan Pleno.',
            'data' => [
                'keputusan_pleno' => new KeputusanPlenoResource($keputusan),
                'notulen' => new NotulenLembarPlenoResource($notulen),
            ],
        ], 201);
    }

    public function exportDoc(
        Request $request,
        IssueReportQrAction $issueQr,
        LembarPlenoDocGenerator $generator,
    ): Response {
        Gate::authorize('issue', ReportVerification::class);

        $tahun = $request->filled('ta') && is_numeric($request->query('ta'))
            ? (int) $request->query('ta')
            : (int) (now()->year);
        $nomorLembar = $request->filled('nomor_lembar') ? (string) $request->query('nomor_lembar') : null;

        $filter = $nomorLembar !== null ? ['nomor_lembar' => $nomorLembar] : [];
        $issued = $issueQr->execute(new IssueReportQrData(
            actor: $request->user(),
            tahunAnggaran: $tahun,
            reportType: ReportType::LembarPleno,
            filter: $filter,
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        $content = $generator->generate(
            $tahun,
            $nomorLembar,
            $issued->qrPngBase64,
            $issued->verification->verification_code,
            $issued->verifyUrl,
        );

        $filename = 'Lembar_Pleno_'.$tahun.($nomorLembar !== null ? '_'.preg_replace('/[^A-Za-z0-9]+/', '-', $nomorLembar) : '').'.doc';

        return response($content, 200, [
            'Content-Type' => 'application/msword',
            'Content-Disposition' => 'attachment; filename="'.str_replace('"', '', $filename).'"',
        ]);
    }
}
