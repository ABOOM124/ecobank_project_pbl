# EcoBank

EcoBank adalah aplikasi bank sampah berbasis Laravel 12, Blade, dan MySQL. Aplikasi menyediakan akun pelanggan dan admin, katalog harga sampah, setoran, penarikan saldo, riwayat, peringkat, dan laporan.

## Persiapan lokal

Untuk instalasi baru di Windows/XAMPP atau pemindahan database yang sudah berisi data, ikuti [SETUP_XAMPP.md](SETUP_XAMPP.md).

Kebutuhan utama:

- PHP 8.2 atau lebih baru dengan ekstensi Laravel yang dibutuhkan dan `pdo_mysql`.
- Composer 2.
- MySQL/MariaDB.

Setelah dependency, `.env`, dan database disiapkan:

```powershell
php artisan serve
```

Buka `http://127.0.0.1:8000`. Jalankan test suite dengan `php artisan test`.

## Database dan aset

- `database/migrations/` mengatur skema Laravel dan memindahkan data dari struktur legacy tanpa mengubah migration historis.
- `database/seeders/WasteTypeSeeder.php` mengisi katalog awal jenis dan harga sampah.
- CSS dan JavaScript yang digunakan aplikasi saat runtime berada di `public/`.
- File `.env` menyimpan konfigurasi lokal dan tidak boleh dimasukkan ke Git.
