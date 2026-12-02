<?php

namespace App\Actions\Users;

use App\Actions\Audit\RecordAuditLogAction;
use App\Actions\Auth\VerifyMasterReauthAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Auth\VerifyMasterReauthData;
use App\Data\Users\ToggleUserActiveData;
use App\Enums\UserRole;
use App\Infrastructure\Security\UserPrivilegeGuard;
use App\Models\User;

final readonly class ToggleUserActiveAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private VerifyMasterReauthAction $verifyMasterReauth,
        private UserPrivilegeGuard $privilegeGuard,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(ToggleUserActiveData $data): User
    {
        return $this->transactions->run(function () use ($data): User {
            $target = User::query()->findOrFail($data->target->id);

            if ($target->role !== UserRole::User) {
                $this->verifyMasterReauth->execute(new VerifyMasterReauthData(
                    actor: $data->actor,
                    password: $data->actorPassword,
                    totpCode: $data->actorTotpCode,
                    ipAddress: $data->ipAddress,
                    userAgent: $data->userAgent,
                ));
            }

            if ($target->role === UserRole::Master && $target->is_active && ! $data->isActive) {
                $this->privilegeGuard->assertAnotherActiveMasterExists($target->id);
            }

            if ($target->role === UserRole::Admin && $data->isActive) {
                $this->privilegeGuard->assertSingleActiveAdminAvailable($target->id);
            }

            $beforeActive = $target->is_active;

            $target->update(['is_active' => $data->isActive]);

            $revokedSessions = 0;
            if (! $data->isActive) {
                $revokedSessions = $this->privilegeGuard->revokeAllSessions($target->id);
            }

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'user.toggled_active',
                actor: $data->actor,
                entityType: 'users',
                entityId: $target->id,
                oldValues: ['is_active' => $beforeActive],
                newValues: [
                    'is_active' => $data->isActive,
                    'revoked_sessions' => $revokedSessions,
                ],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $target->refresh();
        });
    }
}
