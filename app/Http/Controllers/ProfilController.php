<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use App\Services\AvailableBalanceService;
use App\Services\MonthlyRankingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Mengelola halaman profil dan pembaruan biodata serta kata sandi untuk anggota maupun pengurus.
 */
class ProfilController extends Controller
{
    /**
     * Menampilkan profil pengguna aktif beserta statistik ringkasan sesuai perannya (admin atau anggota).
     */
    public function tampilkan(
        Request $request,
        AvailableBalanceService $layananSaldo,
        MonthlyRankingService $layananPeringkat,
    ): View {
        $pengguna = $request->user();

        if ($pengguna->isAdmin()) {
            $detailDisetujui = DB::table('transaksi')
                ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
                ->where('transaksi.status', 'approved');

            return view('profile', [
                'statistikAdmin' => [
                    'totalTransaksi' => Transaction::count(),
                    'transaksiMenunggu' => Transaction::whereIn('status', ['pending', 'pickup_confirmed', 'weighing'])->count(),
                    'totalBerat' => (float) (clone $detailDisetujui)->sum('detail_transaksi.berat_kg'),
                    'totalNilai' => (int) (clone $detailDisetujui)->sum('detail_transaksi.subtotal'),
                ],
                'statistikAnggota' => null,
            ]);
        }

        $beratDisetujui = (float) DB::table('transaksi')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->where('transaksi.status', 'approved')
            ->where('transaksi.id_pengguna', $pengguna->id_pengguna)
            ->sum('detail_transaksi.berat_kg');

        $jumlahMenunggu = Transaction::where('id_pengguna', $pengguna->id_pengguna)
            ->whereIn('status', ['pending', 'pickup_confirmed', 'weighing'])
            ->count();

        $dataPeringkat = $layananPeringkat->build((int) $pengguna->id_pengguna);

        return view('profile', [
            'statistikAdmin' => null,
            'statistikAnggota' => [
                'saldo' => $layananSaldo->forUser((int) $pengguna->id_pengguna),
                'beratDisetujui' => $beratDisetujui,
                'jumlahMenunggu' => $jumlahMenunggu,
                'peringkat' => $dataPeringkat['penggunaSaatIni']['peringkat'],
            ],
        ]);
    }

    /**
     * Menyimpan perubahan biodata akun dan mengganti password jika diisi.
     */
    public function ubah(Request $request): RedirectResponse
    {
        $pengguna = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:254',
                Rule::unique('pengguna', 'email')->ignore($pengguna->id_pengguna, 'id_pengguna'),
            ],
            'phone' => ['required', 'string', 'min:8', 'max:20', 'regex:/^[0-9+() -]{8,20}$/'],
            'district' => ['required', Rule::in(config('ecobank.kecamatan'))],
            'password' => ['nullable', 'string', 'min:8', 'max:72'],
            'currentPassword' => ['required_with:password', 'nullable', 'current_password'],
        ]);

        // Pastikan password baru tidak melebihi batas 72 byte milik bcrypt.
        if (filled($data['password'] ?? null) && strlen($data['password']) > 72) {
            return redirect()->route('profile')
                ->withErrors(['password' => 'Password maksimal 72 byte.'])
                ->withInput($request->except('password', 'currentPassword'));
        }

        $perubahan = [
            'nama' => $data['name'],
            'email' => mb_strtolower($data['email'], 'UTF-8'),
            'telepon' => $data['phone'],
            'kecamatan' => $data['district'],
        ];

        if (array_key_exists('address', $data)) {
            $perubahan['alamat'] = $data['address'];
        }

        if (filled($data['password'] ?? null)) {
            $perubahan['password'] = $data['password'];
        }

        $pengguna->update($perubahan);

        return redirect()->route('profile')->with('success', 'Profil berhasil diperbarui.');
    }
}
