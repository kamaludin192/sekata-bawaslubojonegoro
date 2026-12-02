<?php

namespace App\Data\ProgramKerja;

use App\Enums\ProgramStatus;
use App\Models\User;

final readonly class CreateProgramKerjaData
{
    public function __construct(
        public ?User $actor,
        public int $tahunAnggaran,
        public string $kodeProgram,
        public string $namaProgram,
        public string $penanggungJawab,
        public string $targetOutput,
        public int $capaianPersen,
        public ProgramStatus $statusProgram,
        public ?string $keterangan = null,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
