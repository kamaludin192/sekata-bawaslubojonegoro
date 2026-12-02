<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->must_change_password) {
            if ($request->routeIs('password.change', 'password.change.store', 'logout')) {
                return $next($request);
            }

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'Anda wajib mengganti kata sandi awal sebelum mengakses sistem.',
                    'code' => 'PASSWORD_CHANGE_REQUIRED',
                ], 403);
            }

            return redirect()->route('password.change');
        }

        return $next($request);
    }
}
