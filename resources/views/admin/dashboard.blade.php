{{-- Dashboard utama pengurus/admin (TransaksiController@dashboard): statistik, grafik periode, dan aktivitas terbaru. --}}
@extends('layouts.app')

@section('title', 'Beranda — EcoBank')
@section('description', 'Ringkasan aktivitas dan dampak bank sampah EcoBank.')
@section('page-id', 'dashboard')
@section('footer-tagline', 'Mengubah sampah menjadi harapan.')

@php
    $deskripsiPeriode = [
        '7d' => 'Berat setoran yang disetujui dalam 7 hari terakhir',
        '30d' => 'Berat setoran yang disetujui dalam 30 hari terakhir',
        '12m' => 'Berat setoran yang disetujui dalam 12 bulan terakhir',
    ];
    $labelTahap = [
        'requested' => 'Menunggu proses',
        'pickup_confirmed' => 'Jemput dikonfirmasi',
        'weighing' => 'Menunggu penimbangan',
        'completed' => 'Selesai ditimbang',
        'cancelled' => 'Dibatalkan',
    ];
@endphp

@section('content')
    <div class="page-intro">
        <div>
            <p class="eyebrow eyebrow-green">Ringkasan bank sampah</p>
            <h1>Halo, {{ auth()->user()->nama }} <span class="wave"></span></h1>
            <p>Berikut ringkasan aktivitas bank sampah hari ini.</p>
        </div>
        <a class="button button-primary" href="{{ route('admin.transactions') }}">
            Kelola transaksi <span aria-hidden="true">→</span>
        </a>
    </div>

    <section class="stats-grid" aria-label="Ringkasan EcoBank">
        <article class="stat-card stat-feature">
            <span class="stat-icon">◉</span>
            <p>Nilai setoran disetujui</p>
            <strong data-total-value>Rp {{ number_format($totalNilai, 0, ',', '.') }}</strong>
            <small>Total sepanjang waktu</small>
        </article>
        <article class="stat-card">
            <span class="stat-icon stat-icon-green">♙</span>
            <p>Total anggota</p>
            <strong data-total-members>{{ number_format($totalAnggota, 0, ',', '.') }}</strong>
            <small>Anggota terdaftar</small>
        </article>
        <article class="stat-card">
            <span class="stat-icon stat-icon-blue">↗</span>
            <p>Total transaksi</p>
            <strong data-total-transactions>{{ number_format($totalTransaksi, 0, ',', '.') }}</strong>
            <small>Semua transaksi tercatat</small>
        </article>
        <article class="stat-card">
            <span class="stat-icon stat-icon-yellow">☀</span>
            <p>Setoran bulan ini</p>
            <strong data-month-weight>{{ \App\Support\FormatAngka::beratKg($beratBulanIni) }}</strong>
            <small><span data-month-transactions>{{ number_format($transaksiBulanIni, 0, ',', '.') }}</span> transaksi disetujui</small>
        </article>
    </section>

    {{-- Grafik batang berat disetujui dengan filter periode via form GET (7d / 30d / 12m). --}}
    <section class="dashboard-grid">
        <article class="panel activity-panel">
            <div class="panel-heading">
                <div>
                    <h2>Aktivitas setoran</h2>
                    <p data-chart-description>{{ $deskripsiPeriode[$periodeGrafik] ?? 'Berat setoran yang disetujui' }}</p>
                </div>
                <form method="GET" action="{{ route('admin.dashboard') }}">
                    <label class="sr-only" for="dashboard-chart-period">Periode grafik setoran</label>
                    <select class="select-pill" id="dashboard-chart-period" name="period"
                        onchange="this.form.submit()" data-chart-period>
                        <option value="7d" @selected($periodeGrafik === '7d')>7 hari</option>
                        <option value="30d" @selected($periodeGrafik === '30d')>30 hari</option>
                        <option value="12m" @selected($periodeGrafik === '12m')>12 bulan</option>
                    </select>
                </form>
            </div>
            <div class="chart" role="group" aria-label="Grafik setoran sampah">
                <div class="chart-grid"><span></span><span></span><span></span></div>
                <div class="chart-bars" data-weekly-chart data-chart-period="{{ $periodeGrafik }}" aria-live="polite">
                    @if ($beratGrafikTertinggi > 0)
                        @foreach ($dataGrafik as $titik)
                            @php
                                $berat = (float) ($titik['berat'] ?? 0);
                                $tinggiPersen = $berat > 0 ? max(($berat / $beratGrafikTertinggi) * 100, 8) : 0;
                                $judulBatang = ($titik['tanggal'] ?? $titik['label']) . ': ' . \App\Support\FormatAngka::beratKg($berat);
                            @endphp
                            <div class="chart-column">
                                <span class="{{ $berat == 0.0 ? 'bar-empty' : '' }}"
                                    style="--bar: {{ round($tinggiPersen, 2) }}%"
                                    title="{{ $judulBatang }}"></span>
                                <small>{{ $titik['label'] }}</small>
                            </div>
                        @endforeach
                    @else
                        <p class="chart-empty-state">Belum ada setoran disetujui pada periode ini.</p>
                    @endif
                </div>
            </div>
        </article>

        <article class="impact-card">
            <p class="eyebrow">Dampak yang kamu buat</p>
            <h2>Dampak dari setoran disetujui.</h2>
            <p>Total berat sampah yang berhasil diproses oleh bank sampah.</p>
            <strong data-total-weight>{{ \App\Support\FormatAngka::berat($totalBerat) }} <span>kg</span></strong>
            <small>total sampah terkumpul</small>
            <small>Data dihitung dari setoran disetujui.</small>
        </article>
    </section>

    <section class="panel recent-panel">
        <div class="panel-heading">
            <div>
                <h2>Transaksi terbaru</h2>
                <p>Aktivitas yang baru saja tercatat</p>
            </div>
            <a class="text-link" href="{{ route('admin.history') }}">
                Lihat semua riwayat <span aria-hidden="true">→</span>
            </a>
        </div>
        <div class="recent-list" data-recent-transactions>
            @forelse ($transaksiTerbaru as $transaksi)
                @php
                    $disetujui = $transaksi['status'] === 'approved';
                    $teksBerat = $transaksi['berat'] > 0 ? \App\Support\FormatAngka::beratKg($transaksi['berat']) : 'Belum ditimbang';
                    $statusTeks = $transaksi['status'] === 'approved'
                        ? 'Disetujui'
                        : ($transaksi['status'] === 'cancelled'
                            ? 'Dibatalkan'
                            : 'Pending · ' . ($labelTahap[$transaksi['tahap']] ?? 'Menunggu proses'));
                @endphp
                <div class="recent-row">
                    <span class="recent-icon">♻</span>
                    <strong>{{ $transaksi['rincian'] }}</strong>
                    <small>{{ $transaksi['nama'] }} · {{ $teksBerat }}</small>
                    <time>{{ $transaksi['tanggal'] }}</time>
                    @if ($disetujui)
                        <b class="amount-positive">+ Rp {{ number_format($transaksi['nilai'], 0, ',', '.') }}</b>
                    @else
                        <b>{{ $statusTeks }}</b>
                    @endif
                </div>
            @empty
                <p class="inline-notice">Belum ada transaksi tercatat.</p>
            @endforelse
        </div>
    </section>
@endsection
