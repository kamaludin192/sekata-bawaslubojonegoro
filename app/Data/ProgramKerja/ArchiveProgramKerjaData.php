<?php

namespace App\Data\ProgramKerja;

use App\Models\ProgramKerja;
use App\Models\User;

final readonly class ArchiveProgramKerjaData
{
    public function __construct(
        public ?User $actor,
        public ProgramKerja $programKerja,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
