<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Menyusun papan peringkat kontributor dan jenis sampah terbanyak untuk bulan berjalan.
 */
class MonthlyRankingService
{
    /**
     * Membangun data peringkat 100 kontributor teratas, 4 material terbanyak,
     * serta posisi peringkat milik `$idPengguna` (jika diberikan) pada bulan berjalan.
     */
    public function build(?int $idPengguna = null): array
    {
        $awalBulan = now()->startOfMonth();
        $akhirBulan = $awalBulan->copy()->addMonth();

        // Setoran yang sudah disetujui maupun yang sedang diproses ikut dihitung di papan peringkat bulanan.
        $statusAktif = ['pending', 'pickup_confirmed', 'weighing'];
        $statusDihitung = [...$statusAktif, 'approved'];

        // Query peringkat seluruh kontributor pada bulan ini (diurutkan dari berat terbesar).
        $semuaKontributor = DB::table('transaksi')
            ->join('pengguna', 'pengguna.id_pengguna', '=', 'transaksi.id_pengguna')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->where('pengguna.peran', 'pengguna')
            ->whereIn('transaksi.status', $statusDihitung)
            ->where('transaksi.tanggal', '>=', $awalBulan)
            ->where('transaksi.tanggal', '<', $akhirBulan)
            ->select(
                'pengguna.id_pengguna AS id',
                'pengguna.nama AS nama',
                DB::raw('SUM(detail_transaksi.berat_kg) AS total_berat'),
                DB::raw("SUM(CASE WHEN transaksi.status <> 'approved' THEN detail_transaksi.berat_kg ELSE 0 END) AS berat_pending"),
            )
            ->groupBy('pengguna.id_pengguna', 'pengguna.nama')
            ->orderByDesc('total_berat')
            ->orderBy('pengguna.nama')
            ->get();

        $totalKontributor = $semuaKontributor->count();
        $totalBeratBulanIni = (float) $semuaKontributor->sum('total_berat');
        $dataUserSaatIni = $idPengguna !== null ? $semuaKontributor->firstWhere('id', $idPengguna) : null;

        // Batasi tampilan papan peringkat ke 100 besar.
        $peringkat = $semuaKontributor
            ->take(100)
            ->values()
            ->map(function (object $baris, int $index): array {
                $nama = trim($baris->nama) ?: 'Kontributor';
                $berat = (float) $baris->total_berat;
                $beratPending = (float) $baris->berat_pending;

                return [
                    'id' => (int) $baris->id,
                    'rank' => $index + 1,
                    'name' => $nama,
                    'initials' => mb_strtoupper(mb_substr($nama, 0, 1)),
                    'weight' => $berat,
                    'weight_label' => $this->formatBerat($berat),
                    'has_pending' => $beratPending > 0,
                    'pending_weight' => $beratPending,
                    'pending_weight_label' => $this->formatBerat($beratPending),
                ];
            });

        // Ambil 4 jenis sampah paling banyak terkumpul pada bulan berjalan.
        $peringkatSampah = DB::table('transaksi')
            ->join('pengguna', 'pengguna.id_pengguna', '=', 'transaksi.id_pengguna')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->join('jenis_sampah', 'jenis_sampah.id_sampah', '=', 'detail_transaksi.id_sampah')
            ->where('pengguna.peran', 'pengguna')
            ->whereIn('transaksi.status', $statusDihitung)
            ->where('transaksi.tanggal', '>=', $awalBulan)
            ->where('transaksi.tanggal', '<', $akhirBulan)
            ->select(
                'jenis_sampah.id_sampah',
                'jenis_sampah.nama_sampah AS nama',
                DB::raw('SUM(detail_transaksi.berat_kg) AS total_berat'),
            )
            ->groupBy('jenis_sampah.id_sampah', 'jenis_sampah.nama_sampah')
            ->orderByDesc('total_berat')
            ->orderBy('jenis_sampah.nama_sampah')
            ->get();

        $jumlahMaterial = $peringkatSampah->count();
        $topSampah = $peringkatSampah->take(4)->map(function (object $baris): array {
            $berat = (float) $baris->total_berat;

            return [
                'name' => $baris->nama,
                'weight' => $berat,
                'weight_label' => $this->formatBerat($berat),
            ];
        })->values();

        $beratTertinggi = (float) ($peringkat->first()['weight'] ?? 0);
        $beratUser = (float) ($dataUserSaatIni->total_berat ?? 0);
        $beratPendingUser = (float) ($dataUserSaatIni->berat_pending ?? 0);
        $peringkatUser = $peringkat->firstWhere('id', $idPengguna);

        return [
            'rankings' => $peringkat,
            'topRankings' => $peringkat->keyBy('rank'),
            'totalContributors' => $totalKontributor,
            'totalWeightLabel' => $this->formatBerat($totalBeratBulanIni),
            'highestWeightLabel' => $this->formatBerat($beratTertinggi),
            'materialCount' => $jumlahMaterial,
            'wasteRankings' => $topSampah,
            'currentUser' => [
                'hasContribution' => $beratUser > 0,
                'rank' => $peringkatUser['rank'] ?? null,
                'weight' => $beratUser,
                'weight_label' => $this->formatBerat($beratUser),
                'hasPending' => $beratPendingUser > 0,
                'pendingWeightLabel' => $this->formatBerat($beratPendingUser),
            ],
        ];
    }

    /**
     * Memformat angka berat desimal bergaya Indonesia (koma untuk desimal) tanpa nol berlebih di belakang.
     */
    private function formatBerat(float $berat): string
    {
        return rtrim(rtrim(number_format($berat, 2, ',', '.'), '0'), ',');
    }
}
