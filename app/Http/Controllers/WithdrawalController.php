<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Withdrawal;
use App\Services\AvailableBalanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Controller API Penarikan Saldo (/api/withdrawals).
 * Mengelola daftar penarikan, pengajuan penarikan oleh anggota, pembatalan,
 * serta persetujuan, penolakan, dan pencatatan transfer oleh admin.
 */
class WithdrawalController extends Controller
{
    /**
     * Mengembalikan daftar penarikan, saldo tersedia, minimal penarikan, dan rekening tersimpan (GET /api/withdrawals).
     */
    public function index(Request $request, AvailableBalanceService $balanceService): JsonResponse
    {
        $user = $request->user();
        $adalahAdmin = $user->isAdmin();

        $query = Withdrawal::query()->latest('dibuat_pada');
        if ($adalahAdmin) {
            $query->with('user');
        } else {
            $query->where('id_pengguna', $user->id_pengguna);
        }

        $daftarPenarikan = $query->limit(200)->get()->map(
            fn (Withdrawal $penarikan): array => $this->present($penarikan, $adalahAdmin),
        );

        $saldoTersedia = $adalahAdmin
            ? null
            : $balanceService->forUser((int) $user->id_pengguna);

        return response()->json([
            'data' => $daftarPenarikan,
            'summary' => [
                'availableBalance' => $saldoTersedia,
                'minimumAmount' => config('ecobank.minimal_penarikan'),
            ],
            'savedAccount' => $adalahAdmin ? null : [
                'bank' => $user->bank_tujuan,
                'accountNumber' => $user->nomor_rekening,
                'accountName' => $user->nama_rekening,
            ],
        ])->header('Cache-Control', 'private, no-store');
    }

    /**
     * Membuat permintaan penarikan saldo baru dan langsung menahan saldo tersedia anggota (POST /api/withdrawals).
     */
    public function store(Request $request, AvailableBalanceService $balanceService): JsonResponse
    {
        $minimal = config('ecobank.minimal_penarikan');

        $validator = Validator::make($request->all(), [
            'amount' => ['required', 'integer', 'min:'.$minimal],
            'payoutBank' => ['required', Rule::in(config('ecobank.metode_penarikan'))],
            'accountNumber' => ['required', 'string', 'regex:/^[0-9]{8,20}$/'],
            'accountName' => ['required', 'string', 'min:2', 'max:100'],
            'saveAccount' => ['sometimes', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $data = $validator->validated();

        // Kunci baris akun (`lockForUpdate`) agar dua klik cepat tidak bisa menarik saldo melebihi batas.
        $hasil = DB::transaction(function () use ($request, $data, $balanceService): Withdrawal|JsonResponse {
            $user = User::query()->lockForUpdate()->find($request->user()->id_pengguna);
            if (! $user) {
                return response()->json(['error' => 'Akun tidak ditemukan.'], 404);
            }

            $saldoTersedia = $balanceService->forUser((int) $user->id_pengguna);
            if ($data['amount'] > $saldoTersedia) {
                return response()->json([
                    'error' => 'Nominal penarikan melebihi saldo yang tersedia.',
                    'availableBalance' => $saldoTersedia,
                ], 422);
            }

            if ($data['saveAccount'] ?? false) {
                $user->update([
                    'bank_tujuan' => $data['payoutBank'],
                    'nomor_rekening' => $data['accountNumber'],
                    'nama_rekening' => $data['accountName'],
                ]);
            }

            $penarikan = Withdrawal::create([
                'kode_penarikan' => 'WD-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
                'id_pengguna' => $user->id_pengguna,
                'jumlah' => $data['amount'],
                'bank_tujuan' => $data['payoutBank'],
                'nomor_rekening' => $data['accountNumber'],
                'nama_rekening' => $data['accountName'],
                'status' => 'pending',
            ]);

            $balanceService->syncStoredBalance((int) $user->id_pengguna);

            return $penarikan;
        });

        if ($hasil instanceof JsonResponse) {
            return $hasil;
        }

        return response()->json([
            'data' => $this->present($hasil, false),
            'summary' => [
                'availableBalance' => $balanceService->forUser((int) $request->user()->id_pengguna),
                'minimumAmount' => $minimal,
            ],
        ], 201)->header('Cache-Control', 'private, no-store');
    }

    /**
     * Memproses aksi admin (`approve`, `reject`, `mark_paid`) pada permintaan penarikan (PUT /api/withdrawals/{id}).
     */
    public function update(Request $request, int $id, AvailableBalanceService $balanceService): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'action' => ['required', Rule::in(['approve', 'reject', 'mark_paid'])],
            'reason' => ['required_if:action,reject', 'nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        return DB::transaction(function () use ($id, $validator, $balanceService): JsonResponse {
            $penarikan = Withdrawal::query()->lockForUpdate()->find($id);
            if (! $penarikan) {
                return response()->json(['error' => 'Permintaan penarikan tidak ditemukan.'], 404);
            }

            $data = $validator->validated();
            $sekarang = now();

            $pembaruan = match ($data['action']) {
                'approve' => $penarikan->status === 'pending'
                    ? ['status' => 'approved', 'ditinjau_pada' => $sekarang, 'alasan_penolakan' => null]
                    : null,
                'reject' => $penarikan->status === 'pending'
                    ? ['status' => 'rejected', 'ditinjau_pada' => $sekarang, 'alasan_penolakan' => $data['reason']]
                    : null,
                'mark_paid' => $penarikan->status === 'approved'
                    ? [
                        'status' => 'paid',
                        'dibayar_pada' => $sekarang,
                        'referensi_transfer' => $data['reference'] ?? null,
                    ]
                    : null,
            };

            if ($pembaruan === null) {
                return response()->json([
                    'error' => 'Aksi tidak sesuai dengan status penarikan saat ini.',
                ], 409);
            }

            $penarikan->update($pembaruan);
            $balanceService->syncStoredBalance((int) $penarikan->id_pengguna);
            $penarikan->load('user');

            return response()->json(['data' => $this->present($penarikan, true)]);
        });
    }

    /**
     * Membatalkan permintaan penarikan yang masih `pending` oleh anggota dan mengembalikan saldo tersedia.
     */
    public function cancel(Request $request, int $id, AvailableBalanceService $balanceService): JsonResponse
    {
        return DB::transaction(function () use ($request, $id, $balanceService): JsonResponse {
            $penarikan = Withdrawal::query()
                ->where('id_pengguna', $request->user()->id_pengguna)
                ->lockForUpdate()
                ->find($id);

            if (! $penarikan) {
                return response()->json(['error' => 'Permintaan penarikan tidak ditemukan.'], 404);
            }

            if ($penarikan->status !== 'pending') {
                return response()->json([
                    'error' => 'Penarikan hanya dapat dibatalkan sebelum diperiksa admin.',
                ], 409);
            }

            $penarikan->update(['status' => 'cancelled']);
            $balanceService->syncStoredBalance((int) $penarikan->id_pengguna);

            return response()->json(['data' => $this->present($penarikan, false)]);
        });
    }

    /**
     * Memformat model Withdrawal menjadi JSON; nomor rekening disamarkan untuk tampilan anggota dan penuh untuk admin.
     */
    private function present(Withdrawal $penarikan, bool $tampilkanNomorPenuh): array
    {
        return [
            'id' => (int) $penarikan->id_penarikan,
            'code' => $penarikan->kode_penarikan,
            'userName' => $penarikan->user?->nama,
            'amount' => (int) $penarikan->jumlah,
            'payoutBank' => $penarikan->bank_tujuan,
            'accountNumber' => $tampilkanNomorPenuh
                ? $penarikan->nomor_rekening
                : $this->samarkanRekening($penarikan->nomor_rekening),
            'accountName' => $penarikan->nama_rekening,
            'status' => $penarikan->status,
            'rejectionReason' => $penarikan->alasan_penolakan,
            'transferReference' => $penarikan->referensi_transfer,
            'createdAt' => $penarikan->dibuat_pada?->toIso8601String(),
            'reviewedAt' => $penarikan->ditinjau_pada?->toIso8601String(),
            'paidAt' => $penarikan->dibayar_pada?->toIso8601String(),
        ];
    }

    /**
     * Menyamarkan nomor rekening dengan hanya menyisakan 4 digit terakhir.
     */
    private function samarkanRekening(string $nomorRekening): string
    {
        return str_repeat('•', max(0, strlen($nomorRekening) - 4)).substr($nomorRekening, -4);
    }
}
