<?php

namespace App\Actions\Users;

use App\Actions\Audit\RecordAuditLogAction;
use App\Actions\Auth\VerifyMasterReauthAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Auth\VerifyMasterReauthData;
use App\Data\Users\CreateUserData;
use App\Data\Users\UserCreatedResultData;
use App\Enums\UserRole;
use App\Infrastructure\Security\TemporaryPasswordGenerator;
use App\Infrastructure\Security\UserPrivilegeGuard;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

final readonly class CreateUserAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private VerifyMasterReauthAction $verifyMasterReauth,
        private TemporaryPasswordGenerator $passwordGenerator,
        private UserPrivilegeGuard $privilegeGuard,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(CreateUserData $data): UserCreatedResultData
    {
        $temporaryPassword = $this->passwordGenerator->generate(16);

        $user = $this->transactions->run(function () use ($data, $temporaryPassword): User {
            if ($data->role !== UserRole::User) {
                $this->verifyMasterReauth->execute(new VerifyMasterReauthData(
                    actor: $data->actor,
                    password: $data->actorPassword,
                    totpCode: $data->actorTotpCode,
                    ipAddress: $data->ipAddress,
                    userAgent: $data->userAgent,
                ));
            }

            if ($data->role === UserRole::Admin && $data->isActive) {
                $this->privilegeGuard->assertSingleActiveAdminAvailable();
            }

            $created = User::create([
                'nip' => $data->nip,
                'nama_lengkap' => $data->namaLengkap,
                'jabatan' => $data->jabatan,
                'email' => strtolower(trim($data->email)),
                'password' => Hash::make($temporaryPassword),
                'role' => $data->role,
                'is_active' => $data->isActive,
                'must_change_password' => true,
                'password_changed_at' => null,
                'failed_login_attempts' => 0,
            ]);

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'user.created',
                actor: $data->actor,
                entityType: 'users',
                entityId: $created->id,
                newValues: [
                    'email' => $created->email,
                    'nama_lengkap' => $created->nama_lengkap,
                    'role' => $created->role->value,
                    'is_active' => $created->is_active,
                ],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $created;
        });

        return new UserCreatedResultData(
            user: $user,
            temporaryPassword: $temporaryPassword,
        );
    }
}
