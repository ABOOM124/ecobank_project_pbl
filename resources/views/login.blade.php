{{-- Halaman masuk & pendaftaran akun (AutentikasiController) dengan perpindahan mode login/register. --}}
<!doctype html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="theme-color" content="#e5f9eb" />
    <meta name="description" content="Masuk atau daftar akun EcoBank untuk mengelola setoran sampah." />
    <title>{{ old('auth_mode', session('auth_mode', 'login')) === 'register' ? 'Daftar' : 'Masuk' }} — EcoBank</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('style.css') }}" />
</head>

@php
    // Menjaga tab form aktif tetap pada mode terakhir ketika terjadi error validasi.
    $authMode = old('auth_mode', session('auth_mode', 'login')) === 'register' ? 'register' : 'login';
    $isRegisterMode = $authMode === 'register';
@endphp

<body class="auth-page">
    <main class="auth-shell" data-auth-shell data-mode="{{ $authMode }}">
        <section class="auth-brand-panel" aria-label="Tentang EcoBank">
            <a class="auth-brand-logo" href="{{ route('home') }}">Eco<span>Bank</span></a>
            <div class="auth-brand-copy">
                <h1>Sampahmu,<br />jadi lebih<br />berarti.</h1>
                <p>
                    Kelola sampah, kumpulkan saldo, dan ikut berkontribusi dalam
                    menciptakan lingkungan yang lebih bersih.
                </p>
            </div>
            <div class="auth-impact" aria-label="Dampak EcoBank">
                <div><strong>{{ \App\Support\FormatAngka::beratKg($statistikMasuk['totalBeratSampah']) }}</strong><span>Sampah Terkumpul</span></div>
                <div><strong>{{ number_format($statistikMasuk['jumlahPengguna'], 0, ',', '.') }}</strong><span>Pengguna</span></div>
                <div><strong>{{ number_format($statistikMasuk['jumlahSetoran'], 0, ',', '.') }}</strong><span>Setoran</span></div>
            </div>
        </section>

        <section class="auth-form-panel" aria-labelledby="auth-title">
            <div class="auth-form-content">
                <h2 id="auth-title" data-auth-title>{{ $isRegisterMode ? 'Buat Akun EcoBank' : 'Selamat Datang' }}</h2>
                <p class="auth-subtitle" data-auth-subtitle>
                    {{ $isRegisterMode ? 'Daftar untuk mulai mengelola setoranmu' : 'Masuk ke akun EcoBank kamu' }}
                </p>

                {{-- Form login standar ke POST /masuk. --}}
                <form class="auth-form" method="POST" action="{{ route('login.submit') }}" data-auth-form="login"
                    autocomplete="on" @if ($isRegisterMode) hidden @endif>
                    @csrf
                    <input type="hidden" name="auth_mode" value="login" />

                    <label for="login-email">Email</label>
                    <input id="login-email" name="email" type="email" autocomplete="email"
                        value="{{ $isRegisterMode ? '' : old('email') }}" required />
                    @if (! $isRegisterMode)
                        @error('email')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    @endif

                    <label for="login-password">Password</label>
                    <input id="login-password" name="password" type="password" autocomplete="current-password" minlength="8" required />
                    @if (! $isRegisterMode)
                        @error('password')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    @endif

                    <div class="auth-options">
                        <label class="remember-option">
                            <input type="checkbox" name="remember" value="1" @checked(! $isRegisterMode && old('remember')) />
                            <span>Ingat saya</span>
                        </label>
                        <button class="auth-inline-button" type="button" data-forgot-password>Lupa Password?</button>
                    </div>
                    <button class="auth-submit" type="submit">Masuk ke EcoBank</button>
                </form>

                {{-- Form pendaftaran anggota baru ke POST /daftar. --}}
                <form class="auth-form register-form" method="POST" action="{{ route('register.submit') }}"
                    data-auth-form="register" autocomplete="on" @if (! $isRegisterMode) hidden @endif>
                    @csrf
                    <input type="hidden" name="auth_mode" value="register" />

                    <label for="register-name">Nama lengkap</label>
                    <input id="register-name" name="name" type="text" autocomplete="name" maxlength="100"
                        value="{{ $isRegisterMode ? old('name') : '' }}" required />
                    @if ($isRegisterMode)
                        @error('name')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    @endif

                    <label for="register-email">Email</label>
                    <input id="register-email" name="email" type="email" autocomplete="email"
                        value="{{ $isRegisterMode ? old('email') : '' }}" required />
                    @if ($isRegisterMode)
                        @error('email')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    @endif

                    <label for="register-phone">Nomor telepon</label>
                    <input id="register-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel"
                        minlength="8" maxlength="20" pattern="[0-9+() -]{8,20}"
                        value="{{ $isRegisterMode ? old('phone') : '' }}" required />
                    @if ($isRegisterMode)
                        @error('phone')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    @endif

                    <label for="register-district">Kecamatan</label>
                    <select id="register-district" name="district" autocomplete="address-level2" required>
                        <option value="" @selected(! $isRegisterMode || ! old('district')) disabled>Pilih kecamatan</option>
                        @foreach (config('ecobank.kecamatan') as $kecamatan)
                            <option value="{{ $kecamatan }}" @selected($isRegisterMode && old('district') === $kecamatan)>
                                {{ $kecamatan }}
                            </option>
                        @endforeach
                    </select>
                    @if ($isRegisterMode)
                        @error('district')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    @endif

                    <label for="register-password">Password</label>
                    <input id="register-password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required />
                    @if ($isRegisterMode)
                        @error('password')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    @endif

                    <label for="register-confirm-password">Konfirmasi password</label>
                    <input id="register-confirm-password" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="72" required />

                    <button class="auth-submit" type="submit">Daftar ke EcoBank</button>
                </form>

                <p class="auth-feedback {{ session('success') ? 'is-success' : '' }}" data-auth-feedback role="status" aria-live="polite">
                    {{ session('success') ?? ($errors->any() ? $errors->first() : '') }}
                </p>
                <div class="auth-divider"><span>atau</span></div>
                <p class="auth-switch-copy" data-auth-switch-copy>
                    {{ $isRegisterMode ? 'Sudah punya akun?' : 'Belum punya akun?' }}
                    <button class="auth-inline-button" type="button" data-auth-switch="{{ $isRegisterMode ? 'login' : 'register' }}">
                        {{ $isRegisterMode ? 'Masuk sekarang' : 'Daftar sekarang' }}
                    </button>
                </p>
                <p class="auth-back"><a href="{{ route('home') }}">← Kembali ke beranda</a></p>
            </div>
        </section>
    </main>

    <script src="{{ asset('js/common.js') }}"></script>
    <script src="{{ asset('js/auth.js') }}"></script>
</body>

</html>
