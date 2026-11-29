@extends('layouts.app')

@section('title', 'Setor Sampah — EcoBank')
@section('body-class', 'app-page user-tool-page')
@section('page-id', 'user-deposit')
@section('main-class', 'app-main user-tool-main')

@section('content')
    <div class="page-intro">
        <div>
            <p class="eyebrow eyebrow-green">Layanan EcoBank</p>
            <h1>Setor sampah</h1>
            <p>Pilih jenis sampah yang akan disetorkan, lalu pengurus akan menimbang berat aktualnya.</p>
        </div>
    </div>
    <p class="user-status" data-user-status role="status" hidden></p>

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
            @foreach (config('ecobank.kategori_sampah') as $category)
                <article class="user-price-category">
                    <h3>{{ $category }}</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Jenis sampah</th>
                                <th>Harga /kg</th>
                            </tr>
                        </thead>
                        <tbody data-user-price-list="{{ $category }}">
                            <tr><td colspan="2">Memuat harga...</td></tr>
                        </tbody>
                    </table>
                </article>
            @endforeach
        </div>
        <p class="inline-notice" data-user-price-status role="status" hidden></p>
    </section>

    <section class="user-request" aria-labelledby="deposit-title">
        <div class="user-section-heading">
            <p class="eyebrow eyebrow-green">Permintaan baru</p>
            <h2 id="deposit-title">Ajukan setoran</h2>
            <p>Pilih semua jenis sampah yang akan disetorkan. Berat ditimbang oleh pengurus, lalu saldo masuk setelah dikonfirmasi.</p>
        </div>
        <form class="deposit-request-form" data-deposit-form>
            <details class="waste-type-picker">
                <summary>
                    <span>Jenis sampah</span>
                    <span class="waste-type-picker-selection" data-deposit-selected>Pilih jenis sampah</span>
                </summary>
                <label class="waste-type-search" for="deposit-type-search">Cari jenis sampah
                    <input id="deposit-type-search" type="search" placeholder="Cari jenis..." data-waste-search />
                </label>
                <div class="waste-type-options" data-deposit-types>
                    <p class="inline-notice">Memuat daftar jenis sampah...</p>
                </div>
            </details>
            <fieldset class="delivery-method-choice">
                <legend>Metode setoran</legend>
                <label>
                    <input type="radio" name="deliveryMethod" value="self_delivery" checked />
                    <span><strong>Antar mandiri</strong><small>Bawa sampah ke bank sampah</small></span>
                </label>
                <label>
                    <input type="radio" name="deliveryMethod" value="pickup" />
                    <span><strong>Minta dijemput</strong><small>Pengurus mengonfirmasi penjemputan</small></span>
                </label>
            </fieldset>
            <label class="pickup-address-field" data-pickup-address-wrap for="pickup-address" hidden>Alamat penjemputan
                <textarea id="pickup-address" name="pickupAddress" maxlength="255" rows="2" placeholder="Nama jalan, nomor rumah, kelurahan"></textarea>
            </label>
            <button class="button button-primary" type="submit">Kirim permintaan <span aria-hidden="true">→</span></button>
        </form>
        <p class="inline-notice" data-deposit-status role="status" aria-live="polite"></p>
    </section>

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
                    <tr><td colspan="6">Memuat setoran...</td></tr>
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
