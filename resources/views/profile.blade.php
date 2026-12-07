{{-- Halaman profil bersama untuk admin dan anggota (ProfilController) lengkap dengan modal edit. --}}
@extends('layouts.app')

@section('title', 'Profil — EcoBank')
@section('body-class', 'app-page user-tool-page')
@section('page-id', 'profile')
@section('main-class', 'app-main profile-page-main')

@php
    $pengguna = auth()->user();
    $adalahAdmin = $pengguna->isAdmin();
@endphp

@section('content')
    <div class="page-intro profile-page-intro" data-profile-page>
        <div>
            <p class="eyebrow eyebrow-green">Akun EcoBank</p>
            <h1>Profil</h1>
            <p>{{ $adalahAdmin ? 'Kelola akun pengurus dan operasional bank sampah.' : 'Kelola akun, setoran, dan aktivitas EcoBank kamu.' }}</p>
        </div>
        <a class="button button-secondary" href="{{ $adalahAdmin ? route('admin.dashboard') : route('user.home') }}">
            ← Kembali ke beranda
        </a>
    </div>

    @if (session('success'))
        <p class="user-status profile-feedback is-success" data-profile-status role="status" aria-live="polite">
            {{ session('success') }}
        </p>
    @elseif ($errors->any())
        <p class="user-status profile-feedback" data-profile-status role="status" aria-live="polite">
            {{ $errors->first() }}
        </p>
    @endif

    <div class="profile-dashboard-layout">
        <aside class="profile-side-card">
            <span class="profile-avatar-large" data-profile-avatar>{{ $pengguna->inisial() }}</span>
            <h2 data-profile-heading>{{ $pengguna->nama }}</h2>
            <p data-profile-email>{{ $pengguna->email }}</p>
            <span class="profile-location">
                <span aria-hidden="true">⌖</span>
                <span data-profile-district>{{ $pengguna->kecamatan ?: '—' }}</span>
            </span>
            <span class="profile-role" data-profile-role>{{ $adalahAdmin ? 'Pengurus' : 'Anggota EcoBank' }}</span>

            {{-- Kartu samping menampilkan ringkasan statistik sesuai peran akun. --}}
            @if ($adalahAdmin)
                <dl class="profile-side-stats">
                    <div>
                        <dt>Total transaksi</dt>
                        <dd data-admin-total-transactions>{{ number_format($statistikAdmin['totalTransaksi'], 0, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt>Menunggu</dt>
                        <dd data-admin-pending>{{ number_format($statistikAdmin['transaksiMenunggu'], 0, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt>Berat disetujui</dt>
                        <dd><span data-admin-weight>{{ \App\Support\FormatAngka::berat($statistikAdmin['totalBerat']) }}</span> kg</dd>
                    </div>
                </dl>
                <button class="button button-primary profile-edit-button" type="button" data-profile-edit-open>Edit profil</button>
                <nav class="profile-side-links" aria-label="Pintasan pengurus">
                    <a href="{{ route('admin.transactions') }}">Periksa setoran masuk <span aria-hidden="true">→</span></a>
                    <a href="{{ route('admin.members') }}">Kelola anggota <span aria-hidden="true">→</span></a>
                </nav>
            @else
                <dl class="profile-side-stats">
                    <div>
                        <dt>Saldo</dt>
                        <dd data-user-profile-balance>Rp {{ number_format($statistikAnggota['saldo'], 0, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt>Total setoran</dt>
                        <dd><span data-user-profile-weight>{{ \App\Support\FormatAngka::berat($statistikAnggota['beratDisetujui']) }}</span> kg</dd>
                    </div>
                    <div>
                        <dt>Peringkat bulan ini</dt>
                        <dd data-user-profile-rank>{{ $statistikAnggota['peringkat'] ? '#' . $statistikAnggota['peringkat'] : '—' }}</dd>
                    </div>
                </dl>
                <button class="button button-primary profile-edit-button" type="button" data-profile-edit-open>Edit profil</button>
                <div class="profile-side-logout" data-profile-control>
                    <button type="button" data-profile-logout>Keluar</button>
                </div>
            @endif
        </aside>

        <div class="profile-sections">
            {{-- Kartu samping menampilkan ringkasan statistik sesuai peran akun. --}}
            @if ($adalahAdmin)
                <section class="profile-section" aria-labelledby="profile-account-title">
                    <h2 class="profile-section-label" id="profile-account-title">AKUN PENGURUS</h2>
                    <div class="profile-row-list">
                        <button class="profile-row" type="button" data-profile-edit-open>
                            <span class="profile-row-icon">◎</span>
                            <span class="profile-row-copy">
                                <strong>Informasi akun</strong>
                                <small><span data-row-name>{{ $pengguna->nama }},</span> <span data-row-email>{{ $pengguna->email }},</span> dan nomor HP</small>
                            </span>
                            <span class="profile-row-arrow">›</span>
                        </button>
                        <a class="profile-row" href="{{ route('admin.prices') }}">
                            <span class="profile-row-icon">▤</span>
                            <span class="profile-row-copy"><strong>Harga layanan</strong><small>Kelola harga dan kategori sampah</small></span>
                            <span class="profile-row-arrow">›</span>
                        </a>
                        <button class="profile-row" type="button" data-profile-edit-open data-focus-password>
                            <span class="profile-row-icon">▣</span>
                            <span class="profile-row-copy"><strong>Keamanan akun</strong><small>Perbarui password pengurus</small></span>
                            <span class="profile-row-arrow">›</span>
                        </button>
                    </div>
                </section>
                <section class="profile-section" aria-labelledby="profile-activity-title">
                    <h2 class="profile-section-label" id="profile-activity-title">AKTIVITAS BANK SAMPAH</h2>
                    <div class="profile-row-list">
                        <a class="profile-row" href="{{ route('admin.transactions') }}">
                            <span class="profile-row-icon">▣</span>
                            <span class="profile-row-copy"><strong>Setoran menunggu</strong><small>Transaksi yang perlu diperiksa</small></span>
                            <span class="profile-row-badge" data-admin-pending>{{ number_format($statistikAdmin['transaksiMenunggu'], 0, ',', '.') }}</span>
                            <span class="profile-row-arrow">›</span>
                        </a>
                        <a class="profile-row" href="{{ route('admin.members') }}">
                            <span class="profile-row-icon">♙</span>
                            <span class="profile-row-copy"><strong>Anggota EcoBank</strong><small>Kelola data dan aktivitas anggota</small></span>
                            <span class="profile-row-arrow">›</span>
                        </a>
                        <a class="profile-row" href="{{ route('admin.ranking') }}">
                            <span class="profile-row-icon">↗</span>
                            <span class="profile-row-copy"><strong>Peringkat kontribusi</strong><small>Pantau partisipasi bulan ini</small></span>
                            <span class="profile-row-arrow">›</span>
                        </a>
                    </div>
                </section>
                <section class="profile-section" aria-labelledby="profile-settings-title">
                    <h2 class="profile-section-label" id="profile-settings-title">PENGATURAN</h2>
                    <div class="profile-row-list">
                        <a class="profile-row" href="{{ route('admin.transactions') }}">
                            <span class="profile-row-icon">◷</span>
                            <span class="profile-row-copy">
                                <strong>Verifikasi transaksi</strong>
                                <small>Nilai disetujui <span data-admin-value>Rp {{ number_format($statistikAdmin['totalNilai'], 0, ',', '.') }}</span></small>
                            </span>
                            <span class="profile-row-arrow">›</span>
                        </a>
                        <div class="profile-row profile-row-static">
                            <span class="profile-row-icon">◎</span>
                            <span class="profile-row-copy"><strong>Preferensi akun</strong><small>Bahasa tampilan: Indonesia</small></span>
                        </div>
                    </div>
                </section>
            @else
                <section class="profile-section" aria-labelledby="profile-account-title">
                    <h2 class="profile-section-label" id="profile-account-title">AKUN</h2>
                    <div class="profile-row-list">
                        <button class="profile-row" type="button" data-profile-edit-open>
                            <span class="profile-row-icon">◎</span>
                            <span class="profile-row-copy">
                                <strong>Informasi pribadi</strong>
                                <small><span data-row-name>{{ $pengguna->nama }},</span> <span data-row-email>{{ $pengguna->email }},</span> dan nomor HP</small>
                            </span>
                            <span class="profile-row-arrow">›</span>
                        </button>
                        <button class="profile-row" type="button" data-profile-edit-open>
                            <span class="profile-row-icon">⌖</span>
                            <span class="profile-row-copy">
                                <strong>Wilayah layanan</strong>
                                <small>Kecamatan <span data-row-district>{{ $pengguna->kecamatan ?: '—' }}</span></small>
                            </span>
                            <span class="profile-row-badge profile-badge-green">Aktif</span>
                            <span class="profile-row-arrow">›</span>
                        </button>
                        <a class="profile-row" href="{{ route('user.history') }}">
                            <span class="profile-row-icon">◉</span>
                            <span class="profile-row-copy">
                                <strong>Saldo dan setoran</strong>
                                <small>Saldo tersedia <span data-user-profile-inline-balance>Rp {{ number_format($statistikAnggota['saldo'], 0, ',', '.') }}</span></small>
                            </span>
                            <span class="profile-row-arrow">›</span>
                        </a>
                        <a class="profile-row" href="{{ route('user.withdrawals') }}">
                            <span class="profile-row-icon">↗</span>
                            <span class="profile-row-copy"><strong>Tarik saldo</strong><small>Ajukan penarikan ke rekening bank, e-wallet, atau tunai</small></span>
                            <span class="profile-row-arrow">›</span>
                        </a>
                        <button class="profile-row" type="button" data-profile-edit-open data-focus-password>
                            <span class="profile-row-icon">▣</span>
                            <span class="profile-row-copy"><strong>Ubah kata sandi</strong><small>Jaga keamanan akunmu</small></span>
                            <span class="profile-row-arrow">›</span>
                        </button>
                    </div>
                </section>
                <section class="profile-section" aria-labelledby="profile-activity-title">
                    <h2 class="profile-section-label" id="profile-activity-title">AKTIVITAS</h2>
                    <div class="profile-row-list">
                        <a class="profile-row" href="{{ route('user.history') }}">
                            <span class="profile-row-icon">▤</span>
                            <span class="profile-row-copy"><strong>Riwayat transaksi</strong><small>Setoran sampah dan saldo masuk</small></span>
                            <span class="profile-row-badge" data-user-profile-pending>{{ number_format($statistikAnggota['jumlahMenunggu'], 0, ',', '.') }} menunggu</span>
                            <span class="profile-row-arrow">›</span>
                        </a>
                        <a class="profile-row" href="{{ route('user.history') }}">
                            <span class="profile-row-icon">↓</span>
                            <span class="profile-row-copy"><strong>Saldo terkumpul</strong><small>Lihat setoran yang sudah disetujui</small></span>
                            <strong class="profile-row-value" data-user-profile-inline-balance>Rp {{ number_format($statistikAnggota['saldo'], 0, ',', '.') }}</strong>
                            <span class="profile-row-arrow">›</span>
                        </a>
                    </div>
                </section>
                <section class="profile-section" aria-labelledby="profile-settings-title">
                    <h2 class="profile-section-label" id="profile-settings-title">PENGATURAN</h2>
                    <div class="profile-row-list">
                        <div class="profile-row profile-row-static">
                            <span class="profile-row-icon">◎</span>
                            <span class="profile-row-copy"><strong>Bahasa</strong><small>Bahasa tampilan aplikasi</small></span>
                            <span class="profile-row-badge profile-badge-green">Indonesia</span>
                        </div>
                        <button class="profile-row" type="button" data-profile-edit-open>
                            <span class="profile-row-icon">♧</span>
                            <span class="profile-row-copy"><strong>Informasi kontak</strong><small>Kelola email dan nomor telepon</small></span>
                            <span class="profile-row-arrow">›</span>
                        </button>
                    </div>
                </section>
            @endif

            <section class="profile-section" aria-labelledby="profile-help-title">
                <h2 class="profile-section-label" id="profile-help-title">BANTUAN</h2>
                <div class="profile-row-list">
                    <a class="profile-row" href="{{ $adalahAdmin ? route('admin.transactions') : route('user.deposit') }}">
                        <span class="profile-row-icon">?</span>
                        <span class="profile-row-copy">
                            <strong>{{ $adalahAdmin ? 'Panduan transaksi' : 'Pusat bantuan (FAQ)' }}</strong>
                            <small>{{ $adalahAdmin ? 'Alur pemeriksaan dan persetujuan setoran' : 'Panduan setoran dan harga sampah' }}</small>
                        </span>
                        <span class="profile-row-arrow">›</span>
                    </a>
                    <a class="profile-row" href="mailto:halo@ecobank.id">
                        <span class="profile-row-icon">▱</span>
                        <span class="profile-row-copy"><strong>Hubungi kami</strong><small>halo@ecobank.id</small></span>
                        <span class="profile-row-arrow">›</span>
                    </a>
                    <a class="profile-row" href="mailto:halo@ecobank.id?subject=Kebijakan%20EcoBank">
                        <span class="profile-row-icon">▤</span>
                        <span class="profile-row-copy"><strong>Syarat dan kebijakan privasi</strong><small>Ketentuan akun dan data pribadi</small></span>
                        <span class="profile-row-arrow">›</span>
                    </a>
                </div>
            </section>
        </div>
    </div>
@endsection

@push('modals')
    {{-- Modal edit biodata & ubah kata sandi; otomatis terbuka kembali jika validasi gagal. --}}
    <dialog class="edit-dialog profile-edit-dialog" data-profile-edit-dialog
        data-open-on-load="{{ $errors->any() ? 'true' : 'false' }}" aria-labelledby="profile-edit-title">
        <form class="dialog-close-form" method="dialog">
            <button class="dialog-close" aria-label="Tutup">×</button>
        </form>
        <h2 id="profile-edit-title">Edit profil</h2>
        <form class="profile-form" method="POST" action="{{ route('profile.update') }}" data-profile-form>
            @csrf
            @method('PUT')
            <fieldset>
                <legend>{{ $adalahAdmin ? 'Informasi akun pengurus' : 'Informasi pribadi' }}</legend>
                <label for="profile-name">Nama lengkap
                    <input id="profile-name" name="name" type="text" maxlength="100"
                        value="{{ old('name', $pengguna->nama) }}" autocomplete="name" required />
                    @error('name')
                        <small class="field-error-inline">{{ $message }}</small>
                    @enderror
                </label>
                <label for="profile-email">Email
                    <input id="profile-email" name="email" type="email" maxlength="254"
                        value="{{ old('email', $pengguna->email) }}" autocomplete="email" required />
                    @error('email')
                        <small class="field-error-inline">{{ $message }}</small>
                    @enderror
                </label>
                <label for="profile-phone">Nomor telepon
                    <input id="profile-phone" name="phone" type="tel" minlength="8" maxlength="20"
                        value="{{ old('phone', $pengguna->telepon) }}" pattern="[0-9+() -]{8,20}" autocomplete="tel" required />
                    @error('phone')
                        <small class="field-error-inline">{{ $message }}</small>
                    @enderror
                </label>
                <label for="profile-district">Kecamatan
                    <select id="profile-district" name="district" required>
                        @foreach (config('ecobank.kecamatan') as $kecamatan)
                            <option value="{{ $kecamatan }}" @selected(old('district', $pengguna->kecamatan) === $kecamatan)>
                                {{ $kecamatan }}
                            </option>
                        @endforeach
                    </select>
                    @error('district')
                        <small class="field-error-inline">{{ $message }}</small>
                    @enderror
                </label>
            </fieldset>
            <fieldset>
                <legend>Ubah password <small>Opsional, password saat ini wajib diisi.</small></legend>
                <label for="profile-current-password">Password saat ini
                    <input id="profile-current-password" name="currentPassword" type="password" autocomplete="current-password" />
                    @error('currentPassword')
                        <small class="field-error-inline">{{ $message }}</small>
                    @enderror
                </label>
                <label for="profile-password">Password baru
                    <input id="profile-password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" />
                    @error('password')
                        <small class="field-error-inline">{{ $message }}</small>
                    @enderror
                </label>
            </fieldset>
            @if ($errors->any())
                <p class="profile-dialog-feedback" data-profile-dialog-feedback role="status" aria-live="polite">
                    {{ $errors->first() }}
                </p>
            @endif
            <button class="button button-primary" type="submit">Simpan perubahan <span aria-hidden="true">→</span></button>
        </form>
    </dialog>
@endpush

@push('scripts')
    <script src="{{ asset('js/profile.js') }}"></script>
@endpush
