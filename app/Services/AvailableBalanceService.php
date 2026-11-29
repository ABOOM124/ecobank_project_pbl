<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Menghitung dan menyinkronkan saldo tersedia milik anggota.
 */
class AvailableBalanceService
{
    /**
     * Rumus saldo tersedia:
     * total nilai setoran yang sudah disetujui (`approved`)
     * dikurangi total penarikan yang masih diproses atau sudah dibayar (`pending`, `approved`, `paid`).
     * Penarikan yang `rejected` atau `cancelled` otomatis tidak memotong saldo lagi.
     */
    public function forUser(int $idPengguna): int
    {
        $totalMasuk = DB::table('transaksi')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->where('transaksi.id_pengguna', $idPengguna)
            ->where('transaksi.status', 'approved')
            ->sum('detail_transaksi.subtotal');

        $totalDitarikAtauDitahan = DB::table('penarikan_saldo')
            ->where('id_pengguna', $idPengguna)
            ->whereIn('status', ['pending', 'approved', 'paid'])
            ->sum('jumlah');

        return max(0, (int) $totalMasuk - (int) $totalDitarikAtauDitahan);
    }

    /**
     * Simpan hasil perhitungan saldo ke kolom `pengguna.saldo`
     * agar data saldo tetap konsisten jika dilihat langsung di database.
     */
    public function syncStoredBalance(int $idPengguna): void
    {
        DB::table('pengguna')
            ->where('id_pengguna', $idPengguna)
            ->update(['saldo' => $this->forUser($idPengguna)]);
    }
}
