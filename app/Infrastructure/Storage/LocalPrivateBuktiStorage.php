<?php

namespace App\Infrastructure\Storage;

use App\Contracts\PrivateBuktiStorageInterface;
use App\Data\Pleno\StoredBuktiData;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Persists pleno evidence files outside the webroot under
 * storage/app/private/bukti_pleno/{tahun_anggaran}/{uuid}.{ext}.
 *
 * Trust boundary: the client-supplied extension and MIME header are
 * never trusted. The real MIME type is sniffed with finfo and the
 * stored extension is derived from that sniffed type only.
 */
class LocalPrivateBuktiStorage implements PrivateBuktiStorageInterface
{
    public const MAX_BYTES = 10 * 1024 * 1024;

    /** @var array<string, string> Sniffed MIME type => stored extension. */
    private const ALLOWED_MIME_TO_EXTENSION = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    private readonly string $rootPath;

    public function __construct(?string $rootPath = null)
    {
        $this->rootPath = rtrim($rootPath ?? storage_path('app/private/bukti_pleno'), DIRECTORY_SEPARATOR);
    }

    public function rootPath(): string
    {
        return $this->rootPath;
    }

    public function store(UploadedFile $file, int $tahunAnggaran): StoredBuktiData
    {
        $size = $file->getSize();
        if ($size === false || $size > self::MAX_BYTES) {
            throw ValidationException::withMessages([
                'file' => ['Ukuran berkas bukti melebihi batas maksimal 10 MB.'],
            ]);
        }

        $originalName = $file->getClientOriginalName();

        // Reject double extensions such as bukti.php.jpg outright.
        if (substr_count($originalName, '.') > 1) {
            throw ValidationException::withMessages([
                'file' => ['Nama berkas bukti tidak boleh memiliki ekstensi ganda.'],
            ]);
        }

        $mimeType = $this->sniffMimeType($file);
        $extension = self::ALLOWED_MIME_TO_EXTENSION[$mimeType] ?? null;

        if ($extension === null) {
            throw ValidationException::withMessages([
                'file' => ['Berkas bukti harus berupa PDF, JPG, atau PNG yang valid.'],
            ]);
        }

        $directory = $this->rootPath.DIRECTORY_SEPARATOR.$tahunAnggaran;
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException('Direktori penyimpanan bukti privat tidak dapat dibuat.');
        }

        $storedName = Str::uuid().'.'.$extension;
        $file->move($directory, $storedName);

        return new StoredBuktiData(
            relativePath: 'bukti_pleno/'.$tahunAnggaran.'/'.$storedName,
            originalName: $originalName,
            mimeType: $mimeType,
            sizeBytes: (int) $size,
        );
    }

    public function streamResponse(string $relativePath, string $downloadName, string $mimeType): StreamedResponse
    {
        $absolutePath = $this->resolveAbsolutePath($relativePath);

        if ($absolutePath === null || ! is_file($absolutePath)) {
            throw new RuntimeException('Berkas bukti tidak ditemukan pada penyimpanan privat.');
        }

        $safeDownloadName = str_replace(['"', "\r", "\n"], '', $downloadName);

        $response = response()->streamDownload(
            function () use ($absolutePath): void {
                $handle = fopen($absolutePath, 'rb');
                if ($handle === false) {
                    return;
                }

                while (! feof($handle)) {
                    echo fread($handle, 8192);
                }

                fclose($handle);
            },
            $safeDownloadName,
            [
                'Content-Type' => $mimeType,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
        );

        $response->headers->set(
            'Content-Disposition',
            'inline; filename="'.$safeDownloadName.'"',
        );

        return $response;
    }

    public function delete(string $relativePath): void
    {
        $absolutePath = $this->resolveAbsolutePath($relativePath);

        if ($absolutePath !== null && is_file($absolutePath)) {
            unlink($absolutePath);
        }
    }

    private function sniffMimeType(UploadedFile $file): string
    {
        $path = $file->getPathname();
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $path !== '' ? $finfo->file($path) : false;

        return $mime === false ? '' : (string) $mime;
    }

    /**
     * Resolves a stored relative path (bukti_pleno/{ta}/{name}) to an
     * absolute path guaranteed to stay inside the private root.
     */
    private function resolveAbsolutePath(string $relativePath): ?string
    {
        $normalized = ltrim(str_replace('\\', '/', trim($relativePath)), '/');

        if (str_starts_with($normalized, 'bukti_pleno/')) {
            $normalized = substr($normalized, strlen('bukti_pleno/'));
        }

        if ($normalized === '' || str_contains($normalized, '..')) {
            return null;
        }

        $candidate = $this->rootPath.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $normalized);
        $realRoot = realpath($this->rootPath);
        $realCandidate = realpath($candidate);

        if ($realRoot === false || $realCandidate === false) {
            return $candidate;
        }

        return str_starts_with($realCandidate, $realRoot)
            ? $realCandidate
            : null;
    }
}
