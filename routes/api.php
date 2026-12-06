<?php

use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\BackupController;
use App\Http\Controllers\Api\V1\DeviceSessionController;
use App\Http\Controllers\Api\V1\ExecutiveSummaryController;
use App\Http\Controllers\Api\V1\JadwalController;
use App\Http\Controllers\Api\V1\KeputusanPlenoController;
use App\Http\Controllers\Api\V1\KurvaSController;
use App\Http\Controllers\Api\V1\NotulenController;
use App\Http\Controllers\Api\V1\ProgramKerjaController;
use App\Http\Controllers\Api\V1\RealisasiController;
use App\Http\Controllers\Api\V1\RenjaExcelController;
use App\Http\Controllers\Api\V1\RenjaKegiatanController;
use App\Http\Controllers\Api\V1\ReportVerificationController;
use App\Http\Controllers\Api\V1\RevisiPokController;
use App\Http\Controllers\Api\V1\RpdTargetController;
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

    Route::get('/program-kerja', [ProgramKerjaController::class, 'index'])->name('api.v1.program-kerja.index');
    Route::post('/program-kerja', [ProgramKerjaController::class, 'store'])->name('api.v1.program-kerja.store');
    Route::put('/program-kerja/{programKerja}', [ProgramKerjaController::class, 'update'])
        ->whereNumber('programKerja')
        ->name('api.v1.program-kerja.update');
    Route::delete('/program-kerja/{programKerja}', [ProgramKerjaController::class, 'destroy'])
        ->whereNumber('programKerja')
        ->name('api.v1.program-kerja.destroy');

    Route::get('/renja', [RenjaKegiatanController::class, 'index'])->name('api.v1.renja.index');
    Route::post('/renja', [RenjaKegiatanController::class, 'store'])->name('api.v1.renja.store');
    Route::put('/renja/{renja}', [RenjaKegiatanController::class, 'update'])
        ->whereNumber('renja')
        ->name('api.v1.renja.update');
    Route::delete('/renja/{renja}', [RenjaKegiatanController::class, 'destroy'])
        ->whereNumber('renja')
        ->name('api.v1.renja.destroy');

    Route::post('/renja/import', [RenjaExcelController::class, 'import'])
        ->name('api.v1.renja.import');
    Route::get('/renja/export', [RenjaExcelController::class, 'export'])
        ->name('api.v1.renja.export');

    Route::get('/renja/{renja}/revisi-pagu', [RevisiPokController::class, 'index'])
        ->whereNumber('renja')
        ->name('api.v1.renja.revisi-pagu.index');
    Route::post('/renja/{renja}/revisi-pagu', [RevisiPokController::class, 'store'])
        ->whereNumber('renja')
        ->name('api.v1.renja.revisi-pagu.store');

    Route::get('/renja/{renja}/realisasi', [RealisasiController::class, 'index'])
        ->whereNumber('renja')
        ->name('api.v1.renja.realisasi.index');
    Route::post('/renja/{renja}/realisasi', [RealisasiController::class, 'store'])
        ->whereNumber('renja')
        ->name('api.v1.renja.realisasi.store');

    Route::get('/rpd-targets/{tahun}', [RpdTargetController::class, 'show'])
        ->whereNumber('tahun')
        ->name('api.v1.rpd-targets.show');
    Route::put('/rpd-targets/{tahun}', [RpdTargetController::class, 'update'])
        ->whereNumber('tahun')
        ->name('api.v1.rpd-targets.update');

    Route::get('/kurva-s', [KurvaSController::class, 'index'])->name('api.v1.kurva-s.index');
    Route::get('/executive-summary', [ExecutiveSummaryController::class, 'index'])
        ->name('api.v1.executive-summary.index');

    Route::get('/jadwal', [JadwalController::class, 'index'])->name('api.v1.jadwal.index');

    Route::get('/notulen', [NotulenController::class, 'index'])->name('api.v1.notulen.index');
    Route::post('/notulen', [NotulenController::class, 'store'])->name('api.v1.notulen.store');
    Route::put('/notulen/{notulen}', [NotulenController::class, 'update'])
        ->whereNumber('notulen')
        ->name('api.v1.notulen.update');
    Route::delete('/notulen/{notulen}', [NotulenController::class, 'destroy'])
        ->whereNumber('notulen')
        ->name('api.v1.notulen.destroy');
    Route::post('/notulen/{notulen}/promote', [NotulenController::class, 'promote'])
        ->whereNumber('notulen')
        ->name('api.v1.notulen.promote');

    Route::get('/pleno', [KeputusanPlenoController::class, 'index'])->name('api.v1.pleno.index');
    Route::post('/pleno', [KeputusanPlenoController::class, 'store'])->name('api.v1.pleno.store');
    Route::put('/pleno/{pleno}', [KeputusanPlenoController::class, 'update'])
        ->whereNumber('pleno')
        ->name('api.v1.pleno.update');
    Route::delete('/pleno/{pleno}', [KeputusanPlenoController::class, 'destroy'])
        ->whereNumber('pleno')
        ->name('api.v1.pleno.destroy');
    Route::post('/pleno/{pleno}/reopen', [KeputusanPlenoController::class, 'reopen'])
        ->whereNumber('pleno')
        ->name('api.v1.pleno.reopen');
    Route::post('/pleno/{pleno}/tindak-lanjut', [KeputusanPlenoController::class, 'tindakLanjut'])
        ->whereNumber('pleno')
        ->name('api.v1.pleno.tindak-lanjut');
    Route::post('/pleno/{pleno}/bukti', [KeputusanPlenoController::class, 'uploadBukti'])
        ->whereNumber('pleno')
        ->name('api.v1.pleno.bukti.store');
    Route::get('/pleno/{pleno}/bukti', [KeputusanPlenoController::class, 'downloadBukti'])
        ->whereNumber('pleno')
        ->name('api.v1.pleno.bukti.download');

    Route::get('/notulen/export-doc', [NotulenController::class, 'exportDoc'])
        ->name('api.v1.notulen.export-doc');
    Route::get('/pleno/export-doc', [KeputusanPlenoController::class, 'exportDoc'])
        ->name('api.v1.pleno.export-doc');

    Route::get('/reports/verifications', [ReportVerificationController::class, 'index'])
        ->name('api.v1.reports.verifications.index');
    Route::post('/reports/verifications', [ReportVerificationController::class, 'store'])
        ->name('api.v1.reports.verifications.store');
    Route::post('/reports/verifications/{verification}/revoke', [ReportVerificationController::class, 'revoke'])
        ->whereNumber('verification')
        ->name('api.v1.reports.verifications.revoke');

    Route::get('/system/backup/metadata', [BackupController::class, 'metadata'])
        ->name('api.v1.system.backup.metadata');
    Route::get('/system/backup', [BackupController::class, 'download'])
        ->name('api.v1.system.backup.download');
    Route::post('/system/restore', [BackupController::class, 'restore'])
        ->name('api.v1.system.restore');
});
