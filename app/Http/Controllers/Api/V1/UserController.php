<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Users\CreateUserAction;
use App\Actions\Users\ResetUserSecurityAction;
use App\Actions\Users\ToggleUserActiveAction;
use App\Actions\Users\UpdateUserAction;
use App\Data\Users\CreateUserData;
use App\Data\Users\ResetUserSecurityData;
use App\Data\Users\ToggleUserActiveData;
use App\Data\Users\UpdateUserData;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ResetUserSecurityRequest;
use App\Http\Requests\Api\V1\StoreUserRequest;
use App\Http\Requests\Api\V1\ToggleUserActiveRequest;
use App\Http\Requests\Api\V1\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        $users = User::query()
            ->orderByRaw("CASE role WHEN 'Master' THEN 1 WHEN 'Admin' THEN 2 ELSE 3 END")
            ->orderBy('nama_lengkap')
            ->get();

        return UserResource::collection($users);
    }

    public function store(StoreUserRequest $request, CreateUserAction $createUser): JsonResponse
    {
        $targetRole = UserRole::from((string) $request->string('role'));
        Gate::authorize('create', [User::class, $targetRole]);

        /** @var User $actor */
        $actor = $request->user();

        $result = $createUser->execute(new CreateUserData(
            actor: $actor,
            email: (string) $request->string('email'),
            namaLengkap: (string) $request->string('nama_lengkap'),
            jabatan: (string) ($request->input('jabatan') ?: 'Staf Pelaksana'),
            nip: $request->input('nip') !== null ? (string) $request->input('nip') : null,
            role: $targetRole,
            isActive: $request->boolean('is_active', true),
            actorPassword: $request->input('actor_password') !== null ? (string) $request->input('actor_password') : null,
            actorTotpCode: $request->input('actor_totp_code') !== null ? (string) $request->input('actor_totp_code') : null,
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        return response()->json([
            'message' => 'Akun pengguna berhasil dibuat. Salin sandi sementara dan serahkan secara internal.',
            'data' => [
                'user' => new UserResource($result->user),
                'temporary_password' => $result->temporaryPassword,
            ],
        ], 201);
    }

    public function update(UpdateUserRequest $request, User $user, UpdateUserAction $updateUser): JsonResponse
    {
        $newRole = UserRole::from((string) $request->string('role'));
        Gate::authorize('update', [$user, $newRole]);

        /** @var User $actor */
        $actor = $request->user();

        $updated = $updateUser->execute(new UpdateUserData(
            actor: $actor,
            target: $user,
            namaLengkap: (string) $request->string('nama_lengkap'),
            jabatan: (string) $request->string('jabatan'),
            nip: $request->input('nip') !== null ? (string) $request->input('nip') : null,
            role: $newRole,
            isActive: $request->boolean('is_active'),
            actorPassword: $request->input('actor_password') !== null ? (string) $request->input('actor_password') : null,
            actorTotpCode: $request->input('actor_totp_code') !== null ? (string) $request->input('actor_totp_code') : null,
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        return response()->json([
            'message' => 'Profil pengguna berhasil diperbarui.',
            'data' => new UserResource($updated),
        ]);
    }

    public function toggleActive(
        ToggleUserActiveRequest $request,
        User $user,
        ToggleUserActiveAction $toggleActive,
    ): JsonResponse {
        Gate::authorize('toggleActive', $user);

        /** @var User $actor */
        $actor = $request->user();

        $updated = $toggleActive->execute(new ToggleUserActiveData(
            actor: $actor,
            target: $user,
            isActive: $request->boolean('is_active'),
            actorPassword: $request->input('actor_password') !== null ? (string) $request->input('actor_password') : null,
            actorTotpCode: $request->input('actor_totp_code') !== null ? (string) $request->input('actor_totp_code') : null,
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        return response()->json([
            'message' => $updated->is_active ? 'Akun berhasil diaktifkan.' : 'Akun berhasil dinonaktifkan dan sesi dicabut.',
            'data' => new UserResource($updated),
        ]);
    }

    public function resetSecurity(
        ResetUserSecurityRequest $request,
        User $user,
        ResetUserSecurityAction $resetSecurity,
    ): JsonResponse {
        Gate::authorize('resetSecurity', $user);

        /** @var User $actor */
        $actor = $request->user();

        $result = $resetSecurity->execute(new ResetUserSecurityData(
            actor: $actor,
            target: $user,
            actorPassword: $request->input('actor_password') !== null ? (string) $request->input('actor_password') : null,
            actorTotpCode: $request->input('actor_totp_code') !== null ? (string) $request->input('actor_totp_code') : null,
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        return response()->json([
            'message' => 'Sandi sementara berhasil dibuat. Salin dan serahkan secara internal.',
            'data' => [
                'user' => new UserResource($result->user),
                'temporary_password' => $result->temporaryPassword,
            ],
        ]);
    }
}
