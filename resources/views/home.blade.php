{{-- Halaman depan publik EcoBank (BerandaPublikController@index) dengan statistik dan lokasi layanan. --}}
<!doctype html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="theme-color" content="#064d3f" />
    <meta name="description"
        content="EcoBank membantu Anda mengelola sampah, menabung, dan menjaga lingkungan dengan lebih mudah." />
    <title>EcoBank — Kelola Sampah, Jaga Lingkungan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('style.css') }}" />
</head>

@php
    $pengguna = auth()->user();
    $tujuanUtama = $pengguna
        ? ($pengguna->isAdmin() ? route('admin.dashboard') : route('user.home'))
        : route('login');
@endphp

<body class="landing-page">
    <header class="site-header landing-header">
        <a class="brand" href="{{ route('home') }}">EcoBank<span>.</span></a>
        <button class="menu-toggle" type="button" aria-label="Buka navigasi" aria-expanded="false">☰</button>
        <nav class="main-nav" aria-label="Navigasi utama">
            <a href="#tentang">Tentang</a>
            <a href="#layanan">Layanan</a>
            <a href="{{ $tujuanUtama }}">{{ $pengguna ? 'Dashboard' : 'Mulai' }}</a>
            <a class="nav-button" href="{{ $pengguna ? $tujuanUtama : route('login') }}">{{ $pengguna ? 'Buka Akun' : 'Masuk' }}</a>
        </nav>
    </header>

    <main>
        <section class="hero">
            <div class="hero-shade"></div>
            <div class="hero-content">
                <p class="eyebrow">Sampahmu punya nilai</p>
                <h1>Kelola Sampah Lebih Mudah,<br />Bersama <span>EcoBank</span></h1>
                <p class="hero-copy">
                    Platform pengelolaan bank sampah yang membantu masyarakat
                    menyetorkan sampah, mencatat transaksi, dan memantau saldo dengan
                    lebih praktis.
                </p>
                <div class="hero-actions">
                    <a class="button button-primary" href="{{ $tujuanUtama }}">Mulai sekarang <span aria-hidden="true">→</span></a>
                    <a class="button button-outline-light" href="#tentang">Kenali EcoBank</a>
                </div>
            </div>
            <a class="scroll-hint" href="#tentang">Gulir untuk menjelajah <span aria-hidden="true">↓</span></a>
        </section>

        <section class="section about-section" id="tentang">
            <div class="section-heading">
                <p class="eyebrow eyebrow-green">Dari kebiasaan kecil</p>
                <h2>Tentang <span>EcoBank</span></h2>
                <p>
                    Mengubah cara kita melihat sampah: bukan akhir, melainkan awal dari
                    sesuatu yang lebih baik.
                </p>
            </div>
            <div class="about-grid">
                <article>
                    <span class="icon-bubble" aria-hidden="true">♻</span>
                    <h3>Mengelola sampah, menjaga lingkungan</h3>
                    <p>
                        Kami hadir untuk membantu proses pengelolaan bank sampah menjadi
                        lebih mudah, teratur, dan efisien. Setiap setoran tercatat, setiap
                        langkah membawa dampak.
                    </p>
                </article>
                <article class="mission-card">
                    <span class="icon-bubble" aria-hidden="true">🌱</span>
                    <h3>Tujuan kami</h3>
                    <p>
                        Membangun sistem pengelolaan bank sampah yang mudah digunakan,
                        terorganisir, dan transparan, serta mendorong masyarakat untuk
                        lebih peduli terhadap lingkungan.
                    </p>
                </article>
            </div>
        </section>

        <section class="pickup-banner" id="layanan">
            <div class="pickup-overlay"></div>
            <div class="pickup-content">
                <p class="eyebrow">Praktis dari rumah</p>
                <h2>Sampahmu, kami jemput.<br />Cuanmu, kamu dapat.</h2>
                <p>
                    Sampah menumpuk di rumah? Kumpulkan, request penjemputan lewat
                    aplikasi, dan jadikan sampahmu lebih bernilai.
                </p>
                <a class="button button-primary button-small" href="{{ $pengguna && !$pengguna->isAdmin() ? route('user.deposit') : $tujuanUtama }}">
                    Ajukan setoran <span aria-hidden="true">→</span>
                </a>
            </div>
        </section>

        <section class="section impact-section">
            <div class="section-heading">
                <p class="eyebrow eyebrow-green">Bersama kita bisa</p>
                <h2>Gerakan kecil, dampak besar</h2>
                <p>
                    Terhubung dengan komunitas dan titik bank sampah di sekitar Anda.
                </p>
            </div>
            {{-- Statistik dampak nyata dari database dan kartu lokasi resmi Bank Sampah. --}}
            <div class="impact-grid">
                <div class="impact-stat">
                    <strong>{{ number_format($statistikPublik['jumlahPengguna'], 0, ',', '.') }}</strong>
                    <span>Pengguna aktif</span>
                </div>
                <div class="impact-stat">
                    <strong>{{ \App\Support\FormatAngka::beratKg($statistikPublik['beratBulanIni']) }}</strong>
                    <span>Sampah terkumpul bulan ini</span>
                </div>
                <div class="impact-stat">
                    <strong>{{ number_format($statistikPublik['transaksiMingguIni'], 0, ',', '.') }}</strong>
                    <span>Transaksi minggu ini</span>
                </div>
            </div>
            @php
                $lokasiBank = config('ecobank.lokasi_bank_sampah');
            @endphp
            <div class="map-card" role="img" aria-label="Ilustrasi peta titik layanan {{ $lokasiBank['nama'] }}">
                <span class="map-road road-one"></span>
                <span class="map-road road-two"></span>
                <span class="map-road road-three"></span>
                <span class="map-pin pin-one">♻</span>
                <span class="map-pin pin-two">♻</span>
                <span class="map-pin pin-three">♻</span>
                <div class="map-label">
                    <span class="status-dot"></span>
                    <span>{{ $lokasiBank['nama'] }} · {{ $lokasiBank['alamat'] }} ({{ $lokasiBank['jam_operasional'] }})</span>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <a class="brand" href="{{ route('home') }}">EcoBank<span>.</span></a>
        <p>Lebih bijak mengelola sampah, lebih baik untuk bumi.</p>
        <a href="{{ $tujuanUtama }}">Masuk ke EcoBank <span aria-hidden="true">→</span></a>
    </footer>
    <script src="{{ asset('js/common.js') }}"></script>
</body>

</html>
