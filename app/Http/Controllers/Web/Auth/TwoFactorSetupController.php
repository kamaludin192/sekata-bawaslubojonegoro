<?php

namespace App\Http\Controllers\Web\Auth;

use App\Actions\Auth\ConfirmTwoFactorSetupAction;
use App\Actions\Auth\InitTwoFactorSetupAction;
use App\Data\Auth\ConfirmTwoFactorSetupData;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Http\Requests\Auth\ConfirmTwoFactorRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class TwoFactorSetupController extends Controller
{
    public function create(Request $request, InitTwoFactorSetupAction $initSetup): InertiaResponse|RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 401);

        $recoveryCodes = $request->session()->pull('two_factor_recovery_codes');
        if ($user->two_factor_confirmed_at !== null) {
            if (is_array($recoveryCodes) && $recoveryCodes !== []) {
                return Inertia::render('Auth/TwoFactorSetup', [
                    'qrSvg' => null,
                    'manualSecret' => null,
                    'recoveryCodes' => $recoveryCodes,
                ]);
            }

            return redirect()->route('dashboard');
        }

        $setupData = $initSetup->execute($user);

        return Inertia::render('Auth/TwoFactorSetup', [
            'qrSvg' => $setupData->qrSvg,
            'manualSecret' => $setupData->secret,
            'recoveryCodes' => null,
        ]);
    }

    public function store(ConfirmTwoFactorRequest $request, ConfirmTwoFactorSetupAction $confirmSetup): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 401);

        $result = $confirmSetup->execute(new ConfirmTwoFactorSetupData(
            user: $user,
            code: (string) $request->string('code'),
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        $request->session()->regenerate();
        $request->session()->put(EnsureTwoFactorVerified::SESSION_KEY, $result->user->id);
        $request->session()->put('two_factor_recovery_codes', $result->recoveryCodes);

        return redirect()->route('two-factor.setup');
    }
}
