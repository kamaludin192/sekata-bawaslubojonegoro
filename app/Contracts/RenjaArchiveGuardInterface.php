<?php

namespace App\Contracts;

use App\Models\RenjaKegiatan;

interface RenjaArchiveGuardInterface
{
    public function canArchive(RenjaKegiatan $renja): bool;

    public function blockingReason(RenjaKegiatan $renja): ?string;
}
