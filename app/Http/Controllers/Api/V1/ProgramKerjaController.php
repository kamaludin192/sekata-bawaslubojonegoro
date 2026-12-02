<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ProgramKerja\ArchiveProgramKerjaAction;
use App\Actions\ProgramKerja\CreateProgramKerjaAction;
use App\Actions\ProgramKerja\UpdateProgramKerjaAction;
use App\Data\ProgramKerja\ArchiveProgramKerjaData;
use App\Data\ProgramKerja\CreateProgramKerjaData;
use App\Data\ProgramKerja\UpdateProgramKerjaData;
use App\Enums\ProgramStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreProgramKerjaRequest;
use App\Http\Requests\Api\V1\UpdateProgramKerjaRequest;
use App\Http\Resources\ProgramKerjaResource;
use App\Models\ProgramKerja;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ProgramKerjaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', ProgramKerja::class);

        $query = ProgramKerja::query()
            ->withCount('renjaKegiatan')
            ->orderBy('kode_program');

        if ($request->filled('ta') && is_numeric($request->query('ta'))) {
            $query->forTahunAnggaran((int) $request->query('ta'));
        }

        if ($request->filled('status')) {
            $status = ProgramStatus::tryFrom((string) $request->query('status'));
            if ($status !== null) {
                $query->status($status);
            }
        }

        if ($request->filled('search')) {
            $query->search((string) $request->query('search'));
        }

        return ProgramKerjaResource::collection($query->get());
    }

    public function store(
        StoreProgramKerjaRequest $request,
        CreateProgramKerjaAction $createProgram,
    ): JsonResponse {
        Gate::authorize('create', ProgramKerja::class);

        $program = $createProgram->execute(new CreateProgramKerjaData(
            actor: $request->user(),
            tahunAnggaran: $request->integer('tahun_anggaran'),
            kodeProgram: (string) $request->string('kode_program'),
            namaProgram: (string) $request->string('nama_program'),
            penanggungJawab: (string) $request->string('penanggung_jawab'),
            targetOutput: (string) $request->string('target_output'),
            capaianPersen: $request->integer('capaian_persen'),
            statusProgram: ProgramStatus::from((string) $request->string('status_program')),
            keterangan: $request->input('keterangan') !== null ? (string) $request->input('keterangan') : null,
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        $program->loadCount('renjaKegiatan');

        return response()->json([
            'message' => 'Program Kerja berhasil ditambahkan.',
            'data' => new ProgramKerjaResource($program),
        ], 201);
    }

    public function update(
        UpdateProgramKerjaRequest $request,
        ProgramKerja $programKerja,
        UpdateProgramKerjaAction $updateProgram,
    ): JsonResponse {
        Gate::authorize('update', $programKerja);

        $updated = $updateProgram->execute(new UpdateProgramKerjaData(
            actor: $request->user(),
            programKerja: $programKerja,
            kodeProgram: (string) $request->string('kode_program'),
            namaProgram: (string) $request->string('nama_program'),
            penanggungJawab: (string) $request->string('penanggung_jawab'),
            targetOutput: (string) $request->string('target_output'),
            capaianPersen: $request->integer('capaian_persen'),
            statusProgram: ProgramStatus::from((string) $request->string('status_program')),
            keterangan: $request->input('keterangan') !== null ? (string) $request->input('keterangan') : null,
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        $updated->loadCount('renjaKegiatan');

        return response()->json([
            'message' => 'Program Kerja berhasil diperbarui.',
            'data' => new ProgramKerjaResource($updated),
        ]);
    }

    public function destroy(
        Request $request,
        ProgramKerja $programKerja,
        ArchiveProgramKerjaAction $archiveProgram,
    ): JsonResponse {
        Gate::authorize('delete', $programKerja);

        $archiveProgram->execute(new ArchiveProgramKerjaData(
            actor: $request->user(),
            programKerja: $programKerja,
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        return response()->json([
            'message' => 'Program Kerja berhasil diarsipkan.',
            'data' => ['id' => $programKerja->id],
        ]);
    }
}
