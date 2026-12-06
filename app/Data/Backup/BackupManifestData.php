<?php

namespace App\Data\Backup;

/** @phpstan-type FileEntry array{sha256: string, size: int} */
readonly class BackupManifestData
{
    /**
     * @param  array<string, array{sha256: string, size: int}>  $files  Archive-relative path => checksum entry
     * @param  array<string, int>  $tableCounts
     */
    public function __construct(
        public string $format,
        public int $version,
        public string $createdAt,
        public array $files,
        public array $tableCounts = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'format' => $this->format,
            'version' => $this->version,
            'created_at' => $this->createdAt,
            'files' => $this->files,
            'tables' => $this->tableCounts,
        ];
    }
}
