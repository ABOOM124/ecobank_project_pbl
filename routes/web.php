<?php

/**
 * Definisi seluruh rute web (100% Server-Side Rendering Blade) aplikasi EcoBank.
 * Menggunakan middleware `auth` untuk proteksi login dan `role:<peran>` untuk pembatasan akses admin/pengguna.
 */

use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\AutentikasiController;
use App\Http\Controllers\BerandaAnggotaController;
use App\Http\Controllers\BerandaPublikController;
use App\Http\Controllers\JenisSampahController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PenarikanController;
use App\Http\Controllers\PeringkatController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Route;

// Halaman publik & autentikasi
Route::get('/', [BerandaPublikController::class, 'index'])->name('home');
Route::get('/masuk', [AutentikasiController::class, 'tampilkanMasuk'])->name('login');
Route::post('/masuk', [AutentikasiController::class, 'masuk'])->middleware('throttle:auth')->name('login.submit');
Route::post('/daftar', [AutentikasiController::class, 'daftar'])->middleware('throttle:auth')->name('register.submit');
Route::get('/lupa-password', [AutentikasiController::class, 'tampilkanLupaPassword'])->name('password.forgot');
Route::post('/lupa-password', [AutentikasiController::class, 'resetPassword'])->middleware('throttle:auth')->name('password.forgot.submit');
Route::post('/keluar', [AutentikasiController::class, 'keluar'])->middleware('auth')->name('logout');

// Halaman & aksi khusus admin / pengurus bank sampah
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function (): void {
    Route::get('/dashboard', [TransaksiController::class, 'dashboard'])->name('admin.dashboard');

    Route::get('/transaksi', [LaporanController::class, 'antrianTransaksi'])->name('admin.transactions');
    Route::put('/transaksi/{id}', [TransaksiController::class, 'prosesAdmin'])
        ->whereNumber('id')
        ->name('admin.transactions.update');

    Route::get('/riwayat', [LaporanController::class, 'riwayat'])->name('admin.history');
    Route::get('/peringkat', [PeringkatController::class, 'index'])->name('admin.ranking');

    Route::get('/layanan', [JenisSampahController::class, 'index'])->name('admin.prices');
    Route::post('/layanan', [JenisSampahController::class, 'simpan'])->name('admin.prices.store');
    Route::put('/layanan/{id}', [JenisSampahController::class, 'ubah'])
        ->whereNumber('id')
        ->name('admin.prices.update');
    Route::delete('/layanan/{id}', [JenisSampahController::class, 'hapus'])
        ->whereNumber('id')
        ->name('admin.prices.destroy');

    Route::get('/anggota', [AnggotaController::class, 'index'])->name('admin.members');
    Route::get('/laporan', [LaporanController::class, 'index'])->name('admin.reports');
    Route::get('/laporan.csv', [LaporanController::class, 'eksporCsv'])->name('admin.reports.export');

    Route::get('/penarikan', [PenarikanController::class, 'halamanAdmin'])->name('admin.withdrawals');
    Route::put('/penarikan/{id}', [PenarikanController::class, 'prosesAdmin'])
        ->whereNumber('id')
        ->name('admin.withdrawals.update');
});

// Halaman & aksi khusus anggota (pengguna)
Route::middleware(['auth', 'role:pengguna'])->group(function (): void {
    Route::get('/beranda', [BerandaAnggotaController::class, 'index'])->name('user.home');

    Route::get('/setor-sampah', [TransaksiController::class, 'halamanSetor'])->name('user.deposit');
    Route::post('/setor-sampah', [TransaksiController::class, 'simpan'])->name('user.deposit.store');

    Route::get('/riwayat', [TransaksiController::class, 'halamanRiwayat'])->name('user.history');
    Route::put('/transaksi/{id}', [TransaksiController::class, 'ubah'])
        ->whereNumber('id')
        ->name('user.transactions.update');
    Route::put('/transaksi/{id}/batal', [TransaksiController::class, 'batalkan'])
        ->whereNumber('id')
        ->name('user.transactions.cancel');

    Route::get('/peringkat', [PeringkatController::class, 'halamanAnggota'])->name('user.ranking');

    Route::get('/penarikan-saldo', [PenarikanController::class, 'halamanAnggota'])->name('user.withdrawals');
    Route::post('/penarikan-saldo', [PenarikanController::class, 'simpan'])->name('user.withdrawals.store');
    Route::post('/penarikan-saldo/{id}/batal', [PenarikanController::class, 'batalkan'])
        ->whereNumber('id')
        ->name('user.withdrawals.cancel');
});

// Halaman & aksi profil yang dipakai bersama oleh admin dan anggota
Route::middleware('auth')->group(function (): void {
    Route::get('/profil', [ProfilController::class, 'tampilkan'])->name('profile');
    Route::put('/profil', [ProfilController::class, 'ubah'])->name('profile.update');
});
