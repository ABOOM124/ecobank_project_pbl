@extends('layouts.app')

@section('title', 'Beranda — EcoBank')
@section('description', 'Pantau saldo, harga sampah, peringkat, dan riwayat setoran EcoBank Anda.')
@section('body-class', 'app-page user-home-page')
@section('page-id', 'user-home')
@section('main-class', 'app-main user-home-main')

@push('head')
    <link rel="preconnect" href="https://images.unsplash.com" />
@endpush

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
    <p class="user-status" data-user-status role="status" hidden></p>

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
                <img src="https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?auto=format&fit=crop&w=500&q=85"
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
            <strong data-user-balance>Rp 0</strong>
            <p>Saldo EcoPoint yang sudah kamu kumpulkan.</p>
            <div class="balance-actions">
                <a href="{{ route('user.history') }}">Lihat riwayat <span aria-hidden="true">→</span></a>
                <a href="{{ route('user.withdrawals') }}">Tarik saldo <span aria-hidden="true">→</span></a>
            </div>
        </article>
    </section>

    <section class="user-rankings" aria-label="Peringkat bulan ini">
        <article class="user-podium">
            <div class="user-section-heading">
                <h2>Peringkat bulan ini</h2>
                <p>Semua wilayah</p>
            </div>
            <div class="mini-podium" data-ranking-podium role="img" aria-label="Memuat peringkat kontributor">
                <span class="ranking-widget-empty">Memuat peringkat...</span>
            </div>
            <a class="rank-self" href="{{ route('user.ranking') }}">
                <strong data-user-rank-state>Anda</strong>
                <span data-user-rank-position>--</span>
                <b data-user-rank-weight>-- kg</b>
            </a>
            <a class="mini-board-link" href="{{ route('user.ranking') }}">
                Lihat papan peringkat <span aria-hidden="true">→</span>
            </a>
        </article>

        <article class="user-leaderboard">
            <div class="user-section-heading user-heading-row">
                <h2>Kontributor teratas</h2>
                <span>Berat sampah</span>
            </div>
            <ol data-top-contributors>
                <li class="ranking-widget-empty">Memuat peringkat...</li>
            </ol>
        </article>

        <article class="waste-leaderboard">
            <div class="user-section-heading">
                <h2>Jenis sampah<br />bulan ini</h2>
                <p>Pantau jenis sampah yang paling banyak dikumpulkan.</p>
            </div>
            <ol data-user-waste-rankings>
                <li class="ranking-widget-empty">Memuat data material...</li>
            </ol>
            <a href="{{ route('user.ranking') }}">Lihat semua <span aria-hidden="true">→</span></a>
        </article>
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
        <img src="https://images.unsplash.com/photo-1611284446314-60a58ac0deb9?auto=format&fit=crop&w=1000&q=85"
            alt="Berbagai material yang siap untuk didaur ulang" loading="lazy" />
    </article>
@endsection

@push('scripts')
    <script src="{{ asset('js/user-home.js') }}"></script>
@endpush
