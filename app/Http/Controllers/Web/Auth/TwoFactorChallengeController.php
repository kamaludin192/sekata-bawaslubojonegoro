<?php

namespace App\Http\Controllers\Web\Auth;

use App\Actions\Auth\VerifyTotpChallengeAction;
use App\Data\Auth\VerifyTotpChallengeData;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Http\Requests\Auth\VerifyTwoFactorChallengeRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class TwoFactorChallengeController extends Controller
{
    public function create(Request $request): InertiaResponse|RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 401);

        if ($user->two_factor_confirmed_at === null) {
            return redirect()->route('two-factor.setup');
        }

        if ($request->session()->get(EnsureTwoFactorVerified::SESSION_KEY) === $user->id) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('Auth/TwoFactorChallenge');
    }

    public function store(VerifyTwoFactorChallengeRequest $request, VerifyTotpChallengeAction $verifyChallenge): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 401);

        $verifiedUser = $verifyChallenge->execute(new VerifyTotpChallengeData(
            user: $user,
            code: (string) $request->string('code'),
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        $request->session()->regenerate();
        $request->session()->put(EnsureTwoFactorVerified::SESSION_KEY, $verifiedUser->id);

        return redirect()->intended(route('dashboard'));
    }
}
