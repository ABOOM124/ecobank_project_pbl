{{-- Halaman Setor Sampah anggota (TransaksiController@halamanSetor): katalog harga, form pengajuan, dan antrian saya. --}}
@extends('layouts.app')

@section('title', 'Setor Sampah — EcoBank')
@section('body-class', 'app-page user-tool-page')
@section('page-id', 'user-deposit')
@section('main-class', 'app-main user-tool-main')

@php
    $pilihanSampahLama = array_map('intval', (array) old('wasteTypeIds', []));
    $metodeLama = old('deliveryMethod', 'self_delivery');
    $jumlahDipilih = count($pilihanSampahLama);
    $lokasiBank = config('ecobank.lokasi_bank_sampah');
@endphp

@section('content')
    <div class="page-intro">
        <div>
            <p class="eyebrow eyebrow-green">Layanan EcoBank</p>
            <h1>Setor sampah</h1>
            <p>Pilih jenis sampah yang akan disetorkan, lalu pengurus akan menimbang berat aktualnya.</p>
        </div>
    </div>

    @if (session('success'))
        <p class="user-status is-success" data-user-status role="status">{{ session('success') }}</p>
    @elseif ($errors->has('transaction'))
        <p class="user-status" data-user-status role="status">{{ $errors->first('transaction') }}</p>
    @endif

    <section class="user-prices" aria-labelledby="prices-title">
        <div class="user-section-heading price-heading">
            <div>
                <p class="eyebrow eyebrow-green">Harga tukar sampah</p>
                <h2 id="prices-title">Harga aktif</h2>
                <p>Nilai per kilogram mengikuti harga terbaru dari pengurus.</p>
            </div>
            <span class="price-updated"><i></i> Harga aktif</span>
        </div>
        <div class="user-price-grid">
            @foreach (config('ecobank.kategori_sampah') as $kategori)
                @php
                    $daftarItem = $jenisSampahPerKategori->get($kategori, collect());
                @endphp
                <article class="user-price-category">
                    <h3>{{ $kategori }}</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Jenis sampah</th>
                                <th>Harga /kg</th>
                            </tr>
                        </thead>
                        <tbody data-user-price-list="{{ $kategori }}">
                            @forelse ($daftarItem as $item)
                                <tr>
                                    <td>{{ $item->nama_sampah }}</td>
                                    <td>Rp {{ number_format((int) $item->harga_per_kg, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2">Belum ada harga aktif.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Form pengajuan setoran baru dengan toggle lokasi antar mandiri vs alamat jemput. --}}
    <section class="user-request" aria-labelledby="deposit-title">
        <div class="user-section-heading">
            <p class="eyebrow eyebrow-green">Permintaan baru</p>
            <h2 id="deposit-title">Ajukan setoran</h2>
            <p>Pilih semua jenis sampah yang akan disetorkan. Berat minimal <strong>1 kg per jenis sampah</strong>, ditimbang oleh pengurus, lalu saldo masuk setelah dikonfirmasi.</p>
        </div>
        <form class="deposit-request-form" method="POST" action="{{ route('user.deposit.store') }}" data-deposit-form>
            @csrf
            <details class="waste-type-picker" @if ($errors->has('wasteTypeIds')) open @endif>
                <summary>
                    <span>Jenis sampah</span>
                    <span class="waste-type-picker-selection" data-deposit-selected>
                        {{ $jumlahDipilih > 0 ? $jumlahDipilih . ' jenis dipilih' : 'Pilih jenis sampah' }}
                    </span>
                </summary>
                <label class="waste-type-search" for="deposit-type-search">Cari jenis sampah
                    <input id="deposit-type-search" type="search" placeholder="Cari jenis..." data-waste-search />
                </label>
                <div class="waste-type-options" data-deposit-types>
                    @forelse ($daftarJenisSampah as $item)
                        <label class="waste-type-option">
                            <input type="checkbox" name="wasteTypeIds[]" value="{{ $item->id_sampah }}"
                                @checked(in_array((int) $item->id_sampah, $pilihanSampahLama, true)) />
                            <span>
                                <strong>{{ $item->nama_sampah }}</strong>
                                <small>Rp {{ number_format((int) $item->harga_per_kg, 0, ',', '.') }}/kg</small>
                            </span>
                        </label>
                    @empty
                        <p class="inline-notice">Belum ada jenis sampah aktif.</p>
                    @endforelse
                </div>
            </details>
            @error('wasteTypeIds')
                <small class="field-error-inline">{{ $message }}</small>
            @enderror

            <fieldset class="delivery-method-choice">
                <legend>Metode setoran</legend>
                <label>
                    <input type="radio" name="deliveryMethod" value="self_delivery"
                        @checked($metodeLama === 'self_delivery') />
                    <span><strong>Antar mandiri</strong><small>Bawa sampah ke bank sampah</small></span>
                </label>
                <label>
                    <input type="radio" name="deliveryMethod" value="pickup"
                        @checked($metodeLama === 'pickup') />
                    <span><strong>Minta dijemput</strong><small>Pengurus mengonfirmasi penjemputan</small></span>
                </label>
            </fieldset>
            @error('deliveryMethod')
                <small class="field-error-inline">{{ $message }}</small>
            @enderror

            <div class="self-delivery-info" data-self-delivery-info @if ($metodeLama === 'pickup') hidden @endif>
                <span aria-hidden="true">⌖</span>
                <div>
                    <strong>Lokasi antar mandiri · {{ $lokasiBank['nama'] }}</strong>
                    <p>{{ $lokasiBank['alamat'] }}</p>
                    <small>Jam operasional: {{ $lokasiBank['jam_operasional'] }} · Kontak: {{ $lokasiBank['telepon'] }}</small>
                    <a class="location-maps-link" href="{{ $lokasiBank['maps_url'] }}" target="_blank" rel="noopener noreferrer">
                        Buka di Google Maps <span aria-hidden="true">↗</span>
                    </a>
                </div>
            </div>

            <label class="pickup-address-field" data-pickup-address-wrap for="pickup-address"
                @if ($metodeLama !== 'pickup') hidden @endif>Alamat penjemputan
                <textarea id="pickup-address" name="pickupAddress" maxlength="255" rows="2"
                    placeholder="Nama jalan, nomor rumah, kelurahan"
                    @if ($metodeLama === 'pickup') required @endif>{{ old('pickupAddress', auth()->user()->alamat) }}</textarea>
            </label>
            @error('pickupAddress')
                <small class="field-error-inline">{{ $message }}</small>
            @enderror

            <button class="button button-primary" type="submit">Kirim permintaan <span aria-hidden="true">→</span></button>
        </form>
        @if ($errors->hasAny(['wasteTypeIds', 'deliveryMethod', 'pickupAddress']))
            <p class="inline-notice is-error" data-deposit-status role="status" aria-live="polite">
                {{ $errors->first() }}
            </p>
        @endif
    </section>

    {{-- Daftar setoran milik anggota yang masih menunggu proses pengurus. --}}
    <section class="panel history-panel" aria-labelledby="deposit-requests-title">
        <div class="panel-heading">
            <div>
                <h2 id="deposit-requests-title">Setoran saya</h2>
                <p>Antar mandiri bisa dibatalkan sampai disetujui. Penjemputan tidak bisa dibatalkan setelah dikonfirmasi.</p>
            </div>
        </div>
        <div class="history-table-wrap">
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
                <tbody class="user-history-list" data-deposit-requests>
                    @forelse ($daftarSetoranMenunggu as $transaksi)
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
                            <td colspan="6">Tidak ada setoran yang menunggu diproses.</td>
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
