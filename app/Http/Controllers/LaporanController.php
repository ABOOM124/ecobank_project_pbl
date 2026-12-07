<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Mengelola rekap bulanan, antrian transaksi admin, arsip riwayat transaksi, dan ekspor laporan CSV.
 */
class LaporanController extends Controller
{
    /**
     * Mengarahkan rute `/admin/laporan` ke halaman antrian & rekap transaksi pada bulan yang diminta.
     */
    public function index(Request $request): RedirectResponse
    {
        $bulan = (string) $request->query('month', '');
        $formatValid = preg_match('/^\d{4}-\d{2}$/', $bulan) === 1
            && Carbon::createFromFormat('!Y-m', $bulan)->format('Y-m') === $bulan;

        return redirect()->route('admin.transactions', [
            'month' => $formatValid ? $bulan : now()->format('Y-m'),
        ]);
    }

    /**
     * Menampilkan halaman Antrian Transaksi Admin lengkap dengan filter pencarian, tahap, kategori,
     * ringkasan bulanan, serta 3 aktivitas terbaru pada bulan terpilih.
     */
    public function antrianTransaksi(Request $request): View
    {
        [$bulan, $awalBulan, $akhirBulan] = $this->periodeBulan($request);

        $queryPeriode = DB::table('transaksi')
            ->where('tanggal', '>=', $awalBulan)
            ->where('tanggal', '<', $akhirBulan);

        $detailDisetujui = DB::table('transaksi')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->where('transaksi.tanggal', '>=', $awalBulan)
            ->where('transaksi.tanggal', '<', $akhirBulan)
            ->where('transaksi.status', 'approved');

        $pencarian = trim((string) $request->query('q', ''));

        $tahapDiizinkan = ['all', 'requested', 'pickup_confirmed', 'weighing'];
        $filterTahap = (string) $request->query('stage', 'all');
        if (! in_array($filterTahap, $tahapDiizinkan, true)) {
            $filterTahap = 'all';
        }

        $kategoriDiizinkan = array_merge(['all'], config('ecobank.kategori_sampah'));
        $filterKategori = (string) $request->query('type', 'all');
        if (! in_array($filterKategori, $kategoriDiizinkan, true)) {
            $filterKategori = 'all';
        }

        // Ambil seluruh transaksi aktif (lintas bulan agar setoran pending tidak hilang saat ganti bulan).
        $modelPending = Transaction::with(['details.wasteType', 'user'])
            ->whereIn('status', ['pending', 'pickup_confirmed', 'weighing'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->limit(200)
            ->get();

        $semuaPending = collect();
        foreach ($modelPending as $transaksi) {
            $semuaPending->push(TransaksiController::formatTransaksi($transaksi));
        }

        $kataKunci = mb_strtolower($pencarian, 'UTF-8');
        $daftarAntrian = collect();

        foreach ($semuaPending as $transaksi) {
            if ($kataKunci !== '') {
                $teksCocok = mb_strtolower(
                    "{$transaksi['nama']} {$transaksi['id']} {$transaksi['sampah']} {$transaksi['rincian']}",
                    'UTF-8',
                );
                if (! str_contains($teksCocok, $kataKunci)) {
                    continue;
                }
            }

            if ($filterTahap !== 'all' && $transaksi['tahap'] !== $filterTahap) {
                continue;
            }

            if ($filterKategori !== 'all' && ! in_array($filterKategori, $transaksi['kategoriSampah'], true)) {
                continue;
            }

            $daftarAntrian->push($transaksi);
        }

        $modelTerbaru = Transaction::with(['details.wasteType', 'user'])
            ->where('tanggal', '>=', $awalBulan)
            ->where('tanggal', '<', $akhirBulan)
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->limit(3)
            ->get();

        $transaksiTerbaru = collect();
        foreach ($modelTerbaru as $transaksi) {
            $transaksiTerbaru->push(TransaksiController::formatTransaksi($transaksi));
        }

        return view('admin.transactions', [
            'bulanLaporan' => $bulan,
            'ringkasanBulan' => [
                'jumlahTransaksi' => (clone $queryPeriode)->count(),
                'jumlahMenunggu' => (clone $queryPeriode)
                    ->whereIn('status', ['pending', 'pickup_confirmed', 'weighing'])
                    ->count(),
                'beratDisetujui' => (float) (clone $detailDisetujui)->sum('detail_transaksi.berat_kg'),
                'nilaiDisetujui' => (int) (clone $detailDisetujui)->sum('detail_transaksi.subtotal'),
            ],
            'daftarAntrian' => $daftarAntrian,
            'totalAntrianAktif' => $semuaPending->count(),
            'transaksiTerbaru' => $transaksiTerbaru,
            'adaTransaksi' => Transaction::exists(),
            'pencarian' => $pencarian,
            'filterTahap' => $filterTahap,
            'filterKategori' => $filterKategori,
        ]);
    }

    /**
     * Menampilkan arsip riwayat seluruh transaksi anggota pada bulan yang dipilih oleh admin.
     */
    public function riwayat(Request $request): View
    {
        [$bulan, $awalBulan, $akhirBulan] = $this->periodeBulan($request);

        $semuaTransaksi = Transaction::with(['details.wasteType'])
            ->where('tanggal', '>=', $awalBulan)
            ->where('tanggal', '<', $akhirBulan)
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->get();

        $daftarTransaksi = collect();
        foreach ($semuaTransaksi as $transaksi) {
            $daftarItem = [];
            $totalBerat = 0.0;
            $totalNilai = 0;

            foreach ($transaksi->details as $detail) {
                $daftarItem[] = [
                    'id' => (int) $detail->id_detail,
                    'nama' => $detail->wasteType ? $detail->wasteType->nama_sampah : 'Jenis sampah dihapus',
                    'kategori' => $detail->wasteType ? $detail->wasteType->kategori : '—',
                    'berat' => (float) $detail->berat_kg,
                    'nilai' => (int) $detail->subtotal,
                    'hargaSatuan' => (int) ($detail->harga_saat_transaksi ?: ($detail->wasteType ? $detail->wasteType->harga_per_kg : 0)),
                ];
                $totalBerat += (float) $detail->berat_kg;
                $totalNilai += (int) $detail->subtotal;
            }

            $daftarTransaksi->push((object) [
                'kodeTransaksi' => $transaksi->kode_transaksi,
                'namaPelanggan' => $transaksi->nama_pelanggan,
                'status' => $transaksi->status,
                'tahapProses' => $transaksi->tahap_proses,
                'tanggal' => $transaksi->tanggal,
                'beratKg' => $totalBerat,
                'totalNilai' => $totalNilai,
                'daftarItem' => $daftarItem,
            ]);
        }

        return view('admin.history', [
            'bulanLaporan' => $bulan,
            'daftarTransaksi' => $daftarTransaksi,
        ]);
    }

    /**
     * Mengekspor data transaksi bulanan menjadi file CSV secara bertahap (chunk 500 baris)
     * lengkap dengan UTF-8 BOM untuk Excel dan proteksi formula injection.
     */
    public function eksporCsv(Request $request): StreamedResponse
    {
        [$bulan, $awalBulan, $akhirBulan] = $this->periodeBulan($request);

        $query = DB::table('transaksi')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->leftJoin('jenis_sampah', 'jenis_sampah.id_sampah', '=', 'detail_transaksi.id_sampah')
            ->where('transaksi.tanggal', '>=', $awalBulan)
            ->where('transaksi.tanggal', '<', $akhirBulan)
            ->select([
                'detail_transaksi.id_detail AS row_id',
                'transaksi.kode_transaksi',
                'transaksi.nama_pelanggan',
                'jenis_sampah.nama_sampah',
                'jenis_sampah.kategori',
                'detail_transaksi.berat_kg',
                'detail_transaksi.subtotal',
                'transaksi.status',
                'transaksi.tanggal',
            ])
            ->orderBy('transaksi.id_transaksi')
            ->orderBy('detail_transaksi.id_detail');

        return response()->streamDownload(function () use ($query): void {
            $stream = fopen('php://output', 'w');
            // Tulis UTF-8 BOM agar karakter teks tampil rapi saat dibuka di Microsoft Excel.
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, [
                'Kode transaksi',
                'Nama anggota',
                'Jenis sampah',
                'Kategori',
                'Berat (kg)',
                'Nilai (Rp)',
                'Status',
                'Tanggal',
            ]);

            // Proses 500 baris per tahap agar penggunaan memori tetap hemat untuk data besar.
            $query->chunkById(500, function ($daftarBaris) use ($stream): void {
                foreach ($daftarBaris as $baris) {
                    fputcsv($stream, [
                        $this->amankanNilaiCsv($baris->kode_transaksi),
                        $this->amankanNilaiCsv($baris->nama_pelanggan),
                        $this->amankanNilaiCsv($baris->nama_sampah),
                        $this->amankanNilaiCsv($baris->kategori),
                        $baris->berat_kg,
                        $baris->subtotal,
                        $this->amankanNilaiCsv($baris->status),
                        $baris->tanggal,
                    ]);
                }
            }, 'detail_transaksi.id_detail', 'row_id');

            fclose($stream);
        }, "laporan-ecobank-{$bulan}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Mencegah CSV formula injection dengan menambahkan tanda kutip tunggal di depan awalan =, +, -, atau @.
     */
    private function amankanNilaiCsv(?string $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        $tanpaSpasiAwal = ltrim($nilai, " \t\r\n\0\x0B\xEF\xBB\xBF");
        $karakterPertama = $tanpaSpasiAwal[0] ?? '';

        if (in_array($karakterPertama, ['=', '+', '-', '@'], true) || str_starts_with($nilai, "\t") || str_starts_with($nilai, "\r")) {
            return "'".$nilai;
        }

        return $nilai;
    }

    /**
     * Memvalidasi parameter query `month` (YYYY-MM) dan mengembalikan batas awal serta akhir bulan kalender Jakarta.
     */
    private function periodeBulan(Request $request): array
    {
        $bulan = Validator::make(
            ['month' => $request->query('month', now()->format('Y-m'))],
            ['month' => ['required', 'date_format:Y-m']],
        )->validate()['month'];

        $awalBulan = Carbon::createFromFormat('!Y-m', $bulan);

        return [$bulan, $awalBulan, $awalBulan->copy()->addMonth()];
    }
}
