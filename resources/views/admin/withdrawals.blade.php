@extends('layouts.app')

@section('title', 'Penarikan saldo — EcoBank')
@section('page-id', 'withdrawal-admin')
@section('main-class', 'app-main withdrawal-admin-page')
@section('footer-tagline', 'Mengubah sampah menjadi harapan.')

@php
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
            <p class="eyebrow eyebrow-green">Keuangan anggota</p>
            <h1>Permintaan penarikan</h1>
            <p>Periksa rekening, setujui permintaan, lalu tandai terkirim setelah transfer benar-benar dilakukan.</p>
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

    <section class="panel withdrawal-admin-panel" aria-labelledby="withdrawal-admin-title">
        <div class="panel-heading">
            <div>
                <h2 id="withdrawal-admin-title">Semua permintaan</h2>
                <p data-withdrawal-admin-count>{{ $withdrawals->count() }} dari {{ $totalCount }} permintaan</p>
            </div>
            <form method="GET" action="{{ route('admin.withdrawals') }}">
                <label class="filter-select">
                    <span class="sr-only">Filter status penarikan</span>
                    <select name="status" onchange="this.form.submit()" data-withdrawal-admin-filter>
                        <option value="all" @selected($statusFilter === 'all')>Semua status</option>
                        <option value="pending" @selected($statusFilter === 'pending')>Menunggu pemeriksaan</option>
                        <option value="approved" @selected($statusFilter === 'approved')>Disetujui, belum dikirim</option>
                        <option value="paid" @selected($statusFilter === 'paid')>Sudah dikirim</option>
                        <option value="rejected" @selected($statusFilter === 'rejected')>Ditolak</option>
                        <option value="cancelled" @selected($statusFilter === 'cancelled')>Dibatalkan user</option>
                    </select>
                </label>
            </form>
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
                    @forelse ($withdrawals as $item)
                        <tr>
                            <td>
                                <strong>{{ $item['code'] }}</strong>
                                <small>{{ $item['createdAtLabel'] }}</small>
                            </td>
                            <td>{{ $item['userName'] ?: 'Anggota' }}</td>
                            <td><strong>Rp {{ number_format($item['amount'], 0, ',', '.') }}</strong></td>
                            <td>
                                <strong>{{ $item['payoutBank'] }} · {{ $item['accountNumber'] }}</strong>
                                <small>{{ $item['accountName'] }}</small>
                            </td>
                            <td>
                                <span class="withdrawal-status status-{{ $item['status'] }}">
                                    {{ $statusLabels[$item['status']] ?? $item['status'] }}
                                </span>
                                @if ($item['rejectionReason'])
                                    <small class="withdrawal-reason">{{ $item['rejectionReason'] }}</small>
                                @endif
                                @if ($item['transferReference'])
                                    <small>Ref: {{ $item['transferReference'] }}</small>
                                @endif
                            </td>
                            <td class="withdrawal-admin-actions">
                                @if ($item['status'] === 'pending')
                                    <form method="POST" action="{{ route('admin.withdrawals.update', $item['id']) }}"
                                        data-confirm-message="Setujui penarikan ini? Saldo anggota tetap ditahan sampai transfer dikirim.">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="action" value="approve" />
                                        <button class="table-action" type="submit">Setujui</button>
                                    </form>
                                    <button class="table-action cancel" type="button"
                                        data-open-reject-withdrawal
                                        data-action-url="{{ route('admin.withdrawals.update', $item['id']) }}"
                                        data-copy="Tolak penarikan {{ $item['code'] }} milik {{ $item['userName'] ?: 'Anggota' }}.">
                                        Tolak
                                    </button>
                                @elseif ($item['status'] === 'approved')
                                    <button class="table-action" type="button"
                                        data-open-paid-withdrawal
                                        data-action-url="{{ route('admin.withdrawals.update', $item['id']) }}"
                                        data-copy="Pastikan transfer {{ $item['code'] }} (Rp {{ number_format($item['amount'], 0, ',', '.') }}) sudah benar-benar dilakukan.">
                                        Tandai terkirim
                                    </button>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">Tidak ada permintaan dengan status ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('modals')
    <dialog class="confirm-dialog weigh-dialog" data-withdrawal-reject-dialog aria-labelledby="reject-withdrawal-title">
        <form method="POST" action="">
            @csrf
            @method('PUT')
            <input type="hidden" name="action" value="reject" />
            <span class="confirm-icon danger" aria-hidden="true">×</span>
            <h2 id="reject-withdrawal-title">Tolak penarikan?</h2>
            <p data-reject-copy>Masukkan alasan penolakan untuk anggota.</p>
            <label for="withdrawal-reject-reason">Alasan penolakan
                <textarea id="withdrawal-reject-reason" name="reason" maxlength="255" rows="2" required
                    placeholder="Contoh: Nama pemilik rekening tidak sesuai"></textarea>
            </label>
            <div class="dialog-actions">
                <button class="button button-secondary" type="button" data-dialog-close>Batal</button>
                <button class="button button-cancel" type="submit">Tolak permintaan</button>
            </div>
        </form>
    </dialog>

    <dialog class="confirm-dialog weigh-dialog" data-withdrawal-paid-dialog aria-labelledby="paid-withdrawal-title">
        <form method="POST" action="">
            @csrf
            @method('PUT')
            <input type="hidden" name="action" value="mark_paid" />
            <span class="confirm-icon" aria-hidden="true">✓</span>
            <h2 id="paid-withdrawal-title">Tandai dana terkirim?</h2>
            <p data-paid-copy>Pastikan transfer sudah benar-benar dilakukan.</p>
            <label for="withdrawal-transfer-ref">Nomor referensi transfer (opsional)
                <input id="withdrawal-transfer-ref" name="reference" type="text" maxlength="100"
                    placeholder="Contoh: TRF-20261202-001" />
            </label>
            <div class="dialog-actions">
                <button class="button button-secondary" type="button" data-dialog-close>Batal</button>
                <button class="button button-primary" type="submit">Tandai terkirim</button>
            </div>
        </form>
    </dialog>
@endpush

@push('scripts')
    <script src="{{ asset('js/withdrawals.js') }}"></script>
@endpush
