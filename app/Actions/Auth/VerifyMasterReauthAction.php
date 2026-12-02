<?php

namespace App\Actions\Auth;

use App\Data\Auth\VerifyMasterReauthData;
use App\Data\Auth\VerifyTotpChallengeData;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final readonly class VerifyMasterReauthAction
{
    public function __construct(
        private VerifyTotpChallengeAction $verifyTotp,
    ) {}

    public function execute(VerifyMasterReauthData $data): User
    {
        $actor = $data->actor;

        if ($actor->role !== UserRole::Master || ! $actor->is_active) {
            throw ValidationException::withMessages([
                'actor_password' => 'Aksi sensitif ini memerlukan konfirmasi ulang oleh akun Master aktif.',
            ]);
        }

        if (! is_string($data->password) || $data->password === '' || ! Hash::check($data->password, $actor->password)) {
            throw ValidationException::withMessages([
                'actor_password' => 'Kata sandi konfirmasi ulang Master tidak sesuai.',
            ]);
        }

        if (! is_string($data->totpCode) || trim($data->totpCode) === '') {
            throw ValidationException::withMessages([
                'actor_totp_code' => 'Kode TOTP konfirmasi ulang Master wajib diisi.',
            ]);
        }

        try {
            return $this->verifyTotp->execute(new VerifyTotpChallengeData(
                user: $actor,
                code: $data->totpCode,
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));
        } catch (ValidationException $e) {
            throw ValidationException::withMessages([
                'actor_totp_code' => $e->errors()['code'] ?? ['Kode TOTP konfirmasi ulang Master tidak valid.'],
            ]);
        }
    }
}
