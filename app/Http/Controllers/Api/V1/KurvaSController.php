<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Anggaran\CalculateKurvaSAction;
use App\Enums\TahunAnggaranStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\KurvaSPointResource;
use App\Models\RenjaKegiatan;
use App\Models\TahunAnggaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class KurvaSController extends Controller
{
    public function index(Request $request, CalculateKurvaSAction $calculateKurvaS): JsonResponse
    {
        Gate::authorize('viewAny', RenjaKegiatan::class);

        $tahun = $this->resolveTahun($request);

        $points = $calculateKurvaS->execute($tahun);

        return response()->json([
            'data' => array_map(
                fn ($point): array => (new KurvaSPointResource($point))->resolve($request),
                $points,
            ),
            'meta' => [
                'tahun_anggaran' => $tahun,
            ],
        ]);
    }

    private function resolveTahun(Request $request): int
    {
        if ($request->filled('ta') && is_numeric($request->query('ta'))) {
            return (int) $request->query('ta');
        }

        $active = TahunAnggaran::query()->withStatus(TahunAnggaranStatus::Aktif)->first();

        abort_if($active === null, 404, 'Tahun Anggaran aktif belum ditetapkan.');

        return (int) $active->tahun;
    }
}
