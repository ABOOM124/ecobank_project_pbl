@extends('layouts.app')

@section('title', 'Penarikan saldo — EcoBank')
@section('page-id', 'withdrawal-admin')
@section('main-class', 'app-main withdrawal-admin-page')
@section('footer-tagline', 'Mengubah sampah menjadi harapan.')

@section('content')
    <div class="page-intro">
        <div>
            <p class="eyebrow eyebrow-green">Keuangan anggota</p>
            <h1>Permintaan penarikan</h1>
            <p>Periksa rekening, setujui permintaan, lalu tandai terkirim setelah transfer benar-benar dilakukan.</p>
        </div>
    </div>

    <p class="user-status" data-withdrawal-feedback role="status" aria-live="polite" hidden></p>

    <section class="panel withdrawal-admin-panel" aria-labelledby="withdrawal-admin-title">
        <div class="panel-heading">
            <div>
                <h2 id="withdrawal-admin-title">Semua permintaan</h2>
                <p data-withdrawal-admin-count>Memuat data...</p>
            </div>
            <label class="filter-select">
                <span class="sr-only">Filter status penarikan</span>
                <select data-withdrawal-admin-filter>
                    <option value="all">Semua status</option>
                    <option value="pending">Menunggu pemeriksaan</option>
                    <option value="approved">Disetujui, belum dikirim</option>
                    <option value="paid">Sudah dikirim</option>
                    <option value="rejected">Ditolak</option>
                    <option value="cancelled">Dibatalkan user</option>
                </select>
            </label>
        </div>
        <div class="history-table-wrap">
            <table class="history-table withdrawal-admin-table">
                <thead>
                    <tr>
                        <th>Permintaan</th>
                        <th>Anggota</th>
                        <th>Nominal</th>
                        <th>Rekening tujuan</th>
                        <th>Status</th>
                        <th>Tindakan</th>
                    </tr>
                </thead>
                <tbody data-withdrawal-admin-list>
                    <tr><td colspan="6">Memuat permintaan...</td></tr>
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/withdrawals.js') }}"></script>
@endpush
