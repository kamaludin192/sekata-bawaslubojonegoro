<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_active) {
            Auth::guard('web')->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'Akun Anda berstatus nonaktif. Hubungi Pimpinan atau Administrator.',
                    'code' => 'USER_INACTIVE',
                ], 403);
            }

            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Akun Anda berstatus nonaktif. Hubungi Pimpinan atau Administrator.']);
        }

        return $next($request);
    }
}
