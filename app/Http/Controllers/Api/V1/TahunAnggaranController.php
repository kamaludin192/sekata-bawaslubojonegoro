<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\TahunAnggaran\CreateTahunAnggaranAction;
use App\Actions\TahunAnggaran\UpdateTahunAnggaranAction;
use App\Data\TahunAnggaran\CreateTahunAnggaranData;
use App\Data\TahunAnggaran\UpdateTahunAnggaranData;
use App\Enums\TahunAnggaranStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreTahunAnggaranRequest;
use App\Http\Requests\Api\V1\UpdateTahunAnggaranRequest;
use App\Http\Resources\TahunAnggaranResource;
use App\Models\TahunAnggaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class TahunAnggaranController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', TahunAnggaran::class);

        $items = TahunAnggaran::query()->ordered()->get();

        return TahunAnggaranResource::collection($items);
    }

    public function store(StoreTahunAnggaranRequest $request, CreateTahunAnggaranAction $createTa): JsonResponse
    {
        Gate::authorize('create', TahunAnggaran::class);

        $created = $createTa->execute(new CreateTahunAnggaranData(
            tahun: $request->integer('tahun'),
            label: (string) $request->string('label'),
            status: TahunAnggaranStatus::from((string) $request->string('status')),
            actor: $request->user(),
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        return response()->json([
            'message' => 'Tahun Anggaran berhasil dibuat beserta 12 target RPD awal.',
            'data' => new TahunAnggaranResource($created),
        ], 201);
    }

    public function update(
        UpdateTahunAnggaranRequest $request,
        TahunAnggaran $tahunAnggaran,
        UpdateTahunAnggaranAction $updateTa,
    ): JsonResponse {
        Gate::authorize('update', $tahunAnggaran);

        $updated = $updateTa->execute(new UpdateTahunAnggaranData(
            tahunAnggaran: $tahunAnggaran,
            label: (string) $request->string('label'),
            status: TahunAnggaranStatus::from((string) $request->string('status')),
            actor: $request->user(),
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        return response()->json([
            'message' => 'Tahun Anggaran berhasil diperbarui.',
            'data' => new TahunAnggaranResource($updated),
        ]);
    }
}
