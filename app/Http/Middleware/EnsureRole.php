<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan pengguna sudah login dan memiliki peran yang sesuai (`admin` atau `pengguna`).
 * Mendukung request halaman Blade (redirect) maupun request API JSON (401/403).
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return $request->expectsJson()
                ? response()->json(['error' => 'Silakan masuk ke akun EcoBank terlebih dahulu.'], 401)
                : redirect()->route('login');
        }

        if ($roles !== [] && ! in_array($user->peran, $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Akses tidak diizinkan.'], 403);
            }

            return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'user.home');
        }

        return $next($request);
    }
}
