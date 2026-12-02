@extends('layouts.app')

@section('title', 'Tarik saldo — EcoBank')
@section('description', 'Ajukan penarikan saldo EcoBank dan pantau statusnya.')
@section('body-class', 'app-page user-tool-page')
@section('page-id', 'user-withdrawals')
@section('main-class', 'app-main user-tool-main withdrawal-page')

@php
    $selectedBank = old('payoutBank', $savedAccount['bank'] ?? '');
    $selectedNumber = old('accountNumber', $savedAccount['accountNumber'] ?? '');
    $selectedName = old('accountName', $savedAccount['accountName'] ?? '');
    $selectedAmount = max(0, (int) old('amount', 0));
    $canWithdraw = $availableBalance >= $minimumAmount;
    $statusLabels = [
        'pending' => 'Menunggu pemeriksaan',
        'approved' => 'Disetujui · menunggu transfer',
        'paid' => 'Dana sudah dikirim',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];
@endphp

@section('content')
    <div class="page-intro">
        <div>
            <p class="eyebrow eyebrow-green">Kelola saldo</p>
            <h1>Tarik saldo</h1>
            <p>Kirim data rekening kamu. Penarikan akan diperiksa dan disetujui admin sebelum dana dikirim.</p>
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
                    <strong data-withdrawal-balance>Rp {{ number_format($availableBalance, 0, ',', '.') }}</strong>
                </div>
                <span class="withdrawal-minimum">
                    Minimal tarik <b data-withdrawal-minimum>Rp {{ number_format($minimumAmount, 0, ',', '.') }}</b>
                </span>
            </div>

            <form method="POST" action="{{ route('user.withdrawals.store') }}" data-withdrawal-form
                data-available-balance="{{ $availableBalance }}">
                @csrf

                <label for="withdrawal-amount">Nominal penarikan</label>
                <div class="withdrawal-amount-field">
                    <span>Rp</span>
                    <input id="withdrawal-amount" name="amount" type="number"
                        min="{{ $minimumAmount }}" max="{{ $availableBalance }}" step="1000" inputmode="numeric"
                        value="{{ old('amount') }}" placeholder="Contoh: 50.000" required />
                    <button type="button" data-withdrawal-all @disabled(! $canWithdraw)>Tarik semua</button>
                </div>
                @error('amount')
                    <small class="field-error-inline">{{ $message }}</small>
                @enderror

                <div class="withdrawal-quick-amounts" aria-label="Pilihan nominal cepat">
                    <button type="button" data-withdrawal-quick="50000" @disabled(50000 > $availableBalance)>Rp 50.000</button>
                    <button type="button" data-withdrawal-quick="75000" @disabled(75000 > $availableBalance)>Rp 75.000</button>
                    <button type="button" data-withdrawal-quick="all" @disabled(! $canWithdraw)>Semua saldo</button>
                </div>
                <small class="withdrawal-hint" data-withdrawal-hint>
                    @if ($canWithdraw)
                        Minimal Rp {{ number_format($minimumAmount, 0, ',', '.') }} dan maksimal sesuai saldo tersedia.
                    @else
                        Saldo tersedia belum mencapai minimal penarikan Rp {{ number_format($minimumAmount, 0, ',', '.') }}.
                    @endif
                </small>

                <label for="withdrawal-bank">Bank / e-wallet tujuan</label>
                <select id="withdrawal-bank" name="payoutBank" required>
                    <option value="">Pilih bank / e-wallet</option>
                    <optgroup label="Bank">
                        @foreach (['BCA', 'BRI', 'BNI', 'Mandiri', 'BTN'] as $bank)
                            <option value="{{ $bank }}" @selected($selectedBank === $bank)>{{ $bank }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="E-wallet">
                        @foreach (['DANA', 'GoPay', 'OVO', 'ShopeePay', 'LinkAja'] as $ewallet)
                            <option value="{{ $ewallet }}" @selected($selectedBank === $ewallet)>{{ $ewallet }}</option>
                        @endforeach
                    </optgroup>
                </select>
                @error('payoutBank')
                    <small class="field-error-inline">{{ $message }}</small>
                @enderror

                <label for="withdrawal-account-number">Nomor rekening / akun</label>
                <input id="withdrawal-account-number" name="accountNumber" type="text" inputmode="numeric"
                    autocomplete="off" pattern="[0-9]{8,20}" maxlength="20"
                    value="{{ $selectedNumber }}" placeholder="Contoh: 1234567890" required />
                @error('accountNumber')
                    <small class="field-error-inline">{{ $message }}</small>
                @enderror
                <small class="withdrawal-hint">Periksa kembali nomor tujuan. Transfer ke nomor yang salah tidak bisa dibatalkan.</small>

                <label for="withdrawal-account-name">Nama pemilik rekening</label>
                <input id="withdrawal-account-name" name="accountName" type="text" autocomplete="name"
                    maxlength="100" value="{{ $selectedName }}" placeholder="Nama sesuai rekening" required />
                @error('accountName')
                    <small class="field-error-inline">{{ $message }}</small>
                @enderror
                <small class="withdrawal-hint">Pastikan nama sesuai dengan pemilik rekening agar penarikan tidak ditolak.</small>

                <label class="withdrawal-save-account">
                    <input type="checkbox" name="saveAccount" value="1" @checked(old('saveAccount')) />
                    <span>Simpan rekening ini untuk penarikan berikutnya</span>
                </label>

                <div class="withdrawal-notice">
                    <span aria-hidden="true">ⓘ</span>
                    <p><strong>Perlu persetujuan admin</strong><small>Dana dikirim setelah admin menyetujui, maksimal 1×24 jam kerja. Kami kabari lewat status penarikan.</small></p>
                </div>
                <div class="withdrawal-form-actions">
                    <a class="button button-secondary" href="{{ route('user.home') }}">Kembali ke beranda</a>
                    <button class="button button-primary" type="submit" data-withdrawal-submit @disabled(! $canWithdraw)>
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
                        <dd data-withdrawal-summary-amount>Rp {{ number_format($selectedAmount, 0, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt>Biaya admin</dt>
                        <dd class="withdrawal-free">Rp 0</dd>
                    </div>
                    <div class="withdrawal-total">
                        <dt>Total diterima</dt>
                        <dd data-withdrawal-summary-total>Rp {{ number_format($selectedAmount, 0, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt>Sisa saldo</dt>
                        <dd data-withdrawal-summary-remaining>Rp {{ number_format(max(0, $availableBalance - $selectedAmount), 0, ',', '.') }}</dd>
                    </div>
                </dl>
                <div class="withdrawal-destination">
                    <span>Rekening tujuan</span>
                    <strong data-withdrawal-destination>
                        {{ $selectedBank ? ($selectedBank . ($selectedNumber ? ' · ' . $selectedNumber : '')) : 'Belum dipilih' }}
                    </strong>
                    <small data-withdrawal-destination-name>{{ $selectedName }}</small>
                </div>
            </section>
            <section class="withdrawal-flow" aria-labelledby="withdrawal-flow-title">
                <h2 id="withdrawal-flow-title">Alur penarikan</h2>
                <ol>
                    <li><span>1</span><p><strong>Kamu ajukan penarikan</strong><small>Isi nominal dan data rekening.</small></p></li>
                    <li><span>2</span><p><strong>Admin memeriksa dan menyetujui</strong><small>Saldo ditahan selama menunggu pemeriksaan.</small></p></li>
                    <li><span>3</span><p><strong>Dana dikirim ke rekeningmu</strong><small>Status diperbarui setelah transfer dilakukan.</small></p></li>
                </ol>
            </section>
        </aside>
    </div>

    <section class="panel withdrawal-history" aria-labelledby="withdrawal-history-title">
        <div class="panel-heading">
            <div>
                <h2 id="withdrawal-history-title">Riwayat penarikan</h2>
                <p>Lihat status permintaan dan alasan jika penarikan ditolak.</p>
            </div>
        </div>
        <div class="withdrawal-history-list" data-withdrawal-history>
            @forelse ($withdrawals as $item)
                <article class="withdrawal-history-item">
                    <div class="withdrawal-history-main">
                        <strong>{{ $item['code'] }} · Rp {{ number_format($item['amount'], 0, ',', '.') }}</strong>
                        <small>{{ $item['payoutBank'] }} · {{ $item['accountNumber'] }} · {{ $item['accountName'] }}</small>
                        <time>{{ $item['createdAtLabel'] }}</time>
                        @if ($item['rejectionReason'])
                            <small class="withdrawal-reason">Alasan: {{ $item['rejectionReason'] }}</small>
                        @endif
                        @if ($item['transferReference'])
                            <small>Referensi transfer: {{ $item['transferReference'] }}</small>
                        @endif
                    </div>
                    <div class="withdrawal-history-status">
                        <span class="withdrawal-status status-{{ $item['status'] }}">
                            {{ $statusLabels[$item['status']] ?? $item['status'] }}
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
