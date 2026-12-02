<?php

use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\DeviceSessionController;
use App\Http\Controllers\Api\V1\TahunAnggaranController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active', 'password.changed', '2fa.verified'])->group(function (): void {
    Route::get('/ping', function (Request $request): JsonResponse {
        $user = $request->user();

        return response()->json([
            'data' => [
                'authenticated' => true,
                'user_id' => $user?->id,
                'role' => $user?->role->value,
            ],
        ]);
    })->name('api.v1.ping');

    Route::get('/users', [UserController::class, 'index'])->name('api.v1.users.index');
    Route::post('/users', [UserController::class, 'store'])->name('api.v1.users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('api.v1.users.update');
    Route::post('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('api.v1.users.toggle-active');
    Route::post('/users/{user}/reset-security', [UserController::class, 'resetSecurity'])->name('api.v1.users.reset-security');

    Route::get('/tahun-anggaran', [TahunAnggaranController::class, 'index'])->name('api.v1.tahun-anggaran.index');
    Route::post('/tahun-anggaran', [TahunAnggaranController::class, 'store'])->name('api.v1.tahun-anggaran.store');
    Route::put('/tahun-anggaran/{tahunAnggaran:tahun}', [TahunAnggaranController::class, 'update'])
        ->whereNumber('tahunAnggaran')
        ->name('api.v1.tahun-anggaran.update');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('api.v1.audit-logs.index');

    Route::get('/sessions', [DeviceSessionController::class, 'index'])->name('api.v1.sessions.index');
    Route::post('/sessions/logout-others', [DeviceSessionController::class, 'logoutOthers'])->name('api.v1.sessions.logout-others');
});
