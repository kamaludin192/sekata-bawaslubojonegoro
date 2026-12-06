<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Anggaran\BuildExecutiveSummaryAction;
use App\Enums\TahunAnggaranStatus;
use App\Http\Controllers\Controller;
use App\Models\RenjaKegiatan;
use App\Models\TahunAnggaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ExecutiveSummaryController extends Controller
{
    public function index(Request $request, BuildExecutiveSummaryAction $buildSummary): JsonResponse
    {
        Gate::authorize('viewAny', RenjaKegiatan::class);

        $tahun = $this->resolveTahun($request);

        return response()->json([
            'data' => $buildSummary->execute($tahun),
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
