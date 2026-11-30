<?php

namespace App\Http\Controllers;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $detailTotals = DB::table('detail_transaksi')
            ->select('id_transaksi')
            ->selectRaw('SUM(berat_kg) AS total_berat')
            ->selectRaw('SUM(subtotal) AS total_nilai')
            ->groupBy('id_transaksi');

        $transactionSummary = DB::table('transaksi')
            ->leftJoinSub($detailTotals, 'rincian', fn ($join) => $join->on('rincian.id_transaksi', '=', 'transaksi.id_transaksi'))
            ->select('transaksi.id_pengguna')
            ->selectRaw('COUNT(*) AS jumlah_transaksi')
            ->selectRaw("SUM(CASE WHEN transaksi.status IN ('pending', 'pickup_confirmed', 'weighing') THEN 1 ELSE 0 END) AS jumlah_menunggu")
            ->selectRaw("SUM(CASE WHEN transaksi.status = 'approved' THEN COALESCE(rincian.total_berat, 0) ELSE 0 END) AS berat_disetujui")
            ->selectRaw("SUM(CASE WHEN transaksi.status = 'approved' THEN COALESCE(rincian.total_nilai, 0) ELSE 0 END) AS nilai_disetujui")
            ->groupBy('transaksi.id_pengguna');

        $members = DB::table('pengguna')
            ->leftJoinSub($transactionSummary, 'ringkasan', fn ($join) => $join->on('ringkasan.id_pengguna', '=', 'pengguna.id_pengguna'))
            ->where('pengguna.peran', 'pengguna')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery->where('pengguna.nama', 'like', "%{$search}%")
                        ->orWhere('pengguna.email', 'like', "%{$search}%")
                        ->orWhere('pengguna.telepon', 'like', "%{$search}%")
                        ->orWhere('pengguna.kecamatan', 'like', "%{$search}%");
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
            'members' => $members,
            'search' => $search,
        ]);
    }
}
