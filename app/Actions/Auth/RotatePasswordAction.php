<?php

namespace App\Actions\Auth;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\ClockInterface;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Auth\RotatePasswordData;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final readonly class RotatePasswordAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private ClockInterface $clock,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(RotatePasswordData $data): User
    {
        $user = $data->user;

        if (! Hash::check($data->currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Kata sandi saat ini tidak sesuai.',
            ]);
        }

        if (Hash::check($data->newPassword, $user->password)) {
            throw ValidationException::withMessages([
                'password' => 'Kata sandi baru wajib berbeda dari kata sandi sebelumnya.',
            ]);
        }

        if (! $this->meetsComplexityPolicy($data->newPassword)) {
            throw ValidationException::withMessages([
                'password' => 'Kata sandi baru minimal 12 karakter dan wajib memuat huruf besar, huruf kecil, angka, serta simbol.',
            ]);
        }

        return $this->transactions->run(function () use ($user, $data): User {
            $user->forceFill([
                'password' => Hash::make($data->newPassword),
                'must_change_password' => false,
                'password_changed_at' => $this->clock->now(),
            ])->save();

            $revokedSessions = DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $data->currentSessionId)
                ->delete();

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'auth.password_rotated',
                actor: $user,
                entityType: 'users',
                entityId: $user->id,
                newValues: ['revoked_other_sessions' => $revokedSessions],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $user->refresh();
        });
    }

    private function meetsComplexityPolicy(string $password): bool
    {
        return strlen($password) >= 12
            && preg_match('/[A-Z]/', $password) === 1
            && preg_match('/[a-z]/', $password) === 1
            && preg_match('/\d/', $password) === 1
            && preg_match('/[^A-Za-z0-9]/', $password) === 1;
    }
}
