<?php

namespace App\Data\Renja;

use App\Models\User;

final readonly class ImportRenjaData
{
    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public function __construct(
        public ?User $actor,
        public int $tahunAnggaran,
        public array $rows,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
