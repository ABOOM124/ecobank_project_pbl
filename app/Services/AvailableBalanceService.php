<?php

namespace App\Services;

use App\Models\Withdrawal;
use Illuminate\Support\Facades\DB;

class AvailableBalanceService
{
    public function forUser(int $userId): int
    {
        $earned = DB::table('Transaksi')
            ->join('Detail_Transaksi', 'Detail_Transaksi.ID_Transaksi', '=', 'Transaksi.ID_Transaksi')
            ->where('Transaksi.ID_User', $userId)
            ->where('Transaksi.status', 'approved')
            ->sum('Detail_Transaksi.Subtotal');
        $reservedOrPaid = Withdrawal::query()
            ->where('user_id', $userId)
            ->whereIn('status', ['pending', 'approved', 'paid'])
            ->sum('amount');

        return max(0, (int) $earned - (int) $reservedOrPaid);
    }

    public function syncStoredBalance(int $userId): void
    {
        DB::table('user')->where('ID_User', $userId)->update([
            'Total_Saldo' => $this->forUser($userId),
        ]);
    }
}
