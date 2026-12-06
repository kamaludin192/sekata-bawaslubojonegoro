<?php

namespace App\Data\Backup;

use App\Models\User;
use Illuminate\Http\UploadedFile;

readonly class RestoreBackupZipData
{
    public function __construct(
        public UploadedFile $zipFile,
        public User $master,
        public ?string $password,
        public ?string $totpCode,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
