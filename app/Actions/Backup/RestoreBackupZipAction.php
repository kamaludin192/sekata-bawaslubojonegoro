<?php

namespace App\Actions\Backup;

use App\Actions\Audit\RecordAuditLogAction;
use App\Actions\Auth\VerifyMasterReauthAction;
use App\Contracts\BackupRestorerInterface;
use App\Contracts\PrivateBuktiStorageInterface;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Auth\VerifyMasterReauthData;
use App\Data\Backup\BackupRestoreResultData;
use App\Infrastructure\Storage\ZipSecurityInspector;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * [ISP] Restore side of backup — Master only. Re-authenticates the operator
 * (Password + TOTP), inspects the .ZIP in isolated staging, then performs
 * the full cross-Tahun-Anggaran replace inside ONE BEGIN IMMEDIATE
 * transaction: users are synced by e-mail (existing credentials preserved,
 * foreign archived accounts inactive, single-active-Admin index respected,
 * operator always active), domain tables are replaced, keputusan pelaksana
 * references are remapped by e-mail, and append-only audit_logs plus
 * historical report_verifications remain untouched. The private bukti
 * directory is swapped only after the transaction commits.
 */
final readonly class RestoreBackupZipAction implements BackupRestorerInterface
{
    /** @var list<string> Required data.json tables, parent-first for fingerprinting. */
    private const REQUIRED_TABLES = [
        'users',
        'tahun_anggarans',
        'program_kerja',
        'renja_kegiatan',
        'revisi_pagu_logs',
        'realisasi_logs',
        'rpd_targets',
        'notulen_lembar_pleno',
        'keputusan_pleno',
    ];

    /** @var list<string> Child-first deletion order. */
    private const DELETE_ORDER = [
        'realisasi_logs',
        'revisi_pagu_logs',
        'keputusan_pleno',
        'notulen_lembar_pleno',
        'renja_kegiatan',
        'program_kerja',
        'rpd_targets',
        'tahun_anggarans',
    ];

    public function __construct(
        private TransactionRunnerInterface $transactions,
        private VerifyMasterReauthAction $verifyMasterReauth,
        private ZipSecurityInspector $inspector,
        private RecordAuditLogAction $recordAuditLog,
        private PrivateBuktiStorageInterface $buktiStorage,
    ) {}

    public function restore(
        UploadedFile $zipFile,
        User $master,
        ?string $password = null,
        ?string $totpCode = null,
        string $ipAddress = '127.0.0.1',
        ?string $userAgent = null,
    ): BackupRestoreResultData {
        $this->verifyMasterReauth->execute(new VerifyMasterReauthData(
            actor: $master,
            password: $password,
            totpCode: $totpCode,
            ipAddress: $ipAddress,
            userAgent: $userAgent,
        ));

        $uuid = Str::uuid()->toString();
        $stagingDir = storage_path('app/private/backup-staging/'.$uuid);
        $preparedRoot = storage_path('app/private/bukti_pleno_ready_'.$uuid);
        $swapped = false;

        try {
            $zipPath = $zipFile->getRealPath() ?: $zipFile->getPathname();
            $inspected = $this->inspector->inspect($zipPath, $stagingDir);
            $data = $inspected->data;

            $this->assertDataPayloadComplete($data);
            $this->assertReferencedFilesArchived($data, $inspected->filePaths);
            $this->assertPelaksanaEmailsInRoster($data);

            $this->prepareBuktiRoot($inspected->stagingDir.'/files', $preparedRoot);

            $result = $this->transactions->run(function () use ($data, $master, $ipAddress, $userAgent): BackupRestoreResultData {
                $usersSynced = $this->syncUsers($data['users'], $master);
                $this->replaceDomainTables($data);

                $result = new BackupRestoreResultData(
                    usersSyncedCount: $usersSynced,
                    deactivatedUsersCount: $this->countDeactivatedNonOperatorUsers($master),
                    tahunAnggaranCount: count($data['tahun_anggarans']),
                    programKerjaCount: count($data['program_kerja']),
                    renjaKegiatanCount: count($data['renja_kegiatan']),
                    rpdTargetCount: count($data['rpd_targets']),
                    notulenCount: count($data['notulen_lembar_pleno']),
                    keputusanPlenoCount: count($data['keputusan_pleno']),
                    revisiPaguLogCount: count($data['revisi_pagu_logs']),
                    realisasiLogCount: count($data['realisasi_logs']),
                );

                $this->recordAuditLog->execute(new AuditLogEntryData(
                    action: 'backup.restored',
                    actor: $master,
                    entityType: 'backup',
                    entityId: $master->id,
                    newValues: $result->toArray(),
                    ipAddress: $ipAddress,
                    userAgent: $userAgent,
                ));

                return $result;
            });

            $this->swapBuktiRoot($preparedRoot);
            $swapped = true;

            return $result;
        } finally {
            File::deleteDirectory($stagingDir);
            if (! $swapped) {
                File::deleteDirectory($preparedRoot);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertDataPayloadComplete(array $data): void
    {
        foreach (self::REQUIRED_TABLES as $table) {
            if (! isset($data[$table]) || ! is_array($data[$table])) {
                throw ValidationException::withMessages([
                    'backup_zip' => ["data.json tidak memuat tabel wajib [{$table}]."],
                ]);
            }
        }

        if (array_key_exists('audit_logs', $data)) {
            throw ValidationException::withMessages([
                'backup_zip' => ['Arsip tidak sah: audit_logs tidak boleh disertakan dalam cadangan.'],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $archivedFilePaths
     */
    private function assertReferencedFilesArchived(array $data, array $archivedFilePaths): void
    {
        foreach ($data['keputusan_pleno'] as $row) {
            $lampiran = $row['lampiran_bukti'] ?? null;
            if (is_string($lampiran) && $lampiran !== '' && ! in_array('files/'.$lampiran, $archivedFilePaths, true)) {
                throw ValidationException::withMessages([
                    'backup_zip' => ["Berkas lampiran [{$lampiran}] yang dirujuk data.json tidak ada di dalam arsip."],
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertPelaksanaEmailsInRoster(array $data): void
    {
        $rosterEmails = [];
        foreach ($data['users'] as $user) {
            if (is_array($user) && isset($user['email'])) {
                $rosterEmails[strtolower(trim((string) $user['email']))] = true;
            }
        }

        foreach ($data['keputusan_pleno'] as $row) {
            $email = isset($row['pelaksana_email']) ? strtolower(trim((string) $row['pelaksana_email'])) : '';
            if ($email === '' || ! isset($rosterEmails[$email])) {
                throw ValidationException::withMessages([
                    'backup_zip' => ['data.json memuat pelaksana keputusan pleno yang tidak terdaftar pada roster pengguna.'],
                ]);
            }
        }
    }

    /**
     * Sync users by e-mail. Existing accounts keep their credentials;
     * archived-only accounts are recreated inactive with an unguessable
     * password; accounts missing from the archive are deactivated; the
     * operator is always kept active Master; at most one archived Admin may
     * be restored as active so idx_users_single_active_admin holds.
     *
     * @param  list<array<string, mixed>>  $archivedUsers
     */
    private function syncUsers(array $archivedUsers, User $operator): int
    {
        $operatorEmail = strtolower(trim((string) $operator->email));

        $existingByEmail = [];
        foreach (DB::table('users')->get(['id', 'email']) as $row) {
            $existingByEmail[strtolower(trim((string) $row->email))] = (int) $row->id;
        }

        // Temporarily deactivate everyone but the operator so reactivating
        // the archived Admin can never trip the partial unique index.
        DB::table('users')->where('id', '!=', $operator->id)->update(['is_active' => false]);

        $activeAdminAssigned = false;
        $synced = 0;

        foreach ($archivedUsers as $archived) {
            if (! is_array($archived) || ! isset($archived['email']) || trim((string) $archived['email']) === '') {
                continue;
            }

            $email = strtolower(trim((string) $archived['email']));
            $isOperator = $email === $operatorEmail;
            $role = $isOperator ? 'Master' : (string) ($archived['role'] ?? 'User');
            $existingId = $existingByEmail[$email] ?? null;

            if ($existingId !== null) {
                $desiredActive = $isOperator || (bool) ($archived['is_active'] ?? false);

                if (! $isOperator && $role === 'Admin') {
                    if ($desiredActive && ! $activeAdminAssigned) {
                        $activeAdminAssigned = true;
                    } else {
                        $desiredActive = false;
                    }
                }

                DB::table('users')->where('id', $existingId)->update([
                    'nip' => $archived['nip'] ?? null,
                    'nama_lengkap' => (string) ($archived['nama_lengkap'] ?? ''),
                    'jabatan' => (string) ($archived['jabatan'] ?? 'Staf Pelaksana'),
                    'role' => $role,
                    'is_active' => $desiredActive,
                    'last_login' => $archived['last_login'] ?? null,
                ]);
            } else {
                DB::table('users')->insert([
                    'nip' => $archived['nip'] ?? null,
                    'nama_lengkap' => (string) ($archived['nama_lengkap'] ?? ''),
                    'jabatan' => (string) ($archived['jabatan'] ?? 'Staf Pelaksana'),
                    'email' => $email,
                    'password' => Hash::make(Str::random(32)),
                    'role' => $role,
                    'is_active' => false,
                    'last_login' => $archived['last_login'] ?? null,
                    'two_factor_secret' => null,
                    'two_factor_recovery_codes' => null,
                    'two_factor_confirmed_at' => null,
                    'last_totp_step' => null,
                    'must_change_password' => true,
                    'password_changed_at' => null,
                    'failed_login_attempts' => 0,
                    'locked_until' => null,
                    'created_at' => $archived['created_at'] ?? now(),
                    'updated_at' => $archived['updated_at'] ?? now(),
                ]);
            }

            $synced++;
        }

        // The operating Master stays active no matter what the archive says.
        DB::table('users')->where('id', $operator->id)->update([
            'role' => 'Master',
            'is_active' => true,
        ]);

        return $synced;
    }

    private function countDeactivatedNonOperatorUsers(User $operator): int
    {
        return (int) DB::table('users')
            ->where('id', '!=', $operator->id)
            ->where('is_active', false)
            ->count();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function replaceDomainTables(array $data): void
    {
        $emailToId = [];
        foreach (DB::table('users')->get(['id', 'email']) as $row) {
            $emailToId[strtolower(trim((string) $row->email))] = (int) $row->id;
        }

        foreach (self::DELETE_ORDER as $table) {
            DB::table($table)->delete();
        }

        $resolveUser = function (mixed $email) use ($emailToId): ?int {
            if (! is_string($email) || trim($email) === '') {
                return null;
            }

            return $emailToId[strtolower(trim($email))] ?? null;
        };

        $insertRows = function (string $table, callable $transform) use ($data): void {
            foreach ($data[$table] as $row) {
                if (is_array($row)) {
                    DB::table($table)->insert($transform($row));
                }
            }
        };

        $insertRows('tahun_anggarans', function (array $row) use ($resolveUser): array {
            $row['created_by'] = $resolveUser($row['created_by_email'] ?? null);
            unset($row['created_by_email']);

            return $row;
        });

        $insertRows('program_kerja', fn (array $row): array => $row);
        $insertRows('renja_kegiatan', fn (array $row): array => $row);

        $insertRows('rpd_targets', function (array $row) use ($resolveUser): array {
            $row['updated_by'] = $resolveUser($row['updated_by_email'] ?? null);
            unset($row['updated_by_email']);

            return $row;
        });

        $insertRows('notulen_lembar_pleno', function (array $row) use ($resolveUser): array {
            $row['created_by'] = $resolveUser($row['created_by_email'] ?? null);
            unset($row['created_by_email']);

            return $row;
        });

        $insertRows('keputusan_pleno', function (array $row) use ($resolveUser): array {
            $pelaksanaId = $resolveUser($row['pelaksana_email'] ?? null);
            if ($pelaksanaId === null) {
                throw ValidationException::withMessages([
                    'backup_zip' => ['Pemetaan pelaksana_id berdasarkan email gagal: email pelaksana tidak ditemukan pada roster.'],
                ]);
            }
            $row['pelaksana_id'] = $pelaksanaId;
            unset($row['pelaksana_email']);
            $row['created_by'] = $resolveUser($row['created_by_email'] ?? null);
            unset($row['created_by_email']);

            return $row;
        });

        $insertRows('revisi_pagu_logs', function (array $row) use ($resolveUser): array {
            $row['created_by'] = $resolveUser($row['created_by_email'] ?? null);
            unset($row['created_by_email']);

            return $row;
        });

        $insertRows('realisasi_logs', function (array $row) use ($resolveUser): array {
            $row['created_by'] = $resolveUser($row['created_by_email'] ?? null);
            unset($row['created_by_email']);

            return $row;
        });
    }

    private function buktiRoot(): string
    {
        if (method_exists($this->buktiStorage, 'rootPath')) {
            return $this->buktiStorage->rootPath();
        }

        return storage_path('app/private/bukti_pleno');
    }

    /**
     * Copy verified staging files into a sibling ready-root so the post-commit
     * swap is a pair of renames; on failure the staging copy is discarded.
     */
    private function prepareBuktiRoot(string $stagingFilesDir, string $preparedRoot): void
    {
        File::ensureDirectoryExists($preparedRoot);

        $sourceRoot = $stagingFilesDir.'/bukti_pleno';
        if (! is_dir($sourceRoot)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($sourceRoot, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $item) {
            if ($item->isLink()) {
                throw ValidationException::withMessages([
                    'backup_zip' => ['Arsip memuat symlink pada berkas lampiran dan ditolak.'],
                ]);
            }
            if ($item->isFile()) {
                $relative = substr($item->getPathname(), strlen($sourceRoot) + 1);
                $destination = $preparedRoot.DIRECTORY_SEPARATOR.$relative;
                File::ensureDirectoryExists(dirname($destination));
                File::copy($item->getPathname(), $destination);
            }
        }
    }

    private function swapBuktiRoot(string $preparedRoot): void
    {
        $root = $this->buktiRoot();
        $trashRoot = $root.'_old_'.Str::uuid();

        $hadRoot = is_dir($root);
        if ($hadRoot && ! rename($root, $trashRoot)) {
            throw new RuntimeException('Penukaran direktori bukti privat gagal pada tahap pengosongan.');
        }

        if (! rename($preparedRoot, $root)) {
            if ($hadRoot) {
                rename($trashRoot, $root);
            }
            throw new RuntimeException('Penukaran direktori bukti privat gagal pada tahap pemasangan.');
        }

        if ($hadRoot) {
            File::deleteDirectory($trashRoot);
        }
    }
}
