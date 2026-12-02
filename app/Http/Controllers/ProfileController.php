<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\AvailableBalanceService;
use App\Services\MonthlyRankingService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(
        Request $request,
        AvailableBalanceService $balanceService,
        MonthlyRankingService $monthlyRanking,
    ): View {
        $user = $request->user();

        if ($user->isAdmin()) {
            $approvedDetails = DB::table('transaksi')
                ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
                ->where('transaksi.status', 'approved');

            return view('profile', [
                'adminStats' => [
                    'totalTransactions' => Transaction::count(),
                    'pendingTransactions' => Transaction::whereIn('status', ['pending', 'pickup_confirmed', 'weighing'])->count(),
                    'totalWeight' => (float) (clone $approvedDetails)->sum('detail_transaksi.berat_kg'),
                    'totalValue' => (int) (clone $approvedDetails)->sum('detail_transaksi.subtotal'),
                ],
                'userStats' => null,
            ]);
        }

        $approvedWeight = (float) DB::table('transaksi')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->where('transaksi.status', 'approved')
            ->where('transaksi.id_pengguna', $user->id_pengguna)
            ->sum('detail_transaksi.berat_kg');

        $pendingCount = Transaction::where('id_pengguna', $user->id_pengguna)
            ->whereIn('status', ['pending', 'pickup_confirmed', 'weighing'])
            ->count();

        $ranking = $monthlyRanking->build((int) $user->id_pengguna);

        return view('profile', [
            'adminStats' => null,
            'userStats' => [
                'balance' => $balanceService->forUser((int) $user->id_pengguna),
                'approvedWeight' => $approvedWeight,
                'pendingCount' => $pendingCount,
                'rank' => $ranking['currentUser']['rank'],
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:254',
                Rule::unique('pengguna', 'email')->ignore($user->id_pengguna, 'id_pengguna'),
            ],
            'phone' => ['required', 'string', 'min:8', 'max:20', 'regex:/^[0-9+() -]{8,20}$/'],
            'district' => ['required', Rule::in(config('ecobank.kecamatan'))],
            'password' => [
                'nullable',
                'string',
                'min:8',
                'max:72',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && strlen($value) > 72) {
                        $fail('Password maksimal 72 byte.');
                    }
                },
            ],
            'currentPassword' => ['required_with:password', 'nullable', 'current_password'],
        ]);

        $updates = [
            'nama' => $data['name'],
            'email' => mb_strtolower($data['email'], 'UTF-8'),
            'telepon' => $data['phone'],
            'kecamatan' => $data['district'],
        ];

        if (array_key_exists('address', $data)) {
            $updates['alamat'] = $data['address'];
        }

        if (filled($data['password'] ?? null)) {
            $updates['password'] = $data['password'];
        }

        $user->update($updates);

        return redirect()->route('profile')->with('success', 'Profil berhasil diperbarui.');
    }
}
