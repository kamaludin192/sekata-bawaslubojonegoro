<?php

namespace App\Console\Commands;

use App\Actions\Auth\ResetUserTwoFactorAction;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ResetUserTwoFactorCommand extends Command
{
    protected $signature = 'sekata:reset-2fa {email : Email akun yang perlu pemulihan 2FA darurat}';

    protected $description = 'Pemulihan darurat CLI: hapus secret 2FA, recovery codes, step anti-replay, dan cabut semua sesi aktif pengguna';

    public function handle(ResetUserTwoFactorAction $resetUserTwoFactor): int
    {
        $email = (string) $this->argument('email');

        try {
            $user = $resetUserTwoFactor->execute(email: $email);
        } catch (ModelNotFoundException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("2FA dan seluruh sesi aktif untuk [{$user->email}] berhasil direset.");

        return self::SUCCESS;
    }
}
