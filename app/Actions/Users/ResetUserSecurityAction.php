<?php

namespace App\Actions\Users;

use App\Actions\Audit\RecordAuditLogAction;
use App\Actions\Auth\VerifyMasterReauthAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Auth\VerifyMasterReauthData;
use App\Data\Users\ResetUserSecurityData;
use App\Data\Users\UserSecurityResetResultData;
use App\Enums\UserRole;
use App\Infrastructure\Security\TemporaryPasswordGenerator;
use App\Infrastructure\Security\UserPrivilegeGuard;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

final readonly class ResetUserSecurityAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private VerifyMasterReauthAction $verifyMasterReauth,
        private TemporaryPasswordGenerator $passwordGenerator,
        private UserPrivilegeGuard $privilegeGuard,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(ResetUserSecurityData $data): UserSecurityResetResultData
    {
        $temporaryPassword = $this->passwordGenerator->generate(16);

        $target = $this->transactions->run(function () use ($data, $temporaryPassword): User {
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

            $target->forceFill([
                'password' => Hash::make($temporaryPassword),
                'must_change_password' => true,
                'password_changed_at' => null,
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
                'last_totp_step' => null,
                'failed_login_attempts' => 0,
                'locked_until' => null,
            ])->save();

            $revokedSessions = $this->privilegeGuard->revokeAllSessions($target->id);

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'user.reset_security',
                actor: $data->actor,
                entityType: 'users',
                entityId: $target->id,
                newValues: [
                    'target_email' => $target->email,
                    'must_change_password' => true,
                    'two_factor_cleared' => true,
                    'revoked_sessions' => $revokedSessions,
                ],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $target->refresh();
        });

        return new UserSecurityResetResultData(
            user: $target,
            temporaryPassword: $temporaryPassword,
        );
    }
}
