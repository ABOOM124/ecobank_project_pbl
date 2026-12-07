<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Menampilkan direktori anggota bank sampah beserta ringkasan aktivitas setoran tiap anggota.
 */
class AnggotaController extends Controller
{
    /**
     * Menampilkan daftar anggota yang terdaftar dengan fitur pencarian (`?q=`) dan pagination 25 baris.
     */
    public function index(Request $request): View
    {
        $pencarian = trim((string) $request->query('q', ''));

        $query = User::where('peran', 'pengguna')->orderBy('nama');

        if ($pencarian !== '') {
            $query->where(function ($subQuery) use ($pencarian): void {
                $subQuery->where('nama', 'like', "%{$pencarian}%")
                    ->orWhere('email', 'like', "%{$pencarian}%")
                    ->orWhere('telepon', 'like', "%{$pencarian}%")
                    ->orWhere('kecamatan', 'like', "%{$pencarian}%");
            });
        }

        $daftarAnggota = $query->paginate(25)->withQueryString();

        // Hitung ringkasan transaksi hanya untuk anggota yang tampil di halaman saat ini.
        $daftarId = [];
        foreach ($daftarAnggota as $anggota) {
            $daftarId[] = (int) $anggota->id_pengguna;
        }

        $ringkasanPerAnggota = [];
        if (count($daftarId) > 0) {
            $semuaTransaksi = DB::table('transaksi')
                ->whereIn('id_pengguna', $daftarId)
                ->select('id_transaksi', 'id_pengguna', 'status')
                ->get();

            $totalDetailPerTransaksi = DB::table('detail_transaksi')
                ->whereIn('id_transaksi', $semuaTransaksi->pluck('id_transaksi'))
                ->select('id_transaksi', DB::raw('SUM(berat_kg) AS total_berat'), DB::raw('SUM(subtotal) AS total_nilai'))
                ->groupBy('id_transaksi')
                ->get()
                ->keyBy('id_transaksi');

            foreach ($semuaTransaksi as $transaksi) {
                $idUser = (int) $transaksi->id_pengguna;
                if (! isset($ringkasanPerAnggota[$idUser])) {
                    $ringkasanPerAnggota[$idUser] = [
                        'jumlah_transaksi' => 0,
                        'jumlah_menunggu' => 0,
                        'berat_disetujui' => 0.0,
                        'nilai_disetujui' => 0,
                    ];
                }

                $ringkasanPerAnggota[$idUser]['jumlah_transaksi']++;

                if (in_array($transaksi->status, ['pending', 'pickup_confirmed', 'weighing'], true)) {
                    $ringkasanPerAnggota[$idUser]['jumlah_menunggu']++;
                }

                if ($transaksi->status === 'approved' && isset($totalDetailPerTransaksi[$transaksi->id_transaksi])) {
                    $detail = $totalDetailPerTransaksi[$transaksi->id_transaksi];
                    $ringkasanPerAnggota[$idUser]['berat_disetujui'] += (float) $detail->total_berat;
                    $ringkasanPerAnggota[$idUser]['nilai_disetujui'] += (int) $detail->total_nilai;
                }
            }
        }

        foreach ($daftarAnggota as $anggota) {
            $dataRingkasan = $ringkasanPerAnggota[(int) $anggota->id_pengguna] ?? [
                'jumlah_transaksi' => 0,
                'jumlah_menunggu' => 0,
                'berat_disetujui' => 0.0,
                'nilai_disetujui' => 0,
            ];

            $anggota->jumlah_transaksi = $dataRingkasan['jumlah_transaksi'];
            $anggota->jumlah_menunggu = $dataRingkasan['jumlah_menunggu'];
            $anggota->berat_disetujui = $dataRingkasan['berat_disetujui'];
            $anggota->nilai_disetujui = $dataRingkasan['nilai_disetujui'];
        }

        return view('admin.members', [
            'daftarAnggota' => $daftarAnggota,
            'pencarian' => $pencarian,
        ]);
    }
}
