<?php

namespace App\Console\Commands;

use App\Infrastructure\Database\SqlitePragmaConfigurator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckSqliteCommand extends Command
{
    private const REQUIRED_EXTENSIONS = [
        'pdo_sqlite',
        'sqlite3',
        'mbstring',
        'openssl',
        'fileinfo',
        'tokenizer',
        'ctype',
        'xml',
        'bcmath',
        'zip',
        'gd',
    ];

    protected $signature = 'sekata:check-sqlite';

    protected $description = 'Diagnostik ekstensi PHP wajib, isolasi direktori privat, PRAGMA SQLite, dan mode jurnal';

    public function handle(SqlitePragmaConfigurator $pragmaConfigurator): int
    {
        $hasFailure = false;
        $rows = [];

        $phpOk = version_compare(PHP_VERSION, '8.2.0', '>=');
        $rows[] = ['PHP Version (>= 8.2)', PHP_VERSION, $phpOk ? 'OK' : 'FAIL'];
        $hasFailure = $hasFailure || ! $phpOk;

        foreach (self::REQUIRED_EXTENSIONS as $ext) {
            $loaded = extension_loaded($ext);
            $rows[] = ["ext-{$ext}", $loaded ? 'loaded' : 'missing', $loaded ? 'OK' : 'FAIL'];
            $hasFailure = $hasFailure || ! $loaded;
        }

        $privateDirs = [
            'storage/app/private' => storage_path('app/private'),
            'storage/app/private/database' => storage_path('app/private/database'),
            'storage/app/private/bukti_pleno' => storage_path('app/private/bukti_pleno'),
            'storage/app/private/tmp' => storage_path('app/private/tmp'),
        ];

        foreach ($privateDirs as $label => $path) {
            $ok = is_dir($path) && is_writable($path);
            $rows[] = ["Writable {$label}", $ok ? $path : 'missing or not writable', $ok ? 'OK' : 'FAIL'];
            $hasFailure = $hasFailure || ! $ok;
        }

        $cacheDriver = (string) config('cache.default');
        $cacheOk = $cacheDriver === 'file';
        $rows[] = ['CACHE_STORE (harus file)', $cacheDriver, $cacheOk ? 'OK' : 'FAIL'];
        $hasFailure = $hasFailure || ! $cacheOk;

        $sessionDriver = (string) config('session.driver');
        $sessionOk = $sessionDriver === 'database';
        $rows[] = ['SESSION_DRIVER', $sessionDriver, $sessionOk ? 'OK' : 'FAIL'];
        $hasFailure = $hasFailure || ! $sessionOk;

        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $rows[] = ['Database Driver', $driver, $driver === 'sqlite' ? 'OK' : 'WARN'];

        if ($driver === 'sqlite') {
            $pragmaConfigurator->configure($connection);

            $dbPath = $this->resolveDatabasePath((string) config('database.connections.sqlite.database'));
            $isMemory = $dbPath === ':memory:' || str_contains($dbPath, 'mode=memory');
            $publicRoot = str_replace('\\', '/', realpath(public_path()) ?: public_path());
            $normalizedDbPath = str_replace('\\', '/', $dbPath);

            $outsidePublic = $isMemory || ! str_starts_with(strtolower($normalizedDbPath), strtolower($publicRoot.'/'));
            $rows[] = ['SQLite Outside Webroot', $dbPath, $outsidePublic ? 'OK' : 'FAIL'];
            $hasFailure = $hasFailure || ! $outsidePublic;

            $foreignKeys = (int) ($connection->selectOne('PRAGMA foreign_keys')->foreign_keys ?? 0);
            $fkOk = $foreignKeys === 1;
            $rows[] = ['PRAGMA foreign_keys', (string) $foreignKeys, $fkOk ? 'OK' : 'FAIL'];
            $hasFailure = $hasFailure || ! $fkOk;

            $busyTimeout = (int) ($connection->selectOne('PRAGMA busy_timeout')->timeout ?? 0);
            $btOk = $busyTimeout >= 5000;
            $rows[] = ['PRAGMA busy_timeout', (string) $busyTimeout, $btOk ? 'OK' : 'FAIL'];
            $hasFailure = $hasFailure || ! $btOk;

            $expectedMode = $pragmaConfigurator->resolveJournalMode();
            $actualMode = strtoupper((string) ($connection->selectOne('PRAGMA journal_mode')->journal_mode ?? 'unknown'));
            $modeOk = $isMemory ? ($actualMode === 'MEMORY') : ($actualMode === $expectedMode);
            $rows[] = ["PRAGMA journal_mode (target {$expectedMode})", $actualMode, $modeOk ? 'OK' : 'FAIL'];
            $hasFailure = $hasFailure || ! $modeOk;

            $syncVal = (string) ($connection->selectOne('PRAGMA synchronous')->synchronous ?? 'unknown');
            $rows[] = ['PRAGMA synchronous', $syncVal, 'OK'];
        } else {
            $hasFailure = true;
        }

        $this->table(['Komponen / Pemeriksaan', 'Nilai Aktual', 'Status'], $rows);

        if ($hasFailure) {
            $this->error('Diagnostik sekata:check-sqlite mendeteksi masalah kesiapan lingkungan.');

            return self::FAILURE;
        }

        $this->info('Lingkungan PHP, ekstensi wajib, direktori privat, dan PRAGMA SQLite siap digunakan.');

        return self::SUCCESS;
    }

    private function resolveDatabasePath(string $configuredPath): string
    {
        if ($configuredPath === ':memory:' || str_contains($configuredPath, 'mode=memory')) {
            return $configuredPath;
        }

        if (preg_match('/^([A-Za-z]:[\\\\\\/]|\\/)/', $configuredPath) === 1) {
            return realpath($configuredPath) ?: $configuredPath;
        }

        $candidate = base_path($configuredPath);

        return realpath($candidate) ?: $candidate;
    }
}
