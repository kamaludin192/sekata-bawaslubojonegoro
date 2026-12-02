<?php

namespace App\Actions\Auth;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Auth\LogoutOtherDevicesData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final readonly class LogoutOtherDevicesAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(LogoutOtherDevicesData $data): int
    {
        if (! Hash::check($data->currentPassword, $data->user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Kata sandi konfirmasi tidak sesuai.',
            ]);
        }

        return $this->transactions->run(function () use ($data): int {
            $revoked = DB::table('sessions')
                ->where('user_id', $data->user->id)
                ->where('id', '!=', $data->currentSessionId)
                ->delete();

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'auth.sessions_logout_others',
                actor: $data->user,
                entityType: 'users',
                entityId: $data->user->id,
                newValues: ['revoked_sessions' => $revoked],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $revoked;
        });
    }
}
