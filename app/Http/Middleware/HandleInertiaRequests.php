<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default across Inertia CSR responses.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $isMaster = $user !== null && $user->role === UserRole::Master;
        $isAdmin = $user !== null && $user->role === UserRole::Admin;
        $isElevated = $isMaster || $isAdmin;

        return [
            ...parent::share($request),
            'app' => [
                'name' => config('app.name', 'SEKATA'),
                'sessionLifetimeMinutes' => (int) config('session.lifetime', 60),
            ],
            'auth' => [
                'user' => $user === null ? null : [
                    'id' => $user->id,
                    'nama_lengkap' => $user->nama_lengkap,
                    'jabatan' => $user->jabatan,
                    'email' => $user->email,
                    'role' => $user->role->value,
                    'must_change_password' => $user->must_change_password,
                    'two_factor_confirmed' => $user->two_factor_confirmed_at !== null,
                ],
            ],
            'permissions' => [
                'canManageData' => $isElevated,
                'canManageTahunAnggaran' => $isElevated,
                'canViewUsers' => $isElevated,
                'canManageMasterOrAdminUsers' => $isMaster,
                'canViewAuditLogs' => $isElevated,
                'canViewSensitiveAuditLogs' => $isMaster,
            ],
        ];
    }
}
