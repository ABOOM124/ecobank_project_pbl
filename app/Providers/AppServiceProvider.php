<?php

namespace App\Providers;

use App\Models\Transaction;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Batasi percobaan login/registrasi agar endpoint /api/auth aman dari brute-force.
        RateLimiter::for('auth', function (Request $request): array {
            $email = Str::lower(trim((string) $request->input('email')));
            $identitas = hash('sha256', $request->ip().'|'.$email);

            return [
                Limit::perMinute(10)->by('auth-ip:'.$request->ip()),
                Limit::perMinute(5)->by('auth-identity:'.$identitas),
            ];
        });

        // Kirim jumlah setoran yang masih aktif ke semua halaman admin untuk badge navbar.
        View::composer([
            'admin.history',
            'admin.dashboard',
            'admin.prices',
            'admin.withdrawals',
            'admin.members',
            'ranking',
            'profile',
            'admin.transactions',
        ], function (ViewInstance $view): void {
            $user = auth()->user();
            $jumlahMenunggu = 0;

            if ($user?->isAdmin()) {
                $jumlahMenunggu = Transaction::query()
                    ->whereIn('status', ['pending', 'pickup_confirmed', 'weighing'])
                    ->count();
            }

            $view->with('pendingTransactionCount', $jumlahMenunggu);
        });
    }
}
