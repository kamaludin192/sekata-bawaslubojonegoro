<?php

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
});
