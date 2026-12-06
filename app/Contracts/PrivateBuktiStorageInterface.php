<?php

namespace App\Contracts;

use App\Data\Pleno\StoredBuktiData;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

interface PrivateBuktiStorageInterface
{
    public function store(UploadedFile $file, int $tahunAnggaran): StoredBuktiData;

    public function streamResponse(string $relativePath, string $downloadName, string $mimeType): StreamedResponse;

    public function delete(string $relativePath): void;
}
