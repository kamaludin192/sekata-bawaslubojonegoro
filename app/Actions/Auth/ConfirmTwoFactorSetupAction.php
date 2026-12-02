<?php

namespace App\Actions\Auth;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\ClockInterface;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Auth\ConfirmTwoFactorSetupData;
use App\Data\Auth\ConfirmTwoFactorSetupResultData;
use App\Infrastructure\Security\TotpAuthenticator;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final readonly class ConfirmTwoFactorSetupAction
{
    private const RECOVERY_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const RECOVERY_CODE_COUNT = 8;

    public function __construct(
        private TransactionRunnerInterface $transactions,
        private TotpAuthenticator $totp,
        private ClockInterface $clock,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(ConfirmTwoFactorSetupData $data): ConfirmTwoFactorSetupResultData
    {
        $user = $data->user;
        $secret = $user->two_factor_secret;

        if (! is_string($secret) || $secret === '') {
            throw ValidationException::withMessages([
                'code' => 'Sesi inisialisasi 2FA belum dibuat. Muat ulang halaman setup.',
            ]);
        }

        if ($user->two_factor_confirmed_at !== null) {
            throw ValidationException::withMessages([
                'code' => 'Autentikasi 2FA akun ini sudah aktif.',
            ]);
        }

        $matchedStep = $this->totp->verifyWithTolerance($secret, $data->code, 1);
        if ($matchedStep === null) {
            throw ValidationException::withMessages([
                'code' => 'Kode TOTP 6 digit tidak valid. Periksa waktu perangkat Authenticator Anda.',
            ]);
        }

        $plainCodes = $this->generateRecoveryCodes();
        $hashedCodes = array_map(
            static fn (string $code): string => Hash::make($code),
            $plainCodes,
        );

        $updatedUser = $this->transactions->run(function () use ($user, $matchedStep, $hashedCodes, $data): User {
            $now = $this->clock->now();

            $user->forceFill([
                'two_factor_recovery_codes' => $hashedCodes,
                'two_factor_confirmed_at' => $now,
                'last_totp_step' => $matchedStep,
                'last_login' => $now,
            ])->save();

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'auth.2fa_enabled',
                actor: $user,
                entityType: 'users',
                entityId: $user->id,
                newValues: ['recovery_codes_generated' => count($hashedCodes)],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $user->refresh();
        });

        return new ConfirmTwoFactorSetupResultData(
            user: $updatedUser,
            recoveryCodes: $plainCodes,
        );
    }

    /**
     * @return list<string>
     */
    private function generateRecoveryCodes(): array
    {
        $codes = [];
        $maxIndex = strlen(self::RECOVERY_ALPHABET) - 1;

        for ($i = 0; $i < self::RECOVERY_CODE_COUNT; $i++) {
            $left = '';
            $right = '';
            for ($c = 0; $c < 4; $c++) {
                $left .= self::RECOVERY_ALPHABET[random_int(0, $maxIndex)];
                $right .= self::RECOVERY_ALPHABET[random_int(0, $maxIndex)];
            }
            $codes[] = "{$left}-{$right}";
        }

        return $codes;
    }
}
