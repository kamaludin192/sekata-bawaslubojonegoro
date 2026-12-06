<?php

namespace App\Data\Backup;

readonly class InspectedBackupData
{
    /**
     * @param  array<string, mixed>  $manifest
     * @param  array<string, mixed>  $data
     * @param  list<string>  $filePaths  Archive-relative files/ paths present in the staging directory
     */
    public function __construct(
        public array $manifest,
        public array $data,
        public string $stagingDir,
        public array $filePaths,
    ) {}
}
