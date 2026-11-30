<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use App\Models\WasteType;
use App\Services\AvailableBalanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class TransactionController extends Controller
{
    public function index(Request $request, AvailableBalanceService $balanceService): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        $query = Transaction::with(['details.wasteType', 'user'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi');

        if (! $isAdmin) {
            $query->where('id_pengguna', $user->id_pengguna);
        }

        $transactions = $query->limit(200)->get()
            ->map(fn (Transaction $transaction): array => $this->present($transaction));

        $approvedQuery = DB::table('transaksi')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->where('transaksi.status', 'approved');
        $pendingQuery = DB::table('transaksi')
            ->whereIn('status', ['pending', 'pickup_confirmed', 'weighing']);

        if (! $isAdmin) {
            $approvedQuery->where('transaksi.id_pengguna', $user->id_pengguna);
            $pendingQuery->where('id_pengguna', $user->id_pengguna);
        }

        $approvedValue = (int) (clone $approvedQuery)->sum('detail_transaksi.subtotal');

        return response()->json([
            'data' => $transactions,
            'summary' => [
                'balance' => $isAdmin ? $approvedValue : $balanceService->forUser((int) $user->id_pengguna),
                'approvedWeight' => (float) (clone $approvedQuery)->sum('detail_transaksi.berat_kg'),
                'pendingCount' => $pendingQuery->count(),
            ],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function dashboard(Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'period' => ['in:7d,30d,12m'],
        ]);
        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $period = $request->query('period', '7d');
        $today = now();
        $monthStart = $today->copy()->startOfMonth();
        $nextMonth = $monthStart->copy()->addMonth();

        $chartStart = match ($period) {
            '30d' => $today->copy()->subDays(29)->startOfDay(),
            '12m' => $monthStart->copy()->subMonths(11),
            default => $today->copy()->subDays(6)->startOfDay(),
        };
        $chartEnd = $period === '12m'
            ? $nextMonth
            : $today->copy()->addDay()->startOfDay();

        $approvedDetails = DB::table('transaksi')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->where('transaksi.status', 'approved');

        $weightsByDate = (clone $approvedDetails)
            ->where('transaksi.tanggal', '>=', $chartStart)
            ->where('transaksi.tanggal', '<', $chartEnd)
            ->selectRaw('DATE(transaksi.tanggal) AS day, SUM(detail_transaksi.berat_kg) AS weight')
            ->groupBy('day')
            ->pluck('weight', 'day');

        return response()->json(['data' => [
            'totalTransactions' => Transaction::count(),
            'totalMembers' => User::where('peran', 'pengguna')->count(),
            'pendingTransactions' => Transaction::whereIn('status', ['pending', 'pickup_confirmed', 'weighing'])->count(),
            'totalWeight' => (float) (clone $approvedDetails)->sum('detail_transaksi.berat_kg'),
            'totalValue' => (int) (clone $approvedDetails)->sum('detail_transaksi.subtotal'),
            'monthlyWeight' => (float) (clone $approvedDetails)
                ->where('transaksi.tanggal', '>=', $monthStart)
                ->where('transaksi.tanggal', '<', $nextMonth)
                ->sum('detail_transaksi.berat_kg'),
            'monthlyTransactions' => Transaction::where('status', 'approved')
                ->where('tanggal', '>=', $monthStart)
                ->where('tanggal', '<', $nextMonth)
                ->count(),
            'chartWeights' => $this->buildChartData($period, $chartStart, $weightsByDate),
            'chartPeriod' => $period,
        ]])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateOrFail($request, [
            'wasteTypeIds' => ['required_without:wasteTypeId', 'array', 'min:1'],
            'wasteTypeIds.*' => ['required', 'integer', 'min:1', 'distinct'],
            'wasteTypeId' => ['required_without:wasteTypeIds', 'integer', 'min:1'],
            'deliveryMethod' => ['required', 'in:pickup,self_delivery'],
            'pickupAddress' => ['required_if:deliveryMethod,pickup', 'nullable', 'string', 'max:255'],
        ]);
        if ($data instanceof JsonResponse) {
            return $data;
        }

        $wasteTypeIds = $data['wasteTypeIds'] ?? [$data['wasteTypeId']];
        $wasteTypes = WasteType::where('aktif', true)
            ->whereIn('id_sampah', $wasteTypeIds)
            ->get()
            ->keyBy('id_sampah');

        if ($wasteTypes->count() !== count($wasteTypeIds)) {
            return response()->json(['error' => 'Jenis sampah tidak ditemukan atau sudah tidak aktif.'], 422);
        }

        $user = $request->user();

        $transaction = DB::transaction(function () use ($user, $data, $wasteTypeIds, $wasteTypes): Transaction {
            $transaction = Transaction::create([
                'kode_transaksi' => 'EB-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
                'id_pengguna' => $user->id_pengguna,
                'nama_pelanggan' => $user->nama,
                'tanggal' => now(),
                'status' => 'pending',
                'tahap_proses' => 'requested',
                'metode_pengiriman' => $data['deliveryMethod'],
                'alamat_jemput' => $data['deliveryMethod'] === 'pickup' ? $data['pickupAddress'] : null,
            ]);

            foreach ($wasteTypeIds as $wasteTypeId) {
                $wasteType = $wasteTypes->get($wasteTypeId);
                TransactionDetail::create([
                    'id_transaksi' => $transaction->id_transaksi,
                    'id_sampah' => $wasteType->id_sampah,
                    'berat_kg' => 0,
                    'harga_saat_transaksi' => $wasteType->harga_per_kg,
                    'subtotal' => 0,
                ]);
            }

            return $transaction->load(['details.wasteType', 'user']);
        });

        return response()->json(['data' => $this->present($transaction)], 201);
    }

    public function update(Request $request, int $id, AvailableBalanceService $balanceService): JsonResponse
    {
        $user = $request->user();
        $isUser = $user->peran === 'pengguna';

        $rules = $isUser
            ? [
                'action' => ['required', 'in:edit,cancel'],
                'wasteTypeId' => ['required_if:action,edit', 'integer', 'min:1'],
                'deliveryMethod' => ['required_if:action,edit', 'in:pickup,self_delivery'],
                'pickupAddress' => ['required_if:deliveryMethod,pickup', 'nullable', 'string', 'max:255'],
            ]
            : [
                'action' => ['required', 'in:confirm_pickup,start_weighing,finalize_weighing,cancel'],
                'actualWeight' => ['nullable', 'numeric', 'gt:0', 'max:10000', 'regex:/^\d+(\.\d{1,2})?$/'],
                'actualWeights' => ['nullable', 'array'],
                'actualWeights.*' => ['numeric', 'gt:0', 'max:10000', 'regex:/^\d+(\.\d{1,2})?$/'],
            ];

        $data = $this->validateOrFail($request, $rules);
        if ($data instanceof JsonResponse) {
            return $data;
        }

        return DB::transaction(function () use ($id, $data, $user, $isUser, $balanceService): JsonResponse {
            $transaction = Transaction::with(['details.wasteType', 'user'])
                ->lockForUpdate()
                ->find($id);

            if (! $transaction || ($isUser && $transaction->id_pengguna !== $user->id_pengguna)) {
                return response()->json(['error' => 'Transaksi tidak ditemukan.'], 404);
            }

            $action = $data['action'];

            if ($isUser && $action === 'edit') {
                return $this->editByUser($transaction, $data);
            }

            if ($isUser && ! $this->canUserCancel($transaction, $action)) {
                return response()->json([
                    'error' => 'Setoran hanya dapat dibatalkan sebelum disetujui. Permintaan jemput tidak dapat dibatalkan setelah dikonfirmasi.',
                ], 409);
            }

            $nextStage = $this->nextStageFor($transaction, $action);
            if ($nextStage === null) {
                return response()->json(['error' => 'Aksi tidak sesuai dengan tahap setoran saat ini.'], 409);
            }

            if ($action === 'finalize_weighing') {
                return $this->finalizeWeighing($transaction, $data, $user->ensurePengurusId(), $balanceService);
            }

            $updates = ['tahap_proses' => $nextStage];
            if (! $isUser) {
                $updates['id_pengurus'] = $user->ensurePengurusId();
            }
            if ($action === 'cancel') {
                $updates['status'] = 'cancelled';
            }

            $transaction->update($updates);

            return response()->json(['data' => $this->present($transaction->fresh(['details.wasteType', 'user']))]);
        });
    }

    private function editByUser(Transaction $transaction, array $data): JsonResponse
    {
        if ($transaction->status !== 'pending' || $transaction->tahap_proses !== 'requested') {
            return response()->json(['error' => 'Setoran hanya dapat diedit sebelum diproses pengurus.'], 409);
        }

        $wasteType = WasteType::where('aktif', true)->find($data['wasteTypeId']);
        if (! $wasteType) {
            return response()->json(['error' => 'Jenis sampah tidak ditemukan atau sudah tidak aktif.'], 422);
        }

        $transaction->update([
            'metode_pengiriman' => $data['deliveryMethod'],
            'alamat_jemput' => $data['deliveryMethod'] === 'pickup' ? $data['pickupAddress'] : null,
        ]);

        $transaction->details->first()?->update([
            'id_sampah' => $wasteType->id_sampah,
            'berat_kg' => 0,
            'harga_saat_transaksi' => $wasteType->harga_per_kg,
            'subtotal' => 0,
        ]);

        return response()->json(['data' => $this->present($transaction->fresh(['details.wasteType', 'user']))]);
    }

    private function finalizeWeighing(
        Transaction $transaction,
        array $data,
        int $pengurusId,
        AvailableBalanceService $balanceService,
    ): JsonResponse {
        $weights = $data['actualWeights'] ?? [];
        if ($transaction->details->count() === 1 && isset($data['actualWeight'])) {
            $weights[$transaction->details->first()->id_detail] = $data['actualWeight'];
        }

        $requiredIds = $transaction->details->pluck('id_detail')->map(fn ($id) => (string) $id)->all();
        $providedIds = array_map('strval', array_keys($weights));

        if (count($weights) !== count($requiredIds) || array_diff($requiredIds, $providedIds)) {
            return response()->json(['error' => 'Masukkan berat aktual untuk setiap jenis sampah dalam transaksi.'], 422);
        }

        foreach ($transaction->details as $detail) {
            $weight = (float) $weights[$detail->id_detail];
            $unitPrice = $detail->harga_saat_transaksi > 0
                ? $detail->harga_saat_transaksi
                : (float) ($detail->wasteType?->harga_per_kg ?? 0);

            $detail->update([
                'berat_kg' => $weight,
                'subtotal' => (int) round($weight * $unitPrice),
            ]);
        }

        $transaction->update([
            'tahap_proses' => 'completed',
            'status' => 'approved',
            'id_pengurus' => $pengurusId,
        ]);

        if ($transaction->id_pengguna !== null) {
            $balanceService->syncStoredBalance((int) $transaction->id_pengguna);
        }

        return response()->json(['data' => $this->present($transaction->fresh(['details.wasteType', 'user']))]);
    }

    private function canUserCancel(Transaction $transaction, string $action): bool
    {
        if ($action !== 'cancel' || $transaction->status !== 'pending') {
            return false;
        }

        return $transaction->tahap_proses === 'requested'
            || ($transaction->metode_pengiriman === 'self_delivery' && $transaction->tahap_proses === 'weighing');
    }

    private function nextStageFor(Transaction $transaction, string $action): ?string
    {
        if ($transaction->status !== 'pending') {
            return null;
        }

        return match ($action) {
            'confirm_pickup' => $transaction->tahap_proses === 'requested' && $transaction->metode_pengiriman === 'pickup'
                ? 'pickup_confirmed'
                : null,
            'start_weighing' => ($transaction->metode_pengiriman === 'self_delivery' && $transaction->tahap_proses === 'requested')
                || ($transaction->metode_pengiriman === 'pickup' && $transaction->tahap_proses === 'pickup_confirmed')
                ? 'weighing'
                : null,
            'finalize_weighing' => $transaction->tahap_proses === 'weighing' ? 'completed' : null,
            'cancel' => 'cancelled',
            default => null,
        };
    }

    private function buildChartData(string $period, Carbon $chartStart, $weightsByDate): array
    {
        $points = [];

        if ($period === '12m') {
            $monthlyWeights = [];
            foreach ($weightsByDate as $date => $weight) {
                $month = Carbon::parse($date)->format('Y-m');
                $monthlyWeights[$month] = ($monthlyWeights[$month] ?? 0) + (float) $weight;
            }

            $monthLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            for ($i = 0; $i < 12; $i++) {
                $month = $chartStart->copy()->addMonths($i);
                $points[] = [
                    'label' => $monthLabels[$month->month - 1],
                    'weight' => (float) ($monthlyWeights[$month->format('Y-m')] ?? 0),
                ];
            }

            return $points;
        }

        $dayLabels = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $dayCount = $period === '30d' ? 30 : 7;

        for ($i = 0; $i < $dayCount; $i++) {
            $day = $chartStart->copy()->addDays($i);
            $points[] = [
                'label' => $period === '30d' ? $day->format('j') : $dayLabels[$day->dayOfWeek],
                'date' => $day->translatedFormat('j M Y'),
                'weight' => (float) ($weightsByDate[$day->toDateString()] ?? 0),
            ];
        }

        return $points;
    }

    private function present(Transaction $transaction): array
    {
        $items = $transaction->details->map(fn (TransactionDetail $detail): array => [
            'detailId' => (int) $detail->id_detail,
            'wasteTypeId' => (int) $detail->id_sampah,
            'name' => $detail->wasteType?->nama_sampah ?? 'Jenis sampah dihapus',
            'category' => $detail->wasteType?->kategori ?? '—',
            'weight' => (float) $detail->berat_kg,
            'unitPrice' => (int) ($detail->harga_saat_transaksi ?: $detail->wasteType?->harga_per_kg ?? 0),
            'value' => (int) $detail->subtotal,
        ])->values()->all();

        $categories = array_values(array_unique(array_column($items, 'category')));
        $date = $transaction->tanggal ?? $transaction->dibuat_pada ?? now();

        return [
            'id' => $transaction->kode_transaksi,
            'dbId' => (int) $transaction->id_transaksi,
            'code' => $transaction->kode_transaksi,
            'name' => $transaction->nama_pelanggan,
            'waste' => implode(' ', $categories),
            'wasteCategories' => $categories,
            'wasteTypeId' => $items[0]['wasteTypeId'] ?? null,
            'detail' => implode(', ', array_column($items, 'name')),
            'weight' => (float) $transaction->details->sum('berat_kg'),
            'value' => (int) $transaction->details->sum('subtotal'),
            'deliveryMethod' => $transaction->metode_pengiriman ?? 'self_delivery',
            'pickupAddress' => $transaction->alamat_jemput,
            'unitPrice' => $items[0]['unitPrice'] ?? 0,
            'userPhone' => $transaction->user?->telepon,
            'userDistrict' => $transaction->user?->kecamatan,
            'date' => $date->format('d M Y'),
            'month' => $date->format('Y-m'),
            'status' => $transaction->status,
            'stage' => $transaction->tahap_proses ?? ($transaction->status === 'approved' ? 'completed' : 'requested'),
            'avatar' => '♻',
            'items' => $items,
        ];
    }
}
