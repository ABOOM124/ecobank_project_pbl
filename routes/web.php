<?php

/**
 * Definisi seluruh rute web (halaman Blade) dan endpoint API JSON EcoBank.
 * Menggunakan middleware `auth` untuk proteksi login dan `role:<peran>` untuk pembatasan akses admin/pengguna.
 */

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\WasteTypeController;
use App\Http\Controllers\WithdrawalController;
use Illuminate\Support\Facades\Route;

// Halaman publik
Route::view('/', 'home')->name('home');
Route::view('/masuk', 'login')->name('login');

// Halaman khusus admin / pengurus bank sampah
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function (): void {
    Route::view('/dashboard', 'admin.dashboard')->name('admin.dashboard');
    Route::get('/transaksi', [ReportController::class, 'transactions'])->name('admin.transactions');
    Route::get('/riwayat', [ReportController::class, 'history'])->name('admin.history');
    Route::get('/peringkat', RankingController::class)->name('admin.ranking');
    Route::view('/layanan', 'admin.prices')->name('admin.prices');
    Route::get('/anggota', [MemberController::class, 'index'])->name('admin.members');
    Route::get('/laporan', [ReportController::class, 'index'])->name('admin.reports');
    Route::get('/laporan.csv', [ReportController::class, 'export'])->name('admin.reports.export');
    Route::view('/penarikan', 'admin.withdrawals')->name('admin.withdrawals');
});

// Halaman khusus anggota (pengguna)
Route::middleware(['auth', 'role:pengguna'])->group(function (): void {
    Route::view('/beranda', 'user.home')->name('user.home');
    Route::view('/setor-sampah', 'user.deposit')->name('user.deposit');
    Route::view('/riwayat', 'user.history')->name('user.history');
    Route::get('/peringkat', [RankingController::class, 'user'])->name('user.ranking');
    Route::view('/penarikan-saldo', 'user.withdrawals')->name('user.withdrawals');
});

// Halaman dan API yang dipakai bersama oleh admin dan anggota
Route::middleware('auth')->group(function (): void {
    Route::view('/profil', 'profile')->name('profile');
    Route::put('/api/profile', [ProfileController::class, 'update'])->name('api.profile.update');
});

// Endpoint API Autentikasi
Route::get('/api/auth/me', [AuthController::class, 'me'])->name('api.auth.me');
Route::post('/api/auth', [AuthController::class, 'handle'])->middleware('throttle:auth')->name('api.auth');

// Endpoint API Harga Sampah
Route::get('/api/prices', [WasteTypeController::class, 'index'])->name('api.prices.index');
Route::middleware(['auth', 'role:admin'])->group(function (): void {
    Route::post('/api/prices', [WasteTypeController::class, 'store'])->name('api.prices.store');
    Route::put('/api/prices/{id}', [WasteTypeController::class, 'update'])->whereNumber('id')->name('api.prices.update');
    Route::delete('/api/prices/{id}', [WasteTypeController::class, 'destroy'])->whereNumber('id')->name('api.prices.destroy');
});

// Endpoint API Peringkat
Route::get('/api/rankings', [RankingController::class, 'data'])
    ->middleware(['auth', 'role:admin,pengguna'])
    ->name('api.rankings');

// Endpoint API Penarikan Saldo
Route::middleware(['auth', 'role:admin,pengguna'])->group(function (): void {
    Route::get('/api/withdrawals', [WithdrawalController::class, 'index'])->name('api.withdrawals');
});
Route::middleware(['auth', 'role:pengguna'])->group(function (): void {
    Route::post('/api/withdrawals', [WithdrawalController::class, 'store'])->name('api.withdrawals.store');
    Route::post('/api/withdrawals/{id}/cancel', [WithdrawalController::class, 'cancel'])
        ->whereNumber('id')
        ->name('api.withdrawals.cancel');
});
Route::put('/api/withdrawals/{id}', [WithdrawalController::class, 'update'])
    ->middleware(['auth', 'role:admin'])
    ->whereNumber('id')
    ->name('api.withdrawals.update');

// Endpoint API Transaksi & Ringkasan Dashboard
Route::get('/api/transactions', [TransactionController::class, 'index'])
    ->middleware(['auth', 'role:admin,pengguna'])
    ->name('api.transactions.index');
Route::get('/api/dashboard', [TransactionController::class, 'dashboard'])
    ->middleware(['auth', 'role:admin'])
    ->name('api.dashboard');
Route::post('/api/transactions', [TransactionController::class, 'store'])
    ->middleware(['auth', 'role:pengguna'])
    ->name('api.transactions.store');
Route::put('/api/transactions/{id}', [TransactionController::class, 'update'])
    ->middleware(['auth', 'role:admin,pengguna'])
    ->whereNumber('id')
    ->name('api.transactions.update');
