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

/**
 * Controller API Transaksi Setor Sampah dan Ringkasan Dashboard Admin.
 * Menangani daftar transaksi, pengajuan setoran baru, pembaruan tahap verifikasi/penimbangan,
 * pembatalan, serta agregasi statistik dan grafik dashboard.
 */
class TransactionController extends Controller
{
    /**
     * Mengembalikan daftar 200 transaksi terbaru beserta ringkasan saldo, berat disetujui, dan jumlah pending.
     * Admin melihat semua transaksi; anggota hanya melihat transaksi miliknya sendiri (GET /api/transactions).
     */
    public function index(Request $request, AvailableBalanceService $balanceService): JsonResponse
    {
        $user = $request->user();
        $adalahAdmin = $user->isAdmin();

        $query = Transaction::with(['details.wasteType', 'user'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi');

        if (! $adalahAdmin) {
            $query->where('id_pengguna', $user->id_pengguna);
        }

        // Batasi maksimal 200 transaksi terbaru agar query tetap ringan jika riwayat sudah banyak.
        $daftarTransaksi = $query->limit(200)->get()
            ->map(fn (Transaction $transaksi): array => $this->present($transaksi));

        // Hitung ringkasan langsung di database agar selalu akurat meski daftar dibatasi 200 baris.
        $queryApproved = DB::table('transaksi')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->where('transaksi.status', 'approved');
        $queryPending = DB::table('transaksi')
            ->whereIn('status', ['pending', 'pickup_confirmed', 'weighing']);

        if (! $adalahAdmin) {
            $queryApproved->where('transaksi.id_pengguna', $user->id_pengguna);
            $queryPending->where('id_pengguna', $user->id_pengguna);
        }

        $totalNilaiDisetujui = (int) (clone $queryApproved)->sum('detail_transaksi.subtotal');

        $ringkasan = [
            'balance' => $adalahAdmin
                ? $totalNilaiDisetujui
                : $balanceService->forUser((int) $user->id_pengguna),
            'approvedWeight' => (float) (clone $queryApproved)->sum('detail_transaksi.berat_kg'),
            'pendingCount' => $queryPending->count(),
        ];

        return response()->json([
            'data' => $daftarTransaksi,
            'summary' => $ringkasan,
        ])->header('Cache-Control', 'private, no-store');
    }

    /**
     * Menghitung ringkasan KPI dashboard admin dan data grafik berat setoran sesuai periode 7d/30d/12m (GET /api/dashboard).
     */
    public function dashboard(Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'period' => ['sometimes', 'in:7d,30d,12m'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $periode = $request->query('period', '7d');
        $hariIni = now();
        $awalBulan = $hariIni->copy()->startOfMonth();
        $bulanBerikutnya = $awalBulan->copy()->addMonth();

        $awalGrafik = match ($periode) {
            '30d' => $hariIni->copy()->subDays(29)->startOfDay(),
            '12m' => $hariIni->copy()->startOfMonth()->subMonths(11),
            default => $hariIni->copy()->subDays(6)->startOfDay(),
        };
        $akhirGrafik = $periode === '12m'
            ? $awalBulan->copy()->addMonth()
            : $hariIni->copy()->addDay()->startOfDay();

        $detailDisetujui = DB::table('transaksi')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->where('transaksi.status', 'approved');

        $beratPerTanggal = (clone $detailDisetujui)
            ->where('transaksi.tanggal', '>=', $awalGrafik)
            ->where('transaksi.tanggal', '<', $akhirGrafik)
            ->selectRaw('DATE(transaksi.tanggal) AS hari, SUM(detail_transaksi.berat_kg) AS berat')
            ->groupBy('hari')
            ->pluck('berat', 'hari');

        $dataGrafik = $this->bangunDataGrafik($periode, $awalGrafik, $beratPerTanggal);

        return response()->json(['data' => [
            'totalTransactions' => Transaction::count(),
            'totalMembers' => User::where('peran', 'pengguna')->count(),
            'pendingTransactions' => Transaction::whereIn('status', ['pending', 'pickup_confirmed', 'weighing'])->count(),
            'totalWeight' => (float) (clone $detailDisetujui)->sum('detail_transaksi.berat_kg'),
            'totalValue' => (int) (clone $detailDisetujui)->sum('detail_transaksi.subtotal'),
            'monthlyWeight' => (float) (clone $detailDisetujui)
                ->where('transaksi.tanggal', '>=', $awalBulan)
                ->where('transaksi.tanggal', '<', $bulanBerikutnya)
                ->sum('detail_transaksi.berat_kg'),
            'monthlyTransactions' => Transaction::where('status', 'approved')
                ->where('tanggal', '>=', $awalBulan)
                ->where('tanggal', '<', $bulanBerikutnya)
                ->count(),
            'chartWeights' => $dataGrafik,
            'chartPeriod' => $periode,
        ]])->header('Cache-Control', 'private, no-store');
    }

    /**
     * Membuat permintaan setoran sampah baru dari anggota dengan satu atau banyak jenis sampah (POST /api/transactions).
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'wasteTypeIds' => ['required_without:wasteTypeId', 'array', 'min:1'],
            'wasteTypeIds.*' => ['required', 'integer', 'min:1', 'distinct'],
            'wasteTypeId' => ['required_without:wasteTypeIds', 'integer', 'min:1'],
            'deliveryMethod' => ['required', 'in:pickup,self_delivery'],
            'pickupAddress' => ['required_if:deliveryMethod,pickup', 'nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $data = $validator->validated();
        $daftarIdSampah = $data['wasteTypeIds'] ?? [$data['wasteTypeId']];

        // Simpan 1 header `transaksi` dan banyak baris `detail_transaksi` dalam satu transaksi database.
        $hasil = DB::transaction(function () use ($request, $data, $daftarIdSampah): Transaction|JsonResponse {
            $jenisSampahMap = WasteType::where('aktif', true)
                ->whereIn('id_sampah', $daftarIdSampah)
                ->lockForUpdate()
                ->get()
                ->keyBy('id_sampah');

            if ($jenisSampahMap->count() !== count($daftarIdSampah)) {
                return response()->json(['error' => 'Jenis sampah tidak ditemukan atau sudah tidak aktif.'], 422);
            }

            $user = $request->user();
            $transaksi = Transaction::create([
                'kode_transaksi' => 'EB-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
                'id_pengguna' => $user->id_pengguna,
                'nama_pelanggan' => $user->nama,
                'tanggal' => now(),
                'status' => 'pending',
                'tahap_proses' => 'requested',
                'metode_pengiriman' => $data['deliveryMethod'],
                'alamat_jemput' => $data['deliveryMethod'] === 'pickup' ? $data['pickupAddress'] : null,
            ]);

            foreach ($daftarIdSampah as $idSampah) {
                $sampah = $jenisSampahMap->get($idSampah);
                TransactionDetail::create([
                    'id_transaksi' => $transaksi->id_transaksi,
                    'id_sampah' => $sampah->id_sampah,
                    'berat_kg' => 0,
                    'harga_saat_transaksi' => $sampah->harga_per_kg,
                    'subtotal' => 0,
                ]);
            }

            return $transaksi->load(['details.wasteType', 'user']);
        });

        if ($hasil instanceof JsonResponse) {
            return $hasil;
        }

        return response()->json([
            'data' => $this->present($hasil),
        ], 201);
    }

    /**
     * Memperbarui transaksi berdasarkan peran dan aksi (PUT /api/transactions/{id}).
     * - Pengguna: `edit` atau `cancel` sebelum diproses pengurus.
     * - Admin: `confirm_pickup`, `start_weighing`, `finalize_weighing`, atau `cancel`.
     */
    public function update(Request $request, int $id, AvailableBalanceService $balanceService): JsonResponse
    {
        $user = $request->user();
        $adalahPengguna = $user->peran === 'pengguna';

        $aturan = $adalahPengguna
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

        $validator = Validator::make($request->all(), $aturan);
        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        return DB::transaction(function () use ($id, $validator, $user, $adalahPengguna, $balanceService): JsonResponse {
            $transaksi = Transaction::with(['details.wasteType', 'user'])
                ->lockForUpdate()
                ->find($id);

            if (! $transaksi || ($adalahPengguna && $transaksi->id_pengguna !== $user->id_pengguna)) {
                return response()->json(['error' => 'Transaksi tidak ditemukan.'], 404);
            }

            $data = $validator->validated();
            $aksi = $data['action'];

            if ($adalahPengguna && $aksi === 'edit') {
                return $this->prosesEditPengguna($transaksi, $data);
            }

            if ($adalahPengguna && ! $this->penggunaBolehBatal($transaksi, $aksi)) {
                return response()->json([
                    'error' => 'Setoran hanya dapat dibatalkan sebelum disetujui. Permintaan jemput tidak dapat dibatalkan setelah dikonfirmasi.',
                ], 409);
            }

            $tahapBerikutnya = $this->tentukanTahapBerikutnya($transaksi, $aksi);
            if ($tahapBerikutnya === null) {
                return response()->json(['error' => 'Aksi tidak sesuai dengan tahap setoran saat ini.'], 409);
            }

            if ($aksi === 'finalize_weighing') {
                return $this->selesaikanPenimbangan($transaksi, $data, $user->ensurePengurusId(), $balanceService);
            }

            $pembaruan = ['tahap_proses' => $tahapBerikutnya];
            if (! $adalahPengguna) {
                $pembaruan['id_pengurus'] = $user->ensurePengurusId();
            }
            if ($aksi === 'cancel') {
                $pembaruan['status'] = 'cancelled';
            }

            $transaksi->update($pembaruan);

            return response()->json(['data' => $this->present($transaksi->fresh(['details.wasteType', 'user']))]);
        });
    }

    /**
     * Memproses aksi edit jenis sampah/metode pengiriman oleh anggota selama tahap masih `requested`.
     */
    private function prosesEditPengguna(Transaction $transaksi, array $data): JsonResponse
    {
        if ($transaksi->status !== 'pending' || $transaksi->tahap_proses !== 'requested') {
            return response()->json(['error' => 'Setoran hanya dapat diedit sebelum diproses pengurus.'], 409);
        }

        $jenisSampah = WasteType::where('aktif', true)->lockForUpdate()->find($data['wasteTypeId']);
        if (! $jenisSampah) {
            return response()->json(['error' => 'Jenis sampah tidak ditemukan atau sudah tidak aktif.'], 422);
        }

        $transaksi->update([
            'metode_pengiriman' => $data['deliveryMethod'],
            'alamat_jemput' => $data['deliveryMethod'] === 'pickup' ? $data['pickupAddress'] : null,
        ]);

        // Perbarui item rincian pertama jika masih 1 jenis sampah.
        $detailPertama = $transaksi->details->first();
        if ($detailPertama) {
            $detailPertama->update([
                'id_sampah' => $jenisSampah->id_sampah,
                'berat_kg' => 0,
                'harga_saat_transaksi' => $jenisSampah->harga_per_kg,
                'subtotal' => 0,
            ]);
        }

        return response()->json(['data' => $this->present($transaksi->fresh(['details.wasteType', 'user']))]);
    }

    /**
     * Menyimpan berat aktual setiap item, menghitung subtotal, menyetujui transaksi, dan menyinkronkan saldo anggota.
     */
    private function selesaikanPenimbangan(
        Transaction $transaksi,
        array $data,
        int $idPengurus,
        AvailableBalanceService $balanceService,
    ): JsonResponse {
        $beratAktual = $data['actualWeights'] ?? [];
        if ($transaksi->details->count() === 1 && isset($data['actualWeight'])) {
            $beratAktual[$transaksi->details->first()->id_detail] = $data['actualWeight'];
        }

        $idDetailWajib = $transaksi->details->pluck('id_detail')->map(fn ($id) => (string) $id)->all();
        $idDetailDikirim = array_map('strval', array_keys($beratAktual));

        if (count($beratAktual) !== count($idDetailWajib) || array_diff($idDetailWajib, $idDetailDikirim)) {
            return response()->json(['error' => 'Masukkan berat aktual untuk setiap jenis sampah dalam transaksi.'], 422);
        }

        foreach ($transaksi->details as $detail) {
            $berat = (float) $beratAktual[$detail->id_detail];
            $hargaSatuan = $detail->harga_saat_transaksi > 0
                ? $detail->harga_saat_transaksi
                : (float) ($detail->wasteType?->harga_per_kg ?? 0);

            $detail->update([
                'berat_kg' => $berat,
                'subtotal' => (int) round($berat * $hargaSatuan),
            ]);
        }

        $transaksi->update([
            'tahap_proses' => 'completed',
            'status' => 'approved',
            'id_pengurus' => $idPengurus,
        ]);

        // Sinkronkan saldo anggota sekali saja setelah seluruh rincian selesai dihitung.
        if ($transaksi->id_pengguna !== null) {
            $balanceService->syncStoredBalance((int) $transaksi->id_pengguna);
        }

        return response()->json(['data' => $this->present($transaksi->fresh(['details.wasteType', 'user']))]);
    }

    /**
     * Memeriksa apakah anggota diizinkan membatalkan transaksi pada status dan tahap proses saat ini.
     */
    private function penggunaBolehBatal(Transaction $transaksi, string $aksi): bool
    {
        if ($aksi !== 'cancel' || $transaksi->status !== 'pending') {
            return false;
        }

        return $transaksi->tahap_proses === 'requested'
            || ($transaksi->metode_pengiriman === 'self_delivery' && $transaksi->tahap_proses === 'weighing');
    }

    /**
     * Mesin status (state machine) untuk memvalidasi transisi `tahap_proses` transaksi yang sah.
     */
    private function tentukanTahapBerikutnya(Transaction $transaksi, string $aksi): ?string
    {
        if ($transaksi->status !== 'pending') {
            return null;
        }

        return match ($aksi) {
            'confirm_pickup' => $transaksi->tahap_proses === 'requested' && $transaksi->metode_pengiriman === 'pickup'
                ? 'pickup_confirmed'
                : null,
            'start_weighing' => ($transaksi->metode_pengiriman === 'self_delivery' && $transaksi->tahap_proses === 'requested')
                || ($transaksi->metode_pengiriman === 'pickup' && $transaksi->tahap_proses === 'pickup_confirmed')
                ? 'weighing'
                : null,
            'finalize_weighing' => $transaksi->tahap_proses === 'weighing' ? 'completed' : null,
            'cancel' => 'cancelled',
            default => null,
        };
    }

    /**
     * Menyusun array titik grafik berat setoran per hari (7d/30d) atau per bulan (12m) lengkap dengan label kosong 0 kg.
     */
    private function bangunDataGrafik(string $periode, Carbon $awalGrafik, $beratPerTanggal): array
    {
        $hasil = [];

        if ($periode === '12m') {
            $beratPerBulan = [];
            foreach ($beratPerTanggal as $tanggal => $berat) {
                $bulan = Carbon::parse($tanggal)->format('Y-m');
                $beratPerBulan[$bulan] = ($beratPerBulan[$bulan] ?? 0) + (float) $berat;
            }

            $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            for ($i = 0; $i < 12; $i++) {
                $bulan = $awalGrafik->copy()->addMonths($i);
                $hasil[] = [
                    'label' => $namaBulan[$bulan->month - 1],
                    'weight' => (float) ($beratPerBulan[$bulan->format('Y-m')] ?? 0),
                ];
            }

            return $hasil;
        }

        $namaHari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $jumlahHari = $periode === '30d' ? 30 : 7;

        for ($i = 0; $i < $jumlahHari; $i++) {
            $hari = $awalGrafik->copy()->addDays($i);
            $hasil[] = [
                'label' => $periode === '30d' ? $hari->format('j') : $namaHari[$hari->dayOfWeek],
                'date' => $hari->translatedFormat('j M Y'),
                'weight' => (float) ($beratPerTanggal[$hari->toDateString()] ?? 0),
            ];
        }

        return $hasil;
    }

    /**
     * Memformat model Transaction beserta rincian itemnya menjadi payload JSON konsisten untuk frontend.
     */
    private function present(Transaction $transaksi): array
    {
        $items = $transaksi->details->map(function (TransactionDetail $detail): array {
            $hargaSatuan = (int) ($detail->harga_saat_transaksi ?: $detail->wasteType?->harga_per_kg ?? 0);

            return [
                'detailId' => (int) $detail->id_detail,
                'wasteTypeId' => (int) $detail->id_sampah,
                'name' => $detail->wasteType?->nama_sampah ?? 'Jenis sampah dihapus',
                'category' => $detail->wasteType?->kategori ?? '—',
                'weight' => (float) $detail->berat_kg,
                'unitPrice' => $hargaSatuan,
                'value' => (int) $detail->subtotal,
            ];
        })->values()->all();

        $kategoriUnik = array_values(array_unique(array_column($items, 'category')));
        $tanggal = $transaksi->tanggal ?? $transaksi->dibuat_pada ?? now();

        return [
            'id' => $transaksi->kode_transaksi,
            'dbId' => (int) $transaksi->id_transaksi,
            'code' => $transaksi->kode_transaksi,
            'name' => $transaksi->nama_pelanggan,
            'waste' => implode(' ', $kategoriUnik),
            'wasteCategories' => $kategoriUnik,
            'wasteTypeId' => $items[0]['wasteTypeId'] ?? null,
            'detail' => implode(', ', array_column($items, 'name')),
            'weight' => (float) $transaksi->details->sum('berat_kg'),
            'value' => (int) $transaksi->details->sum('subtotal'),
            'deliveryMethod' => $transaksi->metode_pengiriman ?? 'self_delivery',
            'pickupAddress' => $transaksi->alamat_jemput,
            'unitPrice' => $items[0]['unitPrice'] ?? 0,
            'userPhone' => $transaksi->user?->telepon,
            'userDistrict' => $transaksi->user?->kecamatan,
            'date' => $tanggal->format('d M Y'),
            'month' => $tanggal->format('Y-m'),
            'status' => $transaksi->status,
            'stage' => $transaksi->tahap_proses ?? ($transaksi->status === 'approved' ? 'completed' : 'requested'),
            'avatar' => '♻',
            'items' => $items,
        ];
    }
}
