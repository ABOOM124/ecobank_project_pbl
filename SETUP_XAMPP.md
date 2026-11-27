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

Periksa `.env` dan sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` dengan MySQL lokal. Nilai default contoh adalah `127.0.0.1:3306`, database `ecobank`, user `root`, tanpa password. Zona waktu aplikasi menggunakan `Asia/Jakarta`, dan koneksi MySQL memakai offset `+07:00`; atur `APP_TIMEZONE` dan `DB_TIMEZONE` jika lingkungan deployment memakai zona waktu bisnis yang berbeda.

## 3. Instalasi database baru

Di phpMyAdmin, buat database kosong bernama `ecobank` dengan collation `utf8mb4_unicode_ci` (atau gunakan nama yang sama dengan `DB_DATABASE` di `.env`). Pastikan database ini memang kosong untuk instalasi baru.

Jalankan migration dan data awal:

```powershell
php artisan config:clear
php artisan migrate --seed
```

Seeder mengisi katalog awal jenis dan harga sampah. Migration membuat tabel akhir aplikasi dan relasinya secara langsung. Tidak ada akun admin default; daftar akun melalui halaman aplikasi, lalu ikuti bagian **Membuat akun admin**.

> **Penting:** rangkaian migration ini ditujukan untuk instalasi baru dengan database kosong dan tidak memindahkan data dari skema lama. Jangan jalankan `migrate` atau `migrate:fresh` pada database aplikasi lama dengan rangkaian migration ini. Untuk database yang sudah berisi data, pertahankan migration historis dan buat rencana upgrade terpisah.

> **Zona waktu database lama:** perubahan zona waktu aplikasi tidak mengonversi timestamp yang sudah tersimpan. Sebelum memakai database lama yang sebelumnya mencatat waktu dalam UTC, backup dan pastikan interpretasi timestamp historis. Buat rencana konversi data terpisah jika waktu tersebut harus tetap menunjukkan instan yang sama dalam WIB; jangan menggeser seluruh tanggal tanpa verifikasi.

## 4. Memakai database dari komputer lain

Git menyimpan kode dan migration, bukan data MySQL. Untuk memindahkan akun, setoran, dan saldo dari komputer lama:

1. Di komputer lama, ekspor database `ecobank` melalui phpMyAdmin (**Export → Quick → SQL**) dan pindahkan file `.sql` secara aman.
2. Di komputer baru, buat database kosong dengan nama yang sama, lalu impor file SQL melalui phpMyAdmin (**Import**).
3. Konfigurasikan `.env` agar menunjuk ke database hasil impor. Jangan jalankan `migrate:fresh`.
4. Jika kode aplikasi lebih baru daripada database yang diimpor, backup database dahulu, lalu jalankan `php artisan migrate --seed`.
5. Setelah mengubah `APP_TIMEZONE`, bersihkan cache konfigurasi dengan `php artisan config:clear` (atau bangun ulang cache konfigurasi untuk deployment).

Jangan commit file ekspor database atau `.env` ke GitHub: keduanya dapat berisi data pribadi atau rahasia. Untuk database baru, buat `APP_KEY` sendiri. Untuk database hasil impor, pertahankan `APP_KEY` dari komputer asal dengan memindahkannya secara aman; aplikasi menggunakannya untuk mengenkripsi data rekening. Semua aplikasi yang menggunakan database yang sama harus memakai key yang sama. Jangan membuat key baru untuk database yang sudah berisi data terenkripsi.

## 5. Jalankan aplikasi

```powershell
php artisan serve
```

Buka `http://127.0.0.1:8000` di browser. Jangan membuka file Blade/HTML langsung dari Explorer. Aset aplikasi runtime sudah disimpan di `public/`; instalasi Node/npm tidak diperlukan untuk menjalankan aplikasi.

## Membuat akun admin

Daftarkan akun biasa melalui halaman masuk/daftar. Di phpMyAdmin, jalankan SQL berikut dengan email akun tersebut untuk mengubah rolenya dan membuat profil pengurus:

```sql
UPDATE `user` SET `Role` = 'admin' WHERE `Email` = 'email-admin@contoh.com';

INSERT INTO `Pengurus` (`ID_User`, `Nama`, `Email`, `Password`, `Role`)
SELECT `ID_User`, `Nama`, `Email`, `Password`, 'admin'
FROM `user`
WHERE `Email` = 'email-admin@contoh.com'
ON DUPLICATE KEY UPDATE
    `Nama` = VALUES(`Nama`),
    `Email` = VALUES(`Email`),
    `Password` = VALUES(`Password`),
    `Role` = 'admin';
```

Keluar lalu masuk kembali agar role baru diterapkan.

## Pengujian

Jalankan test suite tanpa menyentuh database MySQL lokal:

```powershell
php artisan test
```
