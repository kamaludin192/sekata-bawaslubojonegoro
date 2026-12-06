<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Anggaran\UpdateRpdTargetsAction;
use App\Data\Anggaran\RpdTargetValueData;
use App\Data\Anggaran\UpdateRpdTargetsData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateRpdTargetsRequest;
use App\Http\Resources\RpdTargetResource;
use App\Models\RpdTarget;
use App\Models\TahunAnggaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RpdTargetController extends Controller
{
    public function show(Request $request, int $tahun): JsonResponse
    {
        Gate::authorize('viewAny', RpdTarget::class);

        $tahunAnggaran = TahunAnggaran::query()->where('tahun', $tahun)->firstOrFail();

        $targets = RpdTarget::query()->forTahun($tahun)->get();

        return response()->json([
            'data' => RpdTargetResource::collection($targets)->resolve($request),
            'meta' => [
                'tahun_anggaran' => $tahunAnggaran->tahun,
                'label' => $tahunAnggaran->label,
                'status' => $tahunAnggaran->status instanceof \BackedEnum
                    ? (string) $tahunAnggaran->status->value
                    : (string) $tahunAnggaran->status,
            ],
        ]);
    }

    public function update(
        UpdateRpdTargetsRequest $request,
        int $tahun,
        UpdateRpdTargetsAction $updateTargets,
    ): JsonResponse {
        Gate::authorize('update', RpdTarget::class);

        TahunAnggaran::query()->where('tahun', $tahun)->firstOrFail();

        /** @var list<array{bulan: int, target_kumulatif_persen: string}> $payload */
        $payload = $request->input('targets', []);

        $targets = $updateTargets->execute(new UpdateRpdTargetsData(
            actor: $request->user(),
            tahunAnggaran: $tahun,
            targets: array_map(
                fn (array $target): RpdTargetValueData => new RpdTargetValueData(
                    bulan: (int) $target['bulan'],
                    targetKumulatifPersen: (string) $target['target_kumulatif_persen'],
                ),
                $payload,
            ),
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        return response()->json([
            'message' => "Target RPD Tahun Anggaran {$tahun} berhasil diperbarui.",
            'data' => RpdTargetResource::collection($targets)->resolve($request),
        ]);
    }
}
