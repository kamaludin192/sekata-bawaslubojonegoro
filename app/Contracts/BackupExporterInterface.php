<?php

namespace App\Contracts;

use App\Models\User;

/**
 * [ISP] Export side of backup, kept separate from restore so Admin (export
 * only) never depends on the Master-only restore contract.
 */
interface BackupExporterInterface
{
    /**
     * Build the backup .ZIP archive and return its absolute temp path.
     */
    public function export(User $actor, string $ipAddress = '127.0.0.1', ?string $userAgent = null): string;
}
