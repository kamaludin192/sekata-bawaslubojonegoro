<?php

namespace App\Infrastructure\Database;

use Illuminate\Database\ConnectionInterface;
use InvalidArgumentException;
use WeakMap;

final class SqlitePragmaConfigurator
{
    private const ALLOWED_JOURNAL_MODES = [
        'WAL',
        'DELETE',
        'TRUNCATE',
        'PERSIST',
        'MEMORY',
        'OFF',
    ];

    /**
     * Track configured PDO handles and their applied journal mode to avoid redundant PRAGMAs.
     *
     * @var WeakMap<object, string>
     */
    private WeakMap $configuredHandles;

    public function __construct()
    {
        $this->configuredHandles = new WeakMap;
    }

    public function configure(ConnectionInterface $connection): void
    {
        if ($connection->getDriverName() !== 'sqlite') {
            return;
        }

        $journalMode = $this->resolveJournalMode();
        $databaseName = method_exists($connection, 'getDatabaseName')
            ? (string) $connection->getDatabaseName()
            : '';
        $isMemory = $databaseName === ':memory:' || str_contains($databaseName, 'mode=memory');

        $pdo = method_exists($connection, 'getPdo') ? $connection->getPdo() : null;
        $cacheKey = $isMemory ? "MEMORY" : $journalMode;
        if (is_object($pdo) && ($this->configuredHandles[$pdo] ?? null) === $cacheKey) {
            return;
        }

        $connection->statement('PRAGMA foreign_keys = ON;');
        $connection->statement('PRAGMA busy_timeout = 5000;');

        if (! $isMemory) {
            $connection->statement("PRAGMA journal_mode = {$journalMode};");

            if ($journalMode === 'WAL') {
                $connection->statement('PRAGMA synchronous = NORMAL;');
            }
        }

        if (is_object($pdo)) {
            $this->configuredHandles[$pdo] = $cacheKey;
        }
    }

    public function resolveJournalMode(): string
    {
        $raw = strtoupper(trim((string) config('database.connections.sqlite.journal_mode', 'WAL')));

        if ($raw === '') {
            return 'WAL';
        }

        if (! in_array($raw, self::ALLOWED_JOURNAL_MODES, true)) {
            throw new InvalidArgumentException("Unsupported SQLite journal mode [{$raw}].");
        }

        return $raw;
    }
}
