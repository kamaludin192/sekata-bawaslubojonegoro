<?php

namespace App\Data\Pleno;

final readonly class StoredBuktiData
{
    public function __construct(
        public string $relativePath,
        public string $originalName,
        public string $mimeType,
        public int $sizeBytes,
    ) {}
}
