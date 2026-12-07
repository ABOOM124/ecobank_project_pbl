# EcoBank

EcoBank adalah aplikasi bank sampah berbasis **Laravel 12 (100% Server-Side Rendering Blade)** dan **MySQL**. Aplikasi menyediakan akun anggota dan pengurus/admin, panduan persiapan setor sampah, katalog harga sampah aktif, pengajuan setoran (antar mandiri & jemput), verifikasi & penimbangan pengurus, penarikan saldo (transfer bank, e-wallet, dan ambil tunai/Cash), riwayat transaksi, papan peringkat bulanan, direktori anggota, serta ekspor laporan CSV.

## Fitur Utama

- **100% SSR Blade Standar Laravel:** seluruh halaman dirender langsung dari Controller ke Blade dengan form standar HTML (`@csrf`, `@method('PUT')`, `@method('DELETE')`), validasi bahasa Indonesia (`lang/id/validation.php`), dan flash session.
- **Setor Sampah & Penimbangan:** anggota memilih jenis sampah dan metode pengiriman (minimal 1 kg per jenis sampah); pengurus mengonfirmasi dan menimbang berat aktual (desimal menggunakan titik `.`, contoh `5.2` atau `3.9`).
- **Penarikan Saldo Fleksibel:** mendukung transfer bank, e-wallet, dan **Cash (ambil tunai di Bank Sampah)** tanpa menimpa rekening bank/e-wallet yang tersimpan milik anggota.
- **Keamanan & Integritas Data:** middleware `auth` dan `role:admin|pengguna`, rate limiter `throttle:auth`, `DB::transaction()` + `lockForUpdate()`, enkripsi data rekening, validasi batas 72 byte password bcrypt, snapshot harga saat transaksi, serta proteksi CSV formula injection.

## Persiapan Lokal

Untuk instalasi baru di Windows/XAMPP atau pemindahan database yang sudah berisi data, ikuti [SETUP_XAMPP.md](SETUP_XAMPP.md).

Kebutuhan utama:

- PHP 8.2 atau lebih baru dengan ekstensi Laravel yang dibutuhkan dan `pdo_mysql`.
- Composer 2.
- MySQL/MariaDB.

Setelah dependency, `.env`, dan database disiapkan:

```powershell
php artisan migrate --seed
php artisan serve
```

Buka `http://127.0.0.1:8000`. Jalankan seluruh automated test dengan:

```powershell
php artisan test
```

## Akun Admin Bawaan (Demo Lokal)

Setelah menjalankan `php artisan migrate --seed` (atau `php artisan db:seed`):

- **Email:** `admin@ecobank.id`
- **Password:** `admin12345`

## Database dan Aset

- `database/migrations/` membuat skema akhir aplikasi berbahasa Indonesia secara langsung untuk instalasi baru.
- `database/seeders/DatabaseSeeder.php` menjalankan `WasteTypeSeeder` (katalog jenis & harga sampah) serta membuat akun admin demo via `firstOrCreate`.
- CSS, gambar panduan, dan skrip interaksi UI ringan berada di `public/`.
- File `.env` menyimpan konfigurasi lokal dan tidak dimasukkan ke Git.
