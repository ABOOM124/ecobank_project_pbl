<?php

namespace App\Services;

use App\Models\Withdrawal;
use Illuminate\Support\Facades\DB;

class AvailableBalanceService
{
    public function forUser(int $userId): int
    {
        $earned = DB::table('transactions')
            ->join('transaction_details', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->where('transactions.user_id', $userId)
            ->where('transactions.status', 'approved')
            ->sum('transaction_details.subtotal');
        $reservedOrPaid = Withdrawal::query()
            ->where('user_id', $userId)
            ->whereIn('status', ['pending', 'approved', 'paid'])
            ->sum('amount');

        return max(0, (int) $earned - (int) $reservedOrPaid);
    }

    public function syncStoredBalance(int $userId): void
    {
        DB::table('users')->where('id', $userId)->update([
            'total_balance' => $this->forUser($userId),
        ]);
    }
}
