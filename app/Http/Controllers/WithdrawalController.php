<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Withdrawal;
use App\Services\AvailableBalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WithdrawalController extends Controller
{
    public function userIndex(Request $request, AvailableBalanceService $balanceService): View
    {
        $user = $request->user();
        $availableBalance = $balanceService->forUser((int) $user->id_pengguna);
        $minimumAmount = (int) config('ecobank.minimal_penarikan');

        $withdrawals = Withdrawal::where('id_pengguna', $user->id_pengguna)
            ->latest('dibuat_pada')
            ->limit(200)
            ->get()
            ->map(fn (Withdrawal $withdrawal): array => $this->present($withdrawal, false));

        return view('user.withdrawals', [
            'withdrawals' => $withdrawals,
            'availableBalance' => $availableBalance,
            'minimumAmount' => $minimumAmount,
            'savedAccount' => [
                'bank' => $user->bank_tujuan,
                'accountNumber' => $user->nomor_rekening,
                'accountName' => $user->nama_rekening,
            ],
        ]);
    }

    public function adminIndex(Request $request): View
    {
        $allowedStatuses = ['all', 'pending', 'approved', 'paid', 'rejected', 'cancelled'];
        $statusFilter = (string) $request->query('status', 'all');
        if (! in_array($statusFilter, $allowedStatuses, true)) {
            $statusFilter = 'all';
        }

        $totalCount = Withdrawal::count();

        $query = Withdrawal::with('user')->latest('dibuat_pada');
        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        $withdrawals = $query->limit(200)
            ->get()
            ->map(fn (Withdrawal $withdrawal): array => $this->present($withdrawal, true));

        return view('admin.withdrawals', [
            'withdrawals' => $withdrawals,
            'statusFilter' => $statusFilter,
            'totalCount' => $totalCount,
        ]);
    }

    public function store(Request $request, AvailableBalanceService $balanceService): RedirectResponse
    {
        $minimum = (int) config('ecobank.minimal_penarikan');

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:'.$minimum],
            'payoutBank' => ['required', Rule::in(config('ecobank.metode_penarikan'))],
            'accountNumber' => ['required', 'string', 'regex:/^[0-9]{8,20}$/'],
            'accountName' => ['required', 'string', 'min:2', 'max:100'],
            'saveAccount' => ['nullable', 'boolean'],
        ]);

        $saveAccount = $request->boolean('saveAccount');

        $error = DB::transaction(function () use ($request, $data, $saveAccount, $balanceService): ?array {
            $user = User::lockForUpdate()->find($request->user()->id_pengguna);
            if (! $user) {
                abort(404);
            }

            $availableBalance = $balanceService->forUser((int) $user->id_pengguna);
            if ($data['amount'] > $availableBalance) {
                return ['amount' => 'Nominal penarikan melebihi saldo yang tersedia.'];
            }

            if ($saveAccount) {
                $user->update([
                    'bank_tujuan' => $data['payoutBank'],
                    'nomor_rekening' => $data['accountNumber'],
                    'nama_rekening' => $data['accountName'],
                ]);
            }

            Withdrawal::create([
                'kode_penarikan' => 'WD-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
                'id_pengguna' => $user->id_pengguna,
                'jumlah' => $data['amount'],
                'bank_tujuan' => $data['payoutBank'],
                'nomor_rekening' => $data['accountNumber'],
                'nama_rekening' => $data['accountName'],
                'status' => 'pending',
            ]);

            $balanceService->syncStoredBalance((int) $user->id_pengguna);

            return null;
        });

        if ($error !== null) {
            return redirect()->route('user.withdrawals')
                ->withErrors($error)
                ->withInput();
        }

        return redirect()->route('user.withdrawals')
            ->with('success', 'Permintaan penarikan terkirim. Saldo sudah ditahan sementara menunggu pemeriksaan admin.');
    }

    public function update(Request $request, int $id, AvailableBalanceService $balanceService): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject', 'mark_paid'])],
            'reason' => ['required_if:action,reject', 'nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        $error = DB::transaction(function () use ($id, $data, $balanceService): ?string {
            $withdrawal = Withdrawal::lockForUpdate()->find($id);
            if (! $withdrawal) {
                abort(404);
            }

            $now = now();
            $updates = match ($data['action']) {
                'approve' => $withdrawal->status === 'pending'
                    ? ['status' => 'approved', 'ditinjau_pada' => $now, 'alasan_penolakan' => null]
                    : null,
                'reject' => $withdrawal->status === 'pending'
                    ? ['status' => 'rejected', 'ditinjau_pada' => $now, 'alasan_penolakan' => $data['reason']]
                    : null,
                'mark_paid' => $withdrawal->status === 'approved'
                    ? ['status' => 'paid', 'dibayar_pada' => $now, 'referensi_transfer' => $data['reference'] ?? null]
                    : null,
            };

            if ($updates === null) {
                return 'Aksi tidak sesuai dengan status penarikan saat ini.';
            }

            $withdrawal->update($updates);
            $balanceService->syncStoredBalance((int) $withdrawal->id_pengguna);

            return null;
        });

        if ($error !== null) {
            return redirect()->back(fallback: route('admin.withdrawals'))
                ->withErrors(['withdrawal' => $error]);
        }

        return redirect()->back(fallback: route('admin.withdrawals'))
            ->with('success', 'Status penarikan berhasil diperbarui.');
    }

    public function cancel(Request $request, int $id, AvailableBalanceService $balanceService): RedirectResponse
    {
        $error = DB::transaction(function () use ($request, $id, $balanceService): ?string {
            $withdrawal = Withdrawal::where('id_pengguna', $request->user()->id_pengguna)
                ->lockForUpdate()
                ->find($id);

            if (! $withdrawal) {
                abort(404);
            }

            if ($withdrawal->status !== 'pending') {
                return 'Penarikan hanya dapat dibatalkan sebelum diperiksa admin.';
            }

            $withdrawal->update(['status' => 'cancelled']);
            $balanceService->syncStoredBalance((int) $withdrawal->id_pengguna);

            return null;
        });

        if ($error !== null) {
            return redirect()->route('user.withdrawals')
                ->withErrors(['withdrawal' => $error]);
        }

        return redirect()->route('user.withdrawals')
            ->with('success', 'Permintaan dibatalkan. Saldo kembali tersedia.');
    }

    private function present(Withdrawal $withdrawal, bool $showFullAccount): array
    {
        return [
            'id' => (int) $withdrawal->id_penarikan,
            'code' => $withdrawal->kode_penarikan,
            'userName' => $withdrawal->user?->nama,
            'amount' => (int) $withdrawal->jumlah,
            'payoutBank' => $withdrawal->bank_tujuan,
            'accountNumber' => $showFullAccount
                ? $withdrawal->nomor_rekening
                : $this->maskAccountNumber($withdrawal->nomor_rekening),
            'accountName' => $withdrawal->nama_rekening,
            'status' => $withdrawal->status,
            'rejectionReason' => $withdrawal->alasan_penolakan,
            'transferReference' => $withdrawal->referensi_transfer,
            'createdAtLabel' => $withdrawal->dibuat_pada?->format('d M Y, H:i') ?? '—',
        ];
    }

    private function maskAccountNumber(string $accountNumber): string
    {
        return str_repeat('•', max(0, strlen($accountNumber) - 4)).substr($accountNumber, -4);
    }
}
