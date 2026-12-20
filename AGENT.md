# PRD & AGENT.md — EcoBank (Aplikasi Pengelolaan Bank Sampah)

> **Konteks Proyek:** Dokumentasi kebutuhan produk (PRD) dan panduan arsitektur teknis untuk pengembangan website **EcoBank** (TRPL1-103, Politeknik Negeri Batam — Dokumen RPL1-103, Revisi 1).

---

## 1. Ringkasan Produk

**EcoBank** adalah aplikasi pengelolaan bank sampah berbasis web yang mendigitalisasi operasional pencatatan setoran sampah, konversi otomatis ke saldo Rupiah, penarikan saldo, serta rekapitulasi transaksi untuk mengatasi kendala pencatatan manual dan meningkatkan transparansi informasi bagi nasabah maupun pengelola.

### Batasan Ruang Lingkup (Scope)
- Mendukung operasional **satu bank sampah** (bukan sistem multi-tenant).
- Satu bank sampah dapat memiliki **beberapa akun Pengurus/Admin** yang mengakses sistem yang sama.
- **Registrasi mandiri** melalui website hanya diperuntukkan bagi **User (Nasabah)**.
- **Akun Pengurus** disediakan oleh pihak bank sampah (terdaftar di tabel `pengguna` dan terhubung ke tabel `pengurus` dengan status `aktif = true`).

---

## 2. Tech Stack & Arsitektur

- **Backend Framework:** Laravel (PHP) — menggunakan autentikasi sesi bawaan (`remember_token`, `sessions`, `cache`, `jobs`, `job_batches`, `failed_jobs`, `migrations`).
- **Database:** MySQL / MariaDB dengan storage engine **InnoDB** (mendukung transaksi ACID & row-level locking).
- **Arsitektur Layer:**
  1. **Pengguna:** User (Nasabah) & Pengurus (Admin Bank Sampah)
  2. **Akses:** Autentikasi & Role-Based Access Control (RBAC)
  3. **Backend Services:** Keamanan & Pengguna, Transaksi & Saldo, Pelaporan & Notifikasi
  4. **Data:** Basis data relasional terpusat

---

## 3. Peran Pengguna & Hak Akses

| Peran | Tabel / Flag | Hak Akses Utama |
|---|---|---|
| **User (Nasabah)** | `pengguna.peran = 'pengguna'` | Registrasi mandiri, login/logout, lihat dashboard pribadi & saldo, lihat katalog harga sampah (read-only), ajukan setoran sampah, ajukan penarikan saldo, lihat riwayat transaksi pribadi, lihat papan peringkat, kelola profil & password. |
| **Pengurus (Admin)** | Relasi `1:0..1` di tabel `pengurus` dengan `aktif = 1` | Login/logout (ditolak jika `aktif = 0`), dashboard operasional global & grafik mingguan, kelola & timbang setoran masuk, verifikasi/setujui/tolak penarikan saldo, CRUD katalog jenis & harga sampah, lihat riwayat transaksi & ekspor CSV, lihat laporan/data setoran total, lihat peringkat. |

---

## 4. Kebutuhan Fungsional (Functional Requirements)

- **F001 — Registrasi Akun User:** Pendaftaran mandiri dengan validasi email unik dan field wajib. Peran default: `pengguna`, saldo awal: `0.00`.
- **F002 — Penyediaan Akun Pengurus:** Akun Pengurus disediakan sistem dan hanya dapat login jika `pengurus.aktif = true`.
- **F003 — Autentikasi & Otorisasi (RBAC):** Verifikasi kredensial saat login, redirect ke dashboard sesuai peran. User biasa wajib diblokir (HTTP `403` atau redirect) jika mengakses URL admin.
- **F004 — Manajemen Sesi Login/Logout:** Login dengan penanganan error ("Email atau Password Salah"), logout dengan konfirmasi & penghapusan sesi aktif sehingga tombol Back/akses langsung URL internal tidak menampilkan dashboard.
- **F005 — Pencatatan Setoran Sampah:** User mengajukan permintaan setoran (memilih jenis sampah & metode: *antar mandiri* / *jemput*). Pengurus menimbang dan mengonfirmasi `berat_kg` (wajib > 0).
- **F006 — Pencatatan Penarikan Saldo:** User mengajukan penarikan saldo (bank/e-wallet/cash) minimal **Rp 5.000** (kelipatan **Rp 1.000**). Pengurus meninjau, menyetujui, atau menolak (dengan `alasan_penolakan`).
- **F007 — Rekapitulasi Transaksi:** Pengurus melihat daftar transaksi per bulan (filter bulan, status, jenis sampah), aktivitas petugas, dan data setoran total (tonase & nilai Rp), termasuk opsi **Unduh CSV**.
- **F008 — Informasi Saldo User:** Menampilkan saldo real-time milik user dari kolom `pengguna.saldo`.
- **F009 — Riwayat Transaksi User:** Menampilkan riwayat setoran & penarikan kronologis khusus milik user yang sedang login (terisolasi antar akun).
- **F010 — Informasi Jenis & Harga Sampah:** Katalog harga per kilogram (Plastik, Kertas, Logam, Kaca, dll.). Pengurus dapat menambah/mengedit harga; User hanya dapat melihat (tanpa tombol edit/tambah).
- **F011 — Perhitungan Nilai Setoran Otomatis:** `subtotal = berat_kg * harga_saat_transaksi`. Nilai transaksi lama **wajib** tetap menggunakan harga historis (`harga_saat_transaksi`) meskipun katalog harga diperbarui.
- **F012 — Penyimpanan & Konsistensi Transaksi:** Gunakan `DB::transaction()` saat menyimpan setoran/penarikan dan memperbarui `pengguna.saldo` agar terjadi rollback jika gagal.
- **F013 — Pengelolaan Profil & Kata Sandi:** Edit profil (nama, telepon, alamat, dll.) dan ubah password dengan validasi password lama dan konfirmasi password baru.
- **F014 — Peringkat Transaksi User (Leaderboard):** Urutan peringkat user berdasarkan total akumulasi berat setoran terbesar. Transaksi berstatus `dibatalkan`/`ditolak` **tidak** dihitung.

---

## 5. Kebutuhan Non-Fungsional

- **Performance:** Halaman dan pemrosesan transaksi merespons dalam waktu wajar tanpa mengganggu operasional loket.
- **Efficiency:** Struktur kode Laravel dan basis data terorganisasi serta mudah dikembangkan.
- **Responsive:** Antarmuka responsif untuk desktop maupun perangkat seluler.
- **Usability:** Bahasa Indonesia yang jelas, navigasi intuitif, dan pembedaan menu yang tegas antara User dan Pengurus.
- **Reliability:** Konsistensi data transaksi, saldo, dan riwayat menggunakan transaksi database InnoDB (ACID).

---

## 6. Skema Basis Data Relasional

### Relasi Utama
- `pengguna` (1) — (0..1) `pengurus` (*Merupakan*)
- `pengguna` (1) — (N) `transaksi` (*Melakukan*)
- `pengurus` (1) — (N) `transaksi` (*Mengelola*)
- `transaksi` (1) — (N) `detail_transaksi` (*Memiliki*)
- `jenis_sampah` (1) — (N) `detail_transaksi` (*Dicatat_Dalam*)
- `pengguna` (1) — (N) `penarikan_saldo` (*Mengajukan*)

### Daftar Tabel Operasional

#### 1. `pengguna`
- `id_pengguna` (`INT UNSIGNED`, PK, Auto-Increment)
- `nama` (`VARCHAR(100)`, NOT NULL)
- `alamat` (`VARCHAR(255)`, NULL)
- `email` (`VARCHAR(254)`, UNIQUE, NOT NULL)
- `password` (`VARCHAR(255)`, NOT NULL, *hashed*)
- `telepon` (`VARCHAR(20)`, NULL)
- `kecamatan` (`VARCHAR(30)`, NULL)
- `peran` (`VARCHAR(20)`, NOT NULL, default: `'pengguna'`)
- `saldo` (`DECIMAL(15,2)`, NOT NULL, default: `0.00`)
- `bank_tujuan` (`VARCHAR(30)`, NULL)
- `nomor_rekening` (`TEXT`, NULL, *encrypted*)
- `nama_rekening` (`TEXT`, NULL, *encrypted*)
- `remember_token` (`VARCHAR(100)`, NULL)
- `dibuat_pada` / `diperbarui_pada` (`TIMESTAMP`, NULL)

#### 2. `pengurus`
- `id_pengurus` (`INT UNSIGNED`, PK, Auto-Increment)
- `id_pengguna` (`INT UNSIGNED`, UNIQUE FK → `pengguna.id_pengguna`)
- `jabatan` (`VARCHAR(60)`, NOT NULL, default: `'Admin Bank Sampah'`)
- `aktif` (`BOOLEAN` / `TINYINT(1)`, NOT NULL, default: `1`)
- `dibuat_pada` / `diperbarui_pada` (`TIMESTAMP`, NULL)

#### 3. `jenis_sampah`
- `id_sampah` (`INT UNSIGNED`, PK, Auto-Increment)
- `nama_sampah` (`VARCHAR(100)`, NOT NULL)
- `kategori` (`VARCHAR(20)`, NOT NULL, default: `'Plastik'`)
- `harga_per_kg` (`DECIMAL(15,2)`, NOT NULL)
- `aktif` (`TINYINT(1)`, NOT NULL, default: `1`)
- `dibuat_pada` / `diperbarui_pada` (`TIMESTAMP`, NULL)

#### 4. `transaksi`
- `id_transaksi` (`BIGINT UNSIGNED`, PK, Auto-Increment)
- `kode_transaksi` (`VARCHAR(24)`, UNIQUE, NOT NULL)
- `id_pengguna` (`INT UNSIGNED`, NULL FK → `pengguna.id_pengguna`)
- `id_pengurus` (`INT UNSIGNED`, NULL FK → `pengurus.id_pengurus`)
- `nama_pelanggan` (`VARCHAR(100)`, NOT NULL)
- `tanggal` (`DATETIME`, NOT NULL)
- `status` (`VARCHAR(20)`, NOT NULL, default: `'pending'`) — misal: `pending`, `diproses`, `selesai`, `batal`
- `tahap_proses` (`VARCHAR(30)`, NOT NULL, default: `'requested'`)
- `metode_pengiriman` (`VARCHAR(20)`, NOT NULL, default: `'self_delivery'`) — misal: *antar mandiri* / *jemput*
- `alamat_jemput` (`VARCHAR(255)`, NULL)
- `dibuat_pada` / `diperbarui_pada` (`TIMESTAMP`, NULL)

#### 5. `detail_transaksi`
- `id_detail` (`INT UNSIGNED`, PK, Auto-Increment)
- `id_transaksi` (`BIGINT UNSIGNED`, FK → `transaksi.id_transaksi`)
- `id_sampah` (`INT UNSIGNED`, FK → `jenis_sampah.id_sampah`)
- `berat_kg` (`DECIMAL(10,2)`, NOT NULL, default: `0.00`)
- `harga_saat_transaksi` (`DECIMAL(15,2)`, NOT NULL, default: `0.00`)
- `subtotal` (`DECIMAL(15,2)`, NOT NULL, default: `0.00`)

#### 6. `penarikan_saldo`
- `id_penarikan` (`BIGINT UNSIGNED`, PK, Auto-Increment)
- `kode_penarikan` (`VARCHAR(30)`, UNIQUE, NOT NULL)
- `id_pengguna` (`INT UNSIGNED`, FK → `pengguna.id_pengguna`)
- `jumlah` (`BIGINT UNSIGNED`, NOT NULL)
- `bank_tujuan` (`VARCHAR(30)`, NOT NULL)
- `nomor_rekening` (`TEXT`, NOT NULL, *encrypted*)
- `nama_rekening` (`TEXT`, NOT NULL, *encrypted*)
- `status` (`VARCHAR(20)`, NOT NULL, default: `'pending'`) — `pending`, `disetujui`, `dibayar`, `ditolak`
- `alasan_penolakan` (`VARCHAR(255)`, NULL)
- `referensi_transfer` (`VARCHAR(100)`, NULL)
- `ditinjau_pada` / `dibayar_pada` / `dibuat_pada` / `diperbarui_pada` (`TIMESTAMP`, NULL)

---

## 7. Peta Halaman & Rute Utama

- **Publik:** Landing Page (`/`), Login (`/login`), Register (`/register`).
- **User:**
  - `/beranda` — Dashboard User (saldo real-time, akses cepat, panduan pilah sampah, kontributor teratas).
  - Setor Sampah — Katalog harga aktif & form pengajuan setoran.
  - Riwayat — Tabel riwayat setoran & status + panel saldo masuk.
  - Tarik Saldo — Form pengajuan penarikan & riwayat penarikan.
  - Peringkat — Leaderboard kontributor berdasarkan berat setoran.
  - Profil — Edit data diri & ubah password.
- **Pengurus (Admin):**
  - Dashboard Admin — Total nilai setoran, total berat, grafik aktivitas 7 hari, transaksi terbaru.
  - `/admin/