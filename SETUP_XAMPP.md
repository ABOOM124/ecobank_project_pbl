# Menjalankan EcoBank di Windows/XAMPP

Panduan ini mencakup instalasi baru dengan database kosong dan penggunaan aplikasi secara lokal. Aplikasi memakai Laravel 12, PHP 8.2+, Composer 2, serta MySQL/MariaDB.

## 1. Siapkan perangkat

1. Pasang XAMPP dengan PHP 8.2 atau lebih baru dan pastikan ekstensi `pdo_mysql` aktif.
2. Pasang Composer 2.
3. Buka XAMPP Control Panel dan nyalakan **MySQL**.
4. Buka terminal di folder repository dan pastikan `php -v` serta `composer --version` berhasil.

## 2. Siapkan konfigurasi aplikasi

Salin `.env.example` menjadi `.env` jika belum ada, lalu pasang dependency:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
composer install
php artisan key:generate
```

Periksa `.env` dan sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` dengan MySQL lokal. Zona waktu default aplikasi adalah `Asia/Jakarta` (`+07:00`).

## 3. Instalasi database baru

Di phpMyAdmin, buat database kosong bernama `ecobank` dengan collation `utf8mb4_unicode_ci`. Kemudian jalankan migration dan seeder:

```powershell
php artisan config:clear
php artisan migrate --seed
```

Migration akan membuat tabel ERD berbahasa Indonesia: `pengguna`, `pengurus`, `jenis_sampah`, `transaksi`, `detail_transaksi`, dan `penarikan_saldo`.

## 4. Jalankan aplikasi

```powershell
php artisan serve
```

Buka `http://127.0.0.1:8000` di browser.

## Akun admin

Setelah menjalankan `php artisan migrate --seed`, sistem otomatis membuat akun admin demo bawaan:

- **Email:** `admin@ecobank.id`
- **Password:** `admin12345`

Jika ingin menambahkan akun admin baru secara manual, daftarkan akun terlebih dahulu melalui halaman `/masuk`, lalu daftarkan `id_pengguna`-nya ke tabel `pengurus` di phpMyAdmin:

```sql
INSERT INTO `pengurus` (`id_pengguna`, `jabatan`, `aktif`, `dibuat_pada`, `diperbarui_pada`)
SELECT `id_pengguna`, 'Admin Bank Sampah', 1, NOW(), NOW()
FROM `pengguna`
WHERE `email` = 'email-admin@contoh.com';
```

Untuk menonaktifkan akses admin tanpa menghapus riwayat transaksi yang pernah diprosesnya, ubah kolom `aktif` menjadi `0`:

```sql
UPDATE `pengurus` SET `aktif` = 0 WHERE `id_pengguna` = 1;
```

Keluar lalu masuk kembali agar sesi akun menyesuaikan status pengurus terbaru.

## Pengujian

Jalankan test suite tanpa menyentuh database MySQL lokal (menggunakan SQLite `:memory:` sesuai `phpunit.xml`):

```powershell
php artisan test
```
