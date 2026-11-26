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
        $search = trim($request->query('q', ''));
        $transactionSummary = DB::table('Transaksi as transactions')
            ->join('Detail_Transaksi as details', 'details.ID_Transaksi', '=', 'transactions.ID_Transaksi')
            ->select('transactions.ID_User as user_id')
            ->selectRaw('COUNT(*) AS transaction_count')
            ->selectRaw("SUM(CASE WHEN transactions.status = 'pending' THEN 1 ELSE 0 END) AS pending_count")
            ->selectRaw("SUM(CASE WHEN transactions.status = 'approved' THEN details.Berat_Kg ELSE 0 END) AS approved_weight")
            ->selectRaw("SUM(CASE WHEN transactions.status = 'approved' THEN details.Subtotal ELSE 0 END) AS approved_value")
            ->groupBy('transactions.ID_User');

        $members = DB::table('user as users')
            ->leftJoinSub($transactionSummary, 'transaction_summary', function ($join): void {
                $join->on('transaction_summary.user_id', '=', 'users.ID_User');
            })
            ->where('users.Role', 'user')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('users.Nama', 'like', "%{$search}%")
                        ->orWhere('users.Email', 'like', "%{$search}%")
                        ->orWhere('users.Phone', 'like', "%{$search}%")
                        ->orWhere('users.District', 'like', "%{$search}%");
                });
            })
            ->select([
                'users.ID_User as id',
                'users.Nama as name',
                'users.Email as email',
                'users.Phone as phone',
                'users.District as district',
                'users.created_at',
                DB::raw('COALESCE(transaction_summary.transaction_count, 0) AS transaction_count'),
                DB::raw('COALESCE(transaction_summary.pending_count, 0) AS pending_count'),
                DB::raw('COALESCE(transaction_summary.approved_weight, 0) AS approved_weight'),
                DB::raw('COALESCE(transaction_summary.approved_value, 0) AS approved_value'),
            ])
            ->orderBy('users.Nama')
            ->paginate(25)
            ->withQueryString();

        return view('pengguna', [
            'members' => $members,
            'search' => $search,
        ]);
    }
}
