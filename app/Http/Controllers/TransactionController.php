<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use App\Models\WasteType;
use App\Services\AvailableBalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function deposit(Request $request): View
    {
        $user = $request->user();

        $wasteTypes = WasteType::where('aktif', true)
            ->orderBy('kategori')
            ->orderBy('nama_sampah')
            ->get();

        $pendingDeposits = Transaction::with(['details.wasteType', 'user'])
            ->where('id_pengguna', $user->id_pengguna)
            ->where('status', 'pending')
            ->where(function ($query): void {
                $query->where('tahap_proses', 'requested')
                    ->orWhere(function ($subQuery): void {
                        $subQuery->where('metode_pengiriman', 'self_delivery')
                            ->where('tahap_proses', 'weighing');
                    });
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->limit(200)
            ->get()
            ->map(fn (Transaction $transaction): array => self::present($transaction));

        return view('user.deposit', [
            'wasteTypes' => $wasteTypes,
            'wasteTypesByCategory' => $wasteTypes->groupBy('kategori'),
            'pendingDeposits' => $pendingDeposits,
        ]);
    }

    public function history(Request $request, AvailableBalanceService $balanceService): View
    {
        $user = $request->user();

        $wasteTypes = WasteType::where('aktif', true)
            ->orderBy('kategori')
            ->orderBy('nama_sampah')
            ->get();

        $transactions = Transaction::with(['details.wasteType', 'user'])
            ->where('id_pengguna', $user->id_pengguna)
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->limit(200)
            ->get()
            ->map(fn (Transaction $transaction): array => self::present($transaction));

        $approvedWeight = (float) DB::table('transaksi')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->where('transaksi.status', 'approved')
            ->where('transaksi.id_pengguna', $user->id_pengguna)
            ->sum('detail_transaksi.berat_kg');

        $pendingCount = DB::table('transaksi')
            ->where('id_pengguna', $user->id_pengguna)
            ->whereIn('status', ['pending', 'pickup_confirmed', 'weighing'])
            ->count();

        return view('user.history', [
            'transactions' => $transactions,
            'wasteTypes' => $wasteTypes,
            'summary' => [
                'balance' => $balanceService->forUser((int) $user->id_pengguna),
                'approvedWeight' => $approvedWeight,
                'pendingCount' => $pendingCount,
            ],
        ]);
    }

    public function dashboard(Request $request): View
    {
        $validated = Validator::make(
            ['period' => $request->query('period', '7d')],
            ['period' => ['required', 'in:7d,30d,12m']],
        )->validate();

        $period = $validated['period'];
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

        $chartWeights = $this->buildChartData($period, $chartStart, $weightsByDate);
        $maxChartWeight = max(array_column($chartWeights, 'weight') ?: [0]);

        $recentTransactions = Transaction::with(['details.wasteType', 'user'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->limit(3)
            ->get()
            ->map(fn (Transaction $transaction): array => self::present($transaction));

        return view('admin.dashboard', [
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
            'chartWeights' => $chartWeights,
            'chartPeriod' => $period,
            'maxChartWeight' => (float) $maxChartWeight,
            'recentTransactions' => $recentTransactions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'wasteTypeIds' => ['required_without:wasteTypeId', 'array', 'min:1'],
            'wasteTypeIds.*' => ['required', 'integer', 'min:1', 'distinct'],
            'wasteTypeId' => ['required_without:wasteTypeIds', 'integer', 'min:1'],
            'deliveryMethod' => ['required', 'in:pickup,self_delivery'],
            'pickupAddress' => ['required_if:deliveryMethod,pickup', 'nullable', 'string', 'max:255'],
        ], [
            'wasteTypeIds.required_without' => 'Pilih setidaknya satu jenis sampah.',
        ]);

        $wasteTypeIds = $data['wasteTypeIds'] ?? [$data['wasteTypeId']];
        $wasteTypes = WasteType::where('aktif', true)
            ->whereIn('id_sampah', $wasteTypeIds)
            ->get()
            ->keyBy('id_sampah');

        if ($wasteTypes->count() !== count($wasteTypeIds)) {
            return back()
                ->withErrors(['wasteTypeIds' => 'Jenis sampah tidak ditemukan atau sudah tidak aktif.'])
                ->withInput();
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

            return $transaction->load(['details.wasteType']);
        });

        $detailNames = $transaction->details
            ->map(fn (TransactionDetail $detail): string => $detail->wasteType?->nama_sampah ?? 'Sampah')
            ->implode(', ');

        $message = $transaction->metode_pengiriman === 'pickup'
            ? "Permintaan {$detailNames} tersimpan. Tunggu konfirmasi penjemputan dari pengurus."
            : "Permintaan {$detailNames} tersimpan. Bawa sampah ke bank untuk penimbangan.";

        return redirect()->route('user.deposit')->with('success', $message);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        if ($request->input('action') === 'cancel') {
            return $this->cancel($request, $id);
        }

        $data = $request->validate([
            'action' => ['nullable', 'in:edit,cancel'],
            'wasteTypeId' => ['required', 'integer', 'min:1'],
            'deliveryMethod' => ['required', 'in:pickup,self_delivery'],
            'pickupAddress' => ['required_if:deliveryMethod,pickup', 'nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();

        $error = DB::transaction(function () use ($id, $data, $user): ?array {
            $transaction = Transaction::with(['details.wasteType', 'user'])
                ->lockForUpdate()
                ->find($id);

            if (! $transaction || $transaction->id_pengguna !== $user->id_pengguna) {
                abort(404);
            }

            if ($transaction->status !== 'pending' || $transaction->tahap_proses !== 'requested') {
                return ['transaction' => 'Setoran hanya dapat diedit sebelum diproses pengurus.'];
            }

            $wasteType = WasteType::where('aktif', true)->find($data['wasteTypeId']);
            if (! $wasteType) {
                return ['wasteTypeId' => 'Jenis sampah tidak ditemukan atau sudah tidak aktif.'];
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

            return null;
        });

        if ($error !== null) {
            return redirect()->back(fallback: route('user.history'))
                ->withErrors($error)
                ->withInput();
        }

        return redirect()->back(fallback: route('user.history'))
            ->with('success', 'Perubahan setoran berhasil disimpan.');
    }

    public function cancel(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();

        $error = DB::transaction(function () use ($id, $user): ?string {
            $transaction = Transaction::lockForUpdate()->find($id);

            if (! $transaction || $transaction->id_pengguna !== $user->id_pengguna) {
                abort(404);
            }

            if (! $this->canUserCancel($transaction)) {
                return 'Setoran hanya dapat dibatalkan sebelum disetujui. Permintaan jemput tidak dapat dibatalkan setelah dikonfirmasi.';
            }

            $transaction->update([
                'tahap_proses' => 'cancelled',
                'status' => 'cancelled',
            ]);

            return null;
        });

        if ($error !== null) {
            return redirect()->back(fallback: route('user.history'))
                ->withErrors(['transaction' => $error]);
        }

        return redirect()->back(fallback: route('user.history'))
            ->with('success', 'Setoran berhasil dibatalkan.');
    }

    public function adminUpdate(Request $request, int $id, AvailableBalanceService $balanceService): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:confirm_pickup,start_weighing,finalize_weighing,cancel'],
            'actualWeight' => ['nullable', 'numeric', 'gt:0', 'max:10000', 'regex:/^\d+(\.\d{1,2})?$/'],
            'actualWeights' => ['nullable', 'array'],
            'actualWeights.*' => ['numeric', 'gt:0', 'max:10000', 'regex:/^\d+(\.\d{1,2})?$/'],
        ]);

        $user = $request->user();
        $action = $data['action'];

        $error = DB::transaction(function () use ($id, $data, $action, $user, $balanceService): ?array {
            $transaction = Transaction::with(['details.wasteType', 'user'])
                ->lockForUpdate()
                ->find($id);

            if (! $transaction) {
                abort(404);
            }

            $nextStage = $this->nextStageFor($transaction, $action);
            if ($nextStage === null) {
                return ['transaction' => 'Aksi tidak sesuai dengan tahap setoran saat ini.'];
            }

            if ($action === 'finalize_weighing') {
                return $this->finalizeWeighing($transaction, $data, $user->ensurePengurusId(), $balanceService);
            }

            $updates = [
                'tahap_proses' => $nextStage,
                'id_pengurus' => $user->ensurePengurusId(),
            ];
            if ($action === 'cancel') {
                $updates['status'] = 'cancelled';
            }

            $transaction->update($updates);

            return null;
        });

        if ($error !== null) {
            return redirect()->back(fallback: route('admin.transactions'))
                ->withErrors($error)
                ->withInput();
        }

        $messages = [
            'confirm_pickup' => 'Penjemputan dikonfirmasi. Setoran tetap berstatus pending.',
            'start_weighing' => 'Penimbangan dimulai. Setoran tetap berstatus pending hingga berat aktual disimpan.',
            'finalize_weighing' => 'Berat aktual tersimpan dan saldo pengguna sudah diperbarui.',
            'cancel' => 'Setoran dibatalkan.',
        ];

        return redirect()->back(fallback: route('admin.transactions'))
            ->with('success', $messages[$action] ?? 'Status setoran diperbarui.');
    }

    private function finalizeWeighing(
        Transaction $transaction,
        array $data,
        int $pengurusId,
        AvailableBalanceService $balanceService,
    ): ?array {
        $weights = $data['actualWeights'] ?? [];
        if ($transaction->details->count() === 1 && isset($data['actualWeight'])) {
            $weights[$transaction->details->first()->id_detail] = $data['actualWeight'];
        }

        $requiredIds = $transaction->details->pluck('id_detail')->map(fn ($id) => (string) $id)->all();
        $providedIds = array_map('strval', array_keys($weights));

        if (count($weights) !== count($requiredIds) || array_diff($requiredIds, $providedIds)) {
            return ['actualWeights' => 'Masukkan berat aktual untuk setiap jenis sampah dalam transaksi.'];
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

        return null;
    }

    private function canUserCancel(Transaction $transaction): bool
    {
        if ($transaction->status !== 'pending') {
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

    public static function present(Transaction $transaction): array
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
        $stage = $transaction->tahap_proses ?? ($transaction->status === 'approved' ? 'completed' : 'requested');
        $deliveryMethod = $transaction->metode_pengiriman ?? 'self_delivery';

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
            'deliveryMethod' => $deliveryMethod,
            'pickupAddress' => $transaction->alamat_jemput,
            'unitPrice' => $items[0]['unitPrice'] ?? 0,
            'userPhone' => $transaction->user?->telepon,
            'userDistrict' => $transaction->user?->kecamatan,
            'date' => $date->format('d M Y'),
            'month' => $date->format('Y-m'),
            'status' => $transaction->status,
            'stage' => $stage,
            'avatar' => '♻',
            'items' => $items,
            'canEdit' => count($items) === 1 && $transaction->status === 'pending' && $stage === 'requested',
            'canCancel' => $transaction->status === 'pending'
                && ($stage === 'requested' || ($deliveryMethod === 'self_delivery' && $stage === 'weighing')),
        ];
    }
}
