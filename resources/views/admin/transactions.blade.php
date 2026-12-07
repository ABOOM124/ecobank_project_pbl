{{-- Halaman Antrian Transaksi & Rekap Bulanan Admin (LaporanController@antrianTransaksi). --}}
@extends('layouts.app')

@section('title', 'Transaksi — EcoBank')
@section('description', 'Tinjau, setujui, atau batalkan transaksi setoran sampah.')
@section('page-id', 'transactions')
@section('footer-tagline', 'Mengubah sampah menjadi harapan.')

@php
    $labelTahap = [
        'requested' => 'Menunggu proses',
        'pickup_confirmed' => 'Jemput dikonfirmasi',
        'weighing' => 'Menunggu penimbangan',
        'completed' => 'Selesai ditimbang',
        'cancelled' => 'Dibatalkan',
    ];
    $labelStatus = static function (array $transaksi) use ($labelTahap): string {
        if ($transaksi['status'] === 'approved') {
            return 'Disetujui';
        }
        if ($transaksi['status'] === 'cancelled') {
            return 'Dibatalkan';
        }

        return 'Pending · ' . ($labelTahap[$transaksi['tahap']] ?? 'Menunggu proses');
    };
@endphp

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
            <input id="transaction-report-month" type="month" name="month" value="{{ $bulanLaporan }}" data-report-month required />
            @if ($pencarian !== '')
                <input type="hidden" name="q" value="{{ $pencarian }}" />
            @endif
            @if ($filterTahap !== 'all')
                <input type="hidden" name="stage" value="{{ $filterTahap }}" />
            @endif
            @if ($filterKategori !== 'all')
                <input type="hidden" name="type" value="{{ $filterKategori }}" />
            @endif
            <button class="button button-secondary" type="submit">Tampilkan</button>
        </form>
        <a class="button button-primary" href="{{ route('admin.reports.export', ['month' => $bulanLaporan]) }}">
            Unduh CSV <span aria-hidden="true">↓</span>
        </a>
    </section>

    <section class="stats-grid transaction-stats" aria-label="Rekap transaksi bulan {{ $bulanLaporan }}">
        <article class="stat-card stat-feature">
            <span class="stat-icon">↗</span>
            <p>Total transaksi</p>
            <strong data-report-transaction-count>{{ number_format($ringkasanBulan['jumlahTransaksi'], 0, ',', '.') }}</strong>
            <small>Pada bulan terpilih</small>
        </article>
        <article class="stat-card">
            <span class="stat-icon stat-icon-green">♻</span>
            <p>Sampah terkumpul</p>
            <strong><span data-report-approved-weight>{{ number_format($ringkasanBulan['beratDisetujui'], 2, ',', '.') }}</span> kg</strong>
            <small>Setoran disetujui</small>
        </article>
        <article class="stat-card">
            <span class="stat-icon stat-icon-yellow">◷</span>
            <p>Menunggu verifikasi</p>
            <strong data-report-pending-count>{{ number_format($ringkasanBulan['jumlahMenunggu'], 0, ',', '.') }}</strong>
            <small>Pada bulan terpilih</small>
        </article>
        <article class="stat-card">
            <span class="stat-icon stat-icon-blue">Rp</span>
            <p>Nilai setoran disetujui</p>
            <strong data-report-approved-value>Rp {{ number_format($ringkasanBulan['nilaiDisetujui'], 0, ',', '.') }}</strong>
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
                <span class="pending-badge"><i></i><span data-pending-label>{{ $totalAntrianAktif }} menunggu</span></span>
            </div>

            {{-- Filter pencarian, tahap proses, dan kategori sampah dikirim via GET. --}}
            <form class="transaction-controls" method="GET" action="{{ route('admin.transactions') }}">
                <input type="hidden" name="month" value="{{ $bulanLaporan }}" />
                <label class="search-field transaction-search">
                    <span aria-hidden="true">⌕</span>
                    <input type="search" name="q" value="{{ $pencarian }}"
                        placeholder="Cari nama atau ID..." aria-label="Cari transaksi" data-transaction-search />
                </label>
                <label class="filter-select">
                    <span class="sr-only">Filter tahap proses</span>
                    <select name="stage" onchange="this.form.submit()" data-stage-filter>
                        <option value="all" @selected($filterTahap === 'all')>Semua tahap aktif</option>
                        <option value="requested" @selected($filterTahap === 'requested')>Permintaan baru</option>
                        <option value="pickup_confirmed" @selected($filterTahap === 'pickup_confirmed')>Jemput dikonfirmasi</option>
                        <option value="weighing" @selected($filterTahap === 'weighing')>Menunggu penimbangan</option>
                    </select>
                </label>
                <label class="filter-select">
                    <span class="sr-only">Filter jenis sampah</span>
                    <select name="type" onchange="this.form.submit()" data-type-filter>
                        <option value="all" @selected($filterKategori === 'all')>Semua sampah</option>
                        @foreach (config('ecobank.kategori_sampah') as $kategori)
                            <option value="{{ $kategori }}" @selected($filterKategori === $kategori)>{{ $kategori }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="button button-secondary filter-submit-btn" type="submit">Cari</button>
                @if ($pencarian !== '' || $filterTahap !== 'all' || $filterKategori !== 'all')
                    <a class="button button-secondary filter-submit-btn"
                        href="{{ route('admin.transactions', ['month' => $bulanLaporan]) }}">Reset</a>
                @endif
            </form>

            @if (session('success'))
                <p class="inline-notice transaction-feedback" data-transaction-feedback role="status" aria-live="polite">
                    {{ session('success') }}
                </p>
            @elseif ($errors->any())
                <p class="inline-notice is-error transaction-feedback" data-transaction-feedback role="status" aria-live="polite">
                    {{ $errors->first() }}
                </p>
            @endif

            @if ($daftarAntrian->isNotEmpty())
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
                        <tbody data-transaction-rows>
                            @foreach ($daftarAntrian as $transaksi)
                                @php
                                    if ($transaksi['tahap'] === 'weighing') {
                                        $aksiBerikutnya = 'finalize_weighing';
                                        $labelAksiBerikutnya = 'Konfirmasi berat';
                                    } elseif ($transaksi['metodePengiriman'] === 'pickup' && $transaksi['tahap'] === 'requested') {
                                        $aksiBerikutnya = 'confirm_pickup';
                                        $labelAksiBerikutnya = 'Konfirmasi jemput';
                                    } else {
                                        $aksiBerikutnya = 'start_weighing';
                                        $labelAksiBerikutnya = 'Mulai timbang';
                                    }

                                    $teksBerat = $transaksi['berat'] > 0 ? \App\Support\FormatAngka::beratKg($transaksi['berat']) : 'Belum ditimbang';
                                    $teksNilai = $transaksi['berat'] > 0
                                        ? 'Estimasi Rp ' . number_format($transaksi['nilai'], 0, ',', '.')
                                        : 'Menunggu timbang';
                                    $jsonDaftarItem = json_encode($transaksi['daftarItem'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP);
                                @endphp
                                <tr>
                                    <td>
                                        <div class="user-cell">
                                            <span class="user-avatar">{{ $transaksi['ikon'] }}</span>
                                            <span>{{ $transaksi['nama'] }}<small>{{ $transaksi['id'] }}</small></span>
                                        </div>
                                    </td>
                                    <td>
                                        <button class="table-action view-waste-types" type="button"
                                            data-view-waste-types
                                            data-waste-types-summary="{{ $transaksi['nama'] }} · {{ count($transaksi['daftarItem']) }} jenis sampah"
                                            data-waste-types-status="{{ $transaksi['status'] }}"
                                            data-waste-types-items="{{ $jsonDaftarItem }}">
                                            Lihat jenis sampah
                                        </button>
                                    </td>
                                    <td class="transaction-service-cell">
                                        @if ($transaksi['metodePengiriman'] === 'pickup')
                                            <strong>Jemput</strong>
                                            <small>{{ $transaksi['alamatJemput'] ?: 'Alamat belum diisi' }}</small>
                                            <small>{{ $transaksi['teleponPengguna'] ?: ($transaksi['kecamatanPengguna'] ?: '') }}</small>
                                        @else
                                            <strong>Antar mandiri</strong>
                                        @endif
                                    </td>
                                    <td>{{ $teksBerat }}</td>
                                    <td>{{ $teksNilai }}</td>
                                    <td>{{ $transaksi['tanggal'] }}</td>
                                    <td>
                                        <span class="status-tag {{ $transaksi['status'] }}">{{ $labelStatus($transaksi) }}</span>
                                    </td>
                                    <td>
                                        <div class="table-actions">
                                            @if ($aksiBerikutnya === 'finalize_weighing')
                                                <button class="table-action" type="button"
                                                    data-open-weigh
                                                    data-action-url="{{ route('admin.transactions.update', $transaksi['idDatabase']) }}"
                                                    data-weigh-summary="{{ $transaksi['nama'] }} · timbang setiap jenis sampah secara terpisah."
                                                    data-weigh-items="{{ $jsonDaftarItem }}">
                                                    {{ $labelAksiBerikutnya }}
                                                </button>
                                            @else
                                                <form method="POST" action="{{ route('admin.transactions.update', $transaksi['idDatabase']) }}">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="action" value="{{ $aksiBerikutnya }}" />
                                                    <button class="table-action" type="submit">{{ $labelAksiBerikutnya }}</button>
                                                </form>
                                            @endif
                                            <button class="table-action cancel" type="button"
                                                data-open-cancel
                                                data-action-url="{{ route('admin.transactions.update', $transaksi['idDatabase']) }}"
                                                data-confirm-copy="Setoran {{ $transaksi['nama'] }} ({{ $transaksi['kode'] }}) akan dibatalkan.">
                                                Batalkan
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-state" data-transactions-empty>
                    <span>♻</span>
                    <h3>Tidak ada setoran yang menunggu</h3>
                    <p>Setoran yang selesai atau dibatalkan bisa dilihat di Riwayat.</p>
                </div>
            @endif

            <div class="table-footer">
                <span data-transaction-count>
                    Menampilkan {{ $daftarAntrian->count() }} dari {{ $totalAntrianAktif }} setoran yang belum selesai
                </span>
                <span class="pagination-label">EcoBank · Setoran sampah</span>
            </div>
        </article>
    </section>

    <section class="panel recent-panel">
        <div class="panel-heading">
            <div>
                <h2>Aktivitas terbaru</h2>
                <p>Riwayat setoran pada bulan terpilih</p>
            </div>
        </div>
        <div class="recent-list" data-recent-transactions>
            @forelse ($transaksiTerbaru as $transaksi)
                @php
                    $disetujui = $transaksi['status'] === 'approved';
                    $teksBerat = $transaksi['berat'] > 0 ? \App\Support\FormatAngka::beratKg($transaksi['berat']) : 'Belum ditimbang';
                @endphp
                <div class="recent-row">
                    <span class="recent-icon">♻</span>
                    <strong>{{ $transaksi['rincian'] }}</strong>
                    <small>{{ $transaksi['nama'] }} · {{ $teksBerat }}</small>
                    <time>{{ $transaksi['tanggal'] }}</time>
                    @if ($disetujui)
                        <b class="amount-positive">+ Rp {{ number_format($transaksi['nilai'], 0, ',', '.') }}</b>
                    @else
                        <b>{{ $labelStatus($transaksi) }}</b>
                    @endif
                </div>
            @empty
                <p class="inline-notice">
                    {{ $adaTransaksi ? 'Tidak ada transaksi pada bulan yang dipilih.' : 'Belum ada transaksi tercatat.' }}
                </p>
            @endforelse
        </div>
    </section>
@endsection

@push('modals')
    {{-- Modal pembatalan, modal input berat aktual (minimal 1 kg per jenis), dan modal rincian item. --}}
    <dialog class="confirm-dialog" data-confirm-dialog aria-labelledby="confirm-cancel-title">
        <form method="POST" action="" data-confirm-form>
            @csrf
            @method('PUT')
            <input type="hidden" name="action" value="cancel" />
            <span class="confirm-icon" data-confirm-icon>×</span>
            <h2 id="confirm-cancel-title" data-confirm-title>Batalkan setoran?</h2>
            <p data-confirm-copy></p>
            <div class="dialog-actions">
                <button class="button button-secondary" type="button" data-confirm-cancel>Kembali</button>
                <button class="button button-cancel" type="submit">Ya, batalkan</button>
            </div>
        </form>
    </dialog>

    <dialog class="confirm-dialog weigh-dialog" data-weigh-dialog aria-labelledby="weigh-dialog-title">
        <form method="POST" action="" data-weigh-form>
            @csrf
            @method('PUT')
            <input type="hidden" name="action" value="finalize_weighing" />
            <span class="confirm-icon">⚖</span>
            <h2 id="weigh-dialog-title">Konfirmasi hasil timbang</h2>
            <p data-weigh-summary>Masukkan berat aktual untuk setiap jenis sampah.</p>
            <div class="weigh-hint" role="note">
                <strong>Petunjuk pengisian berat:</strong>
                <ul>
                    <li>Berat minimal adalah <strong>1 kg</strong> untuk masing-masing jenis sampah.</li>
                    <li>Jika berat berupa angka berkoma/desimal, wajib gunakan tanda <strong>titik (.)</strong> sebagai pemisah desimal, contohnya <strong>5.2</strong> atau <strong>3.9</strong> (jangan pakai koma).</li>
                </ul>
            </div>
            <div class="weigh-items" data-weigh-items></div>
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
