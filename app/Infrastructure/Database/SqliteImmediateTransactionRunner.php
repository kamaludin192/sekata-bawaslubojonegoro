<?php

namespace App\Infrastructure\Database;

use App\Contracts\TransactionRunnerInterface;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\DatabaseManager;
use Throwable;

final class SqliteImmediateTransactionRunner implements TransactionRunnerInterface
{
    public function __construct(
        private readonly DatabaseManager $databaseManager,
        private readonly SqlitePragmaConfigurator $pragmaConfigurator,
    ) {}

    public function run(callable $callback): mixed
    {
        /** @var Connection $connection */
        $connection = $this->databaseManager->connection();

        return $this->runOnConnection($connection, $callback);
    }

    public function runOnConnection(ConnectionInterface $connection, callable $callback): mixed
    {
        $this->pragmaConfigurator->configure($connection);

        if ($connection->getDriverName() !== 'sqlite') {
            return $connection->transaction(fn () => $callback());
        }

        // Delegate nested or PHP >= 8.4 IMMEDIATE-configured connections directly to Laravel's manager
        // so transactionLevel(), savepoints, and afterCommit hooks stay synchronized.
        $transactionMode = method_exists($connection, 'getConfig')
            ? strtoupper((string) ($connection->getConfig('transaction_mode') ?? ''))
            : '';

        if (
            method_exists($connection, 'transactionLevel')
            && $connection->transactionLevel() === 0
            && (version_compare(PHP_VERSION, '8.4.0', '<') || $transactionMode !== 'IMMEDIATE')
        ) {
            return $this->runManualImmediateTransaction($connection, $callback);
        }

        if (method_exists($connection, 'transactionLevel') && $connection->transactionLevel() > 0) {
            return $connection->transaction(fn () => $callback());
        }

        return $connection->transaction(fn () => $callback(), 3);
    }

    private function runManualImmediateTransaction(ConnectionInterface $connection, callable $callback): mixed
    {
        /** @var Connection $connection */
        $pdo = $connection->getPdo();
        $pdo->exec('BEGIN IMMEDIATE');

        try {
            $result = $callback();
            $pdo->exec('COMMIT');

            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->exec('ROLLBACK');
            }

            throw $e;
        }
    }
}
