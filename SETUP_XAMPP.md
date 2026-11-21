# Menjalankan EcoBank di Windows/XAMPP

Panduan ini mencakup instalasi baru dengan database kosong dan penggunaan database yang sudah berisi data. Aplikasi memakai Laravel 12, PHP 8.2+, Composer 2, serta MySQL/MariaDB.

## 1. Siapkan perangkat

1. Pasang XAMPP dengan PHP 8.2 atau lebih baru dan pastikan ekstensi `pdo_mysql` aktif.
2. Pasang Composer 2.
3. Buka XAMPP Control Panel dan nyalakan **MySQL**.
4. Buka terminal di folder repository. Pastikan `php -v` dan `composer --version` berhasil. Jika `php` tidak ditemukan, tambahkan folder PHP XAMPP (umumnya `C:\xampp\php`) ke `PATH`, lalu buka terminal baru.

## 2. Siapkan konfigurasi aplikasi

Jangan menimpa `.env` yang sudah ada. Di PowerShell, salin konfigurasi contoh hanya jika belum ada, lalu pasang dependency:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
composer install
```

Untuk instalasi database baru, buat application key saat `.env` baru dibuat:

```powershell
php artisan key:generate
```

Periksa `.env` dan sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` dengan MySQL lokal. Nilai default contoh adalah `127.0.0.1:3306`, database `ecobank`, user `root`, tanpa password.

## 3. Instalasi database baru

Di phpMyAdmin, buat database kosong bernama `ecobank` dengan collation `utf8mb4_unicode_ci` (atau gunakan nama yang sama dengan `DB_DATABASE` di `.env`). Pastikan database ini memang kosong untuk instalasi baru.

Jalankan migration dan data awal:

```powershell
php artisan config:clear
php artisan migrate --seed
```

Seeder mengisi katalog awal jenis dan harga sampah. Migration membuat tabel aplikasi, mengatur relasi, dan memindahkan data dari struktur legacy ke nama tabel Laravel (`users`, `managers`, `waste_types`, `transactions`, dan `transaction_details`). Tidak ada akun admin default; daftar akun melalui halaman aplikasi, lalu ikuti bagian **Membuat akun admin**.

> **Penting untuk database yang sudah ada:** buat ekspor/backup terlebih dahulu. Migration pemindahan ERD dapat menghapus tabel legacy setelah menyalin datanya. Jangan jalankan `migrate:fresh` pada database yang berisi data karena perintah itu menghapus seluruh tabel.

## 4. Memakai database dari komputer lain

Git menyimpan kode dan migration, bukan data MySQL. Untuk memindahkan akun, setoran, dan saldo dari komputer lama:

1. Di komputer lama, ekspor database `ecobank` melalui phpMyAdmin (**Export → Quick → SQL**) dan pindahkan file `.sql` secara aman.
2. Di komputer baru, buat database kosong dengan nama yang sama, lalu impor file SQL melalui phpMyAdmin (**Import**).
3. Konfigurasikan `.env` agar menunjuk ke database hasil impor. Jangan jalankan `migrate:fresh`.
4. Jika kode aplikasi lebih baru daripada database yang diimpor, backup database dahulu, lalu jalankan `php artisan migrate --seed`.

Jangan commit file ekspor database atau `.env` ke GitHub: keduanya dapat berisi data pribadi atau rahasia. Untuk database baru, buat `APP_KEY` sendiri. Untuk database hasil impor, pertahankan `APP_KEY` dari komputer asal dengan memindahkannya secara aman; aplikasi menggunakannya untuk mengenkripsi data rekening. Semua aplikasi yang menggunakan database yang sama harus memakai key yang sama. Jangan membuat key baru untuk database yang sudah berisi data terenkripsi.

## 5. Jalankan aplikasi

```powershell
php artisan serve
```

Buka `http://127.0.0.1:8000` di browser. Jangan membuka file Blade/HTML langsung dari Explorer. Aset aplikasi runtime sudah disimpan di `public/`; instalasi Node/npm tidak diperlukan untuk menjalankan aplikasi.

## Membuat akun admin

Daftarkan akun biasa melalui halaman masuk/daftar. Di phpMyAdmin, jalankan SQL berikut dengan email akun tersebut untuk mengubah rolenya dan membuat profil pengurus:

```sql
UPDATE `users` SET `role` = 'admin' WHERE `email` = 'email-admin@contoh.com';

INSERT INTO `managers` (`id`, `user_id`, `name`, `email`, `password`, `role`)
SELECT `id`, `id`, `name`, `email`, `password`, 'admin'
FROM `users`
WHERE `email` = 'email-admin@contoh.com'
ON DUPLICATE KEY UPDATE
    `name` = VALUES(`name`),
    `email` = VALUES(`email`),
    `password` = VALUES(`password`),
    `role` = 'admin';
```

Keluar lalu masuk kembali agar role baru diterapkan.

## Pengujian

Jalankan test suite tanpa menyentuh database MySQL lokal:

```powershell
php artisan test
```
