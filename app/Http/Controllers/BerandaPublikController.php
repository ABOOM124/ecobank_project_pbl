<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Menangani halaman depan (landing page) publik EcoBank beserta statistik nyata dari database.
 */
class BerandaPublikController extends Controller
{
    /**
     * Menampilkan halaman utama publik dengan statistik jumlah pengguna,
     * berat sampah bulan ini, dan jumlah transaksi minggu ini dari database.
     */
    public function index(): View
    {
        $awalBulan = now()->startOfMonth();
        $akhirBulan = $awalBulan->copy()->addMonth();
        $tujuhHariLalu = now()->subDays(6)->startOfDay();

        $jumlahPengguna = User::where('peran', 'pengguna')->count();

        $beratBulanIni = (float) DB::table('transaksi')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->where('transaksi.status', 'approved')
            ->where('transaksi.tanggal', '>=', $awalBulan)
            ->where('transaksi.tanggal', '<', $akhirBulan)
            ->sum('detail_transaksi.berat_kg');

        $transaksiMingguIni = Transaction::where('status', 'approved')
            ->where('tanggal', '>=', $tujuhHariLalu)
            ->count();

        return view('home', [
            'statistikPublik' => [
                'jumlahPengguna' => $jumlahPengguna,
                'beratBulanIni' => $beratBulanIni,
                'transaksiMingguIni' => $transaksiMingguIni,
            ],
        ]);
    }
}
