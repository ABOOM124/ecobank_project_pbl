@extends('layouts.app')

@section('title', 'Riwayat Setoran — EcoBank')
@section('body-class', 'app-page user-tool-page')
@section('page-id', 'user-history')
@section('main-class', 'app-main user-tool-main')

@section('content')
    <div class="page-intro">
        <div>
            <p class="eyebrow eyebrow-green">Aktivitas akun</p>
            <h1>Riwayat setoran</h1>
            <p>Pantau setoran, status pemeriksaan, dan saldo yang sudah masuk.</p>
        </div>
    </div>
    <p class="user-status" data-user-status role="status" hidden></p>

    <section class="history-stats" aria-label="Ringkasan setoran">
        <article><span>Total setoran disetujui</span><strong><span data-history-weight>0</span> kg</strong></article>
        <article><span>Saldo tersedia</span><strong data-history-value>Rp 0</strong></article>
        <article><span>Menunggu konfirmasi</span><strong data-history-pending>0 setoran</strong></article>
    </section>

    <section class="panel history-panel" aria-labelledby="history-title">
        <div class="panel-heading">
            <div>
                <h2 id="history-title">Semua setoran</h2>
                <p>Data tersimpan pada akun EcoBank kamu.</p>
            </div>
            <div class="history-actions">
                <a class="button button-secondary button-small" href="{{ route('user.withdrawals') }}">
                    Tarik saldo <span aria-hidden="true">→</span>
                </a>
                <a class="button button-secondary button-small" href="{{ route('user.deposit') }}">
                    Setor sampah <span aria-hidden="true">→</span>
                </a>
            </div>
        </div>
        <div class="history-table-wrap" data-deposit-history-scroll>
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jenis sampah</th>
                        <th>Berat</th>
                        <th>Status</th>
                        <th>Nilai</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody class="user-history-list" data-full-history>
                    <tr><td colspan="6">Memuat riwayat setoran...</td></tr>
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('modals')
    @include('partials.user_deposit_modals')
@endpush

@push('scripts')
    <script src="{{ asset('js/user-deposits.js') }}"></script>
@endpush
