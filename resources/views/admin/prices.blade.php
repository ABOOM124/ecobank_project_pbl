{{-- Halaman Layanan & Harga Sampah Admin (JenisSampahController): pencarian, tambah, ubah, dan hapus jenis sampah. --}}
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
    $adaGalatForm = $errors->hasAny(['name', 'category', 'price']) && old('_form_action');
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
        <form class="price-toolbar-form" method="GET" action="{{ route('admin.prices') }}">
            <label class="search-field">
                <span aria-hidden="true">⌕</span>
                <input type="search" name="q" value="{{ $pencarian }}"
                    placeholder="Cari jenis sampah..." aria-label="Cari jenis sampah" data-price-search />
            </label>
            <button class="button button-secondary filter-submit-btn" type="submit">Cari</button>
            @if ($pencarian !== '')
                <a class="button button-secondary filter-submit-btn" href="{{ route('admin.prices') }}">Reset</a>
            @endif
        </form>
    </section>

    <div class="price-summary">
        <span><i class="status-dot"></i> <b data-price-count>{{ $totalAktif }} jenis sampah</b> aktif</span>
        <span>Harga berlaku per kilogram</span>
    </div>

    @if (session('success'))
        <p class="inline-notice" data-price-notice role="status" aria-live="polite">{{ session('success') }}</p>
    @elseif ($errors->any())
        <p class="inline-notice is-error" data-price-notice role="status" aria-live="polite">{{ $errors->first() }}</p>
    @endif

    <section class="price-grid" aria-label="Jenis sampah dan harga">
        @foreach ($infoKategori as $kategori => $detail)
            @php
                $daftarItem = $sampahPerKategori->get($kategori, collect());
                $jumlahKategori = $jumlahPerKategori[$kategori] ?? 0;
            @endphp
            <article class="price-category {{ $daftarItem->isEmpty() ? 'is-empty' : '' }}" data-category="{{ $kategori }}">
                <header>
                    <span class="category-icon {{ $detail['kelas'] }}">{{ $detail['ikon'] }}</span>
                    <div>
                        <h2>{{ $kategori }}</h2>
                        <p>{{ $detail['deskripsi'] }}</p>
                    </div>
                    <span class="category-total">{{ $jumlahKategori }} jenis</span>
                </header>
                <div class="waste-list" data-waste-list="{{ $kategori }}">
                    @foreach ($daftarItem as $item)
                        <div class="waste-row">
                            <strong title="{{ $item->nama_sampah }}">{{ $item->nama_sampah }}</strong>
                            <span>Rp {{ number_format((int) $item->harga_per_kg, 0, ',', '.') }}<small> /kg</small></span>
                            <div class="waste-actions">
                                <button class="icon-action" type="button"
                                    data-edit-price
                                    data-action-url="{{ route('admin.prices.update', $item->id_sampah) }}"
                                    data-name="{{ $item->nama_sampah }}"
                                    data-category="{{ $item->kategori }}"
                                    data-price="{{ (int) $item->harga_per_kg }}"
                                    aria-label="Ubah {{ $item->nama_sampah }}" title="Ubah harga">✎</button>
                                <form method="POST" action="{{ route('admin.prices.destroy', $item->id_sampah) }}"
                                    data-confirm-message="Hapus {{ $item->nama_sampah }} dari daftar harga?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="icon-action delete" type="submit"
                                        aria-label="Hapus {{ $item->nama_sampah }}" title="Hapus jenis sampah">×</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </article>
        @endforeach
    </section>
@endsection

@push('modals')
    {{-- Modal bersama untuk tambah (POST) dan ubah (PUT) jenis sampah. --}}
    <dialog class="edit-dialog" data-price-dialog data-open-on-load="{{ $adaGalatForm ? 'true' : 'false' }}">
        <form method="dialog" class="dialog-close-form">
            <button class="dialog-close" aria-label="Tutup" value="cancel">×</button>
        </form>
        <span class="eyebrow eyebrow-green">Pengaturan harga</span>
        <h2 data-dialog-title>{{ old('_dialog_title', 'Tambah jenis sampah') }}</h2>
        <form method="POST" action="{{ old('_form_action', route('admin.prices.store')) }}"
            data-price-form data-store-url="{{ route('admin.prices.store') }}">
            @csrf
            <input type="hidden" name="_method" value="{{ old('_method', 'POST') }}" data-price-method />
            <input type="hidden" name="_form_action" value="{{ old('_form_action', route('admin.prices.store')) }}" data-price-form-action />
            <input type="hidden" name="_dialog_title" value="{{ old('_dialog_title', 'Tambah jenis sampah') }}" data-price-dialog-title-input />

            <label>Jenis sampah
                <input name="name" required maxlength="80" value="{{ old('name') }}" placeholder="Contoh: Botol kaca" />
                @error('name')
                    <small class="field-error-inline">{{ $message }}</small>
                @enderror
            </label>
            <label>Kategori
                <select name="category">
                    @foreach (config('ecobank.kategori_sampah') as $kategori)
                        <option value="{{ $kategori }}" @selected(old('category', 'Plastik') === $kategori)>{{ $kategori }}</option>
                    @endforeach
                </select>
                @error('category')
                    <small class="field-error-inline">{{ $message }}</small>
                @enderror
            </label>
            <label>Harga per kilogram <span class="input-prefix">Rp</span>
                <input name="price" type="number" min="1" max="10000000" step="1"
                    value="{{ old('price') }}" required placeholder="Contoh: 2000" />
                @error('price')
                    <small class="field-error-inline">{{ $message }}</small>
                @enderror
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
