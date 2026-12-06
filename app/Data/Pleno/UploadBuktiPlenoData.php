<?php

namespace App\Data\Pleno;

use App\Models\KeputusanPleno;
use App\Models\User;
use Illuminate\Http\UploadedFile;

final readonly class UploadBuktiPlenoData
{
    public function __construct(
        public ?User $actor,
        public KeputusanPleno $keputusanPleno,
        public UploadedFile $file,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
    ) {}
}
