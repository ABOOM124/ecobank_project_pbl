{{-- Halaman Riwayat Setoran anggota (TransaksiController@halamanRiwayat): ringkasan saldo dan seluruh riwayat transaksi. --}}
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

    @if (session('success'))
        <p class="user-status is-success" data-user-status role="status">{{ session('success') }}</p>
    @elseif ($errors->any())
        <p class="user-status" data-user-status role="status">{{ $errors->first() }}</p>
    @endif

    <section class="history-stats" aria-label="Ringkasan setoran">
        <article>
            <span>Total setoran disetujui</span>
            <strong><span data-history-weight>{{ \App\Support\FormatAngka::berat($ringkasan['beratDisetujui']) }}</span> kg</strong>
        </article>
        <article>
            <span>Saldo tersedia</span>
            <strong data-history-value>Rp {{ number_format($ringkasan['saldo'], 0, ',', '.') }}</strong>
        </article>
        <article>
            <span>Menunggu konfirmasi</span>
            <strong data-history-pending>{{ $ringkasan['jumlahMenunggu'] }} setoran</strong>
        </article>
    </section>

    {{-- Tabel seluruh setoran anggota beserta tombol detail, edit, dan batal (jika memenuhi syarat tahap). --}}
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
                    @forelse ($daftarTransaksi as $transaksi)
                        @php
                            $sudahDitimbang = $transaksi['berat'] > 0;
                            $teksBerat = $sudahDitimbang ? \App\Support\FormatAngka::beratKg($transaksi['berat']) : 'Belum ditimbang';
                            $teksNilai = $transaksi['status'] === 'approved'
                                ? 'Rp ' . number_format($transaksi['nilai'], 0, ',', '.')
                                : ($transaksi['status'] === 'cancelled'
                                    ? '—'
                                    : ($sudahDitimbang
                                        ? 'Estimasi Rp ' . number_format($transaksi['nilai'], 0, ',', '.')
                                        : 'Menunggu timbang'));
                        @endphp
                        <tr>
                            <td>{{ $transaksi['tanggal'] }}</td>
                            <td>
                                <button class="table-action view-waste-types" type="button"
                                    data-user-view-waste-types
                                    data-waste-types-summary="{{ count($transaksi['daftarItem']) }} jenis sampah"
                                    data-waste-types-status="{{ $transaksi['status'] }}"
                                    data-waste-types-items="{{ json_encode($transaksi['daftarItem'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}">
                                    Lihat jenis sampah
                                </button>
                                <small>{{ $transaksi['id'] }}</small>
                            </td>
                            <td>{{ $teksBerat }}</td>
                            <td>
                                <span class="history-status status-{{ $transaksi['status'] }}">
                                    @if ($transaksi['status'] === 'approved')
                                        Selesai
                                    @elseif ($transaksi['status'] === 'cancelled')
                                        Dibatalkan
                                    @else
                                        @switch($transaksi['tahap'])
                                            @case('requested')
                                                {{ $transaksi['metodePengiriman'] === 'pickup' ? 'Menunggu konfirmasi penjemputan' : 'Menunggu sampah diantar' }}
                                                @break
                                            @case('pickup_confirmed')
                                                Penjemputan dikonfirmasi
                                                @break
                                            @case('weighing')
                                                Menunggu penimbangan
                                                @break
                                            @default
                                                Menunggu proses
                                        @endswitch
                                    @endif
                                </span>
                            </td>
                            <td>{{ $teksNilai }}</td>
                            <td>
                                @if ($transaksi['bisaEdit'] || $transaksi['bisaBatal'])
                                    <div class="table-actions">
                                        @if ($transaksi['bisaEdit'])
                                            <button class="table-action" type="button"
                                                data-user-edit-open
                                                data-action-url="{{ route('user.transactions.update', $transaksi['idDatabase']) }}"
                                                data-waste-type-id="{{ $transaksi['idSampahUtama'] }}"
                                                data-delivery-method="{{ $transaksi['metodePengiriman'] }}"
                                                data-pickup-address="{{ $transaksi['alamatJemput'] ?? '' }}">
                                                Edit
                                            </button>
                                        @endif
                                        @if ($transaksi['bisaBatal'])
                                            <form method="POST" action="{{ route('user.transactions.cancel', $transaksi['idDatabase']) }}"
                                                data-confirm-message="Batalkan setoran {{ $transaksi['id'] }}?">
                                                @csrf
                                                @method('PUT')
                                                <button class="table-action cancel" type="submit">Batal</button>
                                            </form>
                                        @endif
                                    </div>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">Belum ada setoran yang tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('modals')
    @include('partials.user_deposit_modals', ['daftarJenisSampah' => $daftarJenisSampah])
@endpush

@push('scripts')
    <script src="{{ asset('js/user-deposits.js') }}"></script>
@endpush
