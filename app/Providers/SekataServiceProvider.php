<?php

namespace App\Providers;

use App\Contracts\ClockInterface;
use App\Contracts\PrivateBuktiStorageInterface;
use App\Contracts\QrRendererInterface;
use App\Contracts\RenjaArchiveGuardInterface;
use App\Contracts\TransactionRunnerInterface;
use App\Infrastructure\Anggaran\StrictRenjaArchiveGuard;
use App\Infrastructure\Clock\SystemClock;
use App\Infrastructure\Database\SqliteImmediateTransactionRunner;
use App\Infrastructure\Database\SqlitePragmaConfigurator;
use App\Infrastructure\Qr\BaconQrRenderer;
use App\Infrastructure\Qr\Builders\AnggaranReportPayloadBuilder;
use App\Infrastructure\Qr\Builders\PlenoReportPayloadBuilder;
use App\Infrastructure\Qr\Builders\ReportPayloadBuilderRegistry;
use App\Infrastructure\Storage\LocalPrivateBuktiStorage;
use App\Models\AuditLog;
use App\Models\ReportVerification;
use App\Models\KeputusanPleno;
use App\Models\NotulenLembarPleno;
use App\Models\ProgramKerja;
use App\Models\RealisasiLog;
use App\Models\RenjaKegiatan;
use App\Models\RevisiPaguLog;
use App\Models\RpdTarget;
use App\Models\TahunAnggaran;
use App\Models\User;
use App\Policies\AuditLogPolicy;
use App\Policies\KeputusanPlenoPolicy;
use App\Policies\NotulenLembarPlenoPolicy;
use App\Policies\ProgramKerjaPolicy;
use App\Policies\RealisasiLogPolicy;
use App\Policies\RenjaKegiatanPolicy;
use App\Policies\ReportVerificationPolicy;
use App\Policies\RevisiPaguLogPolicy;
use App\Policies\RpdTargetPolicy;
use App\Policies\TahunAnggaranPolicy;
use App\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class SekataServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SqlitePragmaConfigurator::class);
        $this->app->singleton(TransactionRunnerInterface::class, SqliteImmediateTransactionRunner::class);
        $this->app->singleton(ClockInterface::class, SystemClock::class);
        $this->app->singleton(QrRendererInterface::class, BaconQrRenderer::class);
        $this->app->singleton(RenjaArchiveGuardInterface::class, StrictRenjaArchiveGuard::class);
        $this->app->singleton(PrivateBuktiStorageInterface::class, LocalPrivateBuktiStorage::class);

        // [OCP] Public QR payload builders, resolved by ReportType at runtime.
        $this->app->tag([
            AnggaranReportPayloadBuilder::class,
            PlenoReportPayloadBuilder::class,
        ], 'report_payload_builders');

        $this->app->singleton(ReportPayloadBuilderRegistry::class, function ($app): ReportPayloadBuilderRegistry {
            return new ReportPayloadBuilderRegistry($app->tagged('report_payload_builders'));
        });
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

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(TahunAnggaran::class, TahunAnggaranPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(ProgramKerja::class, ProgramKerjaPolicy::class);
        Gate::policy(RenjaKegiatan::class, RenjaKegiatanPolicy::class);
        Gate::policy(RevisiPaguLog::class, RevisiPaguLogPolicy::class);
        Gate::policy(RpdTarget::class, RpdTargetPolicy::class);
        Gate::policy(RealisasiLog::class, RealisasiLogPolicy::class);
        Gate::policy(NotulenLembarPleno::class, NotulenLembarPlenoPolicy::class);
        Gate::policy(KeputusanPleno::class, KeputusanPlenoPolicy::class);
        Gate::policy(ReportVerification::class, ReportVerificationPolicy::class);

        $this->configureRateLimiters();
    }

    private function configureRateLimiters(): void
    {
        RateLimiter::for('login', function (Request $request): array {
            $email = strtolower(trim((string) $request->input('email', '')));
            $ip = (string) ($request->ip() ?? 'unknown');

            $throttleResponse = function (Request $req, array $headers) {
                $retryAfter = (int) ($headers['Retry-After'] ?? 60);

                return response()->json([
                    'message' => 'Terlalu banyak percobaan login. Silakan tunggu beberapa menit sebelum mencoba lagi.',
                    'retry_after' => $retryAfter,
                ], 429, $headers);
            };

            return [
                Limit::perMinutes(15, 5)
                    ->by('login-email-ip|'.$email.'|'.$ip)
                    ->response($throttleResponse),
                Limit::perMinutes(15, 30)
                    ->by('login-ip-global|'.$ip)
                    ->response($throttleResponse),
            ];
        });

        RateLimiter::for('public-verification', function (Request $request): Limit {
            $ip = (string) ($request->ip() ?? 'unknown');

            return Limit::perMinute(30)
                ->by('public-verification|'.$ip)
                ->response(function (Request $req, array $headers) {
                    $retryAfter = (int) ($headers['Retry-After'] ?? 60);

                    return response()->json([
                        'message' => 'Terlalu banyak permintaan verifikasi. Silakan coba lagi beberapa saat.',
                        'retry_after' => $retryAfter,
                    ], 429, $headers);
                });
        });

        RateLimiter::for('2fa', function (Request $request): Limit {
            $userId = (string) ($request->user()?->id ?? 'guest');
            $ip = (string) ($request->ip() ?? 'unknown');

            return Limit::perMinutes(10, 10)
                ->by('2fa|'.$userId.'|'.$ip)
                ->response(function (Request $req, array $headers) {
                    $retryAfter = (int) ($headers['Retry-After'] ?? 60);

                    return response()->json([
                        'message' => 'Terlalu banyak percobaan verifikasi 2FA. Coba lagi nanti.',
                        'retry_after' => $retryAfter,
                    ], 429, $headers);
                });
        });
    }
}
