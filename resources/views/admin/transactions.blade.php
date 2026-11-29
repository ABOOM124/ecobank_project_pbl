@extends('layouts.app')

@section('title', 'Transaksi — EcoBank')
@section('description', 'Tinjau, setujui, atau batalkan transaksi setoran sampah.')
@section('page-id', 'transactions')
@section('footer-tagline', 'Mengubah sampah menjadi harapan.')

@section('content')
    <div class="page-intro">
        <div>
            <p class="eyebrow eyebrow-green">Aktivitas bank sampah</p>
            <h1>Transaksi</h1>
            <p>Periksa setoran masuk, lalu setujui atau batalkan transaksi.</p>
        </div>
        <a class="button button-secondary" href="{{ route('admin.prices') }}">
            Atur harga sampah <span aria-hidden="true">→</span>
        </a>
    </div>

    <section class="panel transaction-report report-toolbar" aria-label="Periode rekap dan ekspor transaksi">
        <form method="get" action="{{ route('admin.transactions') }}">
            <label for="transaction-report-month">Rekap bulan</label>
            <input id="transaction-report-month" type="month" name="month" value="{{ $reportMonth }}" data-report-month required />
            <button class="button button-secondary" type="submit">Tampilkan</button>
        </form>
        <a class="button button-primary" href="{{ route('admin.reports.export', ['month' => $reportMonth]) }}">
            Unduh CSV <span aria-hidden="true">↓</span>
        </a>
    </section>

    <section class="stats-grid transaction-stats" aria-label="Rekap transaksi bulan {{ $reportMonth }}">
        <article class="stat-card stat-feature">
            <span class="stat-icon">↗</span>
            <p>Total transaksi</p>
            <strong data-report-transaction-count>{{ number_format($monthSummary['transactionCount'], 0, ',', '.') }}</strong>
            <small>Pada bulan terpilih</small>
        </article>
        <article class="stat-card">
            <span class="stat-icon stat-icon-green">♻</span>
            <p>Sampah terkumpul</p>
            <strong><span data-report-approved-weight>{{ number_format($monthSummary['approvedWeight'], 2, ',', '.') }}</span> kg</strong>
            <small>Setoran disetujui</small>
        </article>
        <article class="stat-card">
            <span class="stat-icon stat-icon-yellow">◷</span>
            <p>Menunggu verifikasi</p>
            <strong data-report-pending-count>{{ number_format($monthSummary['pendingCount'], 0, ',', '.') }}</strong>
            <small>Pada bulan terpilih</small>
        </article>
        <article class="stat-card">
            <span class="stat-icon stat-icon-blue">Rp</span>
            <p>Nilai setoran disetujui</p>
            <strong data-report-approved-value>Rp {{ number_format($monthSummary['approvedValue'], 0, ',', '.') }}</strong>
            <small>Pada bulan terpilih</small>
        </article>
    </section>

    <section class="transaction-layout">
        <article class="panel transaction-panel">
            <div class="panel-heading transaction-heading">
                <div>
                    <h2>Setoran masuk</h2>
                    <p>Kelola permintaan setoran dari pengguna</p>
                </div>
                <span class="pending-badge"><i></i><span data-pending-label>{{ $pendingTransactionCount }} menunggu</span></span>
            </div>
            <div class="transaction-controls">
                <label class="search-field transaction-search">
                    <span aria-hidden="true">⌕</span>
                    <input type="search" placeholder="Cari nama atau ID..." aria-label="Cari transaksi" data-transaction-search />
                </label>
                <label class="filter-select">
                    <span class="sr-only">Filter tahap proses</span>
                    <select data-stage-filter>
                        <option value="all">Semua tahap aktif</option>
                        <option value="requested">Permintaan baru</option>
                        <option value="pickup_confirmed">Jemput dikonfirmasi</option>
                        <option value="weighing">Menunggu penimbangan</option>
                    </select>
                </label>
                <label class="filter-select">
                    <span class="sr-only">Filter jenis sampah</span>
                    <select data-type-filter>
                        <option value="all">Semua sampah</option>
                        @foreach (config('ecobank.kategori_sampah') as $kategori)
                            <option value="{{ $kategori }}">{{ $kategori }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <p class="inline-notice transaction-feedback" data-transaction-feedback role="status" aria-live="polite" hidden></p>
            <div class="table-scroll">
                <table class="transaction-table">
                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th>Jenis sampah</th>
                            <th>Metode</th>
                            <th>Berat</th>
                            <th>Nilai setoran</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody data-transaction-rows></tbody>
                </table>
            </div>
            <div class="empty-state" data-transactions-empty hidden>
                <span>♻</span>
                <h3>Tidak ada setoran yang menunggu</h3>
                <p>Setoran yang selesai atau dibatalkan bisa dilihat di Riwayat.</p>
            </div>
            <div class="table-footer">
                <span data-transaction-count>Memuat transaksi...</span>
                <span class="pagination-label">EcoBank · Setoran sampah</span>
            </div>
        </article>

        <aside class="panel leaderboard-panel">
            <div class="panel-heading">
                <div>
                    <h2>Peringkat sampah bulan ini</h2>
                    <p>Setoran terbanyak berdasarkan jenis</p>
                </div>
            </div>
            <div class="leaderboard-list" data-monthly-waste-rankings>
                <p class="inline-notice">Memuat peringkat material...</p>
            </div>
        </aside>
    </section>

    <section class="panel recent-panel">
        <div class="panel-heading">
            <div>
                <h2>Aktivitas terbaru</h2>
                <p>Riwayat setoran pada bulan terpilih</p>
            </div>
        </div>
        <div class="recent-list" data-recent-transactions>
            <p class="inline-notice">Memuat aktivitas...</p>
        </div>
    </section>
@endsection

@push('modals')
    <dialog class="confirm-dialog" data-confirm-dialog>
        <span class="confirm-icon" data-confirm-icon>×</span>
        <h2 data-confirm-title>Batalkan setoran?</h2>
        <p data-confirm-copy></p>
        <div class="dialog-actions">
            <button class="button button-secondary" type="button" data-confirm-cancel>Kembali</button>
            <button class="button button-cancel" type="button" data-confirm-accept>Ya, batalkan</button>
        </div>
    </dialog>

    <dialog class="confirm-dialog weigh-dialog" data-weigh-dialog aria-labelledby="weigh-dialog-title">
        <form data-weigh-form>
            <span class="confirm-icon">⚖</span>
            <h2 id="weigh-dialog-title">Konfirmasi hasil timbang</h2>
            <p data-weigh-summary>Masukkan berat aktual untuk setiap jenis sampah.</p>
            <div class="weigh-items" data-weigh-items></div>
            <p class="weigh-feedback" data-weigh-feedback role="status" aria-live="polite"></p>
            <div class="dialog-actions">
                <button class="button button-secondary" type="button" data-weigh-cancel>Kembali</button>
                <button class="button button-primary" type="submit">Simpan berat &amp; masukkan saldo</button>
            </div>
        </form>
    </dialog>

    <dialog class="confirm-dialog waste-types-dialog" data-waste-types-dialog aria-labelledby="waste-types-title">
        <span class="confirm-icon">♻</span>
        <h2 id="waste-types-title">Jenis sampah</h2>
        <p data-waste-types-summary></p>
        <ul data-waste-types-list></ul>
        <div class="dialog-actions">
            <button class="button button-secondary" type="button" data-waste-types-close>Tutup</button>
        </div>
    </dialog>
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-transactions.js') }}"></script>
@endpush
