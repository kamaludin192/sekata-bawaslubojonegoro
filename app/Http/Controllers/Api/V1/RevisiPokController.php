<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Anggaran\ExecuteRevisiPokAction;
use App\Data\Anggaran\RevisiPokData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreRevisiPokRequest;
use App\Http\Resources\RenjaKegiatanResource;
use App\Http\Resources\RevisiPaguLogResource;
use App\Models\RenjaKegiatan;
use App\Models\RevisiPaguLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class RevisiPokController extends Controller
{
    public function index(Request $request, RenjaKegiatan $renja): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', RevisiPaguLog::class);

        $logs = RevisiPaguLog::query()
            ->forRenja($renja->id)
            ->with('creator:id,nama_lengkap')
            ->get();

        return RevisiPaguLogResource::collection($logs);
    }

    public function store(
        StoreRevisiPokRequest $request,
        RenjaKegiatan $renja,
        ExecuteRevisiPokAction $executeRevisiPok,
    ): JsonResponse {
        Gate::authorize('create', RevisiPaguLog::class);

        $updated = $executeRevisiPok->execute(new RevisiPokData(
            actor: $request->user(),
            renja: $renja,
            nomorRevisi: (string) $request->string('nomor_revisi'),
            paguSesudah: (string) $request->input('pagu_sesudah'),
            keterangan: (string) $request->string('keterangan'),
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        $updated->load('programKerja:id,kode_program,nama_program');

        $logs = RevisiPaguLog::query()
            ->forRenja($updated->id)
            ->with('creator:id,nama_lengkap')
            ->get();

        return response()->json([
            'message' => 'Revisi POK berhasil dicatat dan pagu RENJA telah diperbarui.',
            'data' => [
                'renja' => new RenjaKegiatanResource($updated),
                'revisi_pagu_logs' => RevisiPaguLogResource::collection($logs)->resolve($request),
            ],
        ], 201);
    }
}
