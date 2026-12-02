<?php

namespace App\Http\Controllers\Web\Auth;

use App\Actions\Audit\RecordAuditLogAction;
use App\Actions\Auth\AuthenticatePasswordAction;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Auth\AuthenticatePasswordData;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class LoginController extends Controller
{
    public function create(): InertiaResponse
    {
        return Inertia::render('Auth/Login', [
            'appName' => config('app.name', 'SEKATA'),
        ]);
    }

    public function store(LoginRequest $request, AuthenticatePasswordAction $authenticate): RedirectResponse
    {
        $user = $authenticate->execute(new AuthenticatePasswordData(
            email: (string) $request->string('email'),
            password: (string) $request->string('password'),
            ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
            userAgent: $request->userAgent(),
        ));

        RateLimiter::clear('login-email-ip|'.strtolower($user->email).'|'.($request->ip() ?? 'unknown'));

        Auth::guard('web')->login($user, false);
        $request->session()->regenerate();
        $request->session()->forget(EnsureTwoFactorVerified::SESSION_KEY);

        if ($user->must_change_password) {
            return redirect()->route('password.change');
        }

        if ($user->two_factor_confirmed_at === null || empty($user->two_factor_secret)) {
            return redirect()->route('two-factor.setup');
        }

        return redirect()->route('two-factor.challenge');
    }

    public function destroy(Request $request, RecordAuditLogAction $recordAuditLog): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            $recordAuditLog->execute(new AuditLogEntryData(
                action: 'auth.logout',
                actor: $user,
                entityType: 'users',
                entityId: $user->id,
                ipAddress: (string) ($request->ip() ?? '127.0.0.1'),
                userAgent: $request->userAgent(),
            ));
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
