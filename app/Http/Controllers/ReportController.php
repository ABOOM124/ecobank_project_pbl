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
 * Controller halaman Transaksi, Riwayat Bulanan, dan Ekspor CSV untuk admin.
 */
class ReportController extends Controller
{
    /**
     * Mengarahkan rute lama `/admin/laporan` ke halaman transaksi dengan parameter bulan aktif.
     */
    public function index(Request $request): RedirectResponse
    {
        $validator = Validator::make(
            ['month' => $request->query('month')],
            ['month' => ['required', 'date_format:Y-m']],
        );
        $bulan = $validator->passes()
            ? $validator->validated()['month']
            : now()->format('Y-m');

        return redirect()->route('admin.transactions', ['month' => $bulan]);
    }

    /**
     * Menampilkan halaman antrian transaksi admin beserta ringkasan statistik bulan terpilih (/admin/transaksi).
     */
    public function transactions(Request $request): View
    {
        [$bulan, $awalPeriode, $akhirPeriode] = $this->periodeBulan($request);

        $transaksiPeriode = DB::table('transaksi')
            ->where('tanggal', '>=', $awalPeriode)
            ->where('tanggal', '<', $akhirPeriode);

        $ringkasanDetail = DB::table('transaksi')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->where('transaksi.tanggal', '>=', $awalPeriode)
            ->where('transaksi.tanggal', '<', $akhirPeriode)
            ->where('transaksi.status', 'approved');

        return view('admin.transactions', [
            'reportMonth' => $bulan,
            'monthSummary' => [
                'transactionCount' => (clone $transaksiPeriode)->count(),
                'pendingCount' => (clone $transaksiPeriode)
                    ->whereIn('status', ['pending', 'pickup_confirmed', 'weighing'])
                    ->count(),
                'approvedWeight' => (float) (clone $ringkasanDetail)->sum('detail_transaksi.berat_kg'),
                'approvedValue' => (int) (clone $ringkasanDetail)->sum('detail_transaksi.subtotal'),
            ],
        ]);
    }

    /**
     * Menampilkan halaman riwayat lengkap transaksi pada bulan terpilih (/admin/riwayat).
     */
    public function history(Request $request): View
    {
        [$bulan, $awalPeriode, $akhirPeriode] = $this->periodeBulan($request);

        // Gunakan relasi `details.wasteType` langsung agar 1 transaksi tampil sebagai 1 baris dengan rincian item.
        $daftarTransaksi = Transaction::with(['details.wasteType'])
            ->where('tanggal', '>=', $awalPeriode)
            ->where('tanggal', '<', $akhirPeriode)
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->get()
            ->map(function (Transaction $transaksi): object {
                $rincianItem = $transaksi->details->map(fn ($detail): array => [
                    'id' => (int) $detail->id_detail,
                    'name' => $detail->wasteType?->nama_sampah ?? 'Jenis sampah dihapus',
                    'category' => $detail->wasteType?->kategori ?? '—',
                    'weight' => (float) $detail->berat_kg,
                    'value' => (int) $detail->subtotal,
                    'unitPrice' => (int) ($detail->harga_saat_transaksi ?: $detail->wasteType?->harga_per_kg ?? 0),
                ])->values();

                return (object) [
                    'transaction_code' => $transaksi->kode_transaksi,
                    'customer_name' => $transaksi->nama_pelanggan,
                    'status' => $transaksi->status,
                    'process_stage' => $transaksi->tahap_proses,
                    'created_at' => $transaksi->tanggal,
                    'weight_kg' => (float) $transaksi->details->sum('berat_kg'),
                    'total_value' => (int) $transaksi->details->sum('subtotal'),
                    'items' => $rincianItem,
                ];
            });

        return view('admin.history', [
            'reportMonth' => $bulan,
            'transactions' => $daftarTransaksi,
        ]);
    }

    /**
     * Mengekspor rincian transaksi bulan terpilih sebagai file CSV streaming (/admin/laporan.csv).
     */
    public function export(Request $request): StreamedResponse
    {
        [$bulan, $awalPeriode, $akhirPeriode] = $this->periodeBulan($request);

        $queryEkspor = DB::table('transaksi')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->leftJoin('jenis_sampah', 'jenis_sampah.id_sampah', '=', 'detail_transaksi.id_sampah')
            ->where('transaksi.tanggal', '>=', $awalPeriode)
            ->where('transaksi.tanggal', '<', $akhirPeriode)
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

        return response()->streamDownload(function () use ($queryEkspor): void {
            $stream = fopen('php://output', 'w');
            // Tambah BOM UTF-8 agar Excel membaca karakter Indonesia dengan benar.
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

            $queryEkspor->chunkById(500, function ($rows) use ($stream): void {
                foreach ($rows as $baris) {
                    fputcsv($stream, [
                        $this->amankanTeksCsv($baris->kode_transaksi),
                        $this->amankanTeksCsv($baris->nama_pelanggan),
                        $this->amankanTeksCsv($baris->nama_sampah),
                        $this->amankanTeksCsv($baris->kategori),
                        $baris->berat_kg,
                        $baris->subtotal,
                        $this->amankanTeksCsv($baris->status),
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
     * Cegah CSV formula injection jika isi teks diawali karakter rumus Excel (=, +, -, @).
     */
    private function amankanTeksCsv(?string $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        $diawaliRumus = preg_match('/^[\p{Z}\x00-\x20\x{FEFF}]*[=+\-@]/u', $nilai);
        if ($diawaliRumus !== 0 || str_starts_with($nilai, "\t") || str_starts_with($nilai, "\r")) {
            return "'".$nilai;
        }

        return $nilai;
    }

    /**
     * Memvalidasi query parameter `month` (YYYY-MM) dan mengembalikan [kodeBulan, awalBulan, akhirBulan].
     */
    private function periodeBulan(Request $request): array
    {
        $bulan = $request->query('month', now()->format('Y-m'));
        $bulanValid = Validator::make(
            ['month' => $bulan],
            ['month' => ['required', 'date_format:Y-m']],
        )->validate()['month'];

        $awalPeriode = Carbon::createFromFormat('!Y-m', $bulanValid);

        return [
            $bulanValid,
            $awalPeriode,
            $awalPeriode->copy()->addMonth(),
        ];
    }
}
