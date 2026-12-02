<?php

/**
 * Definisi seluruh rute web (100% Server-Side Rendering Blade) aplikasi EcoBank.
 * Menggunakan middleware `auth` untuk proteksi login dan `role:<peran>` untuk pembatasan akses admin/pengguna.
 */

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserHomeController;
use App\Http\Controllers\WasteTypeController;
use App\Http\Controllers\WithdrawalController;
use Illuminate\Support\Facades\Route;

// Halaman publik & autentikasi
Route::view('/', 'home')->name('home');
Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:auth')->name('login.submit');
Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:auth')->name('register.submit');
Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Halaman & aksi khusus admin / pengurus bank sampah
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function (): void {
    Route::get('/dashboard', [TransactionController::class, 'dashboard'])->name('admin.dashboard');

    Route::get('/transaksi', [ReportController::class, 'transactions'])->name('admin.transactions');
    Route::put('/transaksi/{id}', [TransactionController::class, 'adminUpdate'])
        ->whereNumber('id')
        ->name('admin.transactions.update');

    Route::get('/riwayat', [ReportController::class, 'history'])->name('admin.history');
    Route::get('/peringkat', RankingController::class)->name('admin.ranking');

    Route::get('/layanan', [WasteTypeController::class, 'index'])->name('admin.prices');
    Route::post('/layanan', [WasteTypeController::class, 'store'])->name('admin.prices.store');
    Route::put('/layanan/{id}', [WasteTypeController::class, 'update'])
        ->whereNumber('id')
        ->name('admin.prices.update');
    Route::delete('/layanan/{id}', [WasteTypeController::class, 'destroy'])
        ->whereNumber('id')
        ->name('admin.prices.destroy');

    Route::get('/anggota', [MemberController::class, 'index'])->name('admin.members');
    Route::get('/laporan', [ReportController::class, 'index'])->name('admin.reports');
    Route::get('/laporan.csv', [ReportController::class, 'export'])->name('admin.reports.export');

    Route::get('/penarikan', [WithdrawalController::class, 'adminIndex'])->name('admin.withdrawals');
    Route::put('/penarikan/{id}', [WithdrawalController::class, 'update'])
        ->whereNumber('id')
        ->name('admin.withdrawals.update');
});

// Halaman & aksi khusus anggota (pengguna)
Route::middleware(['auth', 'role:pengguna'])->group(function (): void {
    Route::get('/beranda', UserHomeController::class)->name('user.home');

    Route::get('/setor-sampah', [TransactionController::class, 'deposit'])->name('user.deposit');
    Route::post('/setor-sampah', [TransactionController::class, 'store'])->name('user.deposit.store');

    Route::get('/riwayat', [TransactionController::class, 'history'])->name('user.history');
    Route::put('/transaksi/{id}', [TransactionController::class, 'update'])
        ->whereNumber('id')
        ->name('user.transactions.update');
    Route::put('/transaksi/{id}/batal', [TransactionController::class, 'cancel'])
        ->whereNumber('id')
        ->name('user.transactions.cancel');

    Route::get('/peringkat', [RankingController::class, 'user'])->name('user.ranking');

    Route::get('/penarikan-saldo', [WithdrawalController::class, 'userIndex'])->name('user.withdrawals');
    Route::post('/penarikan-saldo', [WithdrawalController::class, 'store'])->name('user.withdrawals.store');
    Route::post('/penarikan-saldo/{id}/batal', [WithdrawalController::class, 'cancel'])
        ->whereNumber('id')
        ->name('user.withdrawals.cancel');
});

// Halaman & aksi profil yang dipakai bersama oleh admin dan anggota
Route::middleware('auth')->group(function (): void {
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
});
