<?php

namespace App\Actions\Backup;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\BackupExporterInterface;
use App\Contracts\ClockInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Backup\BackupManifestData;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * [ISP] Export side of backup. Packs every domain table across all Tahun
 * Anggaran plus the account roster — strictly WITHOUT password hashes, 2FA
 * secrets/recovery codes, and audit_logs — into data.json, copies private
 * bukti files under files/, and seals everything with SHA-256 checksums in
 * manifest.json.
 */
final readonly class ExportBackupZipAction implements BackupExporterInterface
{
    /** @var array<string, array<string, string>> table => [fk column => email field] */
    private const USER_REF_FIELDS = [
        'tahun_anggarans' => ['created_by' => 'created_by_email'],
        'rpd_targets' => ['updated_by' => 'updated_by_email'],
        'revisi_pagu_logs' => ['created_by' => 'created_by_email'],
        'realisasi_logs' => ['created_by' => 'created_by_email'],
        'notulen_lembar_pleno' => ['created_by' => 'created_by_email'],
        'keputusan_pleno' => ['pelaksana_id' => 'pelaksana_email', 'created_by' => 'created_by_email'],
    ];

    /** @var list<string> */
    private const DOMAIN_TABLES = [
        'tahun_anggarans',
        'program_kerja',
        'renja_kegiatan',
        'revisi_pagu_logs',
        'realisasi_logs',
        'rpd_targets',
        'notulen_lembar_pleno',
        'keputusan_pleno',
    ];

    public function __construct(
        private ClockInterface $clock,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function export(User $actor, string $ipAddress = '127.0.0.1', ?string $userAgent = null): string
    {
        $stagingDir = storage_path('app/private/backup-staging/'.Str::uuid());
        File::ensureDirectoryExists($stagingDir.'/files');

        try {
            $data = $this->buildDataPayload($stagingDir);
            $dataJson = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
            if ($dataJson === false) {
                throw new RuntimeException('Serialisasi data cadangan gagal.');
            }
            File::put($stagingDir.'/data.json', $dataJson);

            $manifestFiles = [
                'data.json' => [
                    'sha256' => hash_file('sha256', $stagingDir.'/data.json'),
                    'size' => (int) filesize($stagingDir.'/data.json'),
                ],
            ];

            foreach ($this->collectArchivedFilePaths($stagingDir) as $relativePath) {
                $absolute = $stagingDir.'/'.str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
                $manifestFiles[$relativePath] = [
                    'sha256' => hash_file('sha256', $absolute),
                    'size' => (int) filesize($absolute),
                ];
            }

            $tableCounts = [];
            foreach (self::DOMAIN_TABLES as $table) {
                $tableCounts[$table] = count($data[$table] ?? []);
            }
            $tableCounts['users'] = count($data['users'] ?? []);

            $manifest = new BackupManifestData(
                format: 'sekata-backup',
                version: 1,
                createdAt: $this->clock->now()->toIso8601String(),
                files: $manifestFiles,
                tableCounts: $tableCounts,
            );
            File::put($stagingDir.'/manifest.json', json_encode($manifest->toArray(), JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));

            $zipPath = $this->buildZipArchive($stagingDir);

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'backup.exported',
                actor: $actor,
                entityType: 'backup',
                entityId: $actor->id,
                newValues: [
                    'zip_file' => basename($zipPath),
                    'archive_sha256' => hash_file('sha256', $zipPath),
                    'tables' => $tableCounts,
                    'archived_files' => array_keys($manifestFiles),
                ],
                ipAddress: $ipAddress,
                userAgent: $userAgent,
            ));

            return $zipPath;
        } finally {
            File::deleteDirectory($stagingDir);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDataPayload(string $stagingDir): array
    {
        $users = $this->userRoster();
        $emailById = [];
        foreach ($users as $user) {
            $emailById[(int) $user['id']] = (string) $user['email'];
        }

        $payload = [
            'exported_at' => $this->clock->now()->toIso8601String(),
            'users' => $users,
        ];

        foreach (self::DOMAIN_TABLES as $table) {
            $payload[$table] = $this->exportTable($table, $emailById);
        }

        $this->copyBuktiFiles($payload['keputusan_pleno'], $stagingDir);

        return $payload;
    }

    /**
     * Account roster by e-mail with every credential stripped.
     *
     * @return list<array<string, mixed>>
     */
    private function userRoster(): array
    {
        $rows = DB::table('users')->orderBy('id')->get()->map(function (object $row): array {
            $values = (array) $row;
            unset(
                $values['password'],
                $values['two_factor_secret'],
                $values['two_factor_recovery_codes'],
                $values['two_factor_confirmed_at'],
                $values['last_totp_step'],
            );

            return $values;
        })->all();

        return $rows;
    }

    /**
     * @param  array<int, string>  $emailById
     * @return list<array<string, mixed>>
     */
    private function exportTable(string $table, array $emailById): array
    {
        $refFields = self::USER_REF_FIELDS[$table] ?? [];

        return DB::table($table)->orderBy('id')->get()->map(function (object $row) use ($refFields, $emailById): array {
            $values = (array) $row;

            // SQLite NUMERIC affinity may hand back int/float; money columns
            // are re-normalized to exact two-decimal strings so JSON never
            // loses cents precision on large rupiah amounts.
            foreach (['pagu_semula', 'pagu', 'serapan', 'pagu_sebelum', 'pagu_sesudah', 'serapan_sebelum', 'serapan_sesudah', 'selisih_realisasi', 'target_kumulatif_persen'] as $decimalColumn) {
                if (isset($values[$decimalColumn]) && is_numeric($values[$decimalColumn])) {
                    $values[$decimalColumn] = number_format((float) $values[$decimalColumn], 2, '.', '');
                }
            }

            foreach ($refFields as $column => $emailField) {
                $userId = $values[$column] ?? null;
                $values[$emailField] = $userId !== null && isset($emailById[(int) $userId])
                    ? $emailById[(int) $userId]
                    : null;
                unset($values[$column]);
            }

            return $values;
        })->all();
    }

    /**
     * @param  list<array<string, mixed>>  $keputusanRows
     */
    private function copyBuktiFiles(array $keputusanRows, string $stagingDir): void
    {
        foreach ($keputusanRows as $row) {
            $relativePath = $row['lampiran_bukti'] ?? null;
            if (! is_string($relativePath) || $relativePath === '') {
                continue;
            }

            $normalized = ltrim(str_replace('\\', '/', $relativePath), '/');
            if (str_contains($normalized, '..') || ! str_starts_with($normalized, 'bukti_pleno/')) {
                continue;
            }

            $source = storage_path('app/private/'.$normalized);
            if (! is_file($source)) {
                continue;
            }

            $destination = $stagingDir.'/files/'.str_replace('/', DIRECTORY_SEPARATOR, $normalized);
            File::ensureDirectoryExists(dirname($destination));
            File::copy($source, $destination);
        }
    }

    /**
     * @return list<string> Archive-relative payload paths under files/
     */
    private function collectArchivedFilePaths(string $stagingDir): array
    {
        $filesRoot = $stagingDir.'/files';
        $paths = [];

        if (! is_dir($filesRoot)) {
            return $paths;
        }

        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($filesRoot, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $item) {
            if ($item->isFile()) {
                $paths[] = str_replace('\\', '/', substr($item->getPathname(), strlen($stagingDir) + 1));
            }
        }

        sort($paths);

        return $paths;
    }

    private function buildZipArchive(string $stagingDir): string
    {
        $backupsDir = storage_path('app/private/backups');
        File::ensureDirectoryExists($backupsDir);

        $filename = 'SEKATA_backup_'.$this->clock->now()->format('Ymd_His').'_'.substr(Str::uuid()->toString(), 0, 8).'.zip';
        $zipPath = $backupsDir.DIRECTORY_SEPARATOR.$filename;

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Pembuatan arsip cadangan .ZIP gagal.');
        }

        $zip->addFile($stagingDir.'/manifest.json', 'manifest.json');
        $zip->addFile($stagingDir.'/data.json', 'data.json');

        foreach ($this->collectArchivedFilePaths($stagingDir) as $relativePath) {
            $zip->addFile(
                $stagingDir.'/'.str_replace('/', DIRECTORY_SEPARATOR, $relativePath),
                $relativePath,
            );
        }

        $zip->close();

        return $zipPath;
    }
}
