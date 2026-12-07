<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan pengguna sudah login dan memiliki peran yang sesuai (`admin` atau `pengguna`).
 */
class EnsureRole
{
    /**
     * Memeriksa sesi autentikasi dan mencocokkan peran pengguna dengan daftar `$roles` yang diizinkan.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Tolak jika pengguna belum login dan arahkan ke halaman masuk.
        if (! $user) {
            return redirect()->route('login');
        }

        // Tolak jika peran pengguna tidak termasuk dalam daftar peran yang diizinkan pada route.
        if ($roles !== [] && ! in_array($user->peran, $roles, true)) {
            if ($user->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->route('user.home');
        }

        return $next($request);
    }
}
