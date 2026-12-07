{{-- Halaman Penarikan Saldo anggota (PenarikanController@halamanAnggota): transfer bank, e-wallet, atau tunai (Cash). --}}
@extends('layouts.app')

@section('title', 'Tarik saldo — EcoBank')
@section('description', 'Ajukan penarikan saldo EcoBank melalui transfer bank, e-wallet, atau ambil tunai (Cash).')
@section('body-class', 'app-page user-tool-page')
@section('page-id', 'user-withdrawals')
@section('main-class', 'app-main user-tool-main withdrawal-page')

@php
    $bankDipilih = old('payoutBank', $rekeningTersimpan['bank'] ?? '');
    $adalahTunaiDipilih = $bankDipilih === 'Cash';
    $nomorDipilih = old('accountNumber', $rekeningTersimpan['nomorRekening'] ?? '');
    $namaDipilih = old('accountName', $rekeningTersimpan['namaRekening'] ?? auth()->user()->nama);
    $nominalDipilih = max(0, (int) old('amount', 0));
    $bisaTarik = $saldoTersedia >= $minimalPenarikan;
    $lokasiBank = config('ecobank.lokasi_bank_sampah');
    $labelStatusTransfer = [
        'pending' => 'Menunggu pemeriksaan',
        'approved' => 'Disetujui · menunggu transfer',
        'paid' => 'Dana sudah dikirim',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];
    $labelStatusTunai = [
        'pending' => 'Menunggu pemeriksaan',
        'approved' => 'Disetujui · siap diambil tunai',
        'paid' => 'Sudah diserahkan tunai',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];
@endphp

@section('content')
    <div class="page-intro">
        <div>
            <p class="eyebrow eyebrow-green">Kelola saldo</p>
            <h1>Tarik saldo</h1>
            <p>Pilih transfer bank, e-wallet, atau ambil tunai (Cash) di Bank Sampah. Penarikan akan diperiksa dan disetujui admin terlebih dahulu.</p>
            <a class="button button-secondary withdrawal-back-link" href="{{ route('user.home') }}">
                ← Kembali ke beranda
            </a>
        </div>
    </div>

    @if (session('success'))
        <p class="user-status is-success" data-withdrawal-feedback role="status" aria-live="polite">
            {{ session('success') }}
        </p>
    @elseif ($errors->any())
        <p class="user-status" data-withdrawal-feedback role="status" aria-live="polite">
            {{ $errors->first() }}
        </p>
    @endif

    <div class="withdrawal-layout">
        <section class="withdrawal-form-card" aria-labelledby="withdrawal-form-title">
            <h2 class="sr-only" id="withdrawal-form-title">Formulir penarikan saldo</h2>
            <div class="withdrawal-available">
                <div>
                    <span>Saldo tersedia</span>
                    <strong data-withdrawal-balance>Rp {{ number_format($saldoTersedia, 0, ',', '.') }}</strong>
                </div>
                <span class="withdrawal-minimum">
                    Minimal tarik <b data-withdrawal-minimum>Rp {{ number_format($minimalPenarikan, 0, ',', '.') }}</b>
                </span>
            </div>

            <form method="POST" action="{{ route('user.withdrawals.store') }}" data-withdrawal-form
                data-available-balance="{{ $saldoTersedia }}"
                data-saved-account-number="{{ $rekeningTersimpan['nomorRekening'] ?? '' }}"
                data-saved-account-name="{{ $rekeningTersimpan['namaRekening'] ?? '' }}"
                data-user-name="{{ auth()->user()->nama }}">
                @csrf

                <label for="withdrawal-amount">Nominal penarikan</label>
                <div class="withdrawal-amount-field">
                    <span>Rp</span>
                    <input id="withdrawal-amount" name="amount" type="number"
                        min="{{ $minimalPenarikan }}" max="{{ $saldoTersedia }}" step="1" inputmode="numeric"
                        value="{{ old('amount') }}" placeholder="Contoh: 50.000" required />
                    <button type="button" data-withdrawal-all @disabled(! $bisaTarik)>Tarik semua</button>
                </div>
                @error('amount')
                    <small class="field-error-inline">{{ $message }}</small>
                @enderror

                <div class="withdrawal-quick-amounts" aria-label="Pilihan nominal cepat">
                    <button type="button" data-withdrawal-quick="50000" @disabled(50000 > $saldoTersedia)>Rp 50.000</button>
                    <button type="button" data-withdrawal-quick="75000" @disabled(75000 > $saldoTersedia)>Rp 75.000</button>
                    <button type="button" data-withdrawal-quick="all" @disabled(! $bisaTarik)>Semua saldo</button>
                </div>
                <small class="withdrawal-hint" data-withdrawal-hint>
                    @if ($bisaTarik)
                        Minimal Rp {{ number_format($minimalPenarikan, 0, ',', '.') }} dan maksimal sesuai saldo tersedia.
                    @else
                        Saldo tersedia belum mencapai minimal penarikan Rp {{ number_format($minimalPenarikan, 0, ',', '.') }}.
                    @endif
                </small>

                <label for="withdrawal-bank">Metode penarikan (Bank / e-wallet / Cash)</label>
                <select id="withdrawal-bank" name="payoutBank" required>
                    <option value="">Pilih metode penarikan</option>
                    <optgroup label="Tunai">
                        <option value="Cash" @selected($bankDipilih === 'Cash')>Cash (Ambil tunai di Bank Sampah)</option>
                    </optgroup>
                    <optgroup label="Bank">
                        @foreach (['BCA', 'BRI', 'BNI', 'Mandiri', 'BTN'] as $bank)
                            <option value="{{ $bank }}" @selected($bankDipilih === $bank)>{{ $bank }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="E-wallet">
                        @foreach (['DANA', 'GoPay', 'OVO', 'ShopeePay', 'LinkAja'] as $ewallet)
                            <option value="{{ $ewallet }}" @selected($bankDipilih === $ewallet)>{{ $ewallet }}</option>
                        @endforeach
                    </optgroup>
                </select>
                @error('payoutBank')
                    <small class="field-error-inline">{{ $message }}</small>
                @enderror

                {{-- Kotak lokasi pengambilan tunai tampil hanya saat metode Cash dipilih; input rekening ikut disembunyikan. --}}
                <div class="withdrawal-cash-info" data-withdrawal-cash-info @if (! $adalahTunaiDipilih) hidden @endif>
                    <span aria-hidden="true">💵</span>
                    <p>
                        <strong>Ambil tunai di {{ $lokasiBank['nama'] }}</strong>
                        <small>Tidak perlu nomor rekening. Setelah permintaan disetujui admin, ambil uang tunai langsung di <strong>{{ $lokasiBank['alamat'] }}</strong> ({{ $lokasiBank['jam_operasional'] }}) dengan menyebutkan kode penarikan dan nama penerima.</small>
                        <a class="location-maps-link" href="{{ $lokasiBank['maps_url'] }}" target="_blank" rel="noopener noreferrer">
                            Buka lokasi di Google Maps <span aria-hidden="true">↗</span>
                        </a>
                    </p>
                </div>

                <div class="withdrawal-account-fields" data-withdrawal-account-wrap @if ($adalahTunaiDipilih) hidden @endif>
                    <label for="withdrawal-account-number">Nomor rekening / akun</label>
                    <input id="withdrawal-account-number" name="accountNumber" type="text" inputmode="numeric"
                        autocomplete="off" pattern="[0-9]{8,20}" maxlength="20"
                        value="{{ $nomorDipilih }}" placeholder="Contoh: 1234567890"
                        @if (! $adalahTunaiDipilih) required @endif />
                    @error('accountNumber')
                        <small class="field-error-inline">{{ $message }}</small>
                    @enderror
                    <small class="withdrawal-hint">Periksa kembali nomor tujuan. Transfer ke nomor yang salah tidak bisa dibatalkan.</small>
                </div>

                <label for="withdrawal-account-name" data-account-name-label>
                    {{ $adalahTunaiDipilih ? 'Nama penerima tunai' : 'Nama pemilik rekening' }}
                </label>
                <input id="withdrawal-account-name" name="accountName" type="text" autocomplete="name"
                    maxlength="100" value="{{ $namaDipilih }}"
                    placeholder="{{ $adalahTunaiDipilih ? 'Nama penerima saat mengambil tunai' : 'Nama sesuai rekening' }}" required />
                @error('accountName')
                    <small class="field-error-inline">{{ $message }}</small>
                @enderror
                <small class="withdrawal-hint" data-account-name-hint>
                    {{ $adalahTunaiDipilih ? 'Pastikan nama sesuai dengan penerima yang akan mengambil dana tunai di Bank Sampah.' : 'Pastikan nama sesuai dengan pemilik rekening agar penarikan tidak ditolak.' }}
                </small>

                <label class="withdrawal-save-account" data-withdrawal-save-wrap @if ($adalahTunaiDipilih) hidden @endif>
                    <input type="checkbox" name="saveAccount" value="1" @checked(! $adalahTunaiDipilih && old('saveAccount')) />
                    <span>Simpan rekening ini untuk penarikan berikutnya</span>
                </label>

                <div class="withdrawal-notice">
                    <span aria-hidden="true">ⓘ</span>
                    <p>
                        <strong>Perlu persetujuan admin</strong>
                        <small data-withdrawal-notice-copy>
                            {{ $adalahTunaiDipilih ? 'Dana tunai dapat diambil di Bank Sampah setelah admin menyetujui permintaan penarikanmu.' : 'Dana dikirim setelah admin menyetujui, maksimal 1×24 jam kerja. Kami kabari lewat status penarikan.' }}
                        </small>
                    </p>
                </div>
                <div class="withdrawal-form-actions">
                    <a class="button button-secondary" href="{{ route('user.home') }}">Kembali ke beranda</a>
                    <button class="button button-primary" type="submit" data-withdrawal-submit @disabled(! $bisaTarik)>
                        Ajukan penarikan
                    </button>
                </div>
            </form>
        </section>

        <aside class="withdrawal-aside">
            <section class="withdrawal-summary" aria-labelledby="withdrawal-summary-title">
                <h2 id="withdrawal-summary-title">Ringkasan penarikan</h2>
                <dl>
                    <div>
                        <dt>Nominal penarikan</dt>
                        <dd data-withdrawal-summary-amount>Rp {{ number_format($nominalDipilih, 0, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt>Biaya admin</dt>
                        <dd class="withdrawal-free">Rp 0</dd>
                    </div>
                    <div class="withdrawal-total">
                        <dt>Total diterima</dt>
                        <dd data-withdrawal-summary-total>Rp {{ number_format($nominalDipilih, 0, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt>Sisa saldo</dt>
                        <dd data-withdrawal-summary-remaining>Rp {{ number_format(max(0, $saldoTersedia - $nominalDipilih), 0, ',', '.') }}</dd>
                    </div>
                </dl>
                <div class="withdrawal-destination">
                    <span data-withdrawal-destination-label>{{ $adalahTunaiDipilih ? 'Metode pengambilan' : 'Rekening tujuan' }}</span>
                    <strong data-withdrawal-destination>
                        @if ($adalahTunaiDipilih)
                            Cash · Ambil tunai di Bank Sampah
                        @elseif ($bankDipilih)
                            {{ $bankDipilih . ($nomorDipilih ? ' · ' . $nomorDipilih : '') }}
                        @else
                            Belum dipilih
                        @endif
                    </strong>
                    <small data-withdrawal-destination-name>
                        {{ $adalahTunaiDipilih && $namaDipilih ? 'Penerima: ' . $namaDipilih : $namaDipilih }}
                    </small>
                </div>
            </section>
            <section class="withdrawal-flow" aria-labelledby="withdrawal-flow-title">
                <h2 id="withdrawal-flow-title">Alur penarikan</h2>
                <ol>
                    <li><span>1</span><p><strong>Kamu ajukan penarikan</strong><small>Isi nominal lalu pilih transfer atau ambil tunai (Cash).</small></p></li>
                    <li><span>2</span><p><strong>Admin memeriksa dan menyetujui</strong><small>Saldo ditahan selama menunggu pemeriksaan.</small></p></li>
                    <li><span>3</span><p><strong>Dana cair sesuai metode</strong><small>Dana ditransfer ke rekening atau siap diambil tunai di Bank Sampah.</small></p></li>
                </ol>
            </section>
        </aside>
    </div>

    {{-- Daftar riwayat pengajuan penarikan; nomor rekening otomatis dimasking dari Controller. --}}
    <section class="panel withdrawal-history" aria-labelledby="withdrawal-history-title">
        <div class="panel-heading">
            <div>
                <h2 id="withdrawal-history-title">Riwayat penarikan</h2>
                <p>Lihat status permintaan dan alasan jika penarikan ditolak.</p>
            </div>
        </div>
        <div class="withdrawal-history-list" data-withdrawal-history>
            @forelse ($daftarPenarikan as $item)
                @php
                    $labelStatus = $item['adalahTunai'] ? $labelStatusTunai : $labelStatusTransfer;
                @endphp
                <article class="withdrawal-history-item">
                    <div class="withdrawal-history-main">
                        <strong>{{ $item['kode'] }} · Rp {{ number_format($item['jumlah'], 0, ',', '.') }}</strong>
                        @if ($item['adalahTunai'])
                            <small>Cash · Ambil tunai di Bank Sampah · Penerima: {{ $item['namaRekening'] }}</small>
                        @else
                            <small>{{ $item['bankTujuan'] }} · {{ $item['nomorRekening'] }} · {{ $item['namaRekening'] }}</small>
                        @endif
                        <time>{{ $item['waktuDibuat'] }}</time>
                        @if ($item['alasanPenolakan'])
                            <small class="withdrawal-reason">Alasan: {{ $item['alasanPenolakan'] }}</small>
                        @endif
                        @if ($item['referensiTransfer'])
                            <small>{{ $item['adalahTunai'] ? 'Catatan serah terima' : 'Referensi transfer' }}: {{ $item['referensiTransfer'] }}</small>
                        @endif
                    </div>
                    <div class="withdrawal-history-status">
                        <span class="withdrawal-status status-{{ $item['status'] }}">
                            {{ $labelStatus[$item['status']] ?? $item['status'] }}
                        </span>
                        @if ($item['status'] === 'pending')
                            <form method="POST" action="{{ route('user.withdrawals.cancel', $item['id']) }}"
                                data-confirm-message="Batalkan permintaan penarikan ini? Saldo akan tersedia kembali.">
                                @csrf
                                <button class="text-link" type="submit">Batalkan permintaan</button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <p class="inline-notice">Belum ada permintaan penarikan.</p>
            @endforelse
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/withdrawals.js') }}"></script>
@endpush
