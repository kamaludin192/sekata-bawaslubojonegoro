<?php

namespace App\Providers;

use App\Contracts\ClockInterface;
use App\Contracts\TransactionRunnerInterface;
use App\Infrastructure\Clock\SystemClock;
use App\Infrastructure\Database\SqliteImmediateTransactionRunner;
use App\Infrastructure\Database\SqlitePragmaConfigurator;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class SekataServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SqlitePragmaConfigurator::class);
        $this->app->singleton(TransactionRunnerInterface::class, SqliteImmediateTransactionRunner::class);
        $this->app->singleton(ClockInterface::class, SystemClock::class);
    }

    public function boot(): void
    {
        $configurator = $this->app->make(SqlitePragmaConfigurator::class);

        Event::listen(ConnectionEstablished::class, function (ConnectionEstablished $event) use ($configurator): void {
            $configurator->configure($event->connection);
        });

        // Apply immediately if the default SQLite connection was already resolved before boot.
        if (config('database.default') === 'sqlite') {
            $defaultName = DB::getDefaultConnection();
            $connections = DB::getConnections();

            if (isset($connections[$defaultName])) {
                $configurator->configure($connections[$defaultName]);
            }
        }
    }
}
