<?php

namespace App\Actions\Auth;

use App\Contracts\QrRendererInterface;
use App\Data\Auth\TwoFactorSetupData;
use App\Infrastructure\Security\TotpAuthenticator;
use App\Models\User;

final readonly class InitTwoFactorSetupAction
{
    public function __construct(
        private TotpAuthenticator $totp,
        private QrRendererInterface $qrRenderer,
    ) {}

    public function execute(User $user): TwoFactorSetupData
    {
        $secret = ($user->two_factor_secret !== null && $user->two_factor_confirmed_at === null)
            ? (string) $user->two_factor_secret
            : $this->totp->generateSecret();

        if ($user->two_factor_secret !== $secret) {
            $user->forceFill([
                'two_factor_secret' => $secret,
                'two_factor_confirmed_at' => null,
                'two_factor_recovery_codes' => null,
            ])->save();
        }

        $uri = $this->totp->buildOtpAuthUri(
            issuer: 'SEKATA Bawaslu Bojonegoro',
            accountEmail: $user->email,
            secret: $secret,
        );

        return new TwoFactorSetupData(
            secret: $secret,
            otpAuthUri: $uri,
            qrSvg: $this->qrRenderer->renderSvg($uri),
        );
    }
}
