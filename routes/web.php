<?php

use App\Http\Controllers\Web\Auth\LoginController;
use App\Http\Controllers\Web\Auth\PasswordChangeController;
use App\Http\Controllers\Web\Auth\TwoFactorChallengeController;
use App\Http\Controllers\Web\Auth\TwoFactorSetupController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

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
            Route::get('/', function () {
                return Inertia::render('SystemReady', [
                    'appName' => config('app.name', 'SEKATA'),
                ]);
            })->name('dashboard');
        });
    });
});
