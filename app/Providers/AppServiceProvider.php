<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('auth', function (Request $request): array {
            $email = Str::lower(trim((string) $request->input('email')));
            $identity = hash('sha256', $request->ip().'|'.$email);

            return [
                Limit::perMinute(10)->by('auth-ip:'.$request->ip()),
                Limit::perMinute(5)->by('auth-identity:'.$identity),
            ];
        });

        View::composer([
            'admin_riwayat',
            'dashboard_bank_sampah',
            'listing_limbah_sampah',
            'pengguna',
            'peringkat',
            'profil',
            'transaksi',
        ], function (ViewInstance $view): void {
            $user = auth()->user();
            $pendingTransactionCount = 0;

            if ($user?->role === 'admin') {
                $pendingTransactionCount = (int) DB::table('Transaksi')
                    ->whereIn('status', ['pending', 'pickup_confirmed', 'weighing'])
                    ->selectRaw('COUNT(DISTINCT COALESCE(request_group_code, transaction_code)) AS aggregate')
                    ->value('aggregate');
            }

            $view->with('pendingTransactionCount', $pendingTransactionCount);
        });
    }
}
