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

/**
 * Mengelola seluruh alur transaksi setoran sampah:
 * pengajuan/edit/batal oleh anggota, dashboard statistik admin, dan verifikasi/timbang oleh pengurus.
 */
class TransaksiController extends Controller
{
    /**
     * Menampilkan halaman Setor Sampah anggota berisi daftar harga aktif dan setoran yang masih menunggu.
     */
    public function halamanSetor(Request $request): View
    {
        $pengguna = $request->user();

        $daftarJenisSampah = WasteType::where('aktif', true)
            ->orderBy('kategori')
            ->orderBy('nama_sampah')
            ->get();

        $daftarModelMenunggu = Transaction::with(['details.wasteType', 'user'])
            ->where('id_pengguna', $pengguna->id_pengguna)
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
            ->get();

        $daftarSetoranMenunggu = collect();
        foreach ($daftarModelMenunggu as $transaksi) {
            $daftarSetoranMenunggu->push(self::formatTransaksi($transaksi));
        }

        return view('user.deposit', [
            'daftarJenisSampah' => $daftarJenisSampah,
            'jenisSampahPerKategori' => $daftarJenisSampah->groupBy('kategori'),
            'daftarSetoranMenunggu' => $daftarSetoranMenunggu,
        ]);
    }

    /**
     * Menampilkan halaman Riwayat Setoran anggota beserta ringkasan saldo tersedia, berat disetujui, dan pending.
     */
    public function halamanRiwayat(Request $request, AvailableBalanceService $layananSaldo): View
    {
        $pengguna = $request->user();

        $daftarJenisSampah = WasteType::where('aktif', true)
            ->orderBy('kategori')
            ->orderBy('nama_sampah')
            ->get();

        $daftarModelTransaksi = Transaction::with(['details.wasteType', 'user'])
            ->where('id_pengguna', $pengguna->id_pengguna)
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->limit(200)
            ->get();

        $daftarTransaksi = collect();
        foreach ($daftarModelTransaksi as $transaksi) {
            $daftarTransaksi->push(self::formatTransaksi($transaksi));
        }

        $beratDisetujui = (float) DB::table('transaksi')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->where('transaksi.status', 'approved')
            ->where('transaksi.id_pengguna', $pengguna->id_pengguna)
            ->sum('detail_transaksi.berat_kg');

        $jumlahMenunggu = DB::table('transaksi')
            ->where('id_pengguna', $pengguna->id_pengguna)
            ->whereIn('status', ['pending', 'pickup_confirmed', 'weighing'])
            ->count();

        return view('user.history', [
            'daftarTransaksi' => $daftarTransaksi,
            'daftarJenisSampah' => $daftarJenisSampah,
            'ringkasan' => [
                'saldo' => $layananSaldo->forUser((int) $pengguna->id_pengguna),
                'beratDisetujui' => $beratDisetujui,
                'jumlahMenunggu' => $jumlahMenunggu,
            ],
        ]);
    }

    /**
     * Menampilkan Dashboard Admin berisi statistik utama, grafik batang (7d/30d/12m), dan 3 transaksi terbaru.
     */
    public function dashboard(Request $request): View
    {
        $tervalidasi = Validator::make(
            ['period' => $request->query('period', '7d')],
            ['period' => ['required', 'in:7d,30d,12m']],
        )->validate();

        $periode = $tervalidasi['period'];
        $hariIni = now();
        $awalBulan = $hariIni->copy()->startOfMonth();
        $bulanBerikutnya = $awalBulan->copy()->addMonth();

        if ($periode === '30d') {
            $awalGrafik = $hariIni->copy()->subDays(29)->startOfDay();
            $akhirGrafik = $hariIni->copy()->addDay()->startOfDay();
        } elseif ($periode === '12m') {
            $awalGrafik = $awalBulan->copy()->subMonths(11);
            $akhirGrafik = $bulanBerikutnya;
        } else {
            $awalGrafik = $hariIni->copy()->subDays(6)->startOfDay();
            $akhirGrafik = $hariIni->copy()->addDay()->startOfDay();
        }

        $detailDisetujui = DB::table('transaksi')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->where('transaksi.status', 'approved');

        $beratPerTanggal = (clone $detailDisetujui)
            ->where('transaksi.tanggal', '>=', $awalGrafik)
            ->where('transaksi.tanggal', '<', $akhirGrafik)
            ->selectRaw('DATE(transaksi.tanggal) AS hari, SUM(detail_transaksi.berat_kg) AS berat')
            ->groupBy('hari')
            ->pluck('berat', 'hari');

        $dataGrafik = $this->susunDataGrafik($periode, $awalGrafik, $beratPerTanggal);

        $beratGrafikTertinggi = 0.0;
        foreach ($dataGrafik as $titik) {
            if ($titik['berat'] > $beratGrafikTertinggi) {
                $beratGrafikTertinggi = (float) $titik['berat'];
            }
        }

        $daftarTerbaru = Transaction::with(['details.wasteType', 'user'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->limit(3)
            ->get();

        $transaksiTerbaru = collect();
        foreach ($daftarTerbaru as $transaksi) {
            $transaksiTerbaru->push(self::formatTransaksi($transaksi));
        }

        return view('admin.dashboard', [
            'totalTransaksi' => Transaction::count(),
            'totalAnggota' => User::where('peran', 'pengguna')->count(),
            'transaksiMenunggu' => Transaction::whereIn('status', ['pending', 'pickup_confirmed', 'weighing'])->count(),
            'totalBerat' => (float) (clone $detailDisetujui)->sum('detail_transaksi.berat_kg'),
            'totalNilai' => (int) (clone $detailDisetujui)->sum('detail_transaksi.subtotal'),
            'beratBulanIni' => (float) (clone $detailDisetujui)
                ->where('transaksi.tanggal', '>=', $awalBulan)
                ->where('transaksi.tanggal', '<', $bulanBerikutnya)
                ->sum('detail_transaksi.berat_kg'),
            'transaksiBulanIni' => Transaction::where('status', 'approved')
                ->where('tanggal', '>=', $awalBulan)
                ->where('tanggal', '<', $bulanBerikutnya)
                ->count(),
            'dataGrafik' => $dataGrafik,
            'periodeGrafik' => $periode,
            'beratGrafikTertinggi' => $beratGrafikTertinggi,
            'transaksiTerbaru' => $transaksiTerbaru,
        ]);
    }

    /**
     * Menyimpan permintaan setoran baru dari anggota beserta snapshot harga per jenis sampah.
     */
    public function simpan(Request $request): RedirectResponse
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

        $daftarIdSampah = $data['wasteTypeIds'] ?? [$data['wasteTypeId']];
        $jenisSampahDipilih = WasteType::where('aktif', true)
            ->whereIn('id_sampah', $daftarIdSampah)
            ->get()
            ->keyBy('id_sampah');

        if ($jenisSampahDipilih->count() !== count($daftarIdSampah)) {
            return back()
                ->withErrors(['wasteTypeIds' => 'Jenis sampah tidak ditemukan atau sudah tidak aktif.'])
                ->withInput();
        }

        $pengguna = $request->user();

        // Simpan header transaksi dan seluruh detail item dalam satu transaksi database agar atomik.
        $transaksi = DB::transaction(function () use ($pengguna, $data, $daftarIdSampah, $jenisSampahDipilih): Transaction {
            $transaksiBaru = Transaction::create([
                'kode_transaksi' => 'EB-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
                'id_pengguna' => $pengguna->id_pengguna,
                'nama_pelanggan' => $pengguna->nama,
                'tanggal' => now(),
                'status' => 'pending',
                'tahap_proses' => 'requested',
                'metode_pengiriman' => $data['deliveryMethod'],
                'alamat_jemput' => $data['deliveryMethod'] === 'pickup' ? $data['pickupAddress'] : null,
            ]);

            // Simpan alamat jemput terakhir ke akun warga agar form setoran berikutnya otomatis terisi.
            if ($data['deliveryMethod'] === 'pickup') {
                $pengguna->update([
                    'alamat' => $data['pickupAddress'],
                ]);
            }

            foreach ($daftarIdSampah as $idSampah) {
                $jenisSampah = $jenisSampahDipilih->get($idSampah);
                TransactionDetail::create([
                    'id_transaksi' => $transaksiBaru->id_transaksi,
                    'id_sampah' => $jenisSampah->id_sampah,
                    'berat_kg' => 0,
                    'harga_saat_transaksi' => $jenisSampah->harga_per_kg,
                    'subtotal' => 0,
                ]);
            }

            return $transaksiBaru->load(['details.wasteType']);
        });

        $daftarNamaSampah = [];
        foreach ($transaksi->details as $detail) {
            $daftarNamaSampah[] = $detail->wasteType ? $detail->wasteType->nama_sampah : 'Sampah';
        }
        $teksNamaSampah = implode(', ', $daftarNamaSampah);

        if ($transaksi->metode_pengiriman === 'pickup') {
            $pesan = "Permintaan {$teksNamaSampah} tersimpan. Tunggu konfirmasi penjemputan dari pengurus.";
        } else {
            $pesan = "Permintaan {$teksNamaSampah} tersimpan. Bawa sampah ke bank untuk penimbangan.";
        }

        return redirect()->route('user.deposit')->with('success', $pesan);
    }

    /**
     * Mengubah permintaan setoran milik anggota selama setoran belum diproses pengurus.
     */
    public function ubah(Request $request, int $id): RedirectResponse
    {
        if ($request->input('action') === 'cancel') {
            return $this->batalkan($request, $id);
        }

        $data = $request->validate([
            'action' => ['nullable', 'in:edit,cancel'],
            'wasteTypeId' => ['required', 'integer', 'min:1'],
            'deliveryMethod' => ['required', 'in:pickup,self_delivery'],
            'pickupAddress' => ['required_if:deliveryMethod,pickup', 'nullable', 'string', 'max:255'],
        ]);

        $pengguna = $request->user();

        // Gunakan lockForUpdate() agar setoran tidak diubah bersamaan saat pengurus memprosesnya.
        $galat = DB::transaction(function () use ($id, $data, $pengguna): ?array {
            $transaksi = Transaction::with(['details.wasteType', 'user'])
                ->lockForUpdate()
                ->find($id);

            if (! $transaksi || $transaksi->id_pengguna !== $pengguna->id_pengguna) {
                abort(404);
            }

            if ($transaksi->status !== 'pending' || $transaksi->tahap_proses !== 'requested') {
                return ['transaction' => 'Setoran hanya dapat diedit sebelum diproses pengurus.'];
            }

            $jenisSampah = WasteType::where('aktif', true)->find($data['wasteTypeId']);
            if (! $jenisSampah) {
                return ['wasteTypeId' => 'Jenis sampah tidak ditemukan atau sudah tidak aktif.'];
            }

            $transaksi->update([
                'metode_pengiriman' => $data['deliveryMethod'],
                'alamat_jemput' => $data['deliveryMethod'] === 'pickup' ? $data['pickupAddress'] : null,
            ]);

            // Perbarui juga alamat tersimpan milik warga jika setoran diubah memakai alamat jemput.
            if ($data['deliveryMethod'] === 'pickup') {
                $pengguna->update([
                    'alamat' => $data['pickupAddress'],
                ]);
            }

            $detailPertama = $transaksi->details->first();
            if ($detailPertama) {
                $detailPertama->update([
                    'id_sampah' => $jenisSampah->id_sampah,
                    'berat_kg' => 0,
                    'harga_saat_transaksi' => $jenisSampah->harga_per_kg,
                    'subtotal' => 0,
                ]);
            }

            return null;
        });

        if ($galat !== null) {
            return redirect()->back(fallback: route('user.history'))
                ->withErrors($galat)
                ->withInput();
        }

        return redirect()->back(fallback: route('user.history'))
            ->with('success', 'Perubahan setoran berhasil disimpan.');
    }

    /**
     * Membatalkan setoran milik anggota sesuai aturan tahap proses (antar mandiri vs jemput).
     */
    public function batalkan(Request $request, int $id): RedirectResponse
    {
        $pengguna = $request->user();

        $pesanGalat = DB::transaction(function () use ($id, $pengguna): ?string {
            $transaksi = Transaction::lockForUpdate()->find($id);

            if (! $transaksi || $transaksi->id_pengguna !== $pengguna->id_pengguna) {
                abort(404);
            }

            if (! $this->bolehDibatalkanAnggota($transaksi)) {
                return 'Setoran hanya dapat dibatalkan sebelum disetujui. Permintaan jemput tidak dapat dibatalkan setelah dikonfirmasi.';
            }

            $transaksi->update([
                'tahap_proses' => 'cancelled',
                'status' => 'cancelled',
            ]);

            return null;
        });

        if ($pesanGalat !== null) {
            return redirect()->back(fallback: route('user.history'))
                ->withErrors(['transaction' => $pesanGalat]);
        }

        return redirect()->back(fallback: route('user.history'))
            ->with('success', 'Setoran berhasil dibatalkan.');
    }

    /**
     * Memproses aksi pengurus pada antrian setoran: konfirmasi jemput, mulai timbang, simpan berat, atau batal.
     */
    public function prosesAdmin(Request $request, int $id, AvailableBalanceService $layananSaldo): RedirectResponse
    {
        $beratMinimal = (float) config('ecobank.minimal_berat_kg', 1);

        $data = $request->validate([
            'action' => ['required', 'in:confirm_pickup,start_weighing,finalize_weighing,cancel'],
            'actualWeight' => ['nullable', 'numeric', 'gte:'.$beratMinimal, 'max:10000', 'regex:/^\d+(\.\d{1,2})?$/'],
            'actualWeights' => ['nullable', 'array'],
            'actualWeights.*' => ['numeric', 'gte:'.$beratMinimal, 'max:10000', 'regex:/^\d+(\.\d{1,2})?$/'],
        ], [
            'actualWeight.gte' => 'Berat minimal untuk setiap jenis sampah adalah 1 kg.',
            'actualWeights.*.gte' => 'Berat minimal untuk setiap jenis sampah adalah 1 kg.',
            'actualWeight.numeric' => 'Format berat tidak valid. Gunakan angka dan tanda titik (.) untuk desimal, contoh 5.2 atau 3.9.',
            'actualWeights.*.numeric' => 'Format berat tidak valid. Gunakan angka dan tanda titik (.) untuk desimal, contoh 5.2 atau 3.9.',
            'actualWeight.regex' => 'Format berat tidak valid. Gunakan tanda titik (.) untuk desimal maksimal 2 angka di belakang titik, contoh 5.2 atau 3.9.',
            'actualWeights.*.regex' => 'Format berat tidak valid. Gunakan tanda titik (.) untuk desimal maksimal 2 angka di belakang titik, contoh 5.2 atau 3.9.',
        ]);

        $pengguna = $request->user();
        $aksi = $data['action'];

        // Kunci baris transaksi selama pemrosesan agar status dan saldo anggota tidak bentrok.
        $galat = DB::transaction(function () use ($id, $data, $aksi, $pengguna, $layananSaldo): ?array {
            $transaksi = Transaction::with(['details.wasteType', 'user'])
                ->lockForUpdate()
                ->find($id);

            if (! $transaksi) {
                abort(404);
            }

            $tahapBerikutnya = $this->tentukanTahapBerikutnya($transaksi, $aksi);
            if ($tahapBerikutnya === null) {
                return ['transaction' => 'Aksi tidak sesuai dengan tahap setoran saat ini.'];
            }

            if ($aksi === 'finalize_weighing') {
                return $this->selesaikanPenimbangan($transaksi, $data, $pengguna->ensurePengurusId(), $layananSaldo);
            }

            $perubahan = [
                'tahap_proses' => $tahapBerikutnya,
                'id_pengurus' => $pengguna->ensurePengurusId(),
            ];
            if ($aksi === 'cancel') {
                $perubahan['status'] = 'cancelled';
            }

            $transaksi->update($perubahan);

            return null;
        });

        if ($galat !== null) {
            return redirect()->back(fallback: route('admin.transactions'))
                ->withErrors($galat)
                ->withInput();
        }

        if ($aksi === 'confirm_pickup') {
            $pesanSukses = 'Penjemputan dikonfirmasi. Setoran tetap berstatus pending.';
        } elseif ($aksi === 'start_weighing') {
            $pesanSukses = 'Penimbangan dimulai. Setoran tetap berstatus pending hingga berat aktual disimpan.';
        } elseif ($aksi === 'finalize_weighing') {
            $pesanSukses = 'Berat aktual tersimpan dan saldo pengguna sudah diperbarui.';
        } elseif ($aksi === 'cancel') {
            $pesanSukses = 'Setoran dibatalkan.';
        } else {
            $pesanSukses = 'Status setoran diperbarui.';
        }

        return redirect()->back(fallback: route('admin.transactions'))
            ->with('success', $pesanSukses);
    }

    /**
     * Menyimpan berat aktual tiap jenis sampah, menghitung subtotal dari harga snapshot,
     * mengubah status setoran menjadi `approved`, dan menyinkronkan saldo anggota.
     */
    private function selesaikanPenimbangan(
        Transaction $transaksi,
        array $data,
        int $idPengurus,
        AvailableBalanceService $layananSaldo,
    ): ?array {
        $daftarBerat = $data['actualWeights'] ?? [];
        if ($transaksi->details->count() === 1 && isset($data['actualWeight'])) {
            $detailTunggal = $transaksi->details->first();
            $daftarBerat[$detailTunggal->id_detail] = $data['actualWeight'];
        }

        $idWajib = [];
        foreach ($transaksi->details as $detail) {
            $idWajib[] = (string) $detail->id_detail;
        }
        $idDiberikan = array_map('strval', array_keys($daftarBerat));

        if (count($daftarBerat) !== count($idWajib) || array_diff($idWajib, $idDiberikan)) {
            return ['actualWeights' => 'Masukkan berat aktual untuk setiap jenis sampah dalam transaksi.'];
        }

        $beratMinimal = (float) config('ecobank.minimal_berat_kg', 1);
        foreach ($transaksi->details as $detail) {
            if ((float) $daftarBerat[$detail->id_detail] < $beratMinimal) {
                return ['actualWeights' => 'Berat minimal untuk setiap jenis sampah adalah 1 kg.'];
            }
        }

        foreach ($transaksi->details as $detail) {
            $berat = (float) $daftarBerat[$detail->id_detail];
            if ($detail->harga_saat_transaksi > 0) {
                $hargaSatuan = (float) $detail->harga_saat_transaksi;
            } else {
                $hargaSatuan = (float) ($detail->wasteType ? $detail->wasteType->harga_per_kg : 0);
            }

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

        if ($transaksi->id_pengguna !== null) {
            $layananSaldo->syncStoredBalance((int) $transaksi->id_pengguna);
        }

        return null;
    }

    /**
     * Memeriksa apakah anggota masih diizinkan membatalkan setoran ini.
     */
    private function bolehDibatalkanAnggota(Transaction $transaksi): bool
    {
        if ($transaksi->status !== 'pending') {
            return false;
        }

        if ($transaksi->tahap_proses === 'requested') {
            return true;
        }

        return $transaksi->metode_pengiriman === 'self_delivery'
            && $transaksi->tahap_proses === 'weighing';
    }

    /**
     * Menentukan tahap proses berikutnya yang sah berdasarkan aksi pengurus dan tahap saat ini.
     */
    private function tentukanTahapBerikutnya(Transaction $transaksi, string $aksi): ?string
    {
        if ($transaksi->status !== 'pending') {
            return null;
        }

        if ($aksi === 'confirm_pickup') {
            if ($transaksi->tahap_proses === 'requested' && $transaksi->metode_pengiriman === 'pickup') {
                return 'pickup_confirmed';
            }

            return null;
        }

        if ($aksi === 'start_weighing') {
            $antarMandiriSiap = $transaksi->metode_pengiriman === 'self_delivery'
                && $transaksi->tahap_proses === 'requested';
            $jemputSiap = $transaksi->metode_pengiriman === 'pickup'
                && $transaksi->tahap_proses === 'pickup_confirmed';

            if ($antarMandiriSiap || $jemputSiap) {
                return 'weighing';
            }

            return null;
        }

        if ($aksi === 'finalize_weighing') {
            return $transaksi->tahap_proses === 'weighing' ? 'completed' : null;
        }

        if ($aksi === 'cancel') {
            return 'cancelled';
        }

        return null;
    }

    /**
     * Menyusun titik-titik data grafik batang berat setoran untuk periode 7 hari, 30 hari, atau 12 bulan.
     */
    private function susunDataGrafik(string $periode, Carbon $awalGrafik, $beratPerTanggal): array
    {
        $daftarTitik = [];

        if ($periode === '12m') {
            $beratPerBulan = [];
            foreach ($beratPerTanggal as $tanggal => $berat) {
                $kunciBulan = Carbon::parse($tanggal)->format('Y-m');
                $beratPerBulan[$kunciBulan] = ($beratPerBulan[$kunciBulan] ?? 0.0) + (float) $berat;
            }

            $labelBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            for ($i = 0; $i < 12; $i++) {
                $bulan = $awalGrafik->copy()->addMonths($i);
                $kunciBulan = $bulan->format('Y-m');
                $daftarTitik[] = [
                    'label' => $labelBulan[$bulan->month - 1],
                    'berat' => (float) ($beratPerBulan[$kunciBulan] ?? 0),
                ];
            }

            return $daftarTitik;
        }

        $labelHari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $jumlahHari = $periode === '30d' ? 30 : 7;

        for ($i = 0; $i < $jumlahHari; $i++) {
            $hari = $awalGrafik->copy()->addDays($i);
            $daftarTitik[] = [
                'label' => $periode === '30d' ? $hari->format('j') : $labelHari[$hari->dayOfWeek],
                'tanggal' => $hari->translatedFormat('j M Y'),
                'berat' => (float) ($beratPerTanggal[$hari->toDateString()] ?? 0),
            ];
        }

        return $daftarTitik;
    }

    /**
     * Mengubah model Transaction menjadi array terstruktur berbahasa Indonesia untuk ditampilkan di Blade.
     */
    public static function formatTransaksi(Transaction $transaksi): array
    {
        $daftarItem = [];
        $daftarKategori = [];
        $daftarNamaSampah = [];
        $totalBerat = 0.0;
        $totalNilai = 0;

        foreach ($transaksi->details as $detail) {
            $namaSampah = $detail->wasteType ? $detail->wasteType->nama_sampah : 'Jenis sampah dihapus';
            $kategori = $detail->wasteType ? $detail->wasteType->kategori : '—';
            $hargaSatuan = (int) ($detail->harga_saat_transaksi ?: ($detail->wasteType ? $detail->wasteType->harga_per_kg : 0));
            $berat = (float) $detail->berat_kg;
            $nilai = (int) $detail->subtotal;

            $daftarItem[] = [
                'idDetail' => (int) $detail->id_detail,
                'idSampah' => (int) $detail->id_sampah,
                'nama' => $namaSampah,
                'kategori' => $kategori,
                'berat' => $berat,
                'hargaSatuan' => $hargaSatuan,
                'nilai' => $nilai,
            ];

            if (! in_array($kategori, $daftarKategori, true)) {
                $daftarKategori[] = $kategori;
            }
            $daftarNamaSampah[] = $namaSampah;
            $totalBerat += $berat;
            $totalNilai += $nilai;
        }

        $tanggal = $transaksi->tanggal ?? $transaksi->dibuat_pada ?? now();
        $tahap = $transaksi->tahap_proses ?? ($transaksi->status === 'approved' ? 'completed' : 'requested');
        $metodePengiriman = $transaksi->metode_pengiriman ?? 'self_delivery';

        $bisaEdit = count($daftarItem) === 1
            && $transaksi->status === 'pending'
            && $tahap === 'requested';

        $bisaBatal = $transaksi->status === 'pending'
            && ($tahap === 'requested' || ($metodePengiriman === 'self_delivery' && $tahap === 'weighing'));

        return [
            'id' => $transaksi->kode_transaksi,
            'idDatabase' => (int) $transaksi->id_transaksi,
            'kode' => $transaksi->kode_transaksi,
            'nama' => $transaksi->nama_pelanggan,
            'sampah' => implode(' ', $daftarKategori),
            'kategoriSampah' => $daftarKategori,
            'idSampahUtama' => $daftarItem[0]['idSampah'] ?? null,
            'rincian' => implode(', ', $daftarNamaSampah),
            'berat' => $totalBerat,
            'nilai' => $totalNilai,
            'metodePengiriman' => $metodePengiriman,
            'alamatJemput' => $transaksi->alamat_jemput,
            'hargaSatuan' => $daftarItem[0]['hargaSatuan'] ?? 0,
            'teleponPengguna' => $transaksi->user ? $transaksi->user->telepon : null,
            'kecamatanPengguna' => $transaksi->user ? $transaksi->user->kecamatan : null,
            'tanggal' => $tanggal->format('d M Y'),
            'bulan' => $tanggal->format('Y-m'),
            'status' => $transaksi->status,
            'tahap' => $tahap,
            'ikon' => '♻',
            'daftarItem' => $daftarItem,
            'bisaEdit' => $bisaEdit,
            'bisaBatal' => $bisaBatal,
        ];
    }
}
