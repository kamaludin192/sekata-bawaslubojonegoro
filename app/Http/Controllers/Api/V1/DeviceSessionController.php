<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Auth\LogoutOtherDevicesAction;
use App\Data\Auth\LogoutOtherDevicesData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LogoutOtherDevicesRequest;
use App\Http\Resources\DeviceSessionResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class DeviceSessionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        $sessions = DB::table('sessions')
            ->select(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get();

        return DeviceSessionResource::collection($sessions);
    }

    public function logoutOthers(
        LogoutOtherDevicesRequest $request,
        LogoutOtherDevicesAction $logoutOtherDevices,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $revoked = $logoutOtherDevices->execute(new LogoutOtherDevicesData(
            user: $user,
            currentPassword: (string) $request->string('current_password'),
            currentSessionId: $request->session()->getId(),
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        return response()->json([
            'message' => 'Seluruh sesi perangkat lain berhasil dihentikan.',
            'data' => [
                'revoked_sessions' => $revoked,
            ],
        ]);
    }
}
