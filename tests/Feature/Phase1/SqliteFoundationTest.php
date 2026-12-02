<?php

namespace Tests\Feature\Phase1;

use App\Contracts\ClockInterface;
use App\Contracts\TransactionRunnerInterface;
use App\Infrastructure\Clock\SystemClock;
use App\Infrastructure\Database\SqliteImmediateTransactionRunner;
use App\Infrastructure\Database\SqlitePragmaConfigurator;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PDO;
use PDOException;
use RuntimeException;
use Tests\TestCase;

class SqliteFoundationTest extends TestCase
{
    private string $tempDbPath;

    private string $originalDefaultConnection;

    private mixed $originalSqliteDatabase;

    private mixed $originalSqliteJournalMode;

    protected function setUp(): void
    {
        parent::setUp();

        $tmpDir = storage_path('app/private/tmp');
        if (! is_dir($tmpDir)) {
            mkdir($tmpDir, 0775, true);
        }

        $this->tempDbPath = $tmpDir.DIRECTORY_SEPARATOR.'phase1_test_'.Str::uuid().'.sqlite';
        touch($this->tempDbPath);

        $this->originalDefaultConnection = (string) config('database.default');
        $this->originalSqliteDatabase = config('database.connections.sqlite.database');
        $this->originalSqliteJournalMode = config('database.connections.sqlite.journal_mode');

        Config::set('database.connections.phase1_temp', [
            'driver' => 'sqlite',
            'database' => $this->tempDbPath,
            'prefix' => '',
            'foreign_key_constraints' => true,
            'busy_timeout' => 5000,
            'journal_mode' => 'WAL',
            'synchronous' => 'NORMAL',
            'transaction_mode' => 'IMMEDIATE',
        ]);
    }

    protected function tearDown(): void
    {
        Config::set('database.default', $this->originalDefaultConnection);
        Config::set('database.connections.sqlite.database', $this->originalSqliteDatabase);
        Config::set('database.connections.sqlite.journal_mode', $this->originalSqliteJournalMode);

        DB::purge('phase1_temp');
        DB::purge('sqlite');

        foreach ([$this->tempDbPath, $this->tempDbPath.'-wal', $this->tempDbPath.'-shm'] as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        parent::tearDown();
    }

    public function test_service_provider_binds_core_infrastructure_contracts(): void
    {
        $runner = $this->app->make(TransactionRunnerInterface::class);
        $clock = $this->app->make(ClockInterface::class);

        $this->assertInstanceOf(SqliteImmediateTransactionRunner::class, $runner);
        $this->assertInstanceOf(SystemClock::class, $clock);
        $this->assertInstanceOf(CarbonImmutable::class, $clock->now());
    }

    public function test_sqlite_pragma_configurator_enforces_foreign_keys_busy_timeout_and_wal_or_delete(): void
    {
        Config::set('database.connections.sqlite.journal_mode', 'WAL');

        $connection = DB::connection('phase1_temp');
        $connection->getPdo();

        $fk = (int) ($connection->selectOne('PRAGMA foreign_keys')->foreign_keys ?? 0);
        $busyTimeout = (int) ($connection->selectOne('PRAGMA busy_timeout')->timeout ?? 0);
        $journalMode = strtolower((string) ($connection->selectOne('PRAGMA journal_mode')->journal_mode ?? ''));

        $this->assertSame(1, $fk);
        $this->assertSame(5000, $busyTimeout);
        $this->assertSame('wal', $journalMode);

        // Verify foreign_keys constraint actively rejects orphaned child rows
        $connection->statement('CREATE TABLE parents (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL)');
        $connection->statement('CREATE TABLE children (id INTEGER PRIMARY KEY AUTOINCREMENT, parent_id INTEGER NOT NULL, FOREIGN KEY(parent_id) REFERENCES parents(id))');

        $this->expectException(QueryException::class);
        $connection->table('children')->insert(['parent_id' => 9999]);
    }

    public function test_sqlite_pragma_configurator_supports_delete_journal_mode_fallback(): void
    {
        Config::set('database.connections.sqlite.journal_mode', 'DELETE');

        $connection = DB::connection('phase1_temp');
        app(SqlitePragmaConfigurator::class)->configure($connection);

        $journalMode = strtolower((string) ($connection->selectOne('PRAGMA journal_mode')->journal_mode ?? ''));
        $this->assertSame('delete', $journalMode);
    }

    public function test_immediate_transaction_runner_acquires_immediate_write_lock_commits_and_rolls_back(): void
    {
        Config::set('database.connections.sqlite.journal_mode', 'WAL');

        $connection = DB::connection('phase1_temp');
        $connection->statement('CREATE TABLE ledger (id INTEGER PRIMARY KEY AUTOINCREMENT, note TEXT NOT NULL)');

        /** @var SqliteImmediateTransactionRunner $runner */
        $runner = $this->app->make(TransactionRunnerInterface::class);

        // 1. Verify BEGIN IMMEDIATE acquires RESERVED write lock before any DML statement runs
        $runner->runOnConnection($connection, function () use ($connection): void {
            $secondPdo = new PDO('sqlite:'.$this->tempDbPath);
            $secondPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $secondPdo->exec('PRAGMA busy_timeout = 20;');

            $locked = false;
            try {
                $secondPdo->exec('BEGIN IMMEDIATE');
            } catch (PDOException $e) {
                $locked = str_contains(strtolower($e->getMessage()), 'locked');
            } finally {
                if ($secondPdo->inTransaction()) {
                    $secondPdo->exec('ROLLBACK');
                }
            }

            $this->assertTrue($locked, 'Expected second writer to encounter SQLITE_BUSY under BEGIN IMMEDIATE.');

            $connection->table('ledger')->insert(['note' => 'committed-entry']);
        });

        $this->assertSame(1, $connection->table('ledger')->count());

        // 2. Verify exception rolls back atomically
        try {
            $runner->runOnConnection($connection, function () use ($connection): void {
                $connection->table('ledger')->insert(['note' => 'rolled-back-entry']);
                throw new RuntimeException('Simulated failure mid-transaction');
            });
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException) {
            // expected
        }

        $this->assertSame(1, $connection->table('ledger')->count());
        $this->assertSame('committed-entry', $connection->table('ledger')->value('note'));
    }

    public function test_check_sqlite_command_passes_with_real_sqlite_file_and_required_config(): void
    {
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', $this->tempDbPath);
        Config::set('database.connections.sqlite.journal_mode', 'WAL');
        Config::set('cache.default', 'file');
        Config::set('session.driver', 'database');

        DB::purge('sqlite');

        $this->artisan('sekata:check-sqlite')
            ->expectsOutputToContain('ext-pdo_sqlite')
            ->expectsOutputToContain('PRAGMA foreign_keys')
            ->assertExitCode(0);
    }
}
