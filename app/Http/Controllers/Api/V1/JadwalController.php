<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\RenjaKegiatanResource;
use App\Models\RenjaKegiatan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class JadwalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', RenjaKegiatan::class);

        $tahun = $request->filled('ta') && is_numeric($request->query('ta'))
            ? (int) $request->query('ta')
            : null;

        $scheduledQuery = RenjaKegiatan::query()
            ->with('programKerja:id,kode_program,nama_program')
            ->scheduled();

        $unscheduledQuery = RenjaKegiatan::query()
            ->with('programKerja:id,kode_program,nama_program')
            ->unscheduled();

        if ($tahun !== null) {
            $scheduledQuery->forTahunAnggaran($tahun);
            $unscheduledQuery->forTahunAnggaran($tahun);
        }

        $scheduled = $scheduledQuery->get();
        $unscheduled = $unscheduledQuery->get();

        return response()->json([
            'data' => [
                'scheduled' => RenjaKegiatanResource::collection($scheduled)->resolve($request),
                'unscheduled' => RenjaKegiatanResource::collection($unscheduled)->resolve($request),
            ],
            'meta' => [
                'tahun_anggaran' => $tahun,
                'scheduled_count' => $scheduled->count(),
                'unscheduled_count' => $unscheduled->count(),
            ],
        ]);
    }
}
