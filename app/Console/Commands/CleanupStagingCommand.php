<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Scheduled housekeeping for SEKATA staging artefacts: abandoned restore
 * staging directories, un-downloaded backup archives, and stale bukti swap
 * folders. Registered hourly in routes/console.php (Cron cPanel runs
 * `schedule:run` every minute on shared hosting).
 */
class CleanupStagingCommand extends Command
{
    protected $signature = 'sekata:cleanup-staging';

    protected $description = 'Bersihkan direktori staging restore, arsip backup sementara, dan folder swap bukti yang kedaluwarsa';

    public function handle(): int
    {
        $removed = 0;
        $now = time();

        $stagingRoot = storage_path('app/private/backup-staging');
        if (is_dir($stagingRoot)) {
            foreach (File::directories($stagingRoot) as $directory) {
                if ($this->isStale($directory, $now, 3600)) {
                    File::deleteDirectory($directory);
                    $removed++;
                }
            }
        }

        $backupsRoot = storage_path('app/private/backups');
        if (is_dir($backupsRoot)) {
            foreach (File::files($backupsRoot) as $file) {
                if ($this->isStale($file->getPathname(), $now, 86400)) {
                    File::delete($file->getPathname());
                    $removed++;
                }
            }
        }

        foreach (glob(storage_path('app/private/bukti_pleno_ready_*')) ?: [] as $preparedRoot) {
            if (is_dir($preparedRoot) && $this->isStale($preparedRoot, $now, 3600)) {
                File::deleteDirectory($preparedRoot);
                $removed++;
            }
        }

        foreach (glob(storage_path('app/private/bukti_pleno_old_*')) ?: [] as $oldRoot) {
            if (is_dir($oldRoot) && $this->isStale($oldRoot, $now, 3600)) {
                File::deleteDirectory($oldRoot);
                $removed++;
            }
        }

        $this->info("Pembersihan staging selesai: {$removed} artefak kedaluwarsa dihapus.");

        return self::SUCCESS;
    }

    private function isStale(string $path, int $now, int $maxAgeSeconds): bool
    {
        $modifiedAt = filemtime($path);

        return $modifiedAt !== false && ($now - $modifiedAt) > $maxAgeSeconds;
    }
}
