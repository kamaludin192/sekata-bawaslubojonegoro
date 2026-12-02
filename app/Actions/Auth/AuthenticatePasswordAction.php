<?php

namespace App\Actions\Auth;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Auth\AuthenticatePasswordData;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final readonly class AuthenticatePasswordAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(AuthenticatePasswordData $data): User
    {
        $email = strtolower(trim($data->email));
        $user = User::query()->where('email', $email)->first();

        if ($user === null || ! $user->is_active || ! Hash::check($data->password, $user->password)) {
            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'auth.login_failed',
                actor: $user,
                entityType: 'users',
                entityId: $user?->id,
                newValues: ['email' => $email, 'reason' => $user === null ? 'unknown_email' : (! $user->is_active ? 'inactive' : 'invalid_password')],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
                fallbackEmail: $email,
                fallbackRole: 'Guest',
            ));

            throw ValidationException::withMessages([
                'email' => 'Kredensial tidak valid atau akun dinonaktifkan.',
            ]);
        }

        return $this->transactions->run(function () use ($user, $data): User {
            $user->forceFill([
                'failed_login_attempts' => 0,
                'locked_until' => null,
            ])->save();

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'auth.login_password_verified',
                actor: $user,
                entityType: 'users',
                entityId: $user->id,
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $user;
        });
    }
}
