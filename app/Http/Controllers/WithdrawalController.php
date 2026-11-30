<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Withdrawal;
use App\Services\AvailableBalanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WithdrawalController extends Controller
{
    public function index(Request $request, AvailableBalanceService $balanceService): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        $query = Withdrawal::query()->latest('dibuat_pada');
        if ($isAdmin) {
            $query->with('user');
        } else {
            $query->where('id_pengguna', $user->id_pengguna);
        }

        $withdrawals = $query->limit(200)->get()->map(
            fn (Withdrawal $withdrawal): array => $this->present($withdrawal, $isAdmin),
        );

        return response()->json([
            'data' => $withdrawals,
            'summary' => [
                'availableBalance' => $isAdmin ? null : $balanceService->forUser((int) $user->id_pengguna),
                'minimumAmount' => config('ecobank.minimal_penarikan'),
            ],
            'savedAccount' => $isAdmin ? null : [
                'bank' => $user->bank_tujuan,
                'accountNumber' => $user->nomor_rekening,
                'accountName' => $user->nama_rekening,
            ],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, AvailableBalanceService $balanceService): JsonResponse
    {
        $minimum = config('ecobank.minimal_penarikan');

        $data = $this->validateOrFail($request, [
            'amount' => ['required', 'integer', 'min:'.$minimum],
            'payoutBank' => ['required', Rule::in(config('ecobank.metode_penarikan'))],
            'accountNumber' => ['required', 'string', 'regex:/^[0-9]{8,20}$/'],
            'accountName' => ['required', 'string', 'min:2', 'max:100'],
            'saveAccount' => ['boolean'],
        ]);
        if ($data instanceof JsonResponse) {
            return $data;
        }

        $result = DB::transaction(function () use ($request, $data, $balanceService): Withdrawal|JsonResponse {
            $user = User::lockForUpdate()->find($request->user()->id_pengguna);
            if (! $user) {
                return response()->json(['error' => 'Akun tidak ditemukan.'], 404);
            }

            $availableBalance = $balanceService->forUser((int) $user->id_pengguna);
            if ($data['amount'] > $availableBalance) {
                return response()->json([
                    'error' => 'Nominal penarikan melebihi saldo yang tersedia.',
                    'availableBalance' => $availableBalance,
                ], 422);
            }

            if ($data['saveAccount'] ?? false) {
                $user->update([
                    'bank_tujuan' => $data['payoutBank'],
                    'nomor_rekening' => $data['accountNumber'],
                    'nama_rekening' => $data['accountName'],
                ]);
            }

            $withdrawal = Withdrawal::create([
                'kode_penarikan' => 'WD-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
                'id_pengguna' => $user->id_pengguna,
                'jumlah' => $data['amount'],
                'bank_tujuan' => $data['payoutBank'],
                'nomor_rekening' => $data['accountNumber'],
                'nama_rekening' => $data['accountName'],
                'status' => 'pending',
            ]);

            $balanceService->syncStoredBalance((int) $user->id_pengguna);

            return $withdrawal;
        });

        if ($result instanceof JsonResponse) {
            return $result;
        }

        return response()->json([
            'data' => $this->present($result, false),
            'summary' => [
                'availableBalance' => $balanceService->forUser((int) $request->user()->id_pengguna),
                'minimumAmount' => $minimum,
            ],
        ], 201)->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, int $id, AvailableBalanceService $balanceService): JsonResponse
    {
        $data = $this->validateOrFail($request, [
            'action' => ['required', Rule::in(['approve', 'reject', 'mark_paid'])],
            'reason' => ['required_if:action,reject', 'nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);
        if ($data instanceof JsonResponse) {
            return $data;
        }

        return DB::transaction(function () use ($id, $data, $balanceService): JsonResponse {
            $withdrawal = Withdrawal::lockForUpdate()->find($id);
            if (! $withdrawal) {
                return response()->json(['error' => 'Permintaan penarikan tidak ditemukan.'], 404);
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
                return response()->json(['error' => 'Aksi tidak sesuai dengan status penarikan saat ini.'], 409);
            }

            $withdrawal->update($updates);
            $balanceService->syncStoredBalance((int) $withdrawal->id_pengguna);
            $withdrawal->load('user');

            return response()->json(['data' => $this->present($withdrawal, true)]);
        });
    }

    public function cancel(Request $request, int $id, AvailableBalanceService $balanceService): JsonResponse
    {
        return DB::transaction(function () use ($request, $id, $balanceService): JsonResponse {
            $withdrawal = Withdrawal::where('id_pengguna', $request->user()->id_pengguna)
                ->lockForUpdate()
                ->find($id);

            if (! $withdrawal) {
                return response()->json(['error' => 'Permintaan penarikan tidak ditemukan.'], 404);
            }

            if ($withdrawal->status !== 'pending') {
                return response()->json(['error' => 'Penarikan hanya dapat dibatalkan sebelum diperiksa admin.'], 409);
            }

            $withdrawal->update(['status' => 'cancelled']);
            $balanceService->syncStoredBalance((int) $withdrawal->id_pengguna);

            return response()->json(['data' => $this->present($withdrawal, false)]);
        });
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
            'createdAt' => $withdrawal->dibuat_pada?->toIso8601String(),
            'reviewedAt' => $withdrawal->ditinjau_pada?->toIso8601String(),
            'paidAt' => $withdrawal->dibayar_pada?->toIso8601String(),
        ];
    }

    private function maskAccountNumber(string $accountNumber): string
    {
        return str_repeat('•', max(0, strlen($accountNumber) - 4)).substr($accountNumber, -4);
    }
}
