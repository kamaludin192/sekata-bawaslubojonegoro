<?php

namespace App\Infrastructure\Anggaran;

use App\Contracts\RenjaArchiveGuardInterface;
use App\Models\RenjaKegiatan;

final class DefaultRenjaArchiveGuard implements RenjaArchiveGuardInterface
{
    public function canArchive(RenjaKegiatan $renja): bool
    {
        return $this->blockingReason($renja) === null;
    }

    public function blockingReason(RenjaKegiatan $renja): ?string
    {
        $serapan = MoneyDecimal::normalize((string) $renja->serapan);

        if (MoneyDecimal::compare($serapan, '0.00') > 0) {
            return "Pos RENJA [{$renja->kode_kegiatan}] tidak dapat diarsipkan karena sudah memiliki serapan anggaran (Rp {$serapan}).";
        }

        return null;
    }
}
