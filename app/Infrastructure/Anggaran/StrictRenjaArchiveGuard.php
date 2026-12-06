<?php

namespace App\Infrastructure\Anggaran;

use App\Models\RenjaKegiatan;

/**
 * [OCP] Extends the baseline archive guard without modifying it. Once any budget
 * movement is recorded, the RENJA position becomes an immutable audit trail and
 * therefore must never be soft-deleted.
 */
final class StrictRenjaArchiveGuard extends DefaultRenjaArchiveGuard
{
    public function blockingReason(RenjaKegiatan $renja): ?string
    {
        $baselineReason = parent::blockingReason($renja);

        if ($baselineReason !== null) {
            return $baselineReason;
        }

        if ($renja->revisiPaguLogs()->exists()) {
            return "Pos RENJA [{$renja->kode_kegiatan}] tidak dapat diarsipkan karena memiliki riwayat Revisi POK.";
        }

        if ($renja->realisasiLogs()->exists()) {
            return "Pos RENJA [{$renja->kode_kegiatan}] tidak dapat diarsipkan karena memiliki riwayat realisasi anggaran.";
        }

        return null;
    }
}
