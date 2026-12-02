<?php

namespace App\Actions\Auth;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final readonly class ResetUserTwoFactorAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(
        string $email,
        ?User $actor = null,
        string $ipAddress = 'cli',
        ?string $userAgent = null,
    ): User {
        $normalizedEmail = strtolower(trim($email));

        return $this->transactions->run(function () use ($normalizedEmail, $actor, $ipAddress, $userAgent): User {
            $target = User::query()->where('email', $normalizedEmail)->first();

            if ($target === null) {
                throw new ModelNotFoundException("Pengguna dengan email [{$normalizedEmail}] tidak ditemukan.");
            }

            $hadTwoFactor = $target->two_factor_secret !== null || $target->two_factor_confirmed_at !== null;

            $target->forceFill([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
                'last_totp_step' => null,
            ])->save();

            $revokedSessions = DB::table('sessions')
                ->where('user_id', $target->id)
                ->delete();

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'auth.reset_2fa',
                actor: $actor,
                entityType: 'users',
                entityId: $target->id,
                oldValues: [
                    'had_two_factor' => $hadTwoFactor,
                    'revoked_sessions' => $revokedSessions,
                ],
                newValues: [
                    'two_factor_enabled' => false,
                ],
                ipAddress: $ipAddress,
                userAgent: $userAgent,
            ));

            return $target->refresh();
        });
    }
}
