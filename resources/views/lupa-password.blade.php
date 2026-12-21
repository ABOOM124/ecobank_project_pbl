{{-- Halaman lupa password sederhana (AutentikasiController) menggunakan verifikasi email dan nomor telepon. --}}
<!doctype html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="theme-color" content="#e5f9eb" />
    <meta name="description" content="Ubah password akun EcoBank menggunakan email dan nomor telepon terdaftar." />
    <title>Lupa Password — EcoBank</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('style.css') }}" />
</head>

<body class="auth-page">
    <main class="auth-shell">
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

        <section class="auth-form-panel" aria-labelledby="forgot-title">
            <div class="auth-form-content">
                <h2 id="forgot-title">Lupa Password</h2>
                <p class="auth-subtitle">Masukkan email dan nomor telepon terdaftar untuk membuat password baru</p>

                {{-- Form ubah password sederhana ke POST /lupa-password. --}}
                <form class="auth-form" method="POST" action="{{ route('password.forgot.submit') }}">
                    @csrf

                    <label for="forgot-email">Email</label>
                    <input id="forgot-email" name="email" type="email" autocomplete="email"
                        value="{{ old('email') }}" required />
                    @error('email')
                        <small class="field-error">{{ $message }}</small>
                    @enderror

                    <label for="forgot-phone">Nomor telepon</label>
                    <input id="forgot-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel"
                        minlength="8" maxlength="20" value="{{ old('phone') }}" required />
                    @error('phone')
                        <small class="field-error">{{ $message }}</small>
                    @enderror

                    <label for="forgot-password">Password baru</label>
                    <input id="forgot-password" name="password" type="password" autocomplete="new-password"
                        minlength="8" maxlength="72" required />
                    @error('password')
                        <small class="field-error">{{ $message }}</small>
                    @enderror

                    <label for="forgot-password-confirmation">Konfirmasi password baru</label>
                    <input id="forgot-password-confirmation" name="password_confirmation" type="password"
                        autocomplete="new-password" minlength="8" maxlength="72" required />

                    <button class="auth-submit" type="submit">Ubah Password</button>
                </form>

                <p class="auth-feedback" role="status" aria-live="polite">
                    {{ $errors->any() ? $errors->first() : '' }}
                </p>
                <div class="auth-divider"><span>atau</span></div>
                <p class="auth-switch-copy">
                    Sudah ingat password?
                    <a class="auth-inline-button" href="{{ route('login') }}">Masuk sekarang</a>
                </p>
                <p class="auth-back"><a href="{{ route('home') }}">← Kembali ke beranda</a></p>
            </div>
        </section>
    </main>
</body>

</html>
