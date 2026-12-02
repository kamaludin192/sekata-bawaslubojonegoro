<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Renja\ArchiveRenjaKegiatanAction;
use App\Actions\Renja\CreateRenjaKegiatanAction;
use App\Actions\Renja\UpdateRenjaKegiatanAction;
use App\Data\Renja\ArchiveRenjaKegiatanData;
use App\Data\Renja\CreateRenjaKegiatanData;
use App\Data\Renja\UpdateRenjaKegiatanData;
use App\Enums\KelompokAnggaran;
use App\Enums\RenjaStatus;
use App\Enums\TahapPencairan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreRenjaKegiatanRequest;
use App\Http\Requests\Api\V1\UpdateRenjaKegiatanRequest;
use App\Http\Resources\RenjaKegiatanResource;
use App\Models\RenjaKegiatan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class RenjaKegiatanController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', RenjaKegiatan::class);

        $query = RenjaKegiatan::query()
            ->with('programKerja:id,kode_program,nama_program')
            ->orderBy('kode_kegiatan');

        if ($request->filled('ta') && is_numeric($request->query('ta'))) {
            $query->forTahunAnggaran((int) $request->query('ta'));
        }

        if ($request->filled('program_id') && is_numeric($request->query('program_id'))) {
            $query->where('program_id', (int) $request->query('program_id'));
        }

        if ($request->filled('kelompok_anggaran')) {
            $kelompok = KelompokAnggaran::tryFrom((string) $request->query('kelompok_anggaran'));
            if ($kelompok !== null) {
                $query->kelompok($kelompok);
            }
        }

        if ($request->filled('status')) {
            $status = RenjaStatus::tryFrom((string) $request->query('status'));
            if ($status !== null) {
                $query->status($status);
            }
        }

        if ($request->filled('search')) {
            $query->search((string) $request->query('search'));
        }

        return RenjaKegiatanResource::collection($query->get());
    }

    public function store(
        StoreRenjaKegiatanRequest $request,
        CreateRenjaKegiatanAction $createRenja,
    ): JsonResponse {
        Gate::authorize('create', RenjaKegiatan::class);

        $programId = $request->input('program_id');
        $tanggal = $request->input('tanggal_kegiatan');

        $renja = $createRenja->execute(new CreateRenjaKegiatanData(
            actor: $request->user(),
            tahunAnggaran: $request->integer('tahun_anggaran'),
            programId: is_numeric($programId) ? (int) $programId : null,
            kodeKegiatan: (string) $request->string('kode_kegiatan'),
            namaKegiatan: (string) $request->string('nama_kegiatan'),
            kelompokAnggaran: KelompokAnggaran::from((string) $request->string('kelompok_anggaran')),
            tipeKegiatan: (string) $request->string('tipe_kegiatan'),
            tanggalKegiatan: is_string($tanggal) && trim($tanggal) !== '' ? trim($tanggal) : null,
            pagu: (string) $request->input('pagu'),
            serapan: (string) $request->input('serapan'),
            tahapPencairan: TahapPencairan::from((string) $request->string('tahap_pencairan')),
            statusKegiatan: RenjaStatus::from((string) $request->string('status_kegiatan')),
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        $renja->load('programKerja:id,kode_program,nama_program');

        return response()->json([
            'message' => 'Pos kegiatan RENJA berhasil ditambahkan.',
            'data' => new RenjaKegiatanResource($renja),
        ], 201);
    }

    public function update(
        UpdateRenjaKegiatanRequest $request,
        RenjaKegiatan $renja,
        UpdateRenjaKegiatanAction $updateRenja,
    ): JsonResponse {
        Gate::authorize('update', $renja);

        $programId = $request->input('program_id');
        $tanggal = $request->input('tanggal_kegiatan');

        $updated = $updateRenja->execute(new UpdateRenjaKegiatanData(
            actor: $request->user(),
            renja: $renja,
            programId: is_numeric($programId) ? (int) $programId : null,
            kodeKegiatan: (string) $request->string('kode_kegiatan'),
            namaKegiatan: (string) $request->string('nama_kegiatan'),
            kelompokAnggaran: KelompokAnggaran::from((string) $request->string('kelompok_anggaran')),
            tipeKegiatan: (string) $request->string('tipe_kegiatan'),
            tanggalKegiatan: is_string($tanggal) && trim($tanggal) !== '' ? trim($tanggal) : null,
            tahapPencairan: TahapPencairan::from((string) $request->string('tahap_pencairan')),
            statusKegiatan: RenjaStatus::from((string) $request->string('status_kegiatan')),
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        $updated->load('programKerja:id,kode_program,nama_program');

        return response()->json([
            'message' => 'Rincian pos RENJA berhasil diperbarui.',
            'data' => new RenjaKegiatanResource($updated),
        ]);
    }

    public function destroy(
        Request $request,
        RenjaKegiatan $renja,
        ArchiveRenjaKegiatanAction $archiveRenja,
    ): JsonResponse {
        Gate::authorize('delete', $renja);

        $archiveRenja->execute(new ArchiveRenjaKegiatanData(
            actor: $request->user(),
            renja: $renja,
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        return response()->json([
            'message' => 'Pos kegiatan RENJA berhasil diarsipkan.',
            'data' => ['id' => $renja->id],
        ]);
    }
}
