{{-- Layout utama halaman terautentikasi (navbar sesuai peran, konten halaman, dan modal keluar). --}}
<!doctype html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="theme-color" content="#f3f5f2" />
    <meta name="description" content="@yield('description', 'Platform pengelolaan bank sampah EcoBank.')" />
    <title>@yield('title', 'EcoBank')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    @stack('head')
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('style.css') }}" />
</head>

@php
    $penggunaAktif = auth()->user();
    $adalahAdmin = $penggunaAktif->isAdmin();
    $berandaUrl = $adalahAdmin ? route('admin.dashboard') : route('user.home');
@endphp

<body class="@yield('body-class', 'app-page')" data-page="@yield('page-id')" data-account-role="{{ $penggunaAktif->peran }}">
    <header class="app-header">
        <a class="brand" href="{{ $berandaUrl }}">EcoBank<span>.</span></a>
        <button class="menu-toggle" type="button" aria-label="Buka navigasi" aria-expanded="false">☰</button>

        {{-- Menu navigasi disesuaikan dengan peran akun yang sedang login (admin atau anggota). --}}
        <nav class="app-nav" aria-label="Navigasi utama">
            @if ($adalahAdmin)
                <a class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">Beranda</a>
                <a class="{{ request()->routeIs('admin.transactions') ? 'active' : '' }}" href="{{ route('admin.transactions') }}">
                    Transaksi <span class="nav-count" data-pending-count>{{ $jumlahTransaksiMenunggu ?? 0 }}</span>
                </a>
                <a class="{{ request()->routeIs('admin.history') ? 'active' : '' }}" href="{{ route('admin.history') }}">Riwayat</a>
                <a class="{{ request()->routeIs('admin.ranking') ? 'active' : '' }}" href="{{ route('admin.ranking') }}">Peringkat</a>
                <a class="{{ request()->routeIs('admin.prices') ? 'active' : '' }}" href="{{ route('admin.prices') }}">Layanan</a>
            @else
                <a class="{{ request()->routeIs('user.home') ? 'active' : '' }}" href="{{ route('user.home') }}">Beranda</a>
                <a class="{{ request()->routeIs('user.deposit') ? 'active' : '' }}" href="{{ route('user.deposit') }}">Setor Sampah</a>
                <a class="{{ request()->routeIs('user.history') ? 'active' : '' }}" href="{{ route('user.history') }}">Riwayat</a>
                <a class="{{ request()->routeIs('user.ranking') ? 'active' : '' }}" href="{{ route('user.ranking') }}">Peringkat</a>
            @endif
        </nav>

        <div class="profile-control" data-profile-control>
            <button class="profile-button {{ $adalahAdmin ? '' : 'user-profile' }}" type="button"
                aria-label="Buka menu profil" aria-haspopup="true" aria-expanded="false"
                aria-controls="profile-menu" data-profile-toggle>{{ $penggunaAktif->inisial() }}</button>
            <div class="profile-dropdown" id="profile-menu" hidden>
                <strong data-profile-name>{{ $penggunaAktif->nama }}</strong>
                <a href="{{ route('profile') }}">Profil</a>
                @if ($adalahAdmin)
                    <a href="{{ route('admin.members') }}">Anggota</a>
                    <a href="{{ route('admin.withdrawals') }}">Penarikan</a>
                @endif
                <button type="button" data-profile-logout>Keluar</button>
            </div>
        </div>
    </header>

    <main class="@yield('main-class', 'app-main')">
        @yield('content')
    </main>

    @stack('modals')

    {{-- Dialog konfirmasi logout menggunakan form POST standar ke route `logout`. --}}
    <dialog class="confirm-dialog logout-confirm-dialog" data-logout-dialog aria-labelledby="logout-confirm-title">
        <span class="confirm-icon danger" aria-hidden="true">!</span>
        <h2 id="logout-confirm-title">Yakin ingin keluar?</h2>
        <p>Anda perlu masuk kembali untuk mengakses akun EcoBank.</p>
        <div class="dialog-actions">
            <button class="button button-secondary" type="button" data-logout-cancel>Batal</button>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="button button-cancel" type="submit">Ya, keluar</button>
            </form>
        </div>
    </dialog>

    <footer class="app-footer">
        <a class="brand" href="{{ $berandaUrl }}">EcoBank<span>.</span></a>
        <span>@yield('footer-tagline', 'Lebih bijak mengelola sampah, lebih baik untuk bumi.')</span>
    </footer>

    <script src="{{ asset('js/common.js') }}"></script>
    @stack('scripts')
</body>

</html>
