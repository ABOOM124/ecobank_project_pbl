<?php

namespace App\Http\Controllers;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Controller halaman Daftar Anggota untuk admin (/admin/anggota).
 */
class MemberController extends Controller
{
    /**
     * Menampilkan daftar anggota (dengan pencarian & paginasi) beserta ringkasan transaksi dan berat setoran.
     */
    public function index(Request $request): View
    {
        $kataKunci = trim((string) $request->query('q', ''));

        // Hitung total berat dan nilai per transaksi lebih dulu agar jumlah transaksi tidak terhitung ganda.
        $ringkasanDetail = DB::table('detail_transaksi')
            ->select('id_transaksi')
            ->selectRaw('SUM(berat_kg) AS total_berat')
            ->selectRaw('SUM(subtotal) AS total_nilai')
            ->groupBy('id_transaksi');

        $ringkasanTransaksi = DB::table('transaksi')
            ->leftJoinSub($ringkasanDetail, 'rincian', function ($join): void {
                $join->on('rincian.id_transaksi', '=', 'transaksi.id_transaksi');
            })
            ->select('transaksi.id_pengguna')
            ->selectRaw('COUNT(*) AS jumlah_transaksi')
            ->selectRaw("SUM(CASE WHEN transaksi.status IN ('pending', 'pickup_confirmed', 'weighing') THEN 1 ELSE 0 END) AS jumlah_menunggu")
            ->selectRaw("SUM(CASE WHEN transaksi.status = 'approved' THEN COALESCE(rincian.total_berat, 0) ELSE 0 END) AS berat_disetujui")
            ->selectRaw("SUM(CASE WHEN transaksi.status = 'approved' THEN COALESCE(rincian.total_nilai, 0) ELSE 0 END) AS nilai_disetujui")
            ->groupBy('transaksi.id_pengguna');

        $daftarAnggota = DB::table('pengguna')
            ->leftJoinSub($ringkasanTransaksi, 'ringkasan', function ($join): void {
                $join->on('ringkasan.id_pengguna', '=', 'pengguna.id_pengguna');
            })
            ->where('pengguna.peran', 'pengguna')
            ->when($kataKunci !== '', function (Builder $query) use ($kataKunci): void {
                $query->where(function (Builder $subQuery) use ($kataKunci): void {
                    $subQuery->where('pengguna.nama', 'like', "%{$kataKunci}%")
                        ->orWhere('pengguna.email', 'like', "%{$kataKunci}%")
                        ->orWhere('pengguna.telepon', 'like', "%{$kataKunci}%")
                        ->orWhere('pengguna.kecamatan', 'like', "%{$kataKunci}%");
                });
            })
            ->select([
                'pengguna.id_pengguna AS id',
                'pengguna.nama AS name',
                'pengguna.email',
                'pengguna.telepon AS phone',
                'pengguna.kecamatan AS district',
                'pengguna.dibuat_pada AS created_at',
                DB::raw('COALESCE(ringkasan.jumlah_transaksi, 0) AS transaction_count'),
                DB::raw('COALESCE(ringkasan.jumlah_menunggu, 0) AS pending_count'),
                DB::raw('COALESCE(ringkasan.berat_disetujui, 0) AS approved_weight'),
                DB::raw('COALESCE(ringkasan.nilai_disetujui, 0) AS approved_value'),
            ])
            ->orderBy('pengguna.nama')
            ->paginate(25)
            ->withQueryString();

        return view('admin.members', [
            'members' => $daftarAnggota,
            'search' => $kataKunci,
        ]);
    }
}
