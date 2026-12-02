<?php

namespace App\Actions\Users;

use App\Actions\Audit\RecordAuditLogAction;
use App\Actions\Auth\VerifyMasterReauthAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Auth\VerifyMasterReauthData;
use App\Data\Users\UpdateUserData;
use App\Enums\UserRole;
use App\Infrastructure\Security\UserPrivilegeGuard;
use App\Models\User;

final readonly class UpdateUserAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private VerifyMasterReauthAction $verifyMasterReauth,
        private UserPrivilegeGuard $privilegeGuard,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(UpdateUserData $data): User
    {
        return $this->transactions->run(function () use ($data): User {
            $target = User::query()->findOrFail($data->target->id);
            $touchesPrivileged = $target->role !== UserRole::User || $data->role !== UserRole::User;

            if ($touchesPrivileged) {
                $this->verifyMasterReauth->execute(new VerifyMasterReauthData(
                    actor: $data->actor,
                    password: $data->actorPassword,
                    totpCode: $data->actorTotpCode,
                    ipAddress: $data->ipAddress,
                    userAgent: $data->userAgent,
                ));
            }

            if ($target->role === UserRole::Master && $target->is_active && ($data->role !== UserRole::Master || ! $data->isActive)) {
                $this->privilegeGuard->assertAnotherActiveMasterExists($target->id);
            }

            if ($data->role === UserRole::Admin && $data->isActive) {
                $this->privilegeGuard->assertSingleActiveAdminAvailable($target->id);
            }

            $before = [
                'nip' => $target->nip,
                'nama_lengkap' => $target->nama_lengkap,
                'jabatan' => $target->jabatan,
                'role' => $target->role->value,
                'is_active' => $target->is_active,
            ];

            $target->update([
                'nip' => $data->nip,
                'nama_lengkap' => $data->namaLengkap,
                'jabatan' => $data->jabatan,
                'role' => $data->role,
                'is_active' => $data->isActive,
            ]);

            if (! $data->isActive || $before['role'] !== $data->role->value) {
                $this->privilegeGuard->revokeAllSessions($target->id);
            }

            $target->refresh();

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'user.updated',
                actor: $data->actor,
                entityType: 'users',
                entityId: $target->id,
                oldValues: $before,
                newValues: [
                    'nip' => $target->nip,
                    'nama_lengkap' => $target->nama_lengkap,
                    'jabatan' => $target->jabatan,
                    'role' => $target->role->value,
                    'is_active' => $target->is_active,
                ],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $target;
        });
    }
}
