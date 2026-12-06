<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Backup\ExportBackupZipAction;
use App\Actions\Backup\RestoreBackupZipAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RestoreBackupRequest;
use App\Policies\BackupPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function metadata(Request $request): JsonResponse
    {
        abort_unless(app(BackupPolicy::class)->metadata($request->user()), 403);

        $uploadMax = (string) ini_get('upload_max_filesize');
        $postMax = (string) ini_get('post_max_size');
        $uploadBytes = $this->iniToBytes($uploadMax);
        $postBytes = $this->iniToBytes($postMax);
        $effectiveBytes = $uploadBytes > 0 && $postBytes > 0
            ? min($uploadBytes, $postBytes)
            : max($uploadBytes, $postBytes);

        return response()->json([
            'data' => [
                'upload_max_filesize' => $uploadMax,
                'post_max_size' => $postMax,
                'upload_max_bytes' => $uploadBytes,
                'post_max_bytes' => $postBytes,
                'effective_max_bytes' => $effectiveBytes,
                'effective_max_label' => $this->formatBytes($effectiveBytes),
                'max_execution_time' => (int) ini_get('max_execution_time'),
            ],
        ]);
    }

    public function download(
        Request $request,
        ExportBackupZipAction $exportBackup,
    ): BinaryFileResponse {
        abort_unless(app(BackupPolicy::class)->export($request->user()), 403);

        $zipPath = $exportBackup->export(
            $request->user(),
            (string) ($request->ip() ?? '127.0.0.1'),
            $request->userAgent(),
        );

        return response()->download($zipPath, basename($zipPath))->deleteFileAfterSend(true);
    }

    public function restore(
        RestoreBackupRequest $request,
        RestoreBackupZipAction $restoreBackup,
    ): JsonResponse {
        abort_unless(app(BackupPolicy::class)->restore($request->user()), 403);

        /** @var UploadedFile $zipFile */
        $zipFile = $request->file('backup_zip');

        $result = $restoreBackup->restore(
            $zipFile,
            $request->user(),
            (string) $request->input('current_password'),
            (string) $request->input('totp_code'),
            (string) ($request->ip() ?? '127.0.0.1'),
            $request->userAgent(),
        );

        return response()->json([
            'message' => 'Restore cadangan berhasil dipulihkan secara atomik.',
            'data' => $result->toArray(),
        ]);
    }

    private function iniToBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return 0;
        }

        $number = (int) $value;
        $unit = strtolower(substr($value, -1));

        return match ($unit) {
            'g' => $number * 1073741824,
            'm' => $number * 1048576,
            'k' => $number * 1024,
            default => $number,
        };
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return 'Tidak terbatas';
        }

        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1).' MB';
        }

        return round($bytes / 1024, 1).' KB';
    }
}
