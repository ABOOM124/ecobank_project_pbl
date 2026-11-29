@extends('layouts.app')

@section('title', 'Layanan & Harga — EcoBank')
@section('description', 'Atur jenis sampah yang diterima dan harga tukar EcoBank.')
@section('page-id', 'prices')
@section('footer-tagline', 'Mengubah sampah menjadi harapan.')

@php
    $infoKategori = [
        'Plastik' => ['deskripsi' => 'Botol dan kemasan plastik', 'ikon' => '♻', 'kelas' => ''],
        'Kertas' => ['deskripsi' => 'Kertas dan produk karton', 'ikon' => '▤', 'kelas' => 'category-blue'],
        'Logam' => ['deskripsi' => 'Logam dan kaleng bekas', 'ikon' => '⚙', 'kelas' => 'category-orange'],
        'Kaca' => ['deskripsi' => 'Botol dan wadah kaca', 'ikon' => '◇', 'kelas' => 'category-purple'],
    ];
@endphp

@section('content')
    <div class="page-intro">
        <div>
            <p class="eyebrow eyebrow-green">Pengaturan bank sampah</p>
            <h1>Layanan &amp; harga</h1>
            <p>Atur jenis sampah yang diterima dan nilai tukar per kilogram.</p>
        </div>
        <button class="button button-primary" type="button" data-add-waste>＋ Tambah jenis sampah</button>
    </div>

    <section class="price-toolbar panel">
        <div>
            <span class="eyebrow eyebrow-green">Harga tukar sampah</span>
            <h2>Daftar harga</h2>
            <p>Harga berlaku per kilogram saat transaksi disetujui.</p>
        </div>
        <label class="search-field">
            <span aria-hidden="true">⌕</span>
            <input type="search" placeholder="Cari jenis sampah..." aria-label="Cari jenis sampah" data-price-search />
        </label>
    </section>

    <div class="price-summary">
        <span><i class="status-dot"></i> <b data-price-count>0 jenis sampah</b> aktif</span>
        <span>Harga berlaku per kilogram</span>
    </div>

    <section class="price-grid" aria-label="Jenis sampah dan harga">
        @foreach ($infoKategori as $kategori => $detail)
            <article class="price-category" data-category="{{ $kategori }}">
                <header>
                    <span class="category-icon {{ $detail['kelas'] }}">{{ $detail['ikon'] }}</span>
                    <div>
                        <h2>{{ $kategori }}</h2>
                        <p>{{ $detail['deskripsi'] }}</p>
                    </div>
                    <span class="category-total">0 jenis</span>
                </header>
                <div class="waste-list" data-waste-list="{{ $kategori }}"></div>
            </article>
        @endforeach
    </section>
    <p class="inline-notice" data-price-notice role="status" aria-live="polite"></p>
@endsection

@push('modals')
    <dialog class="edit-dialog" data-price-dialog>
        <form method="dialog" class="dialog-close-form">
            <button class="dialog-close" aria-label="Tutup" value="cancel">×</button>
        </form>
        <span class="eyebrow eyebrow-green">Pengaturan harga</span>
        <h2 data-dialog-title>Ubah jenis sampah</h2>
        <form data-price-form>
            <input type="hidden" name="id" />
            <label>Jenis sampah
                <input name="name" required maxlength="80" placeholder="Contoh: Botol kaca" />
            </label>
            <label>Kategori
                <select name="category">
                    @foreach (config('ecobank.kategori_sampah') as $kategori)
                        <option value="{{ $kategori }}">{{ $kategori }}</option>
                    @endforeach
                </select>
            </label>
            <label>Harga per kilogram <span class="input-prefix">Rp</span>
                <input name="price" type="number" min="1" max="10000000" step="1" required placeholder="Contoh: 2000" />
            </label>
            <p class="form-helper">Masukkan angka dalam rupiah. Contoh: 2000 = Rp 2.000/kg.</p>
            <div class="dialog-actions">
                <button class="button button-secondary" type="button" data-dialog-cancel>Batal</button>
                <button class="button button-primary" type="submit">Simpan perubahan</button>
            </div>
        </form>
    </dialog>
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-prices.js') }}"></script>
@endpush
