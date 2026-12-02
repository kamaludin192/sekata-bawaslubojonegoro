<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureTwoFactorVerified
{
    public const SESSION_KEY = 'sekata_2fa_verified_user_id';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        $isVerified = $request->hasSession()
            && $request->session()->get(self::SESSION_KEY) === $user->id;

        if ($isVerified) {
            return $next($request);
        }

        if ($request->routeIs(
            'two-factor.setup',
            'two-factor.setup.confirm',
            'two-factor.challenge',
            'two-factor.challenge.store',
            'logout',
        )) {
            return $next($request);
        }

        $needsSetup = $user->two_factor_confirmed_at === null || empty($user->two_factor_secret);
        $targetRoute = $needsSetup ? 'two-factor.setup' : 'two-factor.challenge';

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'message' => 'Autentikasi dua langkah (2FA TOTP) diperlukan untuk mengakses layanan ini.',
                'code' => 'TWO_FACTOR_REQUIRED',
                'redirect_to' => route($targetRoute, absolute: false),
            ], 403);
        }

        return redirect()->route($targetRoute);
    }
}
