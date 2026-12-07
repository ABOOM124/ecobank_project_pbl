<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Withdrawal;
use App\Services\AvailableBalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Mengelola permintaan penarikan saldo anggota (transfer bank, e-wallet, maupun tunai/Cash)
 * serta proses peninjauan dan pencairan oleh admin.
 */
class PenarikanController extends Controller
{
    /**
     * Menampilkan halaman penarikan saldo untuk anggota beserta saldo tersedia, rekening tersimpan, dan riwayat.
     */
    public function halamanAnggota(Request $request, AvailableBalanceService $layananSaldo): View
    {
        $pengguna = $request->user();
        $saldoTersedia = $layananSaldo->forUser((int) $pengguna->id_pengguna);
        $minimalPenarikan = (int) config('ecobank.minimal_penarikan');

        $semuaPenarikan = Withdrawal::where('id_pengguna', $pengguna->id_pengguna)
            ->latest('dibuat_pada')
            ->limit(200)
            ->get();

        $daftarPenarikan = collect();
        foreach ($semuaPenarikan as $penarikan) {
            $daftarPenarikan->push($this->formatPenarikan($penarikan, false));
        }

        return view('user.withdrawals', [
            'daftarPenarikan' => $daftarPenarikan,
            'saldoTersedia' => $saldoTersedia,
            'minimalPenarikan' => $minimalPenarikan,
            'rekeningTersimpan' => [
                'bank' => $pengguna->bank_tujuan,
                'nomorRekening' => $pengguna->nomor_rekening,
                'namaRekening' => $pengguna->nama_rekening,
            ],
        ]);
    }

    /**
     * Menampilkan daftar seluruh permintaan penarikan untuk diperiksa dan dicairkan oleh admin.
     */
    public function halamanAdmin(Request $request): View
    {
        $statusDiizinkan = ['all', 'pending', 'approved', 'paid', 'rejected', 'cancelled'];
        $filterStatus = (string) $request->query('status', 'all');
        if (! in_array($filterStatus, $statusDiizinkan, true)) {
            $filterStatus = 'all';
        }

        $totalPermintaan = Withdrawal::count();

        $query = Withdrawal::with('user')->latest('dibuat_pada');
        if ($filterStatus !== 'all') {
            $query->where('status', $filterStatus);
        }

        $hasilPenarikan = $query->limit(200)->get();
        $daftarPenarikan = collect();
        foreach ($hasilPenarikan as $penarikan) {
            $daftarPenarikan->push($this->formatPenarikan($penarikan, true));
        }

        return view('admin.withdrawals', [
            'daftarPenarikan' => $daftarPenarikan,
            'filterStatus' => $filterStatus,
            'totalPermintaan' => $totalPermintaan,
        ]);
    }

    /**
     * Menyimpan pengajuan penarikan baru dan langsung menahan saldo anggota di dalam transaksi database.
     */
    public function simpan(Request $request, AvailableBalanceService $layananSaldo): RedirectResponse
    {
        $minimal = (int) config('ecobank.minimal_penarikan');
        $adalahTunai = $request->input('payoutBank') === 'Cash';

        $aturanNomorRekening = $adalahTunai
            ? ['nullable', 'string', 'max:20']
            : ['required', 'string', 'regex:/^[0-9]{8,20}$/'];

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:'.$minimal],
            'payoutBank' => ['required', Rule::in(config('ecobank.metode_penarikan'))],
            'accountNumber' => $aturanNomorRekening,
            'accountName' => ['required', 'string', 'min:2', 'max:100'],
            'saveAccount' => ['nullable', 'boolean'],
        ]);

        // Penarikan tunai (Cash) tidak boleh menimpa rekening bank/e-wallet tersimpan milik user.
        $simpanRekening = ! $adalahTunai && $request->boolean('saveAccount');

        // Kunci baris user dengan lockForUpdate() agar saldo tidak bisa ditarik ganda secara bersamaan.
        $galat = DB::transaction(function () use ($request, $data, $adalahTunai, $simpanRekening, $layananSaldo): ?array {
            $pengguna = User::lockForUpdate()->find($request->user()->id_pengguna);
            if (! $pengguna) {
                abort(404);
            }

            $saldoTersedia = $layananSaldo->forUser((int) $pengguna->id_pengguna);
            if ($data['amount'] > $saldoTersedia) {
                return ['amount' => 'Nominal penarikan melebihi saldo yang tersedia.'];
            }

            if ($simpanRekening) {
                $pengguna->update([
                    'bank_tujuan' => $data['payoutBank'],
                    'nomor_rekening' => $data['accountNumber'],
                    'nama_rekening' => $data['accountName'],
                ]);
            }

            Withdrawal::create([
                'kode_penarikan' => 'WD-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
                'id_pengguna' => $pengguna->id_pengguna,
                'jumlah' => $data['amount'],
                'bank_tujuan' => $data['payoutBank'],
                'nomor_rekening' => $adalahTunai ? '' : $data['accountNumber'],
                'nama_rekening' => $data['accountName'],
                'status' => 'pending',
            ]);

            $layananSaldo->syncStoredBalance((int) $pengguna->id_pengguna);

            return null;
        });

        if ($galat !== null) {
            return redirect()->route('user.withdrawals')
                ->withErrors($galat)
                ->withInput();
        }

        if ($adalahTunai) {
            $pesan = 'Permintaan penarikan tunai terkirim. Saldo ditahan sementara hingga admin menyetujui dan dana siap diambil di Bank Sampah.';
        } else {
            $pesan = 'Permintaan penarikan terkirim. Saldo sudah ditahan sementara menunggu pemeriksaan admin.';
        }

        return redirect()->route('user.withdrawals')->with('success', $pesan);
    }

    /**
     * Memproses keputusan admin pada penarikan saldo: setujui, tolak, atau tandai sudah cair/diserahkan.
     */
    public function prosesAdmin(Request $request, int $id, AvailableBalanceService $layananSaldo): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject', 'mark_paid'])],
            'reason' => ['required_if:action,reject', 'nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        // Gunakan lockForUpdate() agar perubahan status dan sinkronisasi saldo tetap konsisten.
        $pesanGalat = DB::transaction(function () use ($id, $data, $layananSaldo): ?string {
            $penarikan = Withdrawal::lockForUpdate()->find($id);
            if (! $penarikan) {
                abort(404);
            }

            $waktuSekarang = now();
            $perubahan = null;

            if ($data['action'] === 'approve' && $penarikan->status === 'pending') {
                $perubahan = [
                    'status' => 'approved',
                    'ditinjau_pada' => $waktuSekarang,
                    'alasan_penolakan' => null,
                ];
            } elseif ($data['action'] === 'reject' && $penarikan->status === 'pending') {
                $perubahan = [
                    'status' => 'rejected',
                    'ditinjau_pada' => $waktuSekarang,
                    'alasan_penolakan' => $data['reason'],
                ];
            } elseif ($data['action'] === 'mark_paid' && $penarikan->status === 'approved') {
                $perubahan = [
                    'status' => 'paid',
                    'dibayar_pada' => $waktuSekarang,
                    'referensi_transfer' => $data['reference'] ?? null,
                ];
            }

            if ($perubahan === null) {
                return 'Aksi tidak sesuai dengan status penarikan saat ini.';
            }

            $penarikan->update($perubahan);
            $layananSaldo->syncStoredBalance((int) $penarikan->id_pengguna);

            return null;
        });

        if ($pesanGalat !== null) {
            return redirect()->back(fallback: route('admin.withdrawals'))
                ->withErrors(['withdrawal' => $pesanGalat]);
        }

        return redirect()->back(fallback: route('admin.withdrawals'))
            ->with('success', 'Status penarikan berhasil diperbarui.');
    }

    /**
     * Membatalkan permintaan penarikan yang masih `pending` oleh anggota dan mengembalikan saldo yang ditahan.
     */
    public function batalkan(Request $request, int $id, AvailableBalanceService $layananSaldo): RedirectResponse
    {
        $pesanGalat = DB::transaction(function () use ($request, $id, $layananSaldo): ?string {
            $penarikan = Withdrawal::where('id_pengguna', $request->user()->id_pengguna)
                ->lockForUpdate()
                ->find($id);

            if (! $penarikan) {
                abort(404);
            }

            if ($penarikan->status !== 'pending') {
                return 'Penarikan hanya dapat dibatalkan sebelum diperiksa admin.';
            }

            $penarikan->update(['status' => 'cancelled']);
            $layananSaldo->syncStoredBalance((int) $penarikan->id_pengguna);

            return null;
        });

        if ($pesanGalat !== null) {
            return redirect()->route('user.withdrawals')
                ->withErrors(['withdrawal' => $pesanGalat]);
        }

        return redirect()->route('user.withdrawals')
            ->with('success', 'Permintaan dibatalkan. Saldo kembali tersedia.');
    }

    /**
     * Mengubah model Withdrawal menjadi array berbahasa Indonesia; nomor rekening disamarkan untuk anggota.
     */
    private function formatPenarikan(Withdrawal $penarikan, bool $tampilkanNomorPenuh): array
    {
        $adalahTunai = $penarikan->bank_tujuan === 'Cash';

        if ($adalahTunai) {
            $nomorRekening = null;
        } elseif ($tampilkanNomorPenuh) {
            $nomorRekening = $penarikan->nomor_rekening;
        } else {
            $nomorRekening = $this->samarkanNomorRekening((string) $penarikan->nomor_rekening);
        }

        return [
            'id' => (int) $penarikan->id_penarikan,
            'kode' => $penarikan->kode_penarikan,
            'namaPengguna' => $penarikan->user ? $penarikan->user->nama : null,
            'jumlah' => (int) $penarikan->jumlah,
            'bankTujuan' => $penarikan->bank_tujuan,
            'adalahTunai' => $adalahTunai,
            'nomorRekening' => $nomorRekening,
            'namaRekening' => $penarikan->nama_rekening,
            'status' => $penarikan->status,
            'alasanPenolakan' => $penarikan->alasan_penolakan,
            'referensiTransfer' => $penarikan->referensi_transfer,
            'waktuDibuat' => $penarikan->dibuat_pada ? $penarikan->dibuat_pada->format('d M Y, H:i') : '—',
        ];
    }

    /**
     * Menyembunyikan digit awal nomor rekening dan hanya menyisakan 4 digit terakhir untuk privasi anggota.
     */
    private function samarkanNomorRekening(string $nomorRekening): string
    {
        $jumlahDisembunyikan = max(0, strlen($nomorRekening) - 4);

        return str_repeat('•', $jumlahDisembunyikan).substr($nomorRekening, -4);
    }
}
