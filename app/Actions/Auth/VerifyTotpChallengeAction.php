<?php

namespace App\Actions\Auth;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\ClockInterface;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Auth\VerifyTotpChallengeData;
use App\Infrastructure\Security\TotpAuthenticator;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final readonly class VerifyTotpChallengeAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private TotpAuthenticator $totp,
        private ClockInterface $clock,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(VerifyTotpChallengeData $data): User
    {
        $normalizedInput = strtoupper(preg_replace('/\s+/', '', trim($data->code)) ?? '');

        return $this->transactions->run(function () use ($data, $normalizedInput): User {
            /** @var User $user */
            $user = User::query()->findOrFail($data->user->id);

            $secret = $user->two_factor_secret;
            if (! is_string($secret) || $secret === '' || $user->two_factor_confirmed_at === null) {
                throw ValidationException::withMessages([
                    'code' => 'Autentikasi dua langkah (2FA) belum diaktifkan.',
                ]);
            }

            if (preg_match('/^\d{6}$/', $normalizedInput) === 1) {
                return $this->verifyTotpStep($user, $secret, $normalizedInput, $data);
            }

            return $this->verifyRecoveryCode($user, $normalizedInput, $data);
        });
    }

    private function verifyTotpStep(User $user, string $secret, string $code, VerifyTotpChallengeData $data): User
    {
        $matchedStep = $this->totp->verifyWithTolerance($secret, $code, 1);
        if ($matchedStep === null) {
            throw ValidationException::withMessages([
                'code' => 'Kode autentikator 6 digit tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        if ($user->last_totp_step !== null && $matchedStep <= $user->last_totp_step) {
            throw ValidationException::withMessages([
                'code' => 'Kode TOTP sudah digunakan pada jendela waktu 30 detik yang sama. Tunggu kode berikutnya.',
            ]);
        }

        $user->forceFill([
            'last_totp_step' => $matchedStep,
            'last_login' => $this->clock->now(),
        ])->save();

        $this->recordAuditLog->execute(new AuditLogEntryData(
            action: 'auth.2fa_challenge_passed',
            actor: $user,
            entityType: 'users',
            entityId: $user->id,
            newValues: ['method' => 'totp', 'step' => $matchedStep],
            ipAddress: $data->ipAddress,
            userAgent: $data->userAgent,
        ));

        return $user->refresh();
    }

    private function verifyRecoveryCode(User $user, string $normalizedCode, VerifyTotpChallengeData $data): User
    {
        $storedHashes = $user->two_factor_recovery_codes ?? [];
        if (! is_array($storedHashes) || $storedHashes === []) {
            throw ValidationException::withMessages([
                'code' => 'Tidak ada Recovery Code tersisa pada akun ini.',
            ]);
        }

        $matchedIndex = null;
        foreach ($storedHashes as $index => $hash) {
            if (is_string($hash) && Hash::check($normalizedCode, $hash)) {
                $matchedIndex = $index;
                break;
            }
        }

        if ($matchedIndex === null) {
            throw ValidationException::withMessages([
                'code' => 'Kode pemulihan (Recovery Code) tidak valid atau sudah pernah dipakai.',
            ]);
        }

        unset($storedHashes[$matchedIndex]);
        $remaining = array_values($storedHashes);

        $user->forceFill([
            'two_factor_recovery_codes' => $remaining,
            'last_login' => $this->clock->now(),
        ])->save();

        $this->recordAuditLog->execute(new AuditLogEntryData(
            action: 'auth.2fa_recovery_used',
            actor: $user,
            entityType: 'users',
            entityId: $user->id,
            newValues: ['remaining_recovery_codes' => count($remaining)],
            ipAddress: $data->ipAddress,
            userAgent: $data->userAgent,
        ));

        return $user->refresh();
    }
}
