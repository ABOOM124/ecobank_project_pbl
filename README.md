<div align="center">

# EcoBank

**Sistem Informasi Manajemen Bank Sampah Berbasis Web**

Aplikasi bank sampah berbasis **Laravel 12 (100% Server-Side Rendering Blade)** dan **MySQL/MariaDB** untuk mendigitalisasi pencatatan setoran sampah, konversi otomatis ke saldo Rupiah, penarikan saldo fleksibel, papan peringkat bulanan, serta pelaporan transaksi.

![PHP](https://img.shields.io/badge/PHP-%5E8.2-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-InnoDB-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Blade SSR](https://img.shields.io/badge/Frontend-Blade%20SSR-2D3748?style=for-the-badge&logo=laravel&logoColor=white)
![Tests](https://img.shields.io/badge/PHPUnit%2011.5-53%20Tests-16A34A?style=for-the-badge&logo=checkmarx&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-0F766E?style=for-the-badge)

<p>
  <a href="#tentang-proyek">Tentang</a> ·
  <a href="#fitur-utama">Fitur</a> ·
  <a href="#skema-basis-data">Skema Database</a> ·
  <a href="#instalasi-lokal">Instalasi</a> ·
  <a href="#ringkasan-rute">Rute</a> ·
  <a href="#pengujian-otomatis">Pengujian</a> ·
  <a href="#dokumentasi-tambahan">Dokumentasi</a>
</p>

</div>

---

## Tentang Proyek

**EcoBank** adalah aplikasi web yang dirancang untuk mengatasi pencatatan bank sampah secara manual dan meningkatkan transparansi informasi bagi anggota (nasabah) maupun pengurus (admin). Seluruh alur operasional—mulai dari pengajuan setoran, penimbangan aktual, perhitungan nilai transaksi otomatis, pencairan saldo, pemeringkatan kontributor, hingga ekspor laporan—terintegrasi dalam satu basis data relasional terpusat.

Proyek ini dikembangkan dalam konteks **Project-Based Learning (PBL)** Program Studi **Teknologi Rekayasa Perangkat Lunak (TRPL)**, Jurusan **Teknik Informatika**, **Politeknik Negeri Batam**.

### Sorotan Arsitektur

- **100% Server-Side Rendering (SSR) Blade:** seluruh halaman dirender langsung dari Controller ke view Blade dengan form HTML standar (`@csrf`, `@method('PUT')`, `@method('DELETE')`), validasi bahasa Indonesia (`lang/id/validation.php`), dan flash session.
- **Tanpa Build Frontend Wajib:** stylesheet (`public/style.css`) dan skrip interaksi UI ringan (`public/js/`) dimuat langsung dari `public/`, sehingga aplikasi dapat dijalankan segera tanpa `npm install` maupun `npm run build`.
- **Integritas Transaksi ACID:** menggunakan **MySQL/MariaDB InnoDB** dengan `DB::transaction()` dan `lockForUpdate()` untuk menjamin konsistensi saldo dan riwayat.

---

## Fitur Utama

### Publik & Autentikasi

- **Landing Page Informatif:** menampilkan ringkasan statistik nyata dari database (jumlah anggota terdaftar, total berat sampah bulan ini, dan jumlah transaksi minggu ini).
- **Registrasi Mandiri Anggota:** mendukung pemilihan **12 kecamatan di Kota Batam** (terpusat pada `config/ecobank.php`).
- **Login & Sesi Aman:** mendukung opsi *remember me*, pengalihan otomatis ke dashboard sesuai peran, dan pembatasan percobaan (`throttle:auth`).
- **Lupa Password:** verifikasi kecocokan email dan nomor telepon terdaftar untuk mengatur ulang kata sandi (sekaligus mencabut `remember_token` lama).
- **Logout Terkonfirmasi:** dialog konfirmasi keluar menggunakan form `POST` berproteksi CSRF dan invalidasi sesi penuh.

### Anggota (Nasabah)

- **Beranda Anggota (`/beranda`):** ringkasan saldo tersedia secara *real-time*, akses cepat ke layanan utama, panduan persiapan/pilah sampah, serta 3 kontributor teratas bulan berjalan.
- **Setor Sampah (`/setor-sampah`):**
  - Katalog harga aktif terbagi ke dalam 4 kategori (**Plastik**, **Kertas**, **Logam**, **Kaca**) dengan **18 jenis sampah** bawaan dari `WasteTypeSeeder`.
  - Mendukung pengajuan **multi-jenis sampah** dalam satu kode transaksi.
  - Dua metode pengiriman: **Antar Mandiri** (`self_delivery`) dan **Jemput** (`pickup`) dengan alamat penjemputan.
  - Batas minimal berat penimbangan aktual **1 kg per jenis sampah**.
- **Riwayat Setoran (`/riwayat`):**
  - Melacak status dan tahap proses setoran (`requested` → `pickup_confirmed` → `weighing` → `completed` / `cancelled`).
  - Ringkasan saldo tersedia, total berat disetujui, jumlah setoran menunggu, serta fitur pembatalan setoran yang masih berstatus `pending`.
- **Penarikan Saldo (`/penarikan-saldo`):**
  - Minimal penarikan **Rp 5.000** (nilai bulat, selama tidak melebihi saldo tersedia).
  - Mendukung **Cash (ambil tunai di Bank Sampah)**, **Transfer Bank** (`BCA`, `BRI`, `BNI`, `Mandiri`, `BTN`), dan **E-Wallet** (`DANA`, `GoPay`, `OVO`, `ShopeePay`, `LinkAja`).
  - Opsi menyimpan rekening bank/e-wallet terenkripsi; penarikan tunai (**Cash**) tidak akan menimpa rekening tersimpan milik anggota.
  - Pembatalan pengajuan penarikan yang masih berstatus `pending` (otomatis melepaskan saldo tertahan).
- **Papan Peringkat Bulanan (`/peringkat`):** menampilkan peringkat kontributor teratas bulan berjalan berdasarkan total berat setoran disetujui (menyorot posisi akun sendiri) serta rekap jenis sampah terbanyak.
- **Profil & Kata Sandi (`/profil`):** memperbarui biodata (nama, email, telepon, kecamatan, alamat) dan mengganti kata sandi dengan validasi kata sandi saat ini.

### Pengurus (Admin Bank Sampah)

- **Dashboard Operasional (`/admin/dashboard`):** metrik ringkasan operasional, grafik batang aktivitas dengan filter periode `7d`, `30d`, dan `12m`, 3 transaksi terbaru, serta badge jumlah setoran menunggu pada navbar.
- **Antrian Transaksi & Penimbangan (`/admin/transaksi`):**
  - Filter berdasarkan kata kunci pencarian, tahap proses, kategori sampah, dan bulan.
  - Alur aksi berurutan: konfirmasi jemput (`confirm_pickup`), mulai penimbangan (`start_weighing`), hingga finalisasi berat aktual (`finalize_weighing`) dalam format desimal bertitik (contoh: `5.2` atau `3.9`).
  - Kalkulasi otomatis `subtotal = berat_kg × harga_saat_transaksi` dengan penyimpanan snapshot harga historis.
- **Riwayat & Ekspor Laporan CSV (`/admin/riwayat`, `/admin/laporan.csv`):** arsip transaksi bulanan lengkap dan unduhan laporan `.csv` dengan sanitasi *CSV formula injection*.
- **Layanan & Katalog Harga (`/admin/layanan`):** tambah, ubah, dan hapus jenis serta harga sampah per kilogram per kategori tanpa memengaruhi nilai transaksi lama.
- **Direktori Anggota (`/admin/anggota`):** daftar seluruh anggota terdaftar lengkap dengan pencarian (`?q=`), pagination **25 baris**, serta ringkasan jumlah transaksi, setoran menunggu, berat, dan nilai setoran disetujui.
- **Manajemen Penarikan Saldo (`/admin/penarikan`):** filter status (`all`, `pending`, `approved`, `paid`, `rejected`, `cancelled`), persetujuan, pencairan disertai referensi transfer, atau penolakan dengan alasan (saldo tertahan otomatis dikembalikan).
- **Papan Peringkat & Profil Pengurus (`/admin/peringkat`, `/profil`):** pemantauan kontributor bulanan dan pengelolaan biodata akun pengurus.

---

## Teknologi & Keamanan

### Stack Teknologi

| Lapisan | Teknologi |
| :--- | :--- |
| **Backend** | PHP `^8.2`, Laravel Framework `^12.0` |
| **Frontend** | Blade Template Engine (100% SSR), Vanilla CSS (`public/style.css`), Vanilla JS (`public/js/`), Google Fonts (`DM Sans`) |
| **Database** | MySQL / MariaDB (InnoDB); SQLite `:memory:` untuk automated test |
| **Pengujian & Tooling** | PHPUnit `^11.5`, Laravel Pint `^1.24`, Laravel Tinker `^2.10` |

### Keamanan & Integritas Data

- **Kontrol Akses Berbasis Peran (RBAC):** dilindungi middleware `auth` dan `role:admin|pengguna` (`EnsureRole`); akses admin mensyaratkan relasi aktif di tabel `pengurus` (`aktif = 1`).
- **Rate Limiting:** pembatasan percobaan pada rute autentikasi melalui limiter `throttle:auth` (**10 permintaan/menit per IP** dan **5 permintaan/menit per kombinasi IP + email**).
- **Pencegahan Race Condition:** `DB::transaction()` dikombinasikan dengan `lockForUpdate()` saat memproses saldo dan penarikan agar tidak terjadi penarikan ganda.
- **Enkripsi Data Sensitif:** `nomor_rekening` dan `nama_rekening` disimpan dalam kondisi terenkripsi menggunakan enkripsi Laravel.
- **Validasi & Proteksi Standar:** validasi batas **72 byte** kata sandi bcrypt, proteksi CSRF (`@csrf`), pesan validasi bahasa Indonesia (`lang/id/validation.php`), snapshot `harga_saat_transaksi`, serta sanitasi *CSV formula injection* pada ekspor laporan.

---

## Skema Basis Data

```mermaid
erDiagram
    pengguna ||--o| pengurus : "merupakan"
    pengguna ||--o{ transaksi : "melakukan"
    pengurus ||--o{ transaksi : "mengelola"
    transaksi ||--|{ detail_transaksi : "memiliki"
    jenis_sampah ||--o{ detail_transaksi : "dicatat_dalam"
    pengguna ||--o{ penarikan_saldo : "mengajukan"

    pengguna {
        int id_pengguna PK
        varchar nama
        varchar alamat
        varchar email UK
        varchar password
        varchar telepon
        varchar kecamatan
        varchar peran
        decimal saldo
        varchar bank_tujuan
        text nomor_rekening
        text nama_rekening
    }

    pengurus {
        int id_pengurus PK
        int id_pengguna FK
        varchar jabatan
        boolean aktif
    }

    jenis_sampah {
        int id_sampah PK
        varchar nama_sampah
        varchar kategori
        decimal harga_per_kg
        boolean aktif
    }

    transaksi {
        bigint id_transaksi PK
        varchar kode_transaksi UK
        int id_pengguna FK
        int id_pengurus FK
        varchar nama_pelanggan
        datetime tanggal
        enum status
        varchar tahap_proses
        varchar metode_pengiriman
        varchar alamat_jemput
    }

    detail_transaksi {
        int id_detail PK
        bigint id_transaksi FK
        int id_sampah FK
        decimal berat_kg
        decimal harga_saat_transaksi
        decimal subtotal
    }

    penarikan_saldo {
        bigint id_penarikan PK
        varchar kode_penarikan UK
        int id_pengguna FK
        bigint jumlah
        varchar bank_tujuan
        text nomor_rekening
        text nama_rekening
        varchar status
        varchar alasan_penolakan
        varchar referensi_transfer
    }
```

Skema aplikasi menggunakan penamaan tabel dan kolom berbahasa Indonesia yang didefinisikan pada `database/migrations/2026_11_25_000001_create_ecobank_tables.php`:

| Tabel | Primary Key | Keterangan & Kolom Kunci | Relasi Utama |
| :--- | :--- | :--- | :--- |
| `pengguna` | `id_pengguna` | Data akun anggota & pengurus (`nama`, `email`, `password`, `telepon`, `kecamatan`, `peran`, `saldo`, rekening terenkripsi) | `1:0..1` `pengurus`, `1:N` `transaksi`, `1:N` `penarikan_saldo` |
| `pengurus` | `id_pengurus` | Profil khusus admin bank sampah (`id_pengguna`, `jabatan`, `aktif`) | `1:1` `pengguna`, `1:N` `transaksi` |
| `jenis_sampah` | `id_sampah` | Katalog jenis & harga sampah per kg (`nama_sampah`, `kategori`, `harga_per_kg`, `aktif`) | `1:N` `detail_transaksi` |
| `transaksi` | `id_transaksi` | Header setoran sampah (`kode_transaksi`, `tanggal`, `status`, `tahap_proses`, `metode_pengiriman`, `alamat_jemput`) | `N:1` `pengguna`, `N:1` `pengurus`, `1:N` `detail_transaksi` |
| `detail_transaksi` | `id_detail` | Rincian item per transaksi (`berat_kg`, `harga_saat_transaksi`, `subtotal`) | `N:1` `transaksi`, `N:1` `jenis_sampah` |
| `penarikan_saldo` | `id_penarikan` | Pengajuan pencairan saldo (`kode_penarikan`, `jumlah`, `bank_tujuan`, rekening terenkripsi, `status`, `alasan_penolakan`, `referensi_transfer`) | `N:1` `pengguna` |

> **Catatan:** migrasi bawaan Laravel turut membuat tabel sistem `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, dan `failed_jobs`.

---

## Struktur Direktori

```text
ecobank_project_pbl/
├── app/
│   ├── Http/
│   │   ├── Controllers/        # Anggota, Autentikasi, Beranda, JenisSampah, Laporan, Penarikan, Peringkat, Profil, Transaksi
│   │   └── Middleware/         # EnsureRole (middleware role:admin|pengguna)
│   ├── Models/                 # User, Pengurus, WasteType, Transaction, TransactionDetail, Withdrawal
│   ├── Providers/              # AppServiceProvider (rate limiter auth & badge navbar admin)
│   ├── Services/               # AvailableBalanceService, MonthlyRankingService
│   └── Support/                # FormatAngka helper
├── config/
│   └── ecobank.php             # Daftar kecamatan, kategori sampah, metode penarikan, minimal saldo & lokasi loket
├── database/
│   ├── migrations/             # Skema ERD berbahasa Indonesia + tabel sistem Laravel
│   ├── seeders/                # DatabaseSeeder & WasteTypeSeeder (18 jenis sampah + akun admin demo)
│   └── ecobank_dummy_data.sql  # Data contoh opsional (10 anggota, transaksi & penarikan)
├── lang/id/                    # Pesan validasi bahasa Indonesia
├── public/
│   ├── images/                 # Gambar panduan pilah sampah & ilustrasi halaman
│   ├── js/                     # Skrip interaksi UI ringan (modal, filter, auth, profil, penarikan)
│   └── style.css               # Stylesheet utama aplikasi
├── resources/views/
│   ├── admin/                  # Dashboard, antrian transaksi, riwayat, harga, anggota, penarikan
│   ├── layouts/                # Layout utama (app.blade.php)
│   ├── partials/               # Komponen modal setor sampah anggota
│   ├── user/                   # Beranda, setor sampah, riwayat, penarikan saldo
│   └── *.blade.php             # Halaman publik, login, lupa password, profil, peringkat
├── routes/
│   └── web.php                 # Definisi seluruh rute web & proteksi middleware
├── tests/Feature/              # 53 automated feature tests (AutentikasiOtorisasiTest, EcoBankFlowTest, EcoBankSchemaMigrationTest)
└── SETUP_XAMPP.md              # Panduan instalasi lengkap di Windows/XAMPP
```

---

## Instalasi Lokal

### Prasyarat

- **PHP 8.2+** dengan ekstensi standar Laravel dan `pdo_mysql` aktif.
- **Composer 2**.
- **MySQL / MariaDB** (misalnya melalui XAMPP di Windows).

### Langkah Instalasi

1. **Clone repositori**

   ```bash
   git clone https://github.com/ABOOM124/ecobank_project_pbl.git
   cd ecobank_project_pbl
   ```

2. **Pasang dependency PHP**

   ```bash
   composer install
   ```

3. **Siapkan konfigurasi `.env` dan application key**

   - **Windows (PowerShell):**

     ```powershell
     if (-not (Test-Path .env)) { Copy-Item .env.example .env }
     php artisan key:generate
     ```

   - **Linux / macOS (Bash):**

     ```bash
     cp -n .env.example .env
     php artisan key:generate
     ```

   Sesuaikan pengaturan database di `.env` (`DB_HOST`, `DB_PORT`, `DB_DATABASE=ecobank`, `DB_USERNAME`, `DB_PASSWORD`). Zona waktu bawaan aplikasi adalah `Asia/Jakarta` (`+07:00`).

4. **Buat database dan jalankan migrasi + seeder**

   Buat database kosong bernama `ecobank` dengan collation `utf8mb4_unicode_ci` melalui phpMyAdmin atau klien MySQL, lalu jalankan:

   ```bash
   php artisan config:clear
   php artisan migrate --seed
   ```

5. **Jalankan server pengembangan**

   ```bash
   php artisan serve
   ```

   Akses aplikasi melalui browser di **`http://127.0.0.1:8000`**.

> Untuk panduan khusus pengguna Windows/XAMPP (termasuk konfigurasi phpMyAdmin dan manajemen admin via SQL), silakan baca [SETUP_XAMPP.md](SETUP_XAMPP.md).

### Data Dummy Opsional

Repositori menyertakan file [database/ecobank_dummy_data.sql](database/ecobank_dummy_data.sql) yang berisi contoh data **10 anggota** (password semua akun anggota: `password123`), **27 transaksi setoran**, rincian penimbangan, serta contoh permintaan penarikan saldo.

> **Catatan:** kolom `nomor_rekening` dan `nama_rekening` pada file dummy sudah dienkripsi menggunakan `APP_KEY` asal. Jika Anda memakai `APP_KEY` baru, perbarui ulang data rekening melalui form penarikan saldo atau gunakan data dari registrasi baru agar dapat didekripsi.

---

## Akun Bawaan & Manajemen Pengurus

Setelah menjalankan `php artisan migrate --seed`, sistem membuat akun admin demo secara idempoten (`firstOrCreate`):

| Peran | Email | Password |
| :--- | :--- | :--- |
| **Admin / Pengurus** | `admin@ecobank.id` | `admin12345` |

### Menambah atau Menonaktifkan Pengurus

1. Daftarkan akun baru melalui halaman `/masuk`.
2. Tambahkan `id_pengguna` tersebut ke tabel `pengurus` di database:

   ```sql
   INSERT INTO `pengurus` (`id_pengguna`, `jabatan`, `aktif`, `dibuat_pada`, `diperbarui_pada`)
   SELECT `id_pengguna`, 'Admin Bank Sampah', 1, NOW(), NOW()
   FROM `pengguna`
   WHERE `email` = 'email-admin@contoh.com';
   ```

3. Untuk mencabut akses pengurus tanpa menghapus riwayat transaksi yang pernah diproses, ubah kolom `aktif` menjadi `0`:

   ```sql
   UPDATE `pengurus` SET `aktif` = 0 WHERE `id_pengguna` = 1;
   ```

---

## Ringkasan Rute

Rute lengkap didefinisikan di [routes/web.php](routes/web.php):

### Publik & Autentikasi

| Method | URI | Keterangan | Middleware |
| :--- | :--- | :--- | :--- |
| `GET` | `/` | Landing page publik & statistik | — |
| `GET` | `/masuk` | Halaman login & registrasi | — |
| `POST` | `/masuk` | Proses login | `throttle:auth` |
| `POST` | `/daftar` | Proses registrasi anggota baru | `throttle:auth` |
| `GET` | `/lupa-password` | Form reset password | — |
| `POST` | `/lupa-password` | Proses reset password | `throttle:auth` |
| `POST` | `/keluar` | Logout & invalidasi sesi | `auth` |

### Anggota (`role:pengguna`)

| Method | URI | Keterangan |
| :--- | :--- | :--- |
| `GET` | `/beranda` | Dashboard anggota, saldo & panduan |
| `GET` / `POST` | `/setor-sampah` | Katalog harga aktif & pengajuan setoran |
| `GET` | `/riwayat` | Riwayat transaksi & ringkasan saldo |
| `PUT` | `/transaksi/{id}/batal` | Membatalkan setoran berstatus `pending` |
| `GET` | `/peringkat` | Papan peringkat kontributor bulanan |
| `GET` / `POST` | `/penarikan-saldo` | Halaman & pengajuan penarikan saldo |
| `POST` | `/penarikan-saldo/{id}/batal` | Membatalkan penarikan berstatus `pending` |

### Pengurus (`role:admin`)

| Method | URI | Keterangan |
| :--- | :--- | :--- |
| `GET` | `/admin/dashboard` | Dashboard operasional & grafik (`7d` / `30d` / `12m`) |
| `GET` | `/admin/transaksi` | Antrian transaksi & rekap bulanan |
| `PUT` | `/admin/transaksi/{id}` | Konfirmasi jemput, mulai & finalisasi penimbangan |
| `GET` | `/admin/riwayat` | Arsip riwayat transaksi bulanan |
| `GET` | `/admin/peringkat` | Papan peringkat bulanan (tampilan pengurus) |
| `GET` / `POST` | `/admin/layanan` | Katalog & tambah jenis sampah |
| `PUT` / `DELETE` | `/admin/layanan/{id}` | Ubah harga atau hapus jenis sampah |
| `GET` | `/admin/anggota` | Direktori anggota (cari & pagination) |
| `GET` | `/admin/laporan` | Pengalihan ke rekap bulan terpilih |
| `GET` | `/admin/laporan.csv` | Ekspor laporan transaksi bulanan ke CSV |
| `GET` | `/admin/penarikan` | Daftar pengajuan penarikan saldo |
| `PUT` | `/admin/penarikan/{id}` | Setujui, cairkan, atau tolak penarikan |

### Bersama (`auth`)

| Method | URI | Keterangan |
| :--- | :--- | :--- |
| `GET` / `PUT` | `/profil` | Lihat dan perbarui biodata serta kata sandi |

---

## Pengujian Otomatis

Aplikasi dilengkapi **53 feature tests** yang berjalan menggunakan database **SQLite `:memory:`** (sesuai `phpunit.xml`), sehingga tidak mengubah data MySQL lokal:

```bash
php artisan test
```

| File Pengujian | Jumlah Tes | Cakupan Utama |
| :--- | :---: | :--- |
| `tests/Feature/AutentikasiOtorisasiTest.php` | 15 | Registrasi, login, logout, lupa password, rate limiting, dan isolasi RBAC |
| `tests/Feature/EcoBankFlowTest.php` | 36 | Alur setoran antar/jemput, penimbangan, penarikan bank/e-wallet/Cash, peringkat, katalog harga, direktori anggota, dan ekspor CSV |
| `tests/Feature/EcoBankSchemaMigrationTest.php` | 2 | Validasi skema ERD berbahasa Indonesia, constraint enum, dan seeding awal |

---

## Dokumentasi Tambahan

- [Panduan Setup Windows / XAMPP](SETUP_XAMPP.md) — langkah instalasi lokal dan pengelolaan akun pengurus.
- [Konfigurasi Aplikasi (config/ecobank.php)](config/ecobank.php) — daftar kecamatan, kategori sampah, metode penarikan, batas minimal, dan info loket.
- [Definisi Rute Web (routes/web.php)](routes/web.php) — peta lengkap seluruh endpoint dan middleware otorisasi.

---

## Lisensi

Proyek ini dirilis di bawah lisensi **MIT** (mengikuti deklarasi pada `composer.json`).
