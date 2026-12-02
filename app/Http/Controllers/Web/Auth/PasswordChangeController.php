<?php

namespace App\Http\Controllers\Web\Auth;

use App\Actions\Auth\RotatePasswordAction;
use App\Data\Auth\RotatePasswordData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RotatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PasswordChangeController extends Controller
{
    public function create(Request $request): InertiaResponse|RedirectResponse
    {
        $user = $request->user();

        if ($user !== null && ! $user->must_change_password) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('Auth/ChangePassword', [
            'mustChangePassword' => true,
        ]);
    }

    public function store(RotatePasswordRequest $request, RotatePasswordAction $rotatePassword): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 401);

        $updatedUser = $rotatePassword->execute(new RotatePasswordData(
            user: $user,
            currentPassword: (string) $request->string('current_password'),
            newPassword: (string) $request->string('password'),
            currentSessionId: $request->session()->getId(),
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        Auth::guard('web')->setUser($updatedUser);

        if ($request->session()->get(\App\Http\Middleware\EnsureTwoFactorVerified::SESSION_KEY) !== $updatedUser->id) {
            $nextRoute = ($updatedUser->two_factor_confirmed_at === null || empty($updatedUser->two_factor_secret))
                ? 'two-factor.setup'
                : 'two-factor.challenge';

            return redirect()->route($nextRoute);
        }

        return redirect()->route('dashboard');
    }
}
