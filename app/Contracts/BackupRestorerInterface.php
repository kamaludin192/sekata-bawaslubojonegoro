<?php

namespace App\Contracts;

use App\Data\Backup\BackupRestoreResultData;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/**
 * [ISP] Restore side of backup, kept separate from export. The Master-only
 * re-authentication credentials travel with the call so the action can
 * verify Password + TOTP before touching any production data.
 */
interface BackupRestorerInterface
{
    public function restore(
        UploadedFile $zipFile,
        User $master,
        ?string $password = null,
        ?string $totpCode = null,
        string $ipAddress = '127.0.0.1',
        ?string $userAgent = null,
    ): BackupRestoreResultData;
}
