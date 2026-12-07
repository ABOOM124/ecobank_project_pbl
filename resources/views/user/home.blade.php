{{-- Halaman beranda anggota (BerandaAnggotaController@index): saldo tersedia dan 3 panduan setor sampah. --}}
@extends('layouts.app')

@section('title', 'Beranda — EcoBank')
@section('description', 'Pantau saldo, panduan setor sampah, harga sampah, dan riwayat setoran EcoBank Anda.')
@section('body-class', 'app-page user-home-page')
@section('page-id', 'user-home')
@section('main-class', 'app-main user-home-main')

@section('content')
    <div class="user-welcome" id="beranda">
        <div>
            <p class="eyebrow eyebrow-green">Beranda</p>
            <h1>Halo, <span data-user-name>{{ auth()->user()->nama }}</span></h1>
            <p>Senang melihatmu kembali. Yuk, lanjutkan kebiasaan baikmu.</p>
        </div>
        <span class="user-location" data-user-district>
            <span aria-hidden="true">⌖</span> {{ auth()->user()->kecamatan ?: 'Batam' }}
        </span>
    </div>

    @if (session('success'))
        <p class="user-status is-success" data-user-status role="status">{{ session('success') }}</p>
    @endif

    <section class="user-cover" aria-label="Ajakan menjaga lingkungan">
        <div class="user-cover-shade"></div>
        <div class="user-cover-content">
            <p class="eyebrow">Satu setoran, banyak perubahan</p>
            <h2>Sampah hari ini,<br />masa depan lebih bersih.</h2>
            <a class="button button-light" href="{{ route('user.deposit') }}">
                Setor Sekarang<span aria-hidden="true">→</span>
            </a>
        </div>
    </section>

    <section class="user-summary" aria-label="Setoran dan saldo">
        <article class="deposit-prompt">
            <div class="deposit-image">
                <img src="{{ asset('images/setor-daur-ulang.jpg') }}"
                    alt="Sampah daur ulang yang siap disetorkan" loading="lazy" />
            </div>
            <div class="deposit-copy">
                <p class="eyebrow eyebrow-green">Mulai langkah baikmu</p>
                <h2>Setor sampah yuk!</h2>
                <p>Pilah sampah dari rumah. Cek harga terbaru sebelum kamu menyetorkannya.</p>
                <a class="button button-primary button-small" href="{{ route('user.deposit') }}">
                    Lihat harga sampah <span aria-hidden="true">→</span>
                </a>
            </div>
        </article>

        <article class="balance-panel" aria-label="Saldo EcoPoint">
            <div class="balance-heading">
                <span>Saldo</span><span class="balance-mark" aria-hidden="true">Rp</span>
            </div>
            <strong data-user-balance>Rp {{ number_format($saldoTersedia, 0, ',', '.') }}</strong>
            <p>Saldo EcoPoint yang sudah kamu kumpulkan.</p>
            <div class="balance-actions">
                <a href="{{ route('user.history') }}">Lihat riwayat <span aria-hidden="true">→</span></a>
                <a href="{{ route('user.withdrawals') }}">Tarik saldo <span aria-hidden="true">→</span></a>
            </div>
        </article>
    </section>

    {{-- Section 3 kartu panduan persiapan setor sampah (Botol Plastik, Botol Kaca, Kertas & Koran). --}}
    <section class="user-deposit-guides" aria-labelledby="deposit-guides-title">
        <div class="deposit-guides-heading">
            <div>
                <p class="eyebrow eyebrow-green">Panduan setor sampah</p>
                <h2 id="deposit-guides-title">Siapkan sampah dengan benar sebelum disetor</h2>
                <p>Pilah, bersihkan, dan siapkan minimal 1 kg per jenis sampah agar proses penimbangan lebih cepat.</p>
            </div>
            <a class="text-link" href="{{ route('user.deposit') }}">
                Ajukan setoran <span aria-hidden="true">→</span>
            </a>
        </div>

        <div class="deposit-guide-grid">
            @foreach ($daftarPanduan as $panduan)
                <article class="deposit-guide-card">
                    <div class="deposit-guide-media">
                        <img src="{{ asset($panduan['gambar']) }}" alt="{{ $panduan['alt'] }}" loading="lazy" />
                    </div>
                    <div class="deposit-guide-body">
                        <span class="deposit-guide-tag">{{ $panduan['kategori'] }}</span>
                        <h3>{{ $panduan['judul'] }}</h3>
                        <p>{{ $panduan['deskripsi'] }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <article class="user-news">
        <div class="news-copy">
            <p class="eyebrow eyebrow-green">Lingkungan · Bank sampah</p>
            <h2>Bank sampah: ubah sampah jadi manfaat untuk lingkungan</h2>
            <p>
                Kebiasaan memilah dari rumah bisa mengurangi sampah sekaligus
                memberi nilai pada barang yang masih dapat didaur ulang.
            </p>
            <time datetime="2026-09-29">29 September 2026</time>
            <details>
                <summary>Baca selengkapnya <span aria-hidden="true">↗</span></summary>
                <p>
                    Mulai dari memisahkan plastik, kertas, logam, dan kaca. Pastikan
                    barang dalam keadaan bersih dan kering sebelum dibawa ke bank sampah.
                </p>
            </details>
        </div>
        <img src="{{ asset('images/banner-daur-ulang.jpg') }}"
            alt="Berbagai material yang siap untuk didaur ulang" loading="lazy" />
    </article>
@endsection
