<?php

namespace App\Http\Controllers;

use App\Services\MonthlyRankingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menampilkan halaman papan peringkat kontributor dan jenis sampah terbanyak bulan berjalan.
 */
class PeringkatController extends Controller
{
    /**
     * Menampilkan papan peringkat untuk tampilan admin / pengurus.
     */
    public function index(MonthlyRankingService $layananPeringkat): View
    {
        $data = $layananPeringkat->build();
        $data['adalahTampilanAnggota'] = false;

        return view('ranking', $data);
    }

    /**
     * Menampilkan papan peringkat untuk anggota sekaligus menyorot posisi peringkat dirinya sendiri.
     */
    public function halamanAnggota(Request $request, MonthlyRankingService $layananPeringkat): View
    {
        $data = $layananPeringkat->build((int) $request->user()->id_pengguna);
        $data['adalahTampilanAnggota'] = true;

        return view('ranking', $data);
    }
}
