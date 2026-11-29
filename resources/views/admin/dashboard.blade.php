@extends('layouts.app')

@section('title', 'Beranda — EcoBank')
@section('description', 'Ringkasan aktivitas dan dampak bank sampah EcoBank.')
@section('page-id', 'dashboard')
@section('footer-tagline', 'Mengubah sampah menjadi harapan.')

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
            <strong data-total-value>Rp 0</strong>
            <small>Total sepanjang waktu</small>
        </article>
        <article class="stat-card">
            <span class="stat-icon stat-icon-green">♙</span>
            <p>Total anggota</p>
            <strong data-total-members>0</strong>
            <small>Anggota terdaftar</small>
        </article>
        <article class="stat-card">
            <span class="stat-icon stat-icon-blue">↗</span>
            <p>Total transaksi</p>
            <strong data-total-transactions>0</strong>
            <small>Semua transaksi tercatat</small>
        </article>
        <article class="stat-card">
            <span class="stat-icon stat-icon-yellow">☀</span>
            <p>Setoran bulan ini</p>
            <strong data-month-weight>0 kg</strong>
            <small><span data-month-transactions>0</span> transaksi disetujui</small>
        </article>
    </section>

    <section class="dashboard-grid">
        <article class="panel activity-panel">
            <div class="panel-heading">
                <div>
                    <h2>Aktivitas setoran</h2>
                    <p data-chart-description>Berat setoran yang disetujui dalam 7 hari terakhir</p>
                </div>
                <label class="sr-only" for="dashboard-chart-period">Periode grafik setoran</label>
                <select class="select-pill" id="dashboard-chart-period" data-chart-period>
                    <option value="7d">7 hari</option>
                    <option value="30d">30 hari</option>
                    <option value="12m">12 bulan</option>
                </select>
            </div>
            <div class="chart" role="group" aria-label="Grafik setoran sampah">
                <div class="chart-grid"><span></span><span></span><span></span></div>
                <div class="chart-bars" data-weekly-chart aria-live="polite"></div>
            </div>
            <p class="chart-feedback" data-chart-feedback role="status" aria-live="polite" hidden></p>
        </article>
        <article class="impact-card">
            <p class="eyebrow">Dampak yang kamu buat</p>
            <h2>Dampak dari setoran disetujui.</h2>
            <p>Total berat sampah yang berhasil diproses oleh bank sampah.</p>
            <strong data-total-weight>0 <span>kg</span></strong>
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
            <p class="inline-notice">Memuat aktivitas...</p>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-dashboard.js') }}"></script>
@endpush
