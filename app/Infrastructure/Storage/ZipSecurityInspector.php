<?php

namespace App\Infrastructure\Storage;

use App\Data\Backup\InspectedBackupData;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use ZipArchive;

/**
 * [SRP] Validates a backup .ZIP inside an isolated staging directory before
 * the restore action touches the database or production files: Zip Slip,
 * symlink entries, zip-bombs (count / total size / compression ratio),
 * manifest completeness, per-file SHA-256 checksums, and real finfo MIME
 * types for every archived lampiran (PDF/JPG/PNG only).
 */
final class ZipSecurityInspector
{
    public const MAX_FILES = 2000;

    public const MAX_TOTAL_BYTES = 262144000; // 250 MB

    public const MAX_RATIO = 100;

    /** Ratio checks only apply above this size to avoid false positives on small text files. */
    private const RATIO_MIN_BYTES = 1048576;

    /** @var array<string, string> */
    private const ALLOWED_MIME_TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public function __construct(
        private readonly int $maxFiles = self::MAX_FILES,
        private readonly int $maxTotalBytes = self::MAX_TOTAL_BYTES,
        private readonly int $maxRatio = self::MAX_RATIO,
    ) {}

    public function inspect(string $zipPath, string $stagingDir): InspectedBackupData
    {
        File::ensureDirectoryExists($stagingDir);

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw $this->reject('Berkas unggahan bukan arsip .ZIP yang valid.');
        }

        try {
            if ($zip->numFiles === false || $zip->numFiles > $this->maxFiles) {
                throw $this->reject("Jumlah berkas dalam arsip melebihi batas maksimal {$this->maxFiles} berkas (dugaan zip-bomb).");
            }

            $totalSize = 0;
            $totalCompressed = 0;

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if ($name === false || $name === '') {
                    throw $this->reject('Arsip memuat nama berkas kosong atau tidak valid.');
                }

                $this->assertSafeEntryName($name);
                $this->assertNotSymlink($zip, $i, $name);

                $stat = $zip->statIndex($i);
                $size = (int) ($stat['size'] ?? 0);
                $compressed = (int) ($stat['comp_size'] ?? 0);
                $totalSize += $size;
                $totalCompressed += $compressed;

                if ($totalSize > $this->maxTotalBytes) {
                    throw $this->reject('Total ukuran hasil ekstraksi arsip melebihi batas maksimal (dugaan zip-bomb).');
                }

                if ($size > self::RATIO_MIN_BYTES && $compressed > 0 && intdiv($size, max(1, $compressed)) > $this->maxRatio) {
                    throw $this->reject('Rasio kompresi berkas dalam arsip melebihi batas maksimal (dugaan zip-bomb).');
                }
            }

            if ($totalCompressed > 0 && $totalSize > self::RATIO_MIN_BYTES && intdiv($totalSize, max(1, $totalCompressed)) > $this->maxRatio) {
                throw $this->reject('Rasio kompresi total arsip melebihi batas maksimal (dugaan zip-bomb).');
            }

            if ($zip->extractTo($stagingDir) !== true) {
                throw $this->reject('Ekstraksi arsip ke direktori staging gagal.');
            }
        } finally {
            $zip->close();
        }

        $this->assertNoExtractedSymlinks($stagingDir);

        $manifestPath = $stagingDir.DIRECTORY_SEPARATOR.'manifest.json';
        $dataPath = $stagingDir.DIRECTORY_SEPARATOR.'data.json';

        if (! is_file($manifestPath) || ! is_file($dataPath)) {
            throw $this->reject('Arsip tidak lengkap: manifest.json dan data.json wajib ada.');
        }

        $manifest = $this->decodeJsonFile($manifestPath, 'manifest.json');
        $data = $this->decodeJsonFile($dataPath, 'data.json');

        if (($manifest['format'] ?? null) !== 'sekata-backup' || (int) ($manifest['version'] ?? 0) !== 1) {
            throw $this->reject('Format manifest.json tidak dikenali sebagai cadangan SEKATA.');
        }

        $manifestFiles = $manifest['files'] ?? null;
        if (! is_array($manifestFiles) || $manifestFiles === []) {
            throw $this->reject('manifest.json tidak memuat daftar checksum berkas.');
        }

        foreach ($manifestFiles as $relativePath => $meta) {
            $this->assertSafeEntryName((string) $relativePath);

            $expectedHash = is_array($meta) ? (string) ($meta['sha256'] ?? '') : (string) $meta;
            $absolute = $stagingDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, (string) $relativePath);

            if ($expectedHash === '' || ! is_file($absolute)) {
                throw $this->reject("Berkas [{$relativePath}] pada manifest tidak ditemukan di dalam arsip.");
            }

            $actualHash = hash_file('sha256', $absolute);
            if ($actualHash === false || ! hash_equals($expectedHash, $actualHash)) {
                throw $this->reject("Checksum SHA-256 berkas [{$relativePath}] tidak cocok dengan manifest.");
            }

            if (is_array($meta) && isset($meta['size']) && (int) $meta['size'] !== filesize($absolute)) {
                throw $this->reject("Ukuran berkas [{$relativePath}] tidak cocok dengan manifest.");
            }
        }

        $filePaths = $this->collectPayloadFiles($stagingDir, $manifestFiles);

        return new InspectedBackupData(
            manifest: $manifest,
            data: $data,
            stagingDir: $stagingDir,
            filePaths: $filePaths,
        );
    }

    private function assertSafeEntryName(string $name): void
    {
        if (str_contains($name, "\0") || str_contains($name, '\\')) {
            throw $this->reject("Nama berkas [{$name}] mengandung traversal terlarang (Zip Slip).");
        }

        $trimmed = ltrim($name, '/');
        if ($trimmed !== $name || preg_match('~^[A-Za-z]:~', $name) === 1) {
            throw $this->reject("Nama berkas [{$name}] adalah path absolut (Zip Slip).");
        }

        $segments = explode('/', $name);
        if (in_array('..', $segments, true)) {
            throw $this->reject("Nama berkas [{$name}] mengandung traversal '..' (Zip Slip).");
        }

        $topLevel = $segments[0];
        if (! in_array($topLevel, ['manifest.json', 'data.json', 'files'], true)) {
            throw $this->reject("Entri arsip [{$name}] berada di luar struktur cadangan yang diizinkan.");
        }
    }

    private function assertNotSymlink(ZipArchive $zip, int $index, string $name): void
    {
        $opsys = null;
        $attributes = null;
        $zip->getExternalAttributesIndex($index, $opsys, $attributes);

        // Unix file-type bits live in the high 16 bits: 0120000 (octal) = symlink.
        if ($opsys === ZipArchive::OPSYS_UNIX && $attributes !== null) {
            $fileType = ($attributes >> 16) & 0170000;
            if ($fileType === 0120000) {
                throw $this->reject("Entri arsip [{$name}] adalah symlink dan ditolak.");
            }
        }
    }

    private function assertNoExtractedSymlinks(string $stagingDir): void
    {
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($stagingDir, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $item) {
            if ($item->isLink()) {
                throw $this->reject('Arsip memuat symlink yang telah terekstrak dan ditolak.');
            }
        }
    }

    /**
     * @param  array<string, mixed>  $manifestFiles
     * @return list<string>
     */
    private function collectPayloadFiles(string $stagingDir, array $manifestFiles): array
    {
        $filesRoot = $stagingDir.DIRECTORY_SEPARATOR.'files';
        $paths = [];

        if (! is_dir($filesRoot)) {
            return $paths;
        }

        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($filesRoot, \FilesystemIterator::SKIP_DOTS));
        $finfo = new \finfo(FILEINFO_MIME_TYPE);

        foreach ($iterator as $item) {
            if (! $item->isFile()) {
                continue;
            }

            $relative = str_replace('\\', '/', substr($item->getPathname(), strlen($stagingDir) + 1));

            if (! array_key_exists($relative, $manifestFiles)) {
                throw $this->reject("Berkas lampiran [{$relative}] tidak terdaftar pada manifest.json.");
            }

            $mime = $finfo->file($item->getPathname());
            if ($mime === false || ! isset(self::ALLOWED_MIME_TYPES[(string) $mime])) {
                throw $this->reject("Berkas lampiran [{$relative}] bukan PDF/JPG/PNG yang valid berdasarkan pemeriksaan finfo.");
            }

            $paths[] = $relative;
        }

        sort($paths);

        return $paths;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJsonFile(string $path, string $label): array
    {
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException("Tidak dapat membaca {$label} dari direktori staging.");
        }

        $decoded = json_decode($contents, true);
        if (! is_array($decoded)) {
            throw $this->reject("{$label} bukan JSON yang valid.");
        }

        return $decoded;
    }

    private function reject(string $message): ValidationException
    {
        return ValidationException::withMessages([
            'backup_zip' => [$message],
        ]);
    }
}
