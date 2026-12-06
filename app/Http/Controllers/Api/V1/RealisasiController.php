<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Anggaran\CalculateKurvaSAction;
use App\Actions\Anggaran\RecordRealisasiAction;
use App\Data\Anggaran\RecordRealisasiData;
use App\Enums\TahapPencairan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreRealisasiRequest;
use App\Http\Resources\KurvaSPointResource;
use App\Http\Resources\RealisasiLogResource;
use App\Http\Resources\RenjaKegiatanResource;
use App\Models\RealisasiLog;
use App\Models\RenjaKegiatan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class RealisasiController extends Controller
{
    public function index(Request $request, RenjaKegiatan $renja): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', RealisasiLog::class);

        $logs = RealisasiLog::query()
            ->forRenja($renja->id)
            ->with('creator:id,nama_lengkap')
            ->get();

        return RealisasiLogResource::collection($logs);
    }

    public function store(
        StoreRealisasiRequest $request,
        RenjaKegiatan $renja,
        RecordRealisasiAction $recordRealisasi,
        CalculateKurvaSAction $calculateKurvaS,
    ): JsonResponse {
        Gate::authorize('create', RealisasiLog::class);

        $updated = $recordRealisasi->execute(new RecordRealisasiData(
            actor: $request->user(),
            renja: $renja,
            serapanSesudah: (string) $request->input('serapan_sesudah'),
            tanggalRealisasi: (string) $request->input('tanggal_realisasi'),
            tahapPencairan: TahapPencairan::from((string) $request->string('tahap_pencairan')),
            catatan: $request->filled('catatan') ? (string) $request->string('catatan') : null,
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        $updated->load('programKerja:id,kode_program,nama_program');

        $kurvaS = array_map(
            fn ($point): array => (new KurvaSPointResource($point))->resolve($request),
            $calculateKurvaS->execute($updated->tahun_anggaran),
        );

        $latestLog = RealisasiLog::query()
            ->forRenja($updated->id)
            ->with('creator:id,nama_lengkap')
            ->first();

        return response()->json([
            'message' => 'Realisasi serapan berhasil dicatat dan Kurva-S telah disinkronkan.',
            'data' => [
                'renja' => new RenjaKegiatanResource($updated),
                'realisasi_log' => $latestLog !== null
                    ? (new RealisasiLogResource($latestLog))->resolve($request)
                    : null,
                'kurva_s' => $kurvaS,
            ],
        ], 201);
    }
}
