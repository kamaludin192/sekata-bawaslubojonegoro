<?php

use App\Http\Controllers\Web\Auth\LoginController;
use App\Http\Controllers\Web\Auth\PasswordChangeController;
use App\Http\Controllers\Web\Auth\TwoFactorChallengeController;
use App\Http\Controllers\Web\Auth\TwoFactorSetupController;
use App\Http\Controllers\Web\VerifyReportController;
use App\Http\Controllers\Web\WorkspaceController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public QR verification (no login). Only ?code= is honoured.
Route::get('/verifikasi', [VerifyReportController::class, 'show'])
    ->middleware('throttle:public-verification')
    ->name('verifikasi.show');

Route::get('/verifikasi.html', function (Request $request) {
    $code = trim((string) $request->query('code', ''));

    return $code === ''
        ? redirect()->route('verifikasi.show')
        : redirect()->route('verifikasi.show', ['code' => $code]);
})
    ->middleware('throttle:public-verification')
    ->name('verifikasi.html');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/password/change', [PasswordChangeController::class, 'create'])->name('password.change');
    Route::post('/password/change', [PasswordChangeController::class, 'store'])->name('password.change.store');

    Route::middleware('password.changed')->group(function (): void {
        Route::get('/2fa/setup', [TwoFactorSetupController::class, 'create'])->name('two-factor.setup');
        Route::post('/2fa/setup/confirm', [TwoFactorSetupController::class, 'store'])
            ->middleware('throttle:2fa')
            ->name('two-factor.setup.confirm');

        Route::get('/2fa/challenge', [TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
        Route::post('/2fa/challenge', [TwoFactorChallengeController::class, 'store'])
            ->middleware('throttle:2fa')
            ->name('two-factor.challenge.store');

        Route::middleware('2fa.verified')->group(function (): void {
            Route::get('/', [WorkspaceController::class, 'index'])->name('dashboard');
        });
    });
});
