{{-- Halaman error 404 kustom berbahasa Indonesia dengan tautan kembali sesuai peran pengguna. --}}
<!doctype html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="theme-color" content="#f3f5f2" />
    <title>Halaman Tidak Ditemukan — EcoBank</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('style.css') }}" />
</head>

@php
    $pengguna = auth()->user();
    $urlBeranda = $pengguna
        ? ($pengguna->isAdmin() ? route('admin.dashboard') : route('user.home'))
        : route('home');
@endphp

<body class="app-page error-page">
    <main class="error-shell">
        <article class="error-card">
            <a class="brand" href="{{ $urlBeranda }}">EcoBank<span>.</span></a>
            <p class="eyebrow eyebrow-green">Kesalahan 404</p>
            <h1>Halaman tidak ditemukan</h1>
            <p>Maaf, alamat halaman yang Anda tuju tidak tersedia atau sudah dipindahkan.</p>
            <div class="error-actions">
                <a class="button button-primary" href="{{ $urlBeranda }}">← Kembali ke beranda</a>
            </div>
        </article>
    </main>
</body>

</html>
