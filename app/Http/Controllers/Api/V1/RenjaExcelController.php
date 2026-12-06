<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Renja\ExportRenjaExcelAction;
use App\Actions\Renja\ImportRenjaExcelAction;
use App\Data\Renja\ImportRenjaData;
use App\Enums\TahunAnggaranStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ImportRenjaExcelRequest;
use App\Models\RenjaKegiatan;
use App\Models\TahunAnggaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RenjaExcelController extends Controller
{
    public function import(
        ImportRenjaExcelRequest $request,
        ImportRenjaExcelAction $importRenja,
    ): JsonResponse {
        Gate::authorize('import', RenjaKegiatan::class);

        /** @var list<array<string, mixed>> $rows */
        $rows = $request->input('rows', []);

        $imported = $importRenja->execute(new ImportRenjaData(
            actor: $request->user(),
            tahunAnggaran: $request->integer('tahun_anggaran'),
            rows: $rows,
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        return response()->json([
            'message' => "Impor RENJA berhasil. {$imported} pos kegiatan ditambahkan tanpa menimpa data lama.",
            'data' => [
                'imported_count' => $imported,
            ],
        ], 201);
    }

    public function export(Request $request, ExportRenjaExcelAction $exportRenja): BinaryFileResponse
    {
        Gate::authorize('export', RenjaKegiatan::class);

        $tahun = $this->resolveTahun($request);
        $result = $exportRenja->execute($tahun);

        return response()
            ->download($result['path'], $result['filename'], [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ])
            ->deleteFileAfterSend();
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
